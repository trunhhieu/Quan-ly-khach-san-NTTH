<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function __invoke(int $booking): View|RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        $employeeId = isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : null;

        if (!$userId && !$employeeId) {
            return redirect()->to('/?login=1');
        }

        $row = DB::table('bookings as b')
            ->join('rooms as r', 'r.Id', '=', 'b.RoomId')
            ->leftJoin('users as u', 'u.Id', '=', 'b.UserId')
            ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
            ->where('b.Id', $booking)
            ->select([
                'b.Id', 'b.UserId', 'b.ContactName', 'b.ContactEmail', 'b.ContactPhone',
                'b.CheckInDate', 'b.CheckOutDate', 'b.TotalAmount',
                'b.BookingStatus', 'b.PaymentStatus', 'b.BookedAt',
                'r.RoomNumber', 'r.RoomType', 'r.RoomTier', 'r.Address',
                'u.DisplayName', 'u.Username',
                'br.BranchName', 'br.Phone as BranchPhone',
            ])
            ->first();

        abort_if(!$row, 404, 'Không tìm thấy hoá đơn đặt phòng.');

        $isOwner = $userId !== null && $row->UserId !== null && (int) $row->UserId === $userId;
        $isStaff = $employeeId !== null;
        abort_if(!$isOwner && !$isStaff, 403, 'Bạn không có quyền xem hoá đơn này.');

        $services = DB::table('bookingservices')
            ->where('BookingId', $booking)
            ->select(['ServiceName', 'PricePerPersonPerNight', 'GuestCount'])
            ->get();

        $checkIn = new DateTimeImmutable($row->CheckInDate);
        $checkOut = new DateTimeImmutable($row->CheckOutDate);
        $nights = max(1, (int) $checkIn->diff($checkOut)->format('%a'));

        $servicesTotal = 0.0;
        foreach ($services as $svc) {
            $svc->LineTotal = (float) $svc->PricePerPersonPerNight * (int) $svc->GuestCount * $nights;
            $servicesTotal += $svc->LineTotal;
        }

        $grandTotal = (float) $row->TotalAmount;
        $roomCharge = max(0.0, $grandTotal - $servicesTotal);

        $guestName = trim((string) ($row->ContactName ?: $row->DisplayName ?: $row->Username ?: $row->ContactEmail ?: 'Khách hàng'));

        // Dynamic VietQR configuration (override in backend/.env for real bank account)
        $bankBin = env('VIETQR_BANK_BIN', '970422'); // MB Bank BIN
        $accountNo = env('VIETQR_ACCOUNT_NO', '090123456789');
        $accountName = env('VIETQR_ACCOUNT_NAME', 'NTTH HOTELS RESORTS');
        $transferMemo = 'NTTH-' . $row->Id;
        $qrAmount = (int) round($grandTotal);
        $vietQrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankBin),
            rawurlencode($accountNo),
            $qrAmount,
            rawurlencode($transferMemo),
            rawurlencode($accountName),
        );

        return view('client.bookings.invoice', [
            'booking' => $row,
            'invoiceCode' => sprintf('INV-NTTH-%05d', (int) $row->Id),
            'guestName' => $guestName,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'nights' => $nights,
            'services' => $services,
            'servicesTotal' => $servicesTotal,
            'roomCharge' => $roomCharge,
            'grandTotal' => $grandTotal,
            'vietQrUrl' => $vietQrUrl,
            'bankInfo' => [
                'bankName' => env('VIETQR_BANK_NAME', 'MB Bank (Ngân hàng Quân đội)'),
                'accountNo' => $accountNo,
                'accountName' => $accountName,
                'memo' => $transferMemo,
            ],
            'backUrl' => $isStaff && !$isOwner ? url('/staff/dashboard.html') : url('/my-bookings.html'),
        ]);
    }
}
