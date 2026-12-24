<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class ModuleDataController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            $pdo = DB::connection()->getPdo();

            $bookings = $pdo->query("SELECT b.Id AS id, b.BookedAt AS booked_at,
                    b.CheckInDate AS check_in, b.CheckOutDate AS check_out,
                    b.BookingStatus AS status, b.PaymentStatus AS payment_status,
                    b.TotalAmount AS total, r.RoomNumber AS room,
                    COALESCE(NULLIF(TRIM(b.ContactName), ''), NULLIF(TRIM(u.DisplayName), ''), NULLIF(TRIM(u.Username), ''), NULLIF(TRIM(b.ContactEmail), ''), 'Khách hàng') AS guest
                FROM bookings b JOIN rooms r ON r.Id = b.RoomId
                LEFT JOIN users u ON u.Id = b.UserId
                ORDER BY b.BookedAt DESC, b.Id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $rooms = $pdo->query("SELECT Id AS id, RoomNumber AS number, COALESCE(RoomTier, RoomType) AS tier,
                    Address AS address, Status AS status
                FROM rooms ORDER BY RoomNumber LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $customers = $pdo->query("SELECT Id AS id,
                    COALESCE(NULLIF(TRIM(DisplayName), ''), Username) AS name,
                    Email AS email, Phone AS phone,
                    IF(EmailVerified = 1, 'Đã xác minh', 'Chưa xác minh') AS status
                FROM users ORDER BY Id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $employees = $pdo->query("SELECT Id AS id,
                    COALESCE(NULLIF(TRIM(FullName), ''), Username) AS name,
                    Email AS email, Phone AS phone, Position AS position, Status AS status
                FROM employees ORDER BY Id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $services = $pdo->query("SELECT Id AS id, ServiceName AS name, Price AS price
                FROM services ORDER BY Id LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $pricing = $pdo->query("SELECT Id AS id, Address AS address, RoomTier AS tier,
                    PricePerNight AS price, DiscountPercent AS discount
                FROM roomprices ORDER BY RoomTier, Address LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $reviews = $pdo->query("SELECT Id AS id, Username AS name, RoomNumber AS room,
                    Rating AS rating, Comment AS comment, CreatedAt AS created_at
                FROM reviews ORDER BY CreatedAt DESC, Id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

            $branches = $pdo->query('SELECT Address AS address FROM branches ORDER BY Address')->fetchAll(PDO::FETCH_ASSOC);
            return response()->json([
                'success' => true,
                'data' => compact('bookings', 'rooms', 'customers', 'employees', 'services', 'pricing', 'reviews', 'branches'),
            ])->header('Cache-Control', 'no-store, private');
        } catch (PDOException $error) {
            report($error);
            return response()->json([
                'success' => false,
                'message' => 'Chưa tải được danh sách quản trị. Hãy kiểm tra kết nối và cấu trúc cơ sở dữ liệu.',
            ], 500);
        }
    }
}
