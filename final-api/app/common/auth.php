<?php
declare(strict_types=1);

// Shared authentication and authorization helpers (Issue #3).
//
// Two independent session keys, as required by the No2 spec:
//   $_SESSION['admin'] = ['id', 'login_id', 'role' => 'admin']
//   $_SESSION['user']  = ['id', 'email', 'name', 'avatar', 'role' => 'user']
// An admin page never accepts the user session and vice versa.
//
// Usage at the top of a controller, after api_init():
//   $admin = require_admin();   // 401 if not signed in, 403 if signed in as user
//   $user  = require_user();    // 401 if not signed in or inactive, 403 if signed in as admin
// See final-api/README.md for the full guide.

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';

const AUTH_SESSION_NAME = 'NO2SESSID';
const AUTH_USER_ACTIVE = 1;

/**
 * Start the PHP session once per request with safe cookie settings.
 * The cookie is HttpOnly and SameSite=Lax so Vue (localhost:5173) can send it
 * with credentials to the API without exposing it to JavaScript.
 */
function auth_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(AUTH_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        throw new RuntimeException('Could not start the session.');
    }
}

/**
 * Destroy the whole session (both admin and user keys) and expire the cookie.
 */
function auth_destroy_session(): void
{
    auth_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/**
 * Store an admin session after a successful login.
 * Regenerates the session ID and drops any user session so roles never mix.
 * $row is a row of the admins table.
 */
function auth_sign_in_admin(array $row): array
{
    auth_session_start();
    session_regenerate_id(true);
    unset($_SESSION['user']);
    $_SESSION['login_at'] = date('Y-m-d H:i');
    $_SESSION['admin'] = [
        'id' => (int) $row['id'],
        'login_id' => (string) $row['login_id'],
        'role' => 'admin',
    ];
    return $_SESSION['admin'];
}

/**
 * Store a user session after a successful login.
 * Regenerates the session ID and drops any admin session so roles never mix.
 * $row is a row of the users table.
 */
function auth_sign_in_user(array $row): array
{
    auth_session_start();
    session_regenerate_id(true);
    unset($_SESSION['admin']);
    $_SESSION['login_at'] = date('Y-m-d H:i');
    $_SESSION['user'] = auth_user_payload($row);
    return $_SESSION['user'];
}

/**
 * Remove only the admin session key (admin logout).
 */
function auth_sign_out_admin(): void
{
    auth_session_start();
    unset($_SESSION['admin'], $_SESSION['login_at']);
    session_regenerate_id(true);
}

/**
 * Remove only the user session key (user logout).
 */
function auth_sign_out_user(): void
{
    auth_session_start();
    unset($_SESSION['user'], $_SESSION['login_at']);
    session_regenerate_id(true);
}

/**
 * Return the signed-in admin, or null when there is no admin session.
 * The returned array has id, login_id and role.
 */
function current_admin(): ?array
{
    auth_session_start();
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || !isset($admin['id'], $admin['login_id'])) {
        return null;
    }
    return ['id' => (int) $admin['id'], 'login_id' => (string) $admin['login_id'], 'role' => 'admin'];
}

/**
 * Return the signed-in user (giao vu), or null.
 * Reads users.status from the database on every call. If the account is
 * missing or status != 1 the session is destroyed and null is returned.
 * Name, email and avatar are refreshed from the database.
 */
function current_user(): ?array
{
    auth_session_start();
    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser) || !isset($sessionUser['id'])) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT id, email, name, avatar, status FROM users WHERE id = :id'
    );
    $statement->execute(['id' => (int) $sessionUser['id']]);
    $row = $statement->fetch();

    if ($row === false || (int) $row['status'] !== AUTH_USER_ACTIVE) {
        auth_destroy_session();
        return null;
    }

    $_SESSION['user'] = auth_user_payload($row);
    return $_SESSION['user'];
}

/**
 * Return the time of the successful login (Y-m-d H:i) for the header, or null.
 */
function auth_login_time(): ?string
{
    auth_session_start();
    $time = $_SESSION['login_at'] ?? null;
    return is_string($time) ? $time : null;
}

/**
 * Return the current account for either role: ['role' => 'admin'|'user', ...]
 * or null when nobody is signed in. Handy for a "who am I" endpoint.
 */
function current_account(): ?array
{
    return current_admin() ?? current_user();
}

/**
 * Require an admin session.
 *  - Not signed in            -> ApiException 401
 *  - Signed in as user        -> ApiException 403
 * Returns the admin array (id, login_id, role).
 */
function require_admin(): array
{
    $admin = current_admin();
    if ($admin !== null) {
        return $admin;
    }
    auth_session_start();
    if (isset($_SESSION['user'])) {
        throw new ApiException(403, 'You do not have permission to perform this action.');
    }
    throw new ApiException(401, 'Please sign in to continue.');
}

/**
 * Require an active user (giao vu) session.
 *  - Not signed in            -> ApiException 401
 *  - Inactive / locked user   -> session destroyed, ApiException 401
 *  - Signed in as admin       -> ApiException 403
 * Returns the user array (id, email, name, avatar, role).
 */
function require_user(): array
{
    auth_session_start();
    if (isset($_SESSION['admin']) && !isset($_SESSION['user'])) {
        throw new ApiException(403, 'You do not have permission to perform this action.');
    }
    if (!isset($_SESSION['user'])) {
        throw new ApiException(401, 'Please sign in to continue.');
    }
    $user = current_user();
    if ($user === null) {
        throw new ApiException(401, 'Your session has ended or the account is no longer active. Please sign in again.');
    }
    return $user;
}

/**
 * Build the user session payload from a users row.
 */
function auth_user_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'email' => (string) $row['email'],
        'name' => (string) $row['name'],
        'avatar' => isset($row['avatar']) && $row['avatar'] !== '' ? (string) $row['avatar'] : null,
        'role' => 'user',
    ];
}
