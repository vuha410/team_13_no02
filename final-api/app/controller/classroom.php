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

/**
 * Parse and validate a required positive classroom ID.
 */
function require_classroom_id(mixed $rawId): int
{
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
    return $id;
}

/**
 * Validate and normalize JSON body fields for classroom registration or update.
 *
 * @return array{
 *     room_no: string,
 *     building_id: int,
 *     seats: int,
 *     available_flag: int,
 *     device_codes: string[]
 * }
 */
function parse_classroom_registration_input(array $input, ?int $excludeClassroomId = null): array
{
    $errors = [];

    // 1. room_no: required trimmed string, <= 20 chars, ASCII letters/digits/hyphens, unique
    $rawRoomNo = $input['room_no'] ?? '';
    $roomNo = '';
    if (!is_string($rawRoomNo)) {
        $errors['room_no'] = 'Hãy nhập số phòng.';
    } else {
        $roomNo = trim($rawRoomNo);
        if ($roomNo === '') {
            $errors['room_no'] = 'Hãy nhập số phòng.';
        } elseif (mb_strlen($roomNo, 'UTF-8') > 20) {
            $errors['room_no'] = 'Không nhập quá 20 ký tự.';
        } elseif (!preg_match('/^[A-Za-z0-9-]+$/', $roomNo)) {
            $errors['room_no'] = 'Số phòng chỉ gồm chữ, số và dấu gạch ngang.';
        } elseif (classroom_room_no_exists($roomNo, $excludeClassroomId)) {
            $errors['room_no'] = 'Số phòng đã tồn tại.';
        }
    }

    // 2. building_id: required positive integer, must exist in buildings
    $rawBuildingId = $input['building_id'] ?? null;
    $buildingId = null;
    if ($rawBuildingId === null || (is_string($rawBuildingId) && trim($rawBuildingId) === '')) {
        $errors['building_id'] = 'Hãy chọn giảng đường.';
    } else {
        $buildingValid = false;
        if (is_int($rawBuildingId)) {
            $buildingValid = $rawBuildingId >= 1;
            $buildingId = $rawBuildingId;
        } elseif (is_string($rawBuildingId)) {
            $trimmedBuilding = trim($rawBuildingId);
            if (ctype_digit($trimmedBuilding)) {
                $parsed = filter_var($trimmedBuilding, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($parsed !== false) {
                    $buildingValid = true;
                    $buildingId = (int) $parsed;
                }
            }
        }
        if (!$buildingValid || $buildingId === null || !classroom_building_exists($buildingId)) {
            $errors['building_id'] = 'Giảng đường không hợp lệ.';
        }
    }

    // 3. seats: required integer 1..500 inclusive
    $rawSeats = $input['seats'] ?? null;
    $seats = null;
    if ($rawSeats === null || $rawSeats === '') {
        $errors['seats'] = 'Hãy nhập số chỗ ngồi.';
    } else {
        $seatsValid = false;
        if (is_int($rawSeats)) {
            $seatsValid = $rawSeats >= 1 && $rawSeats <= 500;
            $seats = $rawSeats;
        } elseif (is_string($rawSeats)) {
            $trimmedSeats = trim($rawSeats);
            if ($trimmedSeats !== '' && preg_match('/^[0-9]+$/', $trimmedSeats) === 1) {
                $parsed = filter_var($trimmedSeats, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1, 'max_range' => 500],
                ]);
                if ($parsed !== false) {
                    $seatsValid = true;
                    $seats = (int) $parsed;
                }
            }
        }
        if (!$seatsValid || $seats === null) {
            $errors['seats'] = 'Số chỗ ngồi phải là số nguyên từ 1 đến 500.';
        }
    }

    // 4. available_flag: boolean or 0/1 (default 1 when omitted or null)
    $availableFlag = 1;
    if (array_key_exists('available_flag', $input) && $input['available_flag'] !== null) {
        $rawFlag = $input['available_flag'];
        if (is_bool($rawFlag)) {
            $availableFlag = $rawFlag ? 1 : 0;
        } elseif (is_int($rawFlag) && ($rawFlag === 0 || $rawFlag === 1)) {
            $availableFlag = $rawFlag;
        } elseif (is_string($rawFlag) && ($rawFlag === '0' || $rawFlag === '1')) {
            $availableFlag = (int) $rawFlag;
        } else {
            $errors['available_flag'] = 'Trạng thái khả dụng chỉ chấp nhận giá trị 0, 1 hoặc boolean.';
        }
    }

    // 5. device_codes (or devices): optional array of valid device codes
    $deviceField = array_key_exists('device_codes', $input)
        ? 'device_codes'
        : (array_key_exists('devices', $input) ? 'devices' : 'device_codes');
    $rawDevices = $input[$deviceField] ?? null;
    $deviceCodes = [];

    if ($rawDevices !== null) {
        if (!is_array($rawDevices) || $rawDevices !== array_values($rawDevices)) {
            $errors[$deviceField] = 'Thiết bị không hợp lệ.';
        } else {
            $deduped = [];
            $invalidItem = false;
            foreach ($rawDevices as $item) {
                if (!is_string($item)) {
                    $invalidItem = true;
                    break;
                }
                $trimmedCode = trim($item);
                if ($trimmedCode === '' || mb_strlen($trimmedCode, 'UTF-8') > 10) {
                    $invalidItem = true;
                    break;
                }
                $deduped[strtolower($trimmedCode)] = $trimmedCode;
            }

            if ($invalidItem) {
                $errors[$deviceField] = 'Thiết bị không hợp lệ.';
            } elseif ($deduped !== []) {
                $existingMap = find_existing_device_codes(array_values($deduped));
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
                    $errors[$deviceField] = 'Thiết bị không hợp lệ.';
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
        'room_no' => $roomNo,
        'building_id' => $buildingId,
        'seats' => $seats,
        'available_flag' => $availableFlag,
        'device_codes' => $deviceCodes,
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);
    require_admin();

    if ($method === 'GET') {
        if (array_key_exists('id', $_GET)) {
            $id = require_classroom_id($_GET['id']);
            $classroom = find_classroom_by_id($id);
            if ($classroom === null) {
                throw new ApiException(404, 'Không tìm thấy phòng học.');
            }
            json_response(true, 'Đã tải thông tin phòng học.', $classroom);
        }

        $parsed = parse_classroom_search_query($_GET);
        $result = search_classrooms($parsed['filters'], $parsed['page'], $parsed['per_page']);
        json_response(true, 'Classrooms loaded.', $result);
    }

    if ($method === 'POST') {
        $action = $_GET['action'] ?? 'register';
        if (!in_array($action, ['confirm', 'register'], true)) {
            throw new ApiException(400, 'Thao tác không hợp lệ.');
        }

        $validated = parse_classroom_registration_input(read_json_body());
        if ($action === 'confirm') {
            json_response(true, 'Dữ liệu hợp lệ.');
        }

        $created = create_classroom(
            $validated['room_no'],
            $validated['building_id'],
            $validated['seats'],
            $validated['available_flag'],
            $validated['device_codes']
        );
        json_response(true, 'Bạn đã đăng ký thành công phòng học.', $created, 201);
    }

    if ($method === 'PUT') {
        $id = require_classroom_id($_GET['id'] ?? null);
        if (find_classroom_by_id($id) === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $action = $_GET['action'] ?? null;
        if (!in_array($action, ['confirm', 'update'], true)) {
            throw new ApiException(400, 'Thao tác không hợp lệ.');
        }

        $validated = parse_classroom_registration_input(read_json_body(), $id);
        if ($action === 'confirm') {
            json_response(true, 'Dữ liệu hợp lệ.');
        }

        $updated = update_classroom(
            $id,
            $validated['room_no'],
            $validated['building_id'],
            $validated['seats'],
            $validated['available_flag'],
            $validated['device_codes']
        );
        json_response(true, 'Bạn đã cập nhật thành công phòng học.', $updated);
    }

    $rawId = $_GET['id'] ?? null;
    if ($rawId === null) {
        $body = read_json_body();
        $rawId = $body['id'] ?? null;
    }

    $id = require_classroom_id($rawId);
    delete_classroom($id);
    json_response(true, 'Xóa phòng học thành công.', null);
}
