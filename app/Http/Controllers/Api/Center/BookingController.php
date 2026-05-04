<?php

namespace App\Http\Controllers\Api\Center;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $center = $request->user()?->center;
        $perPage = max(1, min((int) $request->integer('per_page', 10), 20));
        $page = max(1, (int) $request->integer('page', 1));
        $tab = $request->string('tab')->toString() ?: 'new';

        if (! $center) {
            return response()->json([
                'tabs' => $this->tabCounts(),
                'bookings' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'next_page' => null,
                ],
            ]);
        }

        $query = Booking::query()
            ->with(['patient.user:id,full_name', 'service:id,name'])
            ->where('bookable_type', 'center')
            ->where('bookable_id', $center->id);

        $query = match ($tab) {
            'today' => $query->whereDate('booking_date', now()->toDateString()),
            'all' => $query,
            default => $query->where('status', 'pending'),
        };

        $paginator = $query
            ->latest('booking_date')
            ->latest('booking_time')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'tabs' => $this->tabCounts($center->id),
            'bookings' => $paginator->getCollection()->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'patient_name' => $booking->patient?->user?->full_name ?? 'مريض',
                'service_name' => $booking->service?->name ?? 'خدمة طبية',
                'date' => $booking->booking_date?->translatedFormat('d F Y'),
                'time' => $booking->booking_time?->format('H:i'),
                'status' => $this->formatStatus($booking->status),
                'status_key' => $booking->status,
                'can_confirm' => $booking->status === 'pending',
                'can_cancel' => in_array($booking->status, ['pending', 'confirmed'], true),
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
        $center = $request->user()?->center;

        abort_unless($center, 403);
        abort_unless($booking->bookable_type === 'center' && (int) $booking->bookable_id === (int) $center->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'cancelled'])],
        ]);

        $status = $validated['status'];

        $booking->forceFill([
            'status' => $status,
            'confirmed_at' => $status === 'confirmed' ? now() : null,
            'cancelled_at' => $status === 'cancelled' ? now() : null,
        ])->save();

        return response()->json([
            'message' => 'Booking updated successfully.',
            'booking' => [
                'id' => $booking->id,
                'status' => $this->formatStatus($booking->status),
                'status_key' => $booking->status,
            ],
        ]);
    }

    protected function tabCounts(?int $centerId = null): array
    {
        if (! $centerId) {
            return [
                ['key' => 'new', 'label' => 'جديد', 'count' => 0],
                ['key' => 'today', 'label' => 'اليوم', 'count' => 0],
                ['key' => 'all', 'label' => 'الكل', 'count' => 0],
            ];
        }

        $baseQuery = Booking::query()
            ->where('bookable_type', 'center')
            ->where('bookable_id', $centerId);

        return [
            ['key' => 'new', 'label' => 'جديد', 'count' => (clone $baseQuery)->where('status', 'pending')->count()],
            ['key' => 'today', 'label' => 'اليوم', 'count' => (clone $baseQuery)->whereDate('booking_date', now()->toDateString())->count()],
            ['key' => 'all', 'label' => 'الكل', 'count' => (clone $baseQuery)->count()],
        ];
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
}
