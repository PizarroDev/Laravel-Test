<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if ($seconds = $request->lockoutSecondsRemaining()) {
            return $this->lockoutResponse($seconds);
        }

        if (! Auth::attempt($request->only('name', 'password'))) {
            if ($seconds = $request->registerFailedAttempt()) {
                return $this->lockoutResponse($seconds);
            }

            return back()
                ->withErrors(['credenciales' => __('auth.failed')])
                ->onlyInput('name');
        }

        $request->clearFailedAttempts();

        $user = Auth::user();

        if ($user->hasEnabledTwoFactorAuthentication()) {
            Auth::logout();

            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
            ]);

            return redirect()->route('two-factor.login');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function lockoutResponse(int $seconds): RedirectResponse
    {
        return back()
            ->withErrors(['lockout' => __('auth.throttle', ['seconds' => $seconds])])
            ->with('lockout_seconds', $seconds)
            ->onlyInput('name');
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(route('login'));
    }
}
