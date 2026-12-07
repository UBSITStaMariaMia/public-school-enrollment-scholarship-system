
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');
require_once __DIR__ . '/../includes/subject_attendance.php';

$user = current_user();

$studentStmt = $pdo->prepare("
    SELECT student_id, first_name, middle_name, last_name
    FROM students
    WHERE user_id = :user_id
    LIMIT 1
");
$studentStmt->execute([
    'user_id' => $user['user_id']
]);
$student = $studentStmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student record not found.');
}

$studentId = (int) $student['student_id'];

// Get the student's assigned subjects.
$subjectStmt = $pdo->prepare("
    SELECT
        s.subject_id,
        s.subject_code,
        s.subject_name,
        se.enrollment_status,
        sy.school_year
    FROM student_subject_enrollments se
    INNER JOIN subjects s
        ON se.subject_id = s.subject_id
    INNER JOIN school_years sy
        ON se.school_year_id = sy.school_year_id
    WHERE se.student_id = :student_id
    ORDER BY sy.school_year DESC, s.subject_name ASC
");
$subjectStmt->execute([
    'student_id' => $studentId
]);
$subjects = $subjectStmt->fetchAll();

// Show each saved grade with its original period.
require_once __DIR__ . '/../includes/grading_periods.php';
$gradeStmt = $pdo->prepare("
    SELECT s.subject_code, s.subject_name, sy.school_year, ar.grading_period, ar.grade
    FROM academic_records ar
    INNER JOIN subjects s ON ar.subject_id = s.subject_id
    INNER JOIN school_years sy ON ar.school_year_id = sy.school_year_id
    WHERE ar.student_id = :student_id
    ORDER BY sy.school_year DESC, s.subject_name ASC, ar.record_id DESC
");
$gradeStmt->execute([
    'student_id' => $studentId
]);
$gradesByYear = [];
foreach ($gradeStmt->fetchAll() as $record) {
    $year = $record['school_year'];
    $key = $record['subject_code'];
    $period = (string) $record['grading_period'];
    $gradesByYear[$year][$key] ??= [
        'subject_code' => $key,
        'subject_name' => $record['subject_name'],
        'periods' => [],
    ];
    $gradesByYear[$year][$key]['periods'][$period] ??= $record['grade'];
}

// Get the student's attendance records.
$attendanceStmt = $pdo->prepare("
    SELECT
        a.attendance_date,
        a.attendance_status,
        a.recorded_at,
        a.remarks,
        s.subject_code,
        s.subject_name
    FROM attendance_records a
    LEFT JOIN subjects s
        ON a.subject_id = s.subject_id
    WHERE a.student_id = :student_id
    ORDER BY a.attendance_date DESC, a.attendance_id DESC
");
$attendanceStmt->execute([
    'student_id' => $studentId
]);
$attendance = $attendanceStmt->fetchAll();

if (($_GET['view'] ?? '') === 'attendance' && $attendance && !is_portal_live_refresh()) {
    $latestRecord = max(array_column($attendance, 'recorded_at'));
    if ($latestRecord !== null) {
        $markAttendanceSeen = $pdo->prepare(
            'UPDATE attendance_records SET student_seen_at = UTC_TIMESTAMP(6)
             WHERE student_id = :student AND student_seen_at IS NULL AND recorded_at <= :latest'
        );
        $markAttendanceSeen->execute(['student' => $studentId, 'latest' => $latestRecord]);
    }
}

function record_status_class(string $status): string
{
    return match ($status) {
        'Enrolled', 'Present', 'Completed' => 'status-success',
        'Dropped', 'Absent' => 'status-danger',
        'Late' => 'status-warning',
        'Excused' => 'status-info',
        default => 'status-neutral',
    };
}

function display_grade(mixed $grade): string
{
    return $grade !== null
        ? number_format((float) $grade, 2)
        : '—';
}

$pageTitle = 'Student Records';

require_once __DIR__ . '/../includes/header.php';
?>



<div class="records-page">


    <div class="records-heading">
        <h1>Student Records</h1>
    </div>

    <!-- Assigned Subjects -->
    <section class="records-card" data-live-region="My subjects">
        <h2>My Subjects</h2>

        <?php if ($subjects): ?>
            <div class="records-table-wrapper">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th scope="col">Subject Code</th>
                            <th scope="col">Subject Name</th>
                            <th scope="col">School Year</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?= e($subject['subject_code']) ?></td>
                                <td><?= e($subject['subject_name']) ?></td>
                                <td><?= e($subject['school_year']) ?></td>
                                <td>
                                    <span class="student-status <?= e(record_status_class($subject['enrollment_status'])) ?>">
                                        <?= e($subject['enrollment_status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-records">
                <strong>No Assigned Subjects Yet</strong>
                <p>Your subjects will appear here once school staff assigns them.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Academic Grades -->
    <section class="records-card" data-live-region="My grades">
        <h2>My Grades</h2>

        <?php if ($gradesByYear): ?>
            <?php foreach ($gradesByYear as $year => $grades): ?>
                <?php
                $periods = school_grading_periods($year);
                foreach ($grades as $grade) {
                    foreach (array_keys($grade['periods']) as $period) {
                        if ($period !== '' && !in_array($period, $periods, true)) {
                            $periods[] = $period;
                        }
                    }
                }
                ?>
                <div class="records-table-wrapper">
                    <table class="records-table grades-table">
                        <caption>School Year <?= e($year) ?></caption>
                        <thead>
                            <tr>
                                <th scope="col">Subject</th>
                                <?php foreach ($periods as $period): ?>
                                    <th scope="col" class="portal-table-number"><?= e($period) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                                <tr>
                                    <th scope="row"><?= e($grade['subject_name']) ?></th>
                                    <?php foreach ($periods as $period): ?>
                                        <td class="portal-table-number"><?= e(display_grade($grade['periods'][$period] ?? null)) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-records">
                <strong>No Grades Available</strong>
                <p>Your grades will appear here once your teachers record them.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Attendance Records -->
    <section id="my-attendance" class="records-card" data-live-region="My attendance">
        <h2>My Attendance</h2>

        <?php if ($attendance): ?>
            <div class="records-table-wrapper">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Subject</th>
                            <th scope="col">Attendance Status</th>
                            <th scope="col">Remarks</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($attendance as $record): ?>
                            <tr>
                                <td>
                                    <?= e(date('M d, Y', strtotime($record['attendance_date']))) ?>
                                    <?php if ($record['recorded_at'] !== null): ?>
                                        <br><small class="muted">Recorded <?= e(format_attendance_recorded_at($record['recorded_at'])) ?> PHT</small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($record['subject_name']): ?>
                                        <strong><?= e($record['subject_code']) ?></strong><br>
                                        <?= e($record['subject_name']) ?>
                                    <?php else: ?>
                                        General Attendance
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="student-status <?= e(record_status_class($record['attendance_status'])) ?>">
                                        <?= e($record['attendance_status']) ?>
                                    </span>
                                </td>

                                <td><?= e($record['remarks'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-records">
                <strong>No Attendance Records</strong>
                <p>Your attendance information will appear here once recorded by school staff.</p>
            </div>
        <?php endif; ?>
    </section>


</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
