<?php

use App\Http\Controllers\Staff\AuthController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\LogoutController;
use Illuminate\Support\Facades\Route;

Route::get('staff/login', [AuthController::class, 'showLogin'])->name('staff.login');
Route::get('admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('staff/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('staff.login.submit');
Route::post('staff/logout.html', LogoutController::class)->name('staff.logout');

Route::prefix('staff')->name('staff.')->middleware('staff')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard.html', DashboardController::class)->name('dashboard.html');
});
