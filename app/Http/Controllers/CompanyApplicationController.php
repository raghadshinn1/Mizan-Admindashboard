<?php

namespace App\Http\Controllers;

use App\Models\CompanyApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyApplicationController extends Controller
{
    public function create(): View
    {
        return view('auth.company-register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'country' => ['required', 'string', 'max:100'],
            'industry' => ['required', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:120'],
            'job_title' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'authorized' => ['accepted'],
            'terms' => ['accepted'],
        ]);

        $alreadySubmitted = CompanyApplication::query()
            ->where('email', $data['email'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if (! $alreadySubmitted) {
            CompanyApplication::create([
                'company_name' => $data['company_name'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'contact_name' => $data['contact_name'],
                'job_title' => $data['job_title'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'notes' => $data['notes'] ?? null,
                'terms_accepted_at' => now(),
            ]);
        }

        return redirect()->route('company.register')->with(
            'status',
            'Your application was received. Existing pending applications remain under review.'
        );
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])],
        ]);

        $status = $filters['status'] ?? 'pending';

        $applications = CompanyApplication::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('owner.company-applications', compact('applications', 'status'));
    }

    public function review(Request $request, CompanyApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:2000'],
        ]);

        $changed = DB::transaction(function () use ($application, $data, $request): bool {
            $locked = CompanyApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->status = $data['decision'];
            $locked->review_note = $data['review_note'] ?? null;
            $locked->reviewed_by = $request->user()->getKey();
            $locked->reviewed_at = now();
            $locked->save();

            return true;
        });

        if (! $changed) {
            return back()->with('status', 'This application was already reviewed and its status was not changed.');
        }

        return back()->with('status', $data['decision'] === 'approved'
            ? 'The application was approved. No company or login account was created.'
            : 'The application was rejected and the review note was saved.'
        );
    }
}
