<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'token_hash',
        'remember_token',
        'secret',
        'api_key',
        'authorization',
        'cookie',
    ];

    public function record(
        string $action,
        Model|string $subject,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null,
        ?string $ipAddress = null
    ): AuditLog {
        $subjectType = $subject instanceof Model
            ? $subject::class
            : $subject;

        $subjectId = $subject instanceof Model
            ? $subject->getKey()
            : null;

        return AuditLog::query()->create([
            'actor_id' => $actorId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'old_values' => $this->sanitize($oldValues),
            'new_values' => $this->sanitize($newValues),
            'ip_address' => $ipAddress ?? request()->ip(),
            'created_at' => now(),
        ]);
    }

    public function recordChanges(
        string $action,
        Model $subject,
        array $oldValues,
        array $newValues,
        ?int $actorId = null
    ): AuditLog {
        return $this->record(
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            newValues: $newValues,
            actorId: $actorId,
        );
    }

    public function recordCreation(
        string $action,
        Model $subject,
        array $newValues,
        ?int $actorId = null
    ): AuditLog {
        return $this->record(
            action: $action,
            subject: $subject,
            newValues: $newValues,
            actorId: $actorId,
        );
    }

    public function recordDeletion(
        string $action,
        Model $subject,
        array $oldValues,
        ?int $actorId = null
    ): AuditLog {
        return $this->record(
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            actorId: $actorId,
        );
    }

    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $result = [];

        foreach ($values as $key => $value) {
            if (in_array(
                strtolower((string) $key),
                self::SENSITIVE_KEYS,
                true
            )) {
                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitize($value);

                continue;
            }

            if ($value instanceof Model) {
                $result[$key] = [
                    'id' => $value->getKey(),
                    'type' => $value::class,
                ];

                continue;
            }

            if (is_object($value)) {
                $result[$key] = method_exists($value, '__toString')
                    ? (string) $value
                    : get_debug_type($value);

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
