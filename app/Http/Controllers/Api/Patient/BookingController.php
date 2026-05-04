<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Center;
use App\Models\CenterTimeSlot;
use App\Models\Doctor;
use App\Models\DoctorTimeSlot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $patient = $request->user()?->patient;
        $perPage = max(1, min((int) $request->integer('per_page', 10), 20));
        $page = max(1, (int) $request->integer('page', 1));

        if (! $patient) {
            return response()->json([
                'bookings' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'next_page' => null,
                ],
            ]);
        }

        $paginator = Booking::query()
            ->with([
                'service:id,name',
                'bookable' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([
                        Doctor::class => ['user:id,full_name', 'speciality:id,name,ar'],
                        Center::class => [],
                    ]);
                },
            ])
            ->where('patient_id', $patient->id)
            ->latest('booking_date')
            ->latest('booking_time')
            ->paginate($perPage, ['*'], 'page', $page);

        $bookings = $paginator
            ->getCollection()
            ->map(function (Booking $booking): array {
                $isCenter = $booking->bookable_type === 'center';
                $bookableName = $isCenter
                    ? $booking->bookable?->name
                    : $booking->bookable?->user?->full_name;
                $doctorSpeciality = $booking->bookable?->speciality?->ar
                    ?: $booking->bookable?->speciality?->name;

                return [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'name' => $bookableName ?: 'الجهة غير متوفرة',
                    'specialty' => $booking->service?->name
                        ?: ($isCenter ? 'خدمة طبية' : ($doctorSpeciality ?: 'موعد طبي')),
                    'date' => $booking->booking_date?->translatedFormat('d F Y') ?: null,
                    'time' => $booking->booking_time?->format('H:i'),
                    'status' => $this->formatStatus($booking->status),
                    'status_color' => $this->statusColor($booking->status),
                    'is_center' => $isCenter,
                    'bookable_type' => $booking->bookable_type,
                    'bookable_id' => $booking->bookable_id,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'bookings' => $bookings,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bookable_type' => ['required', Rule::in(['doctor', 'center'])],
            'bookable_id' => ['required', 'integer'],
        ]);

        if ($validated['bookable_type'] === 'doctor') {
            $doctor = Doctor::query()
                ->with(['user:id,full_name,phone', 'speciality:id,name,ar', 'timeSlots'])
                ->findOrFail($validated['bookable_id']);

            return response()->json([
                'bookable' => [
                    'type' => 'doctor',
                    'id' => $doctor->id,
                    'name' => $doctor->user?->full_name,
                    'subtitle' => $doctor->speciality?->ar ?: $doctor->speciality?->name ?: 'طبيب',
                ],
                'services' => [],
                'slots' => $doctor->timeSlots
                    ->where('is_available', true)
                    ->sortBy(['slot_date', 'start_time'])
                    ->map(static fn (DoctorTimeSlot $slot): array => [
                        'id' => $slot->id,
                        'date' => $slot->slot_date?->format('Y-m-d'),
                        'date_label' => $slot->slot_date?->translatedFormat('d F Y'),
                        'time' => $slot->start_time?->format('H:i'),
                        'label' => trim(($slot->slot_date?->translatedFormat('d F Y') ?? '').' - '.($slot->start_time?->format('H:i') ?? '')),
                    ])
                    ->values()
                    ->all(),
            ]);
        }

        $center = Center::query()
            ->with(['centerServices.service:id,name', 'timeSlots.service:id,name'])
            ->findOrFail($validated['bookable_id']);

        return response()->json([
            'bookable' => [
                'type' => 'center',
                'id' => $center->id,
                'name' => $center->name,
                'subtitle' => 'خدمات وفحوصات طبية',
            ],
            'services' => $center->centerServices
                ->where('is_active', true)
                ->map(static fn ($centerService): array => [
                    'id' => $centerService->service_id,
                    'name' => $centerService->service?->name ?? 'خدمة طبية',
                    'price' => $centerService->price,
                ])
                ->values()
                ->all(),
            'slots' => $center->timeSlots
                ->where('is_available', true)
                ->sortBy(['slot_date', 'start_time'])
                ->map(static fn (CenterTimeSlot $slot): array => [
                    'id' => $slot->id,
                    'service_id' => $slot->service_id,
                    'service_name' => $slot->service?->name ?? 'خدمة طبية',
                    'date' => $slot->slot_date?->format('Y-m-d'),
                    'date_label' => $slot->slot_date?->translatedFormat('d F Y'),
                    'time' => $slot->start_time?->format('H:i'),
                    'label' => trim(($slot->slot_date?->translatedFormat('d F Y') ?? '').' - '.($slot->start_time?->format('H:i') ?? '')),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $patient = $request->user()?->patient;

        abort_unless($patient, 403);

        $validated = $request->validate([
            'bookable_type' => ['required', Rule::in(['doctor', 'center'])],
            'bookable_id' => ['required', 'integer'],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'slot_id' => ['required', 'integer'],
            'service_id' => ['nullable', 'integer'],
        ]);

        $request->user()->forceFill([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
        ])->save();

        if ($validated['bookable_type'] === 'doctor') {
            $slot = DoctorTimeSlot::query()
                ->where('doctor_id', $validated['bookable_id'])
                ->where('id', $validated['slot_id'])
                ->where('is_available', true)
                ->firstOrFail();

            $booking = Booking::query()->create([
                'reference' => (string) Str::orderedUuid(),
                'patient_id' => $patient->id,
                'bookable_type' => 'doctor',
                'bookable_id' => $validated['bookable_id'],
                'doctor_time_slot_id' => $slot->id,
                'booking_date' => $slot->slot_date,
                'booking_time' => $slot->start_time,
                'visit_type' => 'consultation',
                'status' => 'pending',
            ]);

            $slot->forceFill(['is_available' => false])->save();

            return response()->json([
                'message' => 'Booking created successfully.',
                'booking' => [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                ],
            ], 201);
        }

        $slot = CenterTimeSlot::query()
            ->where('center_id', $validated['bookable_id'])
            ->where('id', $validated['slot_id'])
            ->where('is_available', true)
            ->when($validated['service_id'] ?? null, fn ($query, $serviceId) => $query->where('service_id', $serviceId))
            ->firstOrFail();

        $booking = Booking::query()->create([
            'reference' => (string) Str::orderedUuid(),
            'patient_id' => $patient->id,
            'bookable_type' => 'center',
            'bookable_id' => $validated['bookable_id'],
            'service_id' => $slot->service_id,
            'center_time_slot_id' => $slot->id,
            'booking_date' => $slot->slot_date,
            'booking_time' => $slot->start_time,
            'visit_type' => 'service',
            'status' => 'pending',
        ]);

        $slot->forceFill(['is_available' => false])->save();

        return response()->json([
            'message' => 'Booking created successfully.',
            'booking' => [
                'id' => $booking->id,
                'reference' => $booking->reference,
            ],
        ], 201);
    }

    protected function formatStatus(string $status): string
    {
        return match ($status) {
            'pending' => 'قيد الانتظار',
            'confirmed' => 'تم التأكيد',
            'cancelled' => 'ملغي',
            'completed' => 'مكتمل',
            'rejected' => 'مرفوض',
            default => $status,
        };
    }

    protected function statusColor(string $status): string
    {
        return match ($status) {
            'pending' => '#ffb400',
            'confirmed', 'completed' => '#12916d',
            'cancelled', 'rejected' => '#c8403b',
            default => '#71869b',
        };
    }
}
