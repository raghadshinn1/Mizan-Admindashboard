@extends('layouts.dash')

@section('title', 'Company applications')
@section('sub', 'Review companies requesting access to Mizan')
@section('theme', 'owner-applications-theme')

@section('content')
<div class="owner-applications">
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
    <section class="owner-applications-empty">
        <span class="owner-applications-empty-icon"><svg class="icon" aria-hidden="true"><use href="#icon-file-text"></use></svg></span>
        <div>
            <h2>{{ $status === 'pending' ? 'No pending applications' : ($status === 'all' ? 'No applications yet' : 'No '.$status.' applications') }}</h2>
            <p>{{ $status === 'pending' ? 'New company requests will appear here when submitted.' : 'Try another status filter to review company requests.' }}</p>
        </div>
        @if ($status === 'pending')
            <a class="owner-applications-link" href="{{ route('owner.company-applications.index', ['status' => 'all']) }}">View all applications</a>
        @endif
    </section>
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
</div>
@endsection

@push('head')
<style>
.owner-applications{max-width:1180px;margin:0 auto}
.owner-applications .company-applications-tools{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:16px}
.owner-applications .filters{display:flex;flex-wrap:wrap;gap:8px}
.owner-applications .filter{display:inline-flex;align-items:center;min-height:38px;padding:8px 13px;border:1px solid var(--workspace-line,var(--line));border-radius:8px;background:var(--workspace-panel,var(--card));color:var(--workspace-muted,var(--mut));font-size:13px;font-weight:600;text-decoration:none}
.owner-applications .filter:hover{border-color:var(--workspace-accent,#79d9ae);color:var(--workspace-text,var(--plum))}
.owner-applications .filter.active{border-color:var(--workspace-accent,#79d9ae);background:rgba(121,217,174,.1);color:var(--workspace-accent,#79d9ae)}
.owner-applications .application{margin-bottom:12px;padding:20px;border:1px solid var(--workspace-line,var(--line));border-radius:10px;background:var(--workspace-panel,var(--card));color:var(--workspace-text,var(--plum))}
.owner-applications .application-head{display:flex;justify-content:space-between;gap:16px;margin-bottom:18px}
.owner-applications .application h2{margin:10px 0 4px;font-size:19px;line-height:1.3}
.owner-applications .application-meta,.owner-applications .muted{color:var(--workspace-muted,var(--mut));font-size:12px}
.owner-applications .details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 22px;margin:0;padding:16px 0;border-block:1px solid var(--workspace-line,var(--line))}
.owner-applications .details>div{min-width:0}
.owner-applications .details dt{margin-bottom:4px;color:var(--workspace-muted,var(--mut));font-size:11px;font-weight:600}
.owner-applications .details dd{margin:0;font-size:13px;overflow-wrap:anywhere}
.owner-applications .details .full{grid-column:1/-1}
.owner-applications .review-form{display:grid;gap:10px;margin-top:16px}
.owner-applications .field{display:grid;gap:7px;color:var(--workspace-text,var(--plum));font-size:12px;font-weight:600}
.owner-applications .field textarea{min-height:72px;padding:10px 12px;border:1px solid var(--workspace-line,var(--line));border-radius:8px;background:var(--workspace-panel-2,var(--card));color:var(--workspace-text,var(--plum));font:inherit;resize:vertical}
.owner-applications .review-actions{display:flex;flex-wrap:wrap;gap:8px}
.owner-applications .review-actions button{min-height:38px;padding:8px 13px;border:1px solid var(--workspace-accent,#79d9ae);border-radius:8px;background:var(--workspace-accent,#79d9ae);color:#0d1b26;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
.owner-applications .review-actions button.danger{border-color:#c2557a;background:transparent;color:#e27b9d}
.owner-applications .review-result{display:grid;gap:6px;margin-top:16px;padding:13px;border:1px solid var(--workspace-line,var(--line));border-radius:8px;background:var(--workspace-panel-2,var(--card));font-size:13px}
.owner-applications .review-result p{margin:0;color:var(--workspace-muted,var(--mut))}
.owner-applications .badge{display:inline-flex;width:max-content;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:700}
.owner-applications .badge.pending{background:rgba(224,184,106,.12);color:#e0b86a}
.owner-applications .badge.approved{background:rgba(121,217,174,.12);color:#79d9ae}
.owner-applications .badge.rejected{background:rgba(194,85,122,.12);color:#e27b9d}
.owner-applications-empty{display:flex;align-items:center;gap:14px;min-height:118px;padding:22px;border:1px dashed var(--workspace-line,var(--line));border-radius:10px;background:var(--workspace-panel,var(--card))}
.owner-applications-empty-icon{display:grid;place-items:center;flex:none;width:40px;height:40px;border-radius:9px;background:rgba(121,217,174,.1);color:var(--workspace-accent,#79d9ae)}
.owner-applications-empty-icon .icon{width:20px;height:20px}
.owner-applications-empty h2{margin:0 0 4px;font-size:15px}
.owner-applications-empty p{margin:0;color:var(--workspace-muted,var(--mut));font-size:12px}
.owner-applications-link{margin-left:auto;color:var(--workspace-accent,#79d9ae);font-size:12px;font-weight:650;text-decoration:none}
.owner-applications .pagination{display:flex;justify-content:flex-end;gap:8px;margin-top:16px}
.owner-applications .pagination a{padding:7px 10px;border:1px solid var(--workspace-line,var(--line));border-radius:7px;color:var(--workspace-text,var(--plum));font-size:12px;text-decoration:none}
@media(max-width:640px){.owner-applications .company-applications-tools{align-items:flex-start;flex-direction:column}.owner-applications .details{grid-template-columns:1fr}.owner-applications .details .full{grid-column:auto}.owner-applications .application{padding:16px}.owner-applications-empty{align-items:flex-start;flex-wrap:wrap}.owner-applications-link{width:100%;margin-left:54px}}
</style>
@endpush
