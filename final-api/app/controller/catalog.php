<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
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

    if (current_account() === null) {
        throw new ApiException(401, 'Please sign in to continue.');
    }

    (new CatalogController(new CatalogModel(db())))->index($_GET);
}
