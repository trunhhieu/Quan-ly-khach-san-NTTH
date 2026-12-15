<?php

use App\Http\Controllers\Admin\AdminDataController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BannerPageController;
use App\Http\Controllers\Admin\BannerManagementController;
use App\Http\Controllers\Admin\ModuleDataController;
use App\Http\Controllers\Admin\ReportDataController;
use App\Http\Controllers\Admin\OverviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
    Route::get('/dashboard.html', DashboardController::class)->name('dashboard');
    Route::get('/banners.html', BannerPageController::class)->name('banners');
    Route::get('/api/banners', [BannerManagementController::class, 'index'])->name('api.banners.index');
    Route::get('/api/modules', ModuleDataController::class)->name('api.modules');
    Route::post('/api/bookings', [AdminDataController::class, 'storeBooking'])->name('api.bookings.store');
    Route::post('/api/rooms', [AdminDataController::class, 'storeRoom'])->name('api.rooms.store');
    Route::post('/api/customers', [AdminDataController::class, 'storeCustomer'])->name('api.customers.store');
    Route::post('/api/employees', [AdminDataController::class, 'storeEmployee'])->name('api.employees.store');
    Route::post('/api/services', [AdminDataController::class, 'storeService'])->name('api.services.store');
    Route::patch('/api/pricing/{pricing}', [AdminDataController::class, 'updatePricing'])->name('api.pricing.update');
    Route::get('/api/reports', ReportDataController::class)->name('api.reports');
    Route::post('/api/banners', [BannerManagementController::class, 'store'])->name('api.banners.store');
    Route::patch('/api/banners/{banner}', [BannerManagementController::class, 'update'])->name('api.banners.update');
    Route::delete('/api/banners/{banner}', [BannerManagementController::class, 'destroy'])->name('api.banners.destroy');
    Route::get('/api/overview', OverviewController::class)->name('api.overview');
});