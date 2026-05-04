<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\DoctorSchedule;
use App\Models\Speciality;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor()?->with(['speciality:id,name,ar', 'schedules'])->first();

        abort_unless($doctor, 403);

        return response()->json([
            'profile' => [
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
                'speciality' => $doctor->speciality?->ar ?: $doctor->speciality?->name,
            ],
            'meta' => [
                'profile_complete' => $request->user()?->isProfileComplete() ?? false,
                'has_schedule' => $doctor->schedules->isNotEmpty(),
            ],
            'schedule' => $doctor->schedules
                ->sortBy('day_of_week')
                ->map(static fn (DoctorSchedule $schedule): array => [
                    'id' => $schedule->id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time?->format('H:i'),
                    'end_time' => $schedule->end_time?->format('H:i'),
                    'is_active' => $schedule->is_active,
                ])
                ->values()
                ->all(),
            'specialities' => Speciality::query()
                ->orderBy('name')
                ->get(['id', 'name', 'ar'])
                ->map(static fn (Speciality $speciality): array => [
                    'id' => $speciality->id,
                    'label' => $speciality->ar ?: $speciality->name,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        abort_unless($doctor, 403);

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
            'is_available' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($doctor, $validated): void {
            $doctor->user()->update([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ]);

            $doctor->update([
                'specialty_id' => $validated['specialty_id'] ?? null,
                'license_number' => $validated['license_number'] ?? null,
                'years_experience' => $validated['years_experience'] ?? null,
                'phone_public' => $validated['phone_public'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'is_available' => $validated['is_available'] ?? $doctor->is_available,
            ]);
        });

        return response()->json([
            'message' => 'Profile updated successfully.',
        ]);
    }

    public function updateSchedule(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        abort_unless($doctor, 403);

        $validated = $request->validate([
            'schedule' => ['required', 'array'],
            'schedule.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedule.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedule.*.end_time' => ['nullable', 'date_format:H:i'],
            'schedule.*.is_active' => ['required', 'boolean'],
        ]);

        foreach ($validated['schedule'] as $entry) {
            if (! $entry['is_active']) {
                continue;
            }

            if (empty($entry['start_time']) || empty($entry['end_time'])) {
                return response()->json([
                    'message' => 'يجب تحديد وقت البداية والنهاية للأيام المفعلة.',
                    'errors' => [
                        'schedule' => ['يجب تحديد وقت البداية والنهاية للأيام المفعلة.'],
                    ],
                ], 422);
            }
        }

        DB::transaction(function () use ($doctor, $validated): void {
            $doctor->schedules()->delete();

            foreach ($validated['schedule'] as $entry) {
                if (! $entry['is_active']) {
                    continue;
                }

                $doctor->schedules()->create([
                    'day_of_week' => $entry['day_of_week'],
                    'start_time' => $entry['start_time'],
                    'end_time' => $entry['end_time'],
                    'is_active' => true,
                ]);
            }
        });

        return response()->json([
            'message' => 'Schedule updated successfully.',
        ]);
    }

}
