@extends('layouts.dash')

@section('title', 'Reports & VAT')
@section('sub', 'Financial figures from posted journal entries')
@section('action')<a class="btn ghost" href="{{ route('reports.export') }}">Export invoices CSV</a>@endsection

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

<div class="tabs" data-tabs>
    <button class="on" type="button" data-t="fs">Financial statements</button>
    <button type="button" data-t="vat">VAT return</button>
</div>

<div class="pane on" data-p="fs">
    <div class="grid3">
        <x-card title="Income statement — {{ now()->format('M Y') }}">
            <dl class="dl">
                <div><dt>Revenue</dt><dd>{{ number_format($revenue, 3) }}</dd></div>
                <div><dt>Cost of sales</dt><dd>({{ number_format($costOfSales, 3) }})</dd></div>
                <div class="sum"><dt>Gross profit</dt><dd>{{ number_format($revenue - $costOfSales, 3) }}</dd></div>
                <div><dt>Operating expenses</dt><dd>({{ number_format($operatingExpenses, 3) }})</dd></div>
                <div class="sum"><dt>Net profit</dt><dd>{{ number_format($revenue - $costOfSales - $operatingExpenses, 3) }}</dd></div>
            </dl>
        </x-card>
        <x-card title="Balance sheet — {{ now()->format('d M Y') }}">
            <dl class="dl">
                <div><dt>Cash and bank</dt><dd>{{ number_format($balance['cash'], 3) }}</dd></div>
                <div><dt>Accounts receivable</dt><dd>{{ number_format($balance['receivables'], 3) }}</dd></div>
                <div class="sum"><dt>Total assets</dt><dd>{{ number_format($balance['assets'], 3) }}</dd></div>
                <div><dt>Accounts payable</dt><dd>{{ number_format($balance['payables'], 3) }}</dd></div>
                <div><dt>Sales tax payable</dt><dd>{{ number_format($balance['tax_payable'], 3) }}</dd></div>
                <div><dt>Other liabilities</dt><dd>{{ number_format($balance['liabilities'] - $balance['payables'] - $balance['tax_payable'], 3) }}</dd></div>
                <div class="sum"><dt>Liabilities + equity</dt><dd>{{ number_format($balance['liabilities'] + $balance['equity'], 3) }}</dd></div>
            </dl>
        </x-card>
    </div>
</div>

<div class="pane" data-p="vat">
    <div class="kpis three">
        <div class="kpi"><small>Output VAT (posted sales)</small><h2>{{ $currency }} {{ number_format($salesTax, 3) }}</h2></div>
        <div class="kpi"><small>Input VAT (posted purchases)</small><h2>{{ $currency }} {{ number_format($purchaseTax, 3) }}</h2></div>
        <div class="kpi"><small>Net VAT payable</small><h2>{{ $currency }} {{ number_format($netTax, 3) }}</h2></div>
    </div>
    <x-card title="Fiscal periods">
        <div class="tbl">
            <table>
                <thead><tr><th>Period</th><th>Status</th><th>Filed at</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($periods as $fiscalPeriod)
                    <tr>
                        <td>{{ \Carbon\Carbon::create($fiscalPeriod->year, $fiscalPeriod->month, 1)->format('F Y') }}</td>
                        <td><span class="badge {{ $fiscalPeriod->status === 'filed' ? 'ok' : 'warn' }}">{{ ucfirst($fiscalPeriod->status) }}</span></td>
                        <td>{{ $fiscalPeriod->filed_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>
                            @if ($fiscalPeriod->status === 'open' && auth()->user()->role === 'admin')
                                <form method="POST" action="{{ route('reports.periods.file', $fiscalPeriod) }}">@csrf<button class="mini-action" type="submit">File & lock</button></form>
                            @elseif ($fiscalPeriod->status === 'filed' && auth()->user()->role === 'admin')
                                <form method="POST" action="{{ route('reports.periods.reopen', $fiscalPeriod) }}" class="reason-form">
                                    @csrf
                                    <input name="reason" minlength="10" maxlength="255" placeholder="Reason (10+ characters)" required>
                                    <button class="mini-action" type="submit">Reopen</button>
                                </form>
                            @else
                                <small>Admin action</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-message">No fiscal periods set up yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Filing locks the period. Reopening requires admin access and a recorded reason.</p>
    </x-card>
</div>
@endsection
