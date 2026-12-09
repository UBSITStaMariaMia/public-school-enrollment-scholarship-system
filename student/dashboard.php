<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');
require_once __DIR__ . '/../includes/subject_attendance.php';
require_once __DIR__ . '/../includes/student_application_status.php';

// Retrieve the student's information.
$studentQuery = $pdo->prepare(
    'SELECT student_id, first_name, middle_name, last_name
     FROM students
     WHERE user_id = :user_id
     LIMIT 1'
);

$studentQuery->execute([
    'user_id' => current_user()['user_id']
]);

$student = $studentQuery->fetch();

// Format the student's name.
if ($student) {

    // Get middle initial.
    $middleInitial = '';

    if (!empty($student['middle_name'])) {
        $middleInitial = mb_substr(
            trim($student['middle_name']),
            0,
            1,
            'UTF-8'
        ) . '.';
    }

    // Capitalize surname after periods, spaces, and hyphens.
    $lastName = mb_strtolower(
        trim($student['last_name']),
        'UTF-8'
    );

    $lastName = preg_replace_callback(
        '/(^|[.\s-])(\p{L})/u',
        function ($matches) {
            return $matches[1] . mb_strtoupper(
                $matches[2],
                'UTF-8'
            );
        },
        $lastName
    );

    // Display first name, middle initial, and surname.
    $studentName = trim(
        $student['first_name'] . ' ' .
        ($middleInitial !== '' ? $middleInitial . ' ' : '') .
        $lastName
    );

} else {
    $studentName = current_user()['username'];
}

$attendanceUpdate = null;
$applicationUpdates = [];
$updateFeedback = null;
if ($student) {
    $studentId = (int) $student['student_id'];
    $enrollment = student_enrollment_applications($pdo, $studentId, true)[0] ?? null;
    if ($enrollment) {
        $enrollmentStatus = student_enrollment_status($enrollment);
        if (in_array($enrollmentStatus, ['Incomplete Requirements', 'Officially Enrolled'], true)) {
            $anchor = 'enrollment-' . (int) $enrollment['application_id'];
            $applicationUpdates[$anchor] = [
                'title' => $enrollmentStatus === 'Incomplete Requirements' ? 'Enrollment requirements to complete' : 'Officially enrolled',
                'detail' => $enrollmentStatus === 'Officially Enrolled'
                    ? 'Grade ' . $enrollment['grade_level'] . ' · ' . $enrollment['section_name'] . ' · ' . $enrollment['school_year']
                    : 'Check the registrar’s instructions and requirements.',
                'action_required' => $enrollmentStatus === 'Incomplete Requirements',
                'version' => hash('sha256', serialize([
                    $enrollmentStatus, $enrollment['reviewed_at'], $enrollment['grade_level'], $enrollment['section_name'], $enrollment['remarks'],
                ])),
                'action' => $enrollmentStatus === 'Incomplete Requirements' ? 'View requirements' : 'View enrollment',
            ];
        }
    }

    foreach (student_scholarship_applications($pdo, $studentId) as $scholarship) {
        if ($scholarship['school_year_status'] !== 'Active') {
            continue;
        }
        $scholarshipStatus = student_scholarship_status($scholarship);
        if (!in_array($scholarshipStatus, ['For Screening', 'Approved Scholar', 'Rejected', 'Removed from Program'], true)) {
            continue;
        }
        $anchor = 'scholarship-' . (int) $scholarship['scholarship_application_id'];
        $applicationUpdates[$anchor] = [
            'title' => match ($scholarshipStatus) {
                'For Screening' => $scholarship['screening_date'] && $scholarship['screening_time'] && $scholarship['screening_venue']
                    ? 'Scholarship screening scheduled' : 'For scholarship screening',
                'Approved Scholar' => 'Scholarship approved',
                default => 'Scholarship decision available',
            },
            'detail' => $scholarship['program_name'] . ' · ' . $scholarship['school_year'],
            'action_required' => $scholarshipStatus === 'For Screening',
            'version' => hash('sha256', serialize([
                $scholarshipStatus, $scholarship['reviewed_at'], $scholarship['screening_date'],
                $scholarship['screening_time'], $scholarship['screening_venue'], $scholarship['student_message'],
            ])),
            'action' => $scholarshipStatus === 'For Screening' ? 'View screening details' : 'View scholarship',
        ];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? null;
        $version = $_POST['version'] ?? null;
        $slot = $_POST['update_slot'] ?? null;
        $attendanceId = filter_var($_POST['attendance_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $update = is_string($slot) ? ($applicationUpdates[$slot] ?? null) : null;
        $message = null;
        $scholarshipDismissed = false;

        if (!is_string($token) || !verify_csrf_token($token)) {
            $error = 'Your session expired. Try again from the dashboard.';
        } else {
            $error = 'This update changed. Check the latest updates before trying again.';
            try {
                if ($update && $version === $update['version']) {
                    $markRead = $pdo->prepare('INSERT INTO student_dashboard_update_reads (student_id, update_slot, seen_version)
                        VALUES (:student, :slot, :version) ON DUPLICATE KEY UPDATE seen_version = VALUES(seen_version)');
                    $markRead->execute(['student' => $studentId, 'slot' => $slot, 'version' => $version]);
                    $scholarshipDismissed = !$update['action_required'] && str_starts_with($slot, 'scholarship-');
                    $message = $update['action_required']
                        ? 'Update marked as read.'
                        : ($scholarshipDismissed ? 'Scholarship notification dismissed.' : 'Update dismissed.');
                } elseif ($attendanceId && is_string($version) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{6})?$/D', $version)) {
                    $dismiss = $pdo->prepare('UPDATE attendance_records SET student_seen_at = UTC_TIMESTAMP(6)
                        WHERE student_id = :student AND attendance_id = :attendance
                          AND recorded_at = :version AND student_seen_at IS NULL');
                    $dismiss->execute(['student' => $studentId, 'attendance' => $attendanceId, 'version' => $version]);
                    if ($dismiss->rowCount()) {
                        $message = 'Attendance update dismissed.';
                    }
                }
            } catch (PDOException $exception) {
                error_log('Student dashboard update: ' . $exception->getMessage());
                $error = 'Could not save your update preference. Try again.';
            }
        }

        $_SESSION['student_dashboard_update_feedback'] = [
            'message' => $message ?? $error,
            'error' => $message === null,
            'scholarship_dismissed' => $scholarshipDismissed,
        ];
        redirect('/student/dashboard.php');
    }

    if (!is_portal_live_refresh()) {
        $updateFeedback = $_SESSION['student_dashboard_update_feedback'] ?? null;
        unset($_SESSION['student_dashboard_update_feedback']);
    }

    if ($applicationUpdates) {
        $seen = $pdo->prepare('SELECT update_slot, seen_version FROM student_dashboard_update_reads WHERE student_id = :student');
        $seen->execute(['student' => $studentId]);
        $seenVersions = $seen->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($applicationUpdates as $slot => $update) {
            $isRead = ($seenVersions[$slot] ?? null) === $update['version'];
            if ($isRead && !$update['action_required']) {
                unset($applicationUpdates[$slot]);
            } else {
                $applicationUpdates[$slot]['is_read'] = $isRead;
            }
        }
    }

    $unseenAttendance = $pdo->prepare(
        'SELECT a.attendance_id, a.attendance_date, a.attendance_status, a.recorded_at, s.subject_name
         FROM attendance_records a
         LEFT JOIN subjects s ON s.subject_id = a.subject_id
         WHERE a.student_id = :student AND a.recorded_at IS NOT NULL AND a.student_seen_at IS NULL
         ORDER BY a.recorded_at DESC, a.attendance_id DESC LIMIT 1'
    );
    $unseenAttendance->execute(['student' => $student['student_id']]);
    $attendanceUpdate = $unseenAttendance->fetch();
}

$pageTitle = 'Student Dashboard';

$dashboardDisplayName = $studentName;

require_once __DIR__ . '/../includes/header.php';
$dashboardLinks = $studentDashboardLinks;
$dashboardIntro = 'Submit applications, check their status, and view your school records.';
$dashboardUpdatesView = __DIR__ . '/../includes/student_dashboard_updates.php';
require __DIR__ . '/../includes/dashboard_shortcuts.php';
require_once __DIR__ . '/../includes/footer.php';
