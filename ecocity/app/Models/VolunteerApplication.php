<?php

namespace App\Models;

use App\Enums\VolunteerApplicationStatus;
use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VolunteerApplication extends Model
{
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'direction_id',
        'comment',
        'reject_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function getFormattedPhoneAttribute(): string
    {
        return PhoneHelper::format($this->phone);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(VolunteerApplicationAvailability::class);
    }
}
