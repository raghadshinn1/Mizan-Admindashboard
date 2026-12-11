<?php

namespace App\Http\Controllers;

use App\Models\Company;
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
        $companies = Company::query()
            ->with(['users' => fn ($query) => $query->where('role', 'admin')->orderBy('name')])
            ->withCount(['users', 'invoices'])
            ->withSum('invoices as invoice_volume', 'total')
            ->orderBy('name')
            ->get();

        return view('owner.dashboard', [
            'companies' => $companies,
            'adminCount' => User::query()->where('role', 'admin')->count(),
            'activeAdminCount' => User::query()->where('role', 'admin')->where('is_active', true)->count(),
            'userCount' => User::query()->whereNotNull('company_id')->count(),
            'invoiceCount' => \App\Models\Invoice::query()->count(),
            'ownerCount' => User::query()->where('role', 'owner')->count(),
        ]);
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