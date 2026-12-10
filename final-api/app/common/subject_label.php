<?php
declare(strict_types=1);

function format_subject_label(string $subjectName, string $semesterName, string $schoolYearName): string
{
    return sprintf('%s (%s, %s)', $subjectName, $semesterName, $schoolYearName);
}
