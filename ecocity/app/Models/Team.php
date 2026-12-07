<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    protected $fillable = [
        'name',
        'description',
        'created_by',
        'disbanded_at',
        'disbanded_by',
        'disband_reason',
    ];

    protected function casts(): array
    {
        return [
            'disbanded_at' => 'datetime',
        ];
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function disbandedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbanded_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class)
            ->whereNull('ended_at')
            ->orderByDesc('is_captain')
            ->orderBy('joined_at');
    }

    public function activeCaptainMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)
            ->whereNull('ended_at')
            ->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function pendingJoinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class)->where('status', 'pending');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'confirmed');
    }
}
