<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/portal_dialog_response.php';
require_once __DIR__ . '/../includes/scholarship_status.php';
require_role('System Administrator','Scholarship Coordinator');
$pageTitle='Scholarship Monitoring';$error='';$success = ($_GET['saved'] ?? '') === '1' ? 'Scholarship monitoring record saved.' : '';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!verify_csrf_token($_POST['csrf_token']??null))throw new RuntimeException('Invalid request. Refresh the page.');
  $appId=filter_var($_POST['scholarship_application_id']??null,FILTER_VALIDATE_INT);$performance=trim($_POST['academic_performance']??'');$behavior=trim($_POST['behavior_remarks']??'');$participation=$_POST['participation_status']??'';$eligibility=$_POST['renewal_eligibility']??'';$date=$_POST['monitoring_date']??date('Y-m-d');
  if(!$appId||!in_array($participation,['Qualified','Currently Enrolled','Removed'],true)||!in_array($eligibility,['Eligible','Not Eligible','Pending'],true)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Complete the monitoring fields with valid values.');
  $check=$pdo->prepare("SELECT scholarship_application_id FROM scholarship_applications WHERE scholarship_application_id=:id AND application_status='Approved'");$check->execute(['id'=>$appId]);if(!$check->fetch())throw new RuntimeException('Select an approved scholarship application.');
  $q=$pdo->prepare('INSERT INTO scholarship_monitoring(scholarship_application_id,academic_performance,behavior_remarks,participation_status,renewal_eligibility,monitoring_date) VALUES(:app,:performance,:behavior,:participation,:eligibility,:date)');
  $q->execute(['app'=>$appId,'performance'=>$performance?:null,'behavior'=>$behavior?:null,'participation'=>$participation,'eligibility'=>$eligibility,'date'=>$date]);portal_dialog_redirect('/scholarship_coordinator/scholarship_monitoring.php?saved=1', 'monitoring-' . $appId);
 }catch(PDOException $ex){error_log('Scholarship monitoring: '.$ex->getMessage());$error='Unable to save the monitoring record.';}catch(RuntimeException $ex){$error=$ex->getMessage();}
}
$showForm = ($_GET['add'] ?? '') === '1' || ($_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '');
$selectedScholar = filter_var($_POST['scholarship_application_id'] ?? $_GET['scholar'] ?? null, FILTER_VALIDATE_INT);
$history = $_GET['history'] ?? null;
$showHistory = !$showForm && $history !== null;
$historyScholar = null;
$records = [];
$approved = [];
$scholarQuery = "
    SELECT sa.scholarship_application_id, st.first_name, st.last_name, sp.program_name, sy.school_year";
$scholarJoins = "
    FROM scholarship_applications sa
    JOIN students st ON st.student_id = sa.student_id
    JOIN special_programs sp ON sp.program_id = sa.program_id
    JOIN school_years sy ON sy.school_year_id = sa.school_year_id";

if ($showHistory) {
    $historyId = filter_var($history, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($historyId !== false) {
        $query = $pdo->prepare($scholarQuery . $scholarJoins . ' WHERE sa.scholarship_application_id = :id');
        $query->execute(['id' => $historyId]);
        $historyScholar = $query->fetch() ?: null;
    }

    if ($history === 'all' || $historyScholar) {
        $historyFilter = $historyScholar ? ' WHERE sa.scholarship_application_id = :id' : '';
        $query = $pdo->prepare($scholarQuery . ', sm.monitoring_date, sm.participation_status,
            sm.renewal_eligibility, sm.academic_performance, sm.behavior_remarks'
            . $scholarJoins . ' JOIN scholarship_monitoring sm ON sm.scholarship_application_id = sa.scholarship_application_id'
            . $historyFilter . ' ORDER BY sm.monitoring_date DESC, sm.monitoring_id DESC');
        $query->execute($historyScholar ? ['id' => $historyId] : []);
        $records = $query->fetchAll();
    } else {
        http_response_code(404);
    }
    $pageTitle = 'Monitoring History';
} else {
    $latestColumns = $showForm ? '' : ', sm.participation_status, sm.renewal_eligibility, sm.monitoring_date';
    $latestJoin = $showForm ? '' : "
        LEFT JOIN scholarship_monitoring sm ON sm.monitoring_id = (
            SELECT latest.monitoring_id FROM scholarship_monitoring latest
            WHERE latest.scholarship_application_id = sa.scholarship_application_id
            ORDER BY latest.monitoring_date DESC, latest.monitoring_id DESC LIMIT 1
        )";
    $approved = $pdo->query($scholarQuery . $latestColumns . $scholarJoins . $latestJoin
        . " WHERE sa.application_status = 'Approved' ORDER BY st.last_name, st.first_name")->fetchAll();
}

require_once __DIR__.'/../includes/header.php';
?>
<?php if ($showForm || $showHistory): ?>
<div class="portal-back-row">
    <a class="portal-back-link" href="?">Back to scholarship monitoring</a>
</div>
<?php endif; ?>
<section class="form-card form-card-wide"<?= $showForm || ($showHistory && $history !== 'all') ? ' data-portal-dialog-fragment' : '' ?>>
    <div class="portal-page-actions scholarship-page-toolbar">
        <h1 data-portal-dialog-page-only><?= $showForm ? 'New Monitoring Record' : e($pageTitle) ?></h1>
        <?php if (!$showForm && !$showHistory): ?>
            <div class="form-actions">
                <a class="button button-outline" href="?history=all">All Monitoring History</a>
                <?php if ($approved): ?>
                    <a class="button button-primary portal-add-action" href="?add=1" data-portal-dialog="New Monitoring Record"><span class="portal-add-icon" aria-hidden="true">+</span> New Monitoring Record</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($success): ?><p class="success-message" role="status"><?= e($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error-message" role="alert" tabindex="-1" data-portal-dialog-errors><?= e($error) ?></p><?php endif; ?>
    <?php if ($showForm): ?>
        <form method="post" class="form-grid two-columns">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Approved Scholar
                <select name="scholarship_application_id" required data-live-region="Approved scholarship applicants">
                    <option value="">Select scholar</option>
                    <?php foreach ($approved as $scholar): ?>
                        <option value="<?= (int) $scholar['scholarship_application_id'] ?>" <?= (int) $scholar['scholarship_application_id'] === $selectedScholar ? 'selected' : '' ?>>
                            <?= e($scholar['last_name'] . ', ' . $scholar['first_name'] . ' · ' . $scholar['program_name'] . ' · ' . $scholar['school_year']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Monitoring Date<input type="date" name="monitoring_date" value="<?= e($_POST['monitoring_date'] ?? date('Y-m-d')) ?>" required></label>
            <label>Academic Performance<textarea name="academic_performance" rows="3"><?= e($_POST['academic_performance'] ?? '') ?></textarea></label>
            <label>Behavior Remarks<textarea name="behavior_remarks" rows="3"><?= e($_POST['behavior_remarks'] ?? '') ?></textarea></label>
            <label>Participation Status
                <select name="participation_status">
                    <?php foreach (['Qualified', 'Currently Enrolled', 'Removed'] as $status): ?>
                        <option <?= ($_POST['participation_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Renewal Eligibility
                <select name="renewal_eligibility">
                    <?php foreach (['Pending', 'Eligible', 'Not Eligible'] as $status): ?>
                        <option <?= ($_POST['renewal_eligibility'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-actions scholarship-form-footer">
                <button class="button button-primary" type="submit">Save Monitoring Record</button>
                <a class="button button-outline" href="?" data-portal-dialog-page-only>Cancel</a>
            </div>
        </form>
    <?php elseif ($showHistory): ?>
        <?php if ($historyScholar): ?>
            <h2><?= e($historyScholar['last_name'] . ', ' . $historyScholar['first_name']) ?></h2>
            <p class="muted"><?= e($historyScholar['program_name'] . ' · School year ' . $historyScholar['school_year']) ?></p>
        <?php endif; ?>
        <div data-live-region="Monitoring history">
            <?php if (!$historyScholar && $history !== 'all'): ?>
                <p>This scholarship application could not be found.</p>
            <?php elseif (!$records): ?>
                <p class="muted">No monitoring records yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="portal-row-table">
                        <thead><tr>
                            <th scope="col">Date</th>
                            <?php if ($history === 'all'): ?>
                                <th scope="col">Scholar</th><th scope="col">Program</th><th scope="col">School Year</th>
                            <?php endif; ?>
                            <th scope="col">Participation</th>
                            <th scope="col">Renewal Eligibility</th>
                            <th scope="col">Academic Performance</th>
                            <th scope="col">Behavior Remarks</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($records as $record): ?>
                            <tr>
                                <td><?= e($record['monitoring_date']) ?></td>
                                <?php if ($history === 'all'): ?>
                                    <td><a href="?history=<?= (int) $record['scholarship_application_id'] ?>"><?= e($record['last_name'] . ', ' . $record['first_name']) ?></a></td>
                                    <td><?= e($record['program_name']) ?></td>
                                    <td><?= e($record['school_year']) ?></td>
                                <?php endif; ?>
                                <td><span class="scholarship-status-label <?= e(scholarship_status_class($record['participation_status'])) ?>"><?= e($record['participation_status']) ?></span></td>
                                <td><span class="scholarship-status-label <?= e(scholarship_status_class($record['renewal_eligibility'])) ?>"><?= e($record['renewal_eligibility']) ?></span></td>
                                <td><?= e($record['academic_performance'] ?: '—') ?></td>
                                <td><?= e($record['behavior_remarks'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <h2>Approved Scholars</h2>
        <div class="table-responsive" data-live-region="Approved scholars">
            <table class="portal-row-table">
                <thead><tr><th scope="col">Scholar</th><th scope="col">Program</th><th scope="col">School Year</th><th scope="col">Participation</th><th scope="col">Renewal</th><th scope="col">Last Monitored</th><th scope="col" class="portal-icon-action-column"><span class="portal-visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($approved as $scholar): ?>
                    <?php
                    $applicationId = (int) $scholar['scholarship_application_id'];
                    $scholarName = $scholar['last_name'] . ', ' . $scholar['first_name'];
                    ?>
                    <tr id="monitoring-<?= $applicationId ?>">
                        <td><?= e($scholarName) ?></td>
                        <td><?= e($scholar['program_name']) ?></td>
                        <td><?= e($scholar['school_year']) ?></td>
                        <td><span class="scholarship-status-label <?= e(scholarship_status_class($scholar['participation_status'] ?? 'Not Monitored')) ?>"><?= e($scholar['participation_status'] ?? 'Not Monitored') ?></span></td>
                        <td>
                            <?php if ($scholar['renewal_eligibility'] !== null): ?>
                                <span class="scholarship-status-label <?= e(scholarship_status_class($scholar['renewal_eligibility'])) ?>"><?= e($scholar['renewal_eligibility']) ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e($scholar['monitoring_date'] ?? '—') ?></td>
                        <td class="portal-icon-action-column">
                            <details class="portal-row-actions">
                                <?php $rowActionLabel = 'More actions for ' . $scholarName; ?>
                                <?php require __DIR__ . '/../includes/row_action_trigger.php'; ?>
                                <div class="portal-row-action-panel">
                                    <a class="button button-outline portal-record-action" href="?history=<?= $applicationId ?>" data-portal-dialog="Monitoring History">View history</a>
                                    <a class="button button-outline portal-record-action" href="?add=1&amp;scholar=<?= $applicationId ?>" data-portal-dialog="New Monitoring Record">Add record</a>
                                </div>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$approved): ?><tr><td colspan="7">No approved scholars yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php $usePortalDialog = !$showForm && !$showHistory; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
