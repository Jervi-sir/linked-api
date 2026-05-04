<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class SearchHistory extends Model
{
    protected $fillable = [
        'patient_id',
        'query',
        'city',
        'specialty_id',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function speciality(): BelongsTo
    {
        return $this->belongsTo(Speciality::class, 'specialty_id');
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'query' => $this->query,
            'city' => $this->city,
            'specialty_id' => $this->specialty_id,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'patient' => $this->relationLoaded('patient') ? $this->patient?->toFormattedArray() : null,
            'speciality' => $this->relationLoaded('speciality') ? $this->speciality?->toFormattedArray() : null,
        ];
    }
}
