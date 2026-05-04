<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Center;
use App\Models\Patient;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CenterController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'city' => $request->string('city')->toString(),
            'type' => $request->string('type')->toString(),
            'moderation_status' => $request->string('moderation_status')->toString(),
        ];

        $query = Center::query()
            ->with(['user:id,full_name,email,phone'])
            ->withCount('bookings')
            ->when($filters['search'], function ($centerQuery, string $search): void {
                $centerQuery->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('license_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['city'], fn ($centerQuery, string $city) => $centerQuery->where('city', $city))
            ->when($filters['type'], fn ($centerQuery, string $type) => $centerQuery->where('type', $type))
            ->when($filters['moderation_status'], fn ($centerQuery, string $status) => $centerQuery->where('moderation_status', $status));

        return Inertia::render('admin/centers/index', [
            'centers' => $query
                ->latest()
                ->paginate(10)
                ->through(fn (Center $center): array => [
                    'id' => $center->id,
                    'name' => $center->name,
                    'manager_name' => $center->user?->full_name,
                    'email' => $center->user?->email,
                    'type' => $center->type,
                    'city' => $center->city,
                    'rating' => $center->rating,
                    'reviews_count' => $center->reviews_count,
                    'is_active' => $center->is_active,
                    'moderation_status' => $center->moderation_status,
                    'bookings_count' => $center->bookings_count,
                ])
                ->withQueryString(),
            'filters' => $filters,
            'cities' => Center::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'types' => Center::query()->distinct()->orderBy('type')->pluck('type'),
            'stats' => [
                'total' => Center::query()->count(),
                'approved' => Center::query()->where('moderation_status', 'approved')->count(),
                'pending' => Center::query()->where('moderation_status', 'pending')->count(),
                'active' => Center::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function show(Center $center): Response
    {
        $center->load(['user:id,full_name,email,phone', 'centerServices.service:id,name']);

        $patients = Patient::query()
            ->select('patients.id', 'users.full_name', 'users.email')
            ->join('bookings', 'bookings.patient_id', '=', 'patients.id')
            ->join('users', 'users.id', '=', 'patients.user_id')
            ->where('bookings.bookable_type', 'center')
            ->where('bookings.bookable_id', $center->id)
            ->groupBy('patients.id', 'users.full_name', 'users.email')
            ->selectRaw('MAX(bookings.booking_date) as last_visit')
            ->selectRaw('COUNT(bookings.id) as visits_count')
            ->orderByDesc('last_visit')
            ->limit(10)
            ->get();

        return Inertia::render('admin/centers/show', [
            'center' => [
                'id' => $center->id,
                'name' => $center->name,
                'manager_name' => $center->user?->full_name,
                'email' => $center->user?->email,
                'phone' => $center->user?->phone,
                'type' => $center->type,
                'license_number' => $center->license_number,
                'phone_public' => $center->phone_public,
                'description' => $center->description,
                'address' => $center->address,
                'city' => $center->city,
                'rating' => $center->rating,
                'reviews_count' => $center->reviews_count,
                'is_active' => $center->is_active,
                'moderation_status' => $center->moderation_status,
                'services' => $center->centerServices->map(fn ($centerService): array => [
                    'name' => $centerService->service?->name,
                    'price' => $centerService->price,
                    'duration_minutes' => $centerService->duration_minutes,
                    'is_active' => $centerService->is_active,
                ]),
            ],
            'patients' => $patients,
            'stats' => [
                'total_bookings' => Booking::query()->where('bookable_type', 'center')->where('bookable_id', $center->id)->count(),
                'completed_bookings' => Booking::query()->where('bookable_type', 'center')->where('bookable_id', $center->id)->where('status', 'completed')->count(),
                'unique_patients' => Booking::query()->where('bookable_type', 'center')->where('bookable_id', $center->id)->distinct('patient_id')->count('patient_id'),
                'services_count' => $center->centerServices->count(),
            ],
        ]);
    }

    public function edit(Center $center): Response
    {
        $center->load('user:id,full_name,email,phone');

        return Inertia::render('admin/centers/edit', [
            'center' => [
                'id' => $center->id,
                'name' => $center->name,
                'manager_name' => $center->user?->full_name,
                'email' => $center->user?->email,
                'phone' => $center->user?->phone,
                'type' => $center->type,
                'license_number' => $center->license_number,
                'phone_public' => $center->phone_public,
                'description' => $center->description,
                'address' => $center->address,
                'city' => $center->city,
                'emergency_24_7' => $center->emergency_24_7,
                'is_active' => $center->is_active,
            ],
            'types' => ['medical_center', 'clinic', 'diagnostic_center'],
        ]);
    }

    public function update(Request $request, Center $center): RedirectResponse
    {
        $validated = $request->validate([
            'manager_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($center->user_id)],
            'phone' => ['nullable', 'string', 'max:255', Rule::unique('users', 'phone')->ignore($center->user_id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['medical_center', 'clinic', 'diagnostic_center'])],
            'license_number' => ['nullable', 'string', 'max:255', Rule::unique('centers', 'license_number')->ignore($center->id)],
            'phone_public' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'emergency_24_7' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);

        $center->user()->update([
            'full_name' => $validated['manager_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        $center->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'license_number' => $validated['license_number'],
            'phone_public' => $validated['phone_public'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'emergency_24_7' => $validated['emergency_24_7'],
            'is_active' => $validated['is_active'],
        ]);

        return to_route('admin.centers.show', $center);
    }

    public function approve(Center $center): RedirectResponse
    {
        $center->update(['moderation_status' => 'approved']);

        return back();
    }

    public function reject(Center $center): RedirectResponse
    {
        $center->update(['moderation_status' => 'rejected']);

        return back();
    }
}
