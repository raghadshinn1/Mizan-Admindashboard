@extends('layouts.dash')

@section('title', 'Sales')
@section('sub', 'Create, review and approve customer invoices')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@if (auth()->user()->role !== 'viewer')
<button class="btn" type="button" data-modal-open="invoiceCreateModal" aria-haspopup="dialog" aria-controls="invoiceCreateModal">+ New invoice</button>
<dialog class="workspace-modal workspace-modal--wide" id="invoiceCreateModal" aria-labelledby="invoiceCreateTitle" @if ($errors->any()) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="invoiceCreateTitle">Create sales invoice</h2><p>Enter the customer and invoice details.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
    @php
        $defaultTaxRateId = $taxRates->firstWhere('rate', 16)?->id ?? $taxRates->first()?->id;
        $formLines = old('lines', [[
            'account_id' => $invoiceAccounts->first()?->id,
            'tax_rate_id' => $defaultTaxRateId,
            'description' => '',
            'quantity' => '1.000',
            'unit_price' => '',
        ]]);
    @endphp
    <form class="form create-form" method="POST" action="{{ route('invoices.store') }}" data-invoice-form>
        @csrf
        <input type="hidden" name="type" value="sales">
        <label>Customer
            <select name="contact_id" required>
                <option value="">Select a customer</option>
                @foreach ($contacts as $contact)
                    <option value="{{ $contact->id }}" @selected(old('contact_id') == $contact->id)>{{ $contact->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Invoice date<input type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" required></label>
        <label>Due date<input type="date" name="due_date" value="{{ old('due_date', now()->addDays(30)->toDateString()) }}" required></label>
        <div class="full">
            <div class="invoice-lines-heading"><strong>Invoice line items</strong><button class="btn ghost" type="button" data-invoice-line-add>+ Add line</button></div>
            <div class="invoice-lines" data-invoice-lines>
                @foreach ($formLines as $index => $line)
                    <div class="invoice-line" data-invoice-line>
                        <label>Description<input name="lines[{{ $index }}][description]" maxlength="255" value="{{ $line['description'] ?? '' }}" required></label>
                        <label>Revenue account<select name="lines[{{ $index }}][account_id]" required>
                            <option value="">Select account</option>
                            @foreach ($invoiceAccounts as $account)
                                <option value="{{ $account->id }}" @selected(($line['account_id'] ?? '') == $account->id)>{{ $account->code }} · {{ $account->name }}</option>
                            @endforeach
                        </select></label>
                        <label>Quantity<input type="number" name="lines[{{ $index }}][quantity]" min="0.001" max="999999999999.999" step="0.001" value="{{ $line['quantity'] ?? '1.000' }}" required></label>
                        <label>Unit price ({{ $currency }})<input type="number" name="lines[{{ $index }}][unit_price]" min="0.001" max="999999999999.999" step="0.001" value="{{ $line['unit_price'] ?? '' }}" required></label>
                        <label>Tax rate<select name="lines[{{ $index }}][tax_rate_id]" data-invoice-tax required>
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
                    <label>Revenue account<select data-name="lines[__INDEX__][account_id]" required>
                        <option value="">Select account</option>
                        @foreach ($invoiceAccounts as $account)
                            <option value="{{ $account->id }}" @selected($account->id == $invoiceAccounts->first()?->id)>{{ $account->code }} · {{ $account->name }}</option>
                        @endforeach
                    </select></label>
                    <label>Quantity<input type="number" data-name="lines[__INDEX__][quantity]" min="0.001" max="999999999999.999" step="0.001" value="1.000" required></label>
                    <label>Unit price ({{ $currency }})<input type="number" data-name="lines[__INDEX__][unit_price]" min="0.001" max="999999999999.999" step="0.001" required></label>
                    <label>Tax rate<select data-name="lines[__INDEX__][tax_rate_id]" data-invoice-tax required>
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
                <div><span>Tax</span><strong>{{ $currency }} <b data-invoice-tax-total>0.000</b></strong></div>
                <div class="invoice-grand-total"><span>Total</span><strong>{{ $currency }} <b data-invoice-total>0.000</b></strong></div>
            </div>
        </div>
        <div class="full"><button class="btn" type="submit">Save draft invoice</button></div>
    </form>
    </div>
</dialog>
@endif

<div class="tabs" data-tabs>
    <button class="on" type="button" data-t="inv">Invoices</button>
    <button type="button" data-t="cn">Credit & debit notes</button>
</div>

<div class="pane on" data-p="inv">
    <x-card title="Customer invoices">
        <div class="tools">
            <input type="search" placeholder="Search invoices" aria-label="Search invoices" data-table-search>
            <select aria-label="Status" data-table-status>
                <option value="">All statuses</option>
                <option value="draft">Draft</option>
                <option value="open">Open</option>
                <option value="paid">Paid</option>
                <option value="voided">Voided</option>
            </select>
        </div>
        <div class="tbl">
            <table>
                <thead><tr><th>No.</th><th>Customer</th><th>Date</th><th>Due</th><th class="r">Amount ({{ $currency }})</th><th>Status</th><th>Action</th></tr></thead>
                <tbody data-filter-rows>
                @forelse ($invoices->where('doc_kind', 'invoice') as $invoice)
                    @php
                        $paid = $invoice->payments->where('kind', 'payment_in')->where('status', 'posted')->sum('amount');
                        $status = $invoice->status === 'open' && (float) $paid >= (float) $invoice->total - 0.0005 ? 'paid' : $invoice->status;
                    @endphp
                    <tr data-status="{{ $status }}">
                        <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->contact?->name ?? '—' }}</td>
                        <td>{{ $invoice->issue_date->format('d M Y') }}</td>
                        <td>{{ $invoice->due_date->format('d M Y') }}</td>
                        <td class="r">{{ number_format((float) $invoice->total, 3) }}</td>
                        <td><span class="badge {{ in_array($status, ['open', 'paid'], true) ? 'ok' : ($status === 'voided' ? 'bad' : 'warn') }}">{{ ucfirst($status) }}</span></td>
                        <td>
                            @if (in_array($invoice->status, ['draft', 'pending'], true) && in_array(auth()->user()->role, ['admin', 'accountant'], true))
                                @if ((int) $invoice->created_by === (int) auth()->id())
                                    <small>Creator cannot approve</small>
                                @elseif ((float) $invoice->total > $approvalLimit && auth()->user()->role !== 'admin')
                                    <small>Admin approval required</small>
                                @else
                                    <form method="POST" action="{{ route('invoices.approve', $invoice) }}">@csrf<button class="mini-action" type="submit">Approve & post</button></form>
                                @endif
                            @elseif ($invoice->status === 'open')
                                <small>{{ $invoice->journalEntry?->entry_number ?? '—' }}</small>
                                @if (auth()->user()->role === 'admin')
                                    <button class="mini-action" type="button" data-void-url="{{ route('invoices.void', $invoice) }}">Void</button>
                                @endif
                            @else
                                <small>{{ $invoice->voidEntry?->entry_number ?? '—' }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-message">No invoices yet. Create a draft to get started.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Approval creates a balanced journal entry. The person who created an invoice cannot approve it.</p>
    </x-card>
</div>

<div class="pane" data-p="cn">
    <x-card title="Credit and debit notes">
        <div class="tbl"><table><thead><tr><th>Number</th><th>Related invoice</th><th>Customer</th><th>Type</th><th>Date</th><th class="r">Amount</th><th>Status</th></tr></thead><tbody>
        @forelse ($invoices->whereIn('doc_kind', ['credit_note', 'debit_note']) as $note)
            <tr><td><a href="{{ route('invoices.show', $note) }}">{{ $note->number }}</a></td><td>{{ $note->relatedInvoice?->number ?? '—' }}</td><td>{{ $note->contact?->name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', $note->doc_kind)) }}</td><td>{{ $note->issue_date->format('d M Y') }}</td><td class="r">{{ number_format((float) $note->total, 3) }}</td><td>{{ ucfirst($note->status) }}</td></tr>
        @empty
            <tr><td colspan="7" class="empty-message">No credit or debit notes yet.</td></tr>
        @endforelse
        </tbody></table></div>
    </x-card>
</div>
@include('partials.invoice-void-modal')
@endsection
