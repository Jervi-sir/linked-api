<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    protected $fillable = [
        'user_id',
        'specialty_id',
        'moderation_status',
        'license_number',
        'years_experience',
        'phone_public',
        'bio',
        'address',
        'city',
        'rating',
        'reviews_count',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function speciality(): BelongsTo
    {
        return $this->belongsTo(Speciality::class, 'specialty_id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(DoctorQualification::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function timeSlots(): HasMany
    {
        return $this->hasMany(DoctorTimeSlot::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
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
            'specialty_id' => $this->specialty_id,
            'moderation_status' => $this->moderation_status,
            'license_number' => $this->license_number,
            'years_experience' => $this->years_experience,
            'phone_public' => $this->phone_public,
            'bio' => $this->bio,
            'address' => $this->address,
            'city' => $this->city,
            'rating' => $this->rating,
            'reviews_count' => $this->reviews_count,
            'is_available' => $this->is_available,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'bookings_count' => $this->whenCountedValue('bookings'),
            'user' => $this->relationLoaded('user') ? $this->user?->toFormattedArray() : null,
            'speciality' => $this->relationLoaded('speciality') ? $this->speciality?->toFormattedArray() : null,
            'qualifications' => $this->relationLoaded('qualifications')
                ? $this->qualifications->map(fn (DoctorQualification $qualification): array => $qualification->toFormattedArray())->all()
                : null,
            'schedules' => $this->relationLoaded('schedules')
                ? $this->schedules->map(fn (DoctorSchedule $schedule): array => $schedule->toFormattedArray())->all()
                : null,
            'time_slots' => $this->relationLoaded('timeSlots')
                ? $this->timeSlots->map(fn (DoctorTimeSlot $timeSlot): array => $timeSlot->toFormattedArray())->all()
                : null,
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = str($relation)->snake()->append('_count')->toString();

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
