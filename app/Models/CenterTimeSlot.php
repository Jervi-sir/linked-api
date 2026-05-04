<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class CenterTimeSlot extends Model
{
    protected $fillable = [
        'center_id',
        'service_id',
        'slot_date',
        'start_time',
        'end_time',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'slot_date' => 'date',
            'start_time' => 'datetime:H:i:s',
            'end_time' => 'datetime:H:i:s',
            'is_available' => 'boolean',
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'center_id' => $this->center_id,
            'service_id' => $this->service_id,
            'slot_date' => $this->slot_date?->format('Y-m-d'),
            'start_time' => $this->start_time?->format('H:i'),
            'end_time' => $this->end_time?->format('H:i'),
            'is_available' => $this->is_available,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'center' => $this->relationLoaded('center') ? $this->center?->toFormattedArray() : null,
            'service' => $this->relationLoaded('service') ? $this->service?->toFormattedArray() : null,
            'bookings_count' => $this->whenCountedValue('bookings'),
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = str($relation)->snake()->append('_count')->toString();

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
