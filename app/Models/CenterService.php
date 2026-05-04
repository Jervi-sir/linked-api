<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class CenterService extends Model
{
    protected $fillable = [
        'center_id',
        'service_id',
        'description',
        'price',
        'duration_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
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

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'center_id' => $this->center_id,
            'service_id' => $this->service_id,
            'description' => $this->description,
            'price' => $this->price,
            'duration_minutes' => $this->duration_minutes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'center' => $this->relationLoaded('center') ? $this->center?->toFormattedArray() : null,
            'service' => $this->relationLoaded('service') ? $this->service?->toFormattedArray() : null,
        ];
    }
}
