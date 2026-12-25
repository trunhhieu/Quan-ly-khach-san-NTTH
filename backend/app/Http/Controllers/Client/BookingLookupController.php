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

        $employeeId = isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : null;

        if (!$employeeId) {
            if (isset($_SESSION['user_id'])) {
                abort(403, 'Chức năng tra cứu đơn chỉ dành cho nhân viên và quản trị viên.');
            }
            return redirect()->route('staff.login');
        }

        $employee = DB::table('employees')
            ->where('Id', $employeeId)
            ->where('Status', 'Active')
            ->select(['Position', 'WorkAddress'])
            ->first();
        if (!$employee) {
            return redirect()->route('staff.login');
        }
        $isAdmin = strcasecmp(trim((string) $employee->Position), 'Admin') === 0;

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

                if (!$isAdmin) {
                    $rowQuery->where('r.Address', (string) ($employee->WorkAddress ?? ''));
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
                        $vietQrUrl = app(\App\Services\VietQrService::class)->paymentUrl((int) $row->Id, (float) $row->TotalAmount);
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
            'bankInfo' => app(\App\Services\VietQrService::class)->bankInfo(),
        ]);
    }
}
