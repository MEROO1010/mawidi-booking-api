<?php

use App\Http\Controllers\Api\Admin\AdminAppointmentController;
use App\Http\Controllers\Api\Admin\AdminBranchController;
use App\Http\Controllers\Api\Admin\AdminProviderController;
use App\Http\Controllers\Api\Admin\AdminServiceController;
use App\Http\Controllers\Api\Admin\AdminStatsController;
use App\Http\Controllers\Api\Admin\AdminTimeOffController;
use App\Http\Controllers\Api\Admin\AdminWorkingHourController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\ProviderAppointmentController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mawidi Booking API
|--------------------------------------------------------------------------
| Public browsing, customer booking, provider schedule, and admin
| management. Authenticated routes use Laravel Sanctum bearer tokens.
*/

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public catalogue
Route::get('/branches', [BranchController::class, 'index']);
Route::get('/branches/{branch}', [BranchController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{service}', [ServiceController::class, 'show']);
Route::get('/providers', [ProviderController::class, 'index']);
Route::get('/providers/{provider}', [ProviderController::class, 'show']);
Route::get('/providers/{provider}/availability', [ProviderController::class, 'availability']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Customer booking
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::get('/my-appointments', [AppointmentController::class, 'myAppointments']);
    Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);
    Route::patch('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule']);

    // Provider schedule
    Route::middleware('role:provider')->group(function () {
        Route::get('/provider/appointments', [ProviderAppointmentController::class, 'index']);
    });

    // Admin management
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::apiResource('branches', AdminBranchController::class);
        Route::apiResource('services', AdminServiceController::class);
        Route::apiResource('providers', AdminProviderController::class);
        Route::apiResource('working-hours', AdminWorkingHourController::class)
            ->parameters(['working-hours' => 'workingHour']);
        Route::apiResource('time-offs', AdminTimeOffController::class)
            ->parameters(['time-offs' => 'timeOff']);

        Route::get('/appointments', [AdminAppointmentController::class, 'index']);
        Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus']);
        Route::get('/stats', [AdminStatsController::class, 'index']);
    });
});
