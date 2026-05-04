<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:255'],
            'medical_notes' => ['required', 'string'],
        ]);

        $user = $request->user()->loadMissing('patient');

        abort_unless($user->role === 'patient' && $user->patient, 403);

        $user->patient->update($validated);
        $user->load('patient');

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح',
            'user' => $user->toFormattedArray(),
        ]);
    }
}
