<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\AuditLog;
use App\Models\FiscalPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::orderBy('name')->get([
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
                'icon' => '↗',
                'positive' => $currentRevenue >= $previousRevenue,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Expenses This Month',
                'value' => $this->formatMoney($currentExpenses, $currency),
                'change' => $this->percentageChange($currentExpenses, $previousExpenses),
                'icon' => '↘',
                'positive' => $currentExpenses <= $previousExpenses,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Net Profit',
                'value' => $this->formatMoney($currentProfit, $currency),
                'change' => $this->percentageChange($currentProfit, $previousProfit),
                'icon' => '◈',
                'positive' => $currentProfit >= $previousProfit,
                'period' => 'vs last month',
            ],
            [
                'title' => 'Outstanding',
                'value' => $this->formatMoney($outstandingAmount, $currency),
                'change' => $outstandingCount . ' invoices',
                'icon' => '◷',
                'positive' => $outstandingAmount <= 0,
                'period' => 'Awaiting collection',
            ],
        ];

        $chartStart = $today->copy()->startOfMonth()->subMonths(11);
        $chartEnd = $today->copy()->endOfMonth();

        $monthlyTotals = DB::table('journal_lines')
            ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_lines.account_id', '=', 'accounts.id')
            ->where('journal_entries.company_id', $company->id)
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.entry_date', [
                $chartStart->toDateString(),
                $chartEnd->toDateString(),
            ])
            ->selectRaw('
                YEAR(journal_entries.entry_date) as year,
                MONTH(journal_entries.entry_date) as month,
                SUM(
                    CASE
                        WHEN accounts.type = "revenue"
                        THEN journal_lines.credit - journal_lines.debit
                        ELSE 0
                    END
                ) as income,
                SUM(
                    CASE
                        WHEN accounts.type = "expense"
                        THEN journal_lines.debit - journal_lines.credit
                        ELSE 0
                    END
                ) as expense
            ')
            ->groupByRaw('YEAR(journal_entries.entry_date), MONTH(journal_entries.entry_date)')
            ->get()
            ->keyBy(function ($item) {
                return $item->year . '-' . $item->month;
            });

        $chart = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $chartStart->copy()->addMonths($i);
            $key = $month->year . '-' . $month->month;
            $data = $monthlyTotals->get($key);

            $chart[] = [
                'month' => $month->format('M'),
                'income' => (float) ($data->income ?? 0),
                'expense' => (float) ($data->expense ?? 0),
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

        $expenseAccounts = DB::table('journal_lines')
            ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_lines.account_id', '=', 'accounts.id')
            ->where('journal_entries.company_id', $company->id)
            ->where('journal_entries.status', 'posted')
            ->where('accounts.type', 'expense')
            ->whereBetween('journal_entries.entry_date', [
                $currentMonthStart->toDateString(),
                $currentMonthEnd->toDateString(),
            ])
            ->groupBy('accounts.id', 'accounts.name')
            ->select(
                'accounts.name',
                DB::raw('SUM(journal_lines.debit - journal_lines.credit) as amount')
            )
            ->havingRaw('SUM(journal_lines.debit - journal_lines.credit) > 0')
            ->orderByDesc('amount')
            ->get();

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

            $taxTotal = Invoice::where('company_id', $company->id)
                ->where('type', 'sales')
                ->whereIn('doc_kind', ['invoice', 'credit_note', 'debit_note'])
                ->whereHas('journalEntry', function ($query) {
                    $query->where('status', 'posted');
                })
                ->where('status', '!=', 'voided')
                ->whereBetween('issue_date', [
                    $taxStart->toDateString(),
                    $taxEnd->toDateString(),
                ])
                ->selectRaw("
                    SUM(
                        CASE
                            WHEN doc_kind = 'credit_note' THEN -tax_total
                            ELSE tax_total
                        END
                    ) as tax_total
                ")
                ->value('tax_total') ?? 0;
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
        $amount = DB::table('journal_lines')
            ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_lines.account_id', '=', 'accounts.id')
            ->where('journal_entries.company_id', $companyId)
            ->where('journal_entries.status', 'posted')
            ->where('accounts.type', $accountType)
            ->whereBetween('journal_entries.entry_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->selectRaw(
                $accountType === 'revenue'
                    ? 'SUM(journal_lines.credit - journal_lines.debit) as total'
                    : 'SUM(journal_lines.debit - journal_lines.credit) as total'
            )
            ->value('total');

        return (float) ($amount ?? 0);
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
            'invoices' => '🧾',
            'payments' => '💳',
            'journal_entries' => '📚',
            'contacts' => '👥',
            'accounts' => '📊',
            default => '✦',
        };
    }
}