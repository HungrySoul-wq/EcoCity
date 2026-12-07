<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => __('messages.account_blocked'),
                ]);
        }

        if (
            $user->must_change_temp_password
            && ! $request->routeIs(
                'profile.password.edit',
                'profile.password.update',
                'logout',
            )
        ) {
            return redirect()
                ->route('profile.password.edit')
                ->with('warning', 'Необходимо сменить временный пароль перед продолжением работы.');
        }

        return $next($request);
    }
}
