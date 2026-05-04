<?php

use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CenterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::post('auth/login', [LoginController::class, 'store'])->name('auth.login.store');
    Route::post('auth/register', [RegisterController::class, 'store'])->name('auth.register.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('doctors/{doctor}', [DoctorController::class, 'show'])->name('doctors.show');
    Route::get('doctors/{doctor}/edit', [DoctorController::class, 'edit'])->name('doctors.edit');
    Route::patch('doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
    Route::patch('doctors/{doctor}/approve', [DoctorController::class, 'approve'])->name('doctors.approve');
    Route::patch('doctors/{doctor}/reject', [DoctorController::class, 'reject'])->name('doctors.reject');

    Route::get('centers', [CenterController::class, 'index'])->name('centers.index');
    Route::get('centers/{center}', [CenterController::class, 'show'])->name('centers.show');
    Route::get('centers/{center}/edit', [CenterController::class, 'edit'])->name('centers.edit');
    Route::patch('centers/{center}', [CenterController::class, 'update'])->name('centers.update');
    Route::patch('centers/{center}/approve', [CenterController::class, 'approve'])->name('centers.approve');
    Route::patch('centers/{center}/reject', [CenterController::class, 'reject'])->name('centers.reject');

    Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
});

require __DIR__.'/settings.php';
