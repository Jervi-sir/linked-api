<?php

use App\Http\Controllers\Api\Doctor\AppointmentController;
use App\Http\Controllers\Api\Doctor\HomeController;
use App\Http\Controllers\Api\Doctor\PatientController;
use App\Http\Controllers\Api\Doctor\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('doctor')->group(function (): void {
    Route::get('appointments', [AppointmentController::class, 'index']);
    Route::patch('appointments/{booking}', [AppointmentController::class, 'update']);
    Route::post('appointments/{booking}/suggest-time', [AppointmentController::class, 'suggestTime']);
    Route::get('home', HomeController::class);
    Route::get('patients', PatientController::class);
    Route::get('patients/{patient}', [PatientController::class, 'show']);
    Route::get('profile', [ProfileController::class, 'show']);
    Route::patch('profile', [ProfileController::class, 'updateProfile']);
    Route::put('profile/schedule', [ProfileController::class, 'updateSchedule']);
});
