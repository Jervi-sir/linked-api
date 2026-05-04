<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 6), 20));
        $page = max(1, (int) $request->integer('page', 1));

        $doctorSuggestions = DB::table('doctors')
            ->join('users', 'users.id', '=', 'doctors.user_id')
            ->leftJoin('specialities', 'specialities.id', '=', 'doctors.specialty_id')
            ->where('users.is_active', true)
            ->where('doctors.is_available', true)
            ->where('doctors.moderation_status', 'approved')
            ->selectRaw("'doctor' as entity_type")
            ->selectRaw('doctors.id as entity_id')
            ->selectRaw('users.full_name as title')
            ->selectRaw("CONCAT(COALESCE(specialities.ar, specialities.name, 'طبيب'), ' - تقييم ', ROUND(doctors.rating, 1)) as subtitle")
            ->selectRaw("'عرض الملف' as action_label")
            ->selectRaw('doctors.rating as sort_rating')
            ->selectRaw('doctors.reviews_count as sort_reviews')
            ->selectRaw('users.created_at as sort_created_at');

        $centerSuggestions = DB::table('centers')
            ->join('users', 'users.id', '=', 'centers.user_id')
            ->where('users.is_active', true)
            ->where('centers.is_active', true)
            ->where('centers.moderation_status', 'approved')
            ->selectRaw("'center' as entity_type")
            ->selectRaw('centers.id as entity_id')
            ->selectRaw('centers.name as title')
            ->selectRaw("CONCAT(COALESCE(centers.city, 'الجزائر'), ' - ', CASE WHEN centers.type = 'lab' THEN 'مخبر' WHEN centers.type = 'radiology' THEN 'أشعة' ELSE 'مركز طبي' END) as subtitle")
            ->selectRaw("'التفاصيل' as action_label")
            ->selectRaw('centers.rating as sort_rating')
            ->selectRaw('centers.reviews_count as sort_reviews')
            ->selectRaw('centers.created_at as sort_created_at');

        $suggestionsQuery = $doctorSuggestions->unionAll($centerSuggestions);

        $paginator = DB::query()
            ->fromSub($suggestionsQuery, 'suggestions')
            ->orderByDesc('sort_rating')
            ->orderByDesc('sort_reviews')
            ->orderByDesc('sort_created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'banner' => [
                'title' => 'قريب مني',
                'text' => 'اعثر على الجهات الأقرب باستخدام موقعك الحالي.',
            ],
            'quick_actions' => [
                [
                    'key' => 'doctors',
                    'label' => 'أطباء',
                    'target' => 'patient_results',
                ],
                [
                    'key' => 'radiology',
                    'label' => 'أشعة',
                    'target' => 'patient_results',
                ],
                [
                    'key' => 'labs',
                    'label' => 'مخابر',
                    'target' => 'patient_results',
                ],
                [
                    'key' => 'nearby',
                    'label' => 'قريب مني',
                    'target' => 'patient_location',
                ],
            ],
            'suggestions' => $paginator->getCollection()->map(static fn (object $item): array => [
                'entity_type' => $item->entity_type,
                'entity_id' => $item->entity_id,
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'action_label' => $item->action_label,
                'primary' => $item->entity_type === 'doctor',
            ])->values()->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
            'meta' => [
                'patient_name' => $request->user()?->full_name,
            ],
        ]);
    }
}
