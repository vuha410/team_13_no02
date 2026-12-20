<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../model/account.php';

class ActivationController
{
    private AccountModel $model;

    public function __construct(AccountModel $model)
    {
        $this->model = $model;
    }

    /** POST: activate the account that owns the emailed token (No13). A token works once. */
    public function activate(array $input): never
    {
        $token = $input['token'] ?? null;
        // Checked here too because the column's collation ignores case.
        if (is_string($token) && preg_match('/\A[0-9a-f]{64}\z/', $token)) {
            if ($this->model->activate($token)) {
                json_response(true, 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.');
            }
            if ($this->model->isActivationExpired($token)) {
                throw new ApiException(410, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');
            }
        }
        throw new ApiException(404, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
    }
}

// Endpoint: POST /app/controller/activation.php (public, no sign-in needed).
// POST only, so mail scanners that open links cannot use up the token.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    (new ActivationController(new AccountModel(db())))->activate(read_json_body());
}
