<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/building.php';

class BuildingController
{
    public function __construct(private BuildingModel $model)
    {
    }

    public function index(array $query): never
    {
        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang phải là 10 hoặc 20.', [
                'per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }

        try {
            $keyword = search_keyword(['q' => $query['keyword'] ?? '']);
        } catch (ApiException $exception) {
            throw new ApiException($exception->status, $exception->getMessage(), [
                'keyword' => $exception->errors['q'],
            ]);
        }
        $result = $this->model->search($keyword, $pagination['page'], $pagination['per_page']);
        json_response(true, 'Đã tải danh sách giảng đường.', $result);
    }

    private function duplicateErrors(string $code, string $name): array
    {
        $duplicates = $this->model->duplicates($code, $name);
        $errors = [];
        if ($duplicates['code']) {
            $errors['code'] = 'Mã giảng đường đã tồn tại.';
        }
        if ($duplicates['name']) {
            $errors['name'] = 'Tên giảng đường đã tồn tại.';
        }
        return $errors;
    }

    private function validateRegistration(array $input): array
    {
        $code = $input['code'] ?? '';
        $name = $input['name'] ?? '';
        $floors = $input['floors'] ?? '';
        $note = $input['note'] ?? '';
        $errors = [];

        if (!is_string($code) || trim($code) === '') {
            $errors['code'] = 'Hãy nhập mã giảng đường.';
        } elseif (mb_strlen($code, 'UTF-8') > 10) {
            $errors['code'] = 'Không nhập quá 10 ký tự.';
        } elseif (!preg_match('/^[A-Z0-9]+$/D', $code)) {
            $errors['code'] = 'Mã chỉ gồm chữ in hoa và số.';
        }

        if (!is_string($name)) {
            $errors['name'] = 'Hãy nhập tên giảng đường.';
        } elseif (preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $name)) {
            $errors['name'] = 'Tên giảng đường không được chứa ký tự điều khiển hoặc xuống dòng.';
        } else {
            $name = mb_trim($name);
            if ($name === '') {
                $errors['name'] = 'Hãy nhập tên giảng đường.';
            } elseif (mb_strlen($name, 'UTF-8') > 100) {
                $errors['name'] = 'Không nhập quá 100 ký tự.';
            }
        }

        if ($floors === '') {
            $errors['floors'] = 'Hãy nhập số tầng.';
        } elseif ((!is_int($floors) && !is_string($floors))
            || !preg_match('/^[0-9]+$/D', (string) $floors) || $floors < 1 || $floors > 30) {
            $errors['floors'] = 'Số tầng phải là số nguyên từ 1 đến 30.';
        }
        if (!is_string($note)) {
            $errors['note'] = 'Ghi chú phải là văn bản.';
        } elseif (preg_match('/(?![\r\n])\p{Cc}/u', $note)) {
            $errors['note'] = 'Ghi chú không được chứa ký tự điều khiển ngoài xuống dòng.';
        } else {
            $note = mb_trim($note);
            if (mb_strlen($note, 'UTF-8') > 500) {
                $errors['note'] = 'Không nhập quá 500 ký tự.';
            }
        }

        if (!isset($errors['code']) || !isset($errors['name'])) {
            $errors += $this->duplicateErrors(
                isset($errors['code']) ? '' : $code,
                isset($errors['name']) ? '' : $name
            );
        }
        if ($errors) {
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
        }
        return [$code, $name, (int) $floors, $note === '' ? null : $note];
    }

    public function register(mixed $action, array $input): never
    {
        if (!in_array($action, ['confirm', 'register'], true)) {
            throw new ApiException(400, 'Thao tác không hợp lệ.');
        }

        [$code, $name, $floors, $note] = $this->validateRegistration($input);
        if ($action === 'confirm') {
            json_response(true, 'Dữ liệu hợp lệ.');
        }

        try {
            $this->model->create($code, $name, $floors, $note);
        } catch (PDOException $exception) {
            // A concurrent registration can win after the duplicate check.
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $errors = $this->duplicateErrors($code, $name);
                if ($errors) {
                    throw new ApiException(422, 'Dữ liệu không hợp lệ.', $errors);
                }
            }
            throw $exception;
        }
        json_response(true, 'Bạn đã đăng ký thành công giảng đường.', null, 201);
    }

    public function destroy(int $id): never
    {
        try {
            // InnoDB enforces the classroom FK atomically, including concurrent inserts.
            $deleted = $this->model->delete($id);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1451) {
                throw new ApiException(422, 'Giảng đường đang có phòng học, không thể xóa.');
            }
            throw $exception;
        }

        if (!$deleted) {
            throw new ApiException(404, 'Không tìm thấy giảng đường.');
        }
        json_response(true, 'Đã xóa giảng đường.');
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    require_admin();

    $controller = new BuildingController(new BuildingModel(db()));
    if ($method === 'GET') {
        $controller->index($_GET);
    }
    if ($method === 'POST') {
        $controller->register($_GET['action'] ?? null, read_json_body());
    }
    $controller->destroy(positive_integer($_GET['id'] ?? null, 'id'));
}
