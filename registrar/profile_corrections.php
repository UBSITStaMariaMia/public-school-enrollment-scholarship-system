<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('School Registrar');

$resolvedView = ($_GET['view'] ?? '') === 'resolved';
$correctionId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$correction = null;
$error = '';
$note = '';
$path = '/registrar/profile_corrections.php';
$listQuery = ['view' => $resolvedView ? 'resolved' : 'pending'] + ($page > 1 ? ['page' => $page] : []);
$listUrl = BASE_URL . $path . '?' . http_build_query($listQuery);

if ($correctionId) {
    $detail = $pdo->prepare(
        "SELECT c.*, CONCAT_WS(' ', s.first_name, NULLIF(s.middle_name, ''), s.last_name) AS student_name
         FROM student_profile_corrections c JOIN students s ON s.student_id = c.student_id
         WHERE c.correction_id = :id"
    );
    $detail->execute(['id' => $correctionId]);
    $correction = $detail->fetch();
    if (!$correction) {
        http_response_code(404);
        exit('Correction request not found.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    $submitted = $_POST['resolution_note'] ?? '';
    $note = is_string($submitted) ? trim($submitted) : '';
    if (!$correction) {
        http_response_code(400);
        exit('Open a correction request before resolving it.');
    }
    if (!is_string($csrf) || !verify_csrf_token($csrf)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($note === '' || mb_strlen($note) > 1000) {
        $error = 'Enter a reply in 1 to 1,000 characters.';
    } else {
        try {
            $resolve = $pdo->prepare(
                'UPDATE student_profile_corrections
                 SET resolved_at = NOW(), resolved_by = :registrar, resolution_note = :note
                 WHERE correction_id = :id AND resolved_at IS NULL'
            );
            $resolve->execute(['registrar' => current_user()['user_id'], 'note' => $note, 'id' => $correctionId]);
            $result = $resolve->rowCount() === 1 ? ['updated' => 1] : [];
            redirect($path . '?' . http_build_query(['id' => $correctionId, 'view' => 'resolved'] + $result));
        } catch (PDOException $exception) {
            error_log('Resolve student profile correction: ' . $exception->getMessage());
            $error = 'The request could not be resolved. Try again.';
        }
    }
}

if (!$correction) {
    $condition = $resolvedView ? 'c.resolved_at IS NOT NULL' : 'c.resolved_at IS NULL';
    $perPage = 15;
    $count = (int) $pdo->query("SELECT COUNT(*) FROM student_profile_corrections c WHERE $condition")->fetchColumn();
    $pages = max(1, (int) ceil($count / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $sort = $resolvedView ? 'c.resolved_at DESC, c.correction_id DESC' : 'c.requested_at, c.correction_id';
    $requests = $pdo->query(
        "SELECT c.correction_id, c.requested_at, c.resolved_at,
                CONCAT_WS(' ', s.first_name, NULLIF(s.middle_name, ''), s.last_name) AS student_name
         FROM student_profile_corrections c JOIN students s ON s.student_id = c.student_id
         WHERE $condition ORDER BY $sort LIMIT $perPage OFFSET $offset"
    )->fetchAll();
}

$pageTitle = 'Profile Correction Requests';
require __DIR__ . '/../includes/header.php';
?>
<div class="portal-back-row">
    <a class="portal-back-link" href="<?= e($correction ? $listUrl : BASE_URL . '/registrar/student_records.php') ?>">
        <?= $correction ? 'Back to Correction Requests' : 'Back to Student Records' ?>
    </a>
</div>
<section class="form-card form-card-wide">
    <h1><?= $correction ? 'Review Profile Correction' : 'Profile Correction Requests' ?></h1>
    <?php if ($correction): ?>
        <?php if (($_GET['updated'] ?? '') === '1'): ?><p class="success-message" role="status">Request resolved. The student can see your reply.</p><?php endif; ?>
        <?php if ($error): ?><p class="error-message" role="alert"><?= e($error) ?></p><?php endif; ?>
        <h2><?= e($correction['student_name']) ?></h2>
        <p class="muted">Requested <?= e($correction['requested_at']) ?></p>
        <p><?= nl2br(e($correction['request_text'])) ?></p>
        <?php if ($correction['resolved_at']): ?>
            <p><span class="student-status status-approved">Resolved</span></p>
            <p><?= nl2br(e($correction['resolution_note'])) ?></p>
        <?php else: ?>
            <div class="form-actions">
                <a class="button button-outline"
                   href="<?= BASE_URL ?>/registrar/student_profile.php?student_id=<?= (int) $correction['student_id'] ?>&amp;edit=1&amp;from_correction=<?= $correctionId ?>">Edit Student Profile</a>
            </div>
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="resolution-note">Reply to Student</label>
                <textarea id="resolution-note" name="resolution_note" rows="4" maxlength="1000" required><?= e($note) ?></textarea>
                <div class="form-actions"><button class="button button-primary" type="submit">Mark Resolved</button></div>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <nav class="application-status-links" aria-label="Filter correction requests">
            <a href="?view=pending" class="button <?= $resolvedView ? 'button-outline' : 'button-primary' ?>" <?= $resolvedView ? '' : 'aria-current="page"' ?>>Pending</a>
            <a href="?view=resolved" class="button <?= $resolvedView ? 'button-primary' : 'button-outline' ?>" <?= $resolvedView ? 'aria-current="page"' : '' ?>>Resolved</a>
        </nav>
        <div data-live-region="Correction requests">
            <?php if (!$requests): ?>
                <p class="muted">No <?= $resolvedView ? 'resolved' : 'pending' ?> requests.</p>
            <?php else: ?>
                <p class="muted"><?= number_format($count) ?> <?= $count === 1 ? 'request' : 'requests' ?></p>
                <div class="table-responsive">
                    <table aria-label="Profile correction requests">
                        <thead><tr><th scope="col">Student</th><th scope="col">Requested</th><?php if ($resolvedView): ?><th scope="col">Resolved</th><?php endif; ?><th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?= e($request['student_name']) ?></td><td><?= e($request['requested_at']) ?></td>
                                <?php if ($resolvedView): ?><td><?= e($request['resolved_at']) ?></td><?php endif; ?>
                                <td class="portal-table-action-column"><a class="button button-outline portal-record-action"
                                    href="?<?= e(http_build_query($listQuery + ['id' => $request['correction_id']])) ?>"><?= $resolvedView ? 'View Request' : 'Review Request' ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                    <nav class="form-actions" aria-label="Correction request pages">
                        <?php if ($page > 1): ?><a class="button button-outline" href="?<?= e(http_build_query(array_replace($listQuery, ['page' => $page - 1]))) ?>">Previous</a><?php endif; ?>
                        <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
                        <?php if ($page < $pages): ?><a class="button button-outline" href="?<?= e(http_build_query(array_replace($listQuery, ['page' => $page + 1]))) ?>">Next</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
