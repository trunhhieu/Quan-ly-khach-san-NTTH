<?php

namespace App\Policies;

use Illuminate\Support\Facades\DB;

/**
 * Centralized authorization checks for bookings (anti-IDOR).
 * Supports both customer session (user_id) and staff/admin session (employee_id).
 */
class BookingPolicy
{
    public function view(object $booking, ?int $userId, ?int $employeeId): bool
    {
        if ($userId !== null && (int) ($booking->UserId ?? 0) === $userId) {
            return true;
        }

        return $this->canStaffAccess($booking, $employeeId);
    }

    public function cancel(object $booking, ?int $userId, ?int $employeeId): bool
    {
        $cancellable = in_array((string) ($booking->BookingStatus ?? ''), ['Pending', 'Confirmed'], true)
            && ($booking->PaymentStatus ?? '') !== 'Paid'
            && empty($booking->CheckedInAt);

        if (!$cancellable) {
            return false;
        }

        return $this->view($booking, $userId, $employeeId);
    }

    public function canStaffAccess(object $booking, ?int $employeeId): bool
    {
        if (!$employeeId) {
            return false;
        }

        $employee = DB::table('employees')
            ->select('Position', 'WorkAddress', 'Status')
            ->where('Id', $employeeId)
            ->first();

        if (!$employee || $employee->Status !== 'Active') {
            return false;
        }

        return true;
    }
}
