<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Center;
use App\Models\CenterTimeSlot;
use App\Models\Doctor;
use App\Models\DoctorTimeSlot;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\SearchHistory;
use App\Models\Speciality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $patients = Patient::query()->with('user')->orderBy('id')->get();
        $doctors = Doctor::query()->with('speciality')->orderBy('id')->get();
        $centers = Center::query()->orderBy('id')->get();
        $doctorSlots = DoctorTimeSlot::query()->orderBy('id')->get()->groupBy('doctor_id');
        $centerSlots = CenterTimeSlot::query()->whereNotNull('service_id')->orderBy('id')->get()->groupBy('center_id');
        $specialities = Speciality::query()->orderBy('id')->get();
        $statuses = ['pending', 'confirmed', 'completed'];

        foreach ($patients as $index => $patient) {
            $doctor = $doctors[$index % $doctors->count()];
            $doctorSlot = $doctorSlots[$doctor->id][0] ?? null;

            if ($doctorSlot !== null) {
                $doctorStatus = $statuses[$index % count($statuses)];

                $doctorBooking = Booking::query()->create([
                    'reference' => (string) Str::orderedUuid(),
                    'patient_id' => $patient->id,
                    'bookable_type' => 'doctor',
                    'bookable_id' => $doctor->id,
                    'doctor_time_slot_id' => $doctorSlot->id,
                    'booking_date' => $doctorSlot->slot_date,
                    'booking_time' => $doctorSlot->start_time,
                    'visit_type' => 'consultation',
                    'status' => $doctorStatus,
                    'notes' => fake()->sentence(6),
                    'confirmed_at' => in_array($doctorStatus, ['confirmed', 'completed'], true) ? now() : null,
                ]);

                $doctorSlot->forceFill(['is_available' => false])->save();

                if ($doctorStatus === 'completed') {
                    MedicalRecord::query()->create([
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctor->id,
                        'booking_id' => $doctorBooking->id,
                        'title' => 'Consultation Summary',
                        'diagnosis' => fake()->sentence(5),
                        'treatment' => fake()->sentence(7),
                        'notes' => fake()->sentence(8),
                        'visit_date' => $doctorBooking->booking_date,
                    ]);
                }
            }

            $center = $centers[$index % $centers->count()];
            $centerSlot = $centerSlots[$center->id][0] ?? null;

            if ($centerSlot !== null) {
                Booking::query()->create([
                    'reference' => (string) Str::orderedUuid(),
                    'patient_id' => $patient->id,
                    'bookable_type' => 'center',
                    'bookable_id' => $center->id,
                    'service_id' => $centerSlot->service_id,
                    'center_time_slot_id' => $centerSlot->id,
                    'booking_date' => $centerSlot->slot_date,
                    'booking_time' => $centerSlot->start_time,
                    'visit_type' => fake()->randomElement(['scan', 'lab', 'checkup']),
                    'status' => $statuses[($index + 1) % count($statuses)],
                    'notes' => fake()->sentence(6),
                    'confirmed_at' => now(),
                ]);

                $centerSlot->forceFill(['is_available' => false])->save();
            }

            for ($searchIndex = 0; $searchIndex < 2; $searchIndex++) {
                $speciality = $specialities[($index + $searchIndex) % $specialities->count()];

                SearchHistory::query()->create([
                    'patient_id' => $patient->id,
                    'query' => sprintf('%s specialist near me', strtolower($speciality->name)),
                    'city' => $patient->city,
                    'specialty_id' => $speciality->id,
                ]);
            }
        }
    }
}
