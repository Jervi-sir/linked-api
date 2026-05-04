<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Speciality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'city' => $request->string('city')->toString(),
            'specialty_id' => $request->integer('specialty_id') ?: null,
            'moderation_status' => $request->string('moderation_status')->toString(),
        ];

        $query = Doctor::query()
            ->with(['user:id,full_name,email,phone', 'speciality:id,name'])
            ->withCount('bookings')
            ->when($filters['search'], function ($doctorQuery, string $search): void {
                $doctorQuery->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('license_number', 'like', "%{$search}%")
                        ->orWhere('phone_public', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['city'], fn ($doctorQuery, string $city) => $doctorQuery->where('city', $city))
            ->when($filters['specialty_id'], fn ($doctorQuery, int $specialityId) => $doctorQuery->where('specialty_id', $specialityId))
            ->when($filters['moderation_status'], fn ($doctorQuery, string $status) => $doctorQuery->where('moderation_status', $status));

        return Inertia::render('admin/doctors/index', [
            'doctors' => $query
                ->latest()
                ->paginate(10)
                ->through(fn (Doctor $doctor): array => [
                    'id' => $doctor->id,
                    'full_name' => $doctor->user?->full_name,
                    'email' => $doctor->user?->email,
                    'phone' => $doctor->user?->phone,
                    'city' => $doctor->city,
                    'speciality' => $doctor->speciality?->name,
                    'license_number' => $doctor->license_number,
                    'years_experience' => $doctor->years_experience,
                    'rating' => $doctor->rating,
                    'reviews_count' => $doctor->reviews_count,
                    'is_available' => $doctor->is_available,
                    'moderation_status' => $doctor->moderation_status,
                    'bookings_count' => $doctor->bookings_count,
                ])
                ->withQueryString(),
            'filters' => $filters,
            'specialities' => Speciality::query()->orderBy('name')->get(['id', 'name']),
            'cities' => Doctor::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'stats' => [
                'total' => Doctor::query()->count(),
                'approved' => Doctor::query()->where('moderation_status', 'approved')->count(),
                'pending' => Doctor::query()->where('moderation_status', 'pending')->count(),
                'available' => Doctor::query()->where('is_available', true)->count(),
            ],
        ]);
    }

    public function show(Doctor $doctor): Response
    {
        $doctor->load(['user:id,full_name,email,phone', 'speciality:id,name', 'qualifications', 'schedules']);

        $patients = Patient::query()
            ->select('patients.id', 'users.full_name', 'users.email')
            ->join('bookings', 'bookings.patient_id', '=', 'patients.id')
            ->join('users', 'users.id', '=', 'patients.user_id')
            ->where('bookings.bookable_type', 'doctor')
            ->where('bookings.bookable_id', $doctor->id)
            ->groupBy('patients.id', 'users.full_name', 'users.email')
            ->selectRaw('MAX(bookings.booking_date) as last_visit')
            ->selectRaw('COUNT(bookings.id) as visits_count')
            ->orderByDesc('last_visit')
            ->limit(10)
            ->get();

        return Inertia::render('admin/doctors/show', [
            'doctor' => [
                'id' => $doctor->id,
                'full_name' => $doctor->user?->full_name,
                'email' => $doctor->user?->email,
                'phone' => $doctor->user?->phone,
                'speciality' => $doctor->speciality?->name,
                'license_number' => $doctor->license_number,
                'years_experience' => $doctor->years_experience,
                'phone_public' => $doctor->phone_public,
                'bio' => $doctor->bio,
                'address' => $doctor->address,
                'city' => $doctor->city,
                'rating' => $doctor->rating,
                'reviews_count' => $doctor->reviews_count,
                'is_available' => $doctor->is_available,
                'moderation_status' => $doctor->moderation_status,
                'qualifications' => $doctor->qualifications->map(fn ($qualification): array => [
                    'title' => $qualification->title,
                    'institution' => $qualification->institution,
                    'year' => $qualification->year,
                ]),
                'schedules' => $doctor->schedules->map(fn ($schedule): array => [
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => optional($schedule->start_time)->format('H:i'),
                    'end_time' => optional($schedule->end_time)->format('H:i'),
                    'is_active' => $schedule->is_active,
                ]),
            ],
            'patients' => $patients,
            'stats' => [
                'total_bookings' => Booking::query()->where('bookable_type', 'doctor')->where('bookable_id', $doctor->id)->count(),
                'completed_bookings' => Booking::query()->where('bookable_type', 'doctor')->where('bookable_id', $doctor->id)->where('status', 'completed')->count(),
                'unique_patients' => Booking::query()->where('bookable_type', 'doctor')->where('bookable_id', $doctor->id)->distinct('patient_id')->count('patient_id'),
                'medical_records' => MedicalRecord::query()->where('doctor_id', $doctor->id)->count(),
            ],
        ]);
    }

    public function edit(Doctor $doctor): Response
    {
        $doctor->load(['user:id,full_name,email,phone', 'speciality:id,name']);

        return Inertia::render('admin/doctors/edit', [
            'doctor' => [
                'id' => $doctor->id,
                'full_name' => $doctor->user?->full_name,
                'email' => $doctor->user?->email,
                'phone' => $doctor->user?->phone,
                'specialty_id' => $doctor->specialty_id,
                'license_number' => $doctor->license_number,
                'years_experience' => $doctor->years_experience,
                'phone_public' => $doctor->phone_public,
                'bio' => $doctor->bio,
                'address' => $doctor->address,
                'city' => $doctor->city,
                'is_available' => $doctor->is_available,
            ],
            'specialities' => Speciality::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'phone' => ['nullable', 'string', 'max:255', Rule::unique('users', 'phone')->ignore($doctor->user_id)],
            'specialty_id' => ['nullable', 'exists:specialities,id'],
            'license_number' => ['nullable', 'string', 'max:255', Rule::unique('doctors', 'license_number')->ignore($doctor->id)],
            'years_experience' => ['nullable', 'string', 'max:255'],
            'phone_public' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'is_available' => ['required', 'boolean'],
        ]);

        $doctor->user()->update([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        $doctor->update([
            'specialty_id' => $validated['specialty_id'],
            'license_number' => $validated['license_number'],
            'years_experience' => $validated['years_experience'],
            'phone_public' => $validated['phone_public'],
            'bio' => $validated['bio'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'is_available' => $validated['is_available'],
        ]);

        return to_route('admin.doctors.show', $doctor);
    }

    public function approve(Doctor $doctor): RedirectResponse
    {
        $doctor->update(['moderation_status' => 'approved']);

        return back();
    }

    public function reject(Doctor $doctor): RedirectResponse
    {
        $doctor->update(['moderation_status' => 'rejected']);

        return back();
    }
}
