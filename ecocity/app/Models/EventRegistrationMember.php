<?php

namespace App\Models;

use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventRegistrationMember extends Model
{
    protected $fillable = [
        'event_registration_id',
        'user_id',
        'name',
        'email',
        'phone',
    ];

    public function getFormattedPhoneAttribute(): string
    {
        return PhoneHelper::format($this->phone);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(EventAttendance::class);
    }
}
