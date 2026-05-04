<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $doctor = $user?->doctor;

        abort_unless($doctor, 403, 'Doctor profile not found.');

        $today = now()->toDateString();

        $todayBookings = Booking::query()
            ->with(['patient.user:id,full_name'])
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctor->id)
            ->whereDate('booking_date', $today)
            ->orderBy('booking_time')
            ->get();

        $statsQuery = Booking::query()
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctor->id);

        return response()->json([
            'header' => [
                'doctor_name' => $user?->full_name,
                'speciality' => $doctor->speciality?->ar ?: $doctor->speciality?->name ?: 'طبيب',
                'date_label' => now()->locale('ar')->translatedFormat('l، d F Y'),
            ],
            'stats' => [
                [
                    'key' => 'today_bookings',
                    'label' => 'مواعيد اليوم',
                    'value' => (string) $todayBookings->count(),
                ],
                [
                    'key' => 'unique_patients',
                    'label' => 'إجمالي المرضى',
                    'value' => (string) (clone $statsQuery)->distinct('patient_id')->count('patient_id'),
                ],
                [
                    'key' => 'completed_bookings',
                    'label' => 'الزيارات المكتملة',
                    'value' => (string) (clone $statsQuery)->where('status', 'completed')->count(),
                ],
            ],
            'agenda' => $todayBookings->map(fn (Booking $booking, int $index): array => [
                'id' => $booking->id,
                'time' => $booking->booking_time?->format('H:i') ?? '--:--',
                'patient_name' => $booking->patient?->user?->full_name ?? 'مريض',
                'visit_type' => $booking->visit_type ?: 'موعد طبي',
                'status' => $this->formatStatus($booking->status),
                'active' => $index === 0,
            ])->values()->all(),
            'actions' => [
                [
                    'key' => 'appointments',
                    'title' => 'إدارة المواعيد',
                    'subtitle' => 'تأكيد، إلغاء أو تغيير المواعيد',
                ],
            ],
        ]);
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
