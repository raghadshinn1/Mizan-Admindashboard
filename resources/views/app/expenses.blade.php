@extends('layouts.dash')

@section('title', 'Expenses')
@section('sub', 'Record and review business expenses against your ledger')

@section('action')
    @if (auth()->user()->role !== 'viewer')
        <button class="btn" type="button" data-modal-open="expenseModal" aria-haspopup="dialog" aria-controls="expenseModal">+ Record expense</button>
    @endif
@endsection

@section('content')
@if (session('status'))<p class="flash-success" role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<p class="flash-error" role="alert">{{ $errors->first() }}</p>@endif

@if (auth()->user()->role !== 'viewer')
<dialog class="workspace-modal" id="expenseModal" aria-labelledby="expenseTitle" @if ($errors->any()) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header"><div><h2 id="expenseTitle">Record expense</h2><p>Post a paid expense to the general ledger.</p></div><button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button></header>
        <form class="form create-form" method="POST" enctype="multipart/form-data" action="{{ route('payments.store') }}">
            @csrf
            <input type="hidden" name="kind" value="expense">
            <label>Date<input type="date" name="tx_date" value="{{ old('tx_date', now()->toDateString()) }}" required></label>
            <label>Amount ({{ $currency }})<input type="number" name="amount" value="{{ old('amount') }}" min="0.001" step="0.001" required></label>
            <label>Supplier (optional)<select name="contact_id"><option value="">No supplier</option>@foreach ($contacts as $contact)<option value="{{ $contact->id }}" @selected(old('contact_id') == $contact->id)>{{ $contact->name }}</option>@endforeach</select></label>
            <label>Payment method<select name="method" id="expenseMethod" required><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option></select></label>
            <label id="expenseBankAccountField">Bank account<select name="bank_account_id"><option value="">Select account</option>@foreach ($bankAccounts as $bankAccount)<option value="{{ $bankAccount->id }}">{{ $bankAccount->name }}</option>@endforeach</select></label>
            <label>Receipt<input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"><small>Required above {{ $currency }} {{ number_format($receiptThreshold, 3) }} · Maximum 5 MB</small></label>
            <label class="full">Description<input name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="e.g. Internet bill"></label>
            <div class="full"><button class="btn" type="submit">Save expense</button></div>
        </form>
    </div>
</dialog>
@endif

<x-card title="Expense transactions">
    <div class="tools"><input type="search" placeholder="Search expenses" aria-label="Search expenses" data-table-search></div>
    <div class="tbl"><table><thead><tr><th>Date</th><th>Description</th><th>Paid from</th><th>Supplier</th><th class="r">Amount ({{ $currency }})</th><th>Journal entry</th><th>Receipt</th></tr></thead><tbody data-filter-rows>
    @forelse ($expenses as $expense)
        <tr><td>{{ $expense->tx_date->format('d M Y') }}</td><td>{{ $expense->notes ?: $expense->account?->name }}</td><td>{{ $expense->bankAccount?->name ?? 'Cash' }}</td><td>{{ $expense->contact?->name ?? '—' }}</td><td class="r">{{ number_format((float) $expense->amount, 3) }}</td><td>{{ $expense->journalEntry?->entry_number ?? '—' }}</td><td>@if ($expense->receipt_path)<a href="{{ route('payments.receipt', $expense) }}">Download</a>@else — @endif</td></tr>
    @empty
        <tr><td colspan="7" class="empty-message">No expenses recorded.</td></tr>
    @endforelse
    </tbody></table></div>
</x-card>
@endsection

@push('scripts')
<script>
(() => {
    const method = document.getElementById('expenseMethod');
    const field = document.getElementById('expenseBankAccountField');
    if (!method || !field) return;
    const bank = field.querySelector('select');
    const sync = () => { const required = method.value !== 'cash'; field.hidden = !required; bank.required = required; };
    method.addEventListener('change', sync);
    sync();
})();
</script>
@endpush