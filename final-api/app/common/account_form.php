<?php
declare(strict_types=1);

// Field rules and avatar storage shared by registration (No12), the profile screen (No14)
// and user management (No11).

require_once __DIR__ . '/api.php';

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
const AVATAR_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif'];
// The stored file takes its extension from the real type, not from the uploaded name.
const AVATAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
const AVATAR_TYPE_MESSAGE = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
const AVATAR_SIZE_MESSAGE = 'Avatar không vượt quá 2MB.';

/** A form field as a UTF-8 string; anything else counts as empty. password_hash() rejects NUL bytes. */
function form_text(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0") ? $value : '';
}

/** The trimmed display name. Adds the field error, if any, to $errors. */
function display_name(array $input, array &$errors): string
{
    // The same characters as mb_trim(), which needs PHP 8.4: some of the team run PHP 8.0.
    $name = preg_replace('/^[\s\p{Z}\x{85}\x{180E}]+|[\s\p{Z}\x{85}\x{180E}]+$/uD', '', form_text($input, 'name'));
    if ($name === '') {
        $errors['name'] = 'Hãy nhập tên hiển thị.';
    } elseif (mb_strlen($name, 'UTF-8') > 50) {
        $errors['name'] = 'Không nhập quá 50 ký tự.';
    }
    return $name;
}

/** Error of a non-empty new password, or null. Passwords are used exactly as typed: spaces count. */
function password_rule_error(#[\SensitiveParameter] string $password): ?string
{
    $length = mb_strlen($password, 'UTF-8');
    if ($length < 8 || $length > 32) {
        return 'Mật khẩu từ 8 đến 32 ký tự.';
    }
    if (!preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Mật khẩu phải có cả chữ và số.';
    }
    return null;
}

/** Check the optional avatar by its extension, size and real MIME type. Null when none was chosen. */
function avatar_upload(array $files, array &$errors): ?array
{
    $file = $files['avatar'] ?? null;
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

/** Move the upload into $dir under a new uniqid() name and return that name. */
function store_avatar(string $dir, array $avatar): string
{
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        error_log('[avatar] Cannot create the avatar folder.');
        throw new ApiException(500, 'Không lưu được avatar, vui lòng thử lại sau.');
    }
    $name = str_replace('.', '', uniqid('', true)) . '.' . $avatar['extension'];
    if (!move_uploaded_file($avatar['tmp_name'], $dir . '/' . $name)) {
        error_log('[avatar] Cannot move the uploaded avatar.');
        throw new ApiException(500, 'Không lưu được avatar, vui lòng thử lại sau.');
    }
    return $name;
}

/** Delete an avatar file. Does nothing for an empty name or a missing file. */
function remove_avatar(string $dir, string $name): void
{
    $path = $dir . '/' . basename($name);
    if ($name !== '' && is_file($path) && !unlink($path)) {
        error_log('[avatar] Cannot delete an avatar file.');
    }
}

/** Require multipart/form-data and turn a body over post_max_size into an avatar error. */
function require_avatar_form(): void
{
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'multipart/form-data') {
        throw new ApiException(415, 'Send the request with Content-Type: multipart/form-data.');
    }
    // Over post_max_size PHP drops every field, so the avatar is the cause.
    $limit = ini_size_bytes((string) ini_get('post_max_size'));
    if ($limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
        throw new ApiException(422, 'Dữ liệu không hợp lệ.', ['avatar' => AVATAR_SIZE_MESSAGE]);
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
