<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('api.health');
Route::get('/home', HomeController::class)->name('api.home');
Route::get('/rooms', [RoomController::class, 'index'])->name('api.rooms.index');
Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');
Route::post('/auth/register', [AuthController::class, 'register'])->name('api.auth.register');
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp'])->name('api.auth.verify-otp');
Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp'])->name('api.auth.resend-otp');
