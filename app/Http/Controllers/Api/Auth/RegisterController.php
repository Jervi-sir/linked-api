<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['nullable', Rule::in(['patient', 'doctor', 'center'])],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'medical_notes' => ['nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $role = $validated['role'] ?? 'patient';

        $user = DB::transaction(function () use ($role, $validated): User {
            $user = User::query()->create([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'password_plaintext' => $validated['password'],
                'role' => $role,
                'is_active' => true,
            ]);

            if ($role === 'doctor') {
                Doctor::query()->create([
                    'user_id' => $user->id,
                    'phone_public' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'city' => $validated['city'] ?? null,
                ]);

                return $user;
            }

            if ($role === 'center') {
                Center::query()->create([
                    'user_id' => $user->id,
                    'name' => $validated['full_name'],
                    'phone_public' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'city' => $validated['city'] ?? null,
                ]);

                return $user;
            }

            Patient::query()->create([
                'user_id' => $user->id,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'medical_notes' => $validated['medical_notes'] ?? null,
            ]);

            return $user;
        });

        $user->load(['patient', 'doctor.schedules', 'center.centerServices', 'center.timeSlots']);

        $token = $user->createToken($validated['device_name'] ?? $request->userAgent() ?? 'api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->toFormattedArray(),
        ], 201);
    }
}
