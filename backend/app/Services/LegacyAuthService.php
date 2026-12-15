<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Temporary adapter for the existing authentication rules while the domain
 * logic is moved into Laravel services.
 */
class LegacyAuthService
{
    public function handle(string $action): array
    {
        $actions = [
            'login' => 'login',
            'register' => 'register',
            'verify-otp' => 'verifyOtp',
            'resend-otp' => 'resendOtp',
        ];
        if (!isset($actions[$action])) {
            throw new RuntimeException('Unknown authentication action.');
        }

        require_once base_path('app/Legacy/Controllers/AuthController.php');
        $controller = new \AuthController(DB::connection()->getPdo());

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        http_response_code(200);
        ob_start();
        try {
            $controller->{$actions[$action]}();
            $body = (string) ob_get_clean();
            $status = http_response_code() ?: 200;
        } catch (Throwable $error) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            Log::error('Legacy authentication action failed.', [
                'action' => $action,
                'exception' => $error,
            ]);
            $body = json_encode([
                'success' => false,
                'message' => 'Chưa thể xử lý yêu cầu xác thực. Vui lòng thử lại.',
            ], JSON_UNESCAPED_UNICODE);
            $status = 500;
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
        }

        return [
            'status' => $status,
            'body' => $body,
        ];
    }
}
