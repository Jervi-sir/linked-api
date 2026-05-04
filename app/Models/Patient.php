<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'date_of_birth',
        'gender',
        'address',
        'city',
        'medical_notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function searchHistories(): HasMany
    {
        return $this->hasMany(SearchHistory::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'gender' => $this->gender,
            'address' => $this->address,
            'city' => $this->city,
            'medical_notes' => $this->medical_notes,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'bookings_count' => $this->whenCountedValue('bookings'),
            'medical_records_count' => $this->whenCountedValue('medicalRecords'),
            'search_histories_count' => $this->whenCountedValue('searchHistories'),
            'user' => $this->relationLoaded('user') ? $this->user?->toFormattedArray() : null,
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = str($relation)->snake()->append('_count')->toString();

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
