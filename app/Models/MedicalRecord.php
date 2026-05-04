<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'booking_id',
        'title',
        'diagnosis',
        'treatment',
        'notes',
        'visit_date',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'doctor_id' => $this->doctor_id,
            'booking_id' => $this->booking_id,
            'title' => $this->title,
            'diagnosis' => $this->diagnosis,
            'treatment' => $this->treatment,
            'notes' => $this->notes,
            'visit_date' => $this->visit_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'patient' => $this->relationLoaded('patient') ? $this->patient?->toFormattedArray() : null,
            'doctor' => $this->relationLoaded('doctor') ? $this->doctor?->toFormattedArray() : null,
            'booking' => $this->relationLoaded('booking') ? $this->booking?->toFormattedArray() : null,
        ];
    }
}
