<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankReconciliationItem;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FiscalPeriod;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\InvoiceReminder;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\AuditTrailService;
use App\Services\InvoiceVerificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function dashboard(): View
    {
        $companyId = (int) auth()->user()->company_id;
        $today = now()->startOfDay();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $previousStart = $monthStart->copy()->subMonth();
        $previousEnd = $monthStart->copy()->subDay();
        $yearStart = $today->copy()->startOfYear();

        $ledgerEntries = $this->postedLedger($companyId);
        $totals = function ($start, $end) use ($ledgerEntries) {
            $income = 0.0;
            $expenses = 0.0;

            foreach ($ledgerEntries as $entry) {
                $entryDate = Carbon::parse($entry->entry_date);
                if ($entryDate->lt($start) || $entryDate->gt($end)) {
                    continue;
                }

                foreach ($entry->lines as $line) {
                    if ($line->account->type === 'revenue') {
                        $income += (float) $line->credit - (float) $line->debit;
                    } elseif ($line->account->type === 'expense') {
                        $expenses += (float) $line->debit - (float) $line->credit;
                    }
                }
            }

            return (object) ['income' => $income, 'expenses' => $expenses];
        };
        $current = $totals($monthStart, $monthEnd);
        $previous = $totals($previousStart, $previousEnd);
        $income = (float) $current->income;
        $expenses = (float) $current->expenses;
        $previousIncome = (float) $previous->income;
        $previousExpenses = (float) $previous->expenses;

        $cashBalance = 0.0;
        foreach ($ledgerEntries as $entry) {
            foreach ($entry->lines as $line) {
                if ($line->account->code === '1000') {
                    $cashBalance += (float) $line->debit - (float) $line->credit;
                }
            }
        }

        $monthlyRows = collect();
        foreach ($ledgerEntries as $entry) {
            $entryDate = Carbon::parse($entry->entry_date);
            if ($entryDate->lt($yearStart) || $entryDate->gt($today)) {
                continue;
            }

            $month = $entryDate->month;
            $row = $monthlyRows->get($month, ['income' => 0.0, 'expenses' => 0.0]);
            foreach ($entry->lines as $line) {
                if ($line->account->type === 'revenue') {
                    $row['income'] += (float) $line->credit - (float) $line->debit;
                } elseif ($line->account->type === 'expense') {
                    $row['expenses'] += (float) $line->debit - (float) $line->credit;
                }
            }
            $monthlyRows->put($month, $row);
        }

        $months = [];
        $incomeSeries = [];
        $expenseSeries = [];
        for ($month = 1; $month <= 12; $month++) {
            $row = $monthlyRows->get($month, ['income' => 0.0, 'expenses' => 0.0]);
            $monthIncome = (float) ($row['income'] ?? 0);
            $monthExpenses = (float) ($row['expenses'] ?? 0);
            $months[] = [Carbon::create($today->year, $month, 1)->format('M'), $monthIncome];
            $incomeSeries[] = $monthIncome;
            $expenseSeries[] = $monthExpenses;
        }

        $categories = collect();
        foreach ($ledgerEntries as $entry) {
            $entryDate = Carbon::parse($entry->entry_date);
            if ($entryDate->lt($monthStart) || $entryDate->gt($today)) {
                continue;
            }

            foreach ($entry->lines as $line) {
                if ($line->account->type !== 'expense') {
                    continue;
                }

                $item = $categories->get($line->account_id, (object) ['name' => $line->account->name, 'amount' => 0.0]);
                $item->amount += (float) $line->debit - (float) $line->credit;
                $categories->put($line->account_id, $item);
            }
        }
        $categories = $categories->filter(fn ($category) => $category->amount > 0)
            ->sortByDesc('amount')
            ->take(5)
            ->values();
        $palette = ['#C2557A', '#8A91A8', '#E7A3B8', '#5F6694', '#4A5080'];
        $cats = $categories->values()->map(fn ($category, $index) => [
            $category->name,
            (float) $category->amount,
            $palette[$index % count($palette)],
        ])->all();
        $catTotal = array_sum(array_column($cats, 1));
        $stops = [];
        $accumulated = 0;
        if ($catTotal > 0) {
            foreach ($cats as $category) {
                $from = round($accumulated / $catTotal * 100, 2);
                $accumulated += $category[1];
                $to = round($accumulated / $catTotal * 100, 2);
                $stops[] = "{$category[2]} {$from}% {$to}%";
            }
        } else {
            $stops[] = '#445662 0% 100%';
        }

        $openingCash = 0.0;
        $dailyCashRows = collect();
        foreach ($ledgerEntries as $entry) {
            foreach ($entry->lines as $line) {
                if ($line->account->code !== '1000') {
                    continue;
                }

                $netChange = (float) $line->debit - (float) $line->credit;
                $entryDate = Carbon::parse($entry->entry_date);
                if ($entryDate->lt($monthStart)) {
                    $openingCash += $netChange;
                } elseif ($entryDate->lte($today)) {
                    $day = $entryDate->toDateString();
                    $dailyCashRows->put($day, (float) ($dailyCashRows->get($day, 0)) + $netChange);
                }
            }
        }
        $displayStart = $today->copy()->subDays(9)->max($monthStart);
        $flow = [];
        $flowLabels = [];
        $runningCash = $openingCash;
        for ($day = $monthStart->copy(); $day->lte($today); $day->addDay()) {
            $date = $day->toDateString();
            $runningCash += (float) ($dailyCashRows->get($date, 0));
            if ($day->gte($displayStart)) {
                $flow[] = $runningCash;
                $flowLabels[] = $day->format('d M');
            }
        }
        if ($flow === []) {
            $flow[] = $cashBalance;
            $flowLabels[] = $today->format('d M');
        }
        $flowMin = min($flow);
        $flowMax = max($flow);
        $flowPoints = [];
        foreach ($flow as $index => $value) {
            $x = count($flow) === 1 ? 150 : round($index / (count($flow) - 1) * 300, 1);
            $ratio = $flowMax === $flowMin ? 0.5 : ($value - $flowMin) / ($flowMax - $flowMin);
            $flowPoints[] = $x . ',' . round(140 - $ratio * 120, 1);
        }
        $flowLine = 'M' . implode(' L', $flowPoints);
        $lastTop = round((float) substr(strrchr(end($flowPoints), ','), 1) / 150 * 100, 1);
        $labelIndexes = array_unique([
            0,
            (int) floor((count($flowLabels) - 1) / 4),
            (int) floor((count($flowLabels) - 1) / 2),
            (int) floor(3 * (count($flowLabels) - 1) / 4),
            count($flowLabels) - 1,
        ]);
        $displayFlowLabels = array_map(fn ($index) => $flowLabels[$index], $labelIndexes);

        $openInvoices = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', 'sales')
            ->where('status', 'open')
            ->get(['id', 'total', 'due_date']);
        $paidByInvoice = Payment::query()
            ->whereIn('invoice_id', $openInvoices->pluck('id'))
            ->where('kind', 'payment_in')
            ->where('status', 'posted')
            ->get()
            ->groupBy('invoice_id')
            ->map(fn ($payments) => $payments->sum('amount'));
        $receivables = 0.0;
        $overdueCount = 0;
        foreach ($openInvoices as $invoice) {
            $outstanding = max(0, (float) $invoice->total - (float) ($paidByInvoice[$invoice->id] ?? 0));
            $receivables += $outstanding;
            if ($outstanding > 0 && Carbon::parse($invoice->due_date)->lt($today)) {
                $overdueCount++;
            }
        }

        $changeText = static function (float $currentValue, float $previousValue, bool $invert = false): array {
            if (abs($previousValue) < 0.0005) {
                return [$currentValue > 0 ? 'New this month' : 'No change vs last month', ''];
            }
            $change = round(($currentValue - $previousValue) / abs($previousValue) * 100, 1);
            $good = $invert ? $change <= 0 : $change >= 0;
            $arrow = $change >= 0 ? '▲ ' : '▼ ';

            return [$arrow . abs($change) . '% from last month', $good ? 'up' : 'down'];
        };
        [$incomeTrend, $incomeClass] = $changeText($income, $previousIncome);
        [$expenseTrend, $expenseClass] = $changeText($expenses, $previousExpenses, true);
        $profit = $income - $expenses;
        $previousProfit = $previousIncome - $previousExpenses;
        [$profitTrend, $profitClass] = $changeText($profit, $previousProfit);
        $currency = Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD';

        $transactions = Payment::query()
            ->with('contact:id,name')
            ->where('company_id', $companyId)
            ->orderByDesc('tx_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (Payment $payment) use ($currency) {
                $positive = $payment->kind === 'payment_in';

                return [
                    $positive ? 'credit-card' : 'landmark',
                    ucfirst(str_replace('_', ' ', $payment->kind)) . ($payment->contact?->name ? ' · ' . $payment->contact->name : ''),
                    Carbon::parse($payment->tx_date)->format('d M Y'),
                    ($positive ? '+' : '−') . $currency . ' ' . number_format((float) $payment->amount, 3),
                    $payment->status === 'posted' ? 'Completed' : 'Voided',
                ];
            })->all();
        $txClass = ['Completed' => 'up', 'Voided' => 'wr'];
        $recentIncome = array_slice($incomeSeries, max(0, count($incomeSeries) - 8));
        $recentExpenses = array_slice($expenseSeries, max(0, count($expenseSeries) - 8));
        $recentProfit = array_map(fn ($value, $index) => $value - $recentExpenses[$index], $recentIncome, array_keys($recentIncome));
        $currentPeriod = FiscalPeriod::query()
            ->where('company_id', $companyId)
            ->where('year', $today->year)
            ->where('month', $today->month)
            ->first();

        return view('app.dashboard', [
            'currency' => $currency,
            'kpis' => [
                ['Cash Balance', $cashBalance, 'wallet', 'Current posted ledger balance', 'up', array_slice($flow, -8), ''],
                ['Income This Month', $income, 'arrow-down-left', $incomeTrend, $incomeClass, $recentIncome, 'g'],
                ['Expenses This Month', $expenses, 'arrow-up-right', $expenseTrend, $expenseClass, $recentExpenses, ''],
                ['Net Profit This Month', $profit, 'trend', $profitTrend, $profitClass, $recentProfit, 'g'],
            ],
            'months' => $months,
            'revTotal' => array_sum($incomeSeries),
            'cats' => $cats,
            'catTotal' => $catTotal,
            'conic' => implode(',', $stops),
            'tx' => $transactions,
            'txClass' => $txClass,
            'flowLine' => $flowLine,
            'lastTop' => $lastTop,
            'flowLabels' => $displayFlowLabels,
            'cashBalance' => $cashBalance,
            'receivables' => $receivables,
            'overdueCount' => $overdueCount,
            'currentPeriod' => $currentPeriod,
            'periodLabel' => $today->format('d M Y'),
            'incomeTrend' => $incomeTrend,
            'today' => $today,
        ]);
    }

    public function contacts(): View
    {
        $companyId = auth()->user()->company_id;

        return view('app.contacts', [
            'contacts' => Contact::query()
                ->where('company_id', $companyId)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeContact(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $data = $request->validate([
            'type' => ['required', Rule::in(['customer', 'supplier', 'both'])],
            'name' => ['required', 'string', 'max:150'],
            'tax_number' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        DB::transaction(function () use ($data, $companyId, $audit) {
            $contact = Contact::create($data + [
                'company_id' => $companyId,
                'is_active' => true,
            ]);

            $audit->record($companyId, 'contacts', $contact->id, 'created', null, $contact->only([
                'type', 'name', 'tax_number', 'phone', 'email',
            ]));
        });

        return redirect()->route('contacts')->with('status', 'Contact created.');
    }

    public function sales(): View
    {
        return $this->invoiceList('sales');
    }

    public function purchases(Request $request): View
    {
        $view = $this->invoiceList('purchase');
        $reviewedExtraction = null;
        if ($request->filled('extraction')) {
            $extraction = DB::table('local_invoice_extractions')
                ->where('id', $request->integer('extraction'))
                ->where('company_id', auth()->user()->company_id)
                ->where('user_id', auth()->id())
                ->where('status', 'reviewed')
                ->first();
            abort_unless((bool) $extraction, 404);
            $extractedData = json_decode($extraction->reviewed_data, true) ?: [];
            $supplierName = trim((string) ($extractedData['supplier_name'] ?? ''));
            $matchingSuppliers = $supplierName === '' ? collect() : Contact::query()
                ->where('company_id', auth()->user()->company_id)
                ->whereIn('type', ['supplier', 'both'])
                ->where('is_active', true)
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($supplierName)])
                ->limit(2)
                ->pluck('id');
            $reviewedExtraction = [
                'id' => $extraction->id,
                'original_name' => $extraction->original_name,
                'supplier_contact_id' => $matchingSuppliers->count() === 1 ? $matchingSuppliers->first() : null,
                'data' => $extractedData,
            ];
        }
        $view->with('expenses', Payment::query()
            ->with('account:id,name')
            ->where('company_id', auth()->user()->company_id)
            ->where('kind', 'expense')
            ->orderByDesc('tx_date')
            ->orderByDesc('id')
            ->get())
            ->with('bankAccounts', BankAccount::query()
                ->where('company_id', auth()->user()->company_id)
                ->orderBy('name')
                ->get(['id', 'name']))
            ->with('reviewedExtraction', $reviewedExtraction);

        return $view;
    }

    private function invoiceList(string $type): View
    {
        $companyId = (int) auth()->user()->company_id;
        $contactType = $type === 'sales' ? 'customer' : 'supplier';

        return view($type === 'sales' ? 'app.sales' : 'app.purchases', [
            'invoices' => Invoice::query()
                ->with([
                    'contact:id,name',
                    'journalEntry:id,entry_number',
                    'approvedBy:id,name',
                    'payments:id,invoice_id,kind,status,amount',
                ])
                ->where('company_id', $companyId)
                ->where('type', $type)
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->get(),
            'contacts' => Contact::query()
                ->where('company_id', $companyId)
                ->whereIn('type', [$contactType, 'both'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'taxRates' => TaxRate::query()
                ->where('company_id', $companyId)
                ->orderBy('rate')
                ->get(['id', 'code', 'name', 'rate']),
            'invoiceAccounts' => Account::query()
                ->where('company_id', $companyId)
                ->where('type', $type === 'sales' ? 'revenue' : 'expense')
                ->where('is_active', true)
                ->where('is_postable', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) (Company::query()->whereKey($companyId)->value('approval_limit') ?? 5000),
            'receiptThreshold' => (float) (Company::query()->whereKey($companyId)->value('receipt_threshold') ?? 50),
            'reminders' => $type === 'sales' ? InvoiceReminder::query()
                ->with(['invoice:id,number,due_date,total,contact_id', 'invoice.contact:id,name'])
                ->where('company_id', $companyId)
                ->whereIn('status', ['draft', 'sent', 'cancelled', 'failed'])
                ->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'sent' THEN 1 WHEN 'cancelled' THEN 2 WHEN 'failed' THEN 3 END")
                ->orderByDesc('created_at')
                ->limit(100)
                ->get() : collect(),
        ]);
    }

    private function postedLedger(int $companyId)
    {
        return JournalEntry::query()
            ->with(['lines.account'])
            ->where('company_id', $companyId)
            ->where('status', 'posted')
            ->get();
    }

    public function storeInvoice(
        Request $request,
        AccountingService $accounting,
        AuditTrailService $audit,
        InvoiceVerificationService $verifier
    ) {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $type = $request->input('type');
        abort_unless(in_array($type, ['sales', 'purchase'], true), 422);
        $accountType = $type === 'sales' ? 'revenue' : 'expense';

        $data = $request->validate([
            'contact_id' => ['required', 'integer'],
            'supplier_invoice_number' => [Rule::requiredIf($type === 'purchase'), 'nullable', 'string', 'max:60'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'source' => ['nullable', Rule::in(['ai_capture'])],
            'extraction_id' => ['nullable', 'integer'],
            'invoice_file' => [Rule::requiredIf($request->input('source') === 'ai_capture' && ! $request->filled('extraction_id')), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')
                    ->where('company_id', $companyId)
                    ->where('type', $accountType)
                    ->where('is_active', true)
                    ->where('is_postable', true),
            ],
            'lines.*.tax_rate_id' => [
                'required',
                'integer',
                Rule::exists('tax_rates', 'id')->where('company_id', $companyId),
            ],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:999999999999.999'],
            'lines.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
        ]);

        $extraction = null;
        $ocrExtracted = null;
        $extractionFileHash = null;
        if ($request->filled('extraction_id')) {
            $extraction = DB::table('local_invoice_extractions')
                ->where('id', $data['extraction_id'])
                ->where('company_id', $companyId)
                ->where('user_id', $request->user()->id)
                ->where('status', 'reviewed')
                ->first();
            abort_unless((bool) $extraction, 404);
            if ($request->hasFile('invoice_file')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice_file' => 'Choose an existing extraction or upload a new file, not both.',
                ]);
            }
            abort_unless(Storage::disk('local')->exists($extraction->path), 404);
            $extractionFileHash = hash_file('sha256', Storage::disk('local')->path($extraction->path)) ?: null;
            $originalExtraction = json_decode($extraction->result, true)['data'] ?? [];
            $ocrExtracted = array_filter([
                'supplier_invoice_number' => $originalExtraction['invoice_number'] ?? null,
                'issue_date' => $originalExtraction['invoice_date'] ?? null,
                'total' => $originalExtraction['total_amount'] ?? null,
            ], static fn ($value) => $value !== null && $value !== '');
        }

        $contactType = $type === 'sales' ? 'customer' : 'supplier';
        $contactExists = Contact::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereIn('type', [$contactType, 'both'])
            ->whereKey($data['contact_id'])
            ->exists();

        if (! $contactExists) {
            return back()->withErrors(['contact_id' => 'Choose an active contact of the correct type.'])->withInput();
        }

        $taxRates = TaxRate::query()->where('company_id', $companyId)->get()->keyBy('id');
        $invoiceLines = [];
        foreach ($data['lines'] as $index => $line) {
            $quantity = round((float) $line['quantity'], 3);
            $unitPrice = round((float) $line['unit_price'], 3);
            $taxRateRecord = $taxRates->get($line['tax_rate_id']);
            if (! $taxRateRecord) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "lines.{$index}.tax_rate_id" => 'The selected tax rate is no longer available.',
                ]);
            }
            $taxRate = (float) $taxRateRecord->rate;
            $netAmount = round($quantity * $unitPrice, 3);
            if ($netAmount <= 0) {
                return back()->withErrors([
                    "lines.{$index}.unit_price" => 'Each line must have a positive net amount after rounding.',
                ])->withInput();
            }
            $invoiceLines[] = [
                'account_id' => (int) $line['account_id'],
                'tax_rate_id' => (int) $line['tax_rate_id'],
                'tax_rate' => $taxRate,
                'description' => $line['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'net_amount' => $netAmount,
                'tax_amount' => round($quantity * $unitPrice * $taxRate / 100, 3),
            ];
        }
        $subtotal = round(array_sum(array_column($invoiceLines, 'net_amount')), 3);
        $taxTotal = round(array_sum(array_column($invoiceLines, 'tax_amount')), 3);
        if ($subtotal > 999999999999.999 || $taxTotal > 999999999999.999) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'lines' => 'The invoice total exceeds the supported amount.',
            ]);
        }
        $total = round($subtotal + $taxTotal, 3);
        if ($total > 999999999999.999) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'lines' => 'The invoice total exceeds the supported amount.',
            ]);
        }
        $verification = null;
        if ($type === 'purchase') {
            $verification = $verifier->verify([
                'contact_id' => $data['contact_id'],
                'supplier_invoice_number' => $data['supplier_invoice_number'],
                'issue_date' => $data['issue_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'lines' => $invoiceLines,
                'existing_file_hash' => $extractionFileHash,
                'ocr_extracted' => $ocrExtracted,
            ], $request->file('invoice_file'), $companyId);

            if ($verification['errors']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice_verification' => $verification['errors'],
                ]);
            }
        }
        $user = $request->user();
        $attachmentPath = $extraction?->path;
        if ($request->hasFile('invoice_file')) {
            $attachmentPath = $request->file('invoice_file')->store('private/invoices', 'local');
        }

        try {
            DB::transaction(function () use ($companyId, $type, $data, $accounting, $audit, $invoiceLines, $subtotal, $taxTotal, $total, $user, $attachmentPath, $verification, $ocrExtracted) {
            $number = $accounting->nextNumber(
                $companyId,
                $type === 'sales' ? 'SALE' : 'PURCH',
                $type === 'sales' ? 'SI' : 'PI',
                Carbon::parse($data['issue_date'])->year
            );

            $invoice = Invoice::create([
                'company_id' => $companyId,
                'type' => $type,
                'doc_kind' => 'invoice',
                'contact_id' => $data['contact_id'],
                'number' => $number,
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'supplier_invoice_number_normalized' => $type === 'purchase'
                    ? InvoiceVerificationService::normalizeNumber((string) $data['supplier_invoice_number'])
                    : null,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'status' => 'draft',
                'attachment_path' => $attachmentPath,
                'file_hash' => $verification['file_hash'] ?? null,
                'risk_score' => $verification['risk_score'] ?? 0,
                'risk_flags' => $verification['warnings'] ?? [],
                'ocr_extracted' => $ocrExtracted,
                'created_by' => $user->id,
                'created_at' => now(),
            ]);
            foreach ($invoiceLines as $line) {
                InvoiceLine::create([
                    'invoice_id' => $invoice->id,
                    'account_id' => $line['account_id'],
                    'tax_rate_id' => $line['tax_rate_id'],
                    'tax_rate' => $line['tax_rate'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }

            $audit->record($companyId, 'invoices', $invoice->id, 'created', null, $invoice->only([
                'number', 'type', 'contact_id', 'subtotal', 'tax_total', 'total', 'status',
            ]) + [
                'lines' => array_map(static fn (array $line) => [
                    'account_id' => $line['account_id'],
                    'tax_rate_id' => $line['tax_rate_id'],
                    'tax_rate' => number_format($line['tax_rate'], 2, '.', ''),
                    'description' => $line['description'],
                    'quantity' => number_format($line['quantity'], 3, '.', ''),
                    'unit_price' => number_format($line['unit_price'], 3, '.', ''),
                    'net_amount' => number_format($line['net_amount'], 3, '.', ''),
                    'tax_amount' => number_format($line['tax_amount'], 3, '.', ''),
                ], $invoiceLines),
            ]);
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            $message = $exception->getMessage();
            $duplicateSupplierNumber = str_contains($message, 'inv_supplier_no_normalized_unique')
                || str_contains($message, 'inv_supplier_no_unique');
            $duplicateAttachment = str_contains($message, 'inv_company_filehash_unique');
            if ($duplicateSupplierNumber || $duplicateAttachment) {
                if ($attachmentPath && $attachmentPath !== $extraction?->path) {
                    Storage::disk('local')->delete($attachmentPath);
                }
                $duplicateMessage = $duplicateAttachment
                    ? 'This attachment is already linked to an invoice. Check Purchases before uploading it again.'
                    : 'This supplier invoice number is already used. Check Purchases or correct the number from the document.';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice_verification' => $duplicateMessage,
                ]);
            }
            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route($type === 'purchase' ? 'ai-capture' : 'sales'),
            ], 201);
        }

        return redirect()->route($type === 'sales' ? 'sales' : 'purchases')
            ->with('status', 'Invoice saved as a draft.');
    }

    public function showInvoice(Invoice $invoice): View
    {
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);

        return view('app.invoice-show', [
            'invoice' => $invoice->load(['contact', 'lines.account', 'lines.taxRate', 'journalEntry', 'payments']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
        ]);
    }

    public function editInvoice(Invoice $invoice): RedirectResponse
    {
        return redirect()->route('invoices.show', $invoice);
    }

    public function updateDraftInvoice(Request $request, Invoice $invoice, AuditTrailService $audit, InvoiceVerificationService $verifier): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        if (! in_array($invoice->status, ['draft', 'pending'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Only draft or pending invoices can be edited.']);
        }

        $data = $request->validate([
            'contact_id' => ['required', 'integer'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:60'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.account_id' => ['required', 'integer'],
            'lines.*.tax_rate_id' => ['required', 'integer'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:999999999999.999'],
            'lines.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
        ]);

        $subtotal = 0.0;
        $taxTotal = 0.0;
        $lineData = [];
        foreach ($data['lines'] as $line) {
            $account = Account::query()->where('company_id', $companyId)->whereKey($line['account_id'])->where('type', $invoice->type === 'sales' ? 'revenue' : 'expense')->where('is_active', true)->where('is_postable', true)->first();
            $taxRate = TaxRate::query()->where('company_id', $companyId)->whereKey($line['tax_rate_id'])->first();
            if (! $account || ! $taxRate) {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Choose valid company accounts and tax rates.']);
            }
            $quantity = round((float) $line['quantity'], 3);
            $unitPrice = round((float) $line['unit_price'], 3);
            $net = round($quantity * $unitPrice, 3);
            $tax = round($net * (float) $taxRate->rate / 100, 3);
            $subtotal += $net;
            $taxTotal += $tax;
            $lineData[] = [
                'account_id' => $account->id,
                'tax_rate_id' => $taxRate->id,
                'tax_rate' => (float) $taxRate->rate,
                'description' => $line['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ];
        }
        $subtotal = round($subtotal, 3);
        $taxTotal = round($taxTotal, 3);

        $verification = null;
        if ($invoice->type === 'purchase') {
            $verification = $verifier->verify([
                'invoice_id' => $invoice->id,
                'existing_file_hash' => $invoice->file_hash,
                'contact_id' => $data['contact_id'],
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'issue_date' => $data['issue_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => round($subtotal + $taxTotal, 3),
                'lines' => $lineData,
                'ocr_extracted' => $invoice->ocr_extracted,
            ], null, $companyId);

            if ($verification['errors']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice_verification' => $verification['errors'],
                ]);
            }
        }

        DB::transaction(function () use ($invoice, $data, $subtotal, $taxTotal, $lineData, $companyId, $audit, $verification): void {
            $oldData = $invoice->only(['supplier_invoice_number', 'issue_date', 'due_date', 'subtotal', 'tax_total', 'total']);
            $invoice->update([
                'contact_id' => $data['contact_id'],
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'supplier_invoice_number_normalized' => $invoice->type === 'purchase'
                    ? InvoiceVerificationService::normalizeNumber((string) $data['supplier_invoice_number'])
                    : null,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => round($subtotal + $taxTotal, 3),
                'risk_score' => $verification['risk_score'] ?? $invoice->risk_score,
                'risk_flags' => $verification['warnings'] ?? $invoice->risk_flags,
            ]);
            $invoice->lines()->delete();
            foreach ($lineData as $line) {
                InvoiceLine::create(['invoice_id' => $invoice->id] + $line);
            }
            $audit->record($companyId, 'invoices', $invoice->id, 'updated', $oldData, $invoice->only(['supplier_invoice_number', 'issue_date', 'due_date', 'subtotal', 'tax_total', 'total']));
        });

        return redirect()->route('invoices.show', $invoice);
    }

    public function destroyDraftInvoice(Invoice $invoice, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        if (! in_array($invoice->status, ['draft', 'pending'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Only draft or pending invoices can be deleted.']);
        }

        DB::transaction(function () use ($invoice, $companyId, $audit): void {
            $oldData = $invoice->only(['number', 'status', 'total']);
            $invoice->lines()->delete();
            $invoice->delete();
            $audit->record($companyId, 'invoices', $invoice->id, 'deleted', $oldData, null);
        });

        return redirect()->route($invoice->type === 'sales' ? 'sales' : 'purchases');
    }

    public function storeInvoiceNote(Request $request, Invoice $invoice, AccountingService $accounting, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        if ($invoice->status !== 'open') {
            throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Credit notes require an open posted invoice.']);
        }

        $data = $request->validate([
            'doc_kind' => ['required', Rule::in(['credit_note'])],
            'percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'issue_date' => ['required', 'date'],
        ]);

        $percentage = round((float) $data['percentage'], 3);
        $existingPercentage = 0.0;
        foreach (Invoice::query()->where('related_invoice_id', $invoice->id)->where('doc_kind', 'credit_note')->get() as $note) {
            $existingPercentage += round((float) $note->subtotal / (float) $invoice->subtotal * 100, 3);
        }
        if ($existingPercentage + $percentage > 100.0005) {
            throw \Illuminate\Validation\ValidationException::withMessages(['percentage' => 'Credit notes cannot exceed the original invoice balance.']);
        }

        DB::transaction(function () use ($companyId, $invoice, $data, $percentage, $accounting, $audit): void {
            $number = $accounting->nextNumber($companyId, 'CNOTE', 'CN', Carbon::parse($data['issue_date'])->year);
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $lines = [];
            foreach ($invoice->lines as $line) {
                $net = round((float) $line->net_amount * $percentage / 100, 3);
                $tax = round((float) $line->tax_amount * $percentage / 100, 3);
                $subtotal += $net;
                $taxTotal += $tax;
                $lines[] = [
                    'account_id' => $line->account_id,
                    'tax_rate_id' => $line->tax_rate_id,
                    'tax_rate' => (float) $line->tax_rate,
                    'description' => $line->description,
                    'quantity' => round((float) $line->quantity * $percentage / 100, 3),
                    'unit_price' => (float) $line->unit_price,
                ];
            }
            $subtotal = round($subtotal, 3);
            $taxTotal = round($taxTotal, 3);
            $note = Invoice::create([
                'company_id' => $companyId,
                'type' => $invoice->type,
                'doc_kind' => 'credit_note',
                'related_invoice_id' => $invoice->id,
                'contact_id' => $invoice->contact_id,
                'number' => $number,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['issue_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => round($subtotal + $taxTotal, 3),
                'status' => 'draft',
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);
            foreach ($lines as $line) {
                InvoiceLine::create(['invoice_id' => $note->id] + $line);
            }
            $audit->record($companyId, 'invoices', $note->id, 'created', null, ['doc_kind' => 'credit_note', 'related_invoice_id' => $invoice->id, 'percentage' => $percentage]);
        });

        return redirect()->route($invoice->type === 'sales' ? 'sales' : 'purchases')->with('status', 'Credit note created as a draft.');
    }

    public function approveInvoice(
        Request $request,
        Invoice $invoice,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        $companyApprovalLimit = (float) Company::query()->whereKey($companyId)->value('approval_limit');
        if ((float) $invoice->total > $companyApprovalLimit) {
            $this->requireAdmin();
        } else {
            $this->requireAccountant();
        }

        DB::transaction(function () use ($invoice, $request, $companyId, $accounting, $audit, $companyApprovalLimit) {
            $lockedInvoice = Invoice::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! in_array($lockedInvoice->status, ['draft', 'pending'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Only draft or pending invoices can be approved.',
                ]);
            }

            if ((float) $lockedInvoice->total > $companyApprovalLimit && $request->user()->role !== 'admin') {
                abort(403, 'Invoices above the company approval limit require a company administrator.');
            }

            if ((int) $lockedInvoice->created_by === (int) $request->user()->id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'The invoice creator cannot approve their own invoice.',
                ]);
            }

            $tax = (float) $lockedInvoice->tax_total;
            $subtotal = (float) $lockedInvoice->subtotal;
            $total = (float) $lockedInvoice->total;
            $contactId = (int) $lockedInvoice->contact_id;
            $invoiceLines = InvoiceLine::query()
                ->with('account')
                ->where('invoice_id', $lockedInvoice->id)
                ->get();

            if ($invoiceLines->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'An invoice without line items cannot be approved.',
                ]);
            }

            $expectedAccountType = $lockedInvoice->type === 'sales' ? 'revenue' : 'expense';
            foreach ($invoiceLines as $invoiceLine) {
                $lineAccount = $invoiceLine->account;
                if (
                    ! $lineAccount
                    || (int) $lineAccount->company_id !== $companyId
                    || $lineAccount->type !== $expectedAccountType
                    || ! $lineAccount->is_active
                    || ! $lineAccount->is_postable
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'invoice' => 'An invoice line uses an unavailable or incompatible account.',
                    ]);
                }
            }

            $lineSubtotal = round((float) $invoiceLines->sum('net_amount'), 3);
            $lineTaxTotal = round((float) $invoiceLines->sum('tax_amount'), 3);
            if (
                abs($lineSubtotal - $subtotal) > 0.0005
                || abs($lineTaxTotal - $tax) > 0.0005
                || abs(round($subtotal + $tax, 3) - $total) > 0.0005
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Invoice totals do not match its saved line items.',
                ]);
            }

            if ($lockedInvoice->type === 'sales') {
                $lines = [[
                    'account_id' => $accounting->accountId($companyId, '1100'),
                    'contact_id' => $contactId,
                    'description' => 'Accounts receivable',
                    'debit' => $total,
                    'credit' => 0,
                ]];
                foreach ($invoiceLines as $invoiceLine) {
                    $lines[] = [
                        'account_id' => $invoiceLine->account_id,
                        'contact_id' => $contactId,
                        'description' => $invoiceLine->description,
                        'debit' => 0,
                        'credit' => (float) $invoiceLine->net_amount,
                    ];
                }
                if ($tax > 0) {
                    $lines[] = [
                        'account_id' => $accounting->accountId($companyId, '2200'),
                        'contact_id' => $contactId,
                        'description' => 'Output tax',
                        'debit' => 0,
                        'credit' => $tax,
                    ];
                }
            } else {
                $lines = [];
                foreach ($invoiceLines as $invoiceLine) {
                    $lines[] = [
                        'account_id' => $invoiceLine->account_id,
                        'contact_id' => $contactId,
                        'description' => $invoiceLine->description,
                        'debit' => $lockedInvoice->doc_kind === 'credit_note' ? 0 : (float) $invoiceLine->net_amount,
                        'credit' => $lockedInvoice->doc_kind === 'credit_note' ? (float) $invoiceLine->net_amount : 0,
                    ];
                }
                if ($tax > 0) {
                    $lines[] = [
                        'account_id' => $accounting->accountId($companyId, '1300'),
                        'contact_id' => $contactId,
                        'description' => 'Input tax',
                        'debit' => $lockedInvoice->doc_kind === 'credit_note' ? 0 : $tax,
                        'credit' => $lockedInvoice->doc_kind === 'credit_note' ? $tax : 0,
                    ];
                }
                $lines[] = [
                    'account_id' => $accounting->accountId($companyId, '2000'),
                    'contact_id' => $contactId,
                    'description' => 'Accounts payable',
                    'debit' => $lockedInvoice->doc_kind === 'credit_note' ? $total : 0,
                    'credit' => $lockedInvoice->doc_kind === 'credit_note' ? 0 : $total,
                ];
            }

            $entry = $accounting->createPostedEntry(
                $companyId,
                $request->user(),
                'Invoice ' . $lockedInvoice->number,
                Carbon::parse($lockedInvoice->issue_date)->toDateString(),
                'invoice',
                $lines
            );

            $oldData = $lockedInvoice->only(['status', 'journal_entry_id', 'approved_by']);
            $lockedInvoice->update([
                'status' => 'open',
                'journal_entry_id' => $entry->id,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $audit->record($companyId, 'invoices', $lockedInvoice->id, 'approved', $oldData, [
                'status' => 'open',
                'journal_entry_id' => $entry->id,
                'entry_number' => $entry->entry_number,
            ]);
        });

        return back()->with('status', 'Invoice approved and posted.');
    }

    public function voidInvoice(
        Request $request,
        Invoice $invoice,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAdmin();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        DB::transaction(function () use ($invoice, $companyId, $request, $data, $accounting, $audit): void {
            $locked = Invoice::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'open' || ! $locked->journal_entry_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Only posted, open invoices can be voided. Drafts should be edited or removed before posting.',
                ]);
            }
            $hasPostedPayments = Payment::query()->where('company_id', $companyId)
                ->where('invoice_id', $locked->id)->where('status', 'posted')->exists();
            if ($hasPostedPayments) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'This invoice has posted payments. Issue a credit note or reverse the payments first.',
                ]);
            }
            $original = JournalEntry::query()->with('lines')
                ->where('company_id', $companyId)->lockForUpdate()->findOrFail($locked->journal_entry_id);
            if ($original->status !== 'posted' || $original->reversedByEntry()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'The original journal entry is not eligible for reversal.',
                ]);
            }
            $reversalLines = $original->lines->map(fn (JournalLine $line) => [
                'account_id' => (int) $line->account_id,
                'contact_id' => $line->contact_id,
                'description' => 'Reversal: ' . ($line->description ?: $original->memo),
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
            ])->all();
            $reversal = $accounting->createPostedEntry(
                $companyId,
                $request->user(),
                'Reversal of invoice ' . $locked->number . ' — ' . $data['reason'],
                now()->toDateString(),
                'reversal',
                $reversalLines,
                (int) $original->id
            );
            $oldData = $locked->only(['status', 'void_entry_id', 'void_reason']);
            $locked->update([
                'status' => 'voided',
                'void_entry_id' => $reversal->id,
                'void_reason' => $data['reason'],
                'voided_by' => $request->user()->id,
                'voided_at' => now(),
            ]);
            $audit->record($companyId, 'invoices', $locked->id, 'voided', $oldData, [
                'status' => 'voided',
                'void_entry_id' => $reversal->id,
                'reversal_number' => $reversal->entry_number,
            ], $data['reason']);
        });

        return back()->with('status', 'Invoice voided. A reversing journal entry was posted.');
    }

    public function payments(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.payments', [
            'payments' => Payment::query()
                ->with(['contact:id,name', 'invoice:id,number', 'journalEntry:id,entry_number'])
                ->where('company_id', $companyId)
                ->orderByDesc('tx_date')
                ->orderByDesc('id')
                ->get(),
            'bankAccounts' => BankAccount::query()
                ->where('company_id', $companyId)
                ->orderBy('name')
                ->get(['id', 'name']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) (Company::query()->whereKey($companyId)->value('approval_limit') ?? 5000),
            'openInvoices' => Invoice::query()
                ->with('contact:id,name')
                ->where('company_id', $companyId)
                ->where('status', 'open')
                ->orderBy('number')
                ->get(['id', 'number', 'type', 'contact_id', 'total'])
                ->filter(function ($invoice) {
                    /** @var Invoice $invoice */
                    $kind = $invoice->type === 'sales' ? 'payment_in' : 'payment_out';
                    $paid = (float) $invoice->payments()
                        ->where('kind', $kind)
                        ->where('status', 'posted')
                        ->sum('amount');

                    return (float) $invoice->total > $paid;
                })
                ->values(),
        ]);
    }

    public function storePayment(
        Request $request,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $data = $request->validate([
            'kind' => ['required', Rule::in(['payment_in', 'payment_out', 'expense'])],
            'invoice_id' => ['nullable', 'integer'],
            'contact_id' => ['nullable', 'integer'],
            'tx_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
            'method' => ['required', Rule::in(['cash', 'cliq', 'bank_transfer', 'cheque', 'card'])],
            'bank_account_id' => [Rule::requiredIf($request->input('method') !== 'cash'), 'nullable', 'integer'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $kind = $data['kind'];
        $amount = round((float) $data['amount'], 3);
        $receiptThreshold = (float) (Company::query()->whereKey($companyId)->value('receipt_threshold') ?? 50);
        if ($amount > $receiptThreshold && ! $request->hasFile('receipt')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'receipt' => 'A receipt is required when the payment exceeds the company receipt threshold.',
            ]);
        }

        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('private/payments', 'local')
            : null;

        DB::transaction(function () use ($companyId, $data, $kind, $amount, $accounting, $audit, $request, $receiptPath) {
            $invoice = null;
            $contactId = $data['contact_id'] ?? null;

            if ($kind === 'expense') {
                if (! empty($data['invoice_id'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'invoice_id' => 'Expenses cannot be linked to an invoice.',
                    ]);
                }
                if ($contactId && ! Contact::query()
                    ->where('company_id', $companyId)
                    ->whereKey($contactId)
                    ->where('is_active', true)
                    ->whereIn('type', ['supplier', 'both'])
                    ->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'contact_id' => 'Choose an active supplier belonging to your company.',
                    ]);
                }
            } else {
                $invoice = Invoice::query()
                    ->where('company_id', $companyId)
                    ->whereKey($data['invoice_id'] ?? 0)
                    ->where('type', $kind === 'payment_in' ? 'sales' : 'purchase')
                    ->where('status', 'open')
                    ->lockForUpdate()
                    ->first();

                if (! $invoice) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'invoice_id' => 'Choose an open invoice of the matching type.',
                    ]);
                }

                $contactId = $invoice->contact_id;
                $alreadyPaid = (float) Payment::query()
                    ->where('invoice_id', $invoice->id)
                    ->where('kind', $kind)
                    ->where('status', 'posted')
                    ->sum('amount');

                if ($amount > (float) $invoice->total - $alreadyPaid + 0.0005) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Payment cannot exceed the remaining invoice balance.',
                    ]);
                }
            }

            if (! empty($data['bank_account_id']) && ! BankAccount::query()
                ->where('company_id', $companyId)
                ->whereKey($data['bank_account_id'])
                ->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bank_account_id' => 'Choose a bank account belonging to your company.',
                ]);
            }

            $cashId = $accounting->accountId($companyId, '1000');
            $counterCode = match ($kind) {
                'payment_in' => '1100',
                'payment_out' => '2000',
                default => '6000',
            };
            $counterId = $accounting->accountId($companyId, $counterCode);
            $lines = $kind === 'payment_in'
                ? [
                    ['account_id' => $cashId, 'contact_id' => $contactId, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $counterId, 'contact_id' => $contactId, 'debit' => 0, 'credit' => $amount],
                ]
                : [
                    ['account_id' => $counterId, 'contact_id' => $contactId, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $cashId, 'contact_id' => $contactId, 'debit' => 0, 'credit' => $amount],
                ];

            $entry = $accounting->createPostedEntry(
                $companyId,
                $request->user(),
                ucfirst(str_replace('_', ' ', $data['kind'])) . ($invoice ? ' for ' . $invoice->number : ''),
                $data['tx_date'],
                'payment',
                $lines
            );

            $payment = Payment::create([
                'company_id' => $companyId,
                'kind' => $data['kind'],
                'contact_id' => $contactId,
                'invoice_id' => $invoice?->id,
                'account_id' => $counterId,
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'journal_entry_id' => $entry->id,
                'tx_date' => $data['tx_date'],
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'receipt_path' => $receiptPath,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);

            $audit->record($companyId, 'payments', $payment->id, 'created', null, [
                'kind' => $payment->kind,
                'invoice_id' => $payment->invoice_id,
                'amount' => $payment->amount,
                'journal_entry_id' => $entry->id,
            ]);
        });

        return redirect()->route('payments')->with('status', 'Payment recorded and journal entry posted.');
    }

    public function downloadPaymentReceipt(Payment $payment)
    {
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $payment->company_id === $companyId, 404);
        abort_if(! $payment->receipt_path, 404);

        return Storage::disk('local')->download($payment->receipt_path);
    }

    public function bankReconciliation(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.bank-reconciliation', [
            'bankAccounts' => BankAccount::query()->where('company_id', $companyId)->orderBy('name')->get(),
            'payments' => Payment::query()
                ->where('company_id', $companyId)
                ->where('status', 'posted')
                ->where('method', 'bank_transfer')
                ->orderByDesc('tx_date')
                ->get(),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
        ]);
    }

    public function storeBankReconciliation(Request $request): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $data = $request->validate([
            'bank_account_id' => ['required', 'integer'],
            'statement_date' => ['required', 'date'],
            'opening_balance' => ['required', 'numeric'],
            'closing_balance' => ['required', 'numeric'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer'],
        ]);

        $bank = BankAccount::query()->where('company_id', $companyId)->find($data['bank_account_id']);
        if (! $bank) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bank_account_id' => 'Choose a bank account belonging to your company.']);
        }

        $payments = Payment::query()
            ->where('company_id', $companyId)
            ->where('bank_account_id', $bank->id)
            ->where('status', 'posted')
            ->whereKey($data['payment_ids'])
            ->lockForUpdate()
            ->get();

        if ($payments->count() !== count(array_unique($data['payment_ids']))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment_ids' => 'Choose only outstanding company payments.']);
        }

        if (BankReconciliationItem::whereIn('payment_id', $payments->pluck('id'))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment_ids' => 'One or more payments have already been reconciled.']);
        }

        $opening = round((float) $data['opening_balance'], 3);
        $cleared = round((float) $payments->sum(function (Payment $payment) {
            return $payment->kind === 'payment_in' ? (float) $payment->amount : -(float) $payment->amount;
        }), 3);
        $expectedClosing = round($opening + $cleared, 3);
        $closing = round((float) $data['closing_balance'], 3);

        if (abs($expectedClosing - $closing) > 0.0005) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'closing_balance' => 'The closing balance does not match the opening balance plus cleared payments.',
            ]);
        }

        DB::transaction(function () use ($companyId, $bank, $data, $opening, $closing, $cleared, $payments) {
            $reconciliation = BankReconciliation::create([
                'company_id' => $companyId,
                'bank_account_id' => $bank->id,
                'statement_date' => $data['statement_date'],
                'opening_balance' => $opening,
                'closing_balance' => $closing,
                'cleared_total' => $cleared,
                'created_by' => auth()->id(),
                'completed_at' => now(),
                'created_at' => now(),
            ]);

            foreach ($payments as $payment) {
                BankReconciliationItem::create([
                    'bank_reconciliation_id' => $reconciliation->id,
                    'payment_id' => $payment->id,
                    'signed_amount' => $payment->kind === 'payment_in' ? $payment->amount : -$payment->amount,
                ]);
            }
        });

        return redirect()->route('bank-reconciliation')->with('status', 'Bank reconciliation completed.');
    }

    public function accounting(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.accounting', [
            'entries' => JournalEntry::query()
                ->with('lines')
                ->where('company_id', $companyId)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'accounts' => Account::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'type']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) (Company::query()->whereKey($companyId)->value('approval_limit') ?? 5000),
        ]);
    }

    public function storeJournalEntry(
        Request $request,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'memo' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2', 'max:20'],
            'lines.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', $companyId)->where('is_active', true),
            ],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:999999999999.999'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:999999999999.999'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $lines = [];
        foreach ($data['lines'] as $line) {
            $debit = round((float) $line['debit'], 3);
            $credit = round((float) $line['credit'], 3);
            if (($debit > 0) === ($credit > 0)) {
                return back()->withErrors(['lines' => 'Each line must contain either a debit or a credit, not both.'])->withInput();
            }
            $lines[] = [
                'account_id' => (int) $line['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? null,
            ];
        }

        DB::transaction(function () use ($companyId, $data, $lines, $accounting, $audit, $request) {
            $entry = $accounting->createPostedEntry(
                $companyId,
                $request->user(),
                $data['memo'],
                $data['entry_date'],
                'manual',
                $lines
            );

            $audit->record($companyId, 'journal_entries', $entry->id, 'created', null, [
                'entry_number' => $entry->entry_number,
                'memo' => $entry->memo,
                'status' => $entry->status,
                'line_count' => count($lines),
            ]);
        });

        return redirect()->route('accounting')->with('status', 'Balanced journal entry posted.');
    }

    public function reports(): View
    {
        $companyId = (int) auth()->user()->company_id;
        $period = FiscalPeriod::query()
            ->where('company_id', $companyId)
            ->where('year', now()->year)
            ->where('month', now()->month)
            ->first();

        $postedInvoices = Invoice::query()
            ->where('company_id', $companyId)
            ->where('status', 'open')
            ->whereBetween('issue_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);

        $salesTax = (clone $postedInvoices)->where('type', 'sales')->sum('tax_total');
        $purchaseTax = (clone $postedInvoices)->where('type', 'purchase')->sum('tax_total');
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $ledgerLines = JournalLine::query()
            ->with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($query) use ($companyId, $monthStart, $monthEnd) {
                $query->where('company_id', $companyId)
                    ->where('status', 'posted')
                    ->whereBetween('entry_date', [$monthStart->toDateString(), $monthEnd->toDateString()]);
            })
            ->get();

        $ledgerTotals = (object) [
            'revenue' => $ledgerLines->where('account.type', 'revenue')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
            'cost_of_sales' => $ledgerLines->filter(fn (JournalLine $line) => $line->account->code === '5000')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
            'operating_expenses' => $ledgerLines->filter(fn (JournalLine $line) => $line->account->type === 'expense' && $line->account->code !== '5000')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
        ];
        $balanceLines = JournalLine::query()
            ->with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($query) use ($companyId) {
                $query->where('company_id', $companyId)->where('status', 'posted');
            })
            ->get();

        $balanceTotals = (object) [
            'assets' => $balanceLines->filter(fn (JournalLine $line) => $line->account->type === 'asset')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
            'liabilities' => $balanceLines->filter(fn (JournalLine $line) => $line->account->type === 'liability')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
            'equity' => $balanceLines->filter(fn (JournalLine $line) => $line->account->type === 'equity')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
            'all_revenue' => $balanceLines->filter(fn (JournalLine $line) => $line->account->type === 'revenue')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
            'all_expenses' => $balanceLines->filter(fn (JournalLine $line) => $line->account->type === 'expense')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
            'cash' => $balanceLines->filter(fn (JournalLine $line) => $line->account->code === '1000')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
            'receivables' => $balanceLines->filter(fn (JournalLine $line) => $line->account->code === '1100')->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit),
            'payables' => $balanceLines->filter(fn (JournalLine $line) => $line->account->code === '2000')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
            'tax_payable' => $balanceLines->filter(fn (JournalLine $line) => $line->account->code === '2200')->sum(fn (JournalLine $line) => (float) $line->credit - (float) $line->debit),
        ];

        return view('app.reports', [
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) (Company::query()->whereKey($companyId)->value('approval_limit') ?? 5000),
            'period' => $period,
            'salesTax' => (float) $salesTax,
            'purchaseTax' => (float) $purchaseTax,
            'netTax' => (float) $salesTax - (float) $purchaseTax,
            'periods' => FiscalPeriod::query()
                ->where('company_id', $companyId)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->get(),
            'revenue' => (float) ($ledgerTotals->revenue ?? 0),
            'costOfSales' => (float) ($ledgerTotals->cost_of_sales ?? 0),
            'operatingExpenses' => (float) ($ledgerTotals->operating_expenses ?? 0),
            'balance' => [
                'assets' => (float) ($balanceTotals->assets ?? 0),
                'liabilities' => (float) ($balanceTotals->liabilities ?? 0),
                'equity' => (float) ($balanceTotals->equity ?? 0)
                    + (float) ($balanceTotals->all_revenue ?? 0)
                    - (float) ($balanceTotals->all_expenses ?? 0),
                'cash' => (float) ($balanceTotals->cash ?? 0),
                'receivables' => (float) ($balanceTotals->receivables ?? 0),
                'payables' => (float) ($balanceTotals->payables ?? 0),
                'tax_payable' => (float) ($balanceTotals->tax_payable ?? 0),
            ],
            'invoices' => Invoice::query()
                ->with('contact:id,name')
                ->where('company_id', $companyId)
                ->where('status', 'open')
                ->orderByDesc('issue_date')
                ->get(),
        ]);
    }

    public function exportReport()
    {
        $companyId = (int) auth()->user()->company_id;
        $invoices = Invoice::query()
            ->with('contact:id,name')
            ->where('company_id', $companyId)
            ->orderBy('issue_date')
            ->get();

        return response()->streamDownload(function () use ($invoices) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Number', 'Type', 'Contact', 'Issue date', 'Due date', 'Subtotal', 'Tax', 'Total', 'Status']);
            foreach ($invoices as $invoice) {
                fputcsv($output, [
                    $invoice->number,
                    $invoice->type,
                    $invoice->contact?->name,
                    Carbon::parse($invoice->issue_date)->toDateString(),
                    Carbon::parse($invoice->due_date)->toDateString(),
                    $invoice->subtotal,
                    $invoice->tax_total,
                    $invoice->total,
                    $invoice->status,
                ]);
            }
            fclose($output);
        }, 'mizan-invoices.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function filePeriod(Request $request, FiscalPeriod $period, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAdmin();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $period->company_id === $companyId, 404);

        DB::transaction(function () use ($period, $request, $companyId, $audit) {
            Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
            $lockedPeriod = FiscalPeriod::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($period->id);
            if ($lockedPeriod->status !== 'open') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'period' => 'Only an open period can be filed.',
                ]);
            }

            $oldData = $lockedPeriod->only(['status', 'filed_by', 'filed_at']);
            $lockedPeriod->update([
                'status' => 'filed',
                'filed_by' => $request->user()->id,
                'filed_at' => now(),
            ]);
            $audit->record($companyId, 'fiscal_periods', $lockedPeriod->id, 'filed', $oldData, [
                'status' => 'filed',
                'year' => $lockedPeriod->year,
                'month' => $lockedPeriod->month,
            ]);
        });

        return back()->with('status', 'VAT period filed and locked.');
    }

    public function reopenPeriod(
        Request $request,
        FiscalPeriod $period,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAdmin();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $period->company_id === $companyId, 404);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        DB::transaction(function () use ($period, $request, $companyId, $audit, $data) {
            Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
            $lockedPeriod = FiscalPeriod::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($period->id);
            if ($lockedPeriod->status !== 'filed') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'period' => 'Only a filed period can be reopened.',
                ]);
            }

            $oldData = $lockedPeriod->only(['status', 'reopened_by', 'reopened_at', 'reopen_reason']);
            $lockedPeriod->update([
                'status' => 'open',
                'reopened_by' => $request->user()->id,
                'reopened_at' => now(),
                'reopen_reason' => $data['reason'],
            ]);
            $audit->record($companyId, 'fiscal_periods', $lockedPeriod->id, 'reopened', $oldData, [
                'status' => 'open',
                'reason' => $data['reason'],
            ], $data['reason']);
        });

        return back()->with('status', 'VAT period reopened. The reason is recorded in the audit log.');
    }

    public function profile(): View
    {
        return view('app.profile');
    }

    public function settings(): View
    {
        $this->requireAdmin();
        $companyId = (int) auth()->user()->company_id;

        return view('app.settings', [
            'company' => Company::findOrFail($companyId),
            'users' => User::query()->where('company_id', $companyId)->orderBy('name')->get(),
            'auditLogs' => AuditLog::query()
                ->with('user:id,name')
                ->where('company_id', $companyId)
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
        ]);
    }

    public function updateProfile(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'required_with:current_password', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($user, $data, $audit): void {
            $oldData = ['name' => $user->name, 'email' => $user->email];
            $changes = ['name' => $data['name'], 'email' => $data['email']];
            if (! empty($data['new_password'])) {
                $changes['password'] = Hash::make($data['new_password']);
            }
            $user->update($changes);
            if ($user->company_id) {
                $audit->record((int) $user->company_id, 'users', $user->id, 'profile_updated', $oldData, [
                    'name' => $user->name,
                    'email' => $user->email,
                    'password_changed' => ! empty($data['new_password']),
                ]);
            }
        });

        return back()->with('status', 'Your profile has been updated.');
    }

    public function updateCompany(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAdmin();
        $company = Company::findOrFail(auth()->user()->company_id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'tax_number' => ['nullable', 'string', 'max:20'],
            'approval_limit' => ['required', 'numeric', 'min:0', 'max:999999999999.999'],
            'receipt_threshold' => ['required', 'numeric', 'min:0', 'max:999999999999.999'],
        ]);

        DB::transaction(function () use ($company, $data, $audit) {
            $oldData = $company->only(array_keys($data));
            $company->update($data);
            $audit->record($company->id, 'companies', $company->id, 'updated', $oldData, $data);
        });

        return back()->with('status', 'Company profile updated.');
    }

    public function inviteUser(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAdmin();
        $companyId = (int) auth()->user()->company_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'accountant', 'viewer'])],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($companyId, $data, $audit) {
            $user = User::create([
                'company_id' => $companyId,
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'created_at' => now(),
            ]);
            $audit->record($companyId, 'users', $user->id, 'created', null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]);
        });

        return back()->with('status', 'User added to this company.');
    }

    private function requireAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Administrator access is required.');
    }

    private function requireAccountant(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['admin', 'accountant'], true), 403, 'Accountant access is required.');
    }
}
