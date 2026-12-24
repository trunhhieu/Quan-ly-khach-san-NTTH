<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class OverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            $pdo = DB::connection()->getPdo();

            $rooms = $pdo->query("SELECT COUNT(*) AS total,
                SUM(Status = 'Available') AS available,
                SUM(Status = 'Maintenance') AS maintenance,
                SUM(Status = 'Inactive') AS inactive FROM rooms")->fetch(PDO::FETCH_ASSOC);

            $bookings = $pdo->query("SELECT COUNT(*) AS total,
                SUM(BookingStatus = 'Pending') AS pending,
                SUM(PaymentStatus = 'Paid') AS paid_count,
                SUM(CASE WHEN PaymentStatus = 'Paid' THEN TotalAmount ELSE 0 END) AS paid_revenue
                FROM bookings")->fetch(PDO::FETCH_ASSOC);

            $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $employees = (int) $pdo->query("SELECT COUNT(*) FROM employees WHERE Status = 'Active'")->fetchColumn();
            $banners = (int) $pdo->query('SELECT COUNT(*) FROM banners WHERE is_active = 1')->fetchColumn();

            $trend = $pdo->query("SELECT DATE(BookedAt) AS day, COUNT(*) AS count
                FROM bookings WHERE BookedAt >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                GROUP BY DATE(BookedAt) ORDER BY day")->fetchAll(PDO::FETCH_ASSOC);

            $recent = $pdo->query("SELECT b.Id AS id, b.BookedAt AS booked_at,
                b.CheckInDate AS check_in, b.CheckOutDate AS check_out,
                b.BookingStatus AS status, b.PaymentStatus AS payment_status,
                b.TotalAmount AS total, r.RoomNumber AS room,
                COALESCE(NULLIF(TRIM(b.ContactName), ''), NULLIF(TRIM(u.DisplayName), ''), NULLIF(TRIM(u.Username), ''), NULLIF(TRIM(b.ContactEmail), ''), 'Khách hàng') AS guest
                FROM bookings b JOIN rooms r ON r.Id = b.RoomId
                LEFT JOIN users u ON u.Id = b.UserId
                ORDER BY b.BookedAt DESC, b.Id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

            return response()->json([
                'success' => true,
                'data' => [
                    'rooms' => array_map('intval', $rooms ?: []),
                    'bookings' => array_map('intval', $bookings ?: []),
                    'users' => $users,
                    'employees' => $employees,
                    'active_banners' => $banners,
                    'trend' => $trend,
                    'recent_bookings' => $recent,
                    'server_time' => date(DATE_ATOM),
                ],
            ])->header('Cache-Control', 'no-store, private');
        } catch (PDOException $error) {
            report($error);
            return response()->json([
                'success' => false,
                'message' => 'Chưa tải được số liệu quản trị. Hãy kiểm tra kết nối và cấu trúc cơ sở dữ liệu.',
            ], 500);
        }
    }
}
