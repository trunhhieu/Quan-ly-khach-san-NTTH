<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $html = file_get_contents(base_path('../frontend/admin/pages/dashboard.html'));
        abort_if($html === false, 500, 'Không tìm thấy giao diện quản trị.');

        $applicationBase = preg_replace('~/index\\.php$~i', '', request()->getBaseUrl()) ?? request()->getBaseUrl();
        $basePath = rtrim($applicationBase, '/') . '/frontend/admin/pages/';
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0]
                . "\n    <base href=\"{$basePath}\">"
                . '<meta name="csrf-token" content="' . e(csrf_token()) . '">',
            $html,
            1,
        ) ?? $html;

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }
}
