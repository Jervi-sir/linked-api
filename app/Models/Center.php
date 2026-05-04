<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Model;

class Center extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'moderation_status',
        'license_number',
        'phone_public',
        'description',
        'address',
        'city',
        'emergency_24_7',
        'rating',
        'reviews_count',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'emergency_24_7' => 'boolean',
            'rating' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function centerServices(): HasMany
    {
        return $this->hasMany(CenterService::class);
    }

    public function timeSlots(): HasMany
    {
        return $this->hasMany(CenterTimeSlot::class);
    }

    public function bookings(): MorphMany
    {
        return $this->morphMany(Booking::class, 'bookable');
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'type' => $this->type,
            'moderation_status' => $this->moderation_status,
            'license_number' => $this->license_number,
            'phone_public' => $this->phone_public,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'emergency_24_7' => $this->emergency_24_7,
            'rating' => $this->rating,
            'reviews_count' => $this->reviews_count,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'bookings_count' => $this->whenCountedValue('bookings'),
            'user' => $this->relationLoaded('user') ? $this->user?->toFormattedArray() : null,
            'center_services' => $this->relationLoaded('centerServices')
                ? $this->centerServices->map(fn (CenterService $centerService): array => $centerService->toFormattedArray())->all()
                : null,
            'time_slots' => $this->relationLoaded('timeSlots')
                ? $this->timeSlots->map(fn (CenterTimeSlot $timeSlot): array => $timeSlot->toFormattedArray())->all()
                : null,
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = str($relation)->snake()->append('_count')->toString();

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
