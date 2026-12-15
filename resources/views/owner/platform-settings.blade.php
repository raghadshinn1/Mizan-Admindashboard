@extends('layouts.dash')

@section('title', 'Platform settings')
@section('sub', 'Current application and session configuration.')

@section('content')
@include('owner.partials.console-styles')
<x-card title="Runtime configuration">
    <dl class="owner-settings">
        @foreach ($settings as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Not set' }}</dd></div>
        @endforeach
    </dl>
    <p class="owner-note">These values are read-only here and are managed through the platform deployment configuration.</p>
</x-card>
@endsection