@extends('layouts.dash')

@section('title', 'Company admins')
@section('sub', 'Manage administrator access across all companies')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

<div class="stats">
    <article><span>Companies</span><strong>{{ $companies->count() }}</strong></article>
    <article><span>Company admins</span><strong>{{ $adminCount }}</strong></article>
    <article><span>Active admins</span><strong>{{ $activeAdminCount }}</strong></article>
    <article><span>Company users</span><strong>{{ $userCount }}</strong></article>
    <article><span>Invoices in platform</span><strong>{{ $invoiceCount }}</strong></article>
    <article><span>Platform owners</span><strong>{{ $ownerCount }}</strong></article>
</div>

<div class="section-head">
    <div><h2>Administrator access</h2><p>Only company administrator accounts can be managed here.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-secondary" href="{{ route('owner.company-applications.index') }}">Review company applications</a>
        <button class="btn" type="button" data-modal-open="ownerAdminModal" aria-haspopup="dialog" aria-controls="ownerAdminModal">+ Add company admin</button>
    </div>
</div>

<dialog class="workspace-modal" id="ownerAdminModal" aria-labelledby="ownerAdminTitle" @if (old('company_id') !== null) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="ownerAdminTitle">Add company admin</h2><p>Create an administrator account for a company.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <form class="form create-form" method="POST" action="{{ route('owner.admins.store') }}">
            @csrf
            <label>Company
                <select name="company_id" required>
                    <option value="">Select a company</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Name<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" maxlength="190" required></label>
            <label>Password <small>At least 12 characters</small><input type="password" name="password" minlength="12" required></label>
            <label>Confirm password<input type="password" name="password_confirmation" minlength="12" required></label>
            <div class="full"><button class="btn" type="submit" @disabled($companies->isEmpty())>Create admin</button></div>
        </form>
    </div>
</dialog>

<x-card title="Companies and administrators">
    <div class="tbl">
        <table>
            <thead><tr><th>Company</th><th>Administrators</th><th>Team size</th><th>Invoices</th><th>Access</th></tr></thead>
            <tbody>
            @forelse ($companies as $company)
                <tr>
                    <td><strong>{{ $company->name }}</strong><br><small>{{ $company->currency_code }} · {{ $company->tax_number ?: 'No tax ID' }}</small></td>
                    <td>
                        @forelse ($company->users as $admin)
                            <div class="owner-admin-row">
                                <span><strong>{{ $admin->name }}</strong><small>{{ $admin->email }}</small></span>
                                <form method="POST" action="{{ route('owner.admins.status', $admin) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $admin->is_active ? 0 : 1 }}">
                                    <button class="btn btn-small {{ $admin->is_active ? 'btn-secondary' : '' }}" type="submit">{{ $admin->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            </div>
                        @empty
                            <span class="empty-message">No administrators assigned</span>
                        @endforelse
                    </td>
                    <td>{{ $company->users_count }}</td>
                    <td>{{ number_format((int) $company->invoices_count) }}</td>
                    <td><span class="badge {{ $company->users->contains(fn ($admin) => $admin->is_active) ? 'ok' : 'bad' }}">{{ $company->users->contains(fn ($admin) => $admin->is_active) ? 'Admin active' : 'No active admin' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-message">No companies have been created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection

@push('head')
<style>
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:24px}
.stats article{display:grid;gap:7px;padding:18px 20px;border:1px solid var(--line);border-radius:8px;background:var(--card)}
.stats article span,.owner-admin-row small{color:var(--mut);font-size:13px}
.stats article strong{font-size:25px;font-weight:650}
.section-head{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:26px 0 16px}
.section-head h2{margin:0;font-size:18px}
.section-head p{margin:5px 0 0;color:var(--muted);font-size:13px}
.owner-admin-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:8px 0}
.owner-admin-row+.owner-admin-row{border-top:1px solid var(--line)}
.owner-admin-row>span{display:grid;gap:3px;min-width:0}
.owner-admin-row form{flex:none}
.btn-small{padding:7px 10px;font-size:12px}
.btn-secondary{background:var(--card);color:var(--plum);border:1px solid var(--line)}
@media(max-width:720px){.stats{grid-template-columns:1fr}.section-head{align-items:flex-start;flex-direction:column}.owner-admin-row{align-items:flex-start;flex-direction:column}.owner-admin-row form,.owner-admin-row button{width:100%}}
</style>
@endpush