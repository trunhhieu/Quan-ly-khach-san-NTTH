<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $employeeId = $request->session()->get('employee_id');
        $employee = $employeeId
            ? DB::table('employees')->select('Position', 'Status')->where('Id', $employeeId)->first()
            : null;

        if (!$employee || $employee->Status !== 'Active') {
            $request->session()->forget(['employee_id', 'employee_username', 'employee_csrf']);
            return redirect()->route('home', ['staff_login' => 1]);
        }

        if (strcasecmp(trim((string) $employee->Position), 'Admin') !== 0) {
            abort(403, 'Tài khoản của bạn không có quyền quản trị.');
        }

        return $next($request);
    }
}
