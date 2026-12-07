<?php

namespace App\Services;

use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use App\Mail\VolunteerApplicationApprovedMail;
use App\Mail\VolunteerApplicationRejectedMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VolunteerApplicationService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notifications,
        private readonly TeamJoinRequestService $teamJoinRequests,
    ) {}

    /**
     * Создать предварительную заявку волонтёра.
     *
     * Если honeypot заполнен, заявка не сохраняется,
     * но метод возвращает null, чтобы контроллер мог
     * показать обычное сообщение об успешной отправке.
     */
    public function submit(
        array $data,
        ?string $ipAddress = null,
        ?string $honeypot = null
    ): ?VolunteerApplication {
        if ($honeypot !== null && trim($honeypot) !== '') {
            return null;
        }

        $ipAddress ??= request()->ip();

        $limit = (int) config('ecocity.volunteer_form_rate_limit', 3);
        $limit = max(1, $limit);

        $key = 'volunteer-form:'.($ipAddress ?? 'unknown');

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new TooManyRequestsHttpException(
                RateLimiter::availableIn($key),
                'Превышено количество отправок заявок. Попробуйте позже.'
            );
        }

        RateLimiter::hit($key, 3600);

        $email = mb_strtolower(trim($data['email']));

        if (User::query()->whereRaw(
            'LOWER(TRIM(email)) = ?',
            [$email]
        )->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь с таким адресом электронной почты уже зарегистрирован. Войдите в аккаунт.',
            ]);
        }

        if (VolunteerApplication::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->where('status', VolunteerApplicationStatus::PENDING->value)
            ->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Заявка с таким адресом электронной почты уже находится на рассмотрении.',
            ]);
        }

        $phone = $this->normalizePhone($data['phone']);

        return DB::transaction(function () use (
            $data,
            $email,
            $phone,
            $ipAddress
        ) {
            $application = VolunteerApplication::query()->create([
                'name' => trim($data['name']),
                'email' => $email,
                'phone' => $phone,
                'participation_format' => $data['participation_format'],
                'team_name' => $data['participation_format']
                    === VolunteerParticipationFormat::TEAM->value
                        ? trim($data['team_name'])
                        : null,
                'preferred_direction_id' => $data['preferred_direction_id'],
                'comment' => isset($data['comment'])
                    ? trim($data['comment'])
                    : null,
                'consent_at' => now(),
                'status' => VolunteerApplicationStatus::PENDING->value,
                'ip_address' => $ipAddress,
            ]);

            $availabilities = collect($data['availabilities'])
                ->unique()
                ->values()
                ->map(fn (string $availability) => [
                    'availability' => $availability,
                ])
                ->all();

            $application->availabilities()->createMany($availabilities);

            $admins = User::query()
                ->where('role', 'admin')
                ->whereNull('blocked_at')
                ->get();

            $this->notifications->notifyMany(
                recipients: $admins,
                type: 'volunteer.application.created',
                title: 'Новая заявка волонтёра',
                message: 'Поступила новая заявка от '.$application->name.'.',
                data: [
                    'application_id' => $application->id,
                    'applicant_name' => $application->name,
                    'applicant_email' => $application->email,
                ],
                subject: $application,
            );

            return $application->load([
                'preferredDirection',
                'availabilities',
            ]);
        });
    }

    /**
     * Получить список заявок с фильтрами и поиском.
     */
    public function paginate(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = VolunteerApplication::query()
            ->with([
                'preferredDirection',
                'reviewer',
                'createdUser',
            ]);

        $status = $filters['status']
            ?? VolunteerApplicationStatus::PENDING->value;

        $query->where('status', $status);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Одобрить заявку и создать учётную запись пользователя.
     */
    public function approve(
        VolunteerApplication $application,
        User $actor
    ): array {
        $result = DB::transaction(function () use ($application, $actor) {
            $lockedApplication = VolunteerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (
                $lockedApplication->status
                !== VolunteerApplicationStatus::PENDING->value
            ) {
                throw ValidationException::withMessages([
                    'application' => __('messages.volunteer_application_already_reviewed', [
                        'id' => $lockedApplication->id,
                    ]),
                ]);
            }

            $email = mb_strtolower(trim($lockedApplication->email));

            if (User::query()->whereRaw(
                'LOWER(TRIM(email)) = ?',
                [$email]
            )->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'Пользователь с таким адресом электронной почты уже зарегистрирован. Заявка оставлена на рассмотрении.',
                ]);
            }

            $temporaryPassword = Str::random(12);

            $user = User::query()->create([
                'name' => $lockedApplication->name,
                'email' => $email,
                'phone' => $lockedApplication->phone,
                'password' => $temporaryPassword,
                'role' => 'user',
                'must_change_temp_password' => true,
            ]);

            $teamFound = null;

            if (
                $lockedApplication->participation_format
                === VolunteerParticipationFormat::TEAM->value
                && $lockedApplication->team_name !== null
            ) {
                $normalizedTeamName = $this->normalizeTeamName(
                    $lockedApplication->team_name
                );

                $team = Team::query()
                    ->whereNull('disbanded_at')
                    ->whereRaw(
                        "LOWER(TRIM(REGEXP_REPLACE(name, '[[:space:]]+', ' '))) = ?",
                        [$normalizedTeamName]
                    )
                    ->lockForUpdate()
                    ->first();

                $teamFound = $team !== null;

                if ($team !== null) {
                    try {
                        $this->teamJoinRequests->create(
                            team: $team,
                            user: $user,
                            message: 'Заявка на вступление создана автоматически после одобрения заявки волонтёра.'
                        );
                    } catch (ValidationException) {
                        // Если команда уже заполнена, заявка на вступление не создаётся.
                    }
                }
            }

            $oldValues = [
                'status' => $lockedApplication->status,
                'created_user_id' => null,
            ];

            $lockedApplication->forceFill([
                'status' => VolunteerApplicationStatus::APPROVED->value,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'created_user_id' => $user->id,
                'rejection_reason' => null,
            ])->save();

            $this->auditLog->recordChanges(
                action: 'volunteer.application.approved',
                subject: $lockedApplication,
                oldValues: $oldValues,
                newValues: [
                    'status' => VolunteerApplicationStatus::APPROVED->value,
                    'created_user_id' => $user->id,
                    'reviewed_by' => $actor->id,
                    'team_found' => $teamFound,
                ],
                actorId: $actor->id,
            );

            $mailApplication = $lockedApplication->load([
                'preferredDirection',
                'availabilities',
            ]);

            DB::afterCommit(function () use (
                $mailApplication,
                $temporaryPassword
            ) {
                Mail::to($mailApplication->email)->send(
                    new VolunteerApplicationApprovedMail(
                        $mailApplication,
                        $temporaryPassword
                    )
                );
            });

            return [
                'application' => $lockedApplication->refresh(),
                'user' => $user,
                'team_found' => $teamFound,
            ];
        });

        return $result;
    }

    /**
     * Отклонить заявку с обязательным указанием причины.
     */
    public function reject(
        VolunteerApplication $application,
        User $actor,
        string $reason
    ): VolunteerApplication {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Причина отказа должна содержать не менее 10 символов.',
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $actor,
            $reason
        ) {
            $lockedApplication = VolunteerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (
                $lockedApplication->status
                !== VolunteerApplicationStatus::PENDING->value
            ) {
                throw ValidationException::withMessages([
                    'application' => __('messages.volunteer_application_already_reviewed', [
                        'id' => $lockedApplication->id,
                    ]),
                ]);
            }

            $oldValues = [
                'status' => $lockedApplication->status,
                'rejection_reason' => $lockedApplication->rejection_reason,
            ];

            $lockedApplication->forceFill([
                'status' => VolunteerApplicationStatus::REJECTED->value,
                'rejection_reason' => $reason,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->auditLog->recordChanges(
                action: 'volunteer.application.rejected',
                subject: $lockedApplication,
                oldValues: $oldValues,
                newValues: [
                    'status' => VolunteerApplicationStatus::REJECTED->value,
                    'rejection_reason' => $reason,
                    'reviewed_by' => $actor->id,
                ],
                actorId: $actor->id,
            );

            $mailApplication = $lockedApplication->refresh();

            DB::afterCommit(function () use (
                $mailApplication,
                $reason
            ) {
                Mail::to($mailApplication->email)->send(
                    new VolunteerApplicationRejectedMail(
                        $mailApplication,
                        $reason
                    )
                );
            });

            return $mailApplication;
        });
    }

    /**
     * Нормализовать номер телефона к формату +77011234567.
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        if (strlen($digits) !== 11 || $digits[0] !== '7') {
            throw ValidationException::withMessages([
                'phone' => 'Укажите корректный номер телефона в формате Казахстана.',
            ]);
        }

        return '+'.$digits;
    }

    /**
     * Нормализовать название команды для поиска.
     */
    private function normalizeTeamName(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name));

        return mb_strtolower($name);
    }
}
