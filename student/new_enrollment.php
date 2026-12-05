
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');

$userId = (int) current_user()['user_id'];
$errors = [];
require_once __DIR__ . '/../includes/student_application_status.php';

/* Get student information */
$studentQuery = $pdo->prepare(
    'SELECT student_id, lrn, first_name, middle_name, last_name,
            birth_date, contact_number, current_address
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
$studentLrn = (string) ($student['lrn'] ?? '');

/* Get active school year */
$yearQuery = $pdo->query(
    "SELECT school_year_id, school_year
     FROM school_years
     WHERE status = 'Active'
     ORDER BY school_year_id DESC
     LIMIT 1"
);
$schoolYear = $yearQuery->fetch();

if (!$schoolYear) {
    exit('There is currently no active school year. Please contact the school administrator.');
}

/* Get available grade levels */
$gradeQuery = $pdo->query(
    'SELECT grade_level_id, grade_level
     FROM grade_levels
     ORDER BY grade_level_id ASC'
);
$gradeLevels = $gradeQuery->fetchAll();
require_once __DIR__ . '/../includes/continuing_enrollment_grade.php';
$continuingGradeId = continuing_enrollment_grade($pdo, $studentId, $schoolYear['school_year'], $gradeLevels);

/* Required documents */
require_once __DIR__ . '/../includes/enrollment_documents.php';
$documentOptions = enrollment_document_options();
$requiredDocuments = array_keys($documentOptions);

/* Form values */
$allowedTypes = require __DIR__ . '/../includes/enrollment_types.php';
$values = [
    'enrollment_type' => '',
    'requested_grade_level_id' => '',
    'available_documents' => []
];

/* Handle form submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach (['enrollment_type', 'requested_grade_level_id'] as $field) {
        $values[$field] = is_string($_POST[$field] ?? null)
            ? trim($_POST[$field])
            : $values[$field];
    }

    $submittedDocuments = $_POST['available_documents'] ?? [];
    if (is_array($submittedDocuments)) {
        $values['available_documents'] = array_values(array_unique(array_map('strval', $submittedDocuments)));
    }

    /* CSRF validation */
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    /* Validate LRN */
    if (!preg_match('/^[0-9]{12}$/D', $studentLrn)) {
        $errors['student-lrn'] = 'Your student record needs a valid 12-digit LRN. Please contact the Registrar before submitting.';
    }

    /* Validate enrollment type */
    if (!in_array($values['enrollment_type'], $allowedTypes, true)) {
        $errors['enrollment-type'] = 'Select a valid enrollment type.';
    }

    /* Validate requested grade level */
    if ($values['enrollment_type'] === 'Continuing Student') {
        $values['requested_grade_level_id'] = (string) $continuingGradeId;
    }
    $selectedGrade = null;

    foreach ($gradeLevels as $grade) {
        if ((string) $grade['grade_level_id'] === $values['requested_grade_level_id']) {
            $selectedGrade = $grade;
            break;
        }
    }

    if (!$selectedGrade) {
        $errors['requested-grade'] = $values['enrollment_type'] === 'Continuing Student'
            ? 'Your next grade could not be determined. Contact the registrar before submitting.'
            : 'Select a valid grade level.';
    } elseif ($values['enrollment_type'] === 'Incoming Grade 7' && (int) $selectedGrade['grade_level'] !== 7) {
        $errors['requested-grade'] = 'Incoming Grade 7 applications must request Grade 7.';
    }

    /* Check duplicate enrollment */
    $duplicateCheck = $pdo->prepare(
        'SELECT COUNT(*)
         FROM enrollment_applications
         WHERE student_id = :student_id
           AND school_year_id = :school_year_id'
    );

    $duplicateCheck->execute([
        'student_id' => $studentId,
        'school_year_id' => $schoolYear['school_year_id']
    ]);

    if ((int) $duplicateCheck->fetchColumn() > 0) {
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
                'grade_level_id' => $values['requested_grade_level_id'],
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

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Enrollment submission error: ' . $exception->getMessage());

            $errors[] = 'Your application could not be submitted. Please try again.';
        }
    }
}

$currentEnrollment = student_enrollment_applications($pdo, $studentId, true)[0] ?? null;

$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<span class="enrollment-field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</span>'
    : '';
$errorAttributes = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="' . e($field) . '-error"'
    : '';

$pageTitle = $errors ? 'Error: New Enrollment' : 'New Enrollment';
require_once __DIR__ . '/../includes/header.php';
?>



<div class="portal-back-row">
    <a href="<?= BASE_URL ?>/student/dashboard.php"
    class="portal-back-link">
    Back to Dashboard
    </a>
</div>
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

    <?php if (!$currentEnrollment): ?>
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
            <small>Choose Continuing Student if you already study at this school and are enrolling for the next school year.</small>
            <?= $fieldError('enrollment-type') ?>
        </label>

        <label>
            <span><span class="student-required" aria-hidden="true">*</span> Grade Level to Enroll</span>
            <select id="requested-grade" name="requested_grade_level_id" required aria-describedby="enrollment-grade-hint<?= isset($errors['requested-grade']) ? ' requested-grade-error' : '' ?>" <?= isset($errors['requested-grade']) ? 'aria-invalid="true"' : '' ?>>
                <option value="">Select grade level</option>

                <?php foreach ($gradeLevels as $grade): ?>
                    <option data-grade-level="<?= e($grade['grade_level']) ?>" value="<?= (int) $grade['grade_level_id'] ?>"
                        <?= $values['requested_grade_level_id'] === (string) $grade['grade_level_id'] ? 'selected' : '' ?>>
                        Grade <?= e($grade['grade_level']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small id="enrollment-grade-hint" aria-live="polite"></small>
            <?= $fieldError('requested-grade') ?>
        </label>

        <details class="enrollment-record" <?= isset($errors['student-lrn']) ? 'open' : '' ?>>
            <summary data-live-region="Enrollment learner reference number">Your student record · LRN <?= e($studentLrn ?: 'missing') ?></summary>
            <p class="muted" id="student-lrn" tabindex="-1">Contact the registrar to correct your student record.</p>
            <?= $fieldError('student-lrn') ?>
            <dl data-live-region="Enrollment student information">
                <div><dt>Full Name</dt><dd><?= e(trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '') . ' ' . $student['last_name'])) ?></dd></div>
                <div><dt>Date of Birth</dt><dd><?= e($student['birth_date'] ?? '') ?></dd></div>
                <div><dt>Contact Number</dt><dd><?= e($student['contact_number'] ?? '') ?></dd></div>
                <div><dt>Current Address</dt><dd><?= e($student['current_address'] ?? '') ?></dd></div>
            </dl>
        </details>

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
