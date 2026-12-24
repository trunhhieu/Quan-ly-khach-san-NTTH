<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class HomeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $identity = [
            'logged_in' => isset($_SESSION['user_id']),
            'name' => (string) ($_SESSION['username'] ?? ''),
            'avatar' => 'assets/images/userimange/avata.jpg',
        ];

        $catalog = [
            'banners' => [],
            'provinces' => [],
            'featured_rooms' => [],
        ];

        try {
            $catalog = Cache::remember('home.catalog.v1', 60, static function (): array {
                $pdo = DB::connection()->getPdo();
                $banners = $pdo->query(
                    'SELECT image, link FROM banners WHERE is_active = 1 ORDER BY sort_order, id'
                )->fetchAll(PDO::FETCH_ASSOC);

                $provinces = $pdo->query("SELECT DISTINCT TRIM(SUBSTRING_INDEX(Address, ',', -1)) AS Province
                    FROM rooms
                    WHERE Status = 'Available' AND Address IS NOT NULL
                        AND TRIM(SUBSTRING_INDEX(Address, ',', -1)) <> ''
                    ORDER BY Province")->fetchAll(PDO::FETCH_COLUMN);

                $featuredRooms = $pdo->query("SELECT ranked.Address, ranked.RoomTier,
                        ranked.PricePerNight * (1 - ranked.DiscountPercent / 100) AS NightPrice,
                        ranked.DiscountPercent,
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

                $featuredRooms = array_map(static fn (array $room): array => [
                    'Address' => (string) $room['Address'],
                    'RoomTier' => (string) $room['RoomTier'],
                    'NightPrice' => round((float) $room['NightPrice'], 0),
                    'DiscountPercent' => (float) $room['DiscountPercent'],
                    'Province' => (string) $room['Province'],
                    'ImagePath' => $room['ImagePath'],
                ], $featuredRooms);

                return [
                    'banners' => $banners,
                    'provinces' => $provinces,
                    'featured_rooms' => $featuredRooms,
                ];
            });

            if ($identity['logged_in']) {
                $pdo = DB::connection()->getPdo();
                $userQuery = $pdo->prepare('SELECT DisplayName, AvatarPath FROM users WHERE Id = ?');
                $userQuery->execute([$_SESSION['user_id']]);
                $user = $userQuery->fetch(PDO::FETCH_ASSOC);
                if (!empty($user['DisplayName'])) {
                    $identity['name'] = (string) $user['DisplayName'];
                }
                $avatar = (string) ($user['AvatarPath'] ?? '');
                if (preg_match('~\Aassets/images/(?:[a-z0-9_-]+/)*[a-z0-9_-][a-z0-9._-]*\.(?:jpe?g|png|webp|gif|avif)\z~i', $avatar)
                    && is_file(base_path('../frontend/' . $avatar))) {
                    $identity['avatar'] = $avatar;
                }
            }
        } catch (PDOException $error) {
            error_log('Homepage data: ' . $error->getMessage());
        }

        return response()->json([
            'success' => true,
            'data' => [
                'banners' => $catalog['banners'],
                'provinces' => $catalog['provinces'],
                'featured_rooms' => $catalog['featured_rooms'],
                'identity' => $identity,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }
}
