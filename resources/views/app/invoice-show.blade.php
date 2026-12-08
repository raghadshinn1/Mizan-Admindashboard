@extends('layouts.dash')

@section('title', ($invoice->doc_kind === 'invoice' ? 'Invoice ' : ucfirst(str_replace('_', ' ', $invoice->doc_kind)).' ').$invoice->number)
@section('sub', $invoice->contact?->name ?? 'Invoice details')
@section('action')
    <button class="btn" type="button" onclick="window.print()">Print / Save PDF</button>
@endsection

@section('content')
@if (session('status'))<p class="flash-success" role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<p class="flash-error" role="alert">{{ $errors->first() }}</p>@endif

<div class="invoice-detail-actions screen-only">
    <a class="btn ghost" href="{{ route($invoice->type === 'sales' ? 'sales' : 'purchases') }}">Back to {{ $invoice->type === 'sales' ? 'sales' : 'purchases' }}</a>
    @if ($invoice->status === 'draft' && in_array(auth()->user()->role, ['admin', 'accountant'], true) && ((int) $invoice->created_by === (int) auth()->id() || auth()->user()->role === 'admin'))
        <a class="btn ghost" href="{{ route('invoices.edit', $invoice) }}">Edit draft</a>
        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" onsubmit="return confirm('Delete this unposted draft?')">
            @csrf
            @method('DELETE')
            <button class="btn danger" type="submit">Delete draft</button>
        </form>
    @elseif (in_array($invoice->status, ['draft', 'pending'], true) && (int) $invoice->created_by !== (int) auth()->id() && (auth()->user()->role === 'admin' || (auth()->user()->role === 'accountant' && (float) $invoice->total <= $approvalLimit)))
        <form method="POST" action="{{ route('invoices.approve', $invoice) }}">@csrf<button class="btn" type="submit">Approve & post</button></form>
    @endif
    @if ($invoice->status === 'open' && auth()->user()->role === 'admin')
        <button class="btn danger" type="button" data-void-url="{{ route('invoices.void', $invoice) }}">Void invoice</button>
    @endif
    @if ($invoice->status === 'open' && $invoice->doc_kind === 'invoice' && in_array(auth()->user()->role, ['admin', 'accountant'], true))
        <button class="btn ghost" type="button" data-modal-open="invoiceNoteModal">New credit/debit note</button>
    @endif
</div>

<article class="invoice-paper">
    <header class="invoice-paper__head">
        <div><span>MIZAN</span><h2>{{ $invoice->doc_kind === 'invoice' ? 'Invoice' : ucfirst(str_replace('_', ' ', $invoice->doc_kind)) }}</h2></div>
        <div class="invoice-paper__number"><small>Document number</small><strong>{{ $invoice->number }}</strong><span class="badge {{ $invoice->status === 'open' ? 'ok' : ($invoice->status === 'voided' ? 'bad' : 'warn') }}">{{ ucfirst($invoice->status) }}</span></div>
    </header>
    <div class="invoice-paper__meta">
        <div><small>{{ $invoice->type === 'sales' ? 'Customer' : 'Supplier' }}</small><strong>{{ $invoice->contact?->name ?? '—' }}</strong>@if ($invoice->contact?->tax_number)<span>{{ $invoice->contact->tax_number }}</span>@endif</div>
        <div><small>Issue date</small><strong>{{ $invoice->issue_date->format('d M Y') }}</strong></div>
        <div><small>Due date</small><strong>{{ $invoice->due_date->format('d M Y') }}</strong></div>
        @if ($invoice->supplier_invoice_number)<div><small>Supplier reference</small><strong>{{ $invoice->supplier_invoice_number }}</strong></div>@endif
    </div>
    @if ($invoice->relatedInvoice)<p>Related invoice: <a href="{{ route('invoices.show', $invoice->relatedInvoice) }}">{{ $invoice->relatedInvoice->number }}</a></p>@endif
    <div class="tbl invoice-paper__lines">
        <table>
            <thead><tr><th>Description</th><th>Account</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Tax</th><th class="r">Line total</th></tr></thead>
            <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td>{{ $line->account?->code }} · {{ $line->account?->name }}</td>
                    <td class="r">{{ number_format((float) $line->quantity, 3) }}</td>
                    <td class="r">{{ number_format((float) $line->unit_price, 3) }}</td>
                    <td class="r">{{ number_format((float) $line->tax_amount, 3) }} <small>({{ number_format((float) $line->tax_rate, 2) }}%)</small></td>
                    <td class="r">{{ number_format((float) $line->line_total, 3) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="invoice-paper__totals">
        <div><span>Subtotal</span><strong>{{ $currency }} {{ number_format((float) $invoice->subtotal, 3) }}</strong></div>
        <div><span>Tax</span><strong>{{ $currency }} {{ number_format((float) $invoice->tax_total, 3) }}</strong></div>
        <div class="invoice-paper__grand"><span>Total</span><strong>{{ $currency }} {{ number_format((float) $invoice->total, 3) }}</strong></div>
    </div>
    <footer class="invoice-paper__foot">
        <div><small>Created by</small><strong>{{ $invoice->createdBy?->name ?? '—' }}</strong></div>
        <div><small>Approved by</small><strong>{{ $invoice->approvedBy?->name ?? 'Not approved' }}</strong></div>
        <div><small>Journal entry</small><strong>{{ $invoice->journalEntry?->entry_number ?? 'Not posted' }}</strong></div>
        @if ($invoice->voidEntry)<div><small>Reversal entry</small><strong>{{ $invoice->voidEntry->entry_number }}</strong></div>@endif
    </footer>
    @if ($invoice->attachment_path && $invoice->status !== 'voided')
        <a class="screen-only" href="{{ route('invoices.attachment', $invoice) }}">Download source document</a>
    @endif
</article>

@if ($invoice->payments->isNotEmpty())
    <x-card title="Payments against this invoice">
        <div class="tbl"><table><thead><tr><th>Date</th><th>Amount</th><th>Status</th><th>Receipt</th></tr></thead><tbody>
        @foreach ($invoice->payments as $payment)
            <tr><td>{{ $payment->tx_date->format('d M Y') }}</td><td>{{ $currency }} {{ number_format((float) $payment->amount, 3) }}</td><td>{{ ucfirst($payment->status) }}</td><td>@if ($payment->receipt_path)<a href="{{ route('payments.receipt', $payment) }}">Download</a>@else — @endif</td></tr>
        @endforeach
        </tbody></table></div>
    </x-card>
@endif

@if ($invoice->relatedDocuments->isNotEmpty())
    <x-card title="Related credit and debit notes">
        <div class="tbl"><table><thead><tr><th>Note</th><th>Type</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
        @foreach ($invoice->relatedDocuments as $relatedDocument)
            <tr><td><a href="{{ route('invoices.show', $relatedDocument) }}">{{ $relatedDocument->number }}</a></td><td>{{ ucfirst(str_replace('_', ' ', $relatedDocument->doc_kind)) }}</td><td>{{ $relatedDocument->issue_date->format('d M Y') }}</td><td>{{ $currency }} {{ number_format((float) $relatedDocument->total, 3) }}</td><td>{{ ucfirst($relatedDocument->status) }}</td></tr>
        @endforeach
        </tbody></table></div>
    </x-card>
@endif

@if ($invoice->status === 'open' && $invoice->doc_kind === 'invoice' && in_array(auth()->user()->role, ['admin', 'accountant'], true))
    <dialog class="workspace-modal" id="invoiceNoteModal" aria-labelledby="invoiceNoteTitle">
        <div class="workspace-modal__surface">
            <header class="workspace-modal__header"><div><h2 id="invoiceNoteTitle">Create note</h2><p>The note stays a draft until approved.</p></div><button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button></header>
            <form class="form create-form" method="POST" action="{{ route('invoices.notes.store', $invoice) }}">
                @csrf
                <label>Note type<select name="doc_kind" required><option value="credit_note">Credit note</option><option value="debit_note">Debit note</option></select></label>
                <label>Invoice portion (%)<input type="number" name="percentage" min="0.001" max="100" step="0.001" value="100" required><small>Credit notes cannot exceed the unpaid balance.</small></label>
                <label>Issue date<input type="date" name="issue_date" value="{{ now()->toDateString() }}" required></label>
                <label class="full">Reason<input name="reason" minlength="5" maxlength="200" required></label>
                <div class="full"><button class="btn" type="submit">Create draft note</button></div>
            </form>
        </div>
    </dialog>
@endif

@include('partials.invoice-void-modal')
@endsection

@push('head')
<style>
.invoice-detail-actions{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.invoice-detail-actions form{margin:0}
.btn.danger{background:#a83c42;color:#fff}
.invoice-paper{max-width:980px;margin:0 auto 24px;padding:34px;background:#fff;color:#203238;border:1px solid #d5dfe0;border-radius:8px}
.invoice-paper__head,.invoice-paper__meta,.invoice-paper__foot{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}
.invoice-paper__head{padding-bottom:22px;border-bottom:1px solid #d5dfe0}
.invoice-paper__head>div:first-child span{font-size:12px;font-weight:800;letter-spacing:1px;color:#527078}
.invoice-paper__head h2{margin:8px 0 0;font-size:28px}
.invoice-paper__number{display:grid;justify-items:end;gap:4px}
.invoice-paper__number small,.invoice-paper__meta small,.invoice-paper__foot small{color:#61767a}
.invoice-paper__number strong{font-size:20px}
.invoice-paper__meta{padding:22px 0}
.invoice-paper__meta>div,.invoice-paper__foot>div{display:grid;gap:4px}
.invoice-paper__lines{border-radius:0}
.invoice-paper__totals{width:min(360px,100%);margin:18px 0 20px auto}
.invoice-paper__totals>div{display:flex;justify-content:space-between;padding:7px 0}
.invoice-paper__grand{border-top:1px solid #95a9ab;font-size:18px}
.invoice-paper__foot{border-top:1px solid #d5dfe0;padding-top:18px}
@media print{body{background:#fff!important}.shell{display:block}.shell>#sidebar,.top,.scrim,.ph,.screen-only,.invoice-detail-actions,.card{display:none!important}.main,.page{padding:0!important;max-width:none!important}.invoice-paper{max-width:none;border:0;border-radius:0;margin:0;padding:12mm}.invoice-paper__lines{overflow:visible}.invoice-paper__lines table{min-width:0}}
</style>
@endpush