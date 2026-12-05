<?php

function school_grading_periods(string $schoolYear): array
{
    $startYear = (int) $schoolYear;
    return $startYear >= 2026
        ? ['Term 1', 'Term 2', 'Term 3']
        : ['First Quarter', 'Second Quarter', 'Third Quarter', 'Fourth Quarter'];
}
