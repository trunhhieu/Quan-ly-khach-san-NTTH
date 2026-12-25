<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $employeeId = isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : null;
        if ($employeeId) {
            $employee = DB::table('employees')
                ->where('Id', $employeeId)
                ->where('Status', 'Active')
                ->select(['Position'])
                ->first();
            if ($employee) {
                $isAdmin = strcasecmp(trim((string) $employee->Position), 'Admin') === 0;
                return redirect()->route($isAdmin ? 'admin.dashboard' : 'staff.dashboard');
            }
        }

        return view('staff.login');
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $username = trim($data['username']);
        $employee = DB::table('employees')
            ->where('Username', $username)
            ->first();

        if (!$employee || !password_verify($data['password'], (string) $employee->PasswordHash)) {
            // Friendly distinction if user accidentally enters a customer account
            $isCustomer = DB::table('users')
                ->where('Username', $username)
                ->exists();
            if ($isCustomer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cổng đăng nhập này chỉ dành cho Nhân viên và Quản trị viên.',
                ], 403);
            }

            return response()->json([
                'success' => false,
                'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác.',
            ], 401);
        }

        if ($employee->Status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản nhân viên hiện đang tạm khoá.',
            ], 403);
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['employee_id'] = (int) $employee->Id;
        $_SESSION['employee_username'] = (string) $employee->Username;
        $_SESSION['employee_csrf'] = bin2hex(random_bytes(32));

        $isAdmin = strcasecmp(trim((string) $employee->Position), 'Admin') === 0;
        $redirect = $isAdmin ? url('/admin/dashboard.html') : url('/staff/dashboard.html');

        return response()->json([
            'success' => true,
            'message' => $isAdmin ? 'Đăng nhập Quản trị viên thành công.' : 'Đăng nhập Nhân viên thành công.',
            'role' => $isAdmin ? 'admin' : 'staff',
            'redirect' => $redirect,
        ]);
    }
}
