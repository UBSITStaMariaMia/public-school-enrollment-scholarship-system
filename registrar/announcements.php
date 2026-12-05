<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_role('School Registrar');

$pageTitle = 'Announcement Management';

$errors = [];
$success = '';
$scheduleZone = new DateTimeZone('Asia/Manila');
$scheduleNow = new DateTimeImmutable('now', $scheduleZone);
$today = $scheduleNow->format('Y-m-d');
$savedSchedule = [];

$announcementTypes = [
    'Enrollment' => 'Enrollment Announcements',
    'Scholarship' => 'Scholarship Application Deadlines',
    'School' => 'School Announcements',
    'General' => 'General School Notices'
];

$publicationOptions = [
    'draft' => 'Save draft',
    'now' => 'Publish now',
    'schedule' => 'Schedule',
];
$publicationMode = 'draft';
$announcementTabs = ['Published', 'Scheduled', 'Draft', 'Expired', 'Archived'];
$activeTab = $_GET['view'] ?? 'Published';
if (!in_array($activeTab, $announcementTabs, true)) {
    $activeTab = 'Published';
}
$announcementListUrl = BASE_URL . '/registrar/announcements.php?' . http_build_query(['view' => $activeTab]);
$isAddingAnnouncement = ($_GET['add'] ?? '') === '1' && !isset($_GET['edit']);
$announcementDialog = ($_GET['editor'] ?? '') === 'dialog' && ($isAddingAnnouncement || isset($_GET['edit']));
$showAnnouncementEditor = ($_GET['add'] ?? '') === '1' || isset($_GET['edit'])
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save');

$values = [
    'announcement_id' => '',
    'title' => '',
    'content' => '',
    'announcement_type' => 'School',
    'publish_date' => $scheduleNow->format('Y-m-d\TH:i'),
    'expiry_date' => '',
    'status' => 'Draft'
];

/* Handle form submissions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $values['announcement_id'] = trim($_POST['announcement_id'] ?? '');
        $values['title'] = trim($_POST['title'] ?? '');
        $values['content'] = trim($_POST['content'] ?? '');
        $values['announcement_type'] = trim($_POST['announcement_type'] ?? '');
        if (!$errors && $values['announcement_id'] !== '') {
            $scheduleQuery = $pdo->prepare(
                'SELECT publish_date, expiry_date, status FROM announcements WHERE announcement_id = :id'
            );
            $scheduleQuery->execute(['id' => $values['announcement_id']]);
            $savedSchedule = $scheduleQuery->fetch() ?: [];
            if (!$savedSchedule) {
                $errors[] = 'Announcement not found.';
            }
        }
        if ($announcementDialog && (string) ($_GET['edit'] ?? '') !== $values['announcement_id']) {
            $errors[] = 'Invalid announcement selected.';
        }
        $publicationMode = is_string($_POST['publication_mode'] ?? null) ? $_POST['publication_mode'] : '';
        if ($savedSchedule) {
            $publicationOptions['archive'] = 'Archive';
            if ($savedSchedule['status'] === 'Published') {
                $publicationOptions['keep'] = 'Keep current publication date';
            }
        }
        if (!isset($publicationOptions[$publicationMode])) {
            $errors[] = 'Select a valid publication action.';
        }
        foreach (['publish_date', 'expiry_date'] as $field) {
            if ($field === 'publish_date' && $publicationMode !== 'schedule') {
                $values[$field] = $publicationMode !== 'now' && !empty($savedSchedule[$field])
                    ? str_replace(' ', 'T', substr($savedSchedule[$field], 0, 16))
                    : $scheduleNow->format('Y-m-d\TH:i');
                continue;
            }
            $day = trim($_POST[$field] ?? '');
            $time = trim($_POST[$field . '_time'] ?? '');
            $saved = $savedSchedule[$field] ?? '';
            $keepPast = $field === 'expiry_date' && $saved && substr($saved, 0, 10) < $today;
            $removePastExpiry = $field === 'expiry_date' && isset($_POST['remove_past_expiry']);
            if ($day === '' && $time === '') {
                $values[$field] = $keepPast && !$removePastExpiry
                    ? str_replace(' ', 'T', substr($saved, 0, 16))
                    : '';
            } else {
                $values[$field] = $day . 'T' . $time;
                if ($day < $today) {
                    $errors[] = ($field === 'publish_date' ? 'Publication' : 'Expiry')
                        . ' date must be today or later.';
                }
            }
        }
        $values['status'] = match ($publicationMode) {
            'now', 'schedule', 'keep' => 'Published',
            'archive' => 'Archived',
            default => 'Draft'
        };

        /* Validate title */
        if ($values['title'] === '') {
            $errors[] = 'Announcement title is required.';
        } elseif (mb_strlen($values['title']) > 200) {
            $errors[] = 'Announcement title cannot exceed 200 characters.';
        }

        /* Validate content */
        if ($values['content'] === '') {
            $errors[] = 'Announcement content is required.';
        }

        /* Validate category */
        if (!array_key_exists($values['announcement_type'], $announcementTypes)) {
            $errors[] = 'Select a valid announcement category.';
        }

        /* Validate publication date */
        $publishDate = DateTime::createFromFormat(
            '!Y-m-d\TH:i',
            $values['publish_date'],
            $scheduleZone
        );

        if (
            !$publishDate ||
            $publishDate->format('Y-m-d\TH:i') !== $values['publish_date']
        ) {
            $errors[] = 'Enter a valid publication date and time.';
        } elseif ($publicationMode === 'schedule' && $publishDate <= $scheduleNow) {
            $errors[] = 'Choose a future publication date and time.';
        }

        /* Validate optional expiry date */
        $expiryDate = null;

        if ($values['expiry_date'] !== '') {

            $expiryDate = DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $values['expiry_date'],
                $scheduleZone
            );

            if (
                !$expiryDate ||
                $expiryDate->format('Y-m-d\TH:i') !== $values['expiry_date']
            ) {
                $errors[] = 'Enter a valid expiry date.';
            } elseif ($publishDate && $expiryDate < $publishDate) {
                $errors[] = 'Expiry date cannot be earlier than the publication date.';
            }
        }

        /* Save announcement */
        if (!$errors) {

            try {

                $publishDateValue = $publicationMode === 'keep'
                    ? $savedSchedule['publish_date']
                    : $publishDate->format('Y-m-d H:i:s');

                $expiryDateValue = $expiryDate
                    ? $expiryDate->format('Y-m-d H:i:s')
                    : null;

                if ($values['announcement_id'] !== '') {

                    $announcementId = filter_var(
                        $values['announcement_id'],
                        FILTER_VALIDATE_INT
                    );

                    if (!$announcementId || $announcementId <= 0) {
                        throw new RuntimeException('Invalid announcement ID.');
                    }

                    $updateQuery = $pdo->prepare(
                        'UPDATE announcements
                         SET title = :title,
                             content = :content,
                             announcement_type = :announcement_type,
                             publish_date = :publish_date,
                             expiry_date = :expiry_date,
                             status = :status
                         WHERE announcement_id = :announcement_id'
                    );

                    $updateQuery->execute([
                        'title' => $values['title'],
                        'content' => $values['content'],
                        'announcement_type' => $values['announcement_type'],
                        'publish_date' => $publishDateValue,
                        'expiry_date' => $expiryDateValue,
                        'status' => $values['status'],
                        'announcement_id' => $announcementId
                    ]);

                } else {

                    $insertQuery = $pdo->prepare(
                        'INSERT INTO announcements (
                            title,
                            content,
                            announcement_type,
                            publish_date,
                            expiry_date,
                            status,
                            created_by
                        ) VALUES (
                            :title,
                            :content,
                            :announcement_type,
                            :publish_date,
                            :expiry_date,
                            :status,
                            :created_by
                        )'
                    );

                    $insertQuery->execute([
                        'title' => $values['title'],
                        'content' => $values['content'],
                        'announcement_type' => $values['announcement_type'],
                        'publish_date' => $publishDateValue,
                        'expiry_date' => $expiryDateValue,
                        'status' => $values['status'],
                        'created_by' => current_user()['user_id']
                    ]);
                }

                $savedTab = $values['status'];
                if ($savedTab === 'Published' && $expiryDate !== null && $expiryDate < $scheduleNow) {
                    $savedTab = 'Expired';
                } elseif ($savedTab === 'Published' && $publishDate > $scheduleNow) {
                    $savedTab = 'Scheduled';
                }
                $savedPath = '/registrar/announcements.php?' . http_build_query(['view' => $savedTab, 'saved' => 1]);
                if ($announcementDialog) {
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    $savedId = (int) ($values['announcement_id'] !== '' ? $values['announcement_id'] : $pdo->lastInsertId());
                    echo json_encode([
                        'location' => BASE_URL . $savedPath,
                        'rowId' => $savedTab === $activeTab ? 'announcement-' . $savedId : null,
                    ]);
                    exit;
                }
                redirect($savedPath);

            } catch (Throwable $exception) {

                error_log(
                    'Announcement save error: ' .
                    $exception->getMessage()
                );

                $errors[] = 'The announcement could not be saved. Please try again.';
            }
        }
    }

    if (in_array($action, ['archive', 'delete'], true) && !$errors) {

        $announcementId = filter_var(
            $_POST['announcement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$announcementId || $announcementId <= 0) {

            $errors[] = 'Invalid announcement selected.';

        } else {

            try {

                $archive = $action === 'archive';
                $query = $pdo->prepare($archive
                    ? "UPDATE announcements SET status = 'Archived' WHERE announcement_id = :id"
                    : 'DELETE FROM announcements WHERE announcement_id = :id');
                $query->execute(['id' => $announcementId]);

                $result = $archive ? ['view' => 'Archived', 'archived' => 1] : ['view' => $activeTab, 'deleted' => 1];
                redirect('/registrar/announcements.php?' . http_build_query($result));

            } catch (Throwable $exception) {

                error_log(
                    'Announcement ' . $action . ' error: ' .
                    $exception->getMessage()
                );

                $errors[] = $action === 'archive' ? 'The announcement could not be archived.' : 'The announcement could not be deleted.';
            }
        }
    }
}

/* Display success messages */
if (isset($_GET['saved'])) {
    $success = 'Announcement saved successfully.';
}

if (isset($_GET['archived'])) {
    $success = 'Announcement archived successfully.';
}

if (isset($_GET['deleted'])) {
    $success = 'Announcement deleted successfully.';
}

/* Load announcement for editing */
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' &&
    isset($_GET['edit'])
) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $editQuery = $pdo->prepare(
            'SELECT *
             FROM announcements
             WHERE announcement_id = :announcement_id
             LIMIT 1'
        );

        $editQuery->execute([
            'announcement_id' => $editId
        ]);

        $announcement = $editQuery->fetch();

        if ($announcement) {
            $savedSchedule = $announcement;
            $publicationOptions['archive'] = 'Archive';
            if ($announcement['status'] === 'Published') {
                $publicationOptions['keep'] = 'Keep current publication date';
                $publicationMode = 'keep';
            } elseif ($announcement['status'] === 'Archived') {
                $publicationMode = 'archive';
            }

            $values = [
                'announcement_id' => (string) $announcement['announcement_id'],
                'title' => $announcement['title'],
                'content' => $announcement['content'],
                'announcement_type' => $announcement['announcement_type'],
                'publish_date' => date(
                    'Y-m-d\TH:i',
                    strtotime($announcement['publish_date'])
                ),
                'expiry_date' => $announcement['expiry_date']
                    ? date('Y-m-d\TH:i', strtotime($announcement['expiry_date']))
                    : '',
                'status' => $announcement['status']
            ];

        } else {
            $errors[] = 'Announcement not found.';
        }
    }
}

if ($announcementDialog) {
    header('Cache-Control: no-store');
    if (!$isAddingAnnouncement && $values['announcement_id'] === '') {
        http_response_code(404);
        if (!$errors) {
            $errors[] = 'Announcement not found.';
        }
    } elseif ($errors) {
        http_response_code(422);
    }
    require __DIR__ . '/../includes/announcement_editor.php';
    exit;
}

/* Get all announcements */
$announcementQuery = $pdo->query(
    "SELECT
        a.announcement_id,
        a.title,
        a.content,
        a.announcement_type,
        a.publish_date,
        a.expiry_date,
        a.status,
        CASE WHEN a.status = 'Published' AND a.expiry_date < (UTC_TIMESTAMP() + INTERVAL 8 HOUR) THEN 'Expired'
             WHEN a.status = 'Published' AND a.publish_date > (UTC_TIMESTAMP() + INTERVAL 8 HOUR) THEN 'Scheduled'
             ELSE a.status END AS list_status,
        u.username AS creator_name
     FROM announcements a
     LEFT JOIN users u
        ON a.created_by = u.user_id
     ORDER BY a.publish_date DESC, a.announcement_id DESC"
);

$announcements = $announcementQuery->fetchAll();

/* Count announcements by status */
$statusCounts = array_fill_keys($announcementTabs, 0);
foreach ($announcements as $announcement) {
    $statusCounts[$announcement['list_status']]++;
}
$announcements = array_filter($announcements, static fn(array $item): bool => $item['list_status'] === $activeTab);

$viewedAnnouncements = !$showAnnouncementEditor && $activeTab === 'Published' ? $announcements : [];
require_once __DIR__ . '/../includes/header.php';
?>



<?php if ($showAnnouncementEditor): ?>
    <div class="portal-back-row">
        <a class="portal-back-link" href="<?= e($announcementListUrl) ?>">Back to announcements</a>
    </div>
<?php endif; ?>
<section class="form-card form-card-wide announcement-management">

    <?php if ($showAnnouncementEditor): ?>
        <h1><?= $values['announcement_id'] !== '' ? 'Edit Announcement' : 'New Announcement' ?></h1>
    <?php else: ?>
        <div class="portal-page-actions">
            <h1>Announcement Management</h1>
            <a class="button button-primary portal-add-action" href="<?= e($announcementListUrl . '&add=1') ?>" data-portal-dialog="New Announcement" data-portal-dialog-query="editor=dialog"><span class="portal-add-icon" aria-hidden="true">+</span>New Announcement</a>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <?php if ($showAnnouncementEditor): ?>
        <?php require __DIR__ . '/../includes/announcement_editor.php'; ?>

    <?php else: ?>
    <nav class="application-status-links" aria-label="Announcement status" data-live-region="Announcement counts">
        <?php foreach ($announcementTabs as $tab): ?>
            <a class="button <?= $activeTab === $tab ? 'button-primary' : 'button-outline' ?>"
               href="?<?= e(http_build_query(['view' => $tab])) ?>"
               <?= $activeTab === $tab ? 'aria-current="true"' : '' ?>>
                <?= e($tab === 'Draft' ? 'Drafts' : $tab) ?> (<?= $statusCounts[$tab] ?>)
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="announcement-list-card" data-live-region="Announcements">
        <?php if (empty($announcements)): ?>

            <div class="announcement-empty">
                <p>No <?= e(strtolower($activeTab)) ?> announcements.</p>
            </div>

        <?php else: ?>

            <div class="announcement-table-wrapper">

                <table class="announcement-table">

                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Publication Date</th>
                            <th>Status</th>
                            <th scope="col" class="portal-icon-action-column"><span class="portal-visually-hidden">Actions</span></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($announcements as $announcement): ?>

                            <tr id="announcement-<?= (int) $announcement['announcement_id'] ?>">

                                <td>
                                    <strong>
                                        <?= e($announcement['title']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="announcement-category">
                                        <?= e($announcementTypes[$announcement['announcement_type']] ?? $announcement['announcement_type']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date(
                                        'M d, Y h:i A',
                                        strtotime($announcement['publish_date'])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="announcement-status status-<?= strtolower(e($announcement['list_status'])) ?>">
                                        <?= e($announcement['list_status']) ?>
                                    </span>
                                </td>

                                <td class="portal-icon-action-column">
                                    <details class="portal-row-actions">
                                        <?php $rowActionLabel = 'More actions for announcement ' . $announcement['title']; ?>
                                        <?php require __DIR__ . '/../includes/row_action_trigger.php'; ?>
                                        <div class="portal-row-action-panel">
                                            <a
                                                href="<?= e($announcementListUrl . '&edit=' . (int) $announcement['announcement_id']) ?>"
                                                data-portal-dialog="Edit Announcement" data-portal-dialog-query="editor=dialog"
                                                class="button button-outline portal-record-action"
                                            >
                                                Edit
                                            </a>

                                            <?php if ($announcement['status'] !== 'Archived'): ?>
                                                <form method="post">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="action" value="archive">
                                                    <input type="hidden" name="announcement_id" value="<?= (int) $announcement['announcement_id'] ?>">
                                                    <button type="submit" class="button button-outline portal-record-action">Archive</button>
                                                </form>
                                            <?php endif; ?>

                                            <form
                                                method="post"
                                                data-confirm-delete="Delete &quot;<?= e($announcement['title']) ?>&quot;? This action cannot be undone."
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(csrf_token()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="announcement_id"
                                                    value="<?= (int) $announcement['announcement_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="button button-outline portal-record-action"
                                                >
                                                    Delete
                                                </button>

                                            </form>
                                        </div>
                                    </details>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

    <?php endif; ?>
</section>

<?php $usePortalDialog = !$showAnnouncementEditor; ?>
<script src="<?= BASE_URL ?>/assets/js/announcement_editor.js?v=3" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
