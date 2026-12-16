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
