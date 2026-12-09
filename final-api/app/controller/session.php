<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/account.php';

// Verified against when no user matches, so the response time does not reveal
// whether an email exists. Not a real password.
const LOGIN_DUMMY_HASH = '$2y$12$rmFFO.wKpsU9OmzV.I.Nfu0u1Dh8DotSWEAl1rAPPDWsO9l16l7Zy';
const LOGIN_FAILED_MESSAGE = 'Tài khoản hoặc mật khẩu không đúng.';

class SessionController
{
    private AccountModel $model;

    public function __construct(AccountModel $model)
    {
        $this->model = $model;
    }

    /** GET: who is signed in (401 when nobody is). */
    public function show(): void
    {
        $account = current_account();
        if ($account === null) {
            throw new ApiException(401, 'Please sign in to continue.');
        }
        json_response(true, 'Session loaded.', $this->payload($account));
    }

    /** POST: sign in following the lookup order of the No1 spec. */
    public function login(array $input): void
    {
        $data = validate_login($input);
        $loginId = $data['login_id'];
        $password = $data['password'];

        // Step 1-2: users first. A wrong password for an existing user never falls through to admins.
        $user = $this->model->findUserByEmail($loginId);
        if ($user !== null) {
            if (!password_verify($password, (string) $user['password'])) {
                throw new ApiException(401, LOGIN_FAILED_MESSAGE);
            }
            $status = (int) $user['status'];
            if ($status === 0) {
                throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
            }
            if ($status !== AUTH_USER_ACTIVE) {
                throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            }
            $account = auth_sign_in_user($user);
            $this->model->touchLastLogin((int) $user['id'], date('Y-m-d H:i:s'));
            json_response(true, 'Signed in.', $this->payload($account));
        }

        // Step 3: admins (admins.password is lowercase MD5 hex by the project convention).
        password_verify($password, LOGIN_DUMMY_HASH);
        $admin = $this->model->findActiveAdminByLoginId($loginId);
        if ($admin === null || !hash_equals(strtolower((string) $admin['password']), md5($password))) {
            throw new ApiException(401, LOGIN_FAILED_MESSAGE);
        }
        json_response(true, 'Signed in.', $this->payload(auth_sign_in_admin($admin)));
    }

    /** DELETE: sign out. Safe to call when nobody is signed in. */
    public function logout(): void
    {
        auth_destroy_session();
        json_response(true, 'Signed out.');
    }

    private function payload(array $account): array
    {
        return $account + ['login_at' => auth_login_time()];
    }
}

// Run from final-api: php -S 127.0.0.1:8000
// Endpoint: /app/controller/session.php (GET = current session, POST = sign in, DELETE = sign out)
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $controller = new SessionController(new AccountModel(db()));
    switch ($method) {
        case 'GET':
            $controller->show();
            break;
        case 'POST':
            $controller->login(read_json_body());
            break;
        case 'DELETE':
            $controller->logout();
            break;
    }
}
