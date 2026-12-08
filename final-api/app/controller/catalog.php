<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../model/catalog.php';

class CatalogController
{
    public function __construct(private CatalogModel $model)
    {
    }

    public function index(array $query): never
    {
        $items = match ($query['type'] ?? null) {
            'buildings' => $this->model->buildings(),
            'school_years' => $this->model->schoolYears(),
            'semesters' => $this->model->semesters(),
            'devices' => $this->model->devices(),
            default => throw new ApiException(422, 'Invalid catalog type.', ['type' => 'Select a supported catalog.']),
        };

        json_response(true, 'Catalog loaded.', $items);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);

    // Issue #3 will supply the server-side role check before opening this route.
    throw new ApiException(503, 'Catalog API is unavailable.');
}
