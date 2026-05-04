<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'bookable_type' => $request->string('bookable_type')->toString(),
            'date' => $request->string('date')->toString(),
        ];

        $query = Booking::query()
            ->with(['patient.user:id,full_name,email', 'service:id,name'])
            ->when($filters['search'], function ($bookingQuery, string $search): void {
                $bookingQuery->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('patient.user', fn ($userQuery) => $userQuery
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'], fn ($bookingQuery, string $status) => $bookingQuery->where('status', $status))
            ->when($filters['bookable_type'], fn ($bookingQuery, string $type) => $bookingQuery->where('bookable_type', $type))
            ->when($filters['date'], fn ($bookingQuery, string $date) => $bookingQuery->whereDate('booking_date', $date));

        return Inertia::render('admin/bookings/index', [
            'bookings' => $query
                ->latest('booking_date')
                ->latest('booking_time')
                ->paginate(12)
                ->through(fn (Booking $booking): array => [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'patient_name' => $booking->patient?->user?->full_name,
                    'patient_email' => $booking->patient?->user?->email,
                    'bookable_type' => $booking->bookable_type,
                    'service_name' => $booking->service?->name,
                    'booking_date' => optional($booking->booking_date)->format('Y-m-d'),
                    'booking_time' => optional($booking->booking_time)->format('H:i'),
                    'visit_type' => $booking->visit_type,
                    'status' => $booking->status,
                ])
                ->withQueryString(),
            'filters' => $filters,
            'stats' => [
                'total' => Booking::query()->count(),
                'pending' => Booking::query()->where('status', 'pending')->count(),
                'confirmed' => Booking::query()->where('status', 'confirmed')->count(),
                'completed' => Booking::query()->where('status', 'completed')->count(),
            ],
        ]);
    }
}
