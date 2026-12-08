<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('Student');

$userId = (int) current_user()['user_id'];

/* Get the student's record */
$studentQuery = $pdo->prepare(
    'SELECT student_id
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

require_once __DIR__ . '/../includes/student_application_status.php';
require_once __DIR__ . '/../includes/enrollment_documents.php';

$applications = student_enrollment_applications($pdo, $studentId);
$scholarships = student_scholarship_applications($pdo, $studentId);

$pageTitle = 'My Applications';
require_once __DIR__ . '/../includes/header.php';
?>



<section class="form-card form-card-wide">
    <h1>My Applications</h1>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <p class="success-message" role="status">Enrollment application updated.</p>
    <?php endif; ?>

    <div data-live-region="My applications">
    <h2 class="application-section-title" id="enrollment-applications" tabindex="-1">Enrollment Applications</h2>

    <?php if (empty($applications)): ?>

        <div class="empty-state">
            <h3>No Enrollment Applications Yet</h3>

            <p class="muted">
                You have not submitted an enrollment application.
            </p>

            <a href="<?= BASE_URL ?>/student/new_enrollment.php"
               class="button button-primary">
                Start New Enrollment
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($applications as $application): ?>

            <?php
            $applicationId = (int) $application['application_id'];
            $enrollmentStatus = student_enrollment_status($application);
            $documentMap = student_enrollment_document_map($pdo, $applicationId);
            ?>

            <div class="application-card portal-application-result" id="enrollment-<?= $applicationId ?>" tabindex="-1" data-portal-dialog-fragment>

                <h3>
                    Enrollment Application #<?= $applicationId ?>
                </h3>

                <div>
                    <strong>Application Status:</strong>

                    <span class="student-status <?= e(student_application_status_class($enrollmentStatus)) ?>">
                        <?= e($enrollmentStatus) ?>
                    </span>
                </div>

                <?php
                $enrollmentApplication = $application;
                $enrollmentDocuments = $documentMap;
                require __DIR__ . '/../includes/student_enrollment_next_step.php';
                ?>

                <?php if ($enrollmentStatus === 'Officially Enrolled'): ?>
                    <p class="application-decision-note">The registrar approved your enrollment and assigned your section.</p>
                <?php elseif ($enrollmentStatus === 'Approved. Section pending'): ?>
                    <p class="application-decision-note">Check back for your section assignment, or contact the registrar.</p>
                <?php endif; ?>

                <div class="application-details">

                    <div class="detail-item">
                        <small>School Year</small>
                        <strong><?= e($application['school_year']) ?></strong>
                    </div>

                    <div class="detail-item">
                        <small>Enrollment Type</small>
                        <strong><?= e($application['enrollment_type']) ?></strong>
                    </div>

                    <div class="detail-item">
                        <small><?= $application['application_status'] === 'Approved' && $application['section_name'] ? 'Confirmed Grade Level' : 'Grade Level to Enroll' ?></small>
                        <strong>Grade <?= e($application['grade_level']) ?></strong>
                    </div>

                    <?php if ($application['application_status'] === 'Approved' && $application['section_name']): ?>
                        <div class="detail-item">
                            <small>Assigned Section</small>
                            <strong><?= e($application['section_name']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <div class="detail-item">
                        <small>LRN</small>
                        <strong><?= e($application['lrn'] ?? '') ?></strong>
                    </div>

                </div>

                <?php if ($checklist = enrollment_review_documents($application['enrollment_type'], $documentMap)): ?>
                <h4>Supporting Documents</h4>

                <div class="document-list">

                    <?php foreach ($checklist as $documentName => $documentLabel): ?>

                        <?php
                        $document = $documentMap[$documentName] ?? null;
                        $documentStatus = !empty($document['student_ready_for_review']) ? 'Ready for recheck' : match ($document['verification_status'] ?? null) {
                            'Accepted' => 'Accepted',
                            'Rejected' => 'Rejected',
                            null => 'Not Available',
                            default => 'Awaiting Submission'
                        };
                        ?>

                        <div class="document-item">

                            <div>
                                <strong><?= e($documentLabel) ?></strong>
                                <?php if ($documentStatus === 'Rejected' && !empty($document['remarks'])): ?>
                                    <p class="muted"><?= e($document['remarks']) ?></p>
                                <?php endif; ?>
                            </div>

                            <span class="student-status <?= e(student_application_status_class($documentStatus)) ?>">
                                <?= e($documentStatus) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php endif; ?>

                <?php if ($application['application_status'] === 'Rejected' && !empty($application['remarks'])): ?>
                    <p><strong>Registrar’s remarks:</strong> <?= e($application['remarks']) ?></p>
                <?php endif; ?>

                <?php if (in_array($enrollmentStatus, ['Officially Enrolled', 'Enrollment Confirmed'], true)): ?>
                    <div class="application-actions">
                        <a class="button button-outline portal-record-action"
                           href="<?= BASE_URL ?>/student/enrollment_confirmation.php?application_id=<?= $applicationId ?>">View Enrollment Confirmation</a>
                        <a class="button button-outline report-export-icon"
                           href="<?= BASE_URL ?>/student/enrollment_confirmation.php?application_id=<?= $applicationId ?>&amp;download=1"
                           aria-label="Download enrollment confirmation" title="Download enrollment confirmation">
                            <?php require __DIR__ . '/../includes/download_icon.php'; ?>
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (in_array($application['application_status'], ['Pending Review', 'Incomplete Requirements'], true)): ?>
                    <div class="application-actions">

                        <a href="<?= BASE_URL ?>/student/edit_enrollment.php?application_id=<?= $applicationId ?>"
                           class="button button-outline portal-record-action">
                            <?= $application['application_status'] === 'Incomplete Requirements' ? 'Update Application' : 'Edit Application' ?>
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>


    <h2 class="application-section-title" id="scholarship-applications" tabindex="-1">
        Special Program Scholarship Applications
    </h2>

    <?php if (empty($scholarships)): ?>

        <div class="empty-state">

            <h3>No Scholarship Applications</h3>

            <p class="muted">
                You have not submitted a special program scholarship application.
            </p>

        </div>

    <?php else: ?>

        <?php foreach ($scholarships as $scholarship): ?>

            <?php $scholarshipStatus = student_scholarship_status($scholarship); ?>
            <div class="application-card scholarship-card portal-application-result" id="scholarship-<?= (int) $scholarship['scholarship_application_id'] ?>" tabindex="-1" data-portal-dialog-fragment>

                <h3><?= e($scholarship['program_name']) ?></h3>

                <div class="application-details">

                    <div class="detail-item">
                        <small>School Year</small>
                        <strong><?= e($scholarship['school_year']) ?></strong>
                    </div>

                    <div class="detail-item">
                        <small>Scholarship Status</small>

                        <span class="student-status <?= e(student_application_status_class($scholarshipStatus)) ?>">
                            <?= e($scholarshipStatus) ?>
                        </span>
                    </div>

                </div>

                <?php
                $screeningApplication = $scholarship;
                require __DIR__ . '/../includes/student_screening_next_step.php';
                ?>

                <?php if (!empty($scholarship['reviewed_at']) && in_array($scholarship['application_status'], ['Approved', 'Rejected'], true)): ?>
                    <p><strong>Decision updated</strong> <?= e(date('j M Y', strtotime($scholarship['reviewed_at']))) ?></p>
                <?php endif; ?>
                <?php if (!empty($scholarship['student_message'])): ?>
                    <p class="application-decision-note"><strong>Message from the Scholarship Coordinator</strong><br><?= nl2br(e($scholarship['student_message'])) ?></p>
                <?php endif; ?>

                <?php if ($scholarshipStatus === 'Approved Scholar'): ?>
                    <p class="application-decision-note">The coordinator approved your application for this program. Any stipend is processed separately.</p>
                <?php elseif ($scholarshipStatus === 'Removed from Program'): ?>
                    <p class="application-decision-note">Contact the scholarship coordinator for details about your program status.</p>
                <?php endif; ?>




            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
