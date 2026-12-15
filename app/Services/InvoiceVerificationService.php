<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Contact;
use App\Models\FiscalPeriod;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Throwable;

class InvoiceVerificationService
{
    private const VAT_RATE = 0.16;
    private const RECEIPT_REQUIRED_FROM = 50;
    private const ADMIN_APPROVAL_FROM = 5000;
    private const TOLERANCE = 0.01;
    private const MAX_FILE_KB = 10240;
    private const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    private array $issues = [];

    public static function normalizeNumber(string $number): string
    {
        $normalized = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $number));
        $withoutLeadingZeroes = ltrim($normalized, '0');

        return $withoutLeadingZeroes !== '' ? $withoutLeadingZeroes : $normalized;
    }

    /** @return array{errors: string[], warnings: string[], issues: array, risk_score: int, risk_level: string, file_hash: ?string} */
    public function verify(array $data, ?UploadedFile $file, int $companyId): array
    {
        $this->issues = [];
        $ignoreId = isset($data['invoice_id']) ? (int) $data['invoice_id'] : null;

        foreach (['contact_id', 'supplier_invoice_number', 'issue_date', 'subtotal', 'tax_total', 'total'] as $field) {
            if (! isset($data[$field]) || $data[$field] === '') {
                $this->error('MISSING_FIELD', "Missing required field: {$field}");
            }
        }
        if ($this->hasErrors()) {
            return $this->result(null);
        }

        $subtotal = (float) $data['subtotal'];
        $taxTotal = (float) $data['tax_total'];
        $total = (float) $data['total'];
        $company = Company::query()->find($companyId);
        $receiptThreshold = (float) ($company?->receipt_threshold ?? self::RECEIPT_REQUIRED_FROM);
        $approvalThreshold = (float) ($company?->approval_limit ?? self::ADMIN_APPROVAL_FROM);

        if ($subtotal <= 0 || $total <= 0 || $taxTotal < 0) {
            $this->error('NON_POSITIVE', 'Subtotal and total must be positive; tax cannot be negative.');
        }
        if (abs(($subtotal + $taxTotal) - $total) > self::TOLERANCE) {
            $this->error('TOTAL_MISMATCH', 'Subtotal + VAT does not equal total.');
        }
        if (abs($subtotal * self::VAT_RATE - $taxTotal) > 0.05) {
            $this->warn('VAT_RATE', 'VAT is not 16% of subtotal.', 20);
        }

        if (isset($data['lines']) && is_array($data['lines'])) {
            $lineTotal = 0.0;
            foreach ($data['lines'] as $line) {
                $lineTotal += isset($line['net_amount'])
                    ? (float) $line['net_amount']
                    : (isset($line['line_total'])
                        ? (float) $line['line_total']
                        : (float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0));
            }
            if (abs($lineTotal - $subtotal) > self::TOLERANCE) {
                $this->error('LINES_MISMATCH', 'Sum of line items does not equal subtotal.');
            }
        }
        if ($total >= 1000 && fmod(round($total * 1000), 100000) === 0.0) {
            $this->warn('ROUND_AMOUNT', 'Suspiciously round amount.', 5);
        }

        try {
            $date = Carbon::parse($data['issue_date']);
        } catch (Throwable) {
            $this->error('INVALID_DATE', 'Invalid invoice date.');
            return $this->result(null);
        }
        if ($date->gt(now()->endOfDay())) {
            $this->error('FUTURE_DATE', 'Invoice date is in the future.');
        }
        if ($date->lt(now()->subYear())) {
            $this->warn('OLD_INVOICE', 'Invoice is older than 12 months.', 10);
        }
        if ($this->isPeriodLocked($companyId, $date)) {
            $this->error('PERIOD_LOCKED', 'Invoice date falls in a closed or filed period.');
        }

        $hash = null;
        if ($file) {
            if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
                $this->error('BAD_FILE_TYPE', 'Attachment must be PDF, JPG, PNG or WEBP.');
            } elseif ($file->getSize() > self::MAX_FILE_KB * 1024) {
                $this->error('FILE_TOO_LARGE', 'Attachment is larger than 10 MB.');
            } else {
                $hash = hash_file('sha256', $file->getRealPath()) ?: null;
            }
        }
        $hash ??= $data['existing_file_hash'] ?? null;
        if ($hash) {
            $duplicateFile = Invoice::query()
                ->where('company_id', $companyId)
                ->where('file_hash', $hash)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists();
            if ($duplicateFile) {
                $this->error('DUP_FILE', 'This exact file was already uploaded.');
            }
        } elseif ($total >= $receiptThreshold) {
            $this->error('NO_ATTACHMENT', 'An attachment is required for invoices at or above the company receipt threshold.');
        }

        $normalizedNumber = self::normalizeNumber((string) $data['supplier_invoice_number']);
        if ($normalizedNumber === '') {
            $this->error('INVALID_NUMBER', 'Supplier invoice number must contain letters or numbers.');
        }
        $duplicateNumber = Invoice::query()
            ->where('company_id', $companyId)
            ->where('contact_id', $data['contact_id'])
            ->where('supplier_invoice_number_normalized', $normalizedNumber)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
        if ($duplicateNumber) {
            $this->error('DUP_NUMBER', 'Duplicate: this supplier invoice number already exists.');
        }

        $supplier = Contact::query()
            ->where('company_id', $companyId)
            ->whereIn('type', ['supplier', 'both'])
            ->find($data['contact_id']);
        if (! $supplier) {
            $this->error('NO_SUPPLIER', 'Supplier not found.');
            return $this->result($hash);
        }
        if (empty($supplier->tax_number)) {
            $this->warn('NO_TAX_NUMBER', 'Supplier has no tax number.', 20);
        }

        $likelyDuplicate = Invoice::query()
            ->where('company_id', $companyId)
            ->where('contact_id', $supplier->id)
            ->where('type', 'purchase')
            ->where('status', '!=', 'voided')
            ->whereBetween('total', [$total - 0.005, $total + 0.005])
            ->whereBetween('issue_date', [$date->copy()->subDays(3)->toDateString(), $date->copy()->addDays(3)->toDateString()])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
        if ($likelyDuplicate && ! $duplicateNumber) {
            $this->warn('POSSIBLE_DUP', 'Possible duplicate: same supplier, similar date and same amount.', 40);
        }

        $supplierStats = Invoice::query()
            ->where('company_id', $companyId)
            ->where('contact_id', $supplier->id)
            ->where('type', 'purchase')
            ->where('status', '!=', 'voided')
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->selectRaw('COUNT(*) as invoice_count, AVG(total) as average_total')
            ->first();
        if ($supplierStats && $supplierStats->invoice_count >= 3 && $supplierStats->average_total > 0 && $total > $supplierStats->average_total * 3) {
            $this->warn('AMOUNT_ANOMALY', 'Amount is more than 3x this supplier\'s average.', 20);
        }

        if (! empty($data['ocr_extracted']) && is_array($data['ocr_extracted'])) {
            $extracted = $data['ocr_extracted'];
            if (isset($extracted['total']) && abs((float) $extracted['total'] - $total) > self::TOLERANCE) {
                $this->warn('EDITED_TOTAL', 'Total was edited after extraction.', 25);
            }
            if (isset($extracted['supplier_invoice_number'])
                && self::normalizeNumber((string) $extracted['supplier_invoice_number']) !== $normalizedNumber) {
                $this->warn('EDITED_NUMBER', 'Invoice number was edited after extraction.', 25);
            }
            if (isset($extracted['issue_date']) && $this->dateDiffers($extracted['issue_date'], $date)) {
                $this->warn('EDITED_DATE', 'Invoice date was edited after extraction.', 10);
            }
        }

        if (! empty($data['qr_data']) && is_array($data['qr_data'])) {
            $qrData = $data['qr_data'];
            if (isset($qrData['total']) && abs((float) $qrData['total'] - $total) > self::TOLERANCE) {
                $this->warn('QR_TOTAL_MISMATCH', 'Total does not match the QR code.', 50);
            }
            if (isset($qrData['tax_number']) && ! empty($supplier->tax_number)
                && trim((string) $qrData['tax_number']) !== trim((string) $supplier->tax_number)) {
                $this->warn('QR_TAX_MISMATCH', 'Supplier tax number does not match the QR code.', 50);
            }
            if (isset($qrData['issue_date']) && $this->dateDiffers($qrData['issue_date'], $date)) {
                $this->warn('QR_DATE_MISMATCH', 'Date does not match the QR code.', 30);
            }
        }

        if ($total >= $approvalThreshold) {
            $this->warn('ADMIN_REQUIRED', 'Requires Admin approval at or above the company approval limit.', 15);
        }

        return $this->result($hash);
    }

    private function isPeriodLocked(int $companyId, Carbon $date): bool
    {
        return FiscalPeriod::query()
            ->where('company_id', $companyId)
            ->where('year', $date->year)
            ->where('month', $date->month)
            ->whereIn('status', ['closed', 'filed'])
            ->exists();
    }

    private function dateDiffers(mixed $value, Carbon $date): bool
    {
        try {
            return Carbon::parse($value)->toDateString() !== $date->toDateString();
        } catch (Throwable) {
            return true;
        }
    }

    private function error(string $code, string $message): void
    {
        $this->issues[] = ['code' => $code, 'severity' => 'error', 'message' => $message, 'score' => 0];
    }

    private function warn(string $code, string $message, int $score): void
    {
        $this->issues[] = ['code' => $code, 'severity' => 'warning', 'message' => $message, 'score' => $score];
    }

    private function hasErrors(): bool
    {
        foreach ($this->issues as $issue) {
            if ($issue['severity'] === 'error') {
                return true;
            }
        }

        return false;
    }

    private function result(?string $hash): array
    {
        $errors = [];
        $warnings = [];
        $score = 0;
        foreach ($this->issues as $issue) {
            if ($issue['severity'] === 'error') {
                $errors[] = $issue['message'];
            } else {
                $warnings[] = $issue['message'];
                $score += $issue['score'];
            }
        }
        $score = min(100, $score);

        return [
            'errors' => $errors,
            'warnings' => $warnings,
            'issues' => $this->issues,
            'risk_score' => $score,
            'risk_level' => $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low'),
            'file_hash' => $hash,
        ];
    }
}
