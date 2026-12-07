<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');
require_once __DIR__ . '/../includes/subject_attendance.php';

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
if ($student) {
    $unseenAttendance = $pdo->prepare(
        'SELECT a.attendance_date, a.attendance_status, a.recorded_at, s.subject_name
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
?>
<div data-live-region="Attendance updates">
    <?php if ($attendanceUpdate): ?>
        <div class="alert portal-list-toolbar student-attendance-notice">
            <div>
                <strong>Attendance update</strong>
                <p><?= e($attendanceUpdate['subject_name'] ?? 'General Attendance') ?> ·
                    <?= e(date('j M Y', strtotime($attendanceUpdate['attendance_date']))) ?> ·
                    <strong><?= e($attendanceUpdate['attendance_status']) ?></strong>
                </p>
                <p class="muted">Recorded <?= e(format_attendance_recorded_at($attendanceUpdate['recorded_at'])) ?> PHT</p>
            </div>
            <a class="button button-outline" href="<?= BASE_URL ?>/student/records.php?view=attendance#my-attendance">View Attendance</a>
        </div>
    <?php endif; ?>
</div>
<?php
$dashboardLinks = $studentDashboardLinks;
$dashboardIntro = 'Submit applications, check their status, and view your school records.';
require __DIR__ . '/../includes/dashboard_shortcuts.php';
require_once __DIR__ . '/../includes/footer.php';
