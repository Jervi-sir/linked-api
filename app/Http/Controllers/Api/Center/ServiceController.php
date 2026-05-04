<?php

namespace App\Http\Controllers\Api\Center;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\CenterService;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);

        $centerServices = $center->centerServices()
            ->with('service:id,name')
            ->latest()
            ->get();

        return response()->json([
            'services_catalog' => Service::query()
                ->orderBy('name')
                ->get()
                ->map(static fn (Service $service): array => $service->toFormattedArray())
                ->all(),
            'services' => $centerServices
                ->map(fn (CenterService $centerService): array => $this->formatCenterService($centerService))
                ->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $center = $this->resolveCenter($request);

        $validated = $request->validate([
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id'),
                Rule::unique('center_services', 'service_id')->where(fn ($query) => $query->where('center_id', $center->id)),
            ],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $centerService = $center->centerServices()->create($validated);
        $centerService->load('service:id,name');

        return response()->json([
            'message' => 'Service created successfully.',
            'service' => $this->formatCenterService($centerService),
        ], 201);
    }

    public function show(Request $request, CenterService $service): JsonResponse
    {
        $center = $this->resolveCenter($request);

        abort_unless($service->center_id === $center->id, 404);

        $service->load('service:id,name');

        return response()->json([
            'service' => $this->formatCenterService($service),
        ]);
    }

    public function update(Request $request, CenterService $service): JsonResponse
    {
        $center = $this->resolveCenter($request);

        abort_unless($service->center_id === $center->id, 404);

        $validated = $request->validate([
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id'),
                Rule::unique('center_services', 'service_id')
                    ->ignore($service->id)
                    ->where(fn ($query) => $query->where('center_id', $center->id)),
            ],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $service->update($validated);
        $service->load('service:id,name');

        return response()->json([
            'message' => 'Service updated successfully.',
            'service' => $this->formatCenterService($service),
        ]);
    }

    public function destroy(Request $request, CenterService $service): JsonResponse
    {
        $center = $this->resolveCenter($request);

        abort_unless($service->center_id === $center->id, 404);

        $service->delete();

        return response()->json([
            'message' => 'Service deleted successfully.',
        ]);
    }

    protected function resolveCenter(Request $request): Center
    {
        $center = $request->user()?->center;

        abort_unless($center, 403, 'Center profile not found.');

        return $center;
    }

    protected function formatCenterService(CenterService $centerService): array
    {
        return [
            'id' => $centerService->id,
            'service_id' => $centerService->service_id,
            'name' => $centerService->service?->name ?? 'خدمة طبية',
            'description' => $centerService->description,
            'price' => $centerService->price,
            'price_label' => $centerService->price !== null
                ? ((string) round((float) $centerService->price)).' دج'
                : 'السعر غير محدد',
            'duration_minutes' => $centerService->duration_minutes,
            'duration_label' => $centerService->duration_minutes ? $centerService->duration_minutes.' دقيقة' : 'المدة غير محددة',
            'is_active' => $centerService->is_active,
            'status_label' => $centerService->is_active ? 'نشطة' : 'موقوفة',
            'created_at' => $centerService->created_at?->toDateTimeString(),
            'updated_at' => $centerService->updated_at?->toDateTimeString(),
        ];
    }
}
