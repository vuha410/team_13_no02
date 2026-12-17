<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/catalog.php';
require_once __DIR__ . '/../model/timetable_registration.php';

class TimetableRegistrationController
{
    public function __construct(private TimetableRegistrationModel $model, private CatalogModel $catalog)
    {
    }

    private function invalid(string $field, string $message): never
    {
        throw new ApiException(422, $message, [$field => $message]);
    }

    private function number(mixed $value, string $field, int $min, int $max, string $message): int
    {
        if ((!is_int($value) && !is_string($value)) ||
            filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
            $this->invalid($field, $message);
        }
        return (int) $value;
    }

    private function subjectId(mixed $value): int
    {
        return $this->number($value, 'subject_id', 1, PHP_INT_MAX, 'Hãy chọn môn học.');
    }

    private function subject(int $id): array
    {
        return $this->model->subjects($id)[0] ?? $this->invalid('subject_id', 'Hãy chọn môn học.');
    }

    private function criteria(array $input): array
    {
        $id = $this->subjectId($input['subject_id'] ?? null);
        $count = $input['student_count'] ?? '';
        $data = [
            'subject_id' => $id,
            'student_count' => $this->number($count, 'student_count', 1, 500,
                $count === '' ? 'Hãy nhập sĩ số.' : 'Sĩ số phải là số nguyên từ 1 đến 500.'),
            'week_day' => $this->number($input['week_day'] ?? null, 'week_day', 2, 7, 'Hãy chọn thứ.'),
            'start_lesson' => $this->number($input['start_lesson'] ?? null, 'start_lesson', 1, 10, 'Hãy chọn tiết bắt đầu.'),
            'end_lesson' => $this->number($input['end_lesson'] ?? null, 'end_lesson', 1, 10, 'Hãy chọn tiết kết thúc.'),
            'building_id' => null,
        ];
        if ($data['end_lesson'] < $data['start_lesson']) {
            $this->invalid('end_lesson', 'Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu.');
        }
        $building = $input['building_id'] ?? '';
        if ($building !== '') {
            $id = $this->number($building, 'building_id', 1, PHP_INT_MAX, 'Hãy chọn giảng đường hợp lệ.');
            if (!in_array($id, array_column($this->catalog->buildings(), 'id'), true)) {
                $this->invalid('building_id', 'Hãy chọn giảng đường hợp lệ.');
            }
            $data['building_id'] = $id;
        }
        return $data;
    }

    public function get(array $query): never
    {
        $action = $query['action'] ?? 'options';
        if ($action === 'options') {
            json_response(true, 'Đã tải danh mục.', [
                'subjects' => array_map(
                    static fn (array $subject): array => ['id' => $subject['id'], 'label' => $subject['label']],
                    $this->model->subjects()
                ),
                'buildings' => $this->catalog->buildings(),
                'devices' => $this->catalog->devices(),
            ]);
        }
        if ($action === 'subject') {
            $subject = $this->subject($this->subjectId($query['id'] ?? null));
            $subject['device_codes'] = $this->model->subjectDevices($subject['id']);
            json_response(true, 'Đã tải thông tin môn học.', $subject);
        }
        if ($action === 'rooms') {
            $criteria = $this->criteria($query);
            json_response(true, 'Đã tìm phòng phù hợp.', $this->model->rooms($criteria, $this->subject($criteria['subject_id'])));
        }
        throw new ApiException(422, 'Thao tác không hợp lệ.');
    }

    public function post(array $query, array $input, int $userId): never
    {
        $action = $query['action'] ?? null;
        if (!in_array($action, ['confirm', 'register'], true)) {
            throw new ApiException(422, 'Thao tác không hợp lệ.');
        }
        $data = $this->criteria($input);
        $name = is_string($input['class_name'] ?? null) ? trim($input['class_name']) : '';
        if ($name === '') {
            $this->invalid('class_name', 'Hãy nhập tên lớp môn học.');
        }
        if (mb_strlen($name, 'UTF-8') > 30) {
            $this->invalid('class_name', 'Không nhập quá 30 ký tự.');
        }
        $data['class_name'] = $name;
        $data['classroom_id'] = $this->number(
            $input['classroom_id'] ?? null, 'classroom_id', 1, PHP_INT_MAX, 'Hãy tìm và chọn phòng học.'
        );
        if ($action === 'confirm') {
            json_response(true, 'Thông tin đăng ký hợp lệ.', $this->model->confirm($data));
        }
        $id = $this->model->register($data, $userId);
        json_response(true, 'Bạn đã đăng ký thành công lớp học vào thời khóa biểu.', ['id' => $id], 201);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    try {
        $user = require_user();
    } catch (ApiException $exception) {
        // No16 requires a 403 even when a guest has no active session.
        throw new ApiException(403, $exception->getMessage());
    }
    $controller = new TimetableRegistrationController(new TimetableRegistrationModel(db()), new CatalogModel(db()));
    if ($method === 'GET') {
        $controller->get($_GET);
    }
    $controller->post($_GET, read_json_body(), $user['id']);
}
