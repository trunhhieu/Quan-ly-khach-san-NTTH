<?php

use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\LogoutController;
use Illuminate\Support\Facades\Route;

Route::post('staff/logout.html', LogoutController::class)->name('staff.logout');

Route::prefix('staff')->name('staff.')->middleware('staff')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard.html', DashboardController::class)->name('dashboard.html');
});
