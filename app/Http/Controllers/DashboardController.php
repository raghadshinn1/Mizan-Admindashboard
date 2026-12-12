<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\AuditLog;
use App\Models\FiscalPeriod;
use App\Models\JournalLine;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->isOwner() && ! $user->company_id) {
            abort(403, 'User is not associated with a company');
        }

        $companies = Company::query()
            ->when(! $user->isOwner(), fn ($query) => $query->whereKey($user->company_id))
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'currency_code',
            ]);

        if ($companies->isEmpty()) {
            return view('dashboard', [
                'companies' => $companies,
                'company' => null,
                'stats' => [],
                'chart' => [],
                'invoices' => collect(),
                'activities' => collect(),
                'expenses' => collect(),
                'currency' => '',
                'currentDate' => now()->format('F Y'),
                'taxPeriod' => null,
                'taxTotal' => 0,
            ]);
        }

        $companyId = $request->session()->get('dashboard_company_id');

        $company = $companies->firstWhere('id', $companyId);

        if (!$company) {
            $company = $companies->first();
            $request->session()->put('dashboard_company_id', $company->id);
        }

        $currency = $company->currency_code;

        $today = Carbon::today();
        $currentMonthStart = $today->copy()->startOfMonth();
        $currentMonthEnd = $today->copy()->endOfMonth();

        $previousMonthStart = $currentMonthStart->copy()->subMonth();
        $previousMonthEnd = $currentMonthStart->copy()->subDay();

        $currentRevenue = $this->getAccountTotal(
            $company->id,
            'revenue',
            $currentMonthStart,
            $currentMonthEnd
        );

        $previousRevenue = $this->getAccountTotal(
            $company->id,
            'revenue',
            $previousMonthStart,
            $previousMonthEnd
        );

        $currentExpenses = $this->getAccountTotal(
            $company->id,
            'expense',
            $currentMonthStart,
            $currentMonthEnd
        );

        $previousExpenses = $this->getAccountTotal(
            $company->id,
            'expense',
            $previousMonthStart,
            $previousMonthEnd
        );

        $currentProfit = $currentRevenue - $currentExpenses;
        $previousProfit = $previousRevenue - $previousExpenses;

        $outstandingInvoices = Invoice::where('company_id', $company->id)
            ->where('type', 'sales')
            ->where('doc_kind', 'invoice')
            ->where('status', 'open')
            ->withSum([
                'payments as received_amount' => function ($query) {
                    $query->where('kind', 'payment_in')
                        ->where('status', 'posted');
                },
            ], 'amount')
            ->get();

        $outstandingAmount = $outstandingInvoices->sum(function ($invoice) {
            return max(
                0,
                (float) $invoice->total - (float) ($invoice->received_amount ?? 0)
            );
        });

        $outstandingCount = $outstandingInvoices->filter(function ($invoice) {
            return (float) $invoice->total > (float) ($invoice->received_amount ?? 0);
        })->count();

        $stats = [
            [
                'title' => 'Revenue This Month',
                'value' => $this->formatMoney($currentRevenue, $currency),
                'change' => $this->percentageChange($currentRevenue, $previousRevenue),
                'icon' => 'arrow-up-right',
                'positive' => $currentRevenue >= $previousRevenue,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Expenses This Month',
                'value' => $this->formatMoney($currentExpenses, $currency),
                'change' => $this->percentageChange($currentExpenses, $previousExpenses),
                'icon' => 'arrow-down-left',
                'positive' => $currentExpenses <= $previousExpenses,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Net Profit',
                'value' => $this->formatMoney($currentProfit, $currency),
                'change' => $this->percentageChange($currentProfit, $previousProfit),
                'icon' => 'wallet',
                'positive' => $currentProfit >= $previousProfit,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Outstanding',
                'value' => $this->formatMoney($outstandingAmount, $currency),
                'change' => $outstandingCount . ' invoices',
                'icon' => 'clock',
                'positive' => $outstandingAmount <= 0,
                'period' => 'Awaiting collection',
            ],
        ];

        $chartStart = $today->copy()->startOfMonth()->subMonths(11);
        $chartEnd = $today->copy()->endOfMonth();

        $monthlyTotals = collect();
        $ledgerLines = JournalLine::query()
            ->with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($query) use ($company, $chartStart, $chartEnd) {
                $query->where('company_id', $company->id)
                    ->where('status', 'posted')
                    ->whereBetween('entry_date', [$chartStart->toDateString(), $chartEnd->toDateString()]);
            })
            ->get();

        foreach ($ledgerLines as $line) {
            $entry = $line->journalEntry;
            $account = $line->account;
            if (! $entry || ! $account) {
                continue;
            }

            $key = $entry->entry_date->year . '-' . $entry->entry_date->month;
            $total = $monthlyTotals->get($key, ['income' => 0, 'expense' => 0]);

            if ($account->type === 'revenue') {
                $total['income'] += (float) $line->credit - (float) $line->debit;
            } elseif ($account->type === 'expense') {
                $total['expense'] += (float) $line->debit - (float) $line->credit;
            }

            $monthlyTotals->put($key, $total);
        }

        $chart = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $chartStart->copy()->addMonths($i);
            $key = $month->year . '-' . $month->month;
            $data = $monthlyTotals->get($key, ['income' => 0, 'expense' => 0]);

            $chart[] = [
                'month' => $month->format('M'),
                'income' => (float) ($data['income'] ?? 0),
                'expense' => (float) ($data['expense'] ?? 0),
            ];
        }

        $chartMaximum = collect($chart)
            ->flatMap(function ($item) {
                return [$item['income'], $item['expense']];
            })
            ->max();

        foreach ($chart as &$item) {
            $item['income_height'] = $chartMaximum > 0
                ? ($item['income'] / $chartMaximum) * 100
                : 0;

            $item['expense_height'] = $chartMaximum > 0
                ? ($item['expense'] / $chartMaximum) * 100
                : 0;
        }

        unset($item);

        $expenseAccounts = collect();
        JournalLine::query()
            ->with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($query) use ($company, $currentMonthStart, $currentMonthEnd) {
                $query->where('company_id', $company->id)
                    ->where('status', 'posted')
                    ->whereBetween('entry_date', [$currentMonthStart->toDateString(), $currentMonthEnd->toDateString()]);
            })
            ->whereHas('account', function ($query) {
                $query->where('type', 'expense');
            })
            ->get()
            ->groupBy(fn (JournalLine $line) => $line->account_id)
            ->each(function ($lines, $accountId) use ($expenseAccounts) {
                $account = $lines->first()->account;
                $amount = $lines->sum(fn (JournalLine $line) => (float) $line->debit - (float) $line->credit);
                if ($amount > 0) {
                    $expenseAccounts->push((object) [
                        'name' => $account?->name ?? 'Account #' . $accountId,
                        'amount' => $amount,
                    ]);
                }
            });

        $expenseAccounts = $expenseAccounts->sortByDesc('amount')->values();
        $expenseTotal = $expenseAccounts->sum('amount');

        $expenses = $expenseAccounts->map(function ($expense) use ($expenseTotal, $currency) {
            $amount = (float) $expense->amount;

            return [
                'name' => $expense->name,
                'amount' => $this->formatMoney($amount, $currency),
                'percentage' => $expenseTotal > 0
                    ? round(($amount / $expenseTotal) * 100)
                    : 0,
            ];
        });

        $invoices = Invoice::where('company_id', $company->id)
            ->with('contact:id,name')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($invoice) {
                $received = (float) $invoice->payments()
                    ->where('kind', 'payment_in')
                    ->where('status', 'posted')
                    ->sum('amount');

                $remaining = max(0, (float) $invoice->total - $received);

                if ($invoice->status === 'voided') {
                    $status = 'Voided';
                } elseif ($invoice->status === 'draft') {
                    $status = 'Draft';
                } elseif ($invoice->status === 'pending') {
                    $status = 'Pending';
                } elseif ($remaining <= 0) {
                    $status = 'Paid';
                } elseif ($invoice->due_date->lt(now()->startOfDay())) {
                    $status = 'Overdue';
                } else {
                    $status = 'Open';
                }

                return [
                    'number' => $invoice->number ?? '—',
                    'customer' => $invoice->contact?->name ?? '—',
                    'date' => $invoice->issue_date->format('M d, Y'),
                    'amount' => number_format((float) $invoice->total, 3),
                    'status' => $status,
                ];
            });

        $activities = AuditLog::where('company_id', $company->id)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function ($activity) {
                return [
                    'icon' => $this->activityIcon($activity->table_name),
                    'title' => ucfirst(str_replace('_', ' ', $activity->action))
                        . ' '
                        . ucfirst(str_replace('_', ' ', rtrim($activity->table_name, 's'))),
                    'description' => $activity->reason
                        ?: ($activity->user?->name ?? 'System'),
                    'time' => $activity->created_at?->diffForHumans() ?? '—',
                ];
            });

        $taxPeriod = FiscalPeriod::where('company_id', $company->id)
            ->where('year', $today->year)
            ->where('month', $today->month)
            ->first();

        if (!$taxPeriod) {
            $taxPeriod = FiscalPeriod::where('company_id', $company->id)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->first();
        }

        $taxTotal = 0;

        if ($taxPeriod) {
            $taxStart = Carbon::create(
                $taxPeriod->year,
                $taxPeriod->month,
                1
            )->startOfMonth();

            $taxEnd = $taxStart->copy()->endOfMonth();

            $taxInvoices = Invoice::query()
                ->where('company_id', $company->id)
                ->where('type', 'sales')
                ->whereIn('doc_kind', ['invoice', 'credit_note', 'debit_note'])
                ->whereHas('journalEntry', function ($query) {
                    $query->where('status', 'posted');
                })
                ->where('status', '!=', 'voided')
                ->whereBetween('issue_date', [$taxStart->toDateString(), $taxEnd->toDateString()])
                ->get();

            $taxTotal = $taxInvoices->sum(fn (Invoice $invoice) =>
                $invoice->doc_kind === 'credit_note'
                    ? -(float) $invoice->tax_total
                    : (float) $invoice->tax_total
            );
        }

        return view('dashboard', [
            'companies' => $companies,
            'company' => $company,
            'currency' => $currency,
            'stats' => $stats,
            'chart' => $chart,
            'chartTotal' => $currentRevenue,
            'invoices' => $invoices,
            'activities' => $activities,
            'expenses' => $expenses,
            'expenseTotal' => $expenseTotal,
            'currentDate' => $today->format('F Y'),
            'taxPeriod' => $taxPeriod,
            'taxTotal' => $taxTotal,
        ]);
    }

    public function selectCompany(Request $request)
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
        ]);

        $user = $request->user();

        if (! $user->isOwner() && (int) $validated['company_id'] !== (int) $user->company_id) {
            abort(403, 'Access to another company is not allowed');
        }

        $request->session()->put(
            'dashboard_company_id',
            (int) $validated['company_id']
        );

        return redirect()->route('dashboard');
    }

    private function getAccountTotal(
        int $companyId,
        string $accountType,
        Carbon $start,
        Carbon $end
    ): float {
        $lines = JournalLine::query()
            ->with(['account', 'journalEntry'])
            ->whereHas('journalEntry', function ($query) use ($companyId, $start, $end) {
                $query->where('company_id', $companyId)
                    ->where('status', 'posted')
                    ->whereBetween('entry_date', [$start->toDateString(), $end->toDateString()]);
            })
            ->whereHas('account', function ($query) use ($accountType) {
                $query->where('type', $accountType);
            })
            ->get();

        return $lines->sum(function (JournalLine $line) use ($accountType) {
            return $accountType === 'revenue'
                ? (float) $line->credit - (float) $line->debit
                : (float) $line->debit - (float) $line->credit;
        });
    }

    private function percentageChange(float $current, float $previous): string
    {
        if ($previous == 0) {
            return $current == 0 ? '0%' : 'New';
        }

        $percentage = (($current - $previous) / abs($previous)) * 100;

        return ($percentage > 0 ? '+' : '') . number_format($percentage, 1) . '%';
    }

    private function formatMoney(float $amount, string $currency): string
    {
        return $currency . ' ' . number_format($amount, 3);
    }

    private function activityIcon(string $table): string
    {
        return match ($table) {
            'invoices' => 'receipt',
            'payments' => 'credit-card',
            'journal_entries' => 'book-open',
            'contacts' => 'users',
            'accounts' => 'chart',
            default => 'sparkles',
        };
    }
}