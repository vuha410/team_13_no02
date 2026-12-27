<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';

const SUBJECT_CREDITS = [1, 2, 3, 4, 5, 6];

const SUBJECT_EXAM_TYPE_LABELS = [
    1 => 'Tự luận',
    2 => 'Trắc nghiệm',
    3 => 'Vấn đáp',
    4 => 'Thực hành',
    5 => 'Đồ án / Bài tập lớn',
];

/**
 * Resolve the display label for a subject exam_type code.
 */
function subject_exam_type_label(int $examType): string
{
    return SUBJECT_EXAM_TYPE_LABELS[$examType] ?? 'Không xác định';
}

/**
 * Check whether a catalog code exists in an allowed lookup table.
 */
function subject_catalog_code_exists(PDO $pdo, string $table, string $code): bool
{
    if (!in_array($table, ['school_years', 'semesters'], true)) {
        throw new InvalidArgumentException('Unsupported subject catalog table.');
    }

    $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE code = :code LIMIT 1");
    $stmt->execute(['code' => $code]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Check whether a school_year_code exists in school_years.
 */
function subject_school_year_exists(PDO $pdo, string $code): bool
{
    return subject_catalog_code_exists($pdo, 'school_years', $code);
}

/**
 * Check whether a semester_code exists in semesters.
 */
function subject_semester_exists(PDO $pdo, string $code): bool
{
    return subject_catalog_code_exists($pdo, 'semesters', $code);
}

/**
 * Resolve submitted device codes against the devices table.
 * Returns a map of lowercase code => canonical code from devices.code.
 *
 * @param string[] $codes
 * @return array<string, string>
 */
function subject_existing_device_codes(PDO $pdo, array $codes): array
{
    $normalized = [];
    foreach ($codes as $code) {
        if (!is_string($code)) {
            continue;
        }
        $trimmed = trim($code);
        if ($trimmed === '') {
            continue;
        }
        $normalized[strtolower($trimmed)] = $trimmed;
    }

    if ($normalized === []) {
        return [];
    }

    $placeholders = [];
    $params = [];
    foreach (array_values($normalized) as $index => $code) {
        $paramName = 'code_' . $index;
        $placeholders[] = ':' . $paramName;
        $params[$paramName] = $code;
    }

    $sql = 'SELECT code FROM devices WHERE code IN (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $code) {
        $stmt->bindValue(':' . $name, $code, PDO::PARAM_STR);
    }
    $stmt->execute();

    $existing = [];
    foreach ($stmt->fetchAll() as $row) {
        $canonical = (string) $row['code'];
        $existing[strtolower($canonical)] = $canonical;
    }

    return $existing;
}

/**
 * Fetch a single subject record with joined catalog names and ordered required devices.
 */
function find_subject_by_id(PDO $pdo, int $id): ?array
{
    $detailStmt = $pdo->prepare(
        'SELECT s.id, s.name, s.teacher_name, s.credits, s.student_count, '
        . 's.exam_type, s.description, s.school_year_code, sy.name AS school_year_name, '
        . 's.semester_code, sem.name AS semester_name, s.created, s.updated '
        . 'FROM subjects s '
        . 'INNER JOIN school_years sy ON sy.code = s.school_year_code '
        . 'INNER JOIN semesters sem ON sem.code = s.semester_code '
        . 'WHERE s.id = :id'
    );
    $detailStmt->execute(['id' => $id]);
    $row = $detailStmt->fetch();
    if ($row === false) {
        return null;
    }

    $deviceStmt = $pdo->prepare(
        'SELECT d.code, d.name '
        . 'FROM subject_devices sd '
        . 'INNER JOIN devices d ON d.code = sd.device_code '
        . 'WHERE sd.subject_id = :subject_id '
        . 'ORDER BY d.sort_order ASC, d.id ASC'
    );
    $deviceStmt->execute(['subject_id' => $id]);

    $devices = [];
    foreach ($deviceStmt->fetchAll() as $deviceRow) {
        $devices[] = [
            'code' => (string) $deviceRow['code'],
            'name' => (string) $deviceRow['name'],
        ];
    }

    $examType = (int) $row['exam_type'];

    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'teacher_name' => (string) $row['teacher_name'],
        'credits' => (int) $row['credits'],
        'student_count' => (int) $row['student_count'],
        'exam_type' => $examType,
        'exam_type_label' => subject_exam_type_label($examType),
        'description' => (string) $row['description'],
        'school_year_code' => (string) $row['school_year_code'],
        'school_year_name' => (string) $row['school_year_name'],
        'semester_code' => (string) $row['semester_code'],
        'semester_name' => (string) $row['semester_name'],
        'devices' => $devices,
        'device_codes' => array_column($devices, 'code'),
        'device_names' => array_column($devices, 'name'),
        'created' => (string) $row['created'],
        'updated' => (string) $row['updated'],
    ];
}

/**
 * Normalize and deduplicate submitted device codes (case-insensitive) while preserving order.
 *
 * @param mixed $codes
 * @return string[]
 */
function subject_normalize_device_codes(array $codes): array
{
    $deviceCodes = [];
    foreach ($codes as $code) {
        if (!is_string($code)) {
            continue;
        }
        $trimmed = trim($code);
        if ($trimmed === '') {
            continue;
        }
        $key = strtolower($trimmed);
        if (!isset($deviceCodes[$key])) {
            $deviceCodes[$key] = $trimmed;
        }
    }

    return array_values($deviceCodes);
}

/**
 * Insert subject_devices mappings inside an active database transaction.
 *
 * @param string[] $deviceCodes
 */
function insert_subject_devices(PDO $pdo, int $subjectId, array $deviceCodes): void
{
    if ($deviceCodes === []) {
        return;
    }

    $insertDeviceStmt = $pdo->prepare(
        'INSERT INTO subject_devices (subject_id, device_code) '
        . 'VALUES (:subject_id, :device_code)'
    );
    foreach ($deviceCodes as $deviceCode) {
        $insertDeviceStmt->execute([
            'subject_id' => $subjectId,
            'device_code' => $deviceCode,
        ]);
    }
}

/**
 * Create a subject and its subject_devices mappings inside a single database transaction.
 *
 * @param array{
 *     name: string,
 *     teacher_name: string,
 *     credits: int,
 *     student_count: int,
 *     exam_type: int,
 *     description: string,
 *     school_year_code: string,
 *     semester_code: string,
 *     device_codes?: string[]
 * } $data
 */
function create_subject(PDO $pdo, array $data): array
{
    $uniqueDeviceCodes = subject_normalize_device_codes($data['device_codes'] ?? []);

    $pdo->beginTransaction();
    try {
        $insertSubjectStmt = $pdo->prepare(
            'INSERT INTO subjects '
            . '(name, teacher_name, credits, student_count, exam_type, description, school_year_code, semester_code) '
            . 'VALUES (:name, :teacher_name, :credits, :student_count, :exam_type, :description, :school_year_code, :semester_code)'
        );
        $insertSubjectStmt->execute([
            'name' => $data['name'],
            'teacher_name' => $data['teacher_name'],
            'credits' => $data['credits'],
            'student_count' => $data['student_count'],
            'exam_type' => $data['exam_type'],
            'description' => $data['description'],
            'school_year_code' => $data['school_year_code'],
            'semester_code' => $data['semester_code'],
        ]);

        $subjectId = (int) $pdo->lastInsertId();
        insert_subject_devices($pdo, $subjectId, $uniqueDeviceCodes);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return find_subject_by_id($pdo, $subjectId) ?? [
        'id' => $subjectId,
        'name' => $data['name'],
        'teacher_name' => $data['teacher_name'],
        'credits' => (int) $data['credits'],
        'student_count' => (int) $data['student_count'],
        'exam_type' => (int) $data['exam_type'],
        'exam_type_label' => subject_exam_type_label((int) $data['exam_type']),
        'description' => $data['description'],
        'school_year_code' => $data['school_year_code'],
        'semester_code' => $data['semester_code'],
        'devices' => [],
        'device_codes' => $uniqueDeviceCodes,
    ];
}

/**
 * Collect schedule-compatibility validation errors when updating a subject.
 *
 * Checks:
 * 1. student_count cannot be lowered below total students already scheduled in timetables.
 * 2. Changing school_year_code or semester_code cannot create a classroom/day/lesson collision
 *    with another subject's scheduled class in the target year/semester.
 *
 * @param array{school_year_code: string, semester_code: string} $currentSubject
 * @param array{student_count: int, school_year_code: string, semester_code: string} $data
 * @return array<string, string>
 */
function collect_subject_schedule_errors(
    PDO $pdo,
    int $subjectId,
    array $currentSubject,
    array $data
): array {
    $errors = [];

    $sumStmt = $pdo->prepare(
        'SELECT COALESCE(SUM(student_count), 0) FROM timetables WHERE subject_id = :subject_id'
    );
    $sumStmt->execute(['subject_id' => $subjectId]);
    $scheduledStudents = (int) $sumStmt->fetchColumn();

    if ((int) $data['student_count'] < $scheduledStudents) {
        $errors['student_count'] = sprintf(
            'Số sinh viên không được nhỏ hơn tổng sĩ số đã xếp lịch (%d).',
            $scheduledStudents
        );
    }

    $yearChanged = $data['school_year_code'] !== (string) $currentSubject['school_year_code'];
    $semesterChanged = $data['semester_code'] !== (string) $currentSubject['semester_code'];

    if ($yearChanged || $semesterChanged) {
        $conflictStmt = $pdo->prepare(
            'SELECT t1.class_name, c.room_no, t1.week_day, t1.start_lesson, t1.end_lesson, '
            . 't2.class_name AS conflict_class_name '
            . 'FROM timetables t1 '
            . 'INNER JOIN classrooms c ON c.id = t1.classroom_id '
            . 'INNER JOIN timetables t2 '
            . '    ON t2.classroom_id = t1.classroom_id '
            . '    AND t2.week_day = t1.week_day '
            . '    AND t2.subject_id <> t1.subject_id '
            . '    AND t2.start_lesson <= t1.end_lesson '
            . '    AND t2.end_lesson >= t1.start_lesson '
            . 'INNER JOIN subjects s2 '
            . '    ON s2.id = t2.subject_id '
            . '    AND s2.school_year_code = :school_year_code '
            . '    AND s2.semester_code = :semester_code '
            . 'WHERE t1.subject_id = :subject_id '
            . 'ORDER BY t1.id ASC, t2.id ASC '
            . 'LIMIT 1'
        );
        $conflictStmt->execute([
            'subject_id' => $subjectId,
            'school_year_code' => $data['school_year_code'],
            'semester_code' => $data['semester_code'],
        ]);
        $conflict = $conflictStmt->fetch();

        if ($conflict !== false) {
            $targetLabel = match (true) {
                $yearChanged && $semesterChanged => 'năm học/kỳ học',
                $yearChanged => 'năm học',
                default => 'kỳ học',
            };
            $conflictMessage = sprintf(
                'Không thể đổi %s vì lớp %s bị trùng phòng %s (Thứ %d, tiết %d–%d) với lớp %s.',
                $targetLabel,
                (string) $conflict['class_name'],
                (string) $conflict['room_no'],
                (int) $conflict['week_day'],
                (int) $conflict['start_lesson'],
                (int) $conflict['end_lesson'],
                (string) $conflict['conflict_class_name']
            );
            if ($yearChanged) {
                $errors['school_year_code'] = $conflictMessage;
            }
            if ($semesterChanged) {
                $errors['semester_code'] = $conflictMessage;
            }
        }
    }

    return $errors;
}

/**
 * Throw a 422 ApiException if updating a subject conflicts with existing timetables.
 *
 * @param array{school_year_code: string, semester_code: string} $currentSubject
 * @param array{student_count: int, school_year_code: string, semester_code: string} $data
 */
function assert_subject_schedule_compatible(
    PDO $pdo,
    int $subjectId,
    array $currentSubject,
    array $data
): void {
    $errors = collect_subject_schedule_errors($pdo, $subjectId, $currentSubject, $data);
    if ($errors !== []) {
        throw new ApiException(422, reset($errors), $errors);
    }
}

/**
 * Lock all classrooms currently used by a subject in ascending ID order to match
 * timetable_registration.php's lock order (subjects -> classrooms).
 */
function lock_subject_classrooms(PDO $pdo, int $subjectId): void
{
    $classroomStmt = $pdo->prepare(
        'SELECT DISTINCT classroom_id FROM timetables WHERE subject_id = :subject_id ORDER BY classroom_id ASC'
    );
    $classroomStmt->execute(['subject_id' => $subjectId]);
    $classroomIds = array_map('intval', $classroomStmt->fetchAll(PDO::FETCH_COLUMN));

    if ($classroomIds === []) {
        return;
    }

    $placeholders = implode(', ', array_fill(0, count($classroomIds), '?'));
    $lockRoomsStmt = $pdo->prepare(
        "SELECT id FROM classrooms WHERE id IN ($placeholders) ORDER BY id ASC FOR UPDATE"
    );
    foreach ($classroomIds as $index => $classroomId) {
        $lockRoomsStmt->bindValue($index + 1, $classroomId, PDO::PARAM_INT);
    }
    $lockRoomsStmt->execute();
}

/**
 * Update a subject and replace its subject_devices mappings inside a single database transaction.
 *
 * @param array{
 *     name: string,
 *     teacher_name: string,
 *     credits: int,
 *     student_count: int,
 *     exam_type: int,
 *     description: string,
 *     school_year_code: string,
 *     semester_code: string,
 *     device_codes?: string[]
 * } $data
 */
function update_subject(PDO $pdo, int $id, array $data): array
{
    $uniqueDeviceCodes = subject_normalize_device_codes($data['device_codes'] ?? []);

    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        // Match timetable_registration.php's lock order: subjects first, then classrooms (id ASC).
        $lockStmt = $pdo->prepare(
            'SELECT id, school_year_code, semester_code FROM subjects WHERE id = :id FOR UPDATE'
        );
        $lockStmt->execute(['id' => $id]);
        $currentSubject = $lockStmt->fetch();
        if ($currentSubject === false) {
            $pdo->rollBack();
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }

        lock_subject_classrooms($pdo, $id);
        assert_subject_schedule_compatible($pdo, $id, $currentSubject, $data);

        $updateSubjectStmt = $pdo->prepare(
            'UPDATE subjects '
            . 'SET name = :name, teacher_name = :teacher_name, credits = :credits, '
            . 'student_count = :student_count, exam_type = :exam_type, description = :description, '
            . 'school_year_code = :school_year_code, semester_code = :semester_code '
            . 'WHERE id = :id'
        );
        $updateSubjectStmt->execute([
            'name' => $data['name'],
            'teacher_name' => $data['teacher_name'],
            'credits' => $data['credits'],
            'student_count' => $data['student_count'],
            'exam_type' => $data['exam_type'],
            'description' => $data['description'],
            'school_year_code' => $data['school_year_code'],
            'semester_code' => $data['semester_code'],
            'id' => $id,
        ]);

        $deleteDevicesStmt = $pdo->prepare('DELETE FROM subject_devices WHERE subject_id = :subject_id');
        $deleteDevicesStmt->execute(['subject_id' => $id]);

        insert_subject_devices($pdo, $id, $uniqueDeviceCodes);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $updated = find_subject_by_id($pdo, $id);
    if ($updated === null) {
        throw new ApiException(404, 'Không tìm thấy môn học.');
    }

    return $updated;
}

/**
 * Search and paginate subjects with optional filters and eager-loaded required devices.
 *
 * @param array{
 *     school_year_code?: string|null,
 *     semester_code?: string|null,
 *     keyword?: string|null
 * } $filters
 */
function search_subjects(array $filters, int $page, int $perPage): array
{
    $perPage = max(1, min(100, $perPage));
    $maxSafePage = min(100000, intdiv(PHP_INT_MAX, $perPage) + 1);
    $page = max(1, min($maxSafePage, $page));

    $pdo = db();
    $conditions = [];
    $params = [];

    $schoolYearCode = trim((string) ($filters['school_year_code'] ?? ''));
    if ($schoolYearCode !== '') {
        $conditions[] = 's.school_year_code = :school_year_code';
        $params['school_year_code'] = [$schoolYearCode, PDO::PARAM_STR];
    }

    $semesterCode = trim((string) ($filters['semester_code'] ?? ''));
    if ($semesterCode !== '') {
        $conditions[] = 's.semester_code = :semester_code';
        $params['semester_code'] = [$semesterCode, PDO::PARAM_STR];
    }

    $keyword = trim((string) ($filters['keyword'] ?? ''));
    if ($keyword !== '') {
        // Escape LIKE wildcards so !, %, and _ in the keyword match literal characters.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
        $pattern = '%' . $escaped . '%';
        $conditions[] = "(s.name LIKE :keyword_name ESCAPE '!' OR s.teacher_name LIKE :keyword_teacher ESCAPE '!' OR s.description LIKE :keyword_description ESCAPE '!')";
        $params['keyword_name'] = [$pattern, PDO::PARAM_STR];
        $params['keyword_teacher'] = [$pattern, PDO::PARAM_STR];
        $params['keyword_description'] = [$pattern, PDO::PARAM_STR];
    }

    $joinSql = 'INNER JOIN school_years sy ON sy.code = s.school_year_code '
        . 'INNER JOIN semesters sem ON sem.code = s.semester_code';
    $whereSql = $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $countSql = 'SELECT COUNT(*) FROM subjects s ' . $joinSql . $whereSql;
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $name => [$value, $type]) {
        $countStmt->bindValue(':' . $name, $value, $type);
    }
    $countStmt->execute();
    $total = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $listSql = 'SELECT s.id, s.name, s.teacher_name, s.credits, s.student_count, '
        . 's.exam_type, s.description, s.school_year_code, sy.name AS school_year_name, '
        . 's.semester_code, sem.name AS semester_name, s.created, s.updated '
        . 'FROM subjects s '
        . $joinSql
        . $whereSql
        . ' ORDER BY s.id DESC LIMIT :limit OFFSET :offset';

    $listStmt = $pdo->prepare($listSql);
    foreach ($params as $name => [$value, $type]) {
        $listStmt->bindValue(':' . $name, $value, $type);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    $devicesBySubject = [];
    if ($rows !== []) {
        $subjectIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $idPlaceholders = [];
        $deviceParams = [];
        foreach ($subjectIds as $index => $subjectId) {
            $paramName = 'sid_' . $index;
            $idPlaceholders[] = ':' . $paramName;
            $deviceParams[$paramName] = $subjectId;
        }

        $deviceSql = 'SELECT sd.subject_id, d.code, d.name '
            . 'FROM subject_devices sd '
            . 'INNER JOIN devices d ON d.code = sd.device_code '
            . 'WHERE sd.subject_id IN (' . implode(', ', $idPlaceholders) . ') '
            . 'ORDER BY d.sort_order ASC, d.id ASC';
        $deviceStmt = $pdo->prepare($deviceSql);
        foreach ($deviceParams as $name => $subjectId) {
            $deviceStmt->bindValue(':' . $name, $subjectId, PDO::PARAM_INT);
        }
        $deviceStmt->execute();

        foreach ($deviceStmt->fetchAll() as $deviceRow) {
            $sid = (int) $deviceRow['subject_id'];
            $devicesBySubject[$sid][] = [
                'code' => (string) $deviceRow['code'],
                'name' => (string) $deviceRow['name'],
            ];
        }
    }

    $items = array_map(static function (array $row) use ($devicesBySubject): array {
        $id = (int) $row['id'];
        $examType = (int) $row['exam_type'];
        $devices = $devicesBySubject[$id] ?? [];

        return [
            'id' => $id,
            'name' => (string) $row['name'],
            'teacher_name' => (string) $row['teacher_name'],
            'credits' => (int) $row['credits'],
            'student_count' => (int) $row['student_count'],
            'exam_type' => $examType,
            'exam_type_label' => subject_exam_type_label($examType),
            'description' => (string) $row['description'],
            'school_year_code' => (string) $row['school_year_code'],
            'school_year_name' => (string) $row['school_year_name'],
            'semester_code' => (string) $row['semester_code'],
            'semester_name' => (string) $row['semester_name'],
            'devices' => $devices,
            'device_codes' => array_column($devices, 'code'),
            'device_names' => array_column($devices, 'name'),
            'created' => (string) $row['created'],
            'updated' => (string) $row['updated'],
        ];
    }, $rows);

    return [
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ],
    ];
}

/**
 * Delete a subject and its subject_devices mappings inside a transaction when not referenced in timetables.
 *
 * @return array{id: int, name: string, school_year_code: string, semester_code: string}
 */
function delete_subject(int $id): array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $existsStmt = $pdo->prepare(
            'SELECT id, name, school_year_code, semester_code FROM subjects WHERE id = :id'
        );
        $existsStmt->execute(['id' => $id]);
        $subject = $existsStmt->fetch();

        if ($subject === false) {
            $pdo->rollBack();
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }

        $scheduleStmt = $pdo->prepare('SELECT 1 FROM timetables WHERE subject_id = :id LIMIT 1');
        $scheduleStmt->execute(['id' => $id]);
        if ($scheduleStmt->fetchColumn() !== false) {
            $pdo->rollBack();
            throw new ApiException(
                422,
                'Môn học đã có lớp trong thời khóa biểu, không thể xóa.',
                ['id' => 'Môn học đã có lớp trong thời khóa biểu, không thể xóa.']
            );
        }

        $deleteDevicesStmt = $pdo->prepare('DELETE FROM subject_devices WHERE subject_id = :id');
        $deleteDevicesStmt->execute(['id' => $id]);

        $deleteSubjectStmt = $pdo->prepare('DELETE FROM subjects WHERE id = :id');
        $deleteSubjectStmt->execute(['id' => $id]);

        $pdo->commit();

        return [
            'id' => (int) $subject['id'],
            'name' => (string) $subject['name'],
            'school_year_code' => (string) $subject['school_year_code'],
            'semester_code' => (string) $subject['semester_code'],
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1451) {
            throw new ApiException(
                422,
                'Môn học đã có lớp trong thời khóa biểu, không thể xóa.',
                ['id' => 'Môn học đã có lớp trong thời khóa biểu, không thể xóa.']
            );
        }
        throw $exception;
    }
}
