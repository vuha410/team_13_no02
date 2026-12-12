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
    $method = require_method(['GET', 'DELETE']);
    require_admin();

    $controller = new BuildingController(new BuildingModel(db()));
    if ($method === 'GET') {
        $controller->index($_GET);
    }
    $controller->destroy(positive_integer($_GET['id'] ?? null, 'id'));
}
