
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');

$userId = (int) current_user()['user_id'];
$errors = [];
$success = '';

require_once __DIR__ . '/../includes/enrollment_documents.php';
require_once __DIR__ . '/../includes/registered_enrollment_grade.php';
require_once __DIR__ . '/../includes/continuing_enrollment_grade.php';
$documentOptions = enrollment_document_options();
$requiredDocuments = array_keys($documentOptions);

$allowedTypes = require __DIR__ . '/../includes/enrollment_types.php';

/* Get the student's ID and registered LRN */
$studentQuery = $pdo->prepare(
    'SELECT student_id, lrn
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

/* Get the application ID */
$applicationId = (int) (
    $_SERVER['REQUEST_METHOD'] === 'POST'
        ? ($_POST['application_id'] ?? 0)
        : ($_GET['application_id'] ?? 0)
);

if ($applicationId <= 0) {
    redirect('/student/my_applications.php');
}

/* Get this student's enrollment application only */
$applicationQuery = $pdo->prepare(
    'SELECT
        ea.application_id,
        ea.student_id,
        ea.school_year_id,
        ea.enrollment_type,
        ea.requested_grade_level_id,
        gl.grade_level,
        ea.application_status,
        ea.remarks,
        ea.reviewed_at,
        sy.school_year
     FROM enrollment_applications ea
     INNER JOIN school_years sy
        ON ea.school_year_id = sy.school_year_id
     INNER JOIN grade_levels gl
        ON gl.grade_level_id = ea.requested_grade_level_id
     WHERE ea.application_id = :application_id
       AND ea.student_id = :student_id
     LIMIT 1'
);

$applicationQuery->execute([
    'application_id' => $applicationId,
    'student_id' => $studentId
]);

$application = $applicationQuery->fetch();

if (!$application) {
    http_response_code(404);
    exit('Enrollment application not found.');
}

$needsRequirements = $application['application_status'] === 'Incomplete Requirements';
$canEdit = $needsRequirements || $application['application_status'] === 'Pending Review';

$enrollmentGradeId = (int) $application['requested_grade_level_id'];
if ((int) $application['grade_level'] !== 7 && $application['enrollment_type'] !== 'Incoming Grade 7') {
    $allowedTypes = array_diff($allowedTypes, ['Incoming Grade 7']);
}
if ($application['enrollment_type'] !== 'Continuing Student'
    && continuing_enrollment_grade($pdo, $studentId, $application['school_year'], junior_high_enrollment_grades($pdo)) === null) {
    $allowedTypes = array_diff($allowedTypes, ['Continuing Student']);
}

$existingDocuments = student_enrollment_document_map($pdo, $applicationId);
$followupDocuments = $needsRequirements
    ? enrollment_documents_needing_followup($application['enrollment_type'], $existingDocuments)
    : [];
$readyDocuments = [];

/* Initial form values */
$values = [
    'enrollment_type' => $application['enrollment_type'],
    'available_documents' => []
];

/* Preselect documents already recorded for this application. */
foreach ($requiredDocuments as $index => $documentName) {
    if (isset($existingDocuments[$documentName]) && !isset($followupDocuments[$documentName])) {
        $values['available_documents'][] = (string) $index;
    }
}

/* Handle update */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$canEdit) {
        $errors[] = 'This application can no longer be edited.';
    }

    $submittedType = $_POST['enrollment_type'] ?? '';
    $values['enrollment_type'] = $needsRequirements
        ? $application['enrollment_type']
        : (is_string($submittedType) ? trim($submittedType) : '');

    $submittedDocuments = $_POST['available_documents'] ?? [];

    if (is_array($submittedDocuments)) {
        $values['available_documents'] = array_values(
            array_unique(array_map('strval', $submittedDocuments))
        );
    }

    /* CSRF validation */
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($needsRequirements) {
        $readyDocuments = is_array($_POST['ready_documents'] ?? null) ? $_POST['ready_documents'] : [];
        $readyDocuments = array_values(array_unique(array_filter($readyDocuments, 'is_string')));

        if (array_diff($readyDocuments, array_keys($followupDocuments))) {
            $errors[] = 'Select only documents listed under Requirements to complete.';
        } elseif ($followupDocuments && !$readyDocuments) {
            $errors[] = 'Select a document that is ready for the registrar to check.';
        } elseif (!$followupDocuments && ($_POST['confirm_registrar_followup'] ?? '') !== '1') {
            $errors[] = 'Confirm that you have addressed the registrar’s request.';
        }
    }

    /* Validate LRN */
    if (!preg_match('/^[0-9]{12}$/D', $studentLrn)) {
        $errors[] = 'Your student record needs a valid 12-digit LRN. Please contact the Registrar before saving.';
    }

    /* Validate enrollment type */
    if (!in_array($values['enrollment_type'], $allowedTypes, true)) {
        $errors[] = 'Select a valid enrollment type.';
    }

    if (isset($_POST['requested_grade_level_id']) && $_POST['requested_grade_level_id'] !== (string) $enrollmentGradeId) {
        $errors[] = 'The grade recorded on this application can only be corrected by the registrar.';
    }

    if ($values['enrollment_type'] === 'Continuing Student') {
        $values['available_documents'] = [];
    }

    $applicableDocuments = enrollment_document_options_for($values['enrollment_type']);
    /* Validate selected supporting document checkboxes */
    foreach ($values['available_documents'] as $selectedIndex) {
        if (
            !ctype_digit($selectedIndex) ||
            !isset($applicableDocuments[$requiredDocuments[(int) $selectedIndex] ?? '']) ||
            isset($followupDocuments[$requiredDocuments[(int) $selectedIndex] ?? ''])
        ) {
            $errors[] = 'An invalid supporting document was selected.';
        }
    }

    /* Save updates */
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $lockApplication = $pdo->prepare('SELECT application_status, enrollment_type, requested_grade_level_id, reviewed_at
                FROM enrollment_applications WHERE application_id = :id AND student_id = :student FOR UPDATE');
            $lockApplication->execute(['id' => $applicationId, 'student' => $studentId]);
            $lockedApplication = $lockApplication->fetch();
            if (!$lockedApplication || $lockedApplication['application_status'] !== $application['application_status']
                || $lockedApplication['enrollment_type'] !== $application['enrollment_type']
                || (int) $lockedApplication['requested_grade_level_id'] !== $enrollmentGradeId
                || $lockedApplication['reviewed_at'] !== $application['reviewed_at']) {
                throw new RuntimeException('The registrar updated your application. Reload this page to see the latest requirements.');
            }
            $existingDocuments = student_enrollment_document_map($pdo, $applicationId, true);
            $currentFollowup = $needsRequirements
                ? enrollment_documents_needing_followup($application['enrollment_type'], $existingDocuments)
                : [];
            if ($currentFollowup !== $followupDocuments) {
                throw new RuntimeException('The requirements changed. Reload this page before resubmitting.');
            }

            /* Update enrollment information */
            $updateApplication = $pdo->prepare(
                'UPDATE enrollment_applications
                 SET lrn = :lrn,
                     enrollment_type = :enrollment_type,
                     application_status = :updated_status
                 WHERE application_id = :application_id
                   AND student_id = :student_id
                   AND application_status = :application_status'
            );

            $updateApplication->execute([
                'lrn' => $studentLrn,
                'enrollment_type' => $values['enrollment_type'],
                'application_id' => $applicationId,
                'student_id' => $studentId,
                'updated_status' => 'Pending Review',
                'application_status' => $application['application_status']
            ]);

            if ($updateApplication->rowCount() === 0) {
                /*
                 * A rowCount of zero can also mean that values were
                 * unchanged. Verify that the application still exists
                 * and remains editable.
                 */
                $checkStatus = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM enrollment_applications
                     WHERE application_id = :application_id
                       AND student_id = :student_id
                       AND application_status = :application_status'
                );

                $checkStatus->execute([
                    'application_id' => $applicationId,
                    'student_id' => $studentId,
                    'application_status' => $application['application_status']
                ]);

                if ((int) $checkStatus->fetchColumn() !== 1) {
                    throw new RuntimeException('Application is no longer editable.');
                }
            }

            /*
             * Synchronize the selected supporting-document checklist.
             * Existing records that remain selected are preserved,
             * including any previous verification information.
             */
            $insertDocument = $pdo->prepare(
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

            $deleteDocument = $pdo->prepare(
                "DELETE FROM enrollment_documents
                 WHERE application_id = :application_id
                   AND document_type = :document_type
                   AND file_path IS NULL
                   AND verification_status = 'Not Submitted'
                   AND student_ready_for_review = 0
                   AND uploaded_at IS NULL"
            );

            $selectedIndexes = array_flip($values['available_documents']);

            foreach ($requiredDocuments as $index => $documentName) {
                if (!isset($applicableDocuments[$documentName]) || isset($followupDocuments[$documentName])) {
                    continue;
                }
                $isSelected = isset($selectedIndexes[(string) $index]);
                $existing = $existingDocuments[$documentName] ?? null;

                if ($isSelected && !$existing) {
                    $insertDocument->execute([
                        'application_id' => $applicationId,
                        'document_type' => $documentName,
                        'verification_status' => 'Not Submitted',
                        'remarks' => 'Student indicated this document is available. No digital file was uploaded.'
                    ]);
                } elseif (!$isSelected && $existing) {
                    $deleteDocument->execute([
                        'application_id' => $applicationId,
                        'document_type' => $documentName
                    ]);
                }
            }

            if ($readyDocuments) {
                $markReady = $pdo->prepare('UPDATE enrollment_documents
                    SET student_ready_for_review = 1
                    WHERE application_id = :application_id AND document_type = :document_type');
                foreach ($readyDocuments as $documentName) {
                    $params = ['application_id' => $applicationId, 'document_type' => $documentName];
                    if (!isset($existingDocuments[$documentName])) {
                        $insertDocument->execute($params + [
                            'verification_status' => 'Not Submitted',
                            'remarks' => null,
                        ]);
                    }
                    $markReady->execute($params);
                }
            }

            $pdo->commit();

            redirect('/student/my_applications.php?updated=1#enrollment-' . $applicationId);

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (get_class($exception) === RuntimeException::class) {
                $errors[] = $exception->getMessage();
            } else {
                error_log('Enrollment update error: ' . $exception->getMessage());
                $errors[] = 'Your application could not be updated. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Enrollment Application';
require_once __DIR__ . '/../includes/header.php';
?>



<div class="portal-back-row">
    <a href="<?= BASE_URL ?>/student/my_applications.php"
    class="portal-back-link">
    Back to My Applications
    </a>
</div>
<section class="form-card form-card-wide">

    <h1>Edit Enrollment Application</h1>

    <div class="alert alert-success">
        Application #<?= $applicationId ?>
        <br>
        School Year: <?= e($application['school_year']) ?>
        <br>
        Status: <?= e($application['application_status']) ?>
    </div>

    <?php if (!$canEdit): ?>

        <div class="alert alert-error">
            This application can no longer be edited because its status is
            <?= e($application['application_status']) ?>.
        </div>


    <?php else: ?>

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <h2>Check your application</h2>
                <ul>
                    <?php foreach ($errors as $message): ?>
                        <li><?= e($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="form-grid">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <input type="hidden"
                   name="application_id"
                   value="<?= $applicationId ?>">

            <?php if ($needsRequirements): ?>
                <fieldset class="document-checklist">
                    <legend>Requirements to complete</legend>
                    <?php if (!empty($application['remarks'])): ?>
                        <p><strong>Registrar’s instructions</strong><br><?= e($application['remarks']) ?></p>
                    <?php endif; ?>
                    <?php if ($followupDocuments): ?>
                        <p class="muted">Bring the requested documents to the Registrar’s Office, unless the registrar gave you different instructions. Select each document that is ready for the registrar to check.</p>
                        <?php foreach ($followupDocuments as $documentName => $documentLabel): ?>
                            <div class="document-checklist-item">
                                <label class="document-checkbox">
                                    <input type="checkbox" name="ready_documents[]" value="<?= e($documentName) ?>"
                                           <?= in_array($documentName, $readyDocuments, true) ? 'checked' : '' ?>>
                                    <span><?= e($documentLabel) ?></span>
                                </label>
                                <?php $document = $existingDocuments[$documentName] ?? []; ?>
                                <p class="muted"><?= ($document['verification_status'] ?? '') === 'Rejected' ? 'Needs correction' : 'Awaiting submission' ?>
                                    <?php if (!empty($document['remarks'])): ?>
                                        · <?= e($document['remarks']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <label class="document-checkbox">
                            <input type="checkbox" name="confirm_registrar_followup" value="1" required
                                   <?= ($_POST['confirm_registrar_followup'] ?? '') === '1' ? 'checked' : '' ?>>
                            <span>I have addressed the registrar’s request.</span>
                        </label>
                    <?php endif; ?>
                </fieldset>
            <?php endif; ?>

            <h2>Enrollment Information</h2>

            <label>
                <span>Learner Reference Number (LRN)</span>
                <input type="text" value="<?= e($studentLrn) ?>" readonly>
                <small>From your student record. Contact the Registrar if your LRN is missing or incorrect.</small>
            </label>

            <label>
                School Year
                <input type="text"
                       value="<?= e($application['school_year']) ?>"
                       readonly>
            </label>

            <label>
                <span><span class="student-required" aria-hidden="true">*</span> Enrollment Type</span>

                <?php if ($needsRequirements): ?>
                    <input type="hidden" name="enrollment_type" value="<?= e($values['enrollment_type']) ?>">
                    <input type="text" value="<?= e($values['enrollment_type']) ?>" readonly>
                <?php else: ?>
                <select name="enrollment_type" required>
                    <option value="">Select enrollment type</option>

                    <?php foreach ($allowedTypes as $type): ?>
                        <option value="<?= e($type) ?>"
                            <?= $values['enrollment_type'] === $type ? 'selected' : '' ?>>
                            <?= e($type) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
                <?php endif; ?>
            </label>

            <label>
                <span>Grade Level to Enroll</span>
                <input type="text" value="Grade <?= e($application['grade_level']) ?>" readonly>
            </label>

            <p class="portal-enrollment-note" data-enrollment-confirmation hidden>Confirm your intent to continue at this school. For minors, a parent or legal guardian must submit the official confirmation slip through the registrar’s authorized channel.</p>
            <div class="portal-enrollment-documents" data-enrollment-documents>
                <h2>Supporting Documents</h2>
                <p class="muted" data-enrollment-document-guidance>Mark the documents you have. The registrar will verify them.</p>


                <div class="document-checklist">
                    <?php foreach ($requiredDocuments as $index => $documentName): ?>
                        <?php if (isset($followupDocuments[$documentName])) { continue; } ?>
                        <?php $isSelected = in_array((string) $index, $values['available_documents'], true); ?>

                        <div class="document-checklist-item" <?= $index === 0 ? 'data-enrollment-identity' : '' ?>>
                            <label class="document-checkbox">
                                <input type="checkbox"
                                       name="available_documents[]"
                                       value="<?= $index ?>"
                                       <?= $isSelected ? 'checked' : '' ?>>
                                <span><?= e($documentOptions[$documentName]) ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="edit-actions">

                <button type="submit" class="button button-primary">
                    <?= $needsRequirements ? 'Resubmit for Review' : 'Save Changes' ?>
                </button>

                <a href="<?= BASE_URL ?>/student/my_applications.php"
                   class="button button-outline">
                    Cancel
                </a>

            </div>

        </form>

    <?php endif; ?>

</section>



<?php require __DIR__ . '/../includes/enrollment_grade_selection.php'; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
