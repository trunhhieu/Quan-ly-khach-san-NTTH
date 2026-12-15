<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $token = $request->input('csrf_token');
        $expectedToken = $_SESSION['employee_csrf'] ?? null;

        if (!is_string($token) || !is_string($expectedToken) || !hash_equals($expectedToken, $token)) {
            abort(403, 'Phiên đăng xuất không hợp lệ. Hãy tải lại trang rồi thử lại.');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        return redirect()->route('home', ['staff_login' => 1]);
    }
}
