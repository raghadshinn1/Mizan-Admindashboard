@extends('layouts.dash')

@section('title', 'Purchases')
@section('sub', 'Supplier bills and recorded business expenses')

@section('content')
@push('head')<style>.inline-void-form{display:flex;gap:6px;align-items:center;margin-top:6px}.inline-void-form input{width:150px;min-width:0;padding:5px 7px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:inherit;font-size:11px}.danger-action{color:#b42318}</style>@endpush
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@if (auth()->user()->role !== 'viewer')
<dialog class="workspace-modal workspace-modal--wide" id="billCreateModal" aria-labelledby="billCreateTitle" @if ($reviewedExtraction || ($errors->any() && old('kind') !== 'expense')) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="billCreateTitle">Create supplier bill</h2><p>Enter the supplier and bill details.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
        @if ($errors->any() && old('kind') !== 'expense')
            <p class="flash-error" role="alert">{{ $errors->first() }}</p>
        @endif
    @php
        $defaultTaxRateId = $taxRates->firstWhere('rate', 16)?->id ?? $taxRates->first()?->id;
        $extractedSubtotal = data_get($reviewedExtraction, 'data.subtotal');
        $extractedTax = data_get($reviewedExtraction, 'data.tax_amount');
        $extractedTotal = data_get($reviewedExtraction, 'data.total_amount');
        if (! is_numeric($extractedSubtotal) && is_numeric($extractedTax) && is_numeric($extractedTotal)) {
            $extractedSubtotal = (float) $extractedTotal - (float) $extractedTax;
        }
        $extractedTaxRate = is_numeric($extractedSubtotal) && (float) $extractedSubtotal > 0 && is_numeric($extractedTax)
            ? (float) $extractedTax / (float) $extractedSubtotal * 100
            : null;
        $matchedTaxRate = $extractedTaxRate === null
            ? null
            : $taxRates->first(fn ($rate) => abs((float) $rate->rate - $extractedTaxRate) < 0.1);
        $lineTaxRateId = $matchedTaxRate?->id ?? $defaultTaxRateId;
        $extractedUnitPrice = is_numeric($extractedSubtotal) && (float) $extractedSubtotal > 0
            ? number_format((float) $extractedSubtotal, 3, '.', '')
            : '';
        $formLines = old('lines', [[
            'account_id' => $invoiceAccounts->first()?->id,
            'tax_rate_id' => $lineTaxRateId,
            'description' => '',
            'quantity' => '1.000',
            'unit_price' => $extractedUnitPrice,
        ]]);
    @endphp
    <form class="form create-form" method="POST" action="{{ route('invoices.store') }}" enctype="multipart/form-data" data-invoice-form>
        @csrf
        <input type="hidden" name="type" value="purchase">
        @if ($reviewedExtraction)<input type="hidden" name="extraction_id" value="{{ $reviewedExtraction['id'] }}">@endif
        <label>Supplier
            <select name="contact_id" required>
                <option value="">Select a supplier</option>
                @foreach ($contacts as $contact)
                    <option value="{{ $contact->id }}" @selected(old('contact_id', $reviewedExtraction['supplier_contact_id'] ?? '') == $contact->id)>{{ $contact->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Supplier invoice number<input name="supplier_invoice_number" value="{{ old('supplier_invoice_number', data_get($reviewedExtraction, 'data.invoice_number')) }}" maxlength="60" required></label>
        <label>Bill date<input type="date" name="issue_date" value="{{ old('issue_date', data_get($reviewedExtraction, 'data.invoice_date', now()->toDateString())) }}" required></label>
        <label>Due date<input type="date" name="due_date" value="{{ old('due_date', data_get($reviewedExtraction, 'data.due_date', now()->addDays(30)->toDateString())) }}" required></label>
        <label class="full">Supplier invoice attachment
            @if ($reviewedExtraction)
                <small>AI source already attached: {{ $reviewedExtraction['original_name'] }}. No re-upload needed.</small>
            @else
                <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                <small>Required for bills at or above {{ $currency }} {{ number_format($receiptThreshold, 3) }}.</small>
            @endif
        </label>
        <div class="full">
            <div class="invoice-lines-heading"><strong>Bill line items</strong><button class="btn ghost" type="button" data-invoice-line-add>+ Add line</button></div>
            @if ($reviewedExtraction)
                <small>AI-filled totals are summarized as one line. Enter a description and confirm the expense account; split the line if the source has multiple items.</small>
            @endif
            <div class="invoice-lines" data-invoice-lines>
                @foreach ($formLines as $index => $line)
                    <div class="invoice-line" data-invoice-line>
                        <label>Description<input name="lines[{{ $index }}][description]" maxlength="255" value="{{ $line['description'] ?? '' }}" required></label>
                        <label>Expense account<select name="lines[{{ $index }}][account_id]" required>
                            <option value="">Select account</option>
                            @foreach ($invoiceAccounts as $account)
                                <option value="{{ $account->id }}" @selected(($line['account_id'] ?? '') == $account->id)>{{ $account->code }} · {{ $account->name }}</option>
                            @endforeach
                        </select></label>
                        <label>Quantity<input type="number" name="lines[{{ $index }}][quantity]" min="0.001" max="999999999999.999" step="0.001" value="{{ $line['quantity'] ?? '1.000' }}" required></label>
                        <label>Unit price ({{ $currency }})<input type="number" name="lines[{{ $index }}][unit_price]" min="0.001" max="999999999999.999" step="0.001" value="{{ $line['unit_price'] ?? '' }}" required></label>
                        <label>Input tax rate<select name="lines[{{ $index }}][tax_rate_id]" data-invoice-tax required>
                            <option value="">Select tax</option>
                            @foreach ($taxRates as $taxRate)
                                <option value="{{ $taxRate->id }}" data-rate="{{ $taxRate->rate }}" @selected(($line['tax_rate_id'] ?? '') == $taxRate->id)>{{ $taxRate->name }} · {{ number_format((float) $taxRate->rate, 2) }}%</option>
                            @endforeach
                        </select></label>
                        <button class="invoice-line-remove" type="button" data-invoice-line-remove aria-label="Remove line">×</button>
                    </div>
                @endforeach
            </div>
            <template data-invoice-line-template>
                <div class="invoice-line" data-invoice-line>
                    <label>Description<input data-name="lines[__INDEX__][description]" maxlength="255" required></label>
                    <label>Expense account<select data-name="lines[__INDEX__][account_id]" required>
                        <option value="">Select account</option>
                        @foreach ($invoiceAccounts as $account)
                            <option value="{{ $account->id }}" @selected($account->id == $invoiceAccounts->first()?->id)>{{ $account->code }} · {{ $account->name }}</option>
                        @endforeach
                    </select></label>
                    <label>Quantity<input type="number" data-name="lines[__INDEX__][quantity]" min="0.001" max="999999999999.999" step="0.001" value="1.000" required></label>
                    <label>Unit price ({{ $currency }})<input type="number" data-name="lines[__INDEX__][unit_price]" min="0.001" max="999999999999.999" step="0.001" required></label>
                    <label>Input tax rate<select data-name="lines[__INDEX__][tax_rate_id]" data-invoice-tax required>
                        <option value="">Select tax</option>
                        @foreach ($taxRates as $taxRate)
                            <option value="{{ $taxRate->id }}" data-rate="{{ $taxRate->rate }}" @selected($taxRate->id == $defaultTaxRateId)>{{ $taxRate->name }} · {{ number_format((float) $taxRate->rate, 2) }}%</option>
                        @endforeach
                    </select></label>
                    <button class="invoice-line-remove" type="button" data-invoice-line-remove aria-label="Remove line">×</button>
                </div>
            </template>
            <div class="invoice-totals" data-invoice-totals aria-live="polite">
                <div><span>Subtotal</span><strong>{{ $currency }} <b data-invoice-subtotal>0.000</b></strong></div>
                <div><span>Input tax</span><strong>{{ $currency }} <b data-invoice-tax-total>0.000</b></strong></div>
                <div class="invoice-grand-total"><span>Total payable</span><strong>{{ $currency }} <b data-invoice-total>0.000</b></strong></div>
            </div>
        </div>
        <div class="full"><button class="btn" type="submit">Save draft bill</button></div>
    </form>
    </div>
</dialog>
@endif

<div class="workspace-toolbar">
    @if (auth()->user()->role !== 'viewer')
        <button class="btn" type="button" data-modal-open="billCreateModal" aria-haspopup="dialog" aria-controls="billCreateModal">+ New supplier bill</button>
    @endif
    <div class="tabs" data-tabs>
        <button class="on" type="button" data-t="bills">Bills</button>
        <button type="button" data-t="exp">Expenses</button>
    </div>
</div>

<div class="pane on" data-p="bills">
    <x-card title="Supplier bills">
        <div class="tools">
            <input type="search" placeholder="Search supplier bills" aria-label="Search supplier bills" data-table-search>
            <select aria-label="Bill status" data-table-status>
                <option value="">All statuses</option>
                <option value="draft">Draft</option>
                <option value="open">Open</option>
                <option value="paid">Paid</option>
            </select>
        </div>
        <div class="tbl">
            <table>
                <thead><tr><th>No.</th><th>Supplier</th><th>Date</th><th>Due</th><th class="r">Amount ({{ $currency }})</th><th>Status</th><th>Approved by</th><th>Action</th></tr></thead>
                <tbody data-filter-rows>
                @forelse ($invoices->where('doc_kind', 'invoice') as $invoice)
                    @php
                        $paid = $invoice->payments->where('kind', 'payment_out')->where('status', 'posted')->sum('amount');
                        $status = $invoice->status === 'open' && (float) $paid >= (float) $invoice->total - 0.0005 ? 'paid' : $invoice->status;
                    @endphp
                    <tr data-status="{{ $status }}">
                        <td>{{ $invoice->number }}</td>
                        <td>{{ $invoice->contact?->name ?? '—' }}</td>
                        <td>{{ $invoice->issue_date->format('d M Y') }}</td>
                        <td>{{ $invoice->due_date->format('d M Y') }}</td>
                        <td class="r">{{ number_format((float) $invoice->total, 3) }}</td>
                        <td><span class="badge {{ in_array($status, ['open', 'paid'], true) ? 'ok' : 'warn' }}">{{ ucfirst($status) }}</span></td>
                        <td>{{ $invoice->approvedBy?->name ?? '—' }}</td>
                        <td>
                            @if (in_array($invoice->status, ['draft', 'pending'], true) && (auth()->user()->role === 'admin' || (auth()->user()->role === 'accountant' && (float) $invoice->total <= $approvalLimit)))
                                @if ((int) $invoice->created_by !== (int) auth()->id())
                                    <form method="POST" action="{{ route('invoices.approve', $invoice) }}">@csrf<button class="mini-action" type="submit">Approve & post</button></form>
                                @else
                                    <small>Creator cannot approve</small>
                                @endif
                            @else
                                <small>{{ $invoice->journalEntry?->entry_number ?? '—' }}</small>
                                @if ($invoice->status === 'open' && auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="inline-void-form">
                                        @csrf
                                        <input name="reason" minlength="10" maxlength="255" placeholder="Void reason (10+ chars)" aria-label="Void reason" required>
                                        <button class="mini-action danger-action" type="submit" onclick="return confirm('Void this invoice and post a reversing journal entry?')">Void</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-message">No supplier bills recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>

<div class="pane" data-p="exp">
    @if (auth()->user()->role !== 'viewer')
<button class="btn" type="button" data-modal-open="expenseCreateModal" aria-haspopup="dialog" aria-controls="expenseCreateModal">+ Record expense</button>
<dialog class="workspace-modal" id="expenseCreateModal" aria-labelledby="expenseCreateTitle" @if ($errors->any() && old('kind') === 'expense') data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
    <header class="workspace-modal__header">
        <div><h2 id="expenseCreateTitle">Record expense</h2><p>Post a paid business expense to the ledger.</p></div>
        <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
    </header>
        <form class="form create-form" method="POST" action="{{ route('payments.store') }}">
            @csrf
            <input type="hidden" name="kind" value="expense">
            <label>Expense date<input type="date" name="tx_date" value="{{ now()->toDateString() }}" required></label>
            <label>Amount ({{ $currency }})<input type="number" name="amount" min="0.001" step="0.001" required></label>
            <label>Supplier (optional)
                <select name="contact_id">
                    <option value="">No supplier</option>
                    @foreach ($contacts as $contact)
                        <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Payment method<select name="method" id="expensePaymentMethod" required><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option></select></label>
            <label class="bank-account-field" id="expenseBankField">Bank account
                <select name="bank_account_id"><option value="">Select a bank account</option>@foreach ($bankAccounts ?? [] as $bankAccount)<option value="{{ $bankAccount->id }}">{{ $bankAccount->name }}</option>@endforeach</select>
            </label>
            <label class="full">Description<input name="notes" maxlength="255" placeholder="e.g. Internet bill"></label>
            <div class="full"><button class="btn" type="submit">Record expense</button></div>
        </form>
        </div>
    </dialog>
    @endif
    <x-card title="Recorded expenses">
        <div class="tbl">
            <table>
                <thead><tr><th>Date</th><th>Description</th><th>Payment method</th><th class="r">Amount ({{ $currency }})</th><th>Journal entry</th></tr></thead>
                <tbody>
                @forelse ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->tx_date->format('d M Y') }}</td>
                        <td>{{ $expense->notes ?: $expense->account?->name }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($expense->method)) }}</td>
                        <td class="r">{{ number_format((float) $expense->amount, 3) }}</td>
                        <td>{{ $expense->journalEntry?->entry_number ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-message">No expenses recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Expense entries are posted immediately to the general ledger.</p>
    </x-card>
</div>
@push('scripts')
<script>
    (() => {
        const method = document.getElementById('expensePaymentMethod');
        const field = document.getElementById('expenseBankField');
        if (!method || !field) return;
        const bank = field.querySelector('select');
        const sync = () => {
            const requiresBank = method.value !== 'cash';
            field.hidden = !requiresBank;
            bank.required = requiresBank;
        };
        method.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
@endsection
