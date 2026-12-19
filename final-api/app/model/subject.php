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
    $deviceCodes = [];
    foreach ($data['device_codes'] ?? [] as $code) {
        if (!is_string($code)) {
            continue;
        }
        $trimmed = trim($code);
        if ($trimmed === '') {
            continue;
        }
        $deviceCodes[strtolower($trimmed)] = $trimmed;
    }
    $uniqueDeviceCodes = array_values($deviceCodes);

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

        if ($uniqueDeviceCodes !== []) {
            $insertDeviceStmt = $pdo->prepare(
                'INSERT INTO subject_devices (subject_id, device_code) '
                . 'VALUES (:subject_id, :device_code)'
            );
            foreach ($uniqueDeviceCodes as $deviceCode) {
                $insertDeviceStmt->execute([
                    'subject_id' => $subjectId,
                    'device_code' => $deviceCode,
                ]);
            }
        }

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
