<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Company;
use App\Models\FiscalPeriod;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Models\NumberSequence;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function nextNumber(int $companyId, string $key, string $prefix, int $year): string
    {
        Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();

        $sequence = NumberSequence::query()
            ->where('company_id', $companyId)
            ->where('seq_key', $key)
            ->where('seq_year', $year)
            ->lockForUpdate()
            ->first();

        $existingNumbers = match ($key) {
            'SALE' => Invoice::query()
                ->where('company_id', $companyId)
                ->where('type', 'sales')
                ->where('number', 'like', $prefix.'-'.$year.'-%')
                ->pluck('number'),
            'PURCH' => Invoice::query()
                ->where('company_id', $companyId)
                ->where('type', 'purchase')
                ->where('number', 'like', $prefix.'-'.$year.'-%')
                ->pluck('number'),
            'JE' => JournalEntry::query()
                ->where('company_id', $companyId)
                ->where('entry_number', 'like', $prefix.'-'.$year.'-%')
                ->pluck('entry_number'),
            default => collect(),
        };
        $lastUsedNumber = $existingNumbers->map(function ($existingNumber) use ($prefix, $year): int {
            $pattern = '/^'.preg_quote($prefix, '/').'-'.preg_quote((string) $year, '/').'-(\d+)$/';

            return preg_match($pattern, (string) $existingNumber, $matches) === 1
                ? (int) $matches[1]
                : 0;
        })->max() ?? 0;
        $number = max((int) ($sequence?->last_number ?? 0), $lastUsedNumber) + 1;

        if ($sequence) {
            NumberSequence::query()
                ->where('company_id', $companyId)
                ->where('seq_key', $key)
                ->where('seq_year', $year)
                ->update(['last_number' => $number]);
        } else {
            NumberSequence::create([
                'company_id' => $companyId,
                'seq_key' => $key,
                'seq_year' => $year,
                'last_number' => $number,
            ]);
        }

        return sprintf('%s-%d-%04d', $prefix, $year, $number);
    }

    public function createPostedEntry(
        int $companyId,
        User $user,
        string $memo,
        string $date,
        string $source,
        array $lines,
        ?int $reversesEntryId = null
    ): JournalEntry {
        $this->requireOpenPeriod($companyId, $date);
        $debits = round(array_sum(array_column($lines, 'debit')), 3);
        $credits = round(array_sum(array_column($lines, 'credit')), 3);

        if (count($lines) < 2 || abs($debits - $credits) > 0.0005) {
            throw ValidationException::withMessages([
                'lines' => 'Journal entries must contain at least two lines and balance exactly.',
            ]);
        }

        $entry = JournalEntry::create([
            'company_id' => $companyId,
            'entry_number' => $this->nextNumber($companyId, 'JE', 'JE', (int) substr($date, 0, 4)),
            'entry_date' => $date,
            'memo' => $memo,
            'source' => $source,
            'reverses_entry_id' => $reversesEntryId,
            'status' => 'posted',
            'created_by' => $user->id,
            'posted_by' => $user->id,
            'posted_at' => now(),
            'created_at' => now(),
        ]);

        foreach ($lines as $line) {
            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $line['account_id'],
                'contact_id' => $line['contact_id'] ?? null,
                'description' => $line['description'] ?? $memo,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
            ]);
        }

        return $entry;
    }

    public function accountId(int $companyId, string $code): int
    {
        $accountId = Account::query()
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->where('is_active', true)
            ->value('id');

        if (! $accountId) {
            throw ValidationException::withMessages([
                'account' => "Required active account {$code} is not configured for this company.",
            ]);
        }

        return (int) $accountId;
    }

    private function requireOpenPeriod(int $companyId, string $date): void
    {
        Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
        $entryDate = \Illuminate\Support\Carbon::parse($date);
        $period = FiscalPeriod::query()
            ->where('company_id', $companyId)
            ->where('year', $entryDate->year)
            ->where('month', $entryDate->month)
            ->lockForUpdate()
            ->first();

        if (! $period) {
            $period = FiscalPeriod::create([
                'company_id' => $companyId,
                'year' => $entryDate->year,
                'month' => $entryDate->month,
                'status' => 'open',
            ]);
        }

        if ($period->status !== 'open') {
            throw ValidationException::withMessages([
                'entry_date' => 'The fiscal period for this date is not open.',
            ]);
        }
    }
}
