<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyApplication;
use App\Models\Invoice;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function dashboard(): View
    {
        return view('owner.dashboard', [
            'companyCount' => Company::query()->count(),
            'pendingApplicationCount' => CompanyApplication::query()->where('status', 'pending')->count(),
            'activeAdminCount' => User::query()->where('role', 'admin')->where('is_active', true)->count(),
            'platformUserCount' => User::query()->whereNotNull('company_id')->count(),
            'invoiceCount' => Invoice::query()->count(),
            'ownerCount' => User::query()->where('role', 'owner')->count(),
            'recentCompanies' => Company::query()->withCount(['users', 'invoices'])->orderByDesc('id')->limit(5)->get(),
            'recentApplications' => CompanyApplication::query()->latest()->limit(5)->get(),
        ]);
    }

    public function companies(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = trim($filters['q'] ?? '');
        $companies = Company::query()
            ->withCount(['users', 'invoices'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('owner.companies', compact('companies', 'search'));
    }

    public function companyAdmins(): View
    {
        $companies = Company::query()
            ->with(['users' => fn ($query) => $query->where('role', 'admin')->orderBy('name')])
            ->withCount(['users', 'invoices'])
            ->orderBy('name')
            ->get();

        return view('owner.company-admins', [
            'companies' => $companies,
            'adminCount' => User::query()->where('role', 'admin')->count(),
            'activeAdminCount' => User::query()->where('role', 'admin')->where('is_active', true)->count(),
            'userCount' => User::query()->whereNotNull('company_id')->count(),
            'invoiceCount' => Invoice::query()->count(),
            'ownerCount' => User::query()->where('role', 'owner')->count(),
        ]);
    }

    public function platformUsers(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(['all', 'owner', 'admin', 'accountant', 'viewer'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $role = $filters['role'] ?? 'all';
        $users = User::query()
            ->with('company')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('owner.platform-users', compact('users', 'search', 'role'));
    }

    public function auditLog(): View
    {
        $logs = AuditLog::query()->with(['company', 'user'])->orderByDesc('id')->paginate(30);

        return view('owner.audit-log', compact('logs'));
    }

    public function loginActivity(): View
    {
        $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
        $sessions = DB::table('sessions')
            ->join('users', 'users.id', '=', 'sessions.user_id')
            ->leftJoin('companies', 'companies.id', '=', 'users.company_id')
            ->whereNotNull('sessions.user_id')
            ->where('sessions.last_activity', '>=', $cutoff)
            ->select([
                'users.name as user_name', 'users.email', 'users.role',
                'companies.name as company_name', 'sessions.ip_address',
                'sessions.user_agent', 'sessions.last_activity',
            ])
            ->orderByDesc('sessions.last_activity')
            ->paginate(30);

        return view('owner.login-activity', compact('sessions'));
    }

    public function subscriptions(): View
    {
        return $this->billingPage('Subscriptions', 'Manage platform plans and company subscriptions.');
    }

    public function platformInvoices(): View
    {
        return $this->billingPage('Platform invoices', 'Review invoices issued by Mizan to its customers.');
    }

    public function platformSettings(): View
    {
        return view('owner.platform-settings', [
            'settings' => [
                'Application name' => config('app.name'),
                'Application URL' => config('app.url'),
                'Default locale' => config('app.locale'),
                'Platform timezone' => config('app.timezone'),
                'Session lifetime' => config('session.lifetime').' minutes',
                'Session storage' => config('session.driver'),
            ],
        ]);
    }

    private function billingPage(string $title, string $description): View
    {
        return view('owner.billing-status', compact('title') + ['sub' => $description]);
    }

    public function storeAdmin(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($data, $audit): void {
            $user = User::create([
                'company_id' => $data['company_id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
                'is_active' => true,
                'created_at' => now(),
            ]);
            $audit->record((int) $user->company_id, 'users', $user->id, 'created', null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'managed_by_owner' => true,
            ]);
        });

        return back()->with('status', 'Company admin created successfully.');
    }

    public function updateAdminStatus(Request $request, User $user, AuditTrailService $audit): RedirectResponse
    {
        abort_unless($user->role === 'admin' && $user->company_id !== null, 404);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($user, $data, $audit): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedUser->role === 'admin' && $lockedUser->company_id !== null, 404);
            $oldData = ['is_active' => $lockedUser->is_active];
            $lockedUser->update(['is_active' => $data['is_active']]);
            $audit->record((int) $lockedUser->company_id, 'users', $lockedUser->id, 'updated', $oldData, [
                'is_active' => $lockedUser->is_active,
                'managed_by_owner' => true,
            ]);
        });

        return back()->with('status', 'Company admin status updated.');
    }
}