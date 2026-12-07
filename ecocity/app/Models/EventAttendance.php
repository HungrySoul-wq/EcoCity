<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAttendance extends Model
{
    protected $fillable = [
        'event_registration_member_id',
        'attended',
        'marked_by',
        'marked_at',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'marked_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(EventRegistrationMember::class, 'event_registration_member_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
