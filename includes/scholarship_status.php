<?php
declare(strict_types=1);

function scholarship_status_class(string $status): string
{
    return match ($status) {
        'Approved', 'Currently Enrolled', 'Eligible', 'Qualified' => 'qualified',
        'For Screening', 'Pending', 'Pending Review' => 'pending',
        'Not Eligible', 'Rejected', 'Removed' => 'not-eligible',
        default => '',
    };
}
