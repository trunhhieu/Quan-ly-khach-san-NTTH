<?php

use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\AuthPageController;
use App\Http\Controllers\Client\BookingLookupController;
use App\Http\Controllers\Client\InvoiceController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\RoomDetailController;
use App\Http\Controllers\Client\LogoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/home.html', [PageController::class, 'home'])->name('pages.home');
Route::get('/rooms.html', [PageController::class, 'rooms'])->name('pages.rooms');
Route::get('/room-detail.html', [RoomDetailController::class, 'show'])->name('pages.room-detail');
Route::match(['GET', 'POST'], '/booking.html', [PageController::class, 'booking'])->name('pages.booking');
Route::get('/my-bookings.html', [AccountController::class, 'myBookings'])->name('pages.my-bookings');
Route::get('/profile.html', [AccountController::class, 'profile'])->name('pages.profile');
Route::get('/change-password.html', [AccountController::class, 'changePassword'])->name('pages.change-password');
Route::get('/services.html', [PageController::class, 'services'])->name('pages.services');
Route::get('/policies.html', [PageController::class, 'policies'])->name('pages.policies');
Route::get('/support.html', [PageController::class, 'support'])->name('pages.support');
Route::get('/rooms', [PageController::class, 'rooms'])->name('rooms.index');
Route::get('/room-detail', [RoomDetailController::class, 'show'])->name('rooms.detail-page');
Route::get('/rooms/{room}', [RoomDetailController::class, 'show'])->name('rooms.show');
Route::post('/rooms/book', [RoomDetailController::class, 'book'])->name('rooms.book');
Route::get('/booking', [PageController::class, 'booking'])->name('booking.create');
Route::get('/my-bookings', [AccountController::class, 'myBookings'])->name('bookings.index');
Route::post('/my-bookings/{booking}/cancel', [AccountController::class, 'cancelBooking'])->whereNumber('booking')->name('bookings.cancel');
Route::post('/my-bookings/{booking}/review', [AccountController::class, 'saveReview'])->whereNumber('booking')->name('bookings.review');
Route::get('/bookings/{booking}/invoice', InvoiceController::class)->whereNumber('booking')->name('bookings.invoice');
Route::get('/lookup', BookingLookupController::class)->middleware('throttle:30,1')->name('bookings.lookup');
Route::get('/lookup.html', BookingLookupController::class)->middleware('throttle:30,1')->name('bookings.lookup.html');
Route::get('/login', [AuthPageController::class, 'login'])->name('login');
Route::get('/login.html', [AuthPageController::class, 'login'])->name('login.html');
Route::get('/register', [AuthPageController::class, 'register'])->name('register');
Route::get('/register.html', [AuthPageController::class, 'register'])->name('register.html');
Route::get('/profile', [AccountController::class, 'profile'])->name('profile.show');
Route::post('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
Route::get('/change-password', [AccountController::class, 'changePassword'])->name('profile.password');
Route::post('/change-password', [AccountController::class, 'updatePassword'])->name('profile.password.update');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/policies', [PageController::class, 'policies'])->name('policies');
Route::get('/support', [PageController::class, 'support'])->name('support');
Route::view('/design-system', 'client.design-system')->name('design-system');
Route::post('/logout', LogoutController::class)->name('logout');
// Keeps standalone frontend HTML copies usable while the live headers use POST.
Route::get('/logout.html', LogoutController::class)->name('logout.html');

require __DIR__ . '/staff.php';
require __DIR__ . '/admin.php';
