<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomDetailController extends Controller
{
    public function show(Request $request, ?string $roomParam = null): View
    {
        $roomId = filter_var($request->query('id'), FILTER_VALIDATE_INT) ?: null;
        $tier = trim((string) $request->query('tier', ''));
        $address = trim((string) $request->query('address', ''));
        $province = trim((string) $request->query('province', ''));

        $baseQuery = DB::table('rooms as r')
            ->leftJoin('roomprices as p', function ($join): void {
                $join->on('p.Address', '=', 'r.Address')->on('p.RoomTier', '=', 'r.RoomTier');
            })
            ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
            ->select([
                'r.Id', 'r.RoomNumber', 'r.RoomType', 'r.RoomTier', 'r.Address',
                'r.Location', 'r.HasBalcony', 'r.Status', 'r.CompletedBookingCount',
                'p.PricePerNight', 'p.DiscountPercent',
                'br.BranchName', 'br.Phone as BranchPhone',
            ])
            ->selectRaw("TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) AS Province");

        $room = null;
        if ($roomId && $roomId > 0) {
            $room = (clone $baseQuery)->where('r.Id', $roomId)->first();
        } elseif ($roomParam !== null && $roomParam !== '') {
            $room = (clone $baseQuery)->where('r.RoomNumber', $roomParam)->first();
            if (!$room && ctype_digit($roomParam)) {
                $room = (clone $baseQuery)->where('r.Id', (int) $roomParam)->first();
            }
        } elseif ($tier !== '') {
            $q = (clone $baseQuery)->where('r.RoomTier', $tier)->where('r.Status', 'Available');
            if ($address !== '') {
                $q->where('r.Address', $address);
            } elseif ($province !== '') {
                $q->whereRaw("TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) = ?", [$province]);
            }
            $room = $q->orderByDesc('r.CompletedBookingCount')->first();
        }

        abort_if(!$room, 404, 'Không tìm thấy thông tin phòng.');

        $rawImages = DB::table('roomimages')
            ->where('Address', $room->Address)
            ->where('RoomTier', $room->RoomTier)
            ->orderByDesc('IsPrimary')
            ->orderBy('SortOrder')
            ->orderBy('Id')
            ->pluck('ImagePath')
            ->all();

        $fallbacks = ['assets/images/aurelia/room.webp', 'assets/images/aurelia/suite.webp', 'assets/images/aurelia/villa.webp'];
        $images = [];
        foreach ($rawImages as $p) {
            $p = ltrim((string) $p, '/');
            if ($p !== '' && !in_array($p, $images, true)) {
                $images[] = $p;
            }
        }
        foreach ($fallbacks as $fb) {
            if (count($images) >= 3) break;
            $images[] = $fb;
        }

        $services = DB::table('services as s')
            ->leftJoin('serviceprices as sp', function ($join) use ($room): void {
                $join->on('sp.ServiceId', '=', 's.Id')->where('sp.Address', '=', $room->Address);
            })
            ->select(['s.Id', 's.ServiceName', 's.Description'])
            ->selectRaw('COALESCE(sp.Price, s.Price) AS EffectivePrice')
            ->orderBy('s.Id')
            ->get();

        $reviews = DB::table('reviews as rv')
            ->leftJoin('users as u', 'u.Username', '=', 'rv.Username')
            ->where('rv.RoomNumber', $room->RoomNumber)
            ->orderByDesc('rv.CreatedAt')
            ->orderByDesc('rv.Id')
            ->select(['rv.Rating', 'rv.Comment', 'rv.CreatedAt', 'rv.Username', 'u.DisplayName'])
            ->limit(10)
            ->get();

        $relatedRooms = DB::table('rooms as r')
            ->leftJoin('roomprices as p', function ($join): void {
                $join->on('p.Address', '=', 'r.Address')->on('p.RoomTier', '=', 'r.RoomTier');
            })
            ->where('r.Address', $room->Address)
            ->where('r.Id', '<>', $room->Id)
            ->where('r.Status', 'Available')
            ->select(['r.Id', 'r.RoomNumber', 'r.RoomTier', 'r.RoomType', 'p.PricePerNight', 'p.DiscountPercent'])
            ->selectRaw("(SELECT i.ImagePath FROM roomimages i WHERE i.Address = r.Address AND i.RoomTier = r.RoomTier AND i.IsPrimary = 1 ORDER BY i.SortOrder, i.Id LIMIT 1) AS ImagePath")
            ->limit(4)
            ->get();

        $basePrice = (float) ($room->PricePerNight ?? 0);
        $discount = max(0.0, min(100.0, (float) ($room->DiscountPercent ?? 0)));
        $nightPrice = round($basePrice * (1 - $discount / 100), 0);

        $avgRating = $reviews->count() > 0 ? round((float) $reviews->avg('Rating'), 1) : 4.8;
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $inThreeDays = date('Y-m-d', strtotime('+3 days'));

        return view('client.rooms.show', [
            'room' => $room,
            'images' => $images,
            'services' => $services,
            'reviews' => $reviews,
            'relatedRooms' => $relatedRooms,
            'basePrice' => $basePrice,
            'discount' => $discount,
            'nightPrice' => $nightPrice,
            'avgRating' => $avgRating,
            'checkIn' => trim((string) $request->query('check_in', $tomorrow)) ?: $tomorrow,
            'checkOut' => trim((string) $request->query('check_out', $inThreeDays)) ?: $inThreeDays,
        ]);
    }

    public function book(Request $request): RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,Id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:254'],
            'contact_phone' => ['required', 'string', 'max:32'],
            'service_guests' => ['nullable', 'integer', 'min:1', 'max:6'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,Id'],
        ]);

        $room = DB::table('rooms')->where('Id', $data['room_id'])->first();
        if (!$room || $room->Status !== 'Available') {
            return back()->withErrors(['room_id' => 'Phòng hiện không khả dụng để đặt.'])->withInput();
        }

        $priceRow = DB::table('roomprices')
            ->where('Address', $room->Address)
            ->where('RoomTier', $room->RoomTier)
            ->first();
        if (!$priceRow || (float) $priceRow->PricePerNight <= 0) {
            return back()->withErrors(['room_id' => 'Phòng chưa được cấu hình giá.'])->withInput();
        }

        // Check date conflict (Confirmed not checked-out OR active Pending within 1h)
        $hasConflict = DB::table('bookings as b')
            ->where('b.RoomId', $room->Id)
            ->where('b.CheckInDate', '<', $data['check_out'])
            ->where('b.CheckOutDate', '>', $data['check_in'])
            ->where(function ($active): void {
                $active->where(function ($confirmed): void {
                    $confirmed->where('b.BookingStatus', 'Confirmed')
                        ->whereNotExists(function ($out): void {
                            $out->selectRaw('1')
                                ->from('staff_booking_operations as ops')
                                ->whereColumn('ops.BookingId', 'b.Id')
                                ->whereNotNull('ops.CheckedOutAt');
                        });
                })->orWhere(function ($pending): void {
                    $pending->where('b.BookingStatus', 'Pending')
                        ->whereRaw('b.BookedAt > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
                });
            })
            ->exists();

        if ($hasConflict) {
            return back()->withErrors(['check_in' => 'Phòng đã có khách đặt trong khoảng ngày bạn chọn. Vui lòng chọn ngày khác.'])->withInput();
        }

        $checkIn = new DateTimeImmutable($data['check_in']);
        $checkOut = new DateTimeImmutable($data['check_out']);
        $nights = max(1, (int) $checkIn->diff($checkOut)->format('%a'));
        $discount = max(0.0, min(100.0, (float) $priceRow->DiscountPercent));
        $nightPrice = round((float) $priceRow->PricePerNight * (1 - $discount / 100), 0);
        $roomTotal = $nightPrice * $nights;

        $serviceIds = array_values(array_unique(array_map('intval', $data['service_ids'] ?? [])));
        $serviceGuests = (int) ($data['service_guests'] ?? 1);
        $selectedServices = [];
        $servicesTotal = 0.0;

        if ($serviceIds) {
            $svcRows = DB::table('services as s')
                ->leftJoin('serviceprices as sp', function ($join) use ($room): void {
                    $join->on('sp.ServiceId', '=', 's.Id')->where('sp.Address', '=', $room->Address);
                })
                ->whereIn('s.Id', $serviceIds)
                ->select(['s.Id', 's.ServiceName'])
                ->selectRaw('COALESCE(sp.Price, s.Price) AS EffectivePrice')
                ->get();

            foreach ($svcRows as $svc) {
                $unit = (float) $svc->EffectivePrice;
                $servicesTotal += $unit * $serviceGuests * $nights;
                $selectedServices[] = [
                    'ServiceId' => (int) $svc->Id,
                    'ServiceName' => $svc->ServiceName,
                    'PricePerPersonPerNight' => $unit,
                    'GuestCount' => $serviceGuests,
                ];
            }
        }

        $grandTotal = $roomTotal + $servicesTotal;
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        // Atomic lock + conflict check inside transaction to prevent double-booking race condition
        $bookingId = DB::transaction(static function () use ($userId, $data, $room, $grandTotal, $selectedServices): int {
            $lockedRoom = DB::table('rooms')->where('Id', $room->Id)->lockForUpdate()->first();
            if (!$lockedRoom || $lockedRoom->Status !== 'Available') {
                return -1;
            }
            $conflict = DB::table('bookings as b')
                ->where('b.RoomId', $room->Id)
                ->where('b.CheckInDate', '<', $data['check_out'])
                ->where('b.CheckOutDate', '>', $data['check_in'])
                ->where(function ($active): void {
                    $active->where(function ($confirmed): void {
                        $confirmed->where('b.BookingStatus', 'Confirmed')
                            ->whereNotExists(function ($out): void {
                                $out->selectRaw('1')
                                    ->from('staff_booking_operations as ops')
                                    ->whereColumn('ops.BookingId', 'b.Id')
                                    ->whereNotNull('ops.CheckedOutAt');
                            });
                    })->orWhere(function ($pending): void {
                        $pending->where('b.BookingStatus', 'Pending')
                            ->whereRaw('b.BookedAt > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
                    });
                })
                ->exists();
            if ($conflict) {
                return 0;
            }

            $id = (int) DB::table('bookings')->insertGetId([
                'UserId' => $userId,
                'ContactName' => trim($data['contact_name']),
                'RoomId' => $room->Id,
                'ContactEmail' => trim($data['contact_email']),
                'ContactPhone' => trim($data['contact_phone']),
                'CheckInDate' => $data['check_in'],
                'CheckOutDate' => $data['check_out'],
                'TotalAmount' => $grandTotal,
                'BookingStatus' => 'Pending',
                'PaymentStatus' => 'Unpaid',
                'BookedAt' => now(),
            ]);

            foreach ($selectedServices as $svc) {
                DB::table('bookingservices')->insert(['BookingId' => $id] + $svc);
            }
            return $id;
        });

        if ($bookingId === -1) {
            return back()->withErrors(['room_id' => 'Phòng hiện không khả dụng để đặt.'])->withInput();
        }
        if ($bookingId === 0) {
            return back()->withErrors(['check_in' => 'Phòng vừa được khách khác đặt trong khoảng ngày này. Vui lòng chọn ngày khác.'])->withInput();
        }

        if ($userId) {
            return redirect()->route('bookings.invoice', ['booking' => $bookingId]);
        }

        return redirect()->route('login')->with(
            'status',
            "Đặt phòng thành công! Mã đơn của bạn là #{$bookingId}. Vui lòng đăng nhập (hoặc liên hệ quầy lễ tân) để xem hoá đơn & mã VietQR."
        );
    }
}
