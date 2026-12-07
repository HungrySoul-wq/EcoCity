<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StatisticsService;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, AuditService $audit): RedirectResponse
    {
        $email = mb_strtolower(trim($request->validated('email')), 'UTF-8');
        $throttleKey = Str::transliterate($email) . '|' . $request->ip();
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.login_throttled', ['seconds' => $seconds])]);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.invalid_credentials')]);
        }

        if ($user->isBlocked()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('ecocity.user_blocked')]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, (bool) $request->boolean('remember'));
        $request->session()->regenerate();

        $audit->log($user, 'auth.login', $user);

        if ($user->must_change_password) {
            return redirect()->route('profile.password');
        }

        return redirect()->intended(route('profile.show'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(
        RegisterRequest $request,
        AuditService $audit,
        StatisticsService $statistics
    ): RedirectResponse {
        $email = mb_strtolower(trim($request->validated('email')), 'UTF-8');

        if (User::where('email', $email)->exists()) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => __('ecocity.email_taken')]);
        }

        $user = User::create([
            'name' => trim($request->validated('name')),
            'email' => $email,
            'phone' => PhoneHelper::normalize($request->validated('phone')),
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log($user, 'auth.registered', $user);
        $statistics->invalidate();

        return redirect()->route('profile.show')->with('success', 'Добро пожаловать в EcoCity! Учётная запись создана.');
    }

    public function logout(Request $request, AuditService $audit): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $audit->log($user, 'auth.logout', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Вы вышли из учётной записи.');
    }
}
