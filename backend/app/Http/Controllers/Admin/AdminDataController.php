<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminDataController extends Controller
{
    private const TIERS = ['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng'];

    public function storeBooking(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,Id'],
            'guest_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'status' => ['required', Rule::in(['Pending', 'Confirmed', 'Cancelled'])],
            'payment_status' => ['required', Rule::in(['Unpaid', 'Paid'])],
        ]);

        $room = DB::table('rooms')->where('Id', $data['room_id'])->first();
        if (!$room || $room->Status !== 'Available') {
            throw ValidationException::withMessages(['room_id' => 'Chỉ có thể tạo đặt phòng cho phòng đang trống.']);
        }
        $checkIn = new \DateTimeImmutable($data['check_in']);
        $checkOut = new \DateTimeImmutable($data['check_out']);
        $nights = (int) $checkIn->diff($checkOut)->format('%a');
        if ($nights < 1) throw ValidationException::withMessages(['check_out' => 'Ngày trả phòng phải sau ngày nhận phòng.']);

        $conflict = DB::table('bookings')->where('RoomId', $room->Id)
            ->where('BookingStatus', '<>', 'Cancelled')
            ->where('CheckInDate', '<', $data['check_out'])
            ->where('CheckOutDate', '>', $data['check_in'])->exists();
        if ($conflict && $data['status'] !== 'Cancelled') {
            throw ValidationException::withMessages(['room_id' => 'Phòng đã có đặt phòng trong khoảng ngày này.']);
        }

        $price = DB::table('roomprices')->where('Address', $room->Address)->where('RoomTier', $room->RoomTier)->first();
        if (!$price) throw ValidationException::withMessages(['room_id' => 'Phòng chưa có giá. Hãy thiết lập giá phòng trước.']);
        $discount = max(0, min(100, (float) $price->DiscountPercent));
        $total = round((float) $price->PricePerNight * (1 - $discount / 100) * $nights, 2);

        $email = $data['contact_email'] ?? null;
        $phone = $data['contact_phone'] ?? null;
        if (!$email && !$phone) throw ValidationException::withMessages(['contact_email' => 'Nhập email hoặc số điện thoại liên hệ.']);

        $id = DB::table('bookings')->insertGetId([
            'UserId' => null,
            'ContactName' => trim($data['guest_name']),
            'RoomId' => $room->Id,
            'ContactEmail' => $email,
            'ContactPhone' => $phone,
            'CheckInDate' => $data['check_in'],
            'CheckOutDate' => $data['check_out'],
            'TotalAmount' => $total,
            'BookingStatus' => $data['status'],
            'PaymentStatus' => $data['payment_status'],
        ]);

        return response()->json(['success' => true, 'id' => $id, 'message' => 'Đã thêm đặt phòng.'], 201);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'RoomNumber')],
            'type' => ['required', Rule::in(['Small', 'Large'])],
            'tier' => ['required', Rule::in(self::TIERS)],
            'address' => ['required', 'string', 'max:255', 'exists:branches,Address'],
            'location' => ['nullable', 'string', 'max:100'],
            'has_balcony' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['Available', 'Maintenance', 'Inactive'])],
        ]);

        $id = DB::table('rooms')->insertGetId([
            'RoomNumber' => trim($data['number']), 'RoomType' => $data['type'],
            'RoomTier' => $data['tier'], 'Address' => $data['address'],
            'Location' => $data['location'] ?? null, 'HasBalcony' => (bool) $data['has_balcony'],
            'Status' => $data['status'],
        ]);
        return response()->json(['success' => true, 'id' => $id, 'message' => 'Đã thêm phòng.'], 201);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'Username')],
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'Email')],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);
        $id = DB::table('users')->insertGetId([
            'Username' => trim($data['username']), 'DisplayName' => trim($data['name']),
            'Email' => mb_strtolower(trim($data['email'])), 'Phone' => $data['phone'] ?? null,
            'PasswordHash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'EmailVerified' => 1,
        ]);
        return response()->json(['success' => true, 'id' => $id, 'message' => 'Đã thêm khách hàng.'], 201);
    }

    public function storeEmployee(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('employees', 'EmployeeCode')],
            'username' => ['required', 'string', 'max:50', Rule::unique('employees', 'Username')],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'max:32'],
            'position' => ['required', Rule::in(['Nhân viên', 'Admin'])],
            'address' => ['nullable', 'string', 'max:255', 'exists:branches,Address'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);
        $id = DB::table('employees')->insertGetId([
            'EmployeeCode' => trim($data['code']), 'Username' => trim($data['username']),
            'FullName' => trim($data['name']), 'Email' => $data['email'] ?? null,
            'Phone' => $data['phone'] ?? null, 'Position' => $data['position'],
            'WorkAddress' => $data['address'] ?? null, 'Status' => $data['status'],
            'PasswordHash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        return response()->json(['success' => true, 'id' => $id, 'message' => 'Đã thêm nhân viên.'], 201);
    }

    public function storeService(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);
        $id = DB::table('services')->insertGetId([
            'ServiceName' => trim($data['name']), 'Price' => $data['price'],
        ]);
        return response()->json(['success' => true, 'id' => $id, 'message' => 'Đã thêm dịch vụ.'], 201);
    }

    public function updatePricing(Request $request, int $pricing): JsonResponse
    {
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'discount' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $updated = DB::table('roomprices')->where('Id', $pricing)->update([
            'PricePerNight' => $data['price'], 'DiscountPercent' => $data['discount'],
        ]);
        if (!$updated && !DB::table('roomprices')->where('Id', $pricing)->exists()) abort(404, 'Không tìm thấy mức giá phòng.');
        return response()->json(['success' => true, 'message' => 'Đã cập nhật giá và ưu đãi.']);
    }
}