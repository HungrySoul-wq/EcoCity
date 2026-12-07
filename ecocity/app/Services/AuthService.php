<?php

namespace App\Services;

use App\Models\User;
use App\Support\PhoneNumberNormalizer;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    public function authenticate(
        string $email,
        string $password,
        bool $remember = false,
        ?string $ipAddress = null
    ): User {
        $email = $this->normalizeEmail($email);
        $ipAddress ??= request()->ip() ?? 'unknown';

        $key = $this->loginThrottleKey($email, $ipAddress);
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);
        $decaySeconds = (int) config('ecocity.login_lockout_seconds', 60);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = max(1, RateLimiter::availableIn($key));

            $this->auditLog->record(
                action: 'auth.login_throttled',
                subject: User::class,
                newValues: [
                    'email' => $email,
                    'retry_after' => $seconds,
                ],
                ipAddress: $ipAddress,
            );

            throw ValidationException::withMessages([
                'email' => __('messages.too_many_login_attempts', ['seconds' => $seconds]),
            ]);
        }

        $user = User::query()
            ->where('email', $email)
            ->first();

        if ($user === null) {
            RateLimiter::hit($key, $decaySeconds);

            $this->auditLog->record(
                action: 'auth.login_failed',
                subject: User::class,
                newValues: [
                    'email' => $email,
                    'reason' => 'user_not_found',
                ],
                ipAddress: $ipAddress,
            );

            throw ValidationException::withMessages([
                'email' => __('messages.invalid_credentials'),
            ]);
        }

        if ($user->isBlocked()) {
            $this->auditLog->record(
                action: 'auth.login_blocked',
                subject: $user,
                newValues: [
                    'email' => $email,
                ],
                actorId: $user->id,
                ipAddress: $ipAddress,
            );

            throw ValidationException::withMessages([
                'email' => __('messages.account_blocked'),
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, $decaySeconds);

            $this->auditLog->record(
                action: 'auth.login_failed',
                subject: $user,
                newValues: [
                    'email' => $email,
                    'reason' => 'invalid_password',
                ],
                actorId: $user->id,
                ipAddress: $ipAddress,
            );

            throw ValidationException::withMessages([
                'email' => __('messages.invalid_credentials'),
            ]);
        }

        Auth::login($user, $remember);

        request()->session()->regenerate();

        RateLimiter::clear($key);

        $this->auditLog->record(
            action: 'auth.login',
            subject: $user,
            newValues: [
                'email' => $user->email,
                'remember' => $remember,
            ],
            actorId: $user->id,
            ipAddress: $ipAddress,
        );

        return $user;
    }

    public function register(array $data): User
    {
        $normalizedPhone = PhoneNumberNormalizer::normalize($data['phone']);

        if ($normalizedPhone === null) {
            throw ValidationException::withMessages([
                'phone' => 'Укажите корректный номер телефона в формате +7 (701) 123-45-67.',
            ]);
        }

        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => $this->normalizeEmail($data['email']),
            'phone' => $normalizedPhone,
            'password' => $data['password'],
            'role' => 'user',
            'must_change_temp_password' => false,
        ]);

        event(new Registered($user));

        Auth::login($user);

        request()->session()->regenerate();

        $this->auditLog->recordCreation(
            action: 'auth.registered',
            subject: $user,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            actorId: $user->id,
        );

        return $user;
    }

    public function logout(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->auditLog->record(
                action: 'auth.logout',
                subject: $user,
                actorId: $user->id,
            );
        }

        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }

    public function changePassword(
        User $user,
        string $currentPassword,
        string $newPassword
    ): void {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('messages.membership_wrong_password'),
            ]);
        }

        $user->forceFill([
            'password' => $newPassword,
            'must_change_temp_password' => false,
        ])->save();

        $currentSessionId = request()->hasSession()
            ? request()->session()->getId()
            : null;

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->when(
                $currentSessionId !== null,
                fn ($query) => $query->where('id', '!=', $currentSessionId)
            )
            ->delete();

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $this->auditLog->record(
            action: 'auth.password_changed',
            subject: $user,
            actorId: $user->id,
        );
    }

    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function normalizePhone(string $phone): string
    {
        return PhoneNumberNormalizer::normalize($phone) ?? $phone;
    }

    private function loginThrottleKey(string $email, string $ipAddress): string
    {
        return 'ecocity-login:'.hash('sha256', $email.'|'.$ipAddress);
    }
}
