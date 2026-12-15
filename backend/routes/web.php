<?php

use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\LogoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/home.html', [PageController::class, 'home'])->name('pages.home');
Route::get('/rooms.html', [PageController::class, 'rooms'])->name('pages.rooms');
Route::get('/room-detail.html', [PageController::class, 'roomDetailPage'])->name('pages.room-detail');
Route::match(['GET', 'POST'], '/booking.html', [PageController::class, 'booking'])->name('pages.booking');
Route::get('/my-bookings.html', [PageController::class, 'myBookings'])->name('pages.my-bookings');
Route::get('/profile.html', [PageController::class, 'profile'])->name('pages.profile');
Route::get('/change-password.html', [PageController::class, 'changePassword'])->name('pages.change-password');
Route::get('/services.html', [PageController::class, 'services'])->name('pages.services');
Route::get('/policies.html', [PageController::class, 'policies'])->name('pages.policies');
Route::get('/support.html', [PageController::class, 'support'])->name('pages.support');
Route::get('/rooms', [PageController::class, 'rooms'])->name('rooms.index');
Route::get('/room-detail', [PageController::class, 'roomDetailPage'])->name('rooms.detail-page');
Route::get('/rooms/{room}', [PageController::class, 'roomDetail'])->name('rooms.show');
Route::get('/booking', [PageController::class, 'booking'])->name('booking.create');
Route::get('/my-bookings', [PageController::class, 'myBookings'])->name('bookings.index');
Route::get('/profile', [PageController::class, 'profile'])->name('profile.show');
Route::get('/change-password', [PageController::class, 'changePassword'])->name('profile.password');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/policies', [PageController::class, 'policies'])->name('policies');
Route::get('/support', [PageController::class, 'support'])->name('support');
Route::post('/logout', LogoutController::class)->name('logout');
// Keeps standalone frontend HTML copies usable while the live headers use POST.
Route::get('/logout.html', LogoutController::class)->name('logout.html');

require __DIR__ . '/staff.php';
require __DIR__ . '/admin.php';
