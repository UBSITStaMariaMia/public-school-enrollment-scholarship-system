
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('System Administrator', 'Teacher');
require_once __DIR__ . '/../includes/teacher_roster.php';

$pageTitle = 'Subject Management';
$user = current_user();

$success = '';
if (!is_portal_live_refresh()) {
    $success = $_SESSION['subject_management_success'] ?? '';
    unset($_SESSION['subject_management_success']);
}
$isTeacher = $user['role_name'] === 'Teacher';
$subjectPath = $isTeacher ? '/teacher/subjects.php' : '/staff/subjects.php';
$error = '';
$subjectStatuses = ['Enrolled', 'Dropped', 'Completed'];

$activeSchoolYear = $pdo->query(
    "SELECT school_year_id, school_year
     FROM school_years
     WHERE status = 'Active'
     LIMIT 1"
)->fetch();

$studentSource = 'students s';
$studentGradeColumn = 's.current_grade_level_id';
$studentSectionColumn = 's.current_section_id';
$teacherSections = [];
$assignmentSql = '1 = 1';
$assignmentParams = [];
if ($isTeacher) {
    $rosterSql = teacher_roster_membership_sql();
    $studentSource = "($rosterSql) roster
        INNER JOIN students s ON s.student_id = roster.student_id
        INNER JOIN sections sec ON sec.section_id = roster.section_id AND sec.school_year_id = roster.school_year_id
        INNER JOIN teacher_section_assignments a ON a.section_id = sec.section_id AND a.school_year_id = sec.school_year_id";
    $studentGradeColumn = 'sec.grade_level_id';
    $studentSectionColumn = 'sec.section_id';
    $assignmentSql = 'a.teacher_user_id = :teacher AND a.school_year_id = :assignment_year AND s.archived_at IS NULL';
    $assignmentParams = [
        'teacher' => $user['user_id'],
        'assignment_year' => $activeSchoolYear['school_year_id'] ?? 0,
    ];
    $sectionQuery = $pdo->prepare(
        'SELECT a.assignment_id, sec.section_id, sec.section_name, sec.grade_level_id, g.grade_level
         FROM teacher_section_assignments a
         JOIN sections sec ON sec.section_id = a.section_id AND sec.school_year_id = a.school_year_id
         JOIN grade_levels g ON g.grade_level_id = sec.grade_level_id
         WHERE a.teacher_user_id = :teacher AND a.school_year_id = :assignment_year
         ORDER BY g.grade_level, sec.section_name'
    );
    $sectionQuery->execute($assignmentParams);
    $teacherSections = array_column($sectionQuery->fetchAll(), null, 'section_id');
}

$studentList = $pdo->prepare(
    "SELECT
        s.student_id,
        s.lrn,
        s.first_name,
        s.middle_name,
        s.last_name,
        g.grade_level,
        $studentSectionColumn AS section_id
     FROM $studentSource
     INNER JOIN grade_levels g
        ON $studentGradeColumn = g.grade_level_id
     WHERE $assignmentSql ORDER BY s.last_name, s.first_name"
);
$studentList->execute($assignmentParams);
$students = $studentList->fetchAll();

$selectedStudentId = filter_var($_GET['student_id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $postedStudentId = filter_input(
        INPUT_POST,
        'student_id',
        FILTER_VALIDATE_INT
    );

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page.';

    } elseif (!$activeSchoolYear) {
        $error = 'There is no active school year.';

    } elseif (!$postedStudentId) {
        $error = 'Please select a valid student.';

    } else {
        $studentCheck = $pdo->prepare(
            "SELECT s.student_id, $studentGradeColumn AS current_grade_level_id
             FROM $studentSource
             WHERE s.student_id = :student_id AND $assignmentSql"
        );

        $studentCheck->execute($assignmentParams + [
            'student_id' => $postedStudentId
        ]);

        $studentForAction = $studentCheck->fetch();

        if (!$studentForAction || !$studentForAction['current_grade_level_id']) {
            $error = 'Student not found or has no assigned grade level.';

        } else {
            try {
                if ($action === 'assign_subjects') {
                    $subjectIds = $_POST['subject_ids'] ?? [];

                    if (!is_array($subjectIds) || empty($subjectIds)) {
                        throw new RuntimeException(
                            'Please select at least one subject.'
                        );
                    }

                    $pdo->beginTransaction();

                    $subjectCheck = $pdo->prepare(
                        "SELECT subject_id
                         FROM subjects
                         WHERE subject_id = :subject_id
                         AND grade_level_id = :grade_level_id"
                    );

                    $existingCheck = $pdo->prepare(
                        "SELECT subject_enrollment_id
                         FROM student_subject_enrollments
                         WHERE student_id = :student_id
                         AND subject_id = :subject_id
                         AND school_year_id = :school_year_id"
                    );

                    $reactivate = $pdo->prepare(
                        "UPDATE student_subject_enrollments
                         SET enrollment_status = 'Enrolled',
                             assigned_by = :assigned_by,
                             auto_assigned = 0
                         WHERE student_id = :student_id
                         AND subject_id = :subject_id
                         AND school_year_id = :school_year_id"
                    );

                    $insert = $pdo->prepare(
                        "INSERT INTO student_subject_enrollments
                         (student_id, subject_id, school_year_id,
                          enrollment_status, assigned_by)
                         VALUES
                         (:student_id, :subject_id, :school_year_id,
                          'Enrolled', :assigned_by)"
                    );

                    $processedSubjects = [];

                    foreach ($subjectIds as $subjectId) {
                        $subjectId = filter_var(
                            $subjectId,
                            FILTER_VALIDATE_INT
                        );

                        if (
                            !$subjectId ||
                            in_array($subjectId, $processedSubjects, true)
                        ) {
                            throw new RuntimeException(
                                'Invalid or duplicate subject selection.'
                            );
                        }

                        $processedSubjects[] = $subjectId;

                        $subjectCheck->execute([
                            'subject_id' => $subjectId,
                            'grade_level_id' => $studentForAction['current_grade_level_id']
                        ]);

                        if (!$subjectCheck->fetch()) {
                            throw new RuntimeException(
                                'Selected subjects must match the student grade level.'
                            );
                        }

                        $existingCheck->execute([
                            'student_id' => $postedStudentId,
                            'subject_id' => $subjectId,
                            'school_year_id' => $activeSchoolYear['school_year_id']
                        ]);

                        $existing = $existingCheck->fetch();

                        if ($existing) {
                            $reactivate->execute([
                                'assigned_by' => $user['user_id'],
                                'student_id' => $postedStudentId,
                                'subject_id' => $subjectId,
                                'school_year_id' => $activeSchoolYear['school_year_id']
                            ]);
                        } else {
                            $insert->execute([
                                'student_id' => $postedStudentId,
                                'subject_id' => $subjectId,
                                'school_year_id' => $activeSchoolYear['school_year_id'],
                                'assigned_by' => $user['user_id']
                            ]);
                        }
                    }

                    $pdo->commit();

                    $_SESSION['subject_management_success'] = 'Selected subjects were assigned successfully.';
                    redirect($subjectPath . '?student_id=' . $postedStudentId);

                } elseif ($action === 'update_status') {
                    $assignmentId = filter_var(
                        $_POST['assignment_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    $newStatus = $_POST['enrollment_status'] ?? '';

                    if (!$assignmentId || !in_array($newStatus, $subjectStatuses, true)) {
                        throw new RuntimeException(
                            'Invalid assignment or status.'
                        );
                    }

                    $update = $pdo->prepare(
                        "UPDATE student_subject_enrollments
                         SET enrollment_status = :status, auto_assigned = 0
                         WHERE subject_enrollment_id = :assignment_id
                         AND student_id = :student_id
                         AND school_year_id = :school_year_id"
                    );

                    $update->execute([
                        'status' => $newStatus,
                        'assignment_id' => $assignmentId,
                        'student_id' => $postedStudentId,
                        'school_year_id' => $activeSchoolYear['school_year_id']
                    ]);

                    $_SESSION['subject_management_success'] = 'Subject assignment status updated.';
                    redirect($subjectPath . '?student_id=' . $postedStudentId);

                } else {
                    throw new RuntimeException('Invalid action.');
                }

            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    'Subject management error: ' . $exception->getMessage()
                );

                $error = 'Unable to process the subject assignment. Please try again.';
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $exception->getMessage();
            }
        }
    }

    if (!empty($postedStudentId)) {
        $selectedStudentId = $postedStudentId;
    }
}

$selectedStudent = null;
$availableSubjects = [];
$assignments = [];

if ($selectedStudentId) {
    $studentQuery = $pdo->prepare(
        "SELECT
            s.student_id,
            s.lrn,
            s.first_name,
            s.middle_name,
            s.last_name,
            $studentGradeColumn AS current_grade_level_id,
            g.grade_level
         FROM $studentSource
         LEFT JOIN grade_levels g
            ON $studentGradeColumn = g.grade_level_id
         WHERE s.student_id = :student_id AND $assignmentSql"
    );

    $studentQuery->execute($assignmentParams + [
        'student_id' => $selectedStudentId
    ]);

    $selectedStudent = $studentQuery->fetch();

    if (
        $selectedStudent &&
        $selectedStudent['current_grade_level_id'] &&
        $activeSchoolYear
    ) {
        $availableQuery = $pdo->prepare(
            "SELECT
                sub.subject_id,
                sub.subject_code,
                sub.subject_name,
                existing.enrollment_status
             FROM subjects sub
             LEFT JOIN student_subject_enrollments existing
                ON existing.subject_id = sub.subject_id
                AND existing.student_id = :student_id
                AND existing.school_year_id = :school_year_id
             WHERE sub.grade_level_id = :grade_level_id
             AND (
                existing.subject_enrollment_id IS NULL
                OR existing.enrollment_status = 'Dropped'
             )
             ORDER BY sub.subject_name"
        );

        $availableQuery->execute([
            'student_id' => $selectedStudentId,
            'school_year_id' => $activeSchoolYear['school_year_id'],
            'grade_level_id' => $selectedStudent['current_grade_level_id']
        ]);

        $availableSubjects = $availableQuery->fetchAll();

        $assignmentQuery = $pdo->prepare(
            "SELECT
                sse.subject_enrollment_id,
                sse.enrollment_status,
                sse.assigned_at,
                sub.subject_code,
                sub.subject_name
             FROM student_subject_enrollments sse
             INNER JOIN subjects sub
                ON sse.subject_id = sub.subject_id
             WHERE sse.student_id = :student_id
             AND sse.school_year_id = :school_year_id
             ORDER BY sub.subject_name"
        );

        $assignmentQuery->execute([
            'student_id' => $selectedStudentId,
            'school_year_id' => $activeSchoolYear['school_year_id']
        ]);

        $assignments = $assignmentQuery->fetchAll();

    } elseif (!$selectedStudent) {
        $error = 'Selected student was not found.';
    }
}

$currentSection = null;
$sectionSubjects = [];
$viewedSubject = null;
$subjectStudents = [];
if ($isTeacher) {
    $studentsById = array_column($students, null, 'student_id');
    $studentSection = $selectedStudent ? $studentsById[$selectedStudentId]['section_id'] ?? null : null;
    $requestedSection = filter_var($_GET['section'] ?? null, FILTER_VALIDATE_INT);
    $currentSection = $teacherSections[$studentSection ?? $requestedSection] ?? null;
    if (!$currentSection) {
        redirect('/teacher/my_sections.php');
    }
    $currentSectionId = (int) $currentSection['section_id'];
    $classSubjectsPath = $subjectPath . '?section=' . $currentSectionId;
    $classPagePath = '/teacher/student_records.php?section=' . $currentSectionId;
    $pageTitle = $selectedStudent ? 'Manage Student Subjects' : 'Class Subjects';

    if (!$selectedStudent) {
        $sectionCatalog = $pdo->prepare(
            "SELECT sub.subject_id, sub.subject_code, sub.subject_name, COUNT(DISTINCT member.student_id) AS enrolled_count
             FROM subjects sub
             LEFT JOIN student_subject_enrollments enrolled ON enrolled.subject_id = sub.subject_id
                AND enrolled.school_year_id = :year AND enrolled.enrollment_status = 'Enrolled'
             LEFT JOIN ($rosterSql) roster ON roster.student_id = enrolled.student_id
                AND roster.school_year_id = enrolled.school_year_id AND roster.section_id = :section
             LEFT JOIN students member ON member.student_id = roster.student_id AND member.archived_at IS NULL
             WHERE sub.grade_level_id = :grade
               AND (NOT EXISTS (SELECT 1 FROM teacher_assignment_subjects WHERE assignment_id = :scope)
                    OR EXISTS (SELECT 1 FROM teacher_assignment_subjects WHERE assignment_id = :assignment AND subject_id = sub.subject_id))
             GROUP BY sub.subject_id, sub.subject_code, sub.subject_name
             ORDER BY sub.subject_name"
        );
        $sectionCatalog->execute([
            'section' => $currentSectionId, 'year' => $assignmentParams['assignment_year'],
            'grade' => $currentSection['grade_level_id'],
            'scope' => $currentSection['assignment_id'], 'assignment' => $currentSection['assignment_id'],
        ]);
        $sectionSubjects = array_column($sectionCatalog->fetchAll(), null, 'subject_id');
        $requestedSubject = filter_var($_GET['subject_id'] ?? null, FILTER_VALIDATE_INT);
        $viewedSubject = $sectionSubjects[$requestedSubject] ?? null;
        if ($requestedSubject && !$viewedSubject) {
            redirect($classSubjectsPath);
        }
        if ($viewedSubject) {
            $members = $pdo->prepare(
                'SELECT student_id FROM student_subject_enrollments
                 WHERE subject_id = :subject AND school_year_id = :year AND enrollment_status = "Enrolled"'
            );
            $members->execute(['subject' => $requestedSubject, 'year' => $assignmentParams['assignment_year']]);
            $enrolledIds = array_fill_keys($members->fetchAll(PDO::FETCH_COLUMN), true);
            $subjectStudents = array_filter($studentsById, static fn (array $student): bool =>
                (int) $student['section_id'] === $currentSectionId && isset($enrolledIds[$student['student_id']]));
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($currentSection): ?>
    <div class="portal-back-row">
        <?php if ($selectedStudent): ?>
            <a class="portal-back-link" href="<?= BASE_URL ?>/teacher/grade_student.php?section=<?= $currentSectionId ?>&amp;student_id=<?= (int) $selectedStudent['student_id'] ?>">Back to Student Record</a>
        <?php elseif ($viewedSubject): ?>
            <a class="portal-back-link" href="<?= e(BASE_URL . $classSubjectsPath) ?>">Back to Class Subjects</a>
        <?php else: ?>
            <a class="portal-back-link" href="<?= e(BASE_URL . $classPagePath) ?>">Back to Class</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<section class="form-card subject-management-card">
    <h1><?= e($pageTitle) ?></h1>

    <?php if ($success): ?>
        <p class="alert alert-success" role="status"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="alert alert-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$activeSchoolYear): ?>
        <p class="alert alert-error">
            No active school year is currently configured.
        </p>
    <?php else: ?>
        <p>
            <strong>Active School Year:</strong>
            <?= e($activeSchoolYear['school_year']) ?>
        </p>
    <?php endif; ?>

    <?php if ($currentSection && !$selectedStudent): ?>
        <p class="muted">Grade <?= (int) $currentSection['grade_level'] ?> · <?= e($currentSection['section_name']) ?></p>
        <?php if ($viewedSubject): ?>
            <div data-live-region="Subject roster">
                <h2><?= e($viewedSubject['subject_name']) ?></h2>
                <?php if ($subjectStudents): ?>
                    <div class="table-responsive">
                        <table class="portal-row-table" aria-label="Students enrolled in this subject">
                            <thead><tr><th scope="col">Student</th><th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th></tr></thead>
                            <tbody>
                                <?php foreach ($subjectStudents as $student): ?>
                                    <tr>
                                        <th scope="row"><?= e($student['last_name'] . ', ' . trim($student['first_name'] . ' ' . ($student['middle_name'] ?? ''))) ?></th>
                                        <td class="portal-table-action-column">
                                            <a class="button button-outline" href="<?= BASE_URL ?>/teacher/grade_student.php?section=<?= $currentSectionId ?>&amp;student_id=<?= (int) $student['student_id'] ?>">Open Student Record</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No students are enrolled in this subject.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div data-live-region="Section subjects">
                <?php if (!$sectionSubjects): ?>
                    <p class="muted">No subjects are assigned for this class.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="portal-row-table" aria-label="Section subjects">
                            <thead>
                                <tr>
                                    <th scope="col">Subject Code</th>
                                    <th scope="col">Subject</th>
                                    <th scope="col" class="portal-table-number">Students Enrolled</th>
                                    <th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sectionSubjects as $sectionSubject): ?>
                                    <tr>
                                        <td><?= e($sectionSubject['subject_code']) ?></td>
                                        <th scope="row"><?= e($sectionSubject['subject_name']) ?></th>
                                        <td class="portal-table-number"><?= (int) $sectionSubject['enrolled_count'] ?></td>
                                        <td class="portal-table-action-column">
                                            <a class="button button-outline" href="<?= e(BASE_URL . $classSubjectsPath) ?>&amp;subject_id=<?= (int) $sectionSubject['subject_id'] ?>">View Students</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php elseif (!$isTeacher): ?>
    <div data-live-region="Subject student options" >
    <?php if (!$students): ?>
        <p><?= $isTeacher && !$currentSection ? 'You have no assigned sections for this school year.' : 'No students are available for subject management.' ?></p>
    <?php else: ?>
    <form method="get" class="portal-form-toolbar">
        <?php if ($currentSection): ?>
            <input type="hidden" name="section" value="<?= $currentSectionId ?>">
        <?php endif; ?>
        <div class="form-group">
            <label for="student_id"><?= $isTeacher ? 'Manage a Student’s Subjects' : 'Select Student' ?></label>

            <select name="student_id" id="student_id" required>
                <option value="">-- Select a Student --</option>

                <?php foreach ($students as $student): ?>
                    <option
                        value="<?= (int) $student['student_id'] ?>"
                        <?= (string) $selectedStudentId === (string) $student['student_id'] ? 'selected' : '' ?>>
                        <?= e($student['last_name'] . ', ' . $student['first_name']) ?>
                        - Grade <?= e($student['grade_level']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="button button-primary">
            View Student Subjects
        </button>
    </form>
    <?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<?php if ($selectedStudent): ?>

    <section class="form-card subject-management-card" data-live-region="Subject student information">
        <h2>Student Information</h2>

        <div class="student-information-grid">
            <div>
                <span class="subject-info-label">Student Name</span>
                <strong>
                    <?= e(
                        $selectedStudent['first_name'] . ' ' .
                        ($selectedStudent['middle_name'] ?? '') . ' ' .
                        $selectedStudent['last_name']
                    ) ?>
                </strong>
            </div>

            <div>
                <span class="subject-info-label">LRN</span>
                <strong>
                    <?= e($selectedStudent['lrn'] ?? 'Not provided') ?>
                </strong>
            </div>

            <div>
                <span class="subject-info-label">Grade Level</span>
                <strong>
                    <?= e($selectedStudent['grade_level'] ?? 'Not assigned') ?>
                </strong>
            </div>
        </div>
    </section>

    <?php if ($activeSchoolYear && $selectedStudent['current_grade_level_id']): ?>

        <section class="form-card subject-management-card">
            <h2>Assign Subjects</h2>

            <p class="muted">
                Available subjects for Grade
                <?= e($selectedStudent['grade_level']) ?>.
            </p>

            <?php if ($availableSubjects): ?>
                <form method="POST" class="subject-assignment-form">
                    <input type="hidden" name="csrf_token"
                           value="<?= e(csrf_token()) ?>">

                    <input type="hidden" name="action"
                           value="assign_subjects">

                    <input type="hidden" name="student_id"
                           value="<?= (int) $selectedStudent['student_id'] ?>">

                    <div class="subject-checklist" data-live-region="Available subjects">
                        <?php foreach ($availableSubjects as $subject): ?>
                            <label class="subject-checklist-item">
                                <input
                                    type="checkbox"
                                    name="subject_ids[]"
                                    value="<?= (int) $subject['subject_id'] ?>">

                                <span>
                                    <strong><?= e($subject['subject_code']) ?></strong>
                                    <span><?= e($subject['subject_name']) ?></span>

                                    <?php if ($subject['enrollment_status'] === 'Dropped'): ?>
                                        <small>Previously dropped - available for reassignment</small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-actions record-entry-actions">
                        <button type="submit" class="button button-primary">Assign Selected Subjects</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="subject-empty-message">
                    There are no available subjects to assign for this student.
                </p>
            <?php endif; ?>
        </section>

    <?php endif; ?>

    <section class="form-card subject-management-card" data-live-region="Assigned subjects">
        <h2>Currently Assigned Subjects</h2>

        <p class="muted">
            Manage the enrollment status of each assigned subject.
        </p>

        <?php if ($assignments): ?>
            <div class="table-container subject-table-container">
                <table class="portal-row-table">
                    <thead>
                        <tr>
                            <th scope="col">Subject Code</th>
                            <th scope="col">Subject Name</th>
                            <th scope="col">Current Status</th>
                            <th scope="col" class="subject-status-cell">Manage Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td>
                                    <strong><?= e($assignment['subject_code']) ?></strong>
                                </td>

                                <td><?= e($assignment['subject_name']) ?></td>

                                <td>
                                    <span class="subject-status-text">
                                        <?= e($assignment['enrollment_status']) ?>
                                    </span>
                                </td>

                                <td class="subject-status-cell">
                                    <form method="post" class="portal-form-toolbar subject-status-form">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden" name="action"
                                               value="update_status">

                                        <input type="hidden" name="student_id"
                                               value="<?= (int) $selectedStudent['student_id'] ?>">

                                        <input type="hidden" name="assignment_id"
                                               value="<?= (int) $assignment['subject_enrollment_id'] ?>">

                                        <select name="enrollment_status" aria-label="Enrollment status for <?= e($assignment['subject_name']) ?>" required>
                                            <?php foreach ($subjectStatuses as $status): ?>
                                                <option value="<?= e($status) ?>" <?= $assignment['enrollment_status'] === $status ? 'selected' : '' ?>>
                                                    <?= e($status) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="button button-primary" aria-label="Save status for <?= e($assignment['subject_name']) ?>">Save Status</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="subject-empty-message">
                No subject assignments found for this student.
            </p>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
