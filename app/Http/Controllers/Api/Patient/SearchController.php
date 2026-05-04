<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\SearchHistory;
use App\Models\Speciality;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $patient = $request->user()?->patient;
        $query = trim($request->string('query')->toString());
        $specialityId = $request->integer('speciality_id');

        $popularSpecialities = Speciality::query()
            ->withCount('doctors')
            ->orderByDesc('doctors_count')
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->map(static fn (Speciality $speciality): array => [
                'id' => $speciality->id,
                'label' => $speciality->ar ?: $speciality->name,
                'slug' => $speciality->slug,
                'doctors_count' => $speciality->doctors_count,
            ])
            ->values()
            ->all();

        $recentSearches = [];

        if ($patient) {
            $recentSearches = SearchHistory::query()
                ->with('speciality:id,name,ar,slug')
                ->where('patient_id', $patient->id)
                ->latest()
                ->limit(6)
                ->get()
                ->map(static fn (SearchHistory $searchHistory): array => [
                    'id' => $searchHistory->id,
                    'label' => $searchHistory->query,
                    'city' => $searchHistory->city,
                    'speciality' => $searchHistory->speciality
                        ? [
                            'id' => $searchHistory->speciality->id,
                            'label' => $searchHistory->speciality->ar ?: $searchHistory->speciality->name,
                            'slug' => $searchHistory->speciality->slug,
                        ]
                        : null,
                    'created_at' => $searchHistory->created_at?->toDateTimeString(),
                ])
                ->values()
                ->all();
        }

        $results = [];

        if ($query !== '' || $specialityId > 0) {
            $doctorResults = DB::table('doctors')
                ->join('users', 'users.id', '=', 'doctors.user_id')
                ->leftJoin('specialities', 'specialities.id', '=', 'doctors.specialty_id')
                ->where('users.is_active', true)
                ->where('doctors.is_available', true)
                ->where('doctors.moderation_status', 'approved')
                ->when($specialityId > 0, fn ($doctorQuery) => $doctorQuery->where('doctors.specialty_id', $specialityId))
                ->when($query !== '', function ($doctorQuery) use ($query): void {
                    $doctorQuery->where(function ($nestedQuery) use ($query): void {
                        $nestedQuery
                            ->where('users.full_name', 'like', "%{$query}%")
                            ->orWhere('users.email', 'like', "%{$query}%")
                            ->orWhere('doctors.license_number', 'like', "%{$query}%")
                            ->orWhere('doctors.city', 'like', "%{$query}%")
                            ->orWhere('specialities.name', 'like', "%{$query}%")
                            ->orWhere('specialities.ar', 'like', "%{$query}%");
                    });
                })
                ->selectRaw("'doctor' as entity_type")
                ->selectRaw('doctors.id as entity_id')
                ->selectRaw('users.full_name as name')
                ->selectRaw("COALESCE(specialities.ar, specialities.name, 'طبيب') as specialty")
                ->selectRaw("TRIM(CONCAT(COALESCE(doctors.city, ''), CASE WHEN doctors.address IS NOT NULL AND doctors.address != '' THEN CONCAT('، ', doctors.address) ELSE '' END)) as location")
                ->selectRaw('ROUND(doctors.rating, 1) as rating')
                ->selectRaw('doctors.reviews_count as sort_reviews')
                ->selectRaw('doctors.rating as sort_rating');

            $centerResults = DB::table('centers')
                ->join('users', 'users.id', '=', 'centers.user_id')
                ->where('users.is_active', true)
                ->where('centers.is_active', true)
                ->where('centers.moderation_status', 'approved')
                ->when($query !== '', function ($centerQuery) use ($query): void {
                    $centerQuery->where(function ($nestedQuery) use ($query): void {
                        $nestedQuery
                            ->where('centers.name', 'like', "%{$query}%")
                            ->orWhere('centers.city', 'like', "%{$query}%")
                            ->orWhere('centers.address', 'like', "%{$query}%")
                            ->orWhere('centers.description', 'like', "%{$query}%");
                    });
                })
                ->selectRaw("'center' as entity_type")
                ->selectRaw('centers.id as entity_id')
                ->selectRaw('centers.name as name')
                ->selectRaw("CASE WHEN centers.type = 'lab' THEN 'مخبر' WHEN centers.type = 'radiology' THEN 'أشعة' ELSE 'مركز طبي' END as specialty")
                ->selectRaw("TRIM(CONCAT(COALESCE(centers.city, ''), CASE WHEN centers.address IS NOT NULL AND centers.address != '' THEN CONCAT('، ', centers.address) ELSE '' END)) as location")
                ->selectRaw('ROUND(centers.rating, 1) as rating')
                ->selectRaw('centers.reviews_count as sort_reviews')
                ->selectRaw('centers.rating as sort_rating');

            $results = DB::query()
                ->fromSub($doctorResults->unionAll($centerResults), 'search_results')
                ->orderByDesc('sort_rating')
                ->orderByDesc('sort_reviews')
                ->get()
                ->map(static fn (object $item): array => [
                    'entity_type' => $item->entity_type,
                    'entity_id' => $item->entity_id,
                    'name' => $item->name,
                    'specialty' => $item->specialty,
                    'location' => $item->location !== '' ? $item->location : 'العنوان غير متوفر',
                    'rating' => (string) $item->rating,
                    'is_center' => $item->entity_type === 'center',
                ])
                ->all();

            if ($patient && $query !== '') {
                SearchHistory::query()->create([
                    'patient_id' => $patient->id,
                    'query' => $query,
                    'specialty_id' => $specialityId > 0 ? $specialityId : null,
                ]);
            }
        }

        return response()->json([
            'search_placeholder' => 'ابحث عن طبيب، تخصص أو مركز...',
            'popular_specialities' => $popularSpecialities,
            'recent_searches' => $recentSearches,
            'results' => $results,
            'results_meta' => [
                'query' => $query,
                'speciality_id' => $specialityId > 0 ? $specialityId : null,
                'total' => count($results),
            ],
        ]);
    }

    public function destroy(Request $request, SearchHistory $searchHistory): JsonResponse
    {
        $patient = $request->user()?->patient;

        abort_unless($patient && $searchHistory->patient_id === $patient->id, 404);

        $searchHistory->delete();

        return response()->json([
            'message' => 'Search history deleted successfully.',
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $patient = $request->user()?->patient;

        if ($patient) {
            SearchHistory::query()
                ->where('patient_id', $patient->id)
                ->delete();
        }

        return response()->json([
            'message' => 'Search history cleared successfully.',
        ]);
    }
}
