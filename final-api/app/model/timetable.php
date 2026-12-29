<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/subject_label.php';
require_once __DIR__ . '/subject.php';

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
        $sql = 'SELECT t.id, t.subject_id, t.class_name, t.week_day, t.start_lesson, t.end_lesson, t.student_count,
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

    private function subjectFields(array $subject): array
    {
        return [
            'label' => format_subject_label($subject['name'], $subject['semester_name'], $subject['school_year_name']),
            'teacher_name' => $subject['teacher_name'],
            'exam_type_label' => $subject['exam_type_label'],
            'device_names' => $subject['device_names'],
        ];
    }

    public function classDetail(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT t.id, t.class_name, t.subject_id, t.week_day, t.start_lesson, t.end_lesson,
                    t.student_count, c.seats, c.seats - t.student_count AS free_seats,
                    c.id AS classroom_id, c.room_no, b.name AS building, u.name AS scheduled_by,
                    DATE_FORMAT(t.updated, '%Y-%m-%d %H:%i') AS updated
             FROM timetables t
             JOIN classrooms c ON c.id = t.classroom_id
             JOIN buildings b ON b.id = c.building_id
             JOIN users u ON u.id = t.user_id
             WHERE t.id = ?"
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!$row || !($subject = find_subject_by_id($this->db, $row['subject_id']))) {
            return null;
        }

        $devices = $this->db->prepare(
            'SELECT d.name FROM classroom_devices cd JOIN devices d ON d.code = cd.device_code
             WHERE cd.classroom_id = ? ORDER BY d.sort_order, d.id'
        );
        $devices->execute([$row['classroom_id']]);
        $row['room_devices'] = $devices->fetchAll(PDO::FETCH_COLUMN);

        // No15: use each lesson's own boundaries, including breaks after lessons 3, 5 and 8.
        $starts = [1 => '07:00', '07:50', '08:40', '09:35', '10:25', '13:00', '13:50', '14:40', '15:35', '16:25'];
        $row['start_time'] = $starts[$row['start_lesson']];
        $row['end_time'] = (new DateTimeImmutable($starts[$row['end_lesson']]))->modify('+50 minutes')->format('H:i');
        return $row + $this->subjectFields($subject);
    }

    public function subjectDetail(int $id): ?array
    {
        $subject = find_subject_by_id($this->db, $id);
        if ($subject === null) {
            return null;
        }

        // Keep one row per class regardless of the number of devices or active No15 filters.
        $statement = $this->db->prepare(
            'SELECT t.id, t.class_name, t.week_day, t.start_lesson, t.end_lesson, c.room_no, t.student_count
             FROM timetables t JOIN classrooms c ON c.id = t.classroom_id
             WHERE t.subject_id = ? ORDER BY t.week_day, t.start_lesson, t.id'
        );
        $statement->execute([$id]);
        $classes = $statement->fetchAll();
        return $this->subjectFields($subject) + [
            'id' => $id,
            'credits' => $subject['credits'],
            'student_count' => $subject['student_count'],
            'description' => $subject['description'],
            'classes' => $classes,
            'total_students' => array_sum(array_column($classes, 'student_count')),
        ];
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM timetables WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}
