<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/portal_dialog_response.php';

require_role('System Administrator', 'Scholarship Coordinator');

$pageTitle = 'Edit Scholarship Program';
$error = '';

$programId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$programId || $programId < 1) {
    http_response_code(400);
    exit('Invalid scholarship program.');
}

$findProgram = $pdo->prepare(
    'SELECT sp.*, (SELECT COUNT(*)
         FROM scholarship_applications sa
         JOIN school_years sy ON sy.school_year_id = sa.school_year_id
         WHERE sa.program_id = sp.program_id AND sa.application_status = \'Approved\'
           AND sy.status = \'Active\') AS current_scholar_count
     FROM special_programs sp
     WHERE sp.program_id = :id
     LIMIT 1'
);
$findProgram->execute(['id' => $programId]);
$program = $findProgram->fetch();

if (!$program) {
    http_response_code(404);
    exit('The selected scholarship program was not found.');
}

$values = [
    'program_name' => $program['program_name'],
    'description' => $program['description'] ?? '',
    'available_slots' => $program['available_slots'] === null
        ? ''
        : (string) $program['available_slots'],
    'status' => $program['status']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['program_name'] = trim($_POST['program_name'] ?? '');
    $values['description'] = trim($_POST['description'] ?? '');
    $values['available_slots'] = trim($_POST['available_slots'] ?? '');
    $values['status'] = $_POST['status'] ?? 'Active';

    try {
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Invalid request. Please refresh the page and try again.');
        }

        $name = $values['program_name'];
        $description = $values['description'];
        $slotsInput = $values['available_slots'];
        $status = $values['status'];

        $slots = null;
        if ($slotsInput !== '') {
            $slots = filter_var($slotsInput, FILTER_VALIDATE_INT);
        }

        if (
            $name === '' ||
            strlen($name) > 100 ||
            !in_array($status, ['Active', 'Inactive'], true) ||
            ($slotsInput !== '' && ($slots === false || $slots < 0))
        ) {
            throw new RuntimeException(
                'Please enter a valid program name, status, and available slot count.'
            );
        }

        $update = $pdo->prepare(
            'UPDATE special_programs
             SET program_name = :name,
                 description = :description,
                 available_slots = :slots,
                 status = :status
             WHERE program_id = :id'
        );

        $update->execute([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'slots' => $slots,
            'status' => $status,
            'id' => $programId
        ]);

        portal_dialog_redirect('/scholarship_coordinator/scholarship_programs.php?success=updated', 'program-' . $programId);

    } catch (PDOException $ex) {
        error_log('Edit scholarship program error: ' . $ex->getMessage());

        $error = $ex->getCode() === '23000'
            ? 'A scholarship program with that name already exists.'
            : 'Unable to update the scholarship program. Please try again.';

    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="portal-back-row">
    <a
    href="<?= BASE_URL ?>/scholarship_coordinator/scholarship_programs.php"
    class="portal-back-link"
    >
    Back to Scholarship Programs
    </a>
</div>
<section class="form-card form-card-wide scholarship-program-card" data-portal-dialog-fragment>

    <h1 data-portal-dialog-page-only>Edit Scholarship Program</h1>

    <?php if ($error): ?>
        <p class="error-message" role="alert" tabindex="-1" data-portal-dialog-errors><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="scholarship-program-form"
        <?php if ($program['status'] === 'Active' && (int) $program['current_scholar_count'] > 0): ?>
            data-confirm-delete="<?= e('This program has ' . $program['current_scholar_count'] . ' approved scholarship applications for the active school year. Deactivating it closes the program to new applications. Existing records will remain available.') ?>"
            data-confirm-title="Deactivate scholarship program?"
            data-confirm-label="Deactivate"
            data-confirm-inactive-only
        <?php endif; ?>
    >
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <p class="muted"><span class="student-required" aria-hidden="true">*</span> Required fields</p>
        <label>
            <span><span class="student-required" aria-hidden="true">*</span> Program name</span>
            <input
                type="text"
                name="program_name"
                maxlength="100"
                required
                value="<?= e($values['program_name']) ?>"
            >
        </label>

        <label>
            Program Details
            <textarea name="description" rows="4" aria-describedby="program-details-help"><?= e($values['description']) ?></textarea>
            <small id="program-details-help">Include published eligibility, required documents, and screening steps for this program.</small>
        </label>

        <label>
            Planned scholar slots (optional)
            <input
                type="number"
                min="0"
                name="available_slots"
                value="<?= e($values['available_slots']) ?>"
            >
        </label>

        <label>
            Status
            <select name="status">
                <option value="Active" <?= $values['status'] === 'Active' ? 'selected' : '' ?>>
                    Active
                </option>
                <option value="Inactive" <?= $values['status'] === 'Inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
            </select>
        </label>

        <div class="scholarship-form-actions">
            <button type="submit" class="button button-primary">Save Changes</button>
            <a
                href="<?= BASE_URL ?>/scholarship_coordinator/scholarship_programs.php"
                class="button button-secondary" data-portal-dialog-page-only
            >
                Cancel
            </a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
