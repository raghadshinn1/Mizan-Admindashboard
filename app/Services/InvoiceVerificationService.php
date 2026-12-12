<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class InvoiceVerificationService
{
    private const VAT_RATE = 0.16;
    private const RECEIPT_REQUIRED_FROM = 50;    // JOD
    private const ADMIN_APPROVAL_FROM = 5000;    // JOD
    private const TOLERANCE = 0.01;

    /**
     * @return array{errors: string[], warnings: string[], risk_score: int, file_hash: ?string}
     */
    public function verify(array $d, ?UploadedFile $file, int $companyId): array
    {
        $errors = [];
        $warnings = [];
        $score = 0;

        // 1) الحقول الإلزامية
        foreach (['contact_id', 'supplier_invoice_number', 'issue_date', 'subtotal', 'tax_total', 'total'] as $f) {
            if (!isset($d[$f]) || $d[$f] === '') {
                $errors[] = "Missing required field: {$f}";
            }
        }
        if ($errors) {
            return $this->result($errors, $warnings, $score, null);
        }

        $subtotal = (float) $d['subtotal'];
        $vat      = (float) $d['tax_total'];
        $total    = (float) $d['total'];

        // 2) الحسابات
        if (abs(($subtotal + $vat) - $total) > self::TOLERANCE) {
            $errors[] = 'Subtotal + VAT does not equal total.';
        }
        if (abs($subtotal * self::VAT_RATE - $vat) > 0.05) {
            $warnings[] = 'VAT is not 16% of subtotal.';
            $score += 20;
        }

        // 3) التاريخ
        $date = Carbon::parse($d['issue_date']);
        if ($date->isFuture()) {
            $errors[] = 'Invoice date is in the future.';
        }
        if ($date->lt(now()->subYear())) {
            $warnings[] = 'Invoice is older than 12 months.';
            $score += 10;
        }

        // 4) المرفق + الـ hash
        $hash = null;
        if ($file) {
            $hash = hash_file('sha256', $file->getRealPath());
            if (Invoice::where('company_id', $companyId)->where('file_hash', $hash)->exists()) {
                $errors[] = 'This exact file was already uploaded.';
            }
        } elseif ($total >= self::RECEIPT_REQUIRED_FROM) {
            $errors[] = 'Attachment is required for invoices of JOD 50 or more.';
        }

        // 5) تكرار رقم فاتورة المورد
        $dupNo = Invoice::where('company_id', $companyId)
            ->where('contact_id', $d['contact_id'])
            ->where('supplier_invoice_number', $d['supplier_invoice_number'])
            ->exists();
        if ($dupNo) {
            $errors[] = 'Duplicate: this supplier invoice number already exists.';
        }

        // 6) تكرار محتمل (نفس المورد + المبلغ + التاريخ)
        $likelyDup = Invoice::where('company_id', $companyId)
            ->where('contact_id', $d['contact_id'])
            ->where('total', $total)
            ->whereDate('issue_date', $date->toDateString())
            ->exists();
        if ($likelyDup && !$dupNo) {
            $warnings[] = 'Possible duplicate: same supplier, amount and date.';
            $score += 40;
        }

        // 7) المورد
        $supplier = Contact::where('company_id', $companyId)->find($d['contact_id']);
        if (!$supplier) {
            $errors[] = 'Supplier not found.';
        } else {
            if (empty($supplier->tax_number)) {
                $warnings[] = 'Supplier has no tax number.';
                $score += 20;
            }
            // مورد جديد (أقل من 30 يوم) + مبلغ كبير
            if ($supplier->created_at->gt(now()->subDays(30)) && $total >= 1000) {
                $warnings[] = 'New supplier with a large amount.';
                $score += 25;
            }
        }

        // 8) مبلغ يحتاج Admin
        if ($total >= self::ADMIN_APPROVAL_FROM) {
            $warnings[] = 'Requires Admin approval (JOD 5,000+).';
            $score += 15;
        }

        return $this->result($errors, $warnings, $score, $hash);
    }

    private function result(array $errors, array $warnings, int $score, ?string $hash): array
    {
        return [
            'errors'     => $errors,
            'warnings'   => $warnings,
            'risk_score' => min(100, $score),
            'file_hash'  => $hash,
        ];
    }
}