@extends('layouts.dash')

@section('title', 'Audit log')
@section('sub', 'Append-only activity recorded across platform companies.')

@section('content')
@include('owner.partials.console-styles')
<x-card title="Recorded activity">
    <div class="tbl"><table>
        <thead><tr><th>Time</th><th>Company</th><th>User</th><th>Action</th><th>Record</th><th>Reason</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td>{{ $log->created_at?->format('d M Y H:i:s') ?? '—' }}</td>
                <td>{{ $log->company?->name ?? '—' }}</td>
                <td>{{ $log->user?->name ?? 'System' }}</td>
                <td>{{ ucfirst($log->action) }}</td>
                <td>{{ str_replace('_', ' ', $log->table_name) }} #{{ $log->row_id }}</td>
                <td>{{ $log->reason ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty-message">No audit activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="owner-pagination"><span>{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }}</span><div>@if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">Previous</a>@endif @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}">Next</a>@endif</div></div>
    <p class="owner-note">Audit records are read-only and are not editable from this screen.</p>
</x-card>
@endsection