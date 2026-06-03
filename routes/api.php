<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/doctors', [DoctorController::class, 'index']);

    Route::middleware('admin')->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/admin/appointments', [AdminController::class, 'appointments']);
        Route::apiResource('/doctors', DoctorController::class)->except(['index', 'show']);
        Route::apiResource('/patients', PatientController::class)->except(['show']);
    });

    Route::middleware('patient')->prefix('patient')->group(function () {
        Route::get('/slots', [AppointmentController::class, 'slots']);
        Route::get('/appointments', [AppointmentController::class, 'myAppointments']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);
    });
});
