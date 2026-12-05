<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('System Administrator', 'School Registrar');

if (current_user()['role_name'] === 'School Registrar') {
    redirect('/registrar/sections.php');
}

require_once __DIR__ . '/../includes/teacher_section_assignments.php';

$assignmentPath = '/staff/teacher_assignments.php';
$listUrl = BASE_URL . $assignmentPath;
$formUrl = $listUrl . '?add=1';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $isPost ? ($_POST['action'] ?? '') : '';
$showAssignForm = ($_GET['add'] ?? '') === '1' || $action === 'assign';
$pageTitle = $showAssignForm ? 'Assign Teacher' : 'Teacher Section Assignments';
$error = '';
$success = '';
$teacherId = $sectionId = $yearId = false;

if ($isPost) {
    $idOptions = ['options' => ['min_range' => 1]];
    if ($action === 'assign') {
        $teacherId = filter_var($_POST['teacher_user_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
        $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
        $yearId = filter_var($_POST['school_year_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
    }

    try {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !verify_csrf_token($token)) {
            throw new RuntimeException('Your session expired. Refresh the page and try again.');
        }

        if ($action === 'assign') {
            if (!$teacherId || !$sectionId || !$yearId) {
                throw new RuntimeException('Select a teacher, section, and school year.');
            }

            save_teacher_assignment($pdo, $teacherId, $sectionId, $yearId, (int) current_user()['user_id']);
            $success = 'Teacher assigned to section.';
        } elseif ($action === 'remove') {
            $assignmentId = filter_var($_POST['assignment_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
            if (!$assignmentId) {
                throw new RuntimeException('Invalid assignment.');
            }

            $assignment = $pdo->prepare('DELETE FROM teacher_section_assignments WHERE assignment_id = :id');
            $assignment->execute(['id' => $assignmentId]);
            $success = 'Teacher assignment removed.';
        } else {
            throw new RuntimeException('Invalid assignment action.');
        }

        $_SESSION['teacher_assignment_feedback'] = $success;
        redirect($assignmentPath);
    } catch (PDOException $exception) {
        $error = ($exception->errorInfo[1] ?? null) === 1062
            ? 'This teacher is already assigned to that section for the selected school year.'
            : 'Unable to update the teacher assignment. Try again.';
        error_log('Teacher assignment: ' . $exception->getMessage());
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
} elseif (!$showAssignForm && !is_portal_live_refresh()) {
    $success = $_SESSION['teacher_assignment_feedback'] ?? '';
    unset($_SESSION['teacher_assignment_feedback']);
}

if ($showAssignForm) {
    $teachers = active_assignment_teachers($pdo);
    $sections = $pdo->query(
        'SELECT s.section_id, s.section_name, gl.grade_level, sy.school_year
         FROM sections s
         JOIN grade_levels gl ON gl.grade_level_id = s.grade_level_id
         JOIN school_years sy ON sy.school_year_id = s.school_year_id
         ORDER BY sy.school_year DESC, gl.grade_level, s.section_name'
    )->fetchAll();
    $years = $pdo->query(
        'SELECT school_year_id, school_year FROM school_years ORDER BY school_year DESC'
    )->fetchAll();
} else {
    $assignments = $pdo->query(
        'SELECT tsa.assignment_id, u.username, sp.first_name, sp.last_name,
                s.section_name, gl.grade_level, sy.school_year
         FROM teacher_section_assignments tsa
         JOIN users u ON u.user_id = tsa.teacher_user_id
         LEFT JOIN staff_profiles sp ON sp.user_id = tsa.teacher_user_id
         JOIN sections s ON s.section_id = tsa.section_id
         JOIN grade_levels gl ON gl.grade_level_id = s.grade_level_id
         JOIN school_years sy ON sy.school_year_id = tsa.school_year_id
         ORDER BY sy.school_year DESC, COALESCE(sp.last_name, u.username), sp.first_name, s.section_name'
    )->fetchAll();
}

$teacherName = static fn (array $teacher): string =>
    trim(($teacher['first_name'] ?? '') . ' ' . ($teacher['last_name'] ?? '')) ?: $teacher['username'];

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($showAssignForm): ?>
    <div class="portal-back-row">
        <a class="portal-back-link" href="<?= e($listUrl) ?>">Back to Teacher Assignments</a>
    </div>
<?php endif; ?>

<section class="form-card <?= $showAssignForm ? 'form-card-narrow' : 'form-card-wide' ?>">
    <div class="portal-list-toolbar">
        <h1><?= e($pageTitle) ?></h1>
        <?php if (!$showAssignForm): ?>
            <a class="button button-primary portal-add-action" href="<?= e($formUrl) ?>">
                <span class="portal-add-icon" aria-hidden="true">+</span> Assign Teacher
            </a>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <p class="success-message" role="status"><?= e($success) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="error-message" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($showAssignForm): ?>
        <form method="post" action="<?= e($formUrl) ?>" class="form-grid teacher-assignment-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="assign">

            <label for="assignment-teacher">
                Teacher
                <select id="assignment-teacher" name="teacher_user_id" data-live-region="Teacher options" required>
                    <option value="">Select teacher</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= (int) $teacher['user_id'] ?>" <?= $teacherId === (int) $teacher['user_id'] ? 'selected' : '' ?>>
                            <?= e($teacherName($teacher)) ?> (<?= e($teacher['username']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label for="assignment-section">
                Section
                <select id="assignment-section" name="section_id" data-live-region="Section assignment options" required>
                    <option value="">Select section</option>
                    <?php foreach ($sections as $section): ?>
                        <option value="<?= (int) $section['section_id'] ?>" <?= $sectionId === (int) $section['section_id'] ? 'selected' : '' ?>>
                            Grade <?= (int) $section['grade_level'] ?> · <?= e($section['section_name']) ?> (<?= e($section['school_year']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label for="assignment-year">
                School year
                <select id="assignment-year" name="school_year_id" data-live-region="School year options" required>
                    <option value="">Select school year</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= (int) $year['school_year_id'] ?>" <?= $yearId === (int) $year['school_year_id'] ? 'selected' : '' ?>>
                            <?= e($year['school_year']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="form-actions">
                <button type="submit" class="button button-primary">Save Assignment</button>
                <a class="button button-outline" href="<?= e($listUrl) ?>">Cancel</a>
            </div>
        </form>
    <?php else: ?>
        <div class="table-responsive" data-live-region="Teacher assignments">
            <table aria-label="Teacher section assignments">
                <thead>
                    <tr>
                        <th scope="col">Teacher</th>
                        <th scope="col">Section</th>
                        <th scope="col">School Year</th>
                        <th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td><?= e($teacherName($assignment)) ?></td>
                            <td>Grade <?= (int) $assignment['grade_level'] ?> · <?= e($assignment['section_name']) ?></td>
                            <td><?= e($assignment['school_year']) ?></td>
                            <td class="portal-table-action-column">
                                <form method="post" action="<?= e($listUrl) ?>"
                                      data-confirm-delete="Remove this teacher from the assigned section?">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="assignment_id" value="<?= (int) $assignment['assignment_id'] ?>">
                                    <button type="submit" class="button portal-record-action button-danger-outline">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$assignments): ?>
                        <tr><td colspan="4">No teacher assignments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
