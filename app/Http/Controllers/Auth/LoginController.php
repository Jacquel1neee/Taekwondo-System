<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Ring;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid email or password, or the account is disabled.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $audit->log('auth.login');

        return redirect()->intended($this->homeFor($request));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->log('auth.logout');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function homeFor(Request $request): string
    {
        $user = $request->user();

        if ($user->hasRole('chef') && ! $user->isSuperAdmin()) {
            $ring = Ring::query()->where('chef_user_id', $user->id)->orderBy('id')->first();

            if ($ring) {
                return route('chef.ring', ['ringId' => $ring->id]);
            }
        }

        return route('home');
    }
}
