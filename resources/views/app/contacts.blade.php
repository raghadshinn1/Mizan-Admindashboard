@extends('layouts.dash')

@section('title', 'Customers & Suppliers')
@section('sub', 'Manage the people and businesses your company works with')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@if (auth()->user()->role !== 'viewer')
<button class="btn" type="button" data-modal-open="contactCreateModal" aria-haspopup="dialog" aria-controls="contactCreateModal">+ New contact</button>
<dialog class="workspace-modal" id="contactCreateModal" aria-labelledby="contactCreateTitle" @if ($errors->any()) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="contactCreateTitle">Add a contact</h2><p>Save a customer, supplier, or both for this company.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
    <form class="form create-form" method="POST" action="{{ route('contacts.store') }}">
        @csrf
        <label>Contact type
            <select name="type" required>
                <option value="customer">Customer</option>
                <option value="supplier">Supplier</option>
                <option value="both">Customer and supplier</option>
            </select>
        </label>
        <label>Name<input name="name" maxlength="150" value="{{ old('name') }}" required></label>
        <label>Tax ID<input name="tax_number" maxlength="20" value="{{ old('tax_number') }}"></label>
        <label>Phone<input name="phone" maxlength="30" value="{{ old('phone') }}"></label>
        <label>Email<input type="email" name="email" maxlength="190" value="{{ old('email') }}"></label>
        <div class="full"><button class="btn" type="submit">Save contact</button></div>
    </form>
    </div>
</dialog>
@endif

<div class="tabs" data-tabs>
    <button class="on" type="button" data-t="cust">Customers</button>
    <button type="button" data-t="supp">Suppliers</button>
</div>

@foreach (['cust' => ['customer', 'Customers'], 'supp' => ['supplier', 'Suppliers']] as $tab => [$type, $label])
    <div class="pane {{ $loop->first ? 'on' : '' }}" data-p="{{ $tab }}">
        <x-card title="{{ $label }}">
            <div class="tools"><input type="search" placeholder="Search {{ strtolower($label) }}" aria-label="Search {{ strtolower($label) }}" data-table-search></div>
            <div class="tbl">
                <table>
                    <thead><tr><th>Name</th><th>Tax ID</th><th>Phone</th><th>Email</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody data-filter-rows>
                    @forelse ($contacts->whereIn('type', [$type, 'both']) as $contact)
                        <tr data-status="{{ $contact->is_active ? 'active' : 'inactive' }}">
                            <td>{{ $contact->name }}</td><td>{{ $contact->tax_number ?: '—' }}</td>
                            <td>{{ $contact->phone ?: '—' }}</td><td>{{ $contact->email ?: '—' }}</td>
                            <td>{{ $contact->type === 'both' ? 'Customer & supplier' : ucfirst($contact->type) }}</td>
                            <td><span class="badge {{ $contact->is_active ? 'ok' : 'mute' }}">{{ $contact->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                @if (auth()->user()->role !== 'viewer')
                                    <button class="mini-action" type="button" data-modal-open="contactEdit-{{ $tab }}-{{ $contact->id }}">Edit</button>
                                    <dialog class="workspace-modal" id="contactEdit-{{ $tab }}-{{ $contact->id }}" aria-labelledby="contactEditTitle-{{ $tab }}-{{ $contact->id }}">
                                        <div class="workspace-modal__surface">
                                            <header class="workspace-modal__header"><div><h2 id="contactEditTitle-{{ $tab }}-{{ $contact->id }}">Edit contact</h2><p>Changes are recorded in the company audit log.</p></div><button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button></header>
                                            <form class="form create-form" method="POST" action="{{ route('contacts.update', $contact) }}">
                                                @csrf
                                                @method('PUT')
                                                <label>Contact type<select name="type" required><option value="customer" @selected($contact->type === 'customer')>Customer</option><option value="supplier" @selected($contact->type === 'supplier')>Supplier</option><option value="both" @selected($contact->type === 'both')>Customer and supplier</option></select></label>
                                                <label>Name<input name="name" value="{{ $contact->name }}" maxlength="150" required></label>
                                                <label>Tax ID<input name="tax_number" value="{{ $contact->tax_number }}" maxlength="20"></label>
                                                <label>Phone<input name="phone" value="{{ $contact->phone }}" maxlength="30"></label>
                                                <label>Email<input type="email" name="email" value="{{ $contact->email }}" maxlength="190"></label>
                                                <div class="full"><button class="btn" type="submit">Save changes</button></div>
                                            </form>
                                        </div>
                                    </dialog>
                                @endif
                                @if (auth()->user()->role === 'admin')
                                    <form method="POST" action="{{ route('contacts.status', $contact) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $contact->is_active ? 0 : 1 }}">
                                        <button class="mini-action" type="submit">{{ $contact->is_active ? 'Archive' : 'Reactivate' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-message">No {{ strtolower($label) }} yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endforeach
@endsection
