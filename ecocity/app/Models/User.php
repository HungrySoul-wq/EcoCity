<?php

namespace App\Models;

use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'must_change_password' => 'boolean',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function getFormattedPhoneAttribute(): string
    {
        return PhoneHelper::format($this->phone);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('ended_at');
    }

    public function currentTeam(): ?Team
    {
        return $this->activeMembership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        return $this->activeMembership !== null
            && $this->activeMembership->team_id === $team->id
            && $this->activeMembership->is_captain;
    }

    public function teamJoinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function notificationsList(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function registrationSnapshots(): HasMany
    {
        return $this->hasMany(EventRegistrationMember::class);
    }
}
