<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'reference',
        'patient_id',
        'bookable_type',
        'bookable_id',
        'service_id',
        'doctor_time_slot_id',
        'center_time_slot_id',
        'booking_date',
        'booking_time',
        'visit_type',
        'status',
        'notes',
        'proposed_booking_date',
        'proposed_booking_time',
        'proposed_by_role',
        'proposal_sent_at',
        'confirmed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'booking_time' => 'datetime:H:i:s',
            'proposed_booking_date' => 'date',
            'proposed_booking_time' => 'datetime:H:i:s',
            'proposal_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function doctorTimeSlot(): BelongsTo
    {
        return $this->belongsTo(DoctorTimeSlot::class);
    }

    public function centerTimeSlot(): BelongsTo
    {
        return $this->belongsTo(CenterTimeSlot::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'patient_id' => $this->patient_id,
            'bookable_type' => $this->bookable_type,
            'bookable_id' => $this->bookable_id,
            'service_id' => $this->service_id,
            'doctor_time_slot_id' => $this->doctor_time_slot_id,
            'center_time_slot_id' => $this->center_time_slot_id,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'booking_time' => $this->booking_time?->format('H:i'),
            'visit_type' => $this->visit_type,
            'status' => $this->status,
            'notes' => $this->notes,
            'proposed_booking_date' => $this->proposed_booking_date?->format('Y-m-d'),
            'proposed_booking_time' => $this->proposed_booking_time?->format('H:i'),
            'proposed_by_role' => $this->proposed_by_role,
            'proposal_sent_at' => $this->proposal_sent_at?->toDateTimeString(),
            'confirmed_at' => $this->confirmed_at?->toDateTimeString(),
            'cancelled_at' => $this->cancelled_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'patient' => $this->relationLoaded('patient') ? $this->patient?->toFormattedArray() : null,
            'bookable' => $this->relationLoaded('bookable') ? $this->bookable?->toFormattedArray() : null,
            'service' => $this->relationLoaded('service') ? $this->service?->toFormattedArray() : null,
            'doctor_time_slot' => $this->relationLoaded('doctorTimeSlot') ? $this->doctorTimeSlot?->toFormattedArray() : null,
            'center_time_slot' => $this->relationLoaded('centerTimeSlot') ? $this->centerTimeSlot?->toFormattedArray() : null,
        ];
    }
}
