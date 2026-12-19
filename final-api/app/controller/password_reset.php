<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/account.php';

const RESET_REQUEST_LIMIT = 5;
const RESET_REQUEST_WINDOW_SECONDS = 600;

class PasswordResetController
{
    private AccountModel $model;

    public function __construct(AccountModel $model)
    {
        $this->model = $model;
    }

    /**
     * POST: record a request for an admin to issue a new password (No1). Sends no email.
     * The response is the same whether or not the email belongs to an active user.
     */
    public function request(array $input): never
    {
        $email = validate_reset_email($input);
        $this->checkLimit();
        $this->model->requestPasswordReset($email);
        json_response(true, 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.');
    }

    /** Allow 5 valid requests per session in any 10 minutes, whichever emails they use. */
    private function checkLimit(): void
    {
        auth_session_start();
        $now = time();
        $recent = array_values(array_filter(
            $_SESSION['reset_requests'] ?? [],
            fn (int $at): bool => $at > $now - RESET_REQUEST_WINDOW_SECONDS
        ));
        if (count($recent) >= RESET_REQUEST_LIMIT) {
            throw new ApiException(429, 'Vui lòng thử lại sau.');
        }
        $recent[] = $now;
        $_SESSION['reset_requests'] = $recent;
    }
}

// Endpoint: POST /app/controller/password_reset.php (public, no sign-in needed)
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    (new PasswordResetController(new AccountModel(db())))->request(read_json_body());
}
