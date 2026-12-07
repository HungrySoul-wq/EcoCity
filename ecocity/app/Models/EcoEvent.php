<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcoEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'organizer_id', 'title', 'slug', 'category', 'location',
        'description', 'starts_at', 'ends_at', 'max_participants',
        'eco_points_reward', 'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'max_participants' => 'integer',
            'eco_points_reward' => 'integer',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->whereIn('status', ['registered', 'attended']);
    }

    public function availableSlots(): int
    {
        $taken = $this->activeRegistrations()->count();
        return max(0, $this->max_participants - $taken);
    }
}
