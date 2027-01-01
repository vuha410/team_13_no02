<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/subject.php';

const SUBJECT_MAX_PAGE = 100000;

/**
 * Parse and validate an optional positive integer query/body parameter.
 */
function parse_subject_positive_int(mixed $value, string $field, string $errorMessage): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    if (is_string($value)) {
        $value = trim($value);
        if ($value === '' || !ctype_digit($value)) {
            throw new ApiException(422, $errorMessage, [$field => $errorMessage]);
        }
    } elseif (!is_int($value)) {
        throw new ApiException(422, $errorMessage, [$field => $errorMessage]);
    }

    $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($parsed === false) {
        throw new ApiException(422, $errorMessage, [$field => $errorMessage]);
    }

    return (int) $parsed;
}

/**
 * Parse and validate an optional short string filter parameter.
 */
function parse_subject_optional_string(
    mixed $value,
    string $field,
    int $maxLength,
    string $errorMessage
): string {
    if ($value === null) {
        return '';
    }
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new ApiException(422, $errorMessage, [$field => $errorMessage]);
    }

    $trimmed = trim($value);
    if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
        throw new ApiException(422, $errorMessage, [$field => $errorMessage]);
    }

    return $trimmed;
}

/**
 * Validate GET query parameters for subject search and return normalized filters and pagination.
 */
function parse_subject_search_query(array $query): array
{
    $pageError = 'Trang không hợp lệ (tối đa ' . SUBJECT_MAX_PAGE . ').';
    $page = parse_subject_positive_int($query['page'] ?? 1, 'page', $pageError) ?? 1;
    if ($page > SUBJECT_MAX_PAGE) {
        throw new ApiException(422, $pageError, ['page' => $pageError]);
    }

    $perPageError = 'Số dòng mỗi trang chỉ chấp nhận 10 hoặc 20.';
    $perPage = parse_subject_positive_int($query['per_page'] ?? 10, 'per_page', $perPageError) ?? 10;
    if (!in_array($perPage, [10, 20], true)) {
        throw new ApiException(422, $perPageError, ['per_page' => $perPageError]);
    }

    $schoolYearCode = parse_subject_optional_string(
        $query['school_year_code'] ?? null,
        'school_year_code',
        10,
        'Mã năm học không hợp lệ.'
    );

    $semesterCode = parse_subject_optional_string(
        $query['semester_code'] ?? null,
        'semester_code',
        10,
        'Mã kỳ học không hợp lệ.'
    );

    $keyword = parse_subject_optional_string(
        $query['keyword'] ?? ($query['q'] ?? ''),
        'keyword',
        100,
        'Từ khóa tìm kiếm không hợp lệ (tối đa 100 ký tự).'
    );

    return [
        'filters' => [
            'school_year_code' => $schoolYearCode,
            'semester_code' => $semesterCode,
            'keyword' => $keyword,
        ],
        'page' => $page,
        'per_page' => $perPage,
    ];
}

/**
 * Parse and validate an integer value within an inclusive range.
 */
function parse_subject_int_in_range(mixed $value, int $min, int $max): ?int
{
    if (is_int($value)) {
        return ($value >= $min && $value <= $max) ? $value : null;
    }

    if (is_string($value)) {
        $trimmed = trim($value);
        if ($trimmed !== '' && preg_match('/^[0-9]+$/D', $trimmed) === 1) {
            $parsed = filter_var($trimmed, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => $min, 'max_range' => $max],
            ]);
            if ($parsed !== false) {
                return (int) $parsed;
            }
        }
    }

    return null;
}

/**
 * Trim leading and trailing Unicode whitespace (including U+00A0) while keeping inner newlines.
 */
function subject_mb_trim(string $value): string
{
    if (function_exists('mb_trim')) {
        return mb_trim($value);
    }

    return preg_replace('/^[\s\p{Z}\x{0085}\x{200B}\x{FEFF}]+|[\s\p{Z}\x{0085}\x{200B}\x{FEFF}]+$/u', '', $value) ?? trim($value);
}

/**
 * Validate and normalize a required trimmed UTF-8 text field with a max length.
 */
function parse_subject_required_text(
    mixed $rawValue,
    int $maxLength,
    string $requiredMessage,
    string $maxLengthMessage,
    array &$errors,
    string $field
): string {
    if (!is_string($rawValue) || !mb_check_encoding($rawValue, 'UTF-8')) {
        $errors[$field] = $requiredMessage;
        return '';
    }

    $trimmed = subject_mb_trim($rawValue);
    if ($trimmed === '') {
        $errors[$field] = $requiredMessage;
        return '';
    }

    if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
        $errors[$field] = $maxLengthMessage;
        return $trimmed;
    }

    return $trimmed;
}

/**
 * Validate and normalize subject registration/update input fields (reusable for No9 and No10).
 *
 * @return array{
 *     school_year_code: string,
 *     semester_code: string,
 *     name: string,
 *     teacher_name: string,
 *     credits: int,
 *     student_count: int,
 *     exam_type: int,
 *     description: string,
 *     device_codes: string[]
 * }
 */
function parse_subject_input(array $input, PDO $pdo): array
{
    $errors = [];

    // 1. school_year_code: required, must exist in school_years
    $rawSchoolYear = $input['school_year_code'] ?? null;
    $schoolYearCode = '';
    if ($rawSchoolYear === null || (is_string($rawSchoolYear) && subject_mb_trim($rawSchoolYear) === '')) {
        $errors['school_year_code'] = 'Hãy chọn năm học.';
    } elseif (!is_string($rawSchoolYear) || !mb_check_encoding($rawSchoolYear, 'UTF-8')) {
        $errors['school_year_code'] = 'Năm học không hợp lệ.';
    } else {
        $schoolYearCode = subject_mb_trim($rawSchoolYear);
        if (mb_strlen($schoolYearCode, 'UTF-8') > 10 || !subject_school_year_exists($pdo, $schoolYearCode)) {
            $errors['school_year_code'] = 'Năm học không hợp lệ.';
        }
    }

    // 2. semester_code: required, must exist in semesters
    $rawSemester = $input['semester_code'] ?? null;
    $semesterCode = '';
    if ($rawSemester === null || (is_string($rawSemester) && subject_mb_trim($rawSemester) === '')) {
        $errors['semester_code'] = 'Hãy chọn kỳ học.';
    } elseif (!is_string($rawSemester) || !mb_check_encoding($rawSemester, 'UTF-8')) {
        $errors['semester_code'] = 'Kỳ học không hợp lệ.';
    } else {
        $semesterCode = subject_mb_trim($rawSemester);
        if (mb_strlen($semesterCode, 'UTF-8') > 10 || !subject_semester_exists($pdo, $semesterCode)) {
            $errors['semester_code'] = 'Kỳ học không hợp lệ.';
        }
    }

    // 3. name: required trimmed string <= 100 chars
    $name = parse_subject_required_text(
        $input['name'] ?? null,
        100,
        'Hãy nhập tên môn học.',
        'Không nhập quá 100 ký tự.',
        $errors,
        'name'
    );

    // 4. teacher_name: required trimmed string <= 100 chars
    $teacherName = parse_subject_required_text(
        $input['teacher_name'] ?? null,
        100,
        'Hãy nhập giáo viên phụ trách.',
        'Không nhập quá 100 ký tự.',
        $errors,
        'teacher_name'
    );

    // 5. credits: required integer in {1..6}
    $rawCredits = $input['credits'] ?? null;
    $credits = null;
    if ($rawCredits === null || (is_string($rawCredits) && trim($rawCredits) === '')) {
        $errors['credits'] = 'Hãy chọn số tín chỉ.';
    } else {
        $credits = parse_subject_int_in_range($rawCredits, 1, 6);
        if ($credits === null || !in_array($credits, SUBJECT_CREDITS, true)) {
            $errors['credits'] = 'Hãy chọn số tín chỉ.';
        }
    }

    // 6. student_count: required integer in 1..1000
    $rawStudentCount = $input['student_count'] ?? null;
    $studentCount = null;
    if ($rawStudentCount === null || (is_string($rawStudentCount) && trim($rawStudentCount) === '')) {
        $errors['student_count'] = 'Hãy nhập số sinh viên.';
    } else {
        $studentCount = parse_subject_int_in_range($rawStudentCount, 1, 1000);
        if ($studentCount === null) {
            $errors['student_count'] = 'Số sinh viên phải là số nguyên từ 1 đến 1000.';
        }
    }

    // 7. exam_type: required integer in {1..5}
    $rawExamType = $input['exam_type'] ?? null;
    $examType = null;
    if ($rawExamType === null || (is_string($rawExamType) && trim($rawExamType) === '')) {
        $errors['exam_type'] = 'Hãy chọn hình thức thi.';
    } else {
        $examType = parse_subject_int_in_range($rawExamType, 1, 5);
        if ($examType === null || !array_key_exists($examType, SUBJECT_EXAM_TYPE_LABELS)) {
            $errors['exam_type'] = 'Hãy chọn hình thức thi.';
        }
    }

    // 8. description: required trimmed string <= 500 chars
    $description = parse_subject_required_text(
        $input['description'] ?? null,
        500,
        'Hãy nhập thông tin ngắn gọn.',
        'Không nhập quá 500 ký tự.',
        $errors,
        'description'
    );

    // 9. device_codes: optional array of valid device codes
    $rawDevices = $input['device_codes'] ?? null;
    $deviceCodes = [];
    if ($rawDevices !== null) {
        $isList = is_array($rawDevices) && (
            function_exists('array_is_list')
                ? array_is_list($rawDevices)
                : ($rawDevices === [] || array_keys($rawDevices) === range(0, count($rawDevices) - 1))
        );
        if (!$isList) {
            $errors['device_codes'] = 'Thiết bị không hợp lệ.';
        } else {
            $deduped = [];
            $invalidItem = false;
            foreach ($rawDevices as $item) {
                if (!is_string($item) || !mb_check_encoding($item, 'UTF-8')) {
                    $invalidItem = true;
                    break;
                }
                $trimmedCode = subject_mb_trim($item);
                if ($trimmedCode === '' || mb_strlen($trimmedCode, 'UTF-8') > 10) {
                    $invalidItem = true;
                    break;
                }
                $deduped[strtolower($trimmedCode)] ??= $trimmedCode;
            }

            if ($invalidItem) {
                $errors['device_codes'] = 'Thiết bị không hợp lệ.';
            } elseif ($deduped !== []) {
                $existingMap = subject_existing_device_codes($pdo, array_values($deduped));
                $hasMissing = false;
                $canonicalCodes = [];
                foreach ($deduped as $lower => $submitted) {
                    if (!isset($existingMap[$lower])) {
                        $hasMissing = true;
                        break;
                    }
                    $canonicalCodes[] = $existingMap[$lower];
                }
                if ($hasMissing) {
                    $errors['device_codes'] = 'Thiết bị không hợp lệ.';
                } else {
                    $deviceCodes = array_values(array_unique($canonicalCodes));
                }
            }
        }
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
    }

    return [
        'school_year_code' => $schoolYearCode,
        'semester_code' => $semesterCode,
        'name' => $name,
        'teacher_name' => $teacherName,
        'credits' => $credits,
        'student_count' => $studentCount,
        'exam_type' => $examType,
        'description' => $description,
        'device_codes' => $deviceCodes,
    ];
}

/**
 * Parse and validate a required positive subject ID.
 */
function require_subject_id(mixed $rawId): int
{
    $id = parse_subject_positive_int(
        $rawId,
        'id',
        'ID môn học phải là số nguyên dương.'
    );
    if ($id === null) {
        throw new ApiException(422, 'Thiếu ID môn học.', [
            'id' => 'Vui lòng cung cấp ID môn học.',
        ]);
    }

    return $id;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);
    // No15 shares only the bare detail URL with the admin API.
    if ($method === 'GET' && array_keys($_GET) === ['id'] && current_admin() === null) {
        require_user();
        require_once __DIR__ . '/../model/timetable.php';
        $detail = (new TimetableModel(db()))->subjectDetail(require_subject_id($_GET['id']));
        if ($detail === null) {
            throw new ApiException(404, 'Không tìm thấy dữ liệu.');
        }
        json_response(true, 'Đã tải thông tin môn học.', $detail);
    }

    require_admin();

    if ($method === 'GET') {
        if (array_key_exists('id', $_GET)) {
            $id = require_subject_id($_GET['id']);
            $subject = find_subject_by_id(db(), $id);
            if ($subject === null) {
                throw new ApiException(404, 'Không tìm thấy môn học.');
            }
            json_response(true, 'Đã tải thông tin môn học.', $subject);
        }

        $parsed = parse_subject_search_query($_GET);
        $result = search_subjects($parsed['filters'], $parsed['page'], $parsed['per_page']);
        json_response(true, 'Đã tải danh sách môn học.', $result);
    }

    if ($method === 'POST') {
        $action = $_GET['action'] ?? 'register';
        if (!is_string($action) || !in_array($action, ['confirm', 'register'], true)) {
            throw new ApiException(400, 'Thao tác không hợp lệ.');
        }

        $pdo = db();
        $validated = parse_subject_input(read_json_body(), $pdo);

        if ($action === 'confirm') {
            json_response(true, 'Dữ liệu hợp lệ.');
        }

        $created = create_subject($pdo, $validated);
        json_response(true, 'Bạn đã đăng ký thành công môn học.', $created, 201);
    }

    if ($method === 'PUT') {
        $id = require_subject_id($_GET['id'] ?? null);
        $pdo = db();
        $existing = find_subject_by_id($pdo, $id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }

        $action = $_GET['action'] ?? null;
        if (!is_string($action) || !in_array($action, ['confirm', 'update'], true)) {
            throw new ApiException(400, 'Thao tác không hợp lệ.');
        }

        $validated = parse_subject_input(read_json_body(), $pdo);
        assert_subject_schedule_compatible($pdo, $id, $existing, $validated);

        if ($action === 'confirm') {
            json_response(true, 'Dữ liệu hợp lệ.');
        }

        $updated = update_subject($pdo, $id, $validated);
        json_response(true, 'Bạn đã cập nhật thành công môn học.', $updated);
    }

    $rawId = $_GET['id'] ?? null;
    if ($rawId === null) {
        $body = read_json_body();
        $rawId = $body['id'] ?? null;
    }

    $id = require_subject_id($rawId);
    delete_subject($id);
    json_response(true, 'Đã xóa môn học thành công.', null);
}
