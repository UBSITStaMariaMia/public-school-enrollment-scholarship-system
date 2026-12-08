<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/portal_dialog_response.php';
require_role('Student');

$userId = (int) current_user()['user_id'];
$studentQuery = $pdo->prepare('SELECT student_id FROM students WHERE user_id = :user AND archived_at IS NULL');
$studentQuery->execute(['user' => $userId]);
$studentId = (int) $studentQuery->fetchColumn();
if (!$studentId) {
    http_response_code(404);
    exit('Student profile not found.');
}

$showForm = ($_GET['new'] ?? '') === '1' || $_SERVER['REQUEST_METHOD'] === 'POST';
$requestText = '';
$error = '';
$profileCorrectionPath = '/student/profile_corrections.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = $_POST['request_text'] ?? '';
    $requestText = is_string($submitted) ? trim($submitted) : '';
    $csrf = $_POST['csrf_token'] ?? null;
    if (!is_string($csrf) || !verify_csrf_token($csrf)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($requestText === '' || mb_strlen($requestText) > 1000) {
        $error = 'Describe the correction in 1 to 1,000 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT student_id FROM students WHERE student_id = :student AND archived_at IS NULL FOR UPDATE');
            $lock->execute(['student' => $studentId]);
            if (!$lock->fetchColumn()) {
                $pdo->rollBack();
                redirect('/index.php');
            }

            $pending = $pdo->prepare(
                'SELECT correction_id FROM student_profile_corrections WHERE student_id = :student AND resolved_at IS NULL LIMIT 1'
            );
            $pending->execute(['student' => $studentId]);
            if ($pending->fetchColumn()) {
                $pdo->rollBack();
                $error = 'You already have a pending request. Check its status before sending another.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO student_profile_corrections (student_id, request_text) VALUES (:student, :request)'
                );
                $insert->execute(['student' => $studentId, 'request' => $requestText]);
                $pdo->commit();
                portal_dialog_redirect($profileCorrectionPath . '?submitted=1');
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Student profile correction: ' . $exception->getMessage());
            $error = 'Your request could not be submitted. Try again.';
        }
    }
}

$history = $pdo->prepare(
    'SELECT request_text, requested_at, resolved_at, resolution_note
     FROM student_profile_corrections WHERE student_id = :student
     ORDER BY (resolved_at IS NULL) DESC, correction_id DESC'
);
$history->execute(['student' => $studentId]);
$requests = $history->fetchAll();
$hasPending = $requests && $requests[0]['resolved_at'] === null;
$pageTitle = $showForm ? 'Request Profile Correction' : 'Profile Correction Requests';
$usePortalDialog = !$showForm;
require __DIR__ . '/../includes/header.php';
?>
<div class="portal-back-row">
    <a class="portal-back-link" href="<?= BASE_URL . ($showForm ? $profileCorrectionPath : '/student/profile.php') ?>">
        <?= $showForm ? 'Back to Correction Requests' : 'Back to My Profile' ?>
    </a>
</div>
<section class="form-card form-card-wide"<?= $showForm ? ' data-portal-dialog-fragment' : '' ?>>
    <h1 data-portal-dialog-page-only><?= e($pageTitle) ?></h1>
    <?php if ($showForm): ?>
        <?php if ($error): ?>
            <p class="error-message" role="alert" tabindex="-1" data-portal-dialog-errors><?= e($error) ?></p>
        <?php endif; ?>
        <?php if (!$hasPending): ?>
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="request-text">What needs to be corrected?</label>
                <textarea id="request-text" name="request_text" rows="5" maxlength="1000" required><?= e($requestText) ?></textarea>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Send Request</button>
                    <a class="button button-outline" href="<?= BASE_URL . $profileCorrectionPath ?>" data-portal-dialog-page-only>Cancel</a>
                </div>
            </form>
        <?php elseif (!$error): ?>
            <p>You already have a pending request.</p>
        <?php endif; ?>
    <?php else: ?>
        <?php if (($_GET['submitted'] ?? '') === '1'): ?>
            <p class="success-message" role="status">Request sent to the registrar.</p>
        <?php endif; ?>
        <div data-live-region="Profile correction status">
            <?php if (!$hasPending): ?>
                <div class="form-actions">
                    <a class="button button-primary portal-add-action" href="<?= BASE_URL . $profileCorrectionPath ?>?new=1"
                       data-portal-dialog="Request Profile Correction">Request a Correction</a>
                </div>
            <?php endif; ?>
            <?php if (!$requests): ?>
                <p class="muted">You have no profile correction requests yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table aria-label="Profile correction requests">
                        <thead><tr><th scope="col">Requested</th><th scope="col">Request</th><th scope="col">Status</th><th scope="col">Registrar’s Reply</th></tr></thead>
                        <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?= e($request['requested_at']) ?></td>
                                <td><?= nl2br(e($request['request_text'])) ?></td>
                                <td><span class="student-status <?= $request['resolved_at'] ? 'status-approved' : 'status-pending' ?>"><?= $request['resolved_at'] ? 'Resolved' : 'Pending' ?></span></td>
                                <td><?= $request['resolution_note'] ? nl2br(e($request['resolution_note'])) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
