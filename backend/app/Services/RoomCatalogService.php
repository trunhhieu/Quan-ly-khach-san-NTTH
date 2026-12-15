<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Database\Eloquent\Collection;

class RoomCatalogService
{
    public function availableRooms(): Collection
    {
        return Room::query()
            ->where('Status', 'Available')
            ->orderBy('RoomNumber')
            ->get();
    }

    public function search(array $filters): Collection
    {
        $query = Room::query()->where('Status', 'Available');

        if (!empty($filters['room_size'])) {
            $query->where('RoomType', $filters['room_size']);
        }
        if (!empty($filters['floor'])) {
            $query->where('RoomNumber', 'like', $filters['floor'] . '%');
        }
        if (!empty($filters['balcony'])) {
            $query->where('HasBalcony', true);
        }
        if (!empty($filters['province'])) {
            $query->whereRaw("TRIM(SUBSTRING_INDEX(Address, ',', -1)) = ?", [$filters['province']]);
        }
        if (!empty($filters['discount'])) {
            $query->whereRaw('EXISTS (SELECT 1 FROM RoomPrices rp WHERE rp.Address = Rooms.Address AND rp.RoomTier = Rooms.RoomTier AND rp.DiscountPercent > 0)');
        }
        if (!empty($filters['check_in']) && !empty($filters['check_out'])) {
            $query->whereNotExists(function ($bookings) use ($filters): void {
                $bookings->selectRaw('1')
                    ->from('bookings')
                    ->whereColumn('bookings.RoomId', 'Rooms.Id')
                    ->where('bookings.CheckInDate', '<', $filters['check_out'])
                    ->where('bookings.CheckOutDate', '>', $filters['check_in'])
                    ->where(function ($active): void {
                        $active->where(function ($confirmed): void {
                            $confirmed->where('bookings.BookingStatus', 'Confirmed')
                                ->whereNotExists(function ($checkedOut): void {
                                    $checkedOut->selectRaw('1')
                                        ->from('staff_booking_operations as active_ops')
                                        ->whereColumn('active_ops.BookingId', 'bookings.Id')
                                        ->whereNotNull('active_ops.CheckedOutAt');
                                });
                        })->orWhere(function ($pending): void {
                            $pending->where('bookings.BookingStatus', 'Pending')
                                ->whereRaw('bookings.BookedAt > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
                        });
                    });
            });
        }

        return $query->orderBy('RoomNumber')->get();
    }

    public function find(string $roomNumber): ?Room
    {
        return Room::query()->where('RoomNumber', $roomNumber)->first();
    }
}
