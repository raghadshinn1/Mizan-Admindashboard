<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanySetupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup', [
            'company' => Company::query()->orderBy('id')->first(),
        ]);
    }

    public function store(Request $request, CompanySetupService $setup): RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'company_name' => ['required', 'string', 'max:150'],
        ]);

        $user = DB::transaction(function () use ($validated, $setup) {
            $company = Company::query()->orderBy('id')->lockForUpdate()->first();

            if (User::query()->lockForUpdate()->first()) {
                throw ValidationException::withMessages([
                    'email' => 'Initial setup has already been completed. Sign in instead.',
                ]);
            }

            if (! $company) {
                $company = Company::create([
                    'name' => $validated['company_name'],
                    'currency_code' => 'JOD',
                ]);
            }

            $setup->seedDefaults($company);

            return User::create([
                'company_id' => $company->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'admin',
                'is_active' => true,
                'created_at' => now(),
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
