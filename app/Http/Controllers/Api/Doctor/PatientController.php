<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        $perPage = max(1, min((int) $request->integer('per_page', 10), 20));
        $page = max(1, (int) $request->integer('page', 1));
        $query = trim($request->string('query')->toString());

        if (! $doctor) {
            return response()->json([
                'patients' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'next_page' => null,
                ],
            ]);
        }

        $paginator = Patient::query()
            ->select('patients.id', 'users.full_name', 'users.phone')
            ->join('bookings', 'bookings.patient_id', '=', 'patients.id')
            ->join('users', 'users.id', '=', 'patients.user_id')
            ->leftJoin('medical_records', function ($join) use ($doctor): void {
                $join->on('medical_records.patient_id', '=', 'patients.id')
                    ->where('medical_records.doctor_id', '=', $doctor->id);
            })
            ->where('bookings.bookable_type', 'doctor')
            ->where('bookings.bookable_id', $doctor->id)
            ->when($query !== '', function ($patientsQuery) use ($query): void {
                $patientsQuery->where(function ($nestedQuery) use ($query): void {
                    $nestedQuery
                        ->where('users.full_name', 'like', "%{$query}%")
                        ->orWhere('users.phone', 'like', "%{$query}%");
                });
            })
            ->groupBy('patients.id', 'users.full_name', 'users.phone')
            ->selectRaw('MAX(bookings.booking_date) as last_visit')
            ->selectRaw('COUNT(DISTINCT bookings.id) as visits_count')
            ->selectRaw('COUNT(DISTINCT medical_records.id) as medical_records_count')
            ->orderByDesc('last_visit')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'patients' => $paginator->getCollection()->map(static fn ($patient): array => [
                'id' => $patient->id,
                'name' => $patient->full_name,
                'phone' => $patient->phone,
                'last_visit' => $patient->last_visit ? now()->parse($patient->last_visit)->translatedFormat('d F Y') : null,
                'visits_count' => (int) $patient->visits_count,
                'medical_records_count' => (int) $patient->medical_records_count,
            ])->values()->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
        ]);
    }

    public function show(Request $request, Patient $patient): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        abort_unless($doctor, 403);

        $hasDoctorRelationship = Booking::query()
            ->where('patient_id', $patient->id)
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctor->id)
            ->exists();

        abort_unless($hasDoctorRelationship, 403);

        $patient->load('user:id,full_name,email,phone');

        $visits = Booking::query()
            ->where('patient_id', $patient->id)
            ->where('bookable_type', 'doctor')
            ->where('bookable_id', $doctor->id)
            ->latest('booking_date')
            ->latest('booking_time')
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'date' => $booking->booking_date?->translatedFormat('d F Y'),
                'time' => $booking->booking_time?->format('H:i'),
                'visit_type' => $booking->visit_type ?: 'موعد طبي',
                'status' => $this->formatStatus($booking->status),
            ])
            ->values()
            ->all();

        $records = MedicalRecord::query()
            ->where('patient_id', $patient->id)
            ->where('doctor_id', $doctor->id)
            ->latest('visit_date')
            ->get()
            ->map(fn (MedicalRecord $record): array => [
                'id' => $record->id,
                'title' => $record->title,
                'diagnosis' => $record->diagnosis,
                'treatment' => $record->treatment,
                'notes' => $record->notes,
                'visit_date' => $record->visit_date?->translatedFormat('d F Y'),
            ])
            ->values()
            ->all();

        return response()->json([
            'patient' => [
                'id' => $patient->id,
                'full_name' => $patient->user?->full_name,
                'email' => $patient->user?->email,
                'phone' => $patient->user?->phone,
                'city' => $patient->city,
                'gender' => $patient->gender,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'address' => $patient->address,
                'medical_notes' => $patient->medical_notes,
            ],
            'stats' => [
                'visits_count' => count($visits),
                'medical_records_count' => count($records),
                'last_visit' => $visits[0]['date'] ?? null,
            ],
            'visits' => $visits,
            'medical_records' => $records,
        ]);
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
