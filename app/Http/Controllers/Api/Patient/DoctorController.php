<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function __invoke(Request $request, Doctor $doctor): JsonResponse
    {
        $doctor->load([
            'user:id,full_name',
            'speciality:id,name,ar',
            'qualifications:id,doctor_id,title,institution,year',
        ]);

        if (! $doctor->is_available || $doctor->user?->is_active === false) {
            abort(404);
        }

        return response()->json([
            'doctor' => [
                'id' => $doctor->id,
                'name' => $doctor->user?->full_name,
                'speciality' => $doctor->speciality?->ar ?: $doctor->speciality?->name ?: 'طبيب مختص',
                'years_experience' => $doctor->years_experience,
                'rating' => (string) $doctor->rating,
                'reviews_count' => $doctor->reviews_count,
                'patients_label' => $this->formatPatientsLabel($doctor->reviews_count),
                'bio' => $doctor->bio,
                'address' => $doctor->address,
                'city' => $doctor->city,
                'phone' => $doctor->phone_public,
                'working_hours' => 'يرجى التحقق من المواعيد المتاحة عند الحجز',
                'qualifications' => $doctor->qualifications
                    ->map(static fn ($qualification): array => [
                        'id' => $qualification->id,
                        'label' => trim(collect([$qualification->title, $qualification->institution, $qualification->year])->filter()->join(' - ')),
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    protected function formatPatientsLabel(?int $reviewsCount): string
    {
        if (! $reviewsCount || $reviewsCount <= 0) {
            return '0';
        }

        if ($reviewsCount >= 1000) {
            return number_format($reviewsCount / 1000, 1).'k';
        }

        return (string) $reviewsCount;
    }
}
