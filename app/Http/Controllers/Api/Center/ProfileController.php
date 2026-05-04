<?php

namespace App\Http\Controllers\Api\Center;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\CenterTimeSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);
        $center->load(['timeSlots' => fn ($query) => $query->orderBy('slot_date')->orderBy('start_time')]);

        return response()->json([
            'profile' => [
                'full_name' => $center->user?->full_name,
                'email' => $center->user?->email,
                'phone' => $center->user?->phone,
                'name' => $center->name,
                'type' => $center->type,
                'license_number' => $center->license_number,
                'phone_public' => $center->phone_public,
                'description' => $center->description,
                'address' => $center->address,
                'city' => $center->city,
                'emergency_24_7' => $center->emergency_24_7,
            ],
            'types' => [
                ['value' => 'medical_center', 'label' => 'مجمع عيادات وتحاليل طبية'],
                ['value' => 'lab', 'label' => 'مخبر تحاليل طبية'],
                ['value' => 'radiology', 'label' => 'مركز أشعة'],
                ['value' => 'clinic', 'label' => 'عيادة أو مركز طبي'],
                ['value' => 'diagnostic_center', 'label' => 'مركز تشخيص'],
            ],
            'schedule' => $center->timeSlots
                ->map(fn (CenterTimeSlot $slot): array => [
                    'id' => $slot->id,
                    'slot_date' => $slot->slot_date?->format('Y-m-d'),
                    'start_time' => $slot->start_time?->format('H:i'),
                    'end_time' => $slot->end_time?->format('H:i'),
                    'is_available' => $slot->is_available,
                    'service_id' => $slot->service_id,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function updateBasic(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($center->user_id)],
            'phone' => ['nullable', 'string', 'max:255', Rule::unique('users', 'phone')->ignore($center->user_id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['medical_center', 'lab', 'radiology', 'clinic', 'diagnostic_center'])],
            'license_number' => ['nullable', 'string', 'max:255', Rule::unique('centers', 'license_number')->ignore($center->id)],
            'phone_public' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'emergency_24_7' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($center, $validated): void {
            $center->user()->update([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ]);

            $center->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'license_number' => $validated['license_number'] ?? null,
                'phone_public' => $validated['phone_public'] ?? null,
                'description' => $validated['description'] ?? null,
                'emergency_24_7' => $validated['emergency_24_7'],
            ]);
        });

        return response()->json([
            'message' => 'Basic profile updated successfully.',
        ]);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);

        $validated = $request->validate([
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
        ]);

        $center->update([
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
        ]);

        return response()->json([
            'message' => 'Location updated successfully.',
        ]);
    }

    public function updateSchedule(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);

        $validated = $request->validate([
            'schedule' => ['required', 'array'],
            'schedule.*.slot_date' => ['required', 'date_format:Y-m-d'],
            'schedule.*.start_time' => ['required', 'date_format:H:i'],
            'schedule.*.end_time' => ['nullable', 'date_format:H:i'],
            'schedule.*.is_available' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($center, $validated): void {
            $center->timeSlots()->delete();

            foreach ($validated['schedule'] as $entry) {
                $center->timeSlots()->create([
                    'slot_date' => $entry['slot_date'],
                    'start_time' => $entry['start_time'],
                    'end_time' => $entry['end_time'] ?? null,
                    'is_available' => $entry['is_available'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Schedule updated successfully.',
        ]);
    }

    protected function resolveCenter(Request $request): Center
    {
        $center = $request->user()?->center;

        abort_unless($center, 403, 'Center profile not found.');

        return $center;
    }
}
