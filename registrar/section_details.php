<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/portal_dialog_response.php';
require_role('School Registrar');

require_once __DIR__ . '/../includes/section_list_filters.php';
require_once __DIR__ . '/../includes/teacher_roster.php';
require_once __DIR__ . '/../includes/teacher_section_assignments.php';

$sectionId = filter_var($_GET['section'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$filters = section_list_filters($_GET);
$backUrl = BASE_URL . '/registrar/sections.php' . ($filters ? '?' . http_build_query($filters) : '') . '#section-results';
$section = null;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $isPost ? ($_POST['action'] ?? '') : '';
$showAssignForm = ($_GET['assign'] ?? '') === '1' || $action === 'assign';
$detailPath = '/registrar/section_details.php?' . http_build_query($filters + ['section' => $sectionId]);
$detailUrl = BASE_URL . $detailPath;
$teacherSearch = is_string($_GET['teacher_q'] ?? null) ? mb_substr(trim($_GET['teacher_q']), 0, 120) : '';
$teacherSubjectFilter = filter_var($_GET['teacher_subject'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$teacherFilters = array_filter(['teacher_q' => $teacherSearch, 'teacher_subject' => $teacherSubjectFilter], static fn ($value) => $value !== '' && $value !== 0);
$assignUrl = $detailUrl . '&assign=1' . ($teacherFilters ? '&' . http_build_query($teacherFilters) : '');
$error = '';
$success = '';
$teacherId = false;
$assignedSubjectId = null;

if ($sectionId) {
    $sectionQuery = $pdo->prepare(
        'SELECT sec.section_name, sec.school_year_id, sec.grade_level_id, gl.grade_level, sy.school_year
         FROM sections sec
         JOIN grade_levels gl ON gl.grade_level_id = sec.grade_level_id
         JOIN school_years sy ON sy.school_year_id = sec.school_year_id
         WHERE sec.section_id = :section'
    );
    $sectionQuery->execute(['section' => $sectionId]);
    $section = $sectionQuery->fetch();
}

if (!$section) {
    http_response_code(404);
} else {
    $scope = ['section' => $sectionId, 'school_year' => $section['school_year_id']];
    if ($isPost) {
        try {
            $token = $_POST['csrf_token'] ?? null;
            if (!is_string($token) || !verify_csrf_token($token)) {
                throw new RuntimeException('Your session expired. Refresh the page and try again.');
            }

            $idOptions = ['options' => ['min_range' => 1]];
            if ($action === 'assign') {
                $teacherId = filter_var($_POST['teacher_user_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
                if (!$teacherId) {
                    throw new RuntimeException('Select a teacher.');
                }

                if (($_POST['assigned_subject_id'] ?? '') !== '') {
                    $assignedSubjectId = filter_var($_POST['assigned_subject_id'], FILTER_VALIDATE_INT, $idOptions);
                    if (!$assignedSubjectId) {
                        throw new RuntimeException('Select a valid assigned subject.');
                    }
                }

                save_teacher_assignment($pdo, $teacherId, $sectionId, (int) $section['school_year_id'], (int) current_user()['user_id'], $assignedSubjectId);
                $success = 'Teacher assigned to this section.';
            } elseif ($action === 'remove') {
                $assignmentId = filter_var($_POST['assignment_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
                if (!$assignmentId) {
                    throw new RuntimeException('Invalid teacher assignment.');
                }

                $remove = $pdo->prepare(
                    'DELETE FROM teacher_section_assignments
                     WHERE assignment_id = :id AND section_id = :section AND school_year_id = :school_year'
                );
                $remove->execute(['id' => $assignmentId] + $scope);
                if ($remove->rowCount() !== 1) {
                    throw new RuntimeException('This assignment could not be found in the section.');
                }
                $success = 'Teacher removed from this section.';
            } else {
                throw new RuntimeException('Invalid assignment action.');
            }

            $_SESSION['section_teacher_feedback'] = ['section_id' => $sectionId, 'message' => $success];
            portal_dialog_redirect($detailPath);
        } catch (PDOException $exception) {
            $error = (int) ($exception->errorInfo[1] ?? 0) === 1062
                ? ($assignedSubjectId ? 'This teacher is already assigned to that subject in this section.' : 'This teacher is already assigned to this section.')
                : 'Unable to update the teacher assignment. Try again.';
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                error_log('Section teacher assignment: ' . $exception->getMessage());
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif (!$showAssignForm && !is_portal_live_refresh()) {
        $feedback = $_SESSION['section_teacher_feedback'] ?? [];
        if (($feedback['section_id'] ?? null) === $sectionId) {
            $success = $feedback['message'];
            unset($_SESSION['section_teacher_feedback']);
        }
    }

    $teachers = section_teacher_assignments($pdo, [$sectionId])[$sectionId] ?? [];
    if ($showAssignForm) {
        $primarySubjects = teacher_subject_options($pdo);
        $sectionSubjects = teacher_subject_options($pdo, (int) $section['grade_level_id']);
        $availableTeachers = array_filter(
            active_assignment_teachers($pdo),
            static function (array $teacher) use ($teacherSearch, $teacherSubjectFilter): bool {
                $name = teacher_assignment_name($teacher) . ' ' . $teacher['username'];
                return ($teacherSearch === '' || mb_stripos($name, $teacherSearch) !== false)
                    && (!$teacherSubjectFilter || (int) $teacher['primary_subject_id'] === $teacherSubjectFilter);
            }
        );
    } else {
        $coreSubjectQuery = $pdo->prepare(
            'SELECT subject_name FROM subjects WHERE grade_level_id = :grade AND is_core = 1 ORDER BY subject_name'
        );
        $coreSubjectQuery->execute(['grade' => $section['grade_level_id']]);
        $coreSubjects = $coreSubjectQuery->fetchAll(PDO::FETCH_COLUMN);

        $rosterSql = teacher_roster_membership_sql();
        $rosterQuery = $pdo->prepare(
            "SELECT DISTINCT st.student_id, st.lrn, st.first_name, st.middle_name, st.last_name
             FROM ($rosterSql) roster
             JOIN students st ON st.student_id = roster.student_id
             WHERE roster.section_id = :section AND roster.school_year_id = :school_year
             ORDER BY st.last_name, st.first_name, st.middle_name, st.student_id"
        );
        $rosterQuery->execute($scope);
        $students = $rosterQuery->fetchAll();
    }
}

$pageTitle = $section
    ? ($showAssignForm ? 'Assign Teacher' : $section['section_name'] . ' | Section Details')
    : 'Section Not Found';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="portal-back-row">
    <a class="portal-back-link" href="<?= e($section && $showAssignForm ? $detailUrl : $backUrl) ?>">
        <?= $section && $showAssignForm ? 'Back to Section Details' : 'Back to Section Management' ?>
    </a>
</div>

<section class="form-card <?= $showAssignForm && $section ? 'form-card-narrow' : 'form-card-wide' ?>"
         <?= !$showAssignForm ? 'data-live-region="Section details" data-portal-dialog-fragment' : '' ?>>
    <?php if ($success): ?>
        <p class="success-message" role="status"><?= e($success) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="error-message" role="alert" tabindex="-1" data-portal-dialog-errors><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$section): ?>
        <h1>Section Not Found</h1>
        <p>This section may have been removed. Return to Section Management to choose another section.</p>
    <?php elseif ($showAssignForm): ?>
        <h1>Assign Teacher</h1>
        <p><?= e($section['section_name']) ?> · Grade <?= (int) $section['grade_level'] ?> · School year <?= e($section['school_year']) ?></p>

        <form method="get" action="<?= e(BASE_URL . '/registrar/section_details.php') ?>" class="form-grid teacher-assignment-form" role="search" aria-label="Find a teacher">
            <?php foreach ($filters as $name => $value): ?>
                <input type="hidden" name="<?= e($name) ?>" value="<?= e((string) $value) ?>">
            <?php endforeach; ?>
            <input type="hidden" name="section" value="<?= (int) $sectionId ?>">
            <input type="hidden" name="assign" value="1">
            <label>
                Teacher name or username
                <input type="search" data-search-suggestions="teachers" name="teacher_q" value="<?= e($teacherSearch) ?>" maxlength="120">
            </label>
            <label>
                Filter by primary subject
                <select name="teacher_subject">
                    <option value="">All subjects</option>
                    <?php foreach ($primarySubjects as $subjectId => $subjectName): ?>
                        <option value="<?= (int) $subjectId ?>" <?= $teacherSubjectFilter === (int) $subjectId ? 'selected' : '' ?>>
                            <?= e($subjectName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-actions">
                <?php require __DIR__ . '/../includes/search_button.php'; ?>
                <?php if ($teacherFilters): ?>
                    <a class="button button-outline" href="<?= e($detailUrl . '&assign=1') ?>">Clear filters</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($availableTeachers): ?>
            <h2>Assignment</h2>
            <form method="post" action="<?= e($assignUrl) ?>" class="form-grid teacher-assignment-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="assign">
                <label for="section-teacher">
                    Teacher
                    <select id="section-teacher" name="teacher_user_id" required>
                        <option value="">Select teacher</option>
                        <?php foreach ($availableTeachers as $teacher): ?>
                            <option value="<?= (int) $teacher['user_id'] ?>" <?= $teacherId === (int) $teacher['user_id'] ? 'selected' : '' ?>>
                                <?= e(teacher_assignment_name($teacher)) ?>
                                <?= $teacher['primary_subject'] ? ' · ' . e($teacher['primary_subject']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ($sectionSubjects): ?>
                    <label>
                        Subject to teach (optional)
                        <select name="assigned_subject_id">
                            <option value="">General section assignment</option>
                            <?php foreach ($sectionSubjects as $subjectId => $subjectName): ?>
                                <option value="<?= (int) $subjectId ?>" <?= $assignedSubjectId === (int) $subjectId ? 'selected' : '' ?>>
                                    <?= e($subjectName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="muted">You can select a subject outside the teacher’s primary subject.</small>
                    </label>
                <?php else: ?>
                    <p class="muted">This grade has no subjects in the catalog yet. You can still assign a teacher to the section.</p>
                <?php endif; ?>
                <div class="form-actions">
                    <button type="submit" class="button button-primary">Save Assignment</button>
                    <a class="button button-outline" href="<?= e($detailUrl) ?>">Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <p class="muted"><?= $teacherFilters ? 'No active teachers match your search and subject filter.' : 'There are no active teachers available to assign.' ?></p>
        <?php endif; ?>
    <?php else: ?>
        <h1 data-portal-dialog-page-only><?= e($section['section_name']) ?></h1>
        <p>Grade <?= (int) $section['grade_level'] ?> · School year <?= e($section['school_year']) ?></p>

        <h2>Core Subjects</h2>
        <p class="muted"><?= e($coreSubjects ? implode(' · ', $coreSubjects) : 'No core subjects configured for this grade level.') ?></p>

        <div class="portal-list-toolbar">
            <h2 id="section-assigned-teachers">Assigned Teachers</h2>
            <a class="button button-primary portal-add-action" href="<?= e($assignUrl) ?>">
                <span class="portal-add-icon" aria-hidden="true">+</span> Assign Teacher
            </a>
        </div>
        <?php if ($teachers): ?>
            <div class="table-responsive">
                <table aria-labelledby="section-assigned-teachers">
                    <thead>
                        <tr>
                            <th scope="col">Teacher</th>
                            <th scope="col">Subjects taught</th>
                            <th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <?php $teacherName = teacher_assignment_name($teacher); ?>
                            <tr>
                                <th scope="row">
                                    <?= e($teacherName) ?>
                                    <?php if ($teacher['account_status'] !== 'Active'): ?>
                                        <span class="muted">(<?= e($teacher['account_status']) ?>)</span>
                                    <?php endif; ?>
                                </th>
                                <td><?= e($teacher['assigned_subjects'] ?: 'General section assignment') ?></td>
                                <td class="portal-table-action-column">
                                    <form method="post" action="<?= e($detailUrl) ?>"
                                          data-confirm-delete="<?= e('Remove ' . $teacherName . ' from this section?') ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="assignment_id" value="<?= (int) $teacher['assignment_id'] ?>">
                                        <button class="button button-outline portal-record-action" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No teachers are assigned to this section.</p>
        <?php endif; ?>

        <h2 id="section-student-roster">Students (<?= count($students) ?>)</h2>
        <?php if ($students): ?>
            <div class="table-responsive">
                <table aria-labelledby="section-student-roster">
                    <thead>
                        <tr>
                            <th scope="col">Student</th>
                            <th scope="col">LRN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php $givenNames = trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '')); ?>
                            <tr>
                                <th scope="row"><?= e($student['last_name'] . ', ' . $givenNames) ?></th>
                                <td><?= e($student['lrn'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No students are assigned to this section.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
