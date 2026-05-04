<?php

use App\Http\Controllers\Api\Patient\BookingController;
use App\Http\Controllers\Api\Patient\CenterController;
use App\Http\Controllers\Api\Patient\DoctorController;
use App\Http\Controllers\Api\Patient\HomeController;
use App\Http\Controllers\Api\Patient\ProfileController;
use App\Http\Controllers\Api\Patient\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('patient')->group(function (): void {
    Route::get('bookings', [BookingController::class, 'index']);
    Route::get('bookings/options', [BookingController::class, 'options']);
    Route::post('bookings', [BookingController::class, 'store']);
    Route::get('centers/{center}', CenterController::class);
    Route::get('doctors/{doctor}', DoctorController::class);
    Route::get('home', HomeController::class);
    Route::patch('profile', [ProfileController::class, 'update']);
    Route::get('search', SearchController::class);
    Route::delete('search/history/{searchHistory}', [SearchController::class, 'destroy']);
    Route::delete('search/history', [SearchController::class, 'clear']);
});
