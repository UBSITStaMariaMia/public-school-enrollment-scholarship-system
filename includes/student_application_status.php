<?php

function student_enrollment_applications(PDO $pdo, int $studentId, bool $activeOnly = false): array
{
    $yearFilter = $activeOnly ? "AND sy.status = 'Active'" : '';
    $limit = $activeOnly ? 'LIMIT 1' : '';
    $query = $pdo->prepare("SELECT ea.application_id, ea.lrn, ea.enrollment_type, ea.application_status,
            ea.remarks, ea.reviewed_at, sy.school_year, sy.status AS school_year_status, gl.grade_level, sec.section_name
        FROM enrollment_applications ea
        JOIN school_years sy ON sy.school_year_id = ea.school_year_id
        JOIN grade_levels gl ON gl.grade_level_id = ea.requested_grade_level_id
        LEFT JOIN sections sec ON sec.section_id = ea.assigned_section_id
            AND sec.school_year_id = ea.school_year_id
            AND sec.grade_level_id = ea.requested_grade_level_id
        WHERE ea.student_id = :student_id $yearFilter
        ORDER BY ea.application_id DESC $limit");
    $query->execute(['student_id' => $studentId]);

    return $query->fetchAll();
}

function student_scholarship_applications(PDO $pdo, int $studentId, bool $activeOnly = false): array
{
    $yearFilter = $activeOnly ? "AND sy.status = 'Active'" : '';
    // Older data can contain multiple applications in a single year. Show the approved one first.
    $order = $activeOnly ? "(sa.application_status = 'Approved') DESC, sa.application_date DESC, " : '';
    $limit = $activeOnly ? 'LIMIT 1' : '';
    $query = $pdo->prepare("SELECT sa.scholarship_application_id, sa.application_status,
            sa.screening_date, sa.screening_time, sa.screening_venue, sa.screening_attendance,
            sa.student_message, sa.reviewed_at, sp.program_name, sy.school_year, sy.status AS school_year_status,
            (SELECT sm.participation_status
             FROM scholarship_monitoring sm
             WHERE sm.scholarship_application_id = sa.scholarship_application_id
             ORDER BY sm.monitoring_date DESC, sm.monitoring_id DESC LIMIT 1) AS participation_status
        FROM scholarship_applications sa
        JOIN special_programs sp ON sp.program_id = sa.program_id
        JOIN school_years sy ON sy.school_year_id = sa.school_year_id
        WHERE sa.student_id = :student_id $yearFilter
        ORDER BY $order sa.scholarship_application_id DESC $limit");
    $query->execute(['student_id' => $studentId]);

    return $query->fetchAll();
}

function student_enrollment_status(array $application): string
{
    if ($application['application_status'] !== 'Approved') {
        return $application['application_status'];
    }

    if (empty($application['section_name'])) {
        return 'Approved. Section pending';
    }

    return $application['school_year_status'] === 'Active' ? 'Officially Enrolled' : 'Enrollment Confirmed';
}

function student_scholarship_status(array $application): string
{
    if ($application['application_status'] !== 'Approved') {
        return $application['application_status'];
    }

    return $application['participation_status'] === 'Removed' ? 'Removed from Program' : 'Approved Scholar';
}

function student_application_status_class(string $status): string
{
    return match ($status) {
        'Approved', 'Officially Enrolled', 'Enrollment Confirmed', 'Approved Scholar', 'Accepted', 'Available' => 'status-approved',
        'Rejected', 'Removed from Program' => 'status-rejected',
        'Approved. Section pending', 'Pending Review', 'For Screening', 'For Verification', 'Awaiting Submission', 'Ready for recheck' => 'status-pending',
        'Not Available', 'Incomplete Requirements', 'Not Submitted' => 'status-incomplete',
        default => 'status-default',
    };
}
