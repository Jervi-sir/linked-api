<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        $perPage = max(1, min((int) $request->integer('per_page', 10), 20));
        $page = max(1, (int) $request->integer('page', 1));
        $tab = $request->string('tab')->toString() ?: 'pending';

        if (! $doctor) {
            return response()->json([
                'tabs' => $this->tabCounts(),
                'appointments' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'next_page' => null,
                ],
            ]);
        }

        $query = Booking::query()
            ->with('patient.user:id,full_name')
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctor->id);

        $query = match ($tab) {
            'confirmed' => $query->where('status', 'confirmed'),
            'previous' => $query->whereIn('status', ['completed', 'cancelled', 'rejected']),
            default => $query->where('status', 'pending'),
        };

        $paginator = $query
            ->latest('booking_date')
            ->latest('booking_time')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'tabs' => $this->tabCounts($doctor->id),
            'appointments' => $paginator->getCollection()->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'patient_name' => $booking->patient?->user?->full_name ?? 'مريض',
                'date' => $booking->booking_date?->translatedFormat('d F Y'),
                'time' => $booking->booking_time?->format('H:i'),
                'visit_type' => $booking->visit_type ?: 'موعد طبي',
                'status' => $this->formatStatus($booking->status),
                'status_key' => $booking->status,
                'proposed_date' => $booking->proposed_booking_date?->translatedFormat('d F Y'),
                'proposed_time' => $booking->proposed_booking_time?->format('H:i'),
                'has_pending_proposal' => (bool) ($booking->proposed_booking_date && $booking->proposed_booking_time && $booking->proposed_by_role === 'doctor'),
                'can_confirm' => $booking->status === 'pending',
                'can_reject' => $booking->status === 'pending',
                'can_suggest_new_time' => in_array($booking->status, ['pending', 'confirmed'], true),
            ])->values()->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
        ]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        abort_unless($doctor, 403);
        abort_unless($booking->bookable_type === 'doctor' && (int) $booking->bookable_id === (int) $doctor->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
        ]);

        $status = $validated['status'];

        $booking->forceFill([
            'status' => $status,
            'confirmed_at' => $status === 'confirmed' ? now() : null,
            'cancelled_at' => $status === 'rejected' ? now() : null,
        ])->save();

        return response()->json([
            'message' => 'Appointment updated successfully.',
            'appointment' => [
                'id' => $booking->id,
                'status' => $this->formatStatus($booking->status),
                'status_key' => $booking->status,
            ],
        ]);
    }

    public function suggestTime(Request $request, Booking $booking): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        abort_unless($doctor, 403);
        abort_unless($booking->bookable_type === 'doctor' && (int) $booking->bookable_id === (int) $doctor->id, 403);

        $validated = $request->validate([
            'proposed_date' => ['required', 'date'],
            'proposed_time' => ['required', 'date_format:H:i'],
        ]);

        $booking->forceFill([
            'proposed_booking_date' => $validated['proposed_date'],
            'proposed_booking_time' => $validated['proposed_time'],
            'proposed_by_role' => 'doctor',
            'proposal_sent_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'New time suggestion sent successfully.',
            'appointment' => [
                'id' => $booking->id,
                'proposed_date' => $booking->proposed_booking_date?->translatedFormat('d F Y'),
                'proposed_time' => $booking->proposed_booking_time?->format('H:i'),
                'has_pending_proposal' => true,
            ],
        ]);
    }

    protected function tabCounts(?int $doctorId = null): array
    {
        if (! $doctorId) {
            return [
                ['key' => 'pending', 'label' => 'الجديدة', 'count' => 0],
                ['key' => 'confirmed', 'label' => 'المؤكدة', 'count' => 0],
                ['key' => 'previous', 'label' => 'السابقة', 'count' => 0],
            ];
        }

        $baseQuery = Booking::query()
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctorId);

        return [
            ['key' => 'pending', 'label' => 'الجديدة', 'count' => (clone $baseQuery)->where('status', 'pending')->count()],
            ['key' => 'confirmed', 'label' => 'المؤكدة', 'count' => (clone $baseQuery)->where('status', 'confirmed')->count()],
            ['key' => 'previous', 'label' => 'السابقة', 'count' => (clone $baseQuery)->whereIn('status', ['completed', 'cancelled', 'rejected'])->count()],
        ];
    }

    protected function formatStatus(string $status): string
    {
        return match ($status) {
            'pending' => 'قيد الانتظار',
            'confirmed' => 'مؤكد',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
            'rejected' => 'مرفوض',
            default => $status,
        };
    }
}
