<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Center;
use App\Models\Doctor;
use App\Models\Patient;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $recentBookings = Booking::query()
            ->with(['patient.user:id,full_name', 'service:id,name'])
            ->latest('booking_date')
            ->latest('booking_time')
            ->limit(8)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'patient_name' => $booking->patient?->user?->full_name,
                'destination_type' => ucfirst($booking->bookable_type),
                'status' => $booking->status,
                'booking_date' => optional($booking->booking_date)->format('Y-m-d'),
                'booking_time' => optional($booking->booking_time)->format('H:i'),
                'service_name' => $booking->service?->name,
            ]);

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'doctors' => Doctor::query()->count(),
                'centers' => Center::query()->count(),
                'patients' => Patient::query()->count(),
                'bookings' => Booking::query()->count(),
                'pending_doctors' => Doctor::query()->where('moderation_status', 'pending')->count(),
                'pending_centers' => Center::query()->where('moderation_status', 'pending')->count(),
                'confirmed_bookings' => Booking::query()->where('status', 'confirmed')->count(),
                'completed_bookings' => Booking::query()->where('status', 'completed')->count(),
            ],
            'recentBookings' => $recentBookings,
        ]);
    }
}
