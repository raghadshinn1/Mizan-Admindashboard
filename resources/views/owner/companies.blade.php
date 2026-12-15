@extends('layouts.dash')

@section('title', 'Companies')
@section('sub', 'Directory of companies using the Mizan platform.')

@section('content')
@include('owner.partials.console-styles')
<form class="owner-toolbar" method="GET" action="{{ route('owner.companies') }}">
    <label class="sr-only" for="companySearch">Search companies</label>
    <input id="companySearch" type="search" name="q" value="{{ $search }}" placeholder="Search companies">
    <button class="btn" type="submit">Search</button>
    @if ($search !== '')<a class="btn btn-secondary" href="{{ route('owner.companies') }}">Clear</a>@endif
</form>

<x-card title="Company directory">
    <div class="tbl"><table>
        <thead><tr><th>Company</th><th>Tax ID</th><th>Currency</th><th>Users</th><th>Invoices</th></tr></thead>
        <tbody>
        @forelse ($companies as $company)
            <tr>
                <td><strong>{{ $company->name }}</strong></td>
                <td>{{ $company->tax_number ?: '—' }}</td>
                <td>{{ $company->currency_code }}</td>
                <td>{{ number_format($company->users_count) }}</td>
                <td>{{ number_format($company->invoices_count) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty-message">No companies match this search.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="owner-pagination">
        <span>{{ $companies->firstItem() ?? 0 }}–{{ $companies->lastItem() ?? 0 }} of {{ $companies->total() }}</span>
        <div>@if ($companies->previousPageUrl())<a href="{{ $companies->previousPageUrl() }}">Previous</a>@endif @if ($companies->nextPageUrl())<a href="{{ $companies->nextPageUrl() }}">Next</a>@endif</div>
    </div>
</x-card>
@endsection