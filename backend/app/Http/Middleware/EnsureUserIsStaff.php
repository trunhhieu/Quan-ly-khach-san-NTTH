<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $employeeId = $request->session()->get('employee_id');

        if (!$employeeId || !DB::table('employees')
            ->where('Id', $employeeId)
            ->where('Status', 'Active')
            ->exists()) {
            $request->session()->forget(['employee_id', 'employee_username', 'employee_csrf']);

            return redirect()->route('home', ['staff_login' => 1]);
        }

        return $next($request);
    }
}
