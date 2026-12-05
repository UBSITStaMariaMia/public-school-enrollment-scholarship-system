<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/teacher_roster.php';
require_once __DIR__ . '/../includes/subject_attendance.php';
require_role('Teacher');

$teacherId = (int) current_user()['user_id'];
$today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $isPost ? $_POST : $_GET;
$sectionId = filter_var($input['section'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$subjectId = filter_var($input['subject'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$attendanceDate = $input['date'] ?? $today;
$error = '';
$savedCount = filter_var($_GET['saved'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$sectionsQuery = $pdo->prepare(
    "SELECT a.assignment_id, sec.section_id, sec.section_name, sec.grade_level_id, gl.grade_level,
            y.school_year_id, y.school_year, y.start_date, y.end_date
     FROM teacher_section_assignments a
     JOIN sections sec ON sec.section_id = a.section_id AND sec.school_year_id = a.school_year_id
     JOIN grade_levels gl ON gl.grade_level_id = sec.grade_level_id
     JOIN school_years y ON y.school_year_id = sec.school_year_id AND y.status = 'Active'
     WHERE a.teacher_user_id = :teacher ORDER BY gl.grade_level, sec.section_name"
);
$sectionsQuery->execute(['teacher' => $teacherId]);
$sections = array_column($sectionsQuery->fetchAll(), null, 'section_id');
if (!$isPost && !$sectionId && $sections) {
    $sectionId = (int) array_key_first($sections);
}
$section = $sections[$sectionId] ?? null;
$subjects = [];
if ($section) {
    $allowedSubjects = $pdo->prepare(
        'SELECT sub.subject_id, sub.subject_name FROM subjects sub
         WHERE sub.grade_level_id = :grade
           AND (NOT EXISTS (SELECT 1 FROM teacher_assignment_subjects WHERE assignment_id = :scope)
                OR EXISTS (SELECT 1 FROM teacher_assignment_subjects WHERE assignment_id = :assignment AND subject_id = sub.subject_id))
         ORDER BY sub.subject_name'
    );
    $allowedSubjects->execute(['grade' => $section['grade_level_id'], 'scope' => $section['assignment_id'], 'assignment' => $section['assignment_id']]);
    $subjects = $allowedSubjects->fetchAll(PDO::FETCH_KEY_PAIR);
}
if (!$isPost && !isset($subjects[$subjectId])) {
    $subjectId = (int) array_key_first($subjects);
}

$firstDate = $section['start_date'] ?? '';
$lastDate = min($today, $section['end_date'] ?? $today);
if (!$isPost && !isset($input['date']) && $firstDate <= $lastDate) {
    $attendanceDate = $lastDate;
}
$dateValue = is_string($attendanceDate) ? DateTimeImmutable::createFromFormat('!Y-m-d', $attendanceDate) : false;
$validDate = $dateValue && $dateValue->format('Y-m-d') === $attendanceDate
    && $attendanceDate >= $firstDate && $attendanceDate <= $lastDate;

$roster = [];
if ($section && isset($subjects[$subjectId]) && $validDate) {
    $membership = teacher_roster_membership_sql();
    $loadRoster = $pdo->prepare(
        "SELECT s.student_id, s.first_name, s.middle_name, s.last_name,
                (SELECT marks.attendance_status FROM attendance_records marks
                 WHERE marks.student_id = s.student_id AND marks.subject_id = :mark_subject
                   AND marks.attendance_date = :mark_date ORDER BY marks.attendance_id DESC LIMIT 1) AS attendance_status
         FROM ($membership) roster
         JOIN students s ON s.student_id = roster.student_id AND s.archived_at IS NULL
         JOIN student_subject_enrollments enrolled ON enrolled.student_id = s.student_id
            AND enrolled.school_year_id = roster.school_year_id AND enrolled.subject_id = :roster_subject
            AND enrolled.enrollment_status = 'Enrolled'
         WHERE roster.section_id = :section AND roster.school_year_id = :year
         ORDER BY s.last_name, s.first_name, s.student_id"
    );
    $scope = ['mark_subject' => $subjectId, 'mark_date' => $attendanceDate,
        'roster_subject' => $subjectId, 'section' => $sectionId, 'year' => $section['school_year_id']];
    $loadRoster->execute($scope);
    $roster = array_column($loadRoster->fetchAll(), null, 'student_id');
}

if ($isPost) {
    $csrf = $_POST['csrf_token'] ?? null;
    $marks = $_POST['marks'] ?? [];
    $previous = $_POST['previous'] ?? [];
    if (!is_string($csrf) || !verify_csrf_token($csrf)) {
        $error = 'Your session expired. Reload the roster and try again.';
    } elseif (!$section || !isset($subjects[$subjectId]) || !$validDate || !is_array($marks) || !is_array($previous)) {
        $error = 'Select a valid assigned section, subject, and school date.';
    } else {
        try {
            $changes = [];
            foreach ($marks as $studentId => $mark) {
                $oldMark = $previous[$studentId] ?? null;
                if (!isset($roster[$studentId]) || !in_array($mark, PORTAL_ATTENDANCE_STATUSES, true)
                    || ($oldMark !== '' && !in_array($oldMark, PORTAL_ATTENDANCE_STATUSES, true))) {
                    throw new RuntimeException('A submitted mark is invalid for this roster. Reload the class and try again.');
                }
                if ($mark !== $oldMark) {
                    $changes[$studentId] = [$mark, $oldMark];
                }
            }
            if (!$marks) {
                throw new RuntimeException('Mark at least one student before saving.');
            }
            if ($changes) {
                $pdo->beginTransaction();
                $assignmentLock = $pdo->prepare(
                    "SELECT a.assignment_id FROM teacher_section_assignments a
                     JOIN school_years y ON y.school_year_id = a.school_year_id AND y.status = 'Active'
                     WHERE a.assignment_id = :assignment AND a.teacher_user_id = :teacher FOR UPDATE"
                );
                $assignmentLock->execute(['assignment' => $section['assignment_id'], 'teacher' => $teacherId]);
                if (!$assignmentLock->fetchColumn()) {
                    throw new RuntimeException('This section is no longer assigned to you.');
                }
                $allowedSubjects->execute(['grade' => $section['grade_level_id'], 'scope' => $section['assignment_id'], 'assignment' => $section['assignment_id']]);
                if (!isset($allowedSubjects->fetchAll(PDO::FETCH_KEY_PAIR)[$subjectId])) {
                    throw new RuntimeException('This subject is no longer assigned to you.');
                }

                $loadRoster->execute($scope);
                $updatedRoster = array_column($loadRoster->fetchAll(), null, 'student_id');
                if (array_diff_key($changes, $updatedRoster)) {
                    throw new RuntimeException('The class roster changed. Reload it before saving.');
                }

                $written = 0;
                ksort($changes, SORT_NUMERIC);
                foreach ($changes as $studentId => [$mark, $oldMark]) {
                    if (save_subject_attendance($pdo, (int) $studentId, $subjectId, $attendanceDate, $mark, $teacherId, null, $oldMark)) {
                        $written++;
                    }
                }
                $pdo->commit();
            }
            redirect('/teacher/attendance.php?' . http_build_query([
                'section' => $sectionId, 'subject' => $subjectId, 'date' => $attendanceDate, 'saved' => $written ?? 0,
            ]));
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Save class attendance: ' . $exception->getMessage());
            $error = 'Could not save class attendance. Try again.';
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        }
    }
}

$pageTitle = 'Class Attendance';
require __DIR__ . '/../includes/header.php';
?>
<div class="portal-back-row">
    <a class="portal-back-link" href="<?= BASE_URL ?>/teacher/student_records.php">Back to Grades and Attendance</a>
</div>
<section class="form-card form-card-wide">
    <h1>Class Attendance</h1>
    <?php if ($error !== ''): ?>
        <p class="error-message" role="alert"><?= e($error) ?></p>
    <?php elseif ($savedCount !== false): ?>
        <p class="success-message" role="status"><?= $savedCount ? "Attendance saved for $savedCount " . ($savedCount === 1 ? 'student.' : 'students.') : 'Attendance is up to date.' ?></p>
    <?php endif; ?>

    <?php if (!$sections): ?>
        <p>You have no assigned sections for the active school year.</p>
    <?php else: ?>
        <form method="get" class="portal-form-toolbar">
            <label>Section
                <select name="section" required>
                    <?php foreach ($sections as $option): ?>
                        <option value="<?= (int) $option['section_id'] ?>" <?= $sectionId === (int) $option['section_id'] ? 'selected' : '' ?>>
                            Grade <?= (int) $option['grade_level'] ?> · <?= e($option['section_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Subject
                <select name="subject">
                    <?php if (!$subjects): ?><option value="">No subjects in this section</option><?php endif; ?>
                    <?php foreach ($subjects as $id => $name): ?>
                        <option value="<?= (int) $id ?>" <?= $subjectId === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date
                <input type="date" name="date" min="<?= e($firstDate) ?>" max="<?= e($lastDate) ?>"
                       value="<?= e(is_string($attendanceDate) ? $attendanceDate : '') ?>" required>
            </label>
            <button type="submit" class="button button-outline">Load Class</button>
        </form>

        <?php if ($section && !$validDate): ?>
            <p class="muted">Choose a school date up to today.</p>
        <?php elseif (!$subjects): ?>
            <p class="muted">There are no subjects available for this section.</p>
        <?php elseif (!$roster): ?>
            <p class="muted">No active students are enrolled in this subject.</p>
        <?php else: ?>
            <form method="post" class="class-attendance-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="section" value="<?= $sectionId ?>">
                <input type="hidden" name="subject" value="<?= $subjectId ?>">
                <input type="hidden" name="date" value="<?= e($attendanceDate) ?>">
                <div class="portal-list-toolbar">
                    <h2><?= e($section['section_name']) ?> · <?= e($subjects[$subjectId]) ?></h2>
                    <button type="button" class="button button-outline" data-mark-unrecorded hidden>Mark Unrecorded Present</button>
                </div>
                <div class="table-responsive">
                    <table class="portal-row-table" aria-label="Class attendance roster">
                        <thead><tr><th scope="col">Student</th><th scope="col">Attendance</th></tr></thead>
                        <tbody>
                        <?php foreach ($roster as $student): ?>
                            <?php
                            $id = (int) $student['student_id'];
                            $name = $student['last_name'] . ', ' . trim($student['first_name'] . ' ' . ($student['middle_name'] ?? ''));
                            $mark = $student['attendance_status'] ?? '';
                            ?>
                            <tr>
                                <th scope="row"><?= e($name) ?></th>
                                <td>
                                    <input type="hidden" name="previous[<?= $id ?>]" value="<?= e($mark) ?>">
                                    <fieldset class="attendance-status-options">
                                        <legend class="portal-visually-hidden">Attendance for <?= e($name) ?></legend>
                                        <?php foreach (PORTAL_ATTENDANCE_STATUSES as $status): ?>
                                            <label>
                                                <input type="radio" class="portal-visually-hidden" name="marks[<?= $id ?>]" value="<?= e($status) ?>" <?= $mark === $status ? 'checked' : '' ?>>
                                                <span><?= e($status) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </fieldset>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="muted">Students without a selection stay unrecorded.</p>
                <div class="form-actions"><button type="submit" class="button button-primary">Save Attendance</button></div>
            </form>
            <script src="<?= BASE_URL ?>/assets/js/teacher_attendance.js" defer></script>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
