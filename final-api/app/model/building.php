<?php
declare(strict_types=1);

class BuildingModel
{
    public function __construct(private PDO $db)
    {
    }

    public function search(string $keyword, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $where = " WHERE b.code LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!' OR b.note LIKE ? ESCAPE '!'";
            $params = [$pattern, $pattern, $pattern];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM buildings b' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $list = $this->db->prepare(
            'SELECT b.id, b.code, b.name, b.floors, b.note, COUNT(c.id) AS room_count'
            . ' FROM buildings b LEFT JOIN classrooms c ON c.building_id = b.id'
            . $where . ' GROUP BY b.id ORDER BY b.id DESC LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $list->bindValue($index + 1, $value, PDO::PARAM_STR);
        }
        $list->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $list->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $list->execute();

        return [
            'items' => $list->fetchAll(),
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function duplicates(string $code, string $name): array
    {
        $stmt = $this->db->prepare(
            'SELECT EXISTS(SELECT 1 FROM buildings WHERE code = ?) AS code,'
            . ' EXISTS(SELECT 1 FROM buildings WHERE name = ?) AS name'
        );
        $stmt->execute([$code, $name]);
        return $stmt->fetch();
    }

    public function create(string $code, string $name, int $floors, ?string $note): void
    {
        $stmt = $this->db->prepare('INSERT INTO buildings (code, name, floors, note) VALUES (?, ?, ?, ?)');
        $stmt->execute([$code, $name, $floors, $note]);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM buildings WHERE id = ?');
        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }
}
