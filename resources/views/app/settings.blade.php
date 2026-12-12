@extends('layouts.dash')

@section('title', 'Settings')
@section('sub', 'Company profile, team access and the append-only audit log')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

<div class="workspace-toolbar">
    <div class="tabs" data-tabs>
        <button class="on" type="button" data-t="users">Users & roles</button>
        <button type="button" data-t="profile">Company profile</button>
        <button type="button" data-t="audit">Audit log</button>
    </div>
    @if (auth()->user()->role === 'admin')
        <button class="btn" type="button" data-modal-open="userCreateModal" aria-haspopup="dialog" aria-controls="userCreateModal">+ Add user</button>
    @endif
</div>

<div class="pane on" data-p="users">
    <dialog class="workspace-modal" id="userCreateModal" aria-labelledby="userCreateTitle" @if (old('role') !== null) data-modal-autoshow @endif>
        <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="userCreateTitle">Add team member</h2><p>Create a company account with an assigned role.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <form class="form create-form" method="POST" action="{{ route('users.store') }}">
            @csrf
            <label>Name<input name="name" maxlength="120" required></label>
            <label>Email<input type="email" name="email" maxlength="190" required></label>
            <label>Role<select name="role" required><option value="accountant">Accountant</option><option value="viewer">Financial auditor (view only)</option><option value="admin">Admin</option></select></label>
            <label>Password <small>At least 12 characters</small><input type="password" name="password" minlength="12" required></label>
            <label>Confirm password<input type="password" name="password_confirmation" minlength="12" required></label>
            <div class="full"><button class="btn" type="submit">Add to company</button></div>
        </form>
        </div>
    </dialog>
    <x-card title="Team members">
        <div class="tbl">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($users as $user)
                    <tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->role === 'viewer' ? 'Financial auditor (view only)' : ucfirst($user->role) }}</td><td><span class="badge {{ $user->is_active ? 'ok' : 'bad' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="note">Accountants can enter invoices, expenses, contacts, payments, and journal entries. Only admins can approve invoices, close or reopen periods, change company settings, or manage users. Financial auditors have read-only access and cannot use invoice capture.</p>
    </x-card>
</div>

<div class="pane" data-p="profile">
    <x-card title="Company profile">
        <form class="form" method="POST" action="{{ route('company.update') }}">
            @csrf
            @method('PUT')
            <label>Company name<input name="name" value="{{ old('name', $company->name) }}" maxlength="150" required></label>
            <label>Tax ID<input name="tax_number" value="{{ old('tax_number', $company->tax_number) }}" maxlength="20"></label>
            <label>Currency<input value="{{ $company->currency_code }}" disabled></label>
            <label>Approval limit ({{ $company->currency_code }})<input type="number" name="approval_limit" value="{{ old('approval_limit', $company->approval_limit) }}" min="0" step="0.001" required></label>
            <label>Receipt threshold ({{ $company->currency_code }})<input type="number" name="receipt_threshold" value="{{ old('receipt_threshold', $company->receipt_threshold) }}" min="0" step="0.001" required></label>
            <div class="full"><button class="btn" type="submit">Save company settings</button></div>
        </form>
    </x-card>
</div>

<div class="pane" data-p="audit">
    <x-card title="Recent audit activity">
        <div class="tbl">
            <table>
                <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Reason / details</th></tr></thead>
                <tbody>
                @forelse ($auditLogs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td>{{ ucfirst($log->action) }}</td>
                        <td>{{ str_replace('_', ' ', $log->table_name) }} #{{ $log->row_id }}</td>
                        <td>{{ $log->reason ?: json_encode($log->new_data, JSON_UNESCAPED_UNICODE) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-message">No audit activity recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Every saved business operation adds a chained hash entry. Audit records are not editable from this screen.</p>
    </x-card>
</div>
@endsection
