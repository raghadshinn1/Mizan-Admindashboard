@extends('layouts.dash')

@section('title', 'Edit draft '.$invoice->number)
@section('sub', 'Only unposted drafts can be changed')

@section('content')
@if ($errors->any())<p class="flash-error" role="alert">{{ $errors->first() }}</p>@endif

<x-card title="Draft details">
    <form class="form create-form" method="POST" action="{{ route('invoices.update', $invoice) }}">
        @csrf
        @method('PUT')
        <label>{{ $invoice->type === 'sales' ? 'Customer' : 'Supplier' }}
            <select name="contact_id" required>
                @foreach ($contacts as $contact)
                    <option value="{{ $contact->id }}" @selected(old('contact_id', $invoice->contact_id) == $contact->id)>{{ $contact->name }}</option>
                @endforeach
            </select>
        </label>
        @if ($invoice->type === 'purchase')<label>Supplier invoice no.<input name="supplier_invoice_number" value="{{ old('supplier_invoice_number', $invoice->supplier_invoice_number) }}" maxlength="60"></label>@endif
        <label>Issue date<input type="date" name="issue_date" value="{{ old('issue_date', $invoice->issue_date->toDateString()) }}" required></label>
        <label>Due date<input type="date" name="due_date" value="{{ old('due_date', $invoice->due_date->toDateString()) }}" required></label>
        <div class="full"><strong>Invoice lines</strong></div>
        @foreach ($invoice->lines as $index => $line)
            <label class="full">Description<input name="lines[{{ $index }}][description]" value="{{ old("lines.{$index}.description", $line->description) }}" maxlength="255" required></label>
            <label>{{ $invoice->type === 'sales' ? 'Revenue' : 'Expense' }} account
                <select name="lines[{{ $index }}][account_id]" required>
                    @foreach ($invoiceAccounts as $account)<option value="{{ $account->id }}" @selected(old("lines.{$index}.account_id", $line->account_id) == $account->id)>{{ $account->code }} · {{ $account->name }}</option>@endforeach
                </select>
            </label>
            <label>Tax rate
                <select name="lines[{{ $index }}][tax_rate_id]" required>
                    @foreach ($taxRates as $taxRate)<option value="{{ $taxRate->id }}" @selected(old("lines.{$index}.tax_rate_id", $line->tax_rate_id) == $taxRate->id)>{{ $taxRate->name }} · {{ number_format((float) $taxRate->rate, 2) }}%</option>@endforeach
                </select>
            </label>
            <label>Quantity<input type="number" name="lines[{{ $index }}][quantity]" value="{{ old("lines.{$index}.quantity", $line->quantity) }}" min="0.001" step="0.001" required></label>
            <label>Unit price ({{ $currency }})<input type="number" name="lines[{{ $index }}][unit_price]" value="{{ old("lines.{$index}.unit_price", $line->unit_price) }}" min="0.001" step="0.001" required></label>
        @endforeach
        <div class="full"><button class="btn" type="submit">Save draft changes</button> <a class="btn ghost" href="{{ route('invoices.show', $invoice) }}">Cancel</a></div>
    </form>
</x-card>
@endsection