<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function home(): Response { return $this->staticPage('home'); }
    public function rooms(): Response { return $this->renderLegacyPage('rooms.php'); }
    public function roomDetailPage(): Response { return $this->renderLegacyPage('room-detail.php'); }
    public function roomDetail(string $room): Response { return $this->staticPage('room-detail'); }
    public function booking(): Response { return $this->renderLegacyPage('booking.php'); }
    public function myBookings(): Response { return $this->renderLegacyPage('my-bookings.php'); }
    public function profile(): Response { return $this->renderLegacyPage('profile.php'); }
    public function changePassword(): Response { return $this->renderLegacyPage('change-password.php'); }
    public function services(): Response { return $this->renderLegacyPage('services.php'); }
    public function policies(): Response { return $this->renderLegacyPage('policies.php'); }
    public function support(): Response { return $this->renderLegacyPage('support.php'); }

    private function staticPage(string $page): Response
    {
        $html = file_get_contents(base_path("../frontend/client/pages/{$page}.html"));
        abort_if($html === false, 500, "Không tìm thấy giao diện {$page}.");

        $applicationBase = preg_replace('~/index\\.php$~i', '', request()->getBaseUrl()) ?? request()->getBaseUrl();
        $basePath = rtrim($applicationBase, '/') . '/frontend/client/pages/';
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0]
                . "\n    <base href=\"{$basePath}\">"
                . '<meta name="csrf-token" content="' . e(csrf_token()) . '">',
            $html,
            1,
        );

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }

    private function renderLegacyPage(string $file): Response
    {
        $previousScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $previousPhpSelf = $_SERVER['PHP_SELF'] ?? null;
        $_SERVER['SCRIPT_NAME'] = '/' . $file;
        $_SERVER['PHP_SELF'] = '/' . $file;
        ob_start();

        try {
            require base_path('legacy/customer/' . $file);
            $html = (string) ob_get_clean();
        } catch (\Throwable $error) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $error;
        } finally {
            if ($previousScriptName === null) unset($_SERVER['SCRIPT_NAME']);
            else $_SERVER['SCRIPT_NAME'] = $previousScriptName;
            if ($previousPhpSelf === null) unset($_SERVER['PHP_SELF']);
            else $_SERVER['PHP_SELF'] = $previousPhpSelf;
        }

        $html = preg_replace_callback(
            '/(<a\b[^>]*\bhref=")([^"]+?)\.php([^"]*)(")/i',
            static function (array $match): string {
                if (preg_match('/home\\.php\\?logout(?:=|&|$)/i', $match[0])) return $match[0];
                return $match[1] . $match[2] . '.html' . $match[3] . $match[4];
            },
            $html,
        );
        $html = preg_replace_callback('/<form\b[^>]*>/i', static function (array $match): string {
            $tag = $match[0];
            if (preg_match('/\bmethod\s*=\s*"?post/i', $tag)) return $tag;
            return preg_replace('/(\baction\s*=\s*"[^"]+?)\.php(")/i', '$1.html$2', $tag) ?? $tag;
        }, $html);
        $html = preg_replace_callback(
            '/<head(\s[^>]*)?>/i',
            static fn (array $match): string => $match[0]
                . '<meta name="csrf-token" content="' . e(csrf_token()) . '">',
            $html,
            1,
        ) ?? $html;

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, private');
    }
}
