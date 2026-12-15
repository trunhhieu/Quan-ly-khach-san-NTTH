<?php

require_once __DIR__ . "/../Models/User.php";
require_once __DIR__ . "/../Services/OtpService.php";
require_once __DIR__ . "/../Services/EmailService.php";
require_once __DIR__ . "/../Services/LoginService.php";

class AuthController
{
    private User $userModel;
    private OtpService $otpService;
    private EmailService $emailService;
    private LoginService $loginService;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
        $this->otpService = new OtpService($pdo);
        $this->emailService = new EmailService();
        $this->loginService = new LoginService($pdo);
    }

    public function register(): void
    {
        $data = json_decode(file_get_contents("php://input"), true);

        $username = trim($data["username"] ?? "");
        $email = trim($data["email"] ?? "");
        $password = $data["password"] ?? "";

        $phoneValue = $data["phone"] ?? '';
        $phone = is_string($phoneValue)
            ? preg_replace('/[\s().-]+/', '', trim($phoneValue))
            : '';

        if (!preg_match('/^\+?[0-9]{8,15}$/D', $phone)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Vui lòng nhập số điện thoại hợp lệ (8–15 chữ số, có thể bắt đầu bằng +).'
            ]);
            return;
        }

        // Kiểm tra dữ liệu
        if ($username === "" || $email === "" || $password === "") {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Vui lòng nhập đầy đủ thông tin."
            ]);

            return;
        }

        // Kiểm tra email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Email không hợp lệ."
            ]);

            return;
        }

        // Kiểm tra email đã tồn tại
        if ($this->userModel->findByEmail($email)) {
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "Email đã tồn tại."
            ]);

            return;
        }

        // Kiểm tra username đã tồn tại
        if ($this->userModel->findByUsername($username)) {
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "Username đã tồn tại."
            ]);

            return;
        }

        // Hash mật khẩu
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Tạo tài khoản
        $userId = $this->userModel->create(
            $username,
            $email,
            $passwordHash,
            $phone
        );

        // Tạo OTP
        $otp = $this->otpService->generateOtp();

$this->otpService->saveOtp(
    $userId,
    $otp
);

$emailSent = $this->emailService->sendOtpEmail(
    $email,
    $username,
    $otp
);

if (!$emailSent) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Tạo tài khoản thành công nhưng không thể gửi email OTP."
    ]);

    return;
}

echo json_encode([
    "success" => true,
    "message" => "Đăng ký thành công. Mã OTP đã được gửi đến email.",
    "userId" => $userId
]);
    }
    public function verifyOtp(): void
{
    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    $userId = (int)($data["userId"] ?? 0);
    $otp = trim($data["otp"] ?? "");

    if ($userId <= 0 || $otp === "") {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Vui lòng nhập userId và OTP."
        ]);

        return;
    }

    if (!preg_match("/^\d{6}$/", $otp)) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "OTP phải gồm 6 chữ số."
        ]);

        return;
    }

    $isValid = $this->otpService->verifyOtp(
        $userId,
        $otp
    );

    if (!$isValid) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "OTP không hợp lệ hoặc đã hết hạn."
        ]);

        return;
    }

    // Xác minh email
    $this->userModel->verifyEmail($userId);

    // Xóa OTP
    $this->otpService->deleteOtp($userId);

    // ============================
    // TỰ ĐĂNG NHẬP SAU XÁC MINH
    // ============================

    $user = $this->userModel->findById($userId);

    if ($user) {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_regenerate_id(true);

        $_SESSION = [];
        $_SESSION["user_id"] = $user["Id"];
        $_SESSION["username"] = $user["Username"];
        $_SESSION["email"] = $user["Email"];
    }

    echo json_encode([
        "success" => true,
        "message" => "Xác minh email thành công."
    ]);
}
public function login(): void
{
    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data) || !is_string($data['username'] ?? null) || !is_string($data['password'] ?? null)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập tên đăng nhập và mật khẩu.'], JSON_UNESCAPED_UNICODE);
        return;
    }
    try {
        $identity = $this->loginService->authenticate($data['username'], $data['password']);
        LoginService::establishSession($identity);
        echo json_encode(['success' => true, 'message' => 'Đăng nhập thành công.'] + $identity, JSON_UNESCAPED_UNICODE);
    } catch (DomainException $error) {
        http_response_code($error->getCode());
        echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $error) {
        error_log('Login failed: ' . $error->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Chưa thể đăng nhập. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
    }
}
public function resendOtp(): void
{
    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    $userId = (int)($data["userId"] ?? 0);

    // Kiểm tra userId
    if ($userId <= 0) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "UserId không hợp lệ."
        ]);

        return;
    }

    // Tìm tài khoản
    $user = $this->userModel->findById($userId);

    if (!$user) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Không tìm thấy tài khoản."
        ]);

        return;
    }

    // Nếu email đã xác minh thì không cần gửi OTP nữa
    if ($user["EmailVerified"]) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Email của tài khoản này đã được xác minh."
        ]);

        return;
    }

    // Tạo OTP mới
    $otp = $this->otpService->generateOtp();

    // Lưu OTP mới
    // Hàm saveOtp() sẽ tự xóa OTP cũ
    $this->otpService->saveOtp(
        $userId,
        $otp
    );

    // Gửi email
    $emailSent = $this->emailService->sendOtpEmail(
        $user["Email"],
        $user["Username"],
        $otp
    );

    if (!$emailSent) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Không thể gửi lại email OTP."
        ]);

        return;
    }

    echo json_encode([
        "success" => true,
        "message" => "Đã gửi lại mã OTP đến email của bạn."
    ]);
}



}
