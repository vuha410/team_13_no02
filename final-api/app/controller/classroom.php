<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/classroom.php';

const CLASSROOM_MAX_PAGE = 100000;

/**
 * Parse and validate an optional positive integer query/body parameter.
 */
function parse_optional_positive_int(mixed $value, string $field, string $errorMessage): ?int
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
 * Parse and validate classroom status filters (0 or 1).
 *
 * @return int[]
 */
function parse_classroom_statuses(mixed $rawStatuses): array
{
    if ($rawStatuses === null || $rawStatuses === '' || $rawStatuses === []) {
        return [];
    }

    $items = is_array($rawStatuses)
        ? $rawStatuses
        : (is_string($rawStatuses) ? explode(',', $rawStatuses) : null);

    if ($items === null) {
        throw new ApiException(422, 'Trạng thái phòng học không hợp lệ.', [
            'statuses' => 'Danh sách trạng thái phải là mảng hoặc chuỗi phân cách bằng dấu phẩy.',
        ]);
    }

    $statuses = [];
    foreach ($items as $item) {
        if (is_string($item)) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
        }
        if ((!is_int($item) && !is_string($item))
            || filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1]]) === false
        ) {
            throw new ApiException(422, 'Trạng thái phòng học không hợp lệ.', [
                'statuses' => 'Trạng thái chỉ chấp nhận giá trị 0 hoặc 1.',
            ]);
        }
        $statuses[(int) $item] = (int) $item;
    }

    return array_values($statuses);
}

/**
 * Validate GET query parameters for classroom search and return normalized filters and pagination.
 */
function parse_classroom_search_query(array $query): array
{
    $page = parse_optional_positive_int(
        $query['page'] ?? 1,
        'page',
        'Trang không hợp lệ (tối đa ' . CLASSROOM_MAX_PAGE . ').'
    ) ?? 1;
    if ($page > CLASSROOM_MAX_PAGE) {
        throw new ApiException(422, 'Please check your input.', [
            'page' => 'Trang không hợp lệ (tối đa ' . CLASSROOM_MAX_PAGE . ').',
        ]);
    }

    $perPage = parse_optional_positive_int(
        $query['per_page'] ?? 10,
        'per_page',
        'Số dòng mỗi trang chỉ chấp nhận 10 hoặc 20.'
    ) ?? 10;
    if (!in_array($perPage, [10, 20], true)) {
        throw new ApiException(422, 'Số dòng mỗi trang chỉ chấp nhận 10 hoặc 20.', [
            'per_page' => 'Số dòng mỗi trang chỉ chấp nhận 10 hoặc 20.',
        ]);
    }

    $buildingId = parse_optional_positive_int(
        $query['building_id'] ?? null,
        'building_id',
        'Mã giảng đường phải là số nguyên dương.'
    );

    $minCapacity = parse_optional_positive_int(
        $query['min_capacity'] ?? null,
        'min_capacity',
        'Số chỗ tối thiểu phải là số nguyên dương (>= 1).'
    );

    $statuses = parse_classroom_statuses($query['statuses'] ?? null);

    $keyword = $query['keyword'] ?? ($query['q'] ?? '');
    if (!is_string($keyword) || !mb_check_encoding($keyword, 'UTF-8') || mb_strlen($keyword, 'UTF-8') > 100) {
        throw new ApiException(422, 'Từ khóa tìm kiếm không hợp lệ.', [
            'keyword' => 'Từ khóa phải là chuỗi UTF-8 hợp lệ và không vượt quá 100 ký tự.',
        ]);
    }

    return [
        'filters' => [
            'building_id' => $buildingId,
            'min_capacity' => $minCapacity,
            'statuses' => $statuses,
            'keyword' => trim($keyword),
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
        $parsed = parse_classroom_search_query($_GET);
        $result = search_classrooms($parsed['filters'], $parsed['page'], $parsed['per_page']);
        json_response(true, 'Classrooms loaded.', $result);
    }

    $rawId = $_GET['id'] ?? null;
    if ($rawId === null) {
        $body = read_json_body();
        $rawId = $body['id'] ?? null;
    }

    $id = parse_optional_positive_int(
        $rawId,
        'id',
        'ID phòng học phải là số nguyên dương.'
    );
    if ($id === null) {
        throw new ApiException(422, 'Thiếu ID phòng học.', [
            'id' => 'Vui lòng cung cấp ID phòng học.',
        ]);
    }

    delete_classroom($id);
    json_response(true, 'Xóa phòng học thành công.', null);
}
