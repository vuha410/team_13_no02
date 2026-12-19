<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';

/**
 * Search and paginate classrooms with optional filters and eager-loaded devices.
 *
 * @param array{
 *     building_id?: int|null,
 *     min_capacity?: int|null,
 *     statuses?: int[],
 *     keyword?: string
 * } $filters
 */
function search_classrooms(array $filters, int $page, int $perPage): array
{
    $perPage = max(1, min(100, $perPage));
    $maxSafePage = min(100000, intdiv(PHP_INT_MAX, $perPage) + 1);
    $page = max(1, min($maxSafePage, $page));

    $pdo = db();
    $conditions = [];
    $params = [];

    if (isset($filters['building_id']) && $filters['building_id'] !== null) {
        $conditions[] = 'c.building_id = :building_id';
        $params['building_id'] = [(int) $filters['building_id'], PDO::PARAM_INT];
    }

    if (isset($filters['min_capacity']) && $filters['min_capacity'] !== null) {
        $conditions[] = 'c.seats >= :min_capacity';
        $params['min_capacity'] = [(int) $filters['min_capacity'], PDO::PARAM_INT];
    }

    if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
        $statusPlaceholders = [];
        foreach (array_values($filters['statuses']) as $index => $status) {
            $paramName = 'status_' . $index;
            $statusPlaceholders[] = ':' . $paramName;
            $params[$paramName] = [(int) $status, PDO::PARAM_INT];
        }
        $conditions[] = 'c.available_flag IN (' . implode(', ', $statusPlaceholders) . ')';
    }

    $keyword = trim((string) ($filters['keyword'] ?? ''));
    if ($keyword !== '') {
        // Escape LIKE wildcards so % and _ in the keyword are treated as literal characters.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
        $conditions[] = "c.room_no LIKE :keyword ESCAPE '!'";
        $params['keyword'] = ['%' . $escaped . '%', PDO::PARAM_STR];
    }

    $whereSql = $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $countSql = 'SELECT COUNT(*) FROM classrooms c' . $whereSql;
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $name => [$value, $type]) {
        $countStmt->bindValue(':' . $name, $value, $type);
    }
    $countStmt->execute();
    $total = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $listSql = 'SELECT c.id, c.room_no, c.building_id, b.code AS building_code, '
        . 'b.name AS building_name, c.seats, c.available_flag, c.created, c.updated '
        . 'FROM classrooms c '
        . 'INNER JOIN buildings b ON b.id = c.building_id'
        . $whereSql
        . ' ORDER BY c.id DESC LIMIT :limit OFFSET :offset';

    $listStmt = $pdo->prepare($listSql);
    foreach ($params as $name => [$value, $type]) {
        $listStmt->bindValue(':' . $name, $value, $type);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    $devicesByClassroom = [];
    if ($rows !== []) {
        $classroomIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $idPlaceholders = [];
        $deviceStmtParams = [];
        foreach ($classroomIds as $index => $classroomId) {
            $paramName = 'cid_' . $index;
            $idPlaceholders[] = ':' . $paramName;
            $deviceStmtParams[$paramName] = $classroomId;
        }

        $deviceSql = 'SELECT cd.classroom_id, d.code, d.name '
            . 'FROM classroom_devices cd '
            . 'INNER JOIN devices d ON d.code = cd.device_code '
            . 'WHERE cd.classroom_id IN (' . implode(', ', $idPlaceholders) . ') '
            . 'ORDER BY d.sort_order ASC, d.id ASC';
        $deviceStmt = $pdo->prepare($deviceSql);
        foreach ($deviceStmtParams as $name => $classroomId) {
            $deviceStmt->bindValue(':' . $name, $classroomId, PDO::PARAM_INT);
        }
        $deviceStmt->execute();

        foreach ($deviceStmt->fetchAll() as $deviceRow) {
            $cid = (int) $deviceRow['classroom_id'];
            $devicesByClassroom[$cid][] = [
                'code' => (string) $deviceRow['code'],
                'name' => (string) $deviceRow['name'],
            ];
        }
    }

    $items = array_map(static function (array $row) use ($devicesByClassroom): array {
        $id = (int) $row['id'];
        return [
            'id' => $id,
            'room_no' => (string) $row['room_no'],
            'building_id' => (int) $row['building_id'],
            'building_code' => (string) $row['building_code'],
            'building_name' => (string) $row['building_name'],
            'seats' => (int) $row['seats'],
            'available_flag' => (int) $row['available_flag'],
            'devices' => $devicesByClassroom[$id] ?? [],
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
 * Delete a classroom and its device mappings if it is not referenced by any timetable.
 */
function delete_classroom(int $id): void
{
    $pdo = db();

    $existsStmt = $pdo->prepare('SELECT id FROM classrooms WHERE id = :id');
    $existsStmt->execute(['id' => $id]);
    if ($existsStmt->fetch() === false) {
        throw new ApiException(404, 'Không tìm thấy phòng học.');
    }

    $scheduleStmt = $pdo->prepare('SELECT 1 FROM timetables WHERE classroom_id = :id LIMIT 1');
    $scheduleStmt->execute(['id' => $id]);
    if ($scheduleStmt->fetchColumn() !== false) {
        throw new ApiException(
            422,
            'Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.',
            ['id' => 'Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.']
        );
    }

    $pdo->beginTransaction();
    try {
        $deleteDevicesStmt = $pdo->prepare('DELETE FROM classroom_devices WHERE classroom_id = :id');
        $deleteDevicesStmt->execute(['id' => $id]);

        $deleteClassroomStmt = $pdo->prepare('DELETE FROM classrooms WHERE id = :id');
        $deleteClassroomStmt->execute(['id' => $id]);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1451) {
            throw new ApiException(
                422,
                'Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.',
                ['id' => 'Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.']
            );
        }
        throw $exception;
    }
}

/**
 * Check whether a room_no already exists in classrooms, optionally excluding one classroom ID.
 */
function classroom_room_no_exists(string $roomNo, ?int $excludeId = null): bool
{
    if ($excludeId !== null) {
        $stmt = db()->prepare(
            'SELECT 1 FROM classrooms WHERE room_no = :room_no AND id != :exclude_id LIMIT 1'
        );
        $stmt->bindValue(':room_no', $roomNo, PDO::PARAM_STR);
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    $stmt = db()->prepare('SELECT 1 FROM classrooms WHERE room_no = :room_no LIMIT 1');
    $stmt->execute(['room_no' => $roomNo]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Check whether a building_id exists in buildings.
 */
function classroom_building_exists(int $buildingId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM buildings WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $buildingId]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Resolve a list of device codes against the devices table and return canonical codes keyed by lowercase code.
 *
 * @param string[] $deviceCodes
 * @return array<string, string>
 */
function find_existing_device_codes(array $deviceCodes): array
{
    if ($deviceCodes === []) {
        return [];
    }

    $placeholders = [];
    $params = [];
    foreach (array_values($deviceCodes) as $index => $code) {
        $paramName = 'code_' . $index;
        $placeholders[] = ':' . $paramName;
        $params[$paramName] = $code;
    }

    $sql = 'SELECT code FROM devices WHERE code IN (' . implode(', ', $placeholders) . ')';
    $stmt = db()->prepare($sql);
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
 * Fetch a single classroom by ID with building info and ordered device mappings.
 */
function find_classroom_by_id(int $id): ?array
{
    $pdo = db();
    $detailStmt = $pdo->prepare(
        'SELECT c.id, c.room_no, c.building_id, b.code AS building_code, '
        . 'b.name AS building_name, c.seats, c.available_flag, c.created, c.updated '
        . 'FROM classrooms c '
        . 'INNER JOIN buildings b ON b.id = c.building_id '
        . 'WHERE c.id = :id'
    );
    $detailStmt->execute(['id' => $id]);
    $row = $detailStmt->fetch();
    if ($row === false) {
        return null;
    }

    $deviceStmt = $pdo->prepare(
        'SELECT d.code, d.name '
        . 'FROM classroom_devices cd '
        . 'INNER JOIN devices d ON d.code = cd.device_code '
        . 'WHERE cd.classroom_id = :classroom_id '
        . 'ORDER BY d.sort_order ASC, d.id ASC'
    );
    $deviceStmt->execute(['classroom_id' => $id]);

    $devices = [];
    $deviceCodes = [];
    foreach ($deviceStmt->fetchAll() as $deviceRow) {
        $code = (string) $deviceRow['code'];
        $devices[] = [
            'code' => $code,
            'name' => (string) $deviceRow['name'],
        ];
        $deviceCodes[] = $code;
    }

    return [
        'id' => (int) $row['id'],
        'room_no' => (string) $row['room_no'],
        'building_id' => (int) $row['building_id'],
        'building_code' => (string) $row['building_code'],
        'building_name' => (string) $row['building_name'],
        'seats' => (int) $row['seats'],
        'available_flag' => (int) $row['available_flag'],
        'devices' => $devices,
        'device_codes' => $deviceCodes,
        'created' => (string) $row['created'],
        'updated' => (string) $row['updated'],
    ];
}

/**
 * Insert classroom device links inside an active transaction.
 *
 * @param string[] $deviceCodes
 */
function insert_classroom_devices(PDO $pdo, int $classroomId, array $deviceCodes): void
{
    if ($deviceCodes === []) {
        return;
    }

    $insertDeviceStmt = $pdo->prepare(
        'INSERT INTO classroom_devices (classroom_id, device_code) '
        . 'VALUES (:classroom_id, :device_code)'
    );
    foreach ($deviceCodes as $deviceCode) {
        $insertDeviceStmt->execute([
            'classroom_id' => $classroomId,
            'device_code' => $deviceCode,
        ]);
    }
}

/**
 * Create a classroom and its device mappings inside a single database transaction.
 *
 * @param string[] $deviceCodes
 */
function create_classroom(
    string $roomNo,
    int $buildingId,
    int $seats,
    int $availableFlag,
    array $deviceCodes
): array {
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $insertClassroomStmt = $pdo->prepare(
            'INSERT INTO classrooms (room_no, building_id, seats, available_flag) '
            . 'VALUES (:room_no, :building_id, :seats, :available_flag)'
        );
        $insertClassroomStmt->execute([
            'room_no' => $roomNo,
            'building_id' => $buildingId,
            'seats' => $seats,
            'available_flag' => $availableFlag,
        ]);

        $classroomId = (int) $pdo->lastInsertId();
        insert_classroom_devices($pdo, $classroomId, $deviceCodes);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
            throw new ApiException(
                422,
                'Dữ liệu không hợp lệ.',
                ['room_no' => 'Số phòng đã tồn tại.']
            );
        }
        throw $exception;
    }

    return find_classroom_by_id($classroomId) ?? [];
}

/**
 * Update a classroom and replace its device mappings inside a single database transaction.
 * Preserves existing timetables when available_flag is set to 0.
 *
 * @param string[] $deviceCodes
 */
function update_classroom(
    int $id,
    string $roomNo,
    int $buildingId,
    int $seats,
    int $availableFlag,
    array $deviceCodes
): array {
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $existsStmt = $pdo->prepare('SELECT id FROM classrooms WHERE id = :id');
        $existsStmt->execute(['id' => $id]);
        if ($existsStmt->fetch() === false) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $updateStmt = $pdo->prepare(
            'UPDATE classrooms '
            . 'SET room_no = :room_no, building_id = :building_id, seats = :seats, available_flag = :available_flag '
            . 'WHERE id = :id'
        );
        $updateStmt->execute([
            'room_no' => $roomNo,
            'building_id' => $buildingId,
            'seats' => $seats,
            'available_flag' => $availableFlag,
            'id' => $id,
        ]);

        $deleteDevicesStmt = $pdo->prepare('DELETE FROM classroom_devices WHERE classroom_id = :classroom_id');
        $deleteDevicesStmt->execute(['classroom_id' => $id]);

        insert_classroom_devices($pdo, $id, $deviceCodes);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
            throw new ApiException(
                422,
                'Dữ liệu không hợp lệ.',
                ['room_no' => 'Số phòng đã tồn tại.']
            );
        }
        throw $exception;
    }

    $updated = find_classroom_by_id($id);
    if ($updated === null) {
        throw new ApiException(404, 'Không tìm thấy phòng học.');
    }
    return $updated;
}
