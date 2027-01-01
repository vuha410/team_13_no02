<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/catalog.php';
require_once __DIR__ . '/../model/timetable.php';

class TimetableController
{
    public function __construct(private TimetableModel $model, private CatalogModel $catalog)
    {
    }

    public function index(array $query): never
    {
        if (array_key_exists('id', $query)) {
            $detail = $this->model->classDetail(positive_integer($query['id'], 'id'));
            if ($detail === null) {
                throw new ApiException(404, 'Không tìm thấy dữ liệu.');
            }
            json_response(true, 'Đã tải thông tin lớp học.', $detail);
        }

        $years = $this->catalog->schoolYears();
        $semesters = $this->catalog->semesters();
        if (($query['action'] ?? '') === 'catalog') {
            $year = getenv('CURRENT_SCHOOL_YEAR_CODE');
            $semester = getenv('CURRENT_SEMESTER_CODE');
            $year = $year === false ? '2026' : $year;
            $semester = $semester === false ? 'HK1' : $semester;
            if (!in_array($year, array_column($years, 'code'), true)
                || !in_array($semester, array_column($semesters, 'code'), true)) {
                throw new ApiException(500, 'Cấu hình năm học hoặc kỳ học hiện tại không hợp lệ.');
            }
            json_response(true, 'Đã tải danh mục.', [
                'current' => ['school_year_code' => $year, 'semester_code' => $semester],
                'school_years' => $years,
                'semesters' => $semesters,
                'buildings' => $this->catalog->buildings(),
                'classrooms' => $this->model->classrooms(),
                'subjects' => $this->model->subjects(),
            ]);
        }

        $year = $query['school_year_code'] ?? '';
        $semester = $query['semester_code'] ?? '';
        if (!in_array($year, array_column($years, 'code'), true)
            || !in_array($semester, array_column($semesters, 'code'), true)) {
            throw new ApiException(422, 'Hãy chọn năm học và kỳ học hợp lệ.');
        }
        $filters = [];
        foreach (['building_id', 'classroom_id', 'subject_id'] as $key) {
            if (($query[$key] ?? '') !== '') {
                $filters[$key] = positive_integer($query[$key], $key);
            }
        }
        json_response(true, 'Đã tải thời khóa biểu.', $this->model->search($year, $semester, $filters));
    }

    public function destroy(int $id): never
    {
        if (!$this->model->delete($id)) {
            throw new ApiException(404, 'Không tìm thấy lớp học.');
        }
        json_response(true, 'Đã xóa lớp học.');
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE']);
    try {
        require_user();
    } catch (ApiException $error) {
        // No15 specifies 403 for both missing and unauthorized sessions.
        if ($error->status !== 401) {
            throw $error;
        }
        throw new ApiException(403, $error->getMessage());
    }
    $controller = new TimetableController(new TimetableModel(db()), new CatalogModel(db()));
    if ($method === 'GET') {
        $controller->index($_GET);
    }
    $controller->destroy(positive_integer($_GET['id'] ?? null, 'id'));
}
