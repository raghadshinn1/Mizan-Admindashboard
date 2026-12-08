<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use App\Models\User;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login', [
            'isAdminLogin' => false,
            'hasUsers' => Schema::hasTable('users') && \App\Models\User::query()->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (in_array($user?->role, ['admin', 'owner'], true)) {
            return back()
                ->withErrors(['email' => 'Administrator accounts must sign in through the private portal.'])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'The provided credentials are invalid or the account is inactive.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($user->role === 'owner' ? route('owner.dashboard') : route('dashboard'));
    }

    public function createAdmin(): View
    {
        return view('auth.login', [
            'isAdminLogin' => true,
            'hasUsers' => Schema::hasTable('users') && \App\Models\User::query()->exists(),
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))
            || ! in_array(Auth::user()?->role, ['admin', 'owner'], true)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'The provided credentials are invalid or this account is not an active administrator.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route(Auth::user()->role === 'owner' ? 'owner.dashboard' : 'admin.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
