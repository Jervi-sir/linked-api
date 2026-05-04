<?php

use App\Http\Controllers\Api\Center\BookingController;
use App\Http\Controllers\Api\Center\HomeController;
use App\Http\Controllers\Api\Center\ProfileController;
use App\Http\Controllers\Api\Center\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('center')->group(function (): void {
    Route::get('bookings', [BookingController::class, 'index']);
    Route::patch('bookings/{booking}', [BookingController::class, 'update']);
    Route::get('home', HomeController::class);
    Route::get('profile', [ProfileController::class, 'show']);
    Route::patch('profile/basic', [ProfileController::class, 'updateBasic']);
    Route::patch('profile/location', [ProfileController::class, 'updateLocation']);
    Route::put('profile/schedule', [ProfileController::class, 'updateSchedule']);
    Route::get('services', [ServiceController::class, 'index']);
    Route::post('services', [ServiceController::class, 'store']);
    Route::get('services/{service}', [ServiceController::class, 'show']);
    Route::put('services/{service}', [ServiceController::class, 'update']);
    Route::delete('services/{service}', [ServiceController::class, 'destroy']);
});
