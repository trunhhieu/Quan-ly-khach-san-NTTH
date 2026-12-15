<?php

class EmailService
{
    private string $apiKey;
    private string $senderEmail;
    private string $senderName;

    public function __construct()
    {
        $this->apiKey = $_ENV["BREVO_API_KEY"] ?? '';
        $this->senderEmail = $_ENV["BREVO_SENDER_EMAIL"] ?? '';
        $this->senderName = $_ENV["BREVO_SENDER_NAME"] ?? 'NTTH Hotel';
    }

    public function sendOtpEmail(
        string $toEmail,
        string $username,
        string $otp,
        bool $isEmailChange = false
    ): bool {

        $data = [
            "sender" => [
                "name" => $this->senderName,
                "email" => $this->senderEmail
            ],

            "to" => [
                [
                    "email" => $toEmail,
                    "name" => $username
                ]
            ],

            "subject" => "Ma OTP xac minh tai khoan",

            "htmlContent" => "
                <h2>Xác minh tài khoản</h2>

                <p>
                    Xin chào <strong>{$username}</strong>,
                </p>

                <p>Mã OTP của bạn là:</p>

                <h1>{$otp}</h1>

                <p>
                    Mã OTP có hiệu lực trong 10 phút.
                </p>

                <p>
                    Nếu bạn không thực hiện đăng ký,
                    hãy bỏ qua email này.
                </p>
            "
        ];

        if ($isEmailChange) {
            $safeName = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
            $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
            $data['subject'] = 'Mã xác thực thay đổi email - NTTH Hotel';
            $data['htmlContent'] = "<h2>Xác thực email mới</h2><p>Xin chào <strong>{$safeName}</strong>,</p>"
                . "<p>Mã xác thực thay đổi email của bạn là:</p><h1>{$safeOtp}</h1>"
                . '<p>Mã có hiệu lực trong 10 phút. Chỉ sau khi nhập đúng mã, email tài khoản mới được thay đổi.</p>'
                . '<p>Nếu bạn không yêu cầu thay đổi email, hãy bỏ qua thư này.</p>';
        }

        return $this->send($data);
    }

    public function sendPaymentConfirmation(string $toEmail, int $bookingId, string $roomNumber, float $totalAmount): bool
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $room = htmlspecialchars($roomNumber, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $amount = number_format($totalAmount, 0, ',', '.');

        return $this->send([
            'sender' => ['name' => $this->senderName, 'email' => $this->senderEmail],
            'to' => [['email' => $toEmail]],
            'subject' => "Xác nhận thanh toán đơn #{$bookingId} - NTTH Hotel",
            'htmlContent' => '<h2>Xác nhận thanh toán</h2>'
                . "<p>NTTH Hotel đã xác nhận thanh toán cho đơn đặt phòng <strong>#{$bookingId}</strong>, phòng <strong>{$room}</strong>.</p>"
                . "<p>Số tiền đã thanh toán: <strong>{$amount} ₫</strong></p>",
        ]);
    }

    private function send(array $data): bool
    {
        if ($this->apiKey === '' || $this->senderEmail === '' || !function_exists('curl_init')) {
            return false;
        }

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_setopt($ch, CURLOPT_POST, true);

        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "accept: application/json",
            "api-key: " . $this->apiKey,
            "content-type: application/json"
        ]);

        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode($data)
        );

        $response = curl_exec($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        curl_close($ch);

        return $response !== false && $httpCode >= 200 && $httpCode < 300;
    }
}
