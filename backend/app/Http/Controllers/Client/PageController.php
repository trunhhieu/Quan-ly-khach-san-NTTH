<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

class PageController extends Controller
{
    public function home(): View
    {
        $catalog = [
            'provinces' => ['Hà Nội', 'Đà Nẵng', 'TP. Hồ Chí Minh', 'Nha Trang', 'Đà Lạt'],
            'featured_rooms' => [],
            'reviews' => [],
        ];

        try {
            $catalog = Cache::remember('blade.home.catalog.v1', 60, static function (): array {
                $pdo = DB::connection()->getPdo();

                $provinces = $pdo->query("SELECT DISTINCT TRIM(SUBSTRING_INDEX(Address, ',', -1)) AS Province
                    FROM rooms
                    WHERE Status = 'Available' AND Address IS NOT NULL
                        AND TRIM(SUBSTRING_INDEX(Address, ',', -1)) <> ''
                    ORDER BY Province")->fetchAll(PDO::FETCH_COLUMN);

                $featuredRooms = $pdo->query("SELECT ranked.Address, ranked.RoomTier,
                        ranked.PricePerNight * (1 - ranked.DiscountPercent / 100) AS NightPrice,
                        ranked.DiscountPercent,
                        ranked.CompletedStays,
                        TRIM(SUBSTRING_INDEX(ranked.Address, ',', -1)) AS Province,
                        ranked.ImagePath
                    FROM (
                        SELECT offers.*, ROW_NUMBER() OVER (
                            PARTITION BY offers.RoomTier
                            ORDER BY (offers.ImagePath IS NOT NULL) DESC, offers.CompletedStays DESC, offers.Address
                        ) AS TierRank
                        FROM (
                            SELECT r.Address, r.RoomTier, p.PricePerNight,
                                LEAST(100, GREATEST(0, COALESCE(p.DiscountPercent, 0))) AS DiscountPercent,
                                SUM(COALESCE(r.CompletedBookingCount, 0)) AS CompletedStays,
                                (SELECT i.ImagePath FROM roomimages i
                                    WHERE i.Address = r.Address AND i.RoomTier = r.RoomTier
                                        AND i.IsPrimary = 1 AND TRIM(i.ImagePath) <> ''
                                    ORDER BY i.SortOrder, i.Id LIMIT 1) AS ImagePath
                            FROM rooms r
                            JOIN roomprices p ON p.Address = r.Address AND p.RoomTier = r.RoomTier
                            WHERE r.Status = 'Available' AND r.RoomTier IS NOT NULL
                                AND TRIM(r.Address) <> '' AND p.PricePerNight > 0
                            GROUP BY r.Address, r.RoomTier, p.PricePerNight, p.DiscountPercent
                        ) AS offers
                    ) AS ranked
                    ORDER BY ranked.TierRank, (ranked.ImagePath IS NOT NULL) DESC,
                        ranked.CompletedStays DESC, ranked.RoomTier, ranked.Address
                    LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

                $reviews = $pdo->query("SELECT rv.Comment AS quote,
                        COALESCE(NULLIF(TRIM(u.DisplayName), ''), rv.Username) AS name,
                        CONCAT('Phòng ', rv.RoomNumber) AS place
                    FROM reviews rv
                    LEFT JOIN users u ON u.Username = rv.Username
                    WHERE rv.Rating >= 4
                    ORDER BY rv.CreatedAt DESC, rv.Id DESC
                    LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

                return [
                    'provinces' => $provinces ?: ['Hà Nội', 'Đà Nẵng', 'TP. Hồ Chí Minh', 'Nha Trang', 'Đà Lạt'],
                    'featured_rooms' => $featuredRooms,
                    'reviews' => $reviews,
                ];
            });
        } catch (Throwable $error) {
            error_log('Blade homepage data: ' . $error->getMessage());
        }

        return view('client.home', [
            'provinces' => $catalog['provinces'],
            'featuredRooms' => $catalog['featured_rooms'],
            'reviews' => $catalog['reviews'],
        ]);
    }
    public function rooms(Request $request): View
    {
        $filters = [
            'province' => trim((string) $request->query('province', '')),
            'check_in' => trim((string) $request->query('check_in', '')),
            'check_out' => trim((string) $request->query('check_out', '')),
            'tier' => trim((string) $request->query('tier', '')),
            'room_size' => trim((string) $request->query('room_size', '')),
            'balcony' => $request->boolean('balcony'),
            'discount' => $request->boolean('discount'),
            'min_price' => $request->filled('min_price') ? max(0, (int) $request->query('min_price')) : null,
            'max_price' => $request->filled('max_price') ? max(0, (int) $request->query('max_price')) : null,
            'sort' => trim((string) $request->query('sort', 'popular')),
        ];

        $provinces = DB::table('rooms')
            ->selectRaw("DISTINCT TRIM(SUBSTRING_INDEX(Address, ',', -1)) AS Province")
            ->where('Status', 'Available')
            ->orderBy('Province')
            ->pluck('Province')
            ->all();

        $query = DB::table('rooms as r')
            ->leftJoin('roomprices as p', function ($join): void {
                $join->on('p.Address', '=', 'r.Address')->on('p.RoomTier', '=', 'r.RoomTier');
            })
            ->where('r.Status', 'Available')
            ->select([
                'r.Id', 'r.RoomNumber', 'r.RoomType', 'r.RoomTier', 'r.Address', 'r.Location',
                'r.HasBalcony', 'r.CompletedBookingCount',
                'p.PricePerNight', 'p.DiscountPercent',
            ])
            ->selectRaw("TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) AS Province")
            ->selectRaw("(SELECT i.ImagePath FROM roomimages i WHERE i.Address = r.Address AND i.RoomTier = r.RoomTier AND i.IsPrimary = 1 ORDER BY i.SortOrder, i.Id LIMIT 1) AS ImagePath");

        if ($filters['province'] !== '') {
            $query->whereRaw("TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) = ?", [$filters['province']]);
        }
        if ($filters['tier'] !== '') {
            $query->where('r.RoomTier', $filters['tier']);
        }
        if (in_array($filters['room_size'], ['Small', 'Large'], true)) {
            $query->where('r.RoomType', $filters['room_size']);
        }
        if ($filters['balcony']) {
            $query->where('r.HasBalcony', 1);
        }
        if ($filters['discount']) {
            $query->where('p.DiscountPercent', '>', 0);
        }
        if ($filters['min_price'] !== null) {
            $query->whereRaw('COALESCE(p.PricePerNight, 0) * (1 - COALESCE(p.DiscountPercent, 0) / 100) >= ?', [$filters['min_price']]);
        }
        if ($filters['max_price'] !== null) {
            $query->whereRaw('COALESCE(p.PricePerNight, 0) * (1 - COALESCE(p.DiscountPercent, 0) / 100) <= ?', [$filters['max_price']]);
        }
        if ($filters['check_in'] !== '' && $filters['check_out'] !== '' && $filters['check_out'] > $filters['check_in']) {
            $query->whereNotExists(function ($sub) use ($filters): void {
                $sub->selectRaw('1')
                    ->from('bookings as b')
                    ->whereColumn('b.RoomId', 'r.Id')
                    ->where('b.CheckInDate', '<', $filters['check_out'])
                    ->where('b.CheckOutDate', '>', $filters['check_in'])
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
                    });
            });
        }

        if ($filters['sort'] === 'price_asc') {
            $query->orderByRaw('COALESCE(p.PricePerNight, 0) * (1 - COALESCE(p.DiscountPercent, 0) / 100) ASC');
        } elseif ($filters['sort'] === 'price_desc') {
            $query->orderByRaw('COALESCE(p.PricePerNight, 0) * (1 - COALESCE(p.DiscountPercent, 0) / 100) DESC');
        } else {
            $query->orderByDesc('r.CompletedBookingCount')->orderBy('r.RoomNumber');
        }

        return view('client.rooms.index', [
            'rooms' => $query->get(),
            'provinces' => $provinces,
            'filters' => $filters,
        ]);
    }
    public function roomDetailPage(): Response { return $this->renderLegacyPage('room-detail.php'); }
    public function roomDetail(string $room): Response { return $this->staticPage('room-detail'); }
    public function booking(): Response { return $this->renderLegacyPage('booking.php'); }
    public function myBookings(): Response { return $this->renderLegacyPage('my-bookings.php'); }
    public function profile(): Response { return $this->renderLegacyPage('profile.php'); }
    public function changePassword(): Response { return $this->renderLegacyPage('change-password.php'); }
    public function services(): View
    {
        return view('client.services', [
            'services' => DB::table('services')->orderBy('Id')->get(),
        ]);
    }
    public function policies(): View { return view('client.policies'); }
    public function support(): View { return view('client.support'); }

    private function staticPage(string $page): Response
    {
        $html = file_get_contents(base_path("../frontend/client/pages/{$page}.html"));
        abort_if($html === false, 500, "Không tìm thấy giao diện {$page}.");

        $applicationBase = preg_replace('~/index\\.php$~i', '', request()->getBaseUrl()) ?? request()->getBaseUrl();
        $basePath = rtrim($applicationBase, '/') . '/frontend/client/pages/';
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0]
                . "\n    <base href=\"{$basePath}\">"
                . '<meta name="csrf-token" content="' . e(csrf_token()) . '">',
            $html,
            1,
        );

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }

    private function renderLegacyPage(string $file): Response
    {
        $previousScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $previousPhpSelf = $_SERVER['PHP_SELF'] ?? null;
        $_SERVER['SCRIPT_NAME'] = '/' . $file;
        $_SERVER['PHP_SELF'] = '/' . $file;
        ob_start();

        try {
            require base_path('legacy/customer/' . $file);
            $html = (string) ob_get_clean();
        } catch (\Throwable $error) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $error;
        } finally {
            if ($previousScriptName === null) unset($_SERVER['SCRIPT_NAME']);
            else $_SERVER['SCRIPT_NAME'] = $previousScriptName;
            if ($previousPhpSelf === null) unset($_SERVER['PHP_SELF']);
            else $_SERVER['PHP_SELF'] = $previousPhpSelf;
        }

        $html = preg_replace_callback(
            '/(<a\b[^>]*\bhref=")([^"]+?)\.php([^"]*)(")/i',
            static function (array $match): string {
                if (preg_match('/home\\.php\\?logout(?:=|&|$)/i', $match[0])) return $match[0];
                return $match[1] . $match[2] . '.html' . $match[3] . $match[4];
            },
            $html,
        );
        $html = preg_replace_callback('/<form\b[^>]*>/i', static function (array $match): string {
            $tag = $match[0];
            if (preg_match('/\bmethod\s*=\s*"?post/i', $tag)) return $tag;
            return preg_replace('/(\baction\s*=\s*"[^"]+?)\.php(")/i', '$1.html$2', $tag) ?? $tag;
        }, $html);
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0]
                . '<meta name="csrf-token" content="' . e(csrf_token()) . '">',
            $html,
            1,
        ) ?? $html;

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }
}
