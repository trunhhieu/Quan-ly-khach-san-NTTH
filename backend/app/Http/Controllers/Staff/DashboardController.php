<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['employee_csrf']) || !is_string($_SESSION['employee_csrf'])) {
            $_SESSION['employee_csrf'] = bin2hex(random_bytes(32));
        }
        $csrf = htmlspecialchars($_SESSION['employee_csrf'], ENT_QUOTES, 'UTF-8');

        $html = file_get_contents(base_path('../frontend/staff/pages/dashboard.html'));
        abort_if($html === false, 500, 'Không tìm thấy giao diện nhân viên.');

        $applicationBase = preg_replace('~/index\\.php$~i', '', request()->getBaseUrl()) ?? request()->getBaseUrl();
        $basePath = rtrim($applicationBase, '/') . '/frontend/staff/pages/';
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0] . "\n    <base href=\"{$basePath}\">",
            $html,
            1,
        );
        $html = str_replace(
            'name="csrf_token" value=""',
            'name="csrf_token" value="' . $csrf . '"',
            $html,
        );

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }
}
