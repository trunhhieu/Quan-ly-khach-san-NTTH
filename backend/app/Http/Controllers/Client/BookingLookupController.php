<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingLookupController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        $employeeId = isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : null;

        if (!$userId && !$employeeId) {
            return redirect()->route('login');
        }

        $codeInput = trim((string) $request->query('code', ''));
        $contactInput = trim((string) $request->query('contact', ''));

        $booking = null;
        $services = collect();
        $nights = 0;
        $servicesTotal = 0.0;
        $roomCharge = 0.0;
        $vietQrUrl = '';
        $error = '';
        $searched = $codeInput !== '' || $contactInput !== '';
        $activeStep = 0;

        if ($searched) {
            $bookingId = (int) preg_replace('/\D+/', '', $codeInput);
            if ($bookingId <= 0 || $contactInput === '') {
                $error = 'Vui lòng nhập cả mã đặt phòng (ví dụ: 1 hoặc #NTTH-1) và email hoặc số điện thoại đã dùng khi đặt.';
            } else {
                $rowQuery = DB::table('bookings as b')
                    ->join('rooms as r', 'r.Id', '=', 'b.RoomId')
                    ->leftJoin('users as u', 'u.Id', '=', 'b.UserId')
                    ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
                    ->leftJoin('staff_booking_operations as o', 'o.BookingId', '=', 'b.Id')
                    ->where('b.Id', $bookingId);

                if (!$employeeId && $userId) {
                    $rowQuery->where('b.UserId', $userId);
                }

                $row = $rowQuery->select([
                        'b.Id', 'b.ContactName', 'b.ContactEmail', 'b.ContactPhone',
                        'b.CheckInDate', 'b.CheckOutDate', 'b.TotalAmount',
                        'b.BookingStatus', 'b.PaymentStatus', 'b.BookedAt',
                        'r.RoomNumber', 'r.RoomType', 'r.RoomTier', 'r.Address',
                        'u.DisplayName', 'u.Username',
                        'br.BranchName', 'br.Phone as BranchPhone',
                        'o.ConfirmedAt', 'o.CheckedInAt', 'o.CheckedOutAt',
                    ])
                    ->first();

                $normalizedContact = mb_strtolower($contactInput);
                $digitsInput = preg_replace('/\D+/', '', $contactInput);

                $matchesEmail = $row && !empty($row->ContactEmail)
                    && mb_strtolower(trim((string) $row->ContactEmail)) === $normalizedContact;
                $matchesPhone = $row && !empty($row->ContactPhone) && $digitsInput !== ''
                    && preg_replace('/\D+/', '', (string) $row->ContactPhone) === $digitsInput;

                if (!$row || (!$matchesEmail && !$matchesPhone)) {
                    $error = 'Không tìm thấy đơn đặt phòng khớp với mã đơn và thông tin liên hệ đã nhập.';
                } else {
                    $booking = $row;
                    $checkIn = new DateTimeImmutable($row->CheckInDate);
                    $checkOut = new DateTimeImmutable($row->CheckOutDate);
                    $nights = max(1, (int) $checkIn->diff($checkOut)->format('%a'));

                    $services = DB::table('bookingservices')
                        ->where('BookingId', $bookingId)
                        ->select(['ServiceName', 'PricePerPersonPerNight', 'GuestCount'])
                        ->get();

                    foreach ($services as $svc) {
                        $svc->LineTotal = (float) $svc->PricePerPersonPerNight * (int) $svc->GuestCount * $nights;
                        $servicesTotal += $svc->LineTotal;
                    }
                    $roomCharge = max(0.0, (float) $row->TotalAmount - $servicesTotal);

                    if ($row->BookingStatus === 'Cancelled') {
                        $activeStep = -1;
                    } elseif (!empty($row->CheckedOutAt)) {
                        $activeStep = 4;
                    } elseif (!empty($row->CheckedInAt)) {
                        $activeStep = 3;
                    } elseif ($row->BookingStatus === 'Confirmed') {
                        $activeStep = 2;
                    } else {
                        $activeStep = 1;
                    }

                    if ($row->BookingStatus !== 'Cancelled' && $row->PaymentStatus !== 'Paid') {
                        $vietQrUrl = sprintf(
                            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
                            rawurlencode(env('VIETQR_BANK_BIN', '970422')),
                            rawurlencode(env('VIETQR_ACCOUNT_NO', '090123456789')),
                            (int) round((float) $row->TotalAmount),
                            rawurlencode('NTTH-' . $row->Id),
                            rawurlencode(env('VIETQR_ACCOUNT_NAME', 'NTTH HOTELS RESORTS')),
                        );
                    }
                }
            }
        }

        return view('client.bookings.lookup', [
            'codeInput' => $codeInput,
            'contactInput' => $contactInput,
            'booking' => $booking,
            'services' => $services,
            'nights' => $nights,
            'servicesTotal' => $servicesTotal,
            'roomCharge' => $roomCharge,
            'vietQrUrl' => $vietQrUrl,
            'error' => $error,
            'activeStep' => $activeStep,
            'bankInfo' => [
                'bankName' => env('VIETQR_BANK_NAME', 'MB Bank (Ngân hàng Quân đội)'),
                'accountNo' => env('VIETQR_ACCOUNT_NO', '090123456789'),
                'accountName' => env('VIETQR_ACCOUNT_NAME', 'NTTH HOTELS RESORTS'),
            ],
        ]);
    }
}
