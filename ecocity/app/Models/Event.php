<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'direction_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'registration_starts_at',
        'registration_ends_at',
        'location',
        'max_participants',
        'cancel_reason',
        'image_preview_path',
        'image_full_path',
        'version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', 'confirmed');
    }

    public function waitlistRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', 'waitlist')
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) $this->confirmedRegistrations()->sum('people_count');
    }

    public function availableSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    public function previewImageUrl(): string
    {
        if ($this->image_preview_path) {
            return asset('storage/' . $this->image_preview_path);
        }

        return asset($this->direction->placeholder_path ?? 'assets/images/event-park.jpg');
    }

    public function fullImageUrl(): string
    {
        if ($this->image_full_path) {
            return asset('storage/' . $this->image_full_path);
        }

        return asset($this->direction->placeholder_path ?? 'assets/images/event-park.jpg');
    }

    public function durationMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    public function canEditAttendance(): bool
    {
        return $this->status === EventStatus::Completed
            && now('UTC')->lte($this->ends_at->copy()->addDays(7));
    }
}
