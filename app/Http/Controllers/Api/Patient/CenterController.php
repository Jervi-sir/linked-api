<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\Center;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CenterController extends Controller
{
    public function __invoke(Request $request, Center $center): JsonResponse
    {
        $center->load([
            'centerServices.service:id,name',
        ]);

        if (! $center->is_active) {
            abort(404);
        }

        return response()->json([
            'center' => [
                'id' => $center->id,
                'name' => $center->name,
                'type' => $this->formatType($center->type),
                'description' => $center->description,
                'rating' => (string) $center->rating,
                'reviews_count' => $center->reviews_count,
                'emergency_label' => $center->emergency_24_7 ? '24/7' : 'حسب التوفر',
                'distance' => null,
                'address' => $center->address,
                'city' => $center->city,
                'phone' => $center->phone_public,
                'working_hours' => $center->emergency_24_7
                    ? 'مفتوح على مدار الساعة (قسم الطوارئ)'
                    : 'يرجى التواصل مع المركز لمعرفة أوقات العمل',
                'services' => $center->centerServices
                    ->where('is_active', true)
                    ->map(static fn ($centerService): array => [
                        'id' => $centerService->id,
                        'name' => $centerService->service?->name ?? 'خدمة طبية',
                        'price' => $centerService->price,
                        'duration_minutes' => $centerService->duration_minutes,
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    protected function formatType(?string $type): string
    {
        return match ($type) {
            'lab' => 'مخبر تحاليل طبية',
            'radiology' => 'مركز أشعة',
            'medical_center' => 'مجمع عيادات وتحاليل طبية',
            default => 'مركز طبي',
        };
    }
}
