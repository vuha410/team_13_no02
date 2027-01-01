<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/account_form.php';
require_once __DIR__ . '/../model/account.php';

// Profile of the signed-in user (No14). The id always comes from the session, never from the request.
class ProfileController
{
    public function __construct(private PDO $db, private AccountModel $model, private string $avatarDir)
    {
    }

    /** GET: the profile, which current_user() has just read from the database. */
    public function show(array $user): never
    {
        json_response(true, 'Đã tải hồ sơ.', $this->payload($user));
    }

    /** POST ?action=update: display name and, only when a new file is chosen, the avatar. */
    public function update(int $id, array $post, array $files): never
    {
        $errors = [];
        $name = display_name($post, $errors);
        $avatar = avatar_upload($files, $errors);
        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
        }

        $newFile = $avatar === null ? '' : store_avatar($this->avatarDir, $avatar);
        try {
            $row = $this->changeLocked($id, function (array $user) use ($name, $newFile): array {
                $changed = ['name' => $name, 'avatar' => $newFile === '' ? $user['avatar'] : $newFile] + $user;
                $this->model->updateProfile((int) $user['id'], $name, $changed['avatar']);
                return $changed + ['old_avatar' => (string) $user['avatar']];
            });
        } catch (Throwable $exception) {
            remove_avatar($this->avatarDir, $newFile);
            throw $exception;
        }
        if ($newFile !== '') {
            remove_avatar($this->avatarDir, $row['old_avatar']);
        }

        $_SESSION['user'] = auth_user_payload($row);
        json_response(true, 'Đã cập nhật hồ sơ.', $this->payload($_SESSION['user']));
    }

    /** POST ?action=password: check the current password, store the new one and renew the session ID. */
    public function changePassword(int $id, #[\SensitiveParameter] array $input): never
    {
        $current = form_text($input, 'current_password');
        $new = form_text($input, 'new_password');
        $confirmation = form_text($input, 'new_password_confirmation');

        $this->changeLocked($id, function (array $user) use ($current, $new, $confirmation): array {
            $errors = [];
            $currentCorrect = $current !== '' && password_verify($current, $user['password']);
            if (!$currentCorrect) {
                $errors['current_password'] = $current === ''
                    ? 'Hãy nhập mật khẩu hiện tại.'
                    : 'Mật khẩu hiện tại không đúng.';
            }

            $newError = $new === '' ? 'Hãy nhập mật khẩu mới.' : password_rule_error($new);
            // Only for someone who knows the current password: otherwise this message would confirm a guess.
            if ($newError === null && $currentCorrect && password_verify($new, $user['password'])) {
                $newError = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
            }
            if ($newError !== null) {
                $errors['new_password'] = $newError;
            }

            if ($confirmation === '') {
                $errors['new_password_confirmation'] = 'Hãy nhập lại mật khẩu mới.';
            } elseif ($confirmation !== $new) {
                $errors['new_password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
            }

            if ($errors !== []) {
                throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
            }
            $this->model->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
            return $user;
        });

        session_regenerate_id(true);
        json_response(true, 'Đã đổi mật khẩu.');
    }

    /** Run $change on the locked row of the user in one transaction and return its result. */
    private function changeLocked(int $id, callable $change): array
    {
        $this->db->beginTransaction();
        try {
            $user = $this->model->lockActiveUser($id);
            if ($user === null) {
                // Locked or deleted by an admin after require_user() had passed.
                auth_destroy_session();
                throw new ApiException(401, 'Your session has ended or the account is no longer active. Please sign in again.');
            }
            $result = $change($user);
            $this->db->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function payload(array $user): array
    {
        return ['email' => $user['email'], 'name' => $user['name'], 'avatar' => $user['avatar']];
    }
}

// Endpoint: /app/controller/profile.php (user only)
//   GET                     own profile
//   POST ?action=update     name and avatar, multipart/form-data
//   POST ?action=password   change the password, JSON
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    $user = require_user();

    $controller = new ProfileController(db(), new AccountModel(db()), dirname(__DIR__, 2) . '/web/avatar');
    if ($method === 'GET') {
        $controller->show($user);
    }
    $action = $_GET['action'] ?? null;
    if ($action === 'update') {
        require_avatar_form();
        $controller->update($user['id'], $_POST, $_FILES);
    }
    if ($action === 'password') {
        $controller->changePassword($user['id'], read_json_body());
    }
    throw new ApiException(422, 'Thao tác không hợp lệ.');
}
