<?php
declare(strict_types=1);

// Queries for the admin user management screen (No11). The model only queries the database;
// it does not read $_GET/$_POST, touch the session, send mail or output JSON.
class UserManagementModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Users matching the filters, newest registration first.
     * $status null = every status; $keyword matches email or name (LIKE); $resetOnly keeps reset_requested = 1.
     */
    public function search(?int $status, string $keyword, bool $resetOnly, int $page, int $perPage): array
    {
        $conditions = [];
        $params = [];
        if ($status !== null) {
            $conditions[] = 'status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(email LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!')";
            array_push($params, $pattern, $pattern);
        }
        if ($resetOnly) {
            $conditions[] = 'reset_requested = 1';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM users' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $list = $this->db->prepare(
            "SELECT id, email, name, COALESCE(avatar, '') AS avatar, status, reset_requested,"
            . " DATE_FORMAT(created, '%Y-%m-%d %H:%i') AS created"
            . ' FROM users' . $where . ' ORDER BY users.created DESC, id DESC LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $list->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $list->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $list->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $list->execute();

        return [
            'items' => $list->fetchAll(),
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => $totalPages],
        ];
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, email, name, COALESCE(avatar, '') AS avatar, status, reset_requested FROM users WHERE id = ?"
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    /**
     * Move a user from one status to another. The old status is part of the condition,
     * so a second admin acting on the same row changes nothing.
     */
    public function changeStatus(int $id, int $from, int $to): bool
    {
        $statement = $this->db->prepare('UPDATE users SET status = ? WHERE id = ? AND status = ?');
        $statement->execute([$to, $id, $from]);
        return $statement->rowCount() === 1;
    }

    /** Delete a user. The timetables FK (ON DELETE RESTRICT) stops it for a user who has scheduled classes. */
    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }

    /**
     * Store the new password hash and clear the request flag, only while the flag is still 1.
     * False means another admin has handled the request already. Call inside a transaction.
     */
    public function resetPassword(int $id, #[\SensitiveParameter] string $passwordHash): bool
    {
        $statement = $this->db->prepare(
            'UPDATE users SET password = ?, reset_requested = 0 WHERE id = ? AND reset_requested = 1'
        );
        $statement->execute([$passwordHash, $id]);
        return $statement->rowCount() === 1;
    }
}
