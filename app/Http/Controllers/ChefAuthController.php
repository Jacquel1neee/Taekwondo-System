<?php

namespace App\Http\Controllers;

use App\Models\Ring;
use App\Services\ChefAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChefAuthController extends Controller
{
    public function create(): View
    {
        return view('chef.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        if (! app(ChefAccess::class)->isChef(Auth::user())) {
            Auth::logout();

            return back()->withErrors(['email' => 'This account is not authorised as Chef.'])->onlyInput('email');
        }

        $ring = Ring::query()
            ->where('chef_user_id', Auth::id())
            ->orderBy('id')
            ->first();

        if (! $ring) {
            Auth::logout();

            return back()->withErrors(['email' => 'No ring is assigned to this account.'])->onlyInput('email');
        }

        return redirect()->intended(route('chef.ring', ['ringId' => $ring->id]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('chef.login');
    }
}
