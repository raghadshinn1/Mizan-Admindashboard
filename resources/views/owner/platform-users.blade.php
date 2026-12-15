@extends('layouts.dash')

@section('title', 'Platform users')
@section('sub', 'Review user access across all companies and platform roles.')

@section('content')
@include('owner.partials.console-styles')
<form class="owner-toolbar" method="GET" action="{{ route('owner.users') }}">
    <label class="sr-only" for="userSearch">Search users</label>
    <input id="userSearch" type="search" name="q" value="{{ $search }}" placeholder="Search name or email">
    <label class="sr-only" for="userRole">Filter by role</label>
    <select id="userRole" name="role">
        @foreach (['all' => 'All roles', 'owner' => 'Owner', 'admin' => 'Admin', 'accountant' => 'Accountant', 'viewer' => 'Viewer'] as $value => $label)
            <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn" type="submit">Apply</button>
</form>

<x-card title="Users">
    <div class="tbl"><table>
        <thead><tr><th>Name</th><th>Email</th><th>Company</th><th>Role</th><th>Access</th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td><strong>{{ $user->name }}</strong></td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->company?->name ?? 'Mizan platform' }}</td>
                <td>{{ ucfirst($user->role) }}</td>
                <td><span class="badge {{ $user->is_active ? 'ok' : 'mute' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty-message">No users match these filters.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="owner-pagination"><span>{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ $users->total() }}</span><div>@if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">Previous</a>@endif @if ($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Next</a>@endif</div></div>
</x-card>
@endsection