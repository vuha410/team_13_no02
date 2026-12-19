<?php
declare(strict_types=1);

function positive_integer(mixed $value, string $field): int
{
    if ((!is_int($value) && !is_string($value))
        || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        throw new ApiException(422, 'Invalid input.', [$field => 'Must be a positive integer.']);
    }
    return (int) $value;
}

function pagination_params(array $query): array
{
    $page = positive_integer($query['page'] ?? 1, 'page');
    $perPage = positive_integer($query['per_page'] ?? 5, 'per_page');
    if ($perPage > 100 || $page > 1000000) {
        throw new ApiException(422, 'Pagination parameters exceed the allowed limits.', [
            'pagination' => 'page must not exceed 1000000; per_page must not exceed 100.',
        ]);
    }
    return ['page' => $page, 'per_page' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function search_keyword(array $query): string
{
    $value = $query['q'] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 100) {
        throw new ApiException(422, 'Invalid search keyword.', ['q' => 'Must be valid UTF-8 and not exceed 100 characters.']);
    }
    return trim($value);
}

function validate_announcement(array $input): array
{
    $errors = [];
    $values = [];
    $rules = ['title' => ['Title', 150], 'content' => ['Content', 5000]];

    foreach ($rules as $field => [$label, $maxLength]) {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            $errors[$field] = $label . ' must be a string.';
            continue;
        }
        $value = trim($value);
        if ($value === '') {
            $errors[$field] = 'Please enter the ' . mb_strtolower($label, 'UTF-8') . '.';
        } elseif (mb_strlen($value, 'UTF-8') > $maxLength) {
            $errors[$field] = $label . ' must not exceed ' . $maxLength . ' characters.';
        }
        $values[$field] = $value;
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Please check your input.', $errors);
    }
    return $values;
}

/**
 * Validate the login form (No1). Field names match the Vue form:
 * login_id (email for users, login_id for admins) and password.
 */
function validate_login(array $input): array
{
    $errors = [];
    $loginId = $input['login_id'] ?? '';
    $password = $input['password'] ?? '';

    if (!is_string($loginId) || !mb_check_encoding($loginId, 'UTF-8')) {
        $errors['login_id'] = 'Hãy nhập login id';
        $loginId = '';
    }
    $loginId = trim($loginId);
    if ($loginId === '') {
        $errors['login_id'] = 'Hãy nhập login id';
    } elseif (mb_strlen($loginId, 'UTF-8') < 4) {
        $errors['login_id'] = 'Hãy nhập login id tối thiểu 4 ký tự';
    } elseif (mb_strlen($loginId, 'UTF-8') > 100) {
        $errors['login_id'] = 'Hãy nhập login id tối đa 100 ký tự';
    }

    if (!is_string($password) || $password === '') {
        $errors['password'] = 'Hãy nhập password';
        $password = '';
    } elseif (mb_strlen($password, 'UTF-8') < 6) {
        $errors['password'] = 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
    } elseif (mb_strlen($password, 'UTF-8') > 100) {
        $errors['password'] = 'Hãy nhập mật khẩu tối đa 100 ký tự';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Please check your input.', $errors);
    }
    return ['login_id' => $loginId, 'password' => $password];
}

/** Validate the forgotten password form (No1) and return the trimmed email. */
function validate_reset_email(array $input): string
{
    $email = $input['email'] ?? '';
    $email = is_string($email) ? trim($email) : $email;
    if ($email === '') {
        throw new ApiException(422, 'Dữ liệu không hợp lệ.', ['email' => 'Hãy nhập email.']);
    }
    if (!is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new ApiException(422, 'Dữ liệu không hợp lệ.', ['email' => 'Email không đúng định dạng.']);
    }
    return $email;
}
