<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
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

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }
}
