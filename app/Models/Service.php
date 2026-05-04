<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
    ];

    public function centerServices(): HasMany
    {
        return $this->hasMany(CenterService::class);
    }

    public function centerTimeSlots(): HasMany
    {
        return $this->hasMany(CenterTimeSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'center_services_count' => $this->whenCountedValue('centerServices'),
            'center_time_slots_count' => $this->whenCountedValue('centerTimeSlots'),
            'bookings_count' => $this->whenCountedValue('bookings'),
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = str($relation)->snake()->append('_count')->toString();

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
