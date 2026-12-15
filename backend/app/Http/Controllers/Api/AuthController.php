<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LegacyAuthService;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly LegacyAuthService $auth)
    {
    }

    public function login(): Response { return $this->respond('login'); }
    public function register(): Response { return $this->respond('register'); }
    public function verifyOtp(): Response { return $this->respond('verify-otp'); }
    public function resendOtp(): Response { return $this->respond('resend-otp'); }

    private function respond(string $action): Response
    {
        $result = $this->auth->handle($action);

        return response($result['body'], $result['status'])
            ->header('Content-Type', 'application/json; charset=UTF-8')
            ->header('Cache-Control', 'no-store');
    }
}
