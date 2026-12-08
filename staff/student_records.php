
<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/subject_attendance.php';

require_role('System Administrator', 'Teacher');
require_once __DIR__ . '/../includes/teacher_roster.php';
require_once __DIR__ . '/../includes/academic_grades.php';
require_once __DIR__ . '/../includes/observed_values.php';
require_once __DIR__ . '/../includes/mapeh_grades.php';
require_once __DIR__ . '/../includes/student_academic_history.php';

$user = current_user();
$isAdmin = $user['role_name'] === 'System Administrator';
$rosterSql = teacher_roster_membership_sql();
$gradeCard = !$isAdmin && ($gradeCard ?? false);
$recordsPath = $isAdmin ? '/staff/student_records.php' : ($gradeCard ? '/teacher/grade_student.php' : '/teacher/student_records.php');
$sectionFilter = $isAdmin ? 0 : (int) filter_var($_GET['section'] ?? 0, FILTER_VALIDATE_INT);
if (!$isAdmin && $sectionFilter < 1) {
    redirect('/teacher/my_sections.php');
}
$sectionQuery = $sectionFilter > 0 ? 'section=' . $sectionFilter . '&' : '';
$pageTitle = $isAdmin ? 'Student Records Management' : 'Class Roster';

$success = '';
if (!is_portal_live_refresh()) {
    $success = $_SESSION['records_success'] ?? '';
    unset($_SESSION['records_success']);
}

$error = '';
require_once __DIR__ . '/../includes/grading_periods.php';

$attendanceToday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
$attendanceStatuses = [
    'Present',
    'Absent',
    'Late',
    'Excused'
];

$activeSchoolYear = $pdo->query(
    "SELECT school_year_id, school_year, start_date, end_date
     FROM school_years
     WHERE status = 'Active'
     LIMIT 1"
)->fetch();
$gradingPeriods = school_grading_periods($activeSchoolYear['school_year'] ?? '');
$class = null;
if (!$isAdmin) {
    $classQuery = $pdo->prepare(
        'SELECT sec.section_name, g.grade_level
         FROM teacher_section_assignments a
         JOIN sections sec ON sec.section_id = a.section_id AND sec.school_year_id = a.school_year_id
         JOIN grade_levels g ON g.grade_level_id = sec.grade_level_id
         WHERE a.teacher_user_id = :teacher AND a.section_id = :section AND a.school_year_id = :year'
    );
    $classQuery->execute([
        'teacher' => $user['user_id'],
        'section' => $sectionFilter,
        'year' => $activeSchoolYear['school_year_id'] ?? 0,
    ]);
    $class = $classQuery->fetch();
    if (!$class) {
        redirect('/teacher/my_sections.php');
    }
    $pageTitle = 'Grade ' . $class['grade_level'] . ' · ' . $class['section_name'];
}

$selectedStudentId = filter_var($_GET['student_id'] ?? null, FILTER_VALIDATE_INT);
$classPath = '/teacher/student_records.php?section=' . $sectionFilter;
if ($class && !$gradeCard && $selectedStudentId && $_SERVER['REQUEST_METHOD'] === 'GET') {
    redirect('/teacher/grade_student.php?' . $sectionQuery . 'student_id=' . $selectedStudentId);
}

/*
|--------------------------------------------------------------------------
| Check whether a student belongs to the current user's accessible section
|--------------------------------------------------------------------------
*/

$getAccessibleStudent = function (int $studentId) use (
    $pdo,
    $user,
    $isAdmin,
    $activeSchoolYear,
    $sectionFilter,
    $rosterSql
): ?array {
    if (!$activeSchoolYear) {
        return null;
    }

    if ($isAdmin) {
        $query = $pdo->prepare(
            "SELECT
                s.student_id,
                s.lrn,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.current_section_id,
                s.current_grade_level_id,
                g.grade_level,
                sec.section_name
             FROM students s
             LEFT JOIN grade_levels g
                ON g.grade_level_id = s.current_grade_level_id
             LEFT JOIN sections sec
                ON sec.section_id = s.current_section_id
             WHERE s.student_id = :student_id
             LIMIT 1"
        );

        $query->execute([
            'student_id' => $studentId
        ]);
    } else {
        $query = $pdo->prepare(
            "SELECT
                s.student_id,
                s.lrn,
                s.first_name,
                s.middle_name,
                s.last_name,
                sec.section_id AS current_section_id,
                sec.grade_level_id AS current_grade_level_id,
                g.grade_level,
                sec.section_name
             FROM ($rosterSql) roster
             INNER JOIN students s ON s.student_id = roster.student_id
             INNER JOIN sections sec
                ON sec.section_id = roster.section_id AND sec.school_year_id = roster.school_year_id
             INNER JOIN teacher_section_assignments tsa
                ON tsa.section_id = sec.section_id AND tsa.school_year_id = sec.school_year_id
             INNER JOIN grade_levels g
                ON g.grade_level_id = sec.grade_level_id
             WHERE s.student_id = :student_id
             AND tsa.teacher_user_id = :teacher_user_id
             AND tsa.school_year_id = :school_year_id
             LIMIT 1"
        );

        $query->execute([
            'student_id' => $studentId,
            'teacher_user_id' => $user['user_id'],
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);
    }

    $student = $query->fetch();

    if (!$student || ($sectionFilter > 0 && (int) $student['current_section_id'] !== $sectionFilter)) {
        return null;
    }

    return $student;
};

/*
|--------------------------------------------------------------------------
| Get students available to the current user
|--------------------------------------------------------------------------
*/

$students = [];
if ($activeSchoolYear && !$gradeCard) {
    if ($isAdmin) {
        $studentQuery = $pdo->prepare(
            "SELECT
                s.student_id,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.current_section_id,
                g.grade_level,
                sec.section_name
             FROM students s
             LEFT JOIN grade_levels g
                ON g.grade_level_id = s.current_grade_level_id
             LEFT JOIN sections sec
                ON sec.section_id = s.current_section_id
             ORDER BY s.last_name, s.first_name"
        );

        $studentQuery->execute();
    } else {
        $studentQuery = $pdo->prepare(
            "SELECT
                s.student_id,
                s.first_name,
                s.middle_name,
                s.last_name,
                sec.section_id AS current_section_id,
                g.grade_level,
                sec.section_name
             FROM ($rosterSql) roster
             INNER JOIN students s ON s.student_id = roster.student_id
             INNER JOIN sections sec
                ON sec.section_id = roster.section_id AND sec.school_year_id = roster.school_year_id
             INNER JOIN teacher_section_assignments tsa
                ON tsa.section_id = sec.section_id AND tsa.school_year_id = sec.school_year_id
             INNER JOIN grade_levels g
                ON g.grade_level_id = sec.grade_level_id
             WHERE tsa.teacher_user_id = :teacher_user_id
             AND tsa.school_year_id = :school_year_id
             ORDER BY s.last_name, s.first_name"
        );

        $studentQuery->execute([
            'teacher_user_id' => $user['user_id'],
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);
    }

    $students = $studentQuery->fetchAll();
    if ($sectionFilter > 0) {
        $students = array_values(array_filter($students, static fn (array $student): bool => (int) $student['current_section_id'] === $sectionFilter));
    }
}

/*
|--------------------------------------------------------------------------
| Process grade and attendance submissions
|--------------------------------------------------------------------------
*/

if ($gradeCard && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_grade_card') {
    try {
        if (!is_string($_POST['csrf_token'] ?? null) || !verify_csrf_token($_POST['csrf_token'])) {
            throw new RuntimeException('Your session expired. Reload the grade card and try again.');
        }
        $grades = $_POST['grades'] ?? [];
        $previous = $_POST['previous'] ?? [];
        if (!is_array($grades) || !is_array($previous)) {
            throw new RuntimeException('Submit a valid grade card.');
        }

        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT student_id FROM students WHERE student_id = :student AND archived_at IS NULL FOR UPDATE');
        $lock->execute(['student' => $selectedStudentId]);
        $studentForCard = $lock->fetchColumn() ? $getAccessibleStudent((int) $selectedStudentId) : null;
        if (!$studentForCard) {
            throw new RuntimeException('This student is no longer in your class.');
        }
        $allowed = $pdo->prepare(
            "SELECT sub.subject_id, sub.subject_code FROM student_subject_enrollments sse
             JOIN subjects sub ON sub.subject_id = sse.subject_id AND sub.grade_level_id = :grade_level
             WHERE sse.student_id = :student AND sse.school_year_id = :year AND sse.enrollment_status = 'Enrolled'"
        );
        $allowed->execute([
            'grade_level' => $studentForCard['current_grade_level_id'],
            'student' => $selectedStudentId,
            'year' => $activeSchoolYear['school_year_id'],
        ]);
        $subjectCodes = $allowed->fetchAll(PDO::FETCH_KEY_PAIR);
        $changed = false;
        foreach ($grades as $subjectId => $periods) {
            if (!isset($subjectCodes[$subjectId]) || !is_array($periods)) {
                throw new RuntimeException('A subject on the grade card is no longer assigned to this student.');
            }
            if (is_mapeh_subject($subjectCodes[$subjectId])) {
                throw new RuntimeException('Enter the two component grades for MAPEH.');
            }
            foreach ($periods as $period => $gradeInput) {
                $baseline = $previous[$subjectId][$period] ?? null;
                if (!in_array($period, $gradingPeriods, true) || !is_string($gradeInput)
                    || !is_string($baseline) || ($baseline !== '' && !is_numeric($baseline))) {
                    throw new RuntimeException('Submit a valid subject, grading period, and grade.');
                }
                if ($gradeInput === '') {
                    continue;
                }
                if (!is_numeric($gradeInput) || (float) $gradeInput < 0 || (float) $gradeInput > 100) {
                    throw new RuntimeException('Grades must be numbers between 0 and 100.');
                }
                $grade = round((float) $gradeInput, 2);
                if ($baseline !== '' && (float) $baseline === $grade) {
                    continue;
                }
                save_student_grade($pdo, [
                    'student_id' => $selectedStudentId,
                    'subject_id' => $subjectId,
                    'school_year_id' => $activeSchoolYear['school_year_id'],
                    'grading_period' => $period,
                ], $grade, (int) $user['user_id'], null, $baseline);
                $changed = true;
            }
        }

        $mapehChanged = save_mapeh_component_grades($pdo, [
            'student_id' => $selectedStudentId,
            'school_year_id' => $activeSchoolYear['school_year_id'],
        ], $subjectCodes, $gradingPeriods, $_POST['mapeh'] ?? [], $_POST['previous_mapeh'] ?? [], (int) $user['user_id']);

        $valuesChanged = save_observed_values($pdo, [
            'student' => $selectedStudentId,
            'year' => $activeSchoolYear['school_year_id'],
        ], $gradingPeriods, $_POST['values'] ?? [], $_POST['previous_values'] ?? []);

        $pdo->commit();
        $_SESSION['records_success'] = $changed || $mapehChanged || $valuesChanged ? 'Changes saved successfully.' : 'No changes to save.';
        redirect($recordsPath . '?' . $sectionQuery . 'student_id=' . $selectedStudentId);
    } catch (PDOException $exception) {
        error_log('Save grade card: ' . $exception->getMessage());
        $error = 'Could not save the grade card. Try again.';
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $postedStudentId = filter_var(
        $_POST['student_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (!$activeSchoolYear) {
        $error = 'There is no active school year.';
    } elseif (!$postedStudentId) {
        $error = 'Please select a valid student.';
    } else {
        $selectedStudentId = $postedStudentId;

        $studentForAction = $getAccessibleStudent($postedStudentId);

        if (!$studentForAction) {
            $error = 'You do not have permission to manage records for this student.';
        } else {
            try {
                $subjectId = filter_var(
                    $_POST['subject_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$subjectId) {
                    throw new RuntimeException('Please select a valid subject.');
                }

                /*
                |----------------------------------------------------------
                | Confirm that the subject is assigned to the student
                |----------------------------------------------------------
                */

                $subjectCheck = $pdo->prepare(
                    "SELECT sub.subject_id, sub.subject_code
                     FROM student_subject_enrollments sse
                     INNER JOIN subjects sub
                        ON sub.subject_id = sse.subject_id
                     WHERE sse.student_id = :student_id
                     AND sse.subject_id = :subject_id
                     AND sse.school_year_id = :school_year_id
                     AND sse.enrollment_status = 'Enrolled'
                     AND sub.grade_level_id = :grade_level_id
                     LIMIT 1"
                );

                $subjectCheck->execute([
                    'student_id' => $postedStudentId,
                    'subject_id' => $subjectId,
                    'school_year_id' => $activeSchoolYear['school_year_id'],
                    'grade_level_id' => $studentForAction['current_grade_level_id']
                ]);

                $subjectForAction = $subjectCheck->fetch();
                if (!$subjectForAction) {
                    throw new RuntimeException(
                        'This subject is not currently assigned to the selected student.'
                    );
                }

                if ($action === 'save_grade') {
                    $gradingPeriod = $_POST['grading_period'] ?? '';
                    $gradeInput = trim($_POST['grade'] ?? '');
                    $remarks = trim($_POST['remarks'] ?? '');

                    if (!in_array($gradingPeriod, $gradingPeriods, true)) {
                        throw new RuntimeException('Please select a valid grading period.');
                    }

                    if (
                        $gradeInput === '' ||
                        !is_numeric($gradeInput) ||
                        (float) $gradeInput < 0 ||
                        (float) $gradeInput > 100
                    ) {
                        throw new RuntimeException(
                            'Grade must be a number between 0 and 100.'
                        );
                    }

                    $grade = round((float) $gradeInput, 2);

                    /*
                    |------------------------------------------------------
                    | Update an existing grade or insert a new one
                    |------------------------------------------------------
                    */

                    $pdo->beginTransaction();
                    try {
                        $lock = $pdo->prepare('SELECT student_id FROM students WHERE student_id = :student FOR UPDATE');
                        $lock->execute(['student' => $postedStudentId]);
                        $lock->fetchColumn();
                        if (is_mapeh_subject($subjectForAction['subject_code'])) {
                            $componentGrades = mapeh_component_grades($pdo, [
                                'student_id' => $postedStudentId,
                                'school_year_id' => $activeSchoolYear['school_year_id'],
                            ]);
                            if (count($componentGrades[$subjectId][$gradingPeriod] ?? []) === count(MAPEH_COMPONENTS)) {
                                throw new RuntimeException('Update the two MAPEH components on the teacher’s grade card to change this grade.');
                            }
                        }
                        save_student_grade($pdo, [
                            'student_id' => $postedStudentId,
                            'subject_id' => $subjectId,
                            'school_year_id' => $activeSchoolYear['school_year_id'],
                            'grading_period' => $gradingPeriod,
                        ], $grade, (int) $user['user_id'], $remarks !== '' ? $remarks : null);
                        $pdo->commit();
                    } catch (Throwable $exception) {
                        $pdo->rollBack();
                        throw $exception;
                    }

                    $_SESSION['records_success'] = 'Grade saved successfully.';

                    redirect($recordsPath . '?' . $sectionQuery . 'student_id=' . $postedStudentId);

                } elseif ($action === 'save_attendance' && !$gradeCard) {
                    $attendanceDate = $_POST['attendance_date'] ?? '';
                    $attendanceStatus = $_POST['attendance_status'] ?? '';
                    $remarks = trim($_POST['attendance_remarks'] ?? '');

                    $dateParts = explode('-', $attendanceDate);

                    if (
                        !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $attendanceDate) ||
                        !checkdate(
                            (int) ($dateParts[1] ?? 0),
                            (int) ($dateParts[2] ?? 0),
                            (int) ($dateParts[0] ?? 0)
                        )
                    ) {
                        throw new RuntimeException('Please enter a valid attendance date.');
                    }

                    if ($attendanceDate > $attendanceToday) {
                        throw new RuntimeException('Attendance date must be today or earlier.');
                    }

                    if (!in_array($attendanceStatus, $attendanceStatuses, true)) {
                        throw new RuntimeException('Please select a valid attendance status.');
                    }

                    $pdo->beginTransaction();
                    try {
                        save_subject_attendance($pdo, $postedStudentId, $subjectId, $attendanceDate, $attendanceStatus, (int) $user['user_id'], $remarks !== '' ? $remarks : null);
                        $pdo->commit();
                    } catch (Throwable $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        throw $exception;
                    }

                    $_SESSION['records_success'] = 'Attendance saved successfully.';

                    redirect($recordsPath . '?' . $sectionQuery . 'student_id=' . $postedStudentId);

                } else {
                    throw new RuntimeException('Invalid action.');
                }

            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();

            } catch (PDOException $exception) {
                error_log('Staff records error: ' . $exception->getMessage());
                $error = 'Unable to save the record. Please try again.';
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Load selected student and assigned subjects
|--------------------------------------------------------------------------
*/

$selectedStudent = null;
$assignedSubjects = [];
$gradeRecords = [];
$attendanceRecords = [];

if ($selectedStudentId && $activeSchoolYear) {
    $selectedStudent = $getAccessibleStudent((int) $selectedStudentId);

    if (!$selectedStudent) {
        $error = 'Student not found or you do not have access to this student.';
        $selectedStudentId = null;
    } else {
        $subjectQuery = $pdo->prepare(
            "SELECT
                sub.subject_id,
                sub.subject_code,
                sub.subject_name
             FROM student_subject_enrollments sse
             INNER JOIN subjects sub
                ON sub.subject_id = sse.subject_id
             WHERE sse.student_id = :student_id
             AND sse.school_year_id = :school_year_id
             AND sse.enrollment_status = 'Enrolled'
             AND sub.grade_level_id = :grade_level
             ORDER BY sub.subject_name"
        );

        $subjectQuery->execute([
            'student_id' => $selectedStudentId,
            'grade_level' => $selectedStudent['current_grade_level_id'],
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);

        $assignedSubjects = $subjectQuery->fetchAll();

        $gradeQuery = $pdo->prepare(
            "SELECT
                ar.record_id,
                ar.subject_id,
                ar.grading_period,
                ar.grade,
                ar.remarks,
                ar.recorded_at,
                sub.subject_code,
                sub.subject_name,
                u.username AS recorded_by_name
             FROM academic_records ar
             INNER JOIN subjects sub
                ON sub.subject_id = ar.subject_id
             LEFT JOIN users u
                ON u.user_id = ar.recorded_by
             WHERE ar.student_id = :student_id
             AND ar.school_year_id = :school_year_id
             ORDER BY sub.subject_name, ar.grading_period, ar.record_id DESC"
        );

        $gradeQuery->execute([
            'student_id' => $selectedStudentId,
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);

        $gradeRecords = $gradeQuery->fetchAll();

        $attendanceQuery = $pdo->prepare(
            "SELECT
                ar.attendance_id,
                ar.attendance_date,
                ar.attendance_status,
                ar.recorded_at,
                ar.remarks,
                sub.subject_code,
                sub.subject_name,
                u.username AS recorded_by_name
             FROM attendance_records ar
             INNER JOIN subjects sub
                ON sub.subject_id = ar.subject_id
             LEFT JOIN users u
                ON u.user_id = ar.recorded_by
             INNER JOIN student_subject_enrollments sse
                ON sse.student_id = ar.student_id
                AND sse.subject_id = ar.subject_id
                AND sse.school_year_id = :school_year_id
             WHERE ar.student_id = :student_id
             AND sse.enrollment_status = 'Enrolled'
             ORDER BY ar.attendance_date DESC, sub.subject_name
             LIMIT 30"
        );

        $attendanceQuery->execute([
            'student_id' => $selectedStudentId,
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);

        $attendanceRecords = $attendanceQuery->fetchAll();
    }
}

if ($gradeCard) {
    if (!$selectedStudent) {
        redirect($classPath);
    }
    $pageTitle = 'Student Grade Card';
    $mapehGrades = mapeh_component_grades($pdo, [
        'student_id' => $selectedStudentId,
        'school_year_id' => $activeSchoolYear['school_year_id'],
    ]);
    $cardGrades = [];
    foreach ($gradeRecords as $record) {
        $cardGrades[$record['subject_id']][$record['grading_period']] ??= $record['grade'];
    }
    $finalGrades = [];
    foreach ($assignedSubjects as $subject) {
        $subjectId = (int) $subject['subject_id'];
        $periodGrades = array_intersect_key($cardGrades[$subjectId] ?? [], array_flip($gradingPeriods));
        if (count($periodGrades) === count($gradingPeriods)) {
            $finalGrades[$subjectId] = (int) round(array_sum($periodGrades) / count($gradingPeriods));
        }
    }
    $generalAverage = $finalGrades && count($finalGrades) === count($assignedSubjects)
        ? (int) round(array_sum($finalGrades) / count($finalGrades))
        : null;
    $observedValues = student_observed_values($pdo, [
        'student' => $selectedStudentId,
        'year' => $activeSchoolYear['school_year_id'],
    ]);
    $printingGradeCard = $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['print'] ?? '') === '1';
    $printQuery = http_build_query(['section' => $sectionFilter, 'student_id' => $selectedStudentId, 'print' => 1]);
    if ($printingGradeCard) {
        header('Cache-Control: private, no-store');
        header('X-Frame-Options: SAMEORIGIN');
        require __DIR__ . '/../includes/grade_card_report.php';
        return;
    }
}
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($sectionFilter > 0): ?>
    <div class="portal-back-row">
        <a class="portal-back-link" href="<?= e(BASE_URL . ($gradeCard ? $classPath : '/teacher/my_sections.php')) ?>"><?= $gradeCard ? 'Back to Class' : 'Back to assigned sections' ?></a>
    </div>
<?php endif; ?>
<?php if (!$gradeCard): ?>
<section class="form-card">
    <div class="portal-list-toolbar">
        <h1><?= e($pageTitle) ?></h1>
        <?php if ($class): ?>
            <div class="portal-page-actions class-record-actions">
                <a class="button button-outline report-export-icon" data-teacher-roster
                   aria-label="Print roster" title="Print roster"
                   href="<?= BASE_URL ?>/teacher/class_roster.php?section=<?= $sectionFilter ?>">
                    <?php require __DIR__ . '/../includes/print_icon.php'; ?>
                </a>
                <a class="button button-outline" href="<?= BASE_URL ?>/teacher/subjects.php?section=<?= $sectionFilter ?>">Subjects</a>
                <a class="button button-primary" href="<?= BASE_URL ?>/teacher/attendance.php?section=<?= $sectionFilter ?>">Attendance</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <p class="alert alert-success" role="status"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($activeSchoolYear): ?>
        <p>
            <strong>Active School Year:</strong>
            <?= e($activeSchoolYear['school_year']) ?>
        </p>
    <?php else: ?>
        <p class="alert alert-error">
            No active school year is currently configured.
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="alert alert-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$isAdmin): ?>
        <p class="muted">
            You can only manage students in your assigned sections.
        </p>
    <?php else: ?>
        <p class="muted">
            System Administrator access: all student sections.
        </p>
    <?php endif; ?>

    <div data-live-region="Class roster and student options">
    <?php if (!$students): ?>
        <p>No students are available in this view.</p>
    <?php elseif ($sectionFilter > 0): ?>
        <h2>Students</h2>
        <div class="table-responsive">
            <table class="portal-row-table" aria-label="Class roster">
                <thead>
                    <tr>
                        <th scope="col">Student</th>
                        <th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= e($student['last_name'] . ', ' . trim($student['first_name'] . ' ' . ($student['middle_name'] ?? ''))) ?></td>
                            <td class="portal-table-action-column">
                                <a class="button button-outline" href="<?= BASE_URL ?>/teacher/grade_student.php?section=<?= $sectionFilter ?>&amp;student_id=<?= (int) $student['student_id'] ?>">
                                    Open Student Record
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
    <form method="get" class="portal-form-toolbar">
        <div class="form-group">
            <label for="student_id">Select Student</label>

            <select name="student_id" id="student_id" required>
                <option value="">-- Select a Student --</option>

                <?php foreach ($students as $student): ?>
                    <option
                        value="<?= (int) $student['student_id'] ?>"
                        <?= (string) $selectedStudentId === (string) $student['student_id'] ? 'selected' : '' ?>
                    >
                        <?= e($student['last_name'] . ', ' . $student['first_name']) ?>
                        - Grade <?= e($student['grade_level'] ?? 'Not assigned') ?>
                        - <?= e($student['section_name'] ?? 'No section') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="button button-primary">View Student Records</button>
    </form>
    <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($selectedStudent): ?>

    <section class="form-card" id="student-record">
        <?php if ($gradeCard): ?>
            <h1>Student Information</h1>
            <?php if ($success): ?>
                <p class="alert alert-success" role="status"><?= e($success) ?></p>
            <?php endif; ?>
            <?php if ($error): ?>
                <p class="alert alert-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <h2>Student Information</h2>
        <?php endif; ?>

        <div class="student-record-info">
            <div class="form-group">
                <span>Student Name</span>
                <strong>
                    <?= e(
                        $selectedStudent['first_name'] . ' ' .
                        ($selectedStudent['middle_name'] ?? '') . ' ' .
                        $selectedStudent['last_name']
                    ) ?>
                </strong>
            </div>

            <div class="form-group">
                <span>LRN</span>
                <strong><?= e($selectedStudent['lrn'] ?? 'Not provided') ?></strong>
            </div>

            <div class="form-group">
                <span>Grade Level</span>
                <strong>
                    <?= e($selectedStudent['grade_level'] ?? 'Not assigned') ?>
                </strong>
            </div>

            <div class="form-group">
                <span>Section</span>
                <strong>
                    <?= e($selectedStudent['section_name'] ?? 'Not assigned') ?>
                </strong>
            </div>
        </div>
    </section>

    <?php if ($gradeCard): ?>
        <section class="form-card" id="record-grade">
            <div class="portal-list-toolbar">
                <h2>Grade Card</h2>
                <div class="report-export-icons">
                    <a class="button button-outline report-export-icon" href="?<?= e($printQuery) ?>" data-teacher-roster
                       aria-label="Print grade card" title="Print grade card">
                        <?php require __DIR__ . '/../includes/print_icon.php'; ?>
                    </a>
                    <a class="button button-outline report-export-icon" href="?<?= e($printQuery) ?>" data-teacher-roster data-pdf-preview
                       aria-label="Save as PDF" title="Save as PDF">
                        <?php require __DIR__ . '/../includes/download_icon.php'; ?>
                    </a>
                </div>
            </div>
            <form method="post" data-warn-unsaved>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_grade_card">
                <?php if ($assignedSubjects): ?>
                <div class="table-responsive">
                    <table class="portal-row-table" aria-label="Grade Card">
                        <thead>
                            <tr>
                                <th scope="col">Learning Area</th>
                                <?php foreach ($gradingPeriods as $period): ?>
                                    <th scope="col"><?= e($period) ?></th>
                                <?php endforeach; ?>
                                <th scope="col">Final Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedSubjects as $subject): ?>
                                <?php
                                $subjectId = (int) $subject['subject_id'];
                                $isMapeh = is_mapeh_subject($subject['subject_code']);
                                ?>
                                <tr>
                                    <th scope="row"><?= e($subject['subject_name']) ?></th>
                                    <?php foreach ($gradingPeriods as $period): ?>
                                        <?php $savedGrade = (string) ($cardGrades[$subjectId][$period] ?? ''); ?>
                                        <td>
                                            <?php if ($isMapeh): ?>
                                                <output data-mapeh-overall="<?= e($subjectId . ':' . $period) ?>"><?= e($savedGrade !== '' ? $savedGrade : '—') ?></output>
                                            <?php else: ?>
                                            <input type="hidden" name="previous[<?= $subjectId ?>][<?= e($period) ?>]" value="<?= e($savedGrade) ?>">
                                            <input class="grade-card-input" type="number" min="0" max="100" step="0.01" inputmode="decimal"
                                                   name="grades[<?= $subjectId ?>][<?= e($period) ?>]" value="<?= e($savedGrade) ?>"
                                                   aria-label="<?= e($subject['subject_name'] . ' · ' . $period) ?>">
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td><?= $finalGrades[$subjectId] ?? '—' ?></td>
                                </tr>
                                <?php if ($isMapeh): ?>
                                    <?php require __DIR__ . '/../includes/mapeh_component_rows.php'; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="<?= count($gradingPeriods) + 1 ?>">General Average</th>
                                <td><?= $generalAverage ?? '—' ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php if ($generalAverage === null): ?>
                    <p class="muted">General Average appears once all grading periods are complete.</p>
                <?php endif; ?>
                <?php else: ?>
                    <p>No subjects are enrolled for this school year.</p>
                <?php endif; ?>

                <section class="observed-values-section">
                    <h2>Report on Learner’s Observed Values</h2>
                    <?php require __DIR__ . '/../includes/observed_values_table.php'; ?>
                </section>
                <div class="form-actions record-entry-actions">
                    <button type="submit" class="button button-primary">Save Changes</button>
                </div>
            </form>
        </section>
        <script src="<?= BASE_URL ?>/assets/js/mapeh_grades.js?v=1" defer></script>
        <script src="<?= BASE_URL ?>/assets/js/unsaved_changes.js?v=1" defer></script>
    <?php endif; ?>

    <?php if ($assignedSubjects): ?>

        <?php if (!$gradeCard): ?>
        <section class="form-card" id="record-grade">
            <h2>Record a Grade</h2>
            <p><?= e(trim($selectedStudent['first_name'] . ' ' . $selectedStudent['last_name'])) ?></p>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_grade">
                <input type="hidden" name="student_id" value="<?= (int) $selectedStudent['student_id'] ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="grade_subject">Subject</label>
                        <select data-live-region="Grade subject options" name="subject_id" id="grade_subject" required>
                            <option value="">Select Subject</option>

                            <?php foreach ($assignedSubjects as $subject): ?>
                                <option value="<?= (int) $subject['subject_id'] ?>">
                                    <?= e($subject['subject_code'] . ' - ' . $subject['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="grading_period">Grading Period</label>
                        <select name="grading_period" id="grading_period" required>
                            <option value="">Select grading period</option>

                            <?php foreach ($gradingPeriods as $period): ?>
                                <option value="<?= e($period) ?>">
                                    <?= e($period) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="grade">Grade</label>
                        <input
                            type="number"
                            name="grade"
                            id="grade"
                            min="0"
                            max="100"
                            step="0.01"
                            placeholder="Enter grade"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="grade_remarks">Remarks</label>
                        <input
                            type="text"
                            name="remarks"
                            id="grade_remarks"
                            placeholder="Optional remarks"
                        >
                    </div>
                </div>

                <div class="form-actions record-entry-actions">
                    <button type="submit" class="button button-primary">
                        Save Grade
                    </button>
                </div>
            </form>
        </section>

        <section class="form-card">
            <h2>Record Subject Attendance</h2>
            <p>Record or update the student's attendance for an assigned subject.</p>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_attendance">
                <input type="hidden" name="student_id" value="<?= (int) $selectedStudent['student_id'] ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="attendance_subject">Subject</label>
                        <select data-live-region="Attendance subject options" name="subject_id" id="attendance_subject" required>
                            <option value="">Select Subject</option>

                            <?php foreach ($assignedSubjects as $subject): ?>
                                <option value="<?= (int) $subject['subject_id'] ?>">
                                    <?= e($subject['subject_code'] . ' - ' . $subject['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="attendance_date">Attendance Date</label>
                        <input
                            type="date"
                            name="attendance_date"
                            id="attendance_date"
                            value="<?= e($attendanceToday) ?>"
                            max="<?= e($attendanceToday) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="attendance_status">Attendance Status</label>
                        <select name="attendance_status" id="attendance_status" required>
                            <option value="">Select Status</option>

                            <?php foreach ($attendanceStatuses as $status): ?>
                                <option value="<?= e($status) ?>">
                                    <?= e($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="attendance_remarks">Remarks</label>
                        <input
                            type="text"
                            name="attendance_remarks"
                            id="attendance_remarks"
                            placeholder="Optional remarks"
                        >
                    </div>
                </div>

                <div class="form-actions record-entry-actions">
                    <button type="submit" class="button button-primary">
                        Save Attendance
                    </button>
                </div>
            </form>
        </section>
        <?php endif; ?>

    <?php elseif (!$gradeCard): ?>

        <section class="form-card" id="record-grade">
            <h2>No Assigned Subjects</h2>
            <p>
                This student does not have any enrolled subjects for the active school year.
                Assign subjects first through Subject Management.
            </p>
        </section>

    <?php endif; ?>

    <?php if ($gradeCard): ?>
        <?php
        $enrollments = $pdo->prepare(
            'SELECT sub.subject_code, sub.subject_name, enrolled.enrollment_status
             FROM student_subject_enrollments enrolled JOIN subjects sub ON sub.subject_id = enrolled.subject_id
             WHERE enrolled.student_id = :student AND enrolled.school_year_id = :year
             ORDER BY sub.subject_name'
        );
        $enrollments->execute(['student' => $selectedStudentId, 'year' => $activeSchoolYear['school_year_id']]);
        $studentEnrollments = $enrollments->fetchAll();
        $manageSubjectsPath = '/teacher/subjects.php?' . $sectionQuery . 'student_id=' . $selectedStudentId;
        $academicHistory = student_academic_history($pdo, (int) $selectedStudentId);
        $attendance = student_attendance_for_school_year($pdo, (int) $selectedStudentId, $activeSchoolYear);
        $attendanceSummary = $attendance['summary'];
        $attendanceDetails = $attendance['details'];
        require __DIR__ . '/../includes/student_history_panels.php';
        ?>
    <?php else: ?>
    <section class="form-card" data-live-region="Grade records">
        <h2>Grade Records</h2>

        <?php if ($gradeRecords): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Grading Period</th>
                            <th class="portal-table-number">Grade</th>
                            <th>Remarks</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($gradeRecords as $record): ?>
                            <tr>
                                <td>
                                    <?= e($record['subject_code'] . ' - ' . $record['subject_name']) ?>
                                </td>
                                <td><?= e($record['grading_period'] ?? '') ?></td>
                                <td class="portal-table-number"><?= e((string) $record['grade']) ?></td>
                                <td><?= e($record['remarks'] ?? '') ?></td>
                                <td><?= e($record['recorded_by_name'] ?? 'Previous record') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No grade records found for this student.</p>
        <?php endif; ?>
    </section>

    <section class="form-card" data-live-region="Attendance records">
        <h2>Subject Attendance Records</h2>

        <?php if ($attendanceRecords): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($attendanceRecords as $record): ?>
                            <tr>
                                <td>
                                    <?= e($record['attendance_date']) ?>
                                    <?php if ($record['recorded_at'] !== null): ?>
                                        <br><small class="muted">Recorded <?= e(format_attendance_recorded_at($record['recorded_at'])) ?> PHT</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e($record['subject_code'] . ' - ' . $record['subject_name']) ?>
                                </td>
                                <td><?= e($record['attendance_status']) ?></td>
                                <td><?= e($record['remarks'] ?? '') ?></td>
                                <td><?= e($record['recorded_by_name'] ?? 'Previous record') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No attendance records found for this student.</p>
        <?php endif; ?>
    </section>

    <?php endif; ?>
<?php endif; ?>

<?php if ($class): ?>
    <?php $documentTitle = $gradeCard ? 'Grade Card' : 'Class Roster'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/teacher_roster.css?v=4">
    <dialog id="teacher-roster-dialog" aria-labelledby="teacher-roster-title">
        <div class="teacher-roster-toolbar">
            <h2 id="teacher-roster-title"><?= e($documentTitle) ?></h2>
            <div class="teacher-roster-tools">
                <button type="button" class="button button-outline report-export-icon" data-roster-print
                        aria-label="Print" title="Print" disabled>
                    <?php require __DIR__ . '/../includes/print_icon.php'; ?>
                </button>
                <?php if ($gradeCard): ?>
                    <button type="button" class="button button-outline report-export-icon" data-roster-save-pdf
                            aria-label="Save as PDF" title="Save as PDF" aria-describedby="print-pdf-hint" disabled>
                        <?php require __DIR__ . '/../includes/download_icon.php'; ?>
                    </button>
                <?php endif; ?>
                <div class="teacher-roster-zoom" role="group" aria-label="Zoom">
                    <button type="button" class="button button-outline" data-roster-zoom-out aria-label="Zoom out" disabled>−</button>
                    <output aria-live="polite" aria-label="Zoom level">100%</output>
                    <button type="button" class="button button-outline" data-roster-zoom-in aria-label="Zoom in" disabled>+</button>
                </div>
            </div>
            <button type="button" class="button button-outline" data-roster-close autofocus>Close</button>
        </div>
        <?php if ($gradeCard): ?>
            <p class="teacher-print-hint muted" id="print-pdf-hint" role="status" hidden>Choose Save as PDF as the destination in the print dialog.</p>
        <?php endif; ?>
        <p class="teacher-roster-loading" role="status" hidden>Loading document…</p>
        <iframe title="<?= e($documentTitle) ?> preview" hidden></iframe>
    </dialog>
    <script src="<?= BASE_URL ?>/assets/js/teacher_roster.js?v=3" defer></script>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
