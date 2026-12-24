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

    public function myBookings(): View|RedirectResponse
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return redirect()->route('login');
        }

        $bookings = DB::table('bookings as b')
            ->join('rooms as r', 'r.Id', '=', 'b.RoomId')
            ->leftJoin('branches as br', 'br.Address', '=', 'r.Address')
            ->leftJoin('staff_booking_operations as o', 'o.BookingId', '=', 'b.Id')
            ->where('b.UserId', $userId)
            ->orderByDesc('b.BookedAt')
            ->orderByDesc('b.Id')
            ->select([
                'b.Id', 'b.BookedAt', 'b.CheckInDate', 'b.CheckOutDate',
                'b.ContactEmail', 'b.ContactPhone', 'b.BookingStatus',
                'b.PaymentStatus', 'b.TotalAmount',
                'r.RoomNumber', 'r.RoomTier', 'r.RoomType', 'r.Address',
                'br.BranchName',
                'o.CheckedInAt', 'o.CheckedOutAt',
            ])
            ->get();

        return view('client.bookings.index', ['bookings' => $bookings]);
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
