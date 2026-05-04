<?php

namespace App\Http\Controllers\Api\Center;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $center = $user?->center()?->with(['centerServices.service:id,name'])->first();

        abort_unless($center, 403, 'Center profile not found.');

        $today = now()->toDateString();

        $todayBookingsCount = Booking::query()
            ->where('bookable_type', 'center')
            ->where('bookable_id', $center->id)
            ->whereDate('booking_date', $today)
            ->count();

        $pendingBookingsCount = Booking::query()
            ->where('bookable_type', 'center')
            ->where('bookable_id', $center->id)
            ->where('status', 'pending')
            ->count();

        $estimatedRevenue = Booking::query()
            ->leftJoin('center_services', function ($join) use ($center): void {
                $join->on('center_services.service_id', '=', 'bookings.service_id')
                    ->where('center_services.center_id', '=', $center->id);
            })
            ->where('bookings.bookable_type', 'center')
            ->where('bookings.bookable_id', $center->id)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->sum('center_services.price');

        return response()->json([
            'header' => [
                'center_name' => $center->name,
                'status_label' => $center->is_active ? 'نشط حالياً' : 'غير نشط',
            ],
            'stats' => [
                [
                    'key' => 'today_bookings',
                    'label' => 'حجوزات اليوم',
                    'value' => (string) $todayBookingsCount,
                ],
                [
                    'key' => 'estimated_revenue',
                    'label' => 'الدخل التقريبي',
                    'value' => (string) round((float) $estimatedRevenue),
                ],
            ],
            'services' => $center->centerServices
                ->where('is_active', true)
                ->take(6)
                ->map(static fn ($centerService): array => [
                    'id' => $centerService->id,
                    'name' => $centerService->service?->name ?? 'خدمة طبية',
                    'price' => $centerService->price ? ((string) round((float) $centerService->price)).' دج' : 'السعر غير محدد',
                    'type' => $centerService->service?->name ?? 'service',
                ])
                ->values()
                ->all(),
            'pending_bookings' => [
                'count' => $pendingBookingsCount,
                'title' => 'طلبات الحجز الجديدة',
                'subtitle' => $pendingBookingsCount > 0
                    ? "لديك {$pendingBookingsCount} طلبات بانتظار التأكيد"
                    : 'لا توجد طلبات جديدة حالياً',
            ],
        ]);
    }
}
