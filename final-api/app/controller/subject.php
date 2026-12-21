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

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE']);
    require_admin();

    if ($method === 'GET') {
        $parsed = parse_subject_search_query($_GET);
        $result = search_subjects($parsed['filters'], $parsed['page'], $parsed['per_page']);
        json_response(true, 'Đã tải danh sách môn học.', $result);
    }

    $rawId = $_GET['id'] ?? null;
    if ($rawId === null) {
        $body = read_json_body();
        $rawId = $body['id'] ?? null;
    }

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

    delete_subject($id);
    json_response(true, 'Đã xóa môn học thành công.', null);
}
