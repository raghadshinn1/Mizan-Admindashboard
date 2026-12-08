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
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Payment;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\AuditTrailService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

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

    public function updateContact(Request $request, Contact $contact, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $contact->company_id === $companyId, 404);
        $data = $request->validate([
            'type' => ['required', Rule::in(['customer', 'supplier', 'both'])],
            'name' => ['required', 'string', 'max:150'],
            'tax_number' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        DB::transaction(function () use ($contact, $companyId, $data, $audit): void {
            $lockedContact = Contact::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($contact->id);
            if ($lockedContact->type !== $data['type'] && ($lockedContact->invoices()->exists() || $lockedContact->payments()->exists())) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'type' => 'A contact type cannot change after it is used in invoices or payments.',
                ]);
            }
            $oldData = $lockedContact->only(['type', 'name', 'tax_number', 'phone', 'email']);
            $lockedContact->update($data);
            $audit->record($companyId, 'contacts', $lockedContact->id, 'updated', $oldData, $data);
        });

        return redirect()->route('contacts')->with('status', 'Contact updated.');
    }

    public function updateContactStatus(Request $request, Contact $contact, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAdmin();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $contact->company_id === $companyId, 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($contact, $companyId, $data, $audit): void {
            $lockedContact = Contact::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($contact->id);
            $oldData = ['is_active' => $lockedContact->is_active];
            $lockedContact->update(['is_active' => $data['is_active']]);
            $audit->record($companyId, 'contacts', $lockedContact->id, 'updated', $oldData, [
                'is_active' => $lockedContact->is_active,
            ]);
        });

        return redirect()->route('contacts')->with('status', 'Contact status updated.');
    }

    public function sales(): View
    {
        return $this->invoiceList('sales');
    }

    public function aiInvoiceCapture(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.ai-invoice-capture', [
            'company' => Company::query()->findOrFail($companyId),
            'contacts' => Contact::query()
                ->where('company_id', $companyId)
                ->whereIn('type', ['supplier', 'both'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'invoiceAccounts' => Account::query()
                ->where('company_id', $companyId)
                ->where('type', 'expense')
                ->where('is_active', true)
                ->where('is_postable', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'taxRates' => TaxRate::query()
                ->where('company_id', $companyId)
                ->orderBy('rate')
                ->get(['id', 'code', 'name', 'rate']),
            'invoices' => Invoice::query()
                ->with(['contact:id,name', 'createdBy:id,name', 'journalEntry:id,entry_number'])
                ->where('company_id', $companyId)
                ->where('type', 'purchase')
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) Company::query()->whereKey($companyId)->value('approval_limit'),
        ]);
    }

    public function purchases(): View
    {
        $view = $this->invoiceList('purchase');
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
                ->get(['id', 'name']));

        return $view;
    }

    public function expenses(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.expenses', [
            'expenses' => Payment::query()
                ->with(['account:id,name', 'bankAccount:id,name', 'journalEntry:id,entry_number'])
                ->where('company_id', $companyId)
                ->where('kind', 'expense')
                ->orderByDesc('tx_date')
                ->orderByDesc('id')
                ->get(),
            'bankAccounts' => BankAccount::query()->where('company_id', $companyId)->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::query()->where('company_id', $companyId)->whereIn('type', ['supplier', 'both'])
                ->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
            'receiptThreshold' => (float) Company::query()->whereKey($companyId)->value('receipt_threshold'),
        ]);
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
                    'relatedInvoice:id,number',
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
            'approvalLimit' => (float) Company::query()->whereKey($companyId)->value('approval_limit'),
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
        AuditTrailService $audit
    ): RedirectResponse|JsonResponse {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $type = $request->input('type');
        abort_unless(in_array($type, ['sales', 'purchase'], true), 422);
        $accountType = $type === 'sales' ? 'revenue' : 'expense';

        $data = $request->validate([
            'contact_id' => ['required', 'integer'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:60'],
            'source' => ['nullable', Rule::in(['ai_capture'])],
            'invoice_file' => [Rule::requiredIf($request->input('source') === 'ai_capture'), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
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
        $user = $request->user();

        $storedInvoicePath = null;

        try {
        DB::transaction(function () use ($companyId, $type, $data, $accounting, $audit, $invoiceLines, $subtotal, $taxTotal, $total, $user, &$storedInvoicePath) {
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
                'attachment_path' => null,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'status' => 'draft',
                'created_by' => $user->id,
                'created_at' => now(),
            ]);
            if (isset($data['invoice_file'])) {
                $storedInvoicePath = $data['invoice_file']->store("invoices/{$companyId}", 'local');
                if (! $storedInvoicePath) {
                    throw new \RuntimeException('The invoice attachment could not be stored.');
                }
                $invoice->update(['attachment_path' => $storedInvoicePath]);
            }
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
                'number', 'supplier_invoice_number', 'attachment_path', 'type', 'contact_id', 'subtotal', 'tax_total', 'total', 'status',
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
        } catch (Throwable $exception) {
            if ($storedInvoicePath) {
                Storage::disk('local')->delete($storedInvoicePath);
            }

            throw $exception;
        }

        if (($data['source'] ?? null) === 'ai_capture' && $request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => route('ai-capture')], 201);
        }

        $destination = ($data['source'] ?? null) === 'ai_capture'
            ? 'ai-capture'
            : ($type === 'sales' ? 'sales' : 'purchases');

        return redirect()->route($destination)
            ->with('status', 'Invoice saved as a draft.');
    }

    public function approveInvoice(
        Request $request,
        Invoice $invoice,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);

        DB::transaction(function () use ($invoice, $request, $companyId, $accounting, $audit) {
            $company = Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
            $lockedInvoice = Invoice::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! in_array($lockedInvoice->status, ['draft', 'pending'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Only draft or pending invoices can be approved.',
                ]);
            }

            if ((int) $lockedInvoice->created_by === (int) $request->user()->id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'The invoice creator cannot approve their own invoice.',
                ]);
            }

            if (
                (float) $lockedInvoice->total > (float) $company->approval_limit
                && $request->user()->role !== 'admin'
            ) {
                abort(403, 'A company admin must approve invoices above the company approval limit.');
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
                        'debit' => (float) $invoiceLine->net_amount,
                        'credit' => 0,
                    ];
                }
                if ($tax > 0) {
                    $lines[] = [
                        'account_id' => $accounting->accountId($companyId, '1300'),
                        'contact_id' => $contactId,
                        'description' => 'Input tax',
                        'debit' => $tax,
                        'credit' => 0,
                    ];
                }
                $lines[] = [
                    'account_id' => $accounting->accountId($companyId, '2000'),
                    'contact_id' => $contactId,
                    'description' => 'Accounts payable',
                    'debit' => 0,
                    'credit' => $total,
                ];
            }

            if ($lockedInvoice->doc_kind === 'credit_note') {
                $lines = array_map(static fn (array $line): array => array_merge($line, [
                    'debit' => $line['credit'],
                    'credit' => $line['debit'],
                ]), $lines);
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

    public function storeInvoiceNote(
        Request $request,
        Invoice $invoice,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAccountant();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        $data = $request->validate([
            'doc_kind' => ['required', Rule::in(['credit_note', 'debit_note'])],
            'percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
            'issue_date' => ['required', 'date'],
        ]);

        $note = DB::transaction(function () use ($invoice, $request, $companyId, $data, $accounting, $audit): Invoice {
            $baseInvoice = Invoice::query()
                ->where('company_id', $companyId)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($baseInvoice->doc_kind !== 'invoice' || $baseInvoice->status !== 'open') {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Notes can only be issued against an open posted invoice.']);
            }

            $baseInvoice->load('lines');
            if ($baseInvoice->lines->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'The original invoice has no line items.']);
            }

            $percentage = (float) $data['percentage'] / 100;
            $noteLines = [];
            foreach ($baseInvoice->lines as $sourceLine) {
                $unitPrice = round((float) $sourceLine->net_amount * $percentage, 3);
                if ($unitPrice <= 0) {
                    continue;
                }
                $noteLines[] = [
                    'account_id' => $sourceLine->account_id,
                    'tax_rate_id' => $sourceLine->tax_rate_id,
                    'tax_rate' => (float) $sourceLine->tax_rate,
                    'description' => mb_substr($data['reason'].': '.$sourceLine->description, 0, 255),
                    'quantity' => 1.000,
                    'unit_price' => $unitPrice,
                ];
            }
            if ($noteLines === []) {
                throw \Illuminate\Validation\ValidationException::withMessages(['percentage' => 'The selected percentage is too small to create a line amount.']);
            }

            $subtotal = round(array_sum(array_column($noteLines, 'unit_price')), 3);
            $taxTotal = round(array_sum(array_map(fn (array $line) => round($line['unit_price'] * $line['tax_rate'] / 100, 3), $noteLines)), 3);
            $total = round($subtotal + $taxTotal, 3);

            if ($data['doc_kind'] === 'credit_note') {
                $paymentKind = $baseInvoice->type === 'sales' ? 'payment_in' : 'payment_out';
                $paid = (float) Payment::query()->where('invoice_id', $baseInvoice->id)->where('kind', $paymentKind)->where('status', 'posted')->sum('amount');
                $existingCredits = (float) Invoice::query()->where('related_invoice_id', $baseInvoice->id)
                    ->where('doc_kind', 'credit_note')->where('status', '<>', 'voided')->sum('total');
                if ($total > (float) $baseInvoice->total - $paid - $existingCredits + 0.0005) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['percentage' => 'Credit notes cannot exceed the unpaid balance of the original invoice.']);
                }
            }

            $prefix = match ([$baseInvoice->type, $data['doc_kind']]) {
                ['sales', 'credit_note'] => 'SCN',
                ['sales', 'debit_note'] => 'SDN',
                ['purchase', 'credit_note'] => 'PCN',
                default => 'PDN',
            };
            $note = Invoice::create([
                'company_id' => $companyId,
                'type' => $baseInvoice->type,
                'doc_kind' => $data['doc_kind'],
                'related_invoice_id' => $baseInvoice->id,
                'contact_id' => $baseInvoice->contact_id,
                'number' => $accounting->nextNumber($companyId, $prefix, $prefix, Carbon::parse($data['issue_date'])->year),
                'issue_date' => $data['issue_date'],
                'due_date' => $data['issue_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'status' => 'draft',
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);

            foreach ($noteLines as $line) {
                InvoiceLine::create(['invoice_id' => $note->id] + $line);
            }
            $audit->record($companyId, 'invoices', $note->id, 'created', null, [
                'number' => $note->number,
                'doc_kind' => $note->doc_kind,
                'related_invoice_id' => $baseInvoice->id,
                'total' => $note->total,
                'status' => 'draft',
            ]);

            return $note;
        });

        return redirect()->route('invoices.show', $note)->with('status', 'Draft note created and linked to the original invoice.');
    }

    public function showInvoice(Request $request, Invoice $invoice): View
    {
        abort_unless((int) $invoice->company_id === (int) $request->user()->company_id, 404);
        $invoice->load([
            'contact:id,name,tax_number,email',
            'lines.account:id,code,name',
            'lines.taxRate:id,name,rate',
            'createdBy:id,name',
            'approvedBy:id,name',
            'journalEntry:id,entry_number,entry_date',
            'voidEntry:id,entry_number,entry_date',
            'relatedInvoice:id,number',
            'relatedDocuments:id,number,doc_kind,related_invoice_id,total,status,issue_date',
            'payments:id,invoice_id,amount,tx_date,status,receipt_path',
        ]);

        return view('app.invoice-show', [
            'invoice' => $invoice,
            'currency' => Company::query()->whereKey($invoice->company_id)->value('currency_code') ?? 'JOD',
            'approvalLimit' => (float) Company::query()->whereKey($invoice->company_id)->value('approval_limit'),
        ]);
    }

    public function editInvoice(Request $request, Invoice $invoice): View
    {
        $this->requireAccountant();
        abort_unless((int) $invoice->company_id === (int) $request->user()->company_id, 404);
        abort_unless($invoice->status === 'draft', 404);
        abort_unless((int) $invoice->created_by === (int) $request->user()->id || $request->user()->role === 'admin', 403);
        $invoice->load('lines');
        $companyId = (int) $request->user()->company_id;

        return view('app.invoice-edit', [
            'invoice' => $invoice,
            'contacts' => Contact::query()->where('company_id', $companyId)->where('is_active', true)
                ->whereIn('type', [$invoice->type === 'sales' ? 'customer' : 'supplier', 'both'])
                ->orderBy('name')->get(['id', 'name']),
            'invoiceAccounts' => Account::query()->where('company_id', $companyId)
                ->where('type', $invoice->type === 'sales' ? 'revenue' : 'expense')
                ->where('is_active', true)->where('is_postable', true)->orderBy('code')->get(['id', 'code', 'name']),
            'taxRates' => TaxRate::query()->where('company_id', $companyId)->orderBy('rate')->get(['id', 'name', 'rate']),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
        ]);
    }

    public function updateDraftInvoice(Request $request, Invoice $invoice, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);
        abort_unless((int) $invoice->created_by === (int) $request->user()->id || $request->user()->role === 'admin', 403);
        if ($invoice->status !== 'draft') {
            throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Only draft invoices can be edited.']);
        }
        $expectedType = $invoice->type === 'sales' ? 'revenue' : 'expense';
        $data = $request->validate([
            'contact_id' => ['required', 'integer'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:60'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('company_id', $companyId)->where('type', $expectedType)->where('is_active', true)->where('is_postable', true)],
            'lines.*.tax_rate_id' => ['required', 'integer', Rule::exists('tax_rates', 'id')->where('company_id', $companyId)],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
            'lines.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.999'],
        ]);

        $contactType = $invoice->type === 'sales' ? 'customer' : 'supplier';
        if (! Contact::query()->where('company_id', $companyId)->whereKey($data['contact_id'])
            ->where('is_active', true)->whereIn('type', [$contactType, 'both'])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['contact_id' => 'Choose an active contact of the correct type.']);
        }

        $rates = TaxRate::query()->where('company_id', $companyId)->get()->keyBy('id');
        $lineValues = [];
        foreach ($data['lines'] as $index => $line) {
            $rate = $rates->get($line['tax_rate_id']);
            if (! $rate) {
                throw \Illuminate\Validation\ValidationException::withMessages(["lines.{$index}.tax_rate_id" => 'The selected tax rate is unavailable.']);
            }
            $lineValues[] = [
                'account_id' => (int) $line['account_id'],
                'tax_rate_id' => (int) $line['tax_rate_id'],
                'tax_rate' => (float) $rate->rate,
                'description' => $line['description'],
                'quantity' => round((float) $line['quantity'], 3),
                'unit_price' => round((float) $line['unit_price'], 3),
            ];
        }
        $subtotal = round(array_sum(array_map(fn ($line) => round($line['quantity'] * $line['unit_price'], 3), $lineValues)), 3);
        $taxTotal = round(array_sum(array_map(fn ($line) => round($line['quantity'] * $line['unit_price'] * $line['tax_rate'] / 100, 3), $lineValues)), 3);
        $total = round($subtotal + $taxTotal, 3);

        DB::transaction(function () use ($invoice, $request, $companyId, $data, $lineValues, $subtotal, $taxTotal, $total, $audit): void {
            $lockedInvoice = Invoice::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($invoice->id);
            if ($lockedInvoice->status !== 'draft') {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Only draft invoices can be edited.']);
            }
            if ((int) $lockedInvoice->created_by !== (int) $request->user()->id && $request->user()->role !== 'admin') {
                abort(403);
            }

            $lockedInvoice->load('lines');
            $oldData = $lockedInvoice->only(['contact_id', 'supplier_invoice_number', 'issue_date', 'due_date', 'subtotal', 'tax_total', 'total']);
            $oldData['lines'] = $lockedInvoice->lines->map(fn (InvoiceLine $line) => $line->only(['account_id', 'tax_rate_id', 'description', 'quantity', 'unit_price']))->all();
            $lockedInvoice->update([
                'contact_id' => $data['contact_id'],
                'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
            ]);
            $lockedInvoice->lines()->delete();
            foreach ($lineValues as $line) {
                InvoiceLine::create(['invoice_id' => $lockedInvoice->id] + $line);
            }
            $audit->record($companyId, 'invoices', $lockedInvoice->id, 'updated', $oldData, [
                'contact_id' => $lockedInvoice->contact_id,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $total,
                'line_count' => count($lineValues),
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft invoice updated.');
    }

    public function destroyDraftInvoice(Request $request, Invoice $invoice, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $invoice->company_id === $companyId, 404);

        DB::transaction(function () use ($invoice, $request, $companyId, $audit): void {
            $lockedInvoice = Invoice::query()->where('company_id', $companyId)->lockForUpdate()->findOrFail($invoice->id);
            if ($lockedInvoice->status !== 'draft' || $lockedInvoice->journal_entry_id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Only unposted draft invoices can be deleted.']);
            }
            if ((int) $lockedInvoice->created_by !== (int) $request->user()->id && $request->user()->role !== 'admin') {
                abort(403);
            }

            $lockedInvoice->load('lines');
            $oldData = $lockedInvoice->only(['number', 'type', 'contact_id', 'subtotal', 'tax_total', 'total', 'status']);
            $oldData['lines'] = $lockedInvoice->lines->map(fn (InvoiceLine $line) => $line->only(['account_id', 'description', 'quantity', 'unit_price']))->all();
            $audit->record($companyId, 'invoices', $lockedInvoice->id, 'deleted', $oldData, null);
            $lockedInvoice->lines()->delete();
            $lockedInvoice->delete();
        });

        return redirect()->route($invoice->type === 'sales' ? 'sales' : 'purchases')->with('status', 'Draft invoice deleted.');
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

        DB::transaction(function () use ($invoice, $request, $companyId, $accounting, $audit, $data): void {
            Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
            $lockedInvoice = Invoice::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status !== 'open' || ! $lockedInvoice->journal_entry_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Only posted invoices can be voided.',
                ]);
            }

            if (Payment::query()->where('invoice_id', $lockedInvoice->id)->where('status', 'posted')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'Invoices with posted payments cannot be voided. Reverse or resolve the payments first.',
                ]);
            }

            $originalEntry = JournalEntry::query()
                ->where('company_id', $companyId)
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($lockedInvoice->journal_entry_id);

            if ($originalEntry->status !== 'posted' || $originalEntry->reversedByEntry()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'invoice' => 'The invoice journal entry is not eligible for reversal.',
                ]);
            }

            $reversalLines = $originalEntry->lines->map(static fn (JournalLine $line): array => [
                'account_id' => $line->account_id,
                'contact_id' => $line->contact_id,
                'description' => 'Reversal: '.$line->description,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
            ])->all();

            $reversal = $accounting->createPostedEntry(
                $companyId,
                $request->user(),
                'Void invoice '.$lockedInvoice->number,
                now()->toDateString(),
                'reversal',
                $reversalLines,
                $originalEntry->id
            );

            $oldData = $lockedInvoice->only(['status', 'void_entry_id', 'voided_by', 'voided_at', 'void_reason']);
            $lockedInvoice->update([
                'status' => 'voided',
                'void_entry_id' => $reversal->id,
                'voided_by' => $request->user()->id,
                'voided_at' => now(),
                'void_reason' => $data['reason'],
            ]);

            $audit->record($companyId, 'invoices', $lockedInvoice->id, 'voided', $oldData, [
                'status' => 'voided',
                'void_entry_id' => $reversal->id,
                'reversal_entry_number' => $reversal->entry_number,
            ], $data['reason']);
        });

        return back()->with('status', 'Invoice voided with a reversing journal entry.');
    }

    public function downloadInvoiceAttachment(Request $request, Invoice $invoice)
    {
        abort_unless((int) $invoice->company_id === (int) $request->user()->company_id, 404);
        abort_unless($invoice->attachment_path && Storage::disk('local')->exists($invoice->attachment_path), 404);

        $filename = Str::slug($invoice->supplier_invoice_number ?: $invoice->number ?: 'invoice')
            .'.'.pathinfo($invoice->attachment_path, PATHINFO_EXTENSION);

        return response()->download(Storage::disk('local')->path($invoice->attachment_path), $filename);
    }

    public function downloadPaymentReceipt(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->company_id === (int) $request->user()->company_id, 404);
        abort_unless($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path), 404);

        return response()->download(Storage::disk('local')->path($payment->receipt_path));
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
            'receiptThreshold' => (float) Company::query()->whereKey($companyId)->value('receipt_threshold'),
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

    public function bankReconciliation(): View
    {
        $companyId = (int) auth()->user()->company_id;

        return view('app.bank-reconciliation', [
            'bankAccounts' => BankAccount::query()->where('company_id', $companyId)->orderBy('name')->get(['id', 'name']),
            'payments' => Payment::query()
                ->with(['bankAccount:id,name', 'contact:id,name', 'invoice:id,number'])
                ->where('company_id', $companyId)
                ->whereNotNull('bank_account_id')
                ->where('status', 'posted')
                ->whereDoesntHave('reconciliationItem')
                ->orderBy('tx_date')
                ->orderBy('id')
                ->get(),
            'reconciliations' => BankReconciliation::query()
                ->with(['bankAccount:id,name', 'createdBy:id,name'])
                ->withCount('items')
                ->where('company_id', $companyId)
                ->orderByDesc('statement_date')
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
            'currency' => Company::query()->whereKey($companyId)->value('currency_code') ?? 'JOD',
        ]);
    }

    public function storeBankReconciliation(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $this->requireAccountant();
        $companyId = (int) $request->user()->company_id;
        $data = $request->validate([
            'bank_account_id' => ['required', 'integer', Rule::exists('bank_accounts', 'id')->where('company_id', $companyId)],
            'statement_date' => ['required', 'date'],
            'opening_balance' => ['required', 'numeric', 'between:-999999999999.999,999999999999.999'],
            'closing_balance' => ['required', 'numeric', 'between:-999999999999.999,999999999999.999'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['required', 'integer', 'distinct', Rule::exists('payments', 'id')->where('company_id', $companyId)],
        ]);

        DB::transaction(function () use ($request, $companyId, $data, $audit): void {
            Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();
            $bankAccount = BankAccount::query()->where('company_id', $companyId)->whereKey($data['bank_account_id'])->lockForUpdate()->firstOrFail();
            $paymentIds = array_map('intval', $data['payment_ids']);
            $payments = Payment::query()
                ->where('company_id', $companyId)
                ->where('bank_account_id', $bankAccount->id)
                ->where('status', 'posted')
                ->whereDate('tx_date', '<=', $data['statement_date'])
                ->whereIn('id', $paymentIds)
                ->whereDoesntHave('reconciliationItem')
                ->lockForUpdate()
                ->get();

            if ($payments->count() !== count($paymentIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment_ids' => 'Every selected payment must be posted, unreconciled, and belong to this bank account before the statement date.',
                ]);
            }

            $signedAmounts = [];
            $clearedTotal = 0.0;
            foreach ($payments as $payment) {
                $signedAmounts[$payment->id] = $payment->kind === 'payment_in'
                    ? (float) $payment->amount
                    : -((float) $payment->amount);
                $clearedTotal += $signedAmounts[$payment->id];
            }
            $clearedTotal = round($clearedTotal, 3);
            $computedClosingBalance = round((float) $data['opening_balance'] + $clearedTotal, 3);
            if (abs($computedClosingBalance - (float) $data['closing_balance']) > 0.0005) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'closing_balance' => 'The selected transactions do not reconcile. Expected closing balance: '.number_format($computedClosingBalance, 3, '.', ''),
                ]);
            }

            $reconciliation = BankReconciliation::create([
                'company_id' => $companyId,
                'bank_account_id' => $bankAccount->id,
                'statement_date' => $data['statement_date'],
                'opening_balance' => $data['opening_balance'],
                'closing_balance' => $data['closing_balance'],
                'cleared_total' => $clearedTotal,
                'created_by' => $request->user()->id,
                'completed_at' => now(),
                'created_at' => now(),
            ]);

            foreach ($payments as $payment) {
                BankReconciliationItem::create([
                    'bank_reconciliation_id' => $reconciliation->id,
                    'payment_id' => $payment->id,
                    'signed_amount' => $signedAmounts[$payment->id],
                ]);
            }

            $audit->record($companyId, 'bank_reconciliations', $reconciliation->id, 'created', null, [
                'bank_account_id' => $bankAccount->id,
                'statement_date' => $data['statement_date'],
                'opening_balance' => $reconciliation->opening_balance,
                'closing_balance' => $reconciliation->closing_balance,
                'cleared_total' => $reconciliation->cleared_total,
                'payment_count' => $payments->count(),
            ]);
        });

        return redirect()->route('bank-reconciliation')->with('status', 'Bank statement reconciled successfully.');
    }

    public function storePayment(
        Request $request,
        AccountingService $accounting,
        AuditTrailService $audit
    ): RedirectResponse {
        $this->requireAccountant();
        $companyId = (int) auth()->user()->company_id;
        $company = Company::query()->findOrFail($companyId);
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
            'receipt' => [Rule::requiredIf((float) $request->input('amount', 0) > (float) $company->receipt_threshold), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $kind = $data['kind'];
        $amount = round((float) $data['amount'], 3);
        $storedReceiptPath = null;

        try {
        DB::transaction(function () use ($companyId, $data, $kind, $amount, $accounting, $audit, $request, &$storedReceiptPath) {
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
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            if (isset($data['receipt'])) {
                $storedReceiptPath = $data['receipt']->store("receipts/{$companyId}", 'local');
                if (! $storedReceiptPath) {
                    throw new \RuntimeException('The payment receipt could not be stored.');
                }
                $payment->update(['receipt_path' => $storedReceiptPath]);
            }

            $audit->record($companyId, 'payments', $payment->id, 'created', null, [
                'kind' => $payment->kind,
                'invoice_id' => $payment->invoice_id,
                'amount' => $payment->amount,
                'journal_entry_id' => $entry->id,
                'receipt_path' => $payment->receipt_path,
            ]);
        });
        } catch (Throwable $exception) {
            if ($storedReceiptPath) {
                Storage::disk('local')->delete($storedReceiptPath);
            }

            throw $exception;
        }

        return redirect()->route('payments')->with('status', 'Payment recorded and journal entry posted.');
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
