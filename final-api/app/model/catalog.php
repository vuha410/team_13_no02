<?php
declare(strict_types=1);

class CatalogModel
{
    public function __construct(private PDO $db)
    {
    }

    public function buildings(): array
    {
        return $this->db->query('SELECT id, name FROM buildings ORDER BY name, id')->fetchAll();
    }

    public function schoolYears(): array
    {
        return $this->db->query('SELECT code, name FROM school_years ORDER BY sort_order, code')->fetchAll();
    }

    public function semesters(): array
    {
        return $this->db->query('SELECT code, name FROM semesters ORDER BY sort_order, code')->fetchAll();
    }

    public function devices(): array
    {
        return $this->db->query('SELECT code, name FROM devices ORDER BY sort_order, code')->fetchAll();
    }
}
