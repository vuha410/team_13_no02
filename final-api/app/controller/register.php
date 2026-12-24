<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/mail_templates.php';
require_once __DIR__ . '/../model/account.php';

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
const AVATAR_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif'];
// The stored file takes its extension from the real type, not from the uploaded name.
const AVATAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
const AVATAR_TYPE_MESSAGE = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
const AVATAR_SIZE_MESSAGE = 'Avatar không vượt quá 2MB.';

class RegisterController
{
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private PDO $db,
        private AccountModel $model,
        private string $avatarDir,
        private string $activateUrl
    ) {
    }

    /** POST ?action=confirm checks the form; POST ?action=register checks it again and saves (No12). */
    public function handle(mixed $action, array $post, array $files): never
    {
        if (!in_array($action, ['confirm', 'register'], true)) {
            throw new ApiException(422, 'Thao tác không hợp lệ.');
        }
        [$data, $avatar] = $this->validate($post, $files);
        if ($action === 'confirm') {
            json_response(true, 'Thông tin đăng ký hợp lệ.', [
                'email' => $data['email'],
                'name' => $data['name'],
                'avatar' => $avatar['name'] ?? '',
            ]);
        }
        $this->register($data, $avatar);
    }

    private function register(#[\SensitiveParameter] array $data, ?array $avatar): never
    {
        $token = bin2hex(random_bytes(32));
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $newFile = $avatar === null ? '' : $this->storeAvatar($avatar);

        try {
            $oldFile = $this->saveAccount($data, $passwordHash, $newFile, $token);

            [$subject, $body] = activation_mail($data['name'], $this->activateUrl . '?token=' . $token);
            if (!send_mail($data['email'], $subject, $body)) {
                // send_mail() has logged the reason. Rolling back removes the new account.
                error_log('[register] Activation mail failed, registration rolled back.');
                throw new ApiException(500, 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->removeAvatar($newFile);
            // 1062: a parallel registration with the same email won the unique key.
            if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                throw $this->emailTaken();
            }
            throw $exception;
        }

        $this->removeAvatar($oldFile);
        json_response(
            true,
            'Đăng ký thành công. Email kích hoạt đã được gửi tới ' . $data['email']
                . '. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ.',
            ['email' => $data['email']],
            201
        );
    }

    /**
     * Open the transaction and insert the inactive account. The caller sends the mail, then commits.
     * Returns the avatar file of the expired account it replaced, or ''.
     */
    private function saveAccount(
        #[\SensitiveParameter] array $data,
        #[\SensitiveParameter] string $passwordHash,
        string $avatar,
        #[\SensitiveParameter] string $token
    ): string {
        for ($attempt = 1; ; $attempt++) {
            // Applies to the next transaction only. Without gap locks, two different new emails
            // do not block each other; uq_users_email still stops duplicates.
            $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $this->db->beginTransaction();
            try {
                $oldFile = '';
                $existing = $this->model->lockUserByEmail($data['email']);
                if ($existing !== null) {
                    if ((int) $existing['stale'] !== 1) {
                        throw $this->emailTaken();
                    }
                    // Inactive for more than a day and not yet removed by the batch: register again.
                    $this->model->deleteUser((int) $existing['id']);
                    $oldFile = (string) ($existing['avatar'] ?? '');
                }
                $this->model->createInactiveUser($data['email'], $passwordHash, $data['name'], $avatar, $token);
                return $oldFile;
            } catch (PDOException $exception) {
                // 1213 (deadlock) does not mean the email is taken. No mail has been sent yet, so try again.
                if (($exception->errorInfo[1] ?? null) !== 1213 || $attempt === self::MAX_ATTEMPTS) {
                    throw $exception;
                }
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
        }
    }

    /** Validate every field of No12 and return [data, avatar or null]. Throws 422 with all field errors. */
    private function validate(array $post, array $files): array
    {
        $errors = [];

        $email = trim($this->text($post, 'email'));
        if ($email === '') {
            $errors['email'] = 'Hãy nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 100) {
            $errors['email'] = 'Không nhập quá 100 ký tự.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng.';
        } elseif ($this->model->isEmailRegistered($email)) {
            $errors['email'] = 'Email đã được đăng ký.';
        }

        // Passwords are used exactly as typed: spaces count.
        $password = $this->text($post, 'password');
        $length = mb_strlen($password, 'UTF-8');
        if ($password === '') {
            $errors['password'] = 'Hãy nhập mật khẩu.';
        } elseif ($length < 8 || $length > 32) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        }

        $confirmation = $this->text($post, 'password_confirmation');
        if ($confirmation === '') {
            $errors['password_confirmation'] = 'Hãy nhập lại mật khẩu.';
        } elseif ($confirmation !== $password) {
            $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
        }

        $name = trim($this->text($post, 'name'));
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên hiển thị.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        }

        $avatar = $this->avatar($files['avatar'] ?? null, $errors);

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
        }
        return [['email' => $email, 'password' => $password, 'name' => $name], $avatar];
    }

    /** A form field as a UTF-8 string; anything else counts as empty. */
    private function text(array $post, string $key): string
    {
        $value = $post[$key] ?? '';
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
    }

    /** Check the optional avatar by its extension, size and real MIME type. */
    private function avatar(mixed $file, array &$errors): ?array
    {
        if ($file === null || (is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
            return null;
        }
        // avatar[] sends arrays here: only one file is accepted.
        if (!is_array($file) || !is_int($file['error'] ?? null) || !is_string($file['name'] ?? null)) {
            $errors['avatar'] = AVATAR_TYPE_MESSAGE;
            return null;
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $errors['avatar'] = AVATAR_SIZE_MESSAGE;
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors['avatar'] = 'Không tải lên được avatar, vui lòng chọn lại.';
            return null;
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, AVATAR_EXTENSIONS, true)) {
            $errors['avatar'] = AVATAR_TYPE_MESSAGE;
            return null;
        }
        if ($file['size'] > AVATAR_MAX_BYTES) {
            $errors['avatar'] = AVATAR_SIZE_MESSAGE;
            return null;
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!is_string($type) || !isset(AVATAR_TYPES[$type])) {
            $errors['avatar'] = AVATAR_TYPE_MESSAGE;
            return null;
        }
        return ['tmp_name' => $file['tmp_name'], 'name' => $file['name'], 'extension' => AVATAR_TYPES[$type]];
    }

    /** Move the upload to web/avatar under a new uniqid() name and return that name. */
    private function storeAvatar(array $avatar): string
    {
        if (!is_dir($this->avatarDir) && !mkdir($this->avatarDir, 0775, true) && !is_dir($this->avatarDir)) {
            error_log('[register] Cannot create the avatar folder.');
            throw new ApiException(500, 'Không lưu được avatar, vui lòng thử lại sau.');
        }
        $name = str_replace('.', '', uniqid('', true)) . '.' . $avatar['extension'];
        if (!move_uploaded_file($avatar['tmp_name'], $this->avatarDir . '/' . $name)) {
            error_log('[register] Cannot move the uploaded avatar.');
            throw new ApiException(500, 'Không lưu được avatar, vui lòng thử lại sau.');
        }
        return $name;
    }

    private function removeAvatar(string $name): void
    {
        $path = $this->avatarDir . '/' . basename($name);
        if ($name !== '' && is_file($path) && !unlink($path)) {
            error_log('[register] Cannot delete an avatar file.');
        }
    }

    private function emailTaken(): ApiException
    {
        return new ApiException(422, 'Dữ liệu không hợp lệ.', ['email' => 'Email đã được đăng ký.']);
    }
}

/** Bytes of a php.ini size such as 8M. */
function ini_size_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;
    return match (strtoupper(substr($value, -1))) {
        'G' => $number * 1024 ** 3,
        'M' => $number * 1024 ** 2,
        'K' => $number * 1024,
        default => $number,
    };
}

// Endpoint: POST /app/controller/register.php?action=confirm|register (public, multipart/form-data).
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'multipart/form-data') {
        throw new ApiException(415, 'Send the request with Content-Type: multipart/form-data.');
    }
    // Over post_max_size PHP drops every field, so the avatar is the cause.
    $limit = ini_size_bytes((string) ini_get('post_max_size'));
    if ($limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
        throw new ApiException(422, 'Dữ liệu không hợp lệ.', ['avatar' => AVATAR_SIZE_MESSAGE]);
    }
    $appUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost:5173'), '/');
    $controller = new RegisterController(db(), new AccountModel(db()), dirname(__DIR__, 2) . '/web/avatar', $appUrl . '/activate');
    $controller->handle($_GET['action'] ?? null, $_POST, $_FILES);
}
