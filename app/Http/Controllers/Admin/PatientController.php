<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'city' => $request->string('city')->toString(),
            'gender' => $request->string('gender')->toString(),
        ];

        $query = Patient::query()
            ->with(['user:id,full_name,email,phone'])
            ->withCount(['bookings', 'medicalRecords'])
            ->when($filters['search'], function ($patientQuery, string $search): void {
                $patientQuery->whereHas('user', fn ($userQuery) => $userQuery
                    ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"));
            })
            ->when($filters['city'], fn ($patientQuery, string $city) => $patientQuery->where('city', $city))
            ->when($filters['gender'], fn ($patientQuery, string $gender) => $patientQuery->where('gender', $gender));

        return Inertia::render('admin/patients/index', [
            'patients' => $query
                ->latest()
                ->paginate(10)
                ->through(fn (Patient $patient): array => [
                    'id' => $patient->id,
                    'full_name' => $patient->user?->full_name,
                    'email' => $patient->user?->email,
                    'phone' => $patient->user?->phone,
                    'city' => $patient->city,
                    'gender' => $patient->gender,
                    'date_of_birth' => optional($patient->date_of_birth)->format('Y-m-d'),
                    'bookings_count' => $patient->bookings_count,
                    'medical_records_count' => $patient->medical_records_count,
                ])
                ->withQueryString(),
            'filters' => $filters,
            'cities' => Patient::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'stats' => [
                'total' => Patient::query()->count(),
                'with_records' => MedicalRecord::query()->distinct('patient_id')->count('patient_id'),
                'active_bookings' => Booking::query()->whereIn('status', ['pending', 'confirmed'])->count(),
                'completed_visits' => Booking::query()->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function show(Patient $patient): Response
    {
        $patient->load('user:id,full_name,email,phone');

        $visits = Booking::query()
            ->with(['doctorTimeSlot', 'centerTimeSlot', 'service:id,name'])
            ->where('patient_id', $patient->id)
            ->latest('booking_date')
            ->latest('booking_time')
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'destination_type' => ucfirst($booking->bookable_type),
                'status' => $booking->status,
                'visit_type' => $booking->visit_type,
                'service_name' => $booking->service?->name,
                'booking_date' => optional($booking->booking_date)->format('Y-m-d'),
                'booking_time' => optional($booking->booking_time)->format('H:i'),
            ]);

        return Inertia::render('admin/patients/show', [
            'patient' => [
                'id' => $patient->id,
                'full_name' => $patient->user?->full_name,
                'email' => $patient->user?->email,
                'phone' => $patient->user?->phone,
                'city' => $patient->city,
                'gender' => $patient->gender,
                'date_of_birth' => optional($patient->date_of_birth)->format('Y-m-d'),
                'address' => $patient->address,
                'medical_notes' => $patient->medical_notes,
            ],
            'visits' => $visits,
            'stats' => [
                'total_bookings' => Booking::query()->where('patient_id', $patient->id)->count(),
                'completed_bookings' => Booking::query()->where('patient_id', $patient->id)->where('status', 'completed')->count(),
                'doctor_visits' => Booking::query()->where('patient_id', $patient->id)->where('bookable_type', 'doctor')->count(),
                'center_visits' => Booking::query()->where('patient_id', $patient->id)->where('bookable_type', 'center')->count(),
            ],
        ]);
    }
}
