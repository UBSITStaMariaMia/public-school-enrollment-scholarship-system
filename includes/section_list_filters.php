<?php
declare(strict_types=1);

function section_list_filters(array $query): array
{
    $search = is_string($query['q'] ?? null) ? mb_substr(trim($query['q']), 0, 100) : '';
    $grade = in_array($query['grade'] ?? null, ['7', '8', '9', '10'], true) ? $query['grade'] : '';
    $year = filter_var($query['year'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: '';

    return array_filter(['q' => $search, 'grade' => $grade, 'year' => $year], static fn ($value) => $value !== '');
}
