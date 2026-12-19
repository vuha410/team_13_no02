<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/subject_label.php';

class TimetableModel
{
    private const SUBJECT_JOIN = ' JOIN semesters sem ON sem.code = s.semester_code
        JOIN school_years y ON y.code = s.school_year_code';

    public function __construct(private PDO $db)
    {
    }

    public function classrooms(): array
    {
        return $this->db->query('SELECT id, building_id, room_no FROM classrooms ORDER BY room_no, id')->fetchAll();
    }

    private function labeledRows(PDOStatement $statement): array
    {
        $rows = [];
        while ($row = $statement->fetch()) {
            $row['label'] = format_subject_label($row['name'], $row['semester'], $row['school_year']);
            unset($row['name'], $row['semester'], $row['school_year']);
            $rows[] = $row;
        }
        return $rows;
    }

    public function subjects(): array
    {
        return $this->labeledRows($this->db->query(
            'SELECT s.id, s.school_year_code, s.semester_code, s.name, sem.name AS semester, y.name AS school_year
             FROM subjects s' . self::SUBJECT_JOIN . ' ORDER BY s.name, s.id'
        ));
    }

    public function search(string $year, string $semester, array $filters): array
    {
        $sql = 'SELECT t.id, t.class_name, t.week_day, t.start_lesson, t.end_lesson, t.student_count,
                       s.name, s.teacher_name, sem.name AS semester, y.name AS school_year,
                       c.room_no, c.seats, b.name AS building
                FROM timetables t
                JOIN subjects s ON s.id = t.subject_id
                JOIN classrooms c ON c.id = t.classroom_id
                JOIN buildings b ON b.id = c.building_id' . self::SUBJECT_JOIN . '
                WHERE s.school_year_code = ? AND s.semester_code = ?';
        $params = [$year, $semester];
        foreach (['building_id' => 'c.building_id', 'classroom_id' => 't.classroom_id', 'subject_id' => 't.subject_id'] as $key => $column) {
            if (isset($filters[$key])) {
                $sql .= " AND $column = ?";
                $params[] = $filters[$key];
            }
        }
        $statement = $this->db->prepare($sql . ' ORDER BY s.name, t.class_name, t.id');
        $statement->execute($params);
        return $this->labeledRows($statement);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM timetables WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}
