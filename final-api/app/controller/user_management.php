<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/mail_templates.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user_management.php';

const USER_STATUS_INACTIVE = 0;
const USER_STATUS_ACTIVE = 1;
const USER_STATUS_LOCKED = 2;
const NEW_PASSWORD_LENGTH = 10;

class UserManagementController
{
    public function __construct(private PDO $db, private UserManagementModel $model, private string $avatarDir)
    {
    }

    /** GET: search users (No11, 2.0). */
    public function index(array $query): never
    {
        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang phải là 10 hoặc 20.', ['per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.']);
        }

        $status = $query['status'] ?? '';
        if ($status === '') {
            $status = null;
        } elseif (is_string($status) && in_array($status, ['0', '1', '2'], true)) {
            $status = (int) $status;
        } else {
            throw new ApiException(422, 'Trạng thái không hợp lệ.', ['status' => 'Chọn một trạng thái trong danh sách.']);
        }

        try {
            $keyword = search_keyword(['q' => $query['keyword'] ?? '']);
        } catch (ApiException $exception) {
            throw new ApiException(422, 'Từ khóa không hợp lệ.', ['keyword' => 'Không nhập quá 100 ký tự.']);
        }

        $reset = $query['reset_requested'] ?? '';
        if (!in_array($reset, ['', '0', '1'], true)) {
            throw new ApiException(422, 'Bộ lọc yêu cầu reset không hợp lệ.', ['reset_requested' => 'Chỉ nhận 0 hoặc 1.']);
        }

        $result = $this->model->search($status, $keyword, $reset === '1', $pagination['page'], $pagination['per_page']);
        json_response(true, 'Đã tải danh sách user.', $result);
    }

    /** POST ?action=lock|unlock: only between status 1 and 2 (No11, 2.1). */
    public function changeStatus(string $action, int $id): never
    {
        [$from, $to, $message] = $action === 'lock'
            ? [USER_STATUS_ACTIVE, USER_STATUS_LOCKED, 'Đã khóa tài khoản %s.']
            : [USER_STATUS_LOCKED, USER_STATUS_ACTIVE, 'Đã mở khóa tài khoản %s.'];
        $user = $this->user($id);
        if (!$this->model->changeStatus($id, $from, $to)) {
            throw new ApiException(409, 'Trạng thái tài khoản đã thay đổi. Hãy tải lại danh sách.');
        }
        // A locked user loses access on the next request: current_user() reads users.status every time.
        json_response(true, sprintf($message, $user['email']));
    }

    /** DELETE: remove the user and the avatar file, unless the user has scheduled classes (No11, 2.2). */
    public function destroy(int $id): never
    {
        $user = $this->user($id);
        try {
            $deleted = $this->model->delete($id);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1451) {
                throw new ApiException(422, 'Tài khoản đã xếp lớp trong thời khóa biểu nên không thể xóa. Hãy khóa tài khoản.');
            }
            throw $exception;
        }
        if (!$deleted) {
            throw new ApiException(404, 'Không tìm thấy tài khoản.');
        }
        $this->removeAvatar($user['avatar']);
        json_response(true, 'Đã xóa tài khoản ' . $user['email'] . '.');
    }

    /** POST ?action=reset: new random password by email, only while reset_requested = 1 (No11, 2.4). */
    public function resetPassword(int $id): never
    {
        $user = $this->user($id);
        $password = generate_password(NEW_PASSWORD_LENGTH);

        $this->db->beginTransaction();
        try {
            // The row stays locked until commit, so a parallel reset waits and then finds the flag at 0.
            if (!$this->model->resetPassword($id, password_hash($password, PASSWORD_DEFAULT))) {
                throw new ApiException(409, 'Yêu cầu cấp lại mật khẩu của tài khoản này đã được xử lý.');
            }
            [$subject, $body] = new_password_mail($user['name'], $password);
            if (!send_mail($user['email'], $subject, $body)) {
                // send_mail() has logged the reason. Rolling back keeps the old password and the flag.
                error_log('[user_management] New password mail failed, reset rolled back.');
                throw new ApiException(500, 'Không gửi được email, vui lòng thử lại.');
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        } finally {
            unset($password, $body);
        }
        json_response(true, 'Đã gửi mật khẩu mới tới ' . $user['email'] . '.');
    }

    private function user(int $id): array
    {
        return $this->model->find($id) ?? throw new ApiException(404, 'Không tìm thấy tài khoản.');
    }

    private function removeAvatar(string $name): void
    {
        $path = $this->avatarDir . '/' . basename($name);
        if ($name !== '' && is_file($path) && !unlink($path)) {
            error_log('[user_management] Cannot delete an avatar file.');
        }
    }
}

/**
 * Random password of upper case letters, lower case letters and digits, with at least one of each.
 * Uses random_int(), a cryptographically secure source.
 */
function generate_password(int $length): string
{
    $groups = ['ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz', '0123456789'];
    $all = implode('', $groups);
    $characters = [];
    foreach ($groups as $group) {
        $characters[] = $group[random_int(0, strlen($group) - 1)];
    }
    while (count($characters) < $length) {
        $characters[] = $all[random_int(0, strlen($all) - 1)];
    }
    // Fisher-Yates shuffle with random_int(), so the guaranteed characters are not always first.
    for ($i = count($characters) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$characters[$i], $characters[$j]] = [$characters[$j], $characters[$i]];
    }
    return implode('', $characters);
}

// Endpoint: /app/controller/user_management.php (admin only)
//   GET                       search
//   POST ?action=lock&id=     lock (status 1 -> 2)
//   POST ?action=unlock&id=   unlock (status 2 -> 1)
//   POST ?action=reset&id=    new password by email
//   DELETE ?id=               delete
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    require_admin();

    $controller = new UserManagementController(db(), new UserManagementModel(db()), dirname(__DIR__, 2) . '/web/avatar');
    if ($method === 'GET') {
        $controller->index($_GET);
    }
    $id = positive_integer($_GET['id'] ?? null, 'id');
    if ($method === 'DELETE') {
        $controller->destroy($id);
    }
    $action = $_GET['action'] ?? null;
    if ($action === 'lock' || $action === 'unlock') {
        $controller->changeStatus($action, $id);
    }
    if ($action === 'reset') {
        $controller->resetPassword($id);
    }
    throw new ApiException(422, 'Thao tác không hợp lệ.');
}
