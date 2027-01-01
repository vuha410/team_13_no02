<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/account_form.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/mail_templates.php';
require_once __DIR__ . '/../model/account.php';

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
        $newFile = $avatar === null ? '' : store_avatar($this->avatarDir, $avatar);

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
            remove_avatar($this->avatarDir, $newFile);
            // 1062: a parallel registration with the same email won the unique key.
            if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                throw $this->emailTaken();
            }
            throw $exception;
        }

        remove_avatar($this->avatarDir, $oldFile);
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

        $email = trim(form_text($post, 'email'));
        if ($email === '') {
            $errors['email'] = 'Hãy nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 100) {
            $errors['email'] = 'Không nhập quá 100 ký tự.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng.';
        } elseif ($this->model->isEmailRegistered($email)) {
            $errors['email'] = 'Email đã được đăng ký.';
        }

        $password = form_text($post, 'password');
        $passwordError = $password === '' ? 'Hãy nhập mật khẩu.' : password_rule_error($password);
        if ($passwordError !== null) {
            $errors['password'] = $passwordError;
        }

        $confirmation = form_text($post, 'password_confirmation');
        if ($confirmation === '') {
            $errors['password_confirmation'] = 'Hãy nhập lại mật khẩu.';
        } elseif ($confirmation !== $password) {
            $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
        }

        $name = display_name($post, $errors);
        $avatar = avatar_upload($files, $errors);

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
        }
        return [['email' => $email, 'password' => $password, 'name' => $name], $avatar];
    }

    private function emailTaken(): ApiException
    {
        return new ApiException(422, 'Dữ liệu không hợp lệ.', ['email' => 'Email đã được đăng ký.']);
    }
}

// Endpoint: POST /app/controller/register.php?action=confirm|register (public, multipart/form-data).
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_avatar_form();
    $appUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost:5173'), '/');
    $controller = new RegisterController(db(), new AccountModel(db()), dirname(__DIR__, 2) . '/web/avatar', $appUrl . '/activate');
    $controller->handle($_GET['action'] ?? null, $_POST, $_FILES);
}
