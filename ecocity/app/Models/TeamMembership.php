<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMembership extends Model
{
    protected $fillable = [
        'team_id',
        'user_id',
        'is_captain',
        'joined_at',
        'ended_at',
        'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'joined_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
