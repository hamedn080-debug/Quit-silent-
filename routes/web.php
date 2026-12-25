<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\PulseController;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('/', HomeController::class)->middleware('role:employee,team_manager,hr_manager,data_manager,analyst');

    Route::middleware('role:employee')->group(function (): void {
        Route::get('consent', [ConsentController::class, 'show']);
        Route::post('consent', [ConsentController::class, 'store']);
        Route::get('pulse', [PulseController::class, 'show']);
        Route::post('pulse', [PulseController::class, 'store']);
        Route::get('survey', [SurveyController::class, 'show']);
        Route::post('survey', [SurveyController::class, 'store']);
        Route::get('privacy', [PrivacyController::class, 'show']);
        Route::post('withdraw', [PrivacyController::class, 'withdraw']);
    });
});
