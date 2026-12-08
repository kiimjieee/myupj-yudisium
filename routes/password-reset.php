<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/lupa-password', [ForgotPasswordController::class, 'requestForm'])
        ->name('password.request');
    Route::post('/lupa-password', [ForgotPasswordController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'resetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});
