<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;

class AccountController extends Controller
{
    private function currentUserId(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public function myBookings(Request $request): View|RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        $activeTab = $request->query('tab') === 'lookup' || $request->filled('code') ? 'lookup' : 'history';

        $bookings = DB::table('bookings as b')
            ->join('rooms as r', 'r.Id', '=', 'b.RoomId')
            ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
            ->leftJoin('staff_booking_operations as o', 'o.BookingId', '=', 'b.Id')
            ->leftJoin('booking_review_links as rl', 'rl.BookingId', '=', 'b.Id')
            ->leftJoin('reviews as rv', 'rv.Id', '=', 'rl.ReviewId')
            ->where('b.UserId', $userId)
            ->orderByDesc('b.BookedAt')
            ->orderByDesc('b.Id')
            ->select([
                'b.Id', 'b.BookedAt', 'b.CheckInDate', 'b.CheckOutDate',
                'b.ContactEmail', 'b.ContactPhone', 'b.BookingStatus',
                'b.PaymentStatus', 'b.TotalAmount',
                'r.RoomNumber', 'r.RoomTier', 'r.RoomType', 'r.Address',
                'br.BranchName',
                'o.ConfirmedBy', 'o.ConfirmedAt',
                'o.CheckedInBy', 'o.CheckedInAt',
                'o.CheckedOutBy', 'o.CheckedOutAt',
                'o.PaymentConfirmedBy', 'o.PaymentConfirmedAt',
                'rv.Rating as ReviewRating', 'rv.Comment as ReviewComment',
            ])
            ->get();

        require_once base_path('app/Legacy/Services/BookingReviewService.php');
        foreach ($bookings as $item) {
            $item->CanReview = \BookingReviewService::eligible((array) $item);
        }

        // Inline Lookup panel data when tab === 'lookup'
        $lookupCode = trim((string) $request->query('code', ''));
        $lookupContact = trim((string) $request->query('contact', ''));
        $lookupBooking = null;
        $lookupServices = collect();
        $lookupNights = 0;
        $lookupActiveStep = 0;
        $lookupError = '';
        $vietQrUrl = '';

        if ($activeTab === 'lookup' && ($lookupCode !== '' || $lookupContact !== '')) {
            $bookingId = (int) preg_replace('/\D+/', '', $lookupCode);
            if ($bookingId <= 0 || $lookupContact === '') {
                $lookupError = 'Vui lòng nhập đầy đủ mã đơn (VD: 1 hoặc #NTTH-1) và email hoặc số điện thoại.';
            } else {
                $row = DB::table('bookings as b')
                    ->join('rooms as r', 'r.Id', '=', 'b.RoomId')
                    ->leftJoin('users as u', 'u.Id', '=', 'b.UserId')
                    ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
                    ->leftJoin('staff_booking_operations as o', 'o.BookingId', '=', 'b.Id')
                    ->where('b.Id', $bookingId)
                    ->where('b.UserId', $userId)
                    ->select([
                        'b.Id', 'b.ContactName', 'b.ContactEmail', 'b.ContactPhone',
                        'b.CheckInDate', 'b.CheckOutDate', 'b.TotalAmount',
                        'b.BookingStatus', 'b.PaymentStatus', 'b.BookedAt',
                        'r.RoomNumber', 'r.RoomType', 'r.RoomTier', 'r.Address',
                        'u.DisplayName', 'u.Username', 'br.BranchName',
                        'o.CheckedInAt', 'o.CheckedOutAt',
                    ])
                    ->first();

                $norm = mb_strtolower($lookupContact);
                $digits = preg_replace('/\D+/', '', $lookupContact);
                $matchesEmail = $row && !empty($row->ContactEmail) && mb_strtolower(trim((string) $row->ContactEmail)) === $norm;
                $matchesPhone = $row && !empty($row->ContactPhone) && $digits !== '' && preg_replace('/\D+/', '', (string) $row->ContactPhone) === $digits;

                if (!$row || (!$matchesEmail && !$matchesPhone)) {
                    $lookupError = 'Không tìm thấy đơn đặt phòng của bạn khớp với mã đơn và thông tin liên hệ đã nhập.';
                } else {
                    $lookupBooking = $row;
                    $in = new \DateTimeImmutable($row->CheckInDate);
                    $out = new \DateTimeImmutable($row->CheckOutDate);
                    $lookupNights = max(1, (int) $in->diff($out)->format('%a'));
                    $lookupServices = DB::table('bookingservices')
                        ->where('BookingId', $bookingId)
                        ->select(['ServiceName', 'PricePerPersonPerNight', 'GuestCount'])
                        ->get();
                    foreach ($lookupServices as $svc) {
                        $svc->LineTotal = (float) $svc->PricePerPersonPerNight * (int) $svc->GuestCount * $lookupNights;
                    }
                    if ($row->BookingStatus === 'Cancelled') $lookupActiveStep = -1;
                    elseif (!empty($row->CheckedOutAt)) $lookupActiveStep = 4;
                    elseif (!empty($row->CheckedInAt)) $lookupActiveStep = 3;
                    elseif ($row->BookingStatus === 'Confirmed') $lookupActiveStep = 2;
                    else $lookupActiveStep = 1;

                    if ($row->BookingStatus !== 'Cancelled' && $row->PaymentStatus !== 'Paid') {
                        $vietQrUrl = app(\App\Services\VietQrService::class)->paymentUrl((int) $row->Id, (float) $row->TotalAmount);
                    }
                }
            }
        }

        return view('client.bookings.index', [
            'bookings' => $bookings,
            'activeTab' => $activeTab,
            'lookupCode' => $lookupCode,
            'lookupContact' => $lookupContact,
            'lookupBooking' => $lookupBooking,
            'lookupServices' => $lookupServices,
            'lookupNights' => $lookupNights,
            'lookupActiveStep' => $lookupActiveStep,
            'lookupError' => $lookupError,
            'vietQrUrl' => $vietQrUrl,
            'bankInfo' => app(\App\Services\VietQrService::class)->bankInfo(),
        ]);
    }

    public function saveReview(Request $request, int $booking): RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        require_once base_path('app/Legacy/Services/BookingReviewService.php');

        try {
            /** @var PDO $pdo */
            $pdo = DB::connection()->getPdo();
            \BookingReviewService::ensureSchema($pdo);
            (new \BookingReviewService($pdo))->save(
                $userId,
                $booking,
                $request->input('rating'),
                $request->input('comment'),
            );
            return redirect()->route('bookings.index')->with('status', 'Đã lưu đánh giá của bạn cho đơn #' . $booking . '. Cảm ơn bạn!');
        } catch (\DomainException $error) {
            return redirect()->route('bookings.index')->withErrors([$error->getMessage()]);
        }
    }

    public function cancelBooking(int $booking): RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        require_once base_path('app/Legacy/Services/BookingCancellation.php');
        try {
            /** @var PDO $pdo */
            $pdo = DB::connection()->getPdo();
            \BookingCancellation::cancel($pdo, $userId, $booking);
            return redirect()->route('bookings.index')->with('status', "Đã huỷ đơn đặt phòng #{$booking}.");
        } catch (\Throwable $e) {
            return redirect()->route('bookings.index')->withErrors(['cancel' => $e->getMessage() ?: 'Chưa thể huỷ đơn đặt phòng.']);
        }
    }

    public function profile(): View|RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = DB::table('users')
            ->where('Id', $userId)
            ->select(['Id', 'Username', 'DisplayName', 'Email', 'Phone', 'EmailVerified', 'AvatarPath'])
            ->first();

        abort_if(!$user, 404, 'Không tìm thấy tài khoản.');
        return view('client.profile.show', ['user' => $user]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        DB::table('users')->where('Id', $userId)->update([
            'DisplayName' => trim($data['display_name']),
            'Phone' => $data['phone'] !== null && trim($data['phone']) !== '' ? trim($data['phone']) : null,
        ]);

        return redirect()->route('profile.show')->with('status', 'Đã cập nhật thông tin hồ sơ.');
    }

    public function changePassword(): View|RedirectResponse
    {
        if (!$this->currentUserId()) {
            return redirect()->route('login');
        }
        return view('client.profile.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::table('users')->where('Id', $userId)->select(['PasswordHash'])->first();
        if (!$user || !password_verify($data['current_password'], (string) $user->PasswordHash)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        DB::table('users')->where('Id', $userId)->update([
            'PasswordHash' => password_hash($data['new_password'], PASSWORD_DEFAULT),
        ]);

        return redirect()->route('profile.password')->with('status', 'Đổi mật khẩu thành công.');
    }
}
