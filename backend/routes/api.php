<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceLogController;
use App\Http\Controllers\ServiceReminderController;
use Illuminate\Support\Facades\Route;


// Hanya login yang dapat diakses tanpa token.
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('service-logs', ServiceLogController::class);

    Route::get('/service-reminders', [ServiceReminderController::class, 'index']);
    Route::post('/service-reminders', [ServiceReminderController::class, 'store']);
    Route::patch('/service-reminders/{id}/selesai', [ServiceReminderController::class, 'selesai']);
});
