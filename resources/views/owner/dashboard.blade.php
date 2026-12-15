@extends('layouts.dash')

@section('title', 'Platform overview')
@section('sub', 'A snapshot of companies, access, and activity across Mizan.')

@section('content')
@include('owner.partials.console-styles')

<div class="owner-stats">
    <article><span>Companies</span><strong>{{ number_format($companyCount) }}</strong><a href="{{ route('owner.companies') }}">View companies</a></article>
    <article><span>Pending applications</span><strong>{{ number_format($pendingApplicationCount) }}</strong><a href="{{ route('owner.company-applications.index') }}">Review applications</a></article>
    <article><span>Active company admins</span><strong>{{ number_format($activeAdminCount) }}</strong><a href="{{ route('owner.company-admins') }}">Manage admins</a></article>
    <article><span>Company users</span><strong>{{ number_format($platformUserCount) }}</strong><a href="{{ route('owner.users') }}">View users</a></article>
    <article><span>Company invoices</span><strong>{{ number_format($invoiceCount) }}</strong><a href="{{ route('owner.companies') }}">View companies</a></article>
    <article><span>Platform owners</span><strong>{{ number_format($ownerCount) }}</strong><a href="{{ route('owner.users', ['role' => 'owner']) }}">View owners</a></article>
</div>

<div class="owner-overview-grid">
    <x-card title="Recent company applications">
        <div class="tbl"><table>
            <thead><tr><th>Company</th><th>Applicant</th><th>Submitted</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($recentApplications as $application)
                <tr>
                    <td><strong>{{ $application->company_name }}</strong></td>
                    <td>{{ $application->contact_name }}</td>
                    <td>{{ $application->created_at?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge {{ $application->status === 'pending' ? 'warn' : ($application->status === 'approved' ? 'ok' : 'mute') }}">{{ ucfirst($application->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-message">No company applications yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <a class="owner-card-link" href="{{ route('owner.company-applications.index', ['status' => 'all']) }}">View all applications</a>
    </x-card>

    <x-card title="Company snapshot">
        <div class="tbl"><table>
            <thead><tr><th>Company</th><th>Users</th><th>Invoices</th></tr></thead>
            <tbody>
            @forelse ($recentCompanies as $company)
                <tr><td><strong>{{ $company->name }}</strong></td><td>{{ $company->users_count }}</td><td>{{ number_format($company->invoices_count) }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty-message">No companies have been created yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <a class="owner-card-link" href="{{ route('owner.companies') }}">Open company directory</a>
    </x-card>
</div>
@endsection