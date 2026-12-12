@extends('layouts.dash')

@section('title', 'My profile')
@section('sub', 'Update your personal details and account password')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

<x-card title="Personal information">
    <form class="form" method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <label>Full name<input name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="120" required></label>
        <label>Email address<input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="190" required></label>
        <div class="full"><button class="btn" type="submit">Save profile</button></div>
    </form>
</x-card>

<x-card title="Change password">
    <form class="form" method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="name" value="{{ auth()->user()->name }}">
        <input type="hidden" name="email" value="{{ auth()->user()->email }}">
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>New password <small>At least 12 characters</small><input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>
        <label>Confirm new password<input type="password" name="new_password_confirmation" minlength="12" autocomplete="new-password" required></label>
        <div class="full"><button class="btn" type="submit">Update password</button></div>
    </form>
</x-card>
@endsection
