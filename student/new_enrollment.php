
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');

$userId = (int) current_user()['user_id'];
$errors = [];
require_once __DIR__ . '/../includes/student_application_status.php';
require_once __DIR__ . '/../includes/enrollment_documents.php';
require_once __DIR__ . '/../includes/registered_enrollment_grade.php';
require_once __DIR__ . '/../includes/continuing_enrollment_grade.php';

/* Get student information */
$studentQuery = $pdo->prepare(
    'SELECT student_id, lrn, readmission_status
     FROM students
     WHERE user_id = :user_id
     LIMIT 1'
);
$studentQuery->execute(['user_id' => $userId]);
$student = $studentQuery->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student record not found.');
}

$studentId = (int) $student['student_id'];
$deficiencies = student_enrollment_deficiencies($student);

/* Get active school year */
$schoolYear = active_enrollment_school_year($pdo);

if (!$schoolYear) {
    exit('There is currently no active school year. Please contact the school administrator.');
}

$schoolYearId = (int) $schoolYear['school_year_id'];
$gradeLevels = junior_high_enrollment_grades($pdo);
$continuingGradeId = continuing_enrollment_grade($pdo, $studentId, $schoolYear['school_year'], $gradeLevels);
$registrationGradeId = registered_enrollment_grade($pdo, $studentId, $schoolYearId);
$enrollmentGradeId = $registrationGradeId ?? $continuingGradeId;
$enrollmentGrade = $gradeLevels[$enrollmentGradeId]['grade_level'] ?? null;
$currentEnrollment = student_enrollment_applications($pdo, $studentId, true)[0] ?? null;

/* Required documents */
$documentOptions = enrollment_document_options();
$requiredDocuments = array_keys($documentOptions);

/* Form values */
$allowedTypes = require __DIR__ . '/../includes/enrollment_types.php';
if ((int) $enrollmentGrade !== 7) {
    $allowedTypes = array_diff($allowedTypes, ['Incoming Grade 7']);
}
if ($continuingGradeId === null) {
    $allowedTypes = array_diff($allowedTypes, ['Continuing Student']);
}
$values = [
    'enrollment_type' => '',
    'available_documents' => []
];

/* Handle form submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$deficiencies && $enrollmentGrade !== null) {
    $values['enrollment_type'] = is_string($_POST['enrollment_type'] ?? null) ? trim($_POST['enrollment_type']) : '';

    $submittedDocuments = $_POST['available_documents'] ?? [];
    if (is_array($submittedDocuments)) {
        $values['available_documents'] = array_values(array_unique(array_map('strval', $submittedDocuments)));
    }

    /* CSRF validation */
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    /* Validate enrollment type */
    if (!in_array($values['enrollment_type'], $allowedTypes, true)) {
        $errors['enrollment-type'] = 'Select a valid enrollment type.';
    }

    if (isset($_POST['requested_grade_level_id']) && $_POST['requested_grade_level_id'] !== (string) $enrollmentGradeId) {
        $errors['requested-grade'] = 'Submit the grade recorded for you. Contact the registrar if it needs correction.';
    }

    if ($currentEnrollment) {
        $errors[] = 'You already have an enrollment application for this school year. Please check My Applications.';
    }

    if ($values['enrollment_type'] === 'Continuing Student') {
        $values['available_documents'] = [];
    }

    $applicableDocuments = enrollment_document_options_for($values['enrollment_type']);
    /* Validate selected supporting document checkboxes */
    foreach ($values['available_documents'] as $selectedIndex) {
        if (
            !ctype_digit($selectedIndex) ||
            !isset($applicableDocuments[$requiredDocuments[(int) $selectedIndex] ?? ''])
        ) {
            $errors['document-checklist'] = 'An invalid supporting document was selected.';
        }
    }

    /* Save application */
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $enrollmentRecord = $pdo->prepare('SELECT lrn, readmission_status FROM students WHERE student_id = :student FOR UPDATE');
            $enrollmentRecord->execute(['student' => $studentId]);
            $currentStudent = $enrollmentRecord->fetch();
            if (!$currentStudent) {
                throw new RuntimeException('Student record not found.');
            }
            $deficiencies = student_enrollment_deficiencies($currentStudent);
            if ($deficiencies) {
                throw new RuntimeException('Enrollment record has outstanding deficiencies.');
            }
            $studentLrn = (string) $currentStudent['lrn'];
            if (enrollment_application_exists($pdo, $studentId, $schoolYearId)) {
                throw new RuntimeException('You already have an enrollment application for this school year.');
            }
            $confirmedGradeId = registered_enrollment_grade($pdo, $studentId, $schoolYearId)
                ?? continuing_enrollment_grade($pdo, $studentId, $schoolYear['school_year'], $gradeLevels);
            if ($confirmedGradeId !== $enrollmentGradeId || (int) (active_enrollment_school_year($pdo)['school_year_id'] ?? 0) !== $schoolYearId) {
                throw new RuntimeException('The recorded grade or school year changed. Reload the page before submitting.');
            }

            /* Create enrollment application */
            $applicationInsert = $pdo->prepare(
                'INSERT INTO enrollment_applications (
                    student_id,
                    school_year_id,
                    lrn,
                    enrollment_type,
                    requested_grade_level_id,
                    application_status
                ) VALUES (
                    :student_id,
                    :school_year_id,
                    :lrn,
                    :enrollment_type,
                    :grade_level_id,
                    :application_status
                )'
            );

            $applicationInsert->execute([
                'student_id' => $studentId,
                'school_year_id' => $schoolYear['school_year_id'],
                'lrn' => $studentLrn,
                'enrollment_type' => $values['enrollment_type'],
                'grade_level_id' => $enrollmentGradeId,
                'application_status' => 'Pending Review'
            ]);

            $applicationId = (int) $pdo->lastInsertId();

            /* Save supporting documents indicated as available by the student.
               No digital file is uploaded through this enrollment form. */
            $documentInsert = $pdo->prepare(
                'INSERT INTO enrollment_documents (
                    application_id,
                    document_type,
                    file_path,
                    verification_status,
                    remarks,
                    uploaded_at
                ) VALUES (
                    :application_id,
                    :document_type,
                    NULL,
                    :verification_status,
                    :remarks,
                    NULL
                )'
            );

            foreach ($values['available_documents'] as $selectedIndex) {
                $index = (int) $selectedIndex;

                $documentInsert->execute([
                    'application_id' => $applicationId,
                    'document_type' => $requiredDocuments[$index],
                    'verification_status' => 'Not Submitted',
                    'remarks' => 'Student indicated this document is available. No digital file was uploaded.'
                ]);
            }

            $pdo->commit();
            redirect('/student/new_enrollment.php');

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (!$deficiencies) {
                if (get_class($exception) === RuntimeException::class) {
                    $errors[] = $exception->getMessage();
                } else {
                    error_log('Enrollment submission error: ' . $exception->getMessage());
                    $errors[] = 'Your application could not be submitted. Please try again.';
                }
            }
        }
    }
}

$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<span class="enrollment-field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</span>'
    : '';
$errorAttributes = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="' . e($field) . '-error"'
    : '';

$pageTitle = $errors ? 'Error: New Enrollment' : 'New Enrollment';
require_once __DIR__ . '/../includes/header.php';
?>



<section class="form-card form-card-wide">


    <h1>New Enrollment</h1>

    <?php if ($currentEnrollment): ?>
        <?php $enrollmentStatus = student_enrollment_status($currentEnrollment); ?>
        <section class="student-application-summary" aria-labelledby="enrollment-submitted" data-live-region="Enrollment status">
            <h2 id="enrollment-submitted"><?= $enrollmentStatus === 'Officially Enrolled' ? 'Enrollment Confirmed' : 'Application Status' ?></h2>
            <dl>
                <div><dt>Application Number</dt><dd>#<?= (int) $currentEnrollment['application_id'] ?></dd></div>
                <div><dt>School Year</dt><dd><?= e($currentEnrollment['school_year']) ?></dd></div>
                <div><dt>Status</dt><dd><span class="student-status <?= e(student_application_status_class($enrollmentStatus)) ?>"><?= e($enrollmentStatus) ?></span></dd></div>
                <?php if ($enrollmentStatus === 'Officially Enrolled'): ?>
                    <div><dt>Class Placement</dt><dd>Grade <?= e((string) $currentEnrollment['grade_level']) ?> · <?= e($currentEnrollment['section_name']) ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php
            $enrollmentApplication = $currentEnrollment;
            $enrollmentDocuments = $enrollmentStatus === 'Incomplete Requirements'
                ? student_enrollment_document_map($pdo, (int) $currentEnrollment['application_id'])
                : [];
            require __DIR__ . '/../includes/student_enrollment_next_step.php';
            ?>
            <div class="student-summary-next">
                <a class="button button-primary" href="<?= BASE_URL ?>/student/my_applications.php#enrollment-<?= (int) $currentEnrollment['application_id'] ?>" data-portal-dialog="Enrollment Application Details">View Application Details</a>
            </div>
            <div class="student-summary-next">
                <h3>Scholarship application (optional)</h3>
                <a class="button button-secondary" href="<?= BASE_URL ?>/student/scholarship_application.php">Continue to Scholarship Application</a>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($errors): ?>
        <section class="alert alert-error" id="enrollment-errors" tabindex="-1" aria-labelledby="enrollment-errors-heading">
            <h2 id="enrollment-errors-heading">There is a problem</h2>
            <ul>
                <?php foreach ($errors as $field => $message): ?>
                    <li>
                        <?php if (is_string($field)): ?>
                            <a href="#<?= e($field) ?>" data-enrollment-error-link><?= e($message) ?></a>
                        <?php else: ?>
                            <?= e($message) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($deficiencies && (!$currentEnrollment || $currentEnrollment['application_status'] !== 'Approved')): ?>
        <section class="application-next-step" aria-labelledby="enrollment-deficiencies">
            <h2 id="enrollment-deficiencies">Enrollment needs attention</h2>
            <ul>
                <?php foreach ($deficiencies as $deficiency): ?>
                    <li><?= e($deficiency) ?></li>
                <?php endforeach; ?>
            </ul>
            <p>Contact the Registrar’s Office to clear these items before enrolling through the portal.</p>
        </section>
    <?php endif; ?>

    <?php if (!$currentEnrollment && !$deficiencies && $enrollmentGrade === null): ?>
        <section class="application-next-step" aria-labelledby="missing-enrollment-grade">
            <h2 id="missing-enrollment-grade">Grade level needs confirmation</h2>
            <p>Ask the Registrar’s Office to confirm your grade level for this school year before submitting.</p>
        </section>
    <?php endif; ?>

    <?php if (!$currentEnrollment && !$deficiencies && $enrollmentGrade !== null): ?>
    <form method="post" class="form-grid enrollment-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <p class="muted">School year <?= e($schoolYear['school_year']) ?></p>
        <p class="muted"><span class="student-required" aria-hidden="true">*</span> Required fields</p>

        <label>
            <span><span class="student-required" aria-hidden="true">*</span> Enrollment Type</span>
            <select id="enrollment-type" name="enrollment_type" required <?= $errorAttributes('enrollment-type') ?>>
                <option value="">Select enrollment type</option>

                <?php foreach ($allowedTypes as $type): ?>
                    <option value="<?= e($type) ?>"
                        <?= $values['enrollment_type'] === $type ? 'selected' : '' ?>>
                        <?= e($type) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (in_array('Continuing Student', $allowedTypes, true)): ?>
                <small>Choose Continuing Student if you already study at this school and are enrolling for the next school year.</small>
            <?php endif; ?>
            <?= $fieldError('enrollment-type') ?>
        </label>

        <label>
            <span>Grade Level to Enroll</span>
            <input id="requested-grade" type="text" value="Grade <?= e($enrollmentGrade) ?>" readonly aria-describedby="enrollment-grade-hint<?= isset($errors['requested-grade']) ? ' requested-grade-error' : '' ?>">
            <small id="enrollment-grade-hint"><?= $registrationGradeId ? 'Recorded by the registrar for this school year.' : 'Based on your previous enrollment record.' ?></small>
            <?= $fieldError('requested-grade') ?>
        </label>

        <p class="portal-enrollment-note" data-enrollment-confirmation hidden>Confirm your intent to continue at this school. For minors, a parent or legal guardian must submit the official confirmation slip through the registrar’s authorized channel.</p>
        <div class="portal-enrollment-documents" data-enrollment-documents>
            <h2>Supporting Documents</h2>
            <p class="muted" data-enrollment-document-guidance>Mark the documents you have. The registrar will verify them.</p>

            <?= $fieldError('document-checklist') ?>
            <div class="document-checklist" role="group" aria-label="Supporting documents you have">
                <?php foreach ($requiredDocuments as $index => $document): ?>
                    <?php $isSelected = in_array((string) $index, $values['available_documents'], true); ?>

                    <div class="document-checklist-item" <?= $index === 0 ? 'data-enrollment-identity' : '' ?>>
                        <label class="document-checkbox">
                            <input type="checkbox"
                                <?= $index === array_key_first($requiredDocuments) ? 'id="document-checklist" ' . $errorAttributes('document-checklist') : '' ?>
                                name="available_documents[]"
                                value="<?= $index ?>"
                                <?= $isSelected ? 'checked' : '' ?>>
                            <span><?= e($documentOptions[$document]) ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-actions enrollment-submit-actions">
            <button type="submit" class="button button-primary">
                Submit Enrollment Application
            </button>
        </div>

    </form>

    <?php endif; ?>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    document.getElementById('enrollment-errors')?.focus();
    document.querySelectorAll('[data-enrollment-error-link]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const field = document.getElementById(link.hash.slice(1));
            if (field) {
                event.preventDefault();
                field.focus();
            }
        });
    });
});
</script>

<?php require __DIR__ . '/../includes/enrollment_grade_selection.php'; ?>
<?php $usePortalDialog = !empty($currentEnrollment); ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
