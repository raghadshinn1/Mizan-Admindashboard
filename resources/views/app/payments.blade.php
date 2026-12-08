@extends('layouts.dash')

@section('title', 'Payments & Bank')
@section('sub', 'Record receipts, supplier payments and cash expenses')
@section('action')
    <a class="btn" href="{{ route('bank-reconciliation') }}">Reconcile a statement</a>
@endsection

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@if (auth()->user()->role !== 'viewer')
<button class="btn" type="button" data-modal-open="paymentCreateModal" aria-haspopup="dialog" aria-controls="paymentCreateModal">+ Record payment</button>
<dialog class="workspace-modal" id="paymentCreateModal" aria-labelledby="paymentCreateTitle" @if ($errors->any()) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
    <header class="workspace-modal__header">
        <div><h2 id="paymentCreateTitle">Record payment</h2><p>Record a customer receipt, supplier payment, or expense.</p></div>
        <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <form class="form create-form" method="POST" enctype="multipart/form-data" action="{{ route('payments.store') }}">
        @csrf
        <label>Transaction type
            <select name="kind" id="paymentKind" required>
                <option value="payment_in">Customer receipt</option>
                <option value="payment_out">Supplier payment</option>
                <option value="expense">Expense</option>
            </select>
        </label>
        <label>Open invoice
            <select name="invoice_id" id="paymentInvoice">
                <option value="">Select an invoice (not for expenses)</option>
                @foreach ($openInvoices as $invoice)
                    <option value="{{ $invoice->id }}" data-type="{{ $invoice->type }}">
                        {{ $invoice->number }} · {{ $invoice->contact?->name }} · {{ number_format((float) $invoice->total, 3) }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>Date<input type="date" name="tx_date" value="{{ now()->toDateString() }}" required></label>
        <label>Amount ({{ $currency }})<input type="number" name="amount" min="0.001" step="0.001" required></label>
        <label>Method
            <select name="method" id="paymentMethod" required>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank transfer</option>
                <option value="cliq">CliQ</option>
                <option value="cheque">Cheque</option>
                <option value="card">Card</option>
            </select>
        </label>
        <label id="paymentBankField">Bank account
            <select name="bank_account_id" id="paymentBank">
                <option value="">Select a bank account</option>
                @foreach ($bankAccounts as $bankAccount)
                    <option value="{{ $bankAccount->id }}">{{ $bankAccount->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Reference (optional)<input name="reference" maxlength="60"></label>
        <label>Receipt<input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"><small>Required above {{ $currency }} {{ number_format($receiptThreshold, 3) }} · Maximum 5 MB</small></label>
        <label class="full">Notes (optional)<input name="notes" maxlength="255"></label>
        <div class="full"><button class="btn" type="submit">Post payment and journal entry</button></div>
    </form>
    </div>
</dialog>
@endif

<div class="tabs" data-tabs>
    <button class="on" type="button" data-t="pay">Payments</button>
    <button type="button" data-t="bank">Bank accounts</button>
</div>

<div class="pane on" data-p="pay">
    <x-card title="Payment history">
        <div class="tools"><input type="search" placeholder="Search payments" aria-label="Search payments" data-table-search></div>
        <div class="tbl">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Document / Contact</th><th>Method</th><th class="r">Amount ({{ $currency }})</th><th>Status</th><th>Journal entry</th></tr></thead>
                <tbody data-filter-rows>
                @forelse ($payments as $payment)
                    <tr data-status="{{ $payment->status }}">
                        <td>{{ $payment->tx_date->format('d M Y') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($payment->kind)) }}</td>
                        <td>{{ $payment->invoice?->number ?? $payment->contact?->name ?? $payment->notes ?? 'Expense' }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($payment->method)) }}</td>
                        <td class="r">{{ number_format((float) $payment->amount, 3) }}</td>
                        <td><span class="badge {{ $payment->status === 'posted' ? 'ok' : 'bad' }}">{{ ucfirst($payment->status) }}</span></td>
                        <td>{{ $payment->journalEntry?->entry_number ?? '—' }}@if ($payment->receipt_path)<br><a href="{{ route('payments.receipt', $payment) }}">Receipt</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-message">No payments recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Each payment posts a balanced journal entry and cannot exceed its invoice balance.</p>
    </x-card>
</div>

<div class="pane" data-p="bank">
    <x-card title="Bank accounts">
        <div class="tbl">
            <table>
                <thead><tr><th>Account</th><th>Ledger account</th><th>IBAN</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($bankAccounts as $bankAccount)
                    <tr><td>{{ $bankAccount->name }}</td><td>{{ $bankAccount->account?->code }} · {{ $bankAccount->account?->name }}</td><td>{{ $bankAccount->iban ?: '—' }}</td><td><span class="badge ok">Active</span></td></tr>
                @empty
                    <tr><td colspan="4" class="empty-message">No bank accounts configured.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@push('scripts')
<script>
    (() => {
        const kind = document.getElementById('paymentKind');
        const method = document.getElementById('paymentMethod');
        const invoice = document.getElementById('paymentInvoice');
        const bank = document.getElementById('paymentBank');
        if (!kind || !method || !invoice || !bank) return;
        const sync = () => {
            const expense = kind.value === 'expense';
            const invoiceType = kind.value === 'payment_in' ? 'sales' : 'purchase';
            invoice.required = !expense;
            invoice.disabled = expense;
            [...invoice.options].forEach(option => {
                if (!option.dataset.type) return;
                option.hidden = expense || option.dataset.type !== invoiceType;
                if (option.selected && option.hidden) invoice.value = '';
            });
            bank.required = method.value !== 'cash';
            document.getElementById('paymentBankField').hidden = method.value === 'cash';
        };
        kind.addEventListener('change', sync);
        method.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
@endsection
