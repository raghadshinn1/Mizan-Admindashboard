@extends('layouts.dash')

@section('title', 'Bank reconciliation')
@section('sub', 'Match posted bank movements against a statement')

@section('content')
@if (session('status'))<p class="flash-success" role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<p class="flash-error" role="alert">{{ $errors->first() }}</p>@endif

<x-card title="Reconcile a statement">
    <form method="POST" action="{{ route('bank-reconciliation.store') }}" id="reconciliationForm">
        @csrf
        <div class="form reconciliation-fields">
            <label>Bank account<select name="bank_account_id" id="reconciliationBank" required><option value="">Select account</option>@foreach ($bankAccounts as $bankAccount)<option value="{{ $bankAccount->id }}" @selected(old('bank_account_id') == $bankAccount->id)>{{ $bankAccount->name }}</option>@endforeach</select></label>
            <label>Statement date<input type="date" name="statement_date" id="statementDate" value="{{ old('statement_date', now()->toDateString()) }}" required></label>
            <label>Opening balance ({{ $currency }})<input type="number" name="opening_balance" id="openingBalance" step="0.001" value="{{ old('opening_balance', '0.000') }}" required></label>
            <label>Closing balance ({{ $currency }})<input type="number" name="closing_balance" id="closingBalance" step="0.001" value="{{ old('closing_balance') }}" required></label>
        </div>
        <div class="reconciliation-preview" aria-live="polite"><span>Calculated close</span><strong id="calculatedClose">{{ $currency }} 0.000</strong><span id="reconciliationDifference">Select transactions to calculate.</span></div>
        <div class="tbl reconciliation-table">
            <table><thead><tr><th>Select</th><th>Date</th><th>Transaction</th><th>Counterparty</th><th>Bank account</th><th class="r">Change ({{ $currency }})</th><th>Entry</th></tr></thead><tbody id="unreconciledPayments">
            @forelse ($payments as $payment)
                @php $signedAmount = $payment->kind === 'payment_in' ? (float) $payment->amount : -((float) $payment->amount); @endphp
                <tr data-bank-id="{{ $payment->bank_account_id }}" data-date="{{ $payment->tx_date->toDateString() }}" data-kind="{{ $payment->kind }}" data-amount="{{ $payment->amount }}">
                    <td><input type="checkbox" name="payment_ids[]" value="{{ $payment->id }}" aria-label="Select payment {{ $payment->id }}"></td>
                    <td>{{ $payment->tx_date->format('d M Y') }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($payment->kind)) }} · {{ $payment->invoice?->number ?? $payment->notes ?? 'Payment' }}</td>
                    <td>{{ $payment->contact?->name ?? '—' }}</td>
                    <td>{{ $payment->bankAccount?->name ?? '—' }}</td>
                    <td class="r">{{ number_format($signedAmount, 3) }}</td>
                    <td>{{ $payment->journalEntry?->entry_number ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-message">No unreconciled bank transactions are available.</td></tr>
            @endforelse
            </tbody></table>
        </div>
        <button class="btn" type="submit" @disabled($bankAccounts->isEmpty())>Complete reconciliation</button>
    </form>
</x-card>

<x-card title="Completed statements">
    <div class="tbl"><table><thead><tr><th>Statement date</th><th>Bank account</th><th>Opening</th><th>Cleared movement</th><th>Closing</th><th>Transactions</th><th>Completed by</th></tr></thead><tbody>
    @forelse ($reconciliations as $reconciliation)
        <tr><td>{{ $reconciliation->statement_date->format('d M Y') }}</td><td>{{ $reconciliation->bankAccount?->name }}</td><td>{{ $currency }} {{ number_format((float) $reconciliation->opening_balance, 3) }}</td><td>{{ $currency }} {{ number_format((float) $reconciliation->cleared_total, 3) }}</td><td>{{ $currency }} {{ number_format((float) $reconciliation->closing_balance, 3) }}</td><td>{{ $reconciliation->items_count }}</td><td>{{ $reconciliation->createdBy?->name }}</td></tr>
    @empty
        <tr><td colspan="7" class="empty-message">No statements reconciled yet.</td></tr>
    @endforelse
    </tbody></table></div>
</x-card>
@endsection

@push('head')
<style>
.reconciliation-fields{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:14px;margin-bottom:18px}
.reconciliation-preview{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:14px 16px;margin:12px 0 18px;background:var(--card);border:1px solid var(--line);border-radius:8px}
.reconciliation-preview strong{font-size:18px}
.reconciliation-preview span:last-child{margin-left:auto;color:var(--mut)}
.reconciliation-table{max-height:430px;overflow:auto;margin-bottom:18px}
@media(max-width:850px){.reconciliation-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.reconciliation-fields{grid-template-columns:1fr}.reconciliation-preview span:last-child{margin-left:0}}
</style>
@endpush

@push('scripts')
<script>
(() => {
    const bank = document.getElementById('reconciliationBank');
    const date = document.getElementById('statementDate');
    const opening = document.getElementById('openingBalance');
    const closing = document.getElementById('closingBalance');
    const rows = [...document.querySelectorAll('#unreconciledPayments tr[data-bank-id]')];
    const currency = @json($currency);
    if (!bank) return;
    const sync = () => {
        rows.forEach(row => {
            const visible = row.dataset.bankId === bank.value && row.dataset.date <= date.value;
            row.hidden = !visible;
            if (!visible) row.querySelector('input[type="checkbox"]').checked = false;
        });
        const signed = rows.reduce((total, row) => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            if (!checkbox.checked) return total;
            const amount = Number(row.dataset.amount || 0);
            return total + (row.dataset.kind === 'payment_in' ? amount : -amount);
        }, 0);
        const calculated = Number(opening.value || 0) + signed;
        const difference = Number(closing.value || 0) - calculated;
        document.getElementById('calculatedClose').textContent = `${currency} ${calculated.toFixed(3)}`;
        document.getElementById('reconciliationDifference').textContent = closing.value === ''
            ? 'Enter the statement closing balance.'
            : Math.abs(difference) < 0.001 ? 'Balances match.' : `Difference: ${currency} ${difference.toFixed(3)}`;
    };
    [bank,date,opening,closing,...document.querySelectorAll('#unreconciledPayments input[type="checkbox"]')].forEach(control => {
        control.addEventListener('change', sync);
        control.addEventListener('input', sync);
    });
    sync();
})();
</script>
@endpush
