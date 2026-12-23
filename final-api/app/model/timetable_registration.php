<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/subject_label.php';

class TimetableRegistrationModel
{
    public function __construct(private PDO $db)
    {
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function subjects(?int $id = null): array
    {
        $sql = 'SELECT s.id, s.name, s.student_count, s.exam_type, s.semester_code, s.school_year_code,
                       sem.name AS semester_name, sy.name AS school_year_name,
                       (SELECT COUNT(*) FROM timetables t WHERE t.subject_id = s.id) AS class_count
                FROM subjects s
                JOIN semesters sem ON sem.code = s.semester_code
                JOIN school_years sy ON sy.code = s.school_year_code';
        $rows = $this->query(
            $id === null ? "$sql ORDER BY s.name, s.id" : "$sql WHERE s.id = ?",
            $id === null ? [] : [$id]
        )->fetchAll();
        foreach ($rows as &$row) {
            $row['label'] = format_subject_label($row['name'], $row['semester_name'], $row['school_year_name']);
        }
        return $rows;
    }

    public function subjectDevices(int $id): array
    {
        return $this->query('SELECT device_code FROM subject_devices WHERE subject_id = ?', [$id])
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findTimetable(int $id): array
    {
        $row = $this->query(
            'SELECT t.id, t.subject_id, t.class_name, t.student_count, t.classroom_id, t.week_day,
                    t.start_lesson, t.end_lesson, c.building_id
             FROM timetables t JOIN classrooms c ON c.id = t.classroom_id WHERE t.id = ?',
            [$id]
        )->fetch();
        if ($row === false) {
            throw new ApiException(404, 'Không tìm thấy lịch học.');
        }
        return $row;
    }

    public function rooms(array $input, array $subject, ?int $roomId = null, ?int $timetableId = null): array
    {
        $params = [$input['student_count'], $subject['id'], $input['week_day'],
            $subject['semester_code'], $subject['school_year_code'], $input['end_lesson'], $input['start_lesson']];
        $sql = 'SELECT c.id, c.room_no, c.seats, b.name AS building_name
                FROM classrooms c JOIN buildings b ON b.id = c.building_id
                WHERE c.available_flag = 1 AND c.seats >= ?
                AND NOT EXISTS (
                    SELECT 1 FROM subject_devices sd WHERE sd.subject_id = ?
                    AND NOT EXISTS (SELECT 1 FROM classroom_devices cd
                                    WHERE cd.classroom_id = c.id AND cd.device_code = sd.device_code)
                )
                AND NOT EXISTS (
                    SELECT 1 FROM timetables t JOIN subjects s ON s.id = t.subject_id
                    WHERE t.classroom_id = c.id AND t.week_day = ?
                    AND s.semester_code = ? AND s.school_year_code = ?
                    AND t.start_lesson <= ? AND t.end_lesson >= ?';
        if ($timetableId !== null) {
            $sql .= ' AND t.id <> ?';
            $params[] = $timetableId;
        }
        $sql .= ')';
        if ($input['building_id'] !== null) {
            $sql .= ' AND c.building_id = ?';
            $params[] = $input['building_id'];
        }
        if ($roomId !== null) {
            $sql .= ' AND c.id = ?';
            $params[] = $roomId;
        }
        $rooms = array_column($this->query("$sql ORDER BY c.seats, c.room_no", $params)->fetchAll(), null, 'id');
        if ($rooms === []) {
            return [];
        }
        foreach ($rooms as &$room) {
            $room['devices'] = [];
            $room['spare_seats'] = $room['seats'] - $input['student_count'];
        }
        unset($room);
        $placeholders = implode(', ', array_fill(0, count($rooms), '?'));
        $devices = $this->query(
            "SELECT cd.classroom_id, d.name
             FROM classroom_devices cd JOIN devices d ON d.code = cd.device_code
             WHERE cd.classroom_id IN ($placeholders) ORDER BY d.sort_order, d.code",
            array_keys($rooms)
        );
        foreach ($devices as $device) {
            $rooms[$device['classroom_id']]['devices'][] = $device['name'];
        }
        return array_values($rooms);
    }

    public function collectSubjectErrors(array $input, array &$errors, ?int $timetableId = null): ?array
    {
        if ($input['subject_id'] === null) {
            return null;
        }
        $subject = $this->subjects($input['subject_id'])[0] ?? null;
        if ($subject === null) {
            $errors['subject_id'] = 'Hãy chọn môn học.';
            return null;
        }
        if (isset($errors['class_name'], $errors['student_count'])) {
            return $subject;
        }
        $sql = 'SELECT COALESCE(SUM(student_count), 0) AS enrolled, COUNT(CASE WHEN class_name = ? THEN 1 END) AS duplicate
                FROM timetables WHERE subject_id = ?';
        $params = [isset($errors['class_name']) ? null : $input['class_name'], $subject['id']];
        if ($timetableId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $timetableId;
        }
        $totals = $this->query($sql, $params)->fetch();
        if (!isset($errors['class_name']) && $totals['duplicate'] > 0) {
            $errors['class_name'] = 'Tên lớp môn học đã tồn tại trong môn học này.';
        }
        if (!isset($errors['student_count']) && $totals['enrolled'] + $input['student_count'] > $subject['student_count']) {
            $errors['student_count'] = "Tổng sĩ số các lớp vượt số sinh viên của môn ({$subject['student_count']}).";
        }
        return $subject;
    }

    private function validateRegistration(array $input, ?int $timetableId = null): array
    {
        $errors = [];
        $subject = $this->collectSubjectErrors($input, $errors, $timetableId);
        $room = null;
        if ($subject !== null) {
            $room = $this->rooms($input, $subject, $input['classroom_id'], $timetableId)[0] ?? null;
            if ($room === null) {
                $number = $this->query('SELECT room_no FROM classrooms WHERE id = ?', [$input['classroom_id']])->fetchColumn();
                $errors['classroom_id'] = $number === false ? 'Hãy tìm và chọn phòng học.'
                    : "Phòng $number vừa được xếp cho lớp khác, hãy tìm lại.";
            }
        }
        if ($errors) {
            throw new ApiException(422, reset($errors), $errors);
        }
        return $room;
    }

    public function confirm(array $input, ?int $timetableId = null): array
    {
        return $this->validateRegistration($input, $timetableId);
    }

    public function register(array $input, int $userId): int
    {
        return $this->save($input, $userId, null);
    }

    public function update(array $input, int $userId, int $id): void
    {
        $this->save($input, $userId, $id);
    }

    private function save(array $input, int $userId, ?int $timetableId): int
    {
        $this->db->beginTransaction();
        try {
            // Lock in the same order before the first snapshot read. Both enrollment
            // for one subject and allocation of one room must be serialized.
            $this->query('SELECT id FROM subjects WHERE id = ? FOR UPDATE', [$input['subject_id']])->fetchColumn();
            $this->query('SELECT id FROM classrooms WHERE id = ? FOR UPDATE', [$input['classroom_id']])->fetchColumn();
            if ($timetableId !== null &&
                $this->query('SELECT id FROM timetables WHERE id = ? FOR UPDATE', [$timetableId])->fetchColumn() === false) {
                throw new ApiException(404, 'Không tìm thấy lịch học.');
            }
            $this->validateRegistration($input, $timetableId);
            $values = [$input['subject_id'], $input['class_name'], $input['student_count'], $input['classroom_id'],
                $input['week_day'], $input['start_lesson'], $input['end_lesson'], $userId];
            if ($timetableId === null) {
                $this->query(
                    'INSERT INTO timetables
                        (subject_id, class_name, student_count, classroom_id, week_day, start_lesson, end_lesson, user_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    $values
                );
                $id = (int) $this->db->lastInsertId();
            } else {
                $values[] = $timetableId;
                $this->query(
                    'UPDATE timetables SET subject_id = ?, class_name = ?, student_count = ?, classroom_id = ?,
                        week_day = ?, start_lesson = ?, end_lesson = ?, user_id = ? WHERE id = ?',
                    $values
                );
                $id = $timetableId;
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $message = 'Tên lớp môn học đã tồn tại trong môn học này.';
                throw new ApiException(422, $message, ['class_name' => $message]);
            }
            throw $exception;
        }
    }
}
