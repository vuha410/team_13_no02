<?php
declare(strict_types=1);

// Account queries for login and forgotten passwords. The model only queries the database; it does not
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
}
