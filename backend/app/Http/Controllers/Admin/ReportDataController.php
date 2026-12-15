<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDOException;

class ReportDataController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $dates['from'] ?? date('Y-m-d', strtotime('-6 days'));
        $to = $dates['to'] ?? date('Y-m-d');

        try {
            require base_path('legacy/legacy-database.php');
            $summaryQuery = $pdo->prepare("SELECT COUNT(*) AS total,
                    SUM(BookingStatus = 'Pending') AS pending,
                    SUM(PaymentStatus = 'Paid') AS paid_count,
                    SUM(CASE WHEN PaymentStatus = 'Paid' THEN TotalAmount ELSE 0 END) AS paid_revenue
                FROM bookings WHERE BookedAt >= ? AND BookedAt < DATE_ADD(?, INTERVAL 1 DAY)");
            $summaryQuery->execute([$from, $to]);
            $summary = $summaryQuery->fetch() ?: [];
            $summary = [
                'total' => (int) ($summary['total'] ?? 0),
                'pending' => (int) ($summary['pending'] ?? 0),
                'paid_count' => (int) ($summary['paid_count'] ?? 0),
                'paid_revenue' => (float) ($summary['paid_revenue'] ?? 0),
            ];

            $trendQuery = $pdo->prepare("SELECT DATE(BookedAt) AS day, COUNT(*) AS count,
                    SUM(CASE WHEN PaymentStatus = 'Paid' THEN TotalAmount ELSE 0 END) AS revenue
                FROM bookings WHERE BookedAt >= ? AND BookedAt < DATE_ADD(?, INTERVAL 1 DAY)
                GROUP BY DATE(BookedAt) ORDER BY day");
            $trendQuery->execute([$from, $to]);

            return response()->json([
                'success' => true,
                'data' => [
                    'from' => $from,
                    'to' => $to,
                    'summary' => $summary,
                    'trend' => $trendQuery->fetchAll(),
                ],
            ])->header('Cache-Control', 'no-store, private');
        } catch (PDOException $error) {
            report($error);
            return response()->json([
                'success' => false,
                'message' => 'Chưa tải được báo cáo doanh thu. Hãy kiểm tra kết nối cơ sở dữ liệu.',
            ], 500);
        }
    }
}
