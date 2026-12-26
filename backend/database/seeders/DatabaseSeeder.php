<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent baseline seeder mirroring backend/database/sql/schema.sql.
 * Safe to re-run without overwriting existing live data (uses insertOrIgnore).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            ['Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'BranchName' => 'NTTH Hotel Hà Nội', 'Phone' => '02438691234'],
            ['Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'BranchName' => 'NTTH Resort Đà Nẵng', 'Phone' => '02363912345'],
            ['Address' => '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'BranchName' => 'NTTH Grand Sài Gòn', 'Phone' => '02838221234'],
        ];
        DB::table('branches')->insertOrIgnore($branches);

        DB::table('users')->insertOrIgnore([
            [
                'Id' => 1,
                'Username' => 'khachhang',
                'DisplayName' => 'Nguyễn Minh Anh',
                'Email' => 'khachhang@ntth.local',
                'Phone' => '0912345678',
                'AvatarPath' => 'assets/images/userimange/avata.jpg',
                'PasswordHash' => '$2y$10$rJoI64k8YH17iSSvXyTUiOdmMhhhRdexdrzZXoEfBWPVh5/P5BNJO',
                'EmailVerified' => 1,
            ],
        ]);

        DB::table('employees')->insertOrIgnore([
            [
                'Id' => 1,
                'EmployeeCode' => 'NV001',
                'Username' => 'admin',
                'FullName' => 'Quản trị viên NTTH',
                'Email' => 'admin@ntth.local',
                'Phone' => '0901000001',
                'Position' => 'Admin',
                'WorkAddress' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội',
                'Status' => 'Active',
                'PasswordHash' => '$2y$10$hUv1AJQV166FoyRg8yNhK.yA7eh.U3m9ssr0w51fnAVdqQ2eQWjse',
            ],
            [
                'Id' => 2,
                'EmployeeCode' => 'NV002',
                'Username' => 'staff_hn',
                'FullName' => 'Trần Thị Lễ Tân',
                'Email' => 'staff.hn@ntth.local',
                'Phone' => '0901000002',
                'Position' => 'Nhân viên',
                'WorkAddress' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội',
                'Status' => 'Active',
                'PasswordHash' => '$2y$10$dTVPrY/MEM.Pij/XIerDPONP7JnmhryI449Z/pY3/xl6HKvezbWhu',
            ],
            [
                'Id' => 3,
                'EmployeeCode' => 'NV003',
                'Username' => 'staff_dn',
                'FullName' => 'Lê Văn Điều Phối',
                'Email' => 'staff.dn@ntth.local',
                'Phone' => '0901000003',
                'Position' => 'Nhân viên',
                'WorkAddress' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng',
                'Status' => 'Active',
                'PasswordHash' => '$2y$10$dTVPrY/MEM.Pij/XIerDPONP7JnmhryI449Z/pY3/xl6HKvezbWhu',
            ],
        ]);

        DB::table('rooms')->insertOrIgnore([
            ['Id' => 1, 'RoomNumber' => '201', 'RoomType' => 'Small', 'RoomTier' => 'Tiêu chuẩn', 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Location' => 'Tầng 2 - Cánh A', 'HasBalcony' => 0, 'Status' => 'Available', 'CompletedBookingCount' => 12],
            ['Id' => 2, 'RoomNumber' => '202', 'RoomType' => 'Large', 'RoomTier' => 'Tiêu chuẩn', 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Location' => 'Tầng 2 - Cánh A', 'HasBalcony' => 1, 'Status' => 'Available', 'CompletedBookingCount' => 8],
            ['Id' => 3, 'RoomNumber' => '301', 'RoomType' => 'Large', 'RoomTier' => 'Cao cấp', 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Location' => 'Tầng 3 - Hướng phố', 'HasBalcony' => 1, 'Status' => 'Available', 'CompletedBookingCount' => 25],
            ['Id' => 4, 'RoomNumber' => '401', 'RoomType' => 'Large', 'RoomTier' => 'Sang trọng', 'Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Location' => 'Tầng 4 - Hướng biển', 'HasBalcony' => 1, 'Status' => 'Available', 'CompletedBookingCount' => 19],
            ['Id' => 5, 'RoomNumber' => '501', 'RoomType' => 'Large', 'RoomTier' => 'Thượng hạng', 'Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Location' => 'Tầng 5 - Penthouse', 'HasBalcony' => 1, 'Status' => 'Available', 'CompletedBookingCount' => 7],
            ['Id' => 6, 'RoomNumber' => '302', 'RoomType' => 'Small', 'RoomTier' => 'Cao cấp', 'Address' => '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'Location' => 'Tầng 3 - Trung tâm', 'HasBalcony' => 1, 'Status' => 'Available', 'CompletedBookingCount' => 15],
        ]);

        DB::table('roomprices')->insertOrIgnore([
            ['Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Tiêu chuẩn', 'PricePerNight' => 650000.00, 'DiscountPercent' => 10.00],
            ['Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Cao cấp', 'PricePerNight' => 1100000.00, 'DiscountPercent' => 15.00],
            ['Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'RoomTier' => 'Sang trọng', 'PricePerNight' => 1850000.00, 'DiscountPercent' => 10.00],
            ['Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'RoomTier' => 'Thượng hạng', 'PricePerNight' => 3200000.00, 'DiscountPercent' => 0.00],
            ['Address' => '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'RoomTier' => 'Cao cấp', 'PricePerNight' => 1350000.00, 'DiscountPercent' => 5.00],
        ]);

        DB::table('roomimages')->insertOrIgnore([
            ['Id' => 1, 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Tiêu chuẩn', 'ImagePath' => 'assets/images/roomimage/301/room301-2.jpg', 'IsPrimary' => 1, 'SortOrder' => 1],
            ['Id' => 2, 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Cao cấp', 'ImagePath' => 'assets/images/roomimage/301/room301-1.jpg', 'IsPrimary' => 1, 'SortOrder' => 1],
            ['Id' => 3, 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Cao cấp', 'ImagePath' => 'assets/images/roomimage/301/room301-3.jpg', 'IsPrimary' => 0, 'SortOrder' => 2],
            ['Id' => 4, 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'RoomTier' => 'Cao cấp', 'ImagePath' => 'assets/images/roomimage/301/room301-4.jpg', 'IsPrimary' => 0, 'SortOrder' => 3],
            ['Id' => 5, 'Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'RoomTier' => 'Sang trọng', 'ImagePath' => 'assets/images/roomimage/301/room301-5.jpg', 'IsPrimary' => 1, 'SortOrder' => 1],
            ['Id' => 6, 'Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'RoomTier' => 'Thượng hạng', 'ImagePath' => 'assets/images/roomimage/301/room301-6.jpg', 'IsPrimary' => 1, 'SortOrder' => 1],
            ['Id' => 7, 'Address' => '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'RoomTier' => 'Cao cấp', 'ImagePath' => 'assets/images/roomimage/301/room301-7.jpg', 'IsPrimary' => 1, 'SortOrder' => 1],
        ]);

        $services = [
            ['Id' => 1, 'ServiceName' => 'Bữa sáng Buffet', 'Description' => 'Buffet sáng Á - Âu từ 06:30 đến 10:00', 'Price' => 120000.00],
            ['Id' => 2, 'ServiceName' => 'Đưa đón sân bay', 'Description' => 'Xe riêng 4-7 chỗ đón tiễn tận nơi', 'Price' => 250000.00],
            ['Id' => 3, 'ServiceName' => 'Spa & Massage', 'Description' => 'Liệu trình thư giãn 60 phút', 'Price' => 350000.00],
            ['Id' => 4, 'ServiceName' => 'Giặt ủi cao cấp', 'Description' => 'Giặt hấp và ủi nhanh trong ngày', 'Price' => 80000.00],
        ];
        DB::table('services')->insertOrIgnore($services);

        $servicePrices = [];
        foreach ($branches as $branch) {
            foreach ($services as $svc) {
                $servicePrices[] = [
                    'Address' => $branch['Address'],
                    'ServiceId' => $svc['Id'],
                    'Price' => $svc['Price'],
                ];
            }
        }
        DB::table('serviceprices')->insertOrIgnore($servicePrices);

        DB::table('banners')->insertOrIgnore([
            ['id' => 1, 'image' => 'assets/images/banner/banner1.jpg', 'link' => 'rooms.html', 'sort_order' => 1, 'is_active' => 1],
            ['id' => 2, 'image' => 'assets/images/banner/banner2.jpg', 'link' => 'services.html', 'sort_order' => 2, 'is_active' => 1],
            ['id' => 3, 'image' => 'assets/images/banner/banner3.jpg', 'link' => 'rooms.html', 'sort_order' => 3, 'is_active' => 1],
        ]);

        DB::table('reviews')->insertOrIgnore([
            ['Id' => 1, 'RoomNumber' => '301', 'Address' => '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Username' => 'khachhang', 'Rating' => 5, 'Comment' => 'Phòng sạch đẹp, view thoáng, nhân viên hỗ trợ rất nhiệt tình.', 'CreatedAt' => now()],
            ['Id' => 2, 'RoomNumber' => '401', 'Address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Username' => 'khachhang', 'Rating' => 5, 'Comment' => 'Gần biển, bữa sáng ngon, đáng giá tiền.', 'CreatedAt' => now()],
        ]);
    }
}
