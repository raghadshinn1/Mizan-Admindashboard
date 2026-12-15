@extends('layouts.dash')

@section('title', $title)
@section('sub', $sub)

@section('content')
@include('owner.partials.console-styles')
<x-card title="Billing is not configured">
    <div class="owner-empty-state">
        <svg class="icon" aria-hidden="true"><use href="#icon-credit-card"></use></svg>
        <div>
            <h2>{{ $title }} are not available yet</h2>
            <p>Mizan does not have platform subscription or billing records configured. No billing data is being shown.</p>
        </div>
    </div>
</x-card>
@endsection