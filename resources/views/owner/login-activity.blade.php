@extends('layouts.dash')

@section('title', 'Login activity')
@section('sub', 'Recent authenticated sessions recorded by the platform.')

@section('content')
@include('owner.partials.console-styles')
<x-card title="Recent sessions">
    <div class="tbl"><table>
        <thead><tr><th>User</th><th>Company</th><th>Role</th><th>IP address</th><th>Device</th><th>Last activity</th></tr></thead>
        <tbody>
        @forelse ($sessions as $session)
            <tr>
                <td><strong>{{ $session->user_name }}</strong><br><small>{{ $session->email }}</small></td>
                <td>{{ $session->company_name ?? 'Mizan platform' }}</td>
                <td>{{ ucfirst($session->role) }}</td>
                <td dir="ltr">{{ $session->ip_address ?: '—' }}</td>
                <td><span class="owner-device" title="{{ $session->user_agent }}">{{ $session->user_agent ?: 'Unknown device' }}</span></td>
                <td>{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $session->last_activity)->format('d M Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty-message">No recent authenticated sessions.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="owner-pagination"><span>{{ $sessions->firstItem() ?? 0 }}–{{ $sessions->lastItem() ?? 0 }} of {{ $sessions->total() }}</span><div>@if ($sessions->previousPageUrl())<a href="{{ $sessions->previousPageUrl() }}">Previous</a>@endif @if ($sessions->nextPageUrl())<a href="{{ $sessions->nextPageUrl() }}">Next</a>@endif</div></div>
    <p class="owner-note">Only recent sessions within the configured session lifetime are shown. Session identifiers and contents are never displayed.</p>
</x-card>
@endsection