<?php
declare(strict_types=1);

// Account queries for login, registration, activation, forgotten passwords and the profile. The model only queries the database; it does not
// read $_GET/$_POST, touch the session or output JSON.
class AccountModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Find a user by email (case-insensitive by collation), any status. */
    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, password, name, avatar, status FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Activate the account that owns an unexpired token and clear the token.
     * A single conditional UPDATE, so only one of several parallel requests succeeds.
     */
    public function activate(string $token): bool
    {
        $statement = $this->db->prepare(
            "UPDATE users SET status = 1, activation_token = '', token_expired = NULL"
            . ' WHERE BINARY activation_token = :token AND status = 0 AND token_expired >= NOW()'
        );
        $statement->execute(['token' => $token]);
        return $statement->rowCount() === 1;
    }

    /** True when the token belongs to an account that was not activated in time. */
    public function isActivationExpired(string $token): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE BINARY activation_token = :token AND status = 0 AND token_expired < NOW()'
        );
        $statement->execute(['token' => $token]);
        return $statement->fetch() !== false;
    }

    /**
     * True when the email belongs to an account that blocks a new registration (No12).
     * An inactive account registered more than a day ago does not block it.
     */
    public function isEmailRegistered(string $email): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = :email'
            . ' AND NOT (status = 0 AND created < NOW() - INTERVAL 1 DAY) LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        return $statement->fetch() !== false;
    }

    /**
     * Lock the account that uses this email, if any, for the registration transaction.
     * `stale` is 1 for an inactive account registered more than a day ago.
     */
    public function lockUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, avatar, (status = 0 AND created < NOW() - INTERVAL 1 DAY) AS stale'
            . ' FROM users WHERE email = :email FOR UPDATE'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function deleteUser(int $id): void
    {
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
    }

    /**
     * Insert an inactive account (No12). The token expires 24 hours from now by the
     * MySQL clock, the same clock activation compares with.
     */
    public function createInactiveUser(
        string $email,
        #[\SensitiveParameter] string $passwordHash,
        string $name,
        string $avatar,
        #[\SensitiveParameter] string $token
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO users (email, password, name, avatar, status, activation_token, token_expired)'
            . ' VALUES (:email, :password, :name, :avatar, 0, :token, NOW() + INTERVAL 24 HOUR)'
        );
        $statement->execute([
            'email' => $email,
            'password' => $passwordHash,
            'name' => $name,
            'avatar' => $avatar,
            'token' => $token,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Find an activated admin (actived_flag = 1) by login_id. */
    public function findActiveAdminByLoginId(string $loginId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, login_id, password FROM admins WHERE login_id = :login_id AND actived_flag = 1 LIMIT 1'
        );
        $statement->execute(['login_id' => $loginId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** Record the time of a successful user login. */
    public function touchLastLogin(int $userId, string $loggedInAt): void
    {
        $statement = $this->db->prepare('UPDATE users SET last_login = :at WHERE id = :id');
        $statement->execute(['at' => $loggedInAt, 'id' => $userId]);
    }

    /**
     * Flag an active user for a password reset by an admin. A repeated request only
     * moves the time. Unknown, inactive and locked accounts are left unchanged.
     */
    public function requestPasswordReset(string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET reset_requested = 1, reset_requested_at = NOW() WHERE email = :email AND status = 1'
        );
        $statement->execute(['email' => $email]);
    }

    /**
     * Lock an active user for a profile change (No14), so changes from two devices and an
     * admin reset happen one after another. Null when the account is gone or not active.
     */
    public function lockActiveUser(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, password, name, avatar FROM users WHERE id = :id AND status = 1 FOR UPDATE'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function updateProfile(int $id, string $name, ?string $avatar): void
    {
        $this->db->prepare('UPDATE users SET name = :name, avatar = :avatar WHERE id = :id')
            ->execute(['name' => $name, 'avatar' => $avatar, 'id' => $id]);
    }

    public function updatePassword(int $id, #[\SensitiveParameter] string $passwordHash): void
    {
        $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
            ->execute(['password' => $passwordHash, 'id' => $id]);
    }
}
