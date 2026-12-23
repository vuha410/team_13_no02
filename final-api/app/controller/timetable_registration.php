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

    private function number(mixed $value, int $min, int $max): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $number === false ? null : $number;
    }

    private function subject(?int $id): array
    {
        $subject = $id === null ? null : ($this->model->subjects($id)[0] ?? null);
        if ($subject === null) {
            throw new ApiException(422, 'Hãy chọn môn học.', ['subject_id' => 'Hãy chọn môn học.']);
        }
        return $subject;
    }

    private function criteria(array $input, array &$errors): array
    {
        $data = ['building_id' => null];
        $fields = [
            'subject_id' => [1, PHP_INT_MAX, 'Hãy chọn môn học.'],
            'student_count' => [1, 500, ($input['student_count'] ?? '') === ''
                ? 'Hãy nhập sĩ số.' : 'Sĩ số phải là số nguyên từ 1 đến 500.'],
            'week_day' => [2, 7, 'Hãy chọn thứ.'],
            'start_lesson' => [1, 10, 'Hãy chọn tiết bắt đầu.'],
            'end_lesson' => [1, 10, 'Hãy chọn tiết kết thúc.'],
        ];
        foreach ($fields as $key => [$min, $max, $message]) {
            $data[$key] = $this->number($input[$key] ?? null, $min, $max);
            if ($data[$key] === null) {
                $errors[$key] = $message;
            }
        }
        if ($data['start_lesson'] !== null && $data['end_lesson'] !== null
            && $data['end_lesson'] < $data['start_lesson']) {
            $errors['end_lesson'] = 'Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu.';
        }
        if (($input['building_id'] ?? '') !== '') {
            $id = $this->number($input['building_id'], 1, PHP_INT_MAX);
            if ($id === null || !in_array($id, array_column($this->catalog->buildings(), 'id'), true)) {
                $errors['building_id'] = 'Hãy chọn giảng đường hợp lệ.';
            }
            $data['building_id'] = $id;
        }
        return $data;
    }

    private function editTarget(array $query): array
    {
        $id = $this->number($query['timetable_id'] ?? null, 1, PHP_INT_MAX);
        if ($id === null) {
            throw new ApiException(422, 'ID lịch học không hợp lệ.');
        }
        return $this->model->findTimetable($id);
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
            $subject = $this->subject($this->number($query['id'] ?? null, 1, PHP_INT_MAX));
            $subject['device_codes'] = $this->model->subjectDevices($subject['id']);
            json_response(true, 'Đã tải thông tin môn học.', $subject);
        }
        if ($action === 'edit') {
            json_response(true, 'Đã tải lịch học.', $this->editTarget($query));
        }
        if (in_array($action, ['rooms', 'edit-rooms'], true)) {
            $timetableId = $action === 'edit-rooms' ? $this->editTarget($query)['id'] : null;
            $errors = [];
            $criteria = $this->criteria($query, $errors);
            if ($errors) {
                if ($criteria['subject_id'] !== null && !$this->model->subjects($criteria['subject_id'])) {
                    $errors['subject_id'] = 'Hãy chọn môn học.';
                }
                throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
            }
            json_response(true, 'Đã tìm phòng phù hợp.', $this->model->rooms($criteria, $this->subject($criteria['subject_id']), null, $timetableId));
        }
        throw new ApiException(422, 'Thao tác không hợp lệ.');
    }

    public function post(array $query, array $input, int $userId): never
    {
        $action = $query['action'] ?? null;
        if (!in_array($action, ['confirm', 'register', 'edit-confirm', 'update'], true)) {
            throw new ApiException(422, 'Thao tác không hợp lệ.');
        }
        $errors = [];
        $timetableId = in_array($action, ['edit-confirm', 'update'], true) ? $this->editTarget($query)['id'] : null;
        $data = $this->criteria($input, $errors);
        $rawName = $input['class_name'] ?? '';
        $name = is_string($rawName) ? mb_trim($rawName) : '';
        if ($name === '') {
            $errors['class_name'] = 'Hãy nhập tên lớp môn học.';
        } elseif (preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $rawName)) {
            $errors['class_name'] = 'Tên lớp môn học không được chứa ký tự điều khiển.';
        } elseif (mb_strlen($name, 'UTF-8') > 30) {
            $errors['class_name'] = 'Không nhập quá 30 ký tự.';
        }
        $data['class_name'] = $name;
        $data['classroom_id'] = $this->number($input['classroom_id'] ?? null, 1, PHP_INT_MAX);
        if ($data['classroom_id'] === null) {
            $errors['classroom_id'] = 'Hãy tìm và chọn phòng học.';
        }
        if ($errors) {
            $this->model->collectSubjectErrors($data, $errors, $timetableId);
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
        }
        if ($action === 'confirm' || $action === 'edit-confirm') {
            json_response(true, 'Thông tin đăng ký hợp lệ.', $this->model->confirm($data, $timetableId));
        }
        if ($timetableId !== null) {
            $this->model->update($data, $userId, $timetableId);
            json_response(true, 'Bạn đã cập nhật thành công lớp học vào thời khóa biểu.', ['id' => $timetableId]);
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
        // No16 and No17 require a 403 even when a guest has no active session.
        throw new ApiException(403, $exception->getMessage());
    }
    $controller = new TimetableRegistrationController(new TimetableRegistrationModel(db()), new CatalogModel(db()));
    if ($method === 'GET') {
        $controller->get($_GET);
    }
    $controller->post($_GET, read_json_body(), $user['id']);
}
