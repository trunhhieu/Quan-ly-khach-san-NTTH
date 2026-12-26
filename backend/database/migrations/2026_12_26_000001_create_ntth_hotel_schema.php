<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline Laravel migration mirroring backend/database/sql/schema.sql (16 tables).
 * Safe to run against an existing database (skips tables that already exist).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table): void {
                $table->string('Address', 255)->primary();
                $table->string('BranchName', 150)->nullable();
                $table->string('Phone', 32)->nullable();
                $table->dateTime('CreatedAt')->useCurrent();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('Username', 50)->unique();
                $table->string('DisplayName', 100)->nullable();
                $table->string('Email', 255)->unique();
                $table->string('Phone', 32)->nullable();
                $table->string('AvatarPath', 255)->nullable();
                $table->string('PasswordHash', 255);
                $table->boolean('EmailVerified')->default(false);
                $table->dateTime('CreatedAt')->useCurrent();
            });
        }

        if (!Schema::hasTable('emailverifications')) {
            Schema::create('emailverifications', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->integer('UserId');
                $table->string('OTP', 16);
                $table->dateTime('ExpiresAt');
                $table->dateTime('CreatedAt')->useCurrent();
                $table->index('UserId', 'idx_emailverifications_user');
                $table->foreign('UserId', 'fk_emailverifications_user')->references('Id')->on('users')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('EmployeeCode', 20)->unique();
                $table->string('Username', 50)->unique();
                $table->string('FullName', 150)->nullable();
                $table->string('Email', 254)->nullable();
                $table->string('Phone', 32)->nullable();
                $table->enum('Position', ['Nhân viên', 'Admin'])->default('Nhân viên');
                $table->string('WorkAddress', 255)->nullable();
                $table->enum('Status', ['Active', 'Inactive'])->default('Active');
                $table->string('PasswordHash', 255);
                $table->dateTime('CreatedAt')->useCurrent();
                $table->foreign('WorkAddress', 'fk_employees_branch')->references('Address')->on('branches')->onUpdate('cascade')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('RoomNumber', 20)->unique();
                $table->enum('RoomType', ['Small', 'Large'])->default('Small');
                $table->enum('RoomTier', ['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng'])->nullable();
                $table->string('Address', 255);
                $table->string('Location', 100)->nullable();
                $table->boolean('HasBalcony')->default(false);
                $table->enum('Status', ['Available', 'Maintenance', 'Inactive'])->default('Available');
                $table->unsignedInteger('CompletedBookingCount')->default(0);
                $table->index(['Address', 'RoomTier'], 'idx_rooms_address_tier');
                $table->foreign('Address', 'fk_rooms_branch')->references('Address')->on('branches')->onUpdate('cascade');
            });
        }

        if (!Schema::hasTable('roomprices')) {
            Schema::create('roomprices', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('Address', 255);
                $table->enum('RoomTier', ['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng']);
                $table->decimal('PricePerNight', 12, 2)->default(0);
                $table->decimal('DiscountPercent', 5, 2)->default(0);
                $table->unique(['Address', 'RoomTier'], 'uq_roomprices_address_tier');
                $table->foreign('Address', 'fk_roomprices_branch')->references('Address')->on('branches')->onUpdate('cascade')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('roomimages')) {
            Schema::create('roomimages', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('Address', 255);
                $table->enum('RoomTier', ['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng']);
                $table->string('ImagePath', 255);
                $table->boolean('IsPrimary')->default(false);
                $table->integer('SortOrder')->default(0);
                $table->index(['Address', 'RoomTier'], 'idx_roomimages_address_tier');
                $table->foreign('Address', 'fk_roomimages_branch')->references('Address')->on('branches')->onUpdate('cascade')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('ServiceName', 100)->unique();
                $table->string('Description', 255)->nullable();
                $table->decimal('Price', 12, 2)->default(0);
            });
        }

        if (!Schema::hasTable('serviceprices')) {
            Schema::create('serviceprices', function (Blueprint $table): void {
                $table->string('Address', 255);
                $table->integer('ServiceId');
                $table->decimal('Price', 12, 2);
                $table->primary(['Address', 'ServiceId']);
                $table->foreign('Address', 'fk_serviceprices_branch')->references('Address')->on('branches')->onUpdate('cascade')->onDelete('cascade');
                $table->foreign('ServiceId', 'fk_serviceprices_service')->references('Id')->on('services')->onUpdate('cascade')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->integer('UserId')->nullable();
                $table->string('ContactName', 150)->nullable();
                $table->integer('RoomId');
                $table->string('ContactEmail', 254)->nullable();
                $table->string('ContactPhone', 32)->nullable();
                $table->date('CheckInDate');
                $table->date('CheckOutDate');
                $table->decimal('TotalAmount', 12, 2)->default(0);
                $table->enum('BookingStatus', ['Pending', 'Confirmed', 'Cancelled'])->default('Pending');
                $table->enum('PaymentStatus', ['Unpaid', 'Paid'])->default('Unpaid');
                $table->dateTime('BookedAt')->useCurrent();
                $table->index(['RoomId', 'CheckInDate', 'CheckOutDate'], 'idx_bookings_room_dates');
                $table->index('UserId', 'idx_bookings_user');
                $table->foreign('UserId', 'fk_bookings_user')->references('Id')->on('users')->onDelete('set null');
                $table->foreign('RoomId', 'fk_bookings_room')->references('Id')->on('rooms');
            });
        }

        if (!Schema::hasTable('bookingservices')) {
            Schema::create('bookingservices', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->integer('BookingId');
                $table->integer('ServiceId');
                $table->string('ServiceName', 100);
                $table->decimal('PricePerPersonPerNight', 12, 2);
                $table->integer('GuestCount')->default(1);
                $table->unique(['BookingId', 'ServiceId'], 'uq_bookingservices_pair');
                $table->foreign('BookingId', 'fk_bookingservices_booking')->references('Id')->on('bookings')->onDelete('cascade');
                $table->foreign('ServiceId', 'fk_bookingservices_service')->references('Id')->on('services');
            });
        }

        if (!Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table): void {
                $table->integer('Id', true);
                $table->string('RoomNumber', 20);
                $table->string('Address', 255)->nullable();
                $table->string('Username', 50);
                $table->tinyInteger('Rating');
                $table->text('Comment');
                $table->dateTime('CreatedAt')->useCurrent();
                $table->index('RoomNumber', 'idx_reviews_room');
            });
        }

        if (!Schema::hasTable('banners')) {
            Schema::create('banners', function (Blueprint $table): void {
                $table->integer('id', true);
                $table->string('image', 255);
                $table->string('link', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }

        if (!Schema::hasTable('staff_booking_operations')) {
            Schema::create('staff_booking_operations', function (Blueprint $table): void {
                $table->unsignedBigInteger('BookingId')->primary();
                $table->string('GuestName', 100)->nullable();
                $table->unsignedBigInteger('CreatedBy')->nullable();
                $table->unsignedBigInteger('ConfirmedBy')->nullable();
                $table->dateTime('ConfirmedAt')->nullable();
                $table->unsignedBigInteger('CheckedInBy')->nullable();
                $table->dateTime('CheckedInAt')->nullable();
                $table->unsignedBigInteger('PaymentConfirmedBy')->nullable();
                $table->dateTime('PaymentConfirmedAt')->nullable();
                $table->unsignedBigInteger('CheckedOutBy')->nullable();
                $table->dateTime('CheckedOutAt')->nullable();
                $table->dateTime('CountedAt')->nullable();
                $table->unsignedBigInteger('CancelledBy')->nullable();
                $table->dateTime('CancelledAt')->nullable();
            });
        }

        if (!Schema::hasTable('staff_room_operations')) {
            Schema::create('staff_room_operations', function (Blueprint $table): void {
                $table->unsignedBigInteger('RoomId')->primary();
                $table->boolean('CleaningRequired')->default(false);
                $table->unsignedBigInteger('UpdatedBy')->nullable();
                $table->dateTime('UpdatedAt')->nullable();
            });
        }

        if (!Schema::hasTable('booking_review_links')) {
            Schema::create('booking_review_links', function (Blueprint $table): void {
                $table->unsignedBigInteger('BookingId')->primary();
                $table->unsignedBigInteger('ReviewId')->unique();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'booking_review_links',
            'staff_room_operations',
            'staff_booking_operations',
            'banners',
            'reviews',
            'bookingservices',
            'bookings',
            'serviceprices',
            'services',
            'roomimages',
            'roomprices',
            'rooms',
            'employees',
            'emailverifications',
            'users',
            'branches',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
