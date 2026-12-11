@extends('layouts.dash')

@section('title', 'Company applications')
@section('sub', 'Review companies requesting access to Mizan')

@section('content')
@php
    $labels = [
        'pending' => 'Pending review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'all' => 'All applications',
    ];
@endphp

<div class="company-applications-tools">
    <div class="filters" aria-label="Application status">
        @foreach ($labels as $value => $label)
            <a class="filter {{ $status === $value ? 'active' : '' }}" href="{{ route('owner.company-applications.index', ['status' => $value]) }}" @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
    <span class="muted">{{ $applications->total() }} results</span>
</div>

@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@forelse ($applications as $application)
    <article class="application">
        <div class="application-head">
            <div>
                <span class="badge {{ $application->status }}">{{ $labels[$application->status] ?? ucfirst($application->status) }}</span>
                <h2>{{ $application->company_name }}</h2>
                <p class="application-meta">Application #{{ $application->id }} · {{ $application->created_at->format('Y-m-d H:i') }}</p>
            </div>
        </div>

        <dl class="details">
            <div><dt>Country / Industry</dt><dd>{{ $application->country }} / {{ $application->industry }}</dd></div>
            <div><dt>Representative</dt><dd>{{ $application->contact_name }} · {{ $application->job_title }}</dd></div>
            <div><dt>Email · Unverified</dt><dd dir="ltr">{{ $application->email }}</dd></div>
            <div><dt>Phone</dt><dd dir="ltr">{{ $application->phone }}</dd></div>
            <div class="full"><dt>Applicant notes</dt><dd>{{ $application->notes ?: 'No additional notes' }}</dd></div>
        </dl>

        @if ($application->status === 'pending')
            <form class="review-form" method="POST" action="{{ route('owner.company-applications.review', $application) }}">
                @csrf
                @method('PATCH')
                <label class="field" for="review-{{ $application->id }}">Internal review note · Required when rejecting
                    <textarea id="review-{{ $application->id }}" name="review_note" maxlength="2000">{{ old('review_note') }}</textarea>
                </label>
                <p class="muted">Approval records a review decision only. It does not create a company or login account.</p>
                <div class="review-actions">
                    <button name="decision" value="approved" type="submit">Approve application</button>
                    <button name="decision" value="rejected" type="submit" class="danger">Reject application</button>
                </div>
            </form>
        @else
            <div class="review-result">
                <strong>Review completed</strong>
                <p>{{ $application->reviewed_at?->format('Y-m-d H:i') ?? 'Unknown time' }} · Reviewer ID {{ $application->reviewed_by ?? '-' }}</p>
                <p>{{ $application->review_note ?: 'No internal review note' }}</p>
            </div>
        @endif
    </article>
@empty
    <section class="application"><p class="muted">No applications match this status.</p></section>
@endforelse

@if ($applications->hasPages())
    <div class="pagination">
        @if ($applications->previousPageUrl())
            <a class="button secondary" href="{{ $applications->previousPageUrl() }}">Previous</a>
        @endif
        @if ($applications->nextPageUrl())
            <a class="button secondary" href="{{ $applications->nextPageUrl() }}">Next</a>
        @endif
    </div>
@endif
@endsection

@push('head')
<link rel="stylesheet" href="{{ asset('css/company-applications.css') }}">
@endpush
