<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for room province filtering and availability checks
 * (including the 1-hour pending booking hold window).
 */
class RoomAvailabilityService
{
    public const PENDING_HOLD_HOURS = 1;

    public function applyProvinceFilter(Builder $query, string $province, string $addressColumn = 'rooms.Address'): Builder
    {
        $clean = trim($province);
        if ($clean === '') {
            return $query;
        }

        if (!in_array($addressColumn, ['rooms.Address', 'r.Address', 'Address'], true)) {
            throw new \InvalidArgumentException('Unsupported address column.');
        }

        return $query->whereRaw("TRIM(SUBSTRING_INDEX({$addressColumn}, ',', -1)) = ?", [$clean]);
    }

    public function applyAvailableDatesFilter(
        Builder $query,
        string $checkIn,
        string $checkOut,
        string $roomIdColumn = 'rooms.Id'
    ): Builder {
        return $query->whereNotExists(function (Builder $sub) use ($checkIn, $checkOut, $roomIdColumn): void {
            $sub->select(DB::raw('1'))
                ->from('bookings')
                ->whereColumn('bookings.RoomId', $roomIdColumn)
                ->where('bookings.BookingStatus', '<>', 'Cancelled')
                ->where('bookings.CheckInDate', '<', $checkOut)
                ->where('bookings.CheckOutDate', '>', $checkIn)
                ->whereNotExists(function (Builder $out) use ($roomIdColumn): void {
                    $out->selectRaw('1')
                        ->from('staff_booking_operations as ops')
                        ->whereColumn('ops.BookingId', 'bookings.Id')
                        ->whereNotNull('ops.CheckedOutAt');
                })
                ->where(function (Builder $hold): void {
                    $hold->where('bookings.BookingStatus', '<>', 'Pending')
                        ->orWhere('bookings.PaymentStatus', 'Paid')
                        ->orWhereRaw('bookings.BookedAt > DATE_SUB(NOW(), INTERVAL ' . self::PENDING_HOLD_HOURS . ' HOUR)');
                });
        });
    }

    public function hasConflict(int $roomId, string $checkIn, string $checkOut, ?int $excludeBookingId = null): bool
    {
        $query = DB::table('bookings')
            ->where('RoomId', $roomId)
            ->where('BookingStatus', '<>', 'Cancelled')
            ->where('CheckInDate', '<', $checkOut)
            ->where('CheckOutDate', '>', $checkIn)
            ->whereNotExists(function (Builder $out): void {
                $out->selectRaw('1')
                    ->from('staff_booking_operations as ops')
                    ->whereColumn('ops.BookingId', 'bookings.Id')
                    ->whereNotNull('ops.CheckedOutAt');
            })
            ->where(function (Builder $hold): void {
                $hold->where('BookingStatus', '<>', 'Pending')
                    ->orWhere('PaymentStatus', 'Paid')
                    ->orWhereRaw('BookedAt > DATE_SUB(NOW(), INTERVAL ' . self::PENDING_HOLD_HOURS . ' HOUR)');
            });

        if ($excludeBookingId !== null) {
            $query->where('Id', '<>', $excludeBookingId);
        }

        return $query->exists();
    }
}
