<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/registered_enrollment_grade.php';

$canEdit = $registrarProfile ?? false;
require_role($canEdit ? 'School Registrar' : 'Student');

if (!$canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit('Student profiles are read-only in the Student portal.');
}

$studentId = $canEdit
    ? filter_var($_GET['student_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : null;
$recordFilters = array_filter(array_intersect_key($_GET, array_flip(['q', 'grade', 'section', 'page'])), 'is_string');
$recordQuery = http_build_query(['student_id' => $studentId] + $recordFilters);
$fromCorrection = $canEdit ? filter_var($_GET['from_correction'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
$profilePath = $canEdit ? '/registrar/student_profile.php?' . $recordQuery : '/student/profile.php';
$backPath = $canEdit ? '/registrar/student_records.php?' . $recordQuery : '/student/settings.php';
if ($fromCorrection) {
    $profilePath .= '&from_correction=' . $fromCorrection;
    $backPath = '/registrar/profile_corrections.php?id=' . $fromCorrection;
}
$profileCriteria = $canEdit ? 's.student_id' : 's.user_id';
$profileKey = $canEdit ? $studentId : (int) current_user()['user_id'];
$errors = [];
$success = '';

/* Get student information */
$studentQuery = $pdo->prepare(
    'SELECT s.*, u.email, u.account_number
     FROM students s
     INNER JOIN users u ON u.user_id = s.user_id
     WHERE ' . $profileCriteria . ' = :profile_key
     LIMIT 1'
);

$studentQuery->execute(['profile_key' => $profileKey]);
$student = $studentQuery->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student profile not found.');
}

$studentId = (int) $student['student_id'];
$userId = (int) $student['user_id'];
$gradeYear = $canEdit && empty($student['archived_at']) ? active_enrollment_school_year($pdo) : null;
$gradeYearId = (int) ($gradeYear['school_year_id'] ?? 0);
$canRecordEnrollmentGrade = $gradeYearId && !enrollment_application_exists($pdo, $studentId, $gradeYearId);
$registrationGrades = $canRecordEnrollmentGrade ? junior_high_enrollment_grades($pdo) : [];
$savedEnrollmentGrade = $canRecordEnrollmentGrade ? registered_enrollment_grade($pdo, $studentId, $gradeYearId) : null;
$profileEnrollmentGrade = $savedEnrollmentGrade;

/* Get parent information */
$parentQuery = $pdo->prepare(
    'SELECT *
     FROM student_parent_information
     WHERE student_id = :student_id
     LIMIT 1'
);

$parentQuery->execute(['student_id' => $studentId]);
$parents = $parentQuery->fetch() ?: [];

/* Get primary guardian information */
$guardianQuery = $pdo->prepare(
    'SELECT *
     FROM student_guardians
     WHERE student_id = :student_id
       AND is_primary = 1
     ORDER BY guardian_id DESC
     LIMIT 1'
);

$guardianQuery->execute(['student_id' => $studentId]);
$guardian = $guardianQuery->fetch() ?: [];

/* Convert Philippine phone numbers to 10-digit format */
function phone_digits_for_display($phone): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);

    if (strlen($digits) === 12 && str_starts_with($digits, '63')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }

    return $digits;
}

/* Prepare editable contact information */
$values = [
    'email' => $student['email'] ?? '',
    'contact_number' => phone_digits_for_display($student['contact_number'] ?? ''),
    'current_address' => $student['current_address'] ?? '',
    'permanent_address' => $student['permanent_address'] ?? '',

    'mother_email' => $parents['mother_email'] ?? '',
    'mother_contact_number' => phone_digits_for_display($parents['mother_contact_number'] ?? ''),

    'father_email' => $parents['father_email'] ?? '',
    'father_contact_number' => phone_digits_for_display($parents['father_contact_number'] ?? ''),

    'guardian_email' => $guardian['email'] ?? '',
    'guardian_contact_number' => phone_digits_for_display($guardian['contact_number'] ?? '')
];

$isEditing = $canEdit && ($_GET['edit'] ?? '') === '1';

/* Handle profile update */
if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $isEditing = true;

    $emailFields = [
        'email' => 'Student',
        'mother_email' => 'Mother',
        'father_email' => 'Father',
        'guardian_email' => 'Guardian'
    ];

    $phoneFields = [
        'contact_number' => 'Student',
        'mother_contact_number' => 'Mother',
        'father_contact_number' => 'Father',
        'guardian_contact_number' => 'Guardian'
    ];

    foreach ($emailFields as $field => $person) {
        $values[$field] = trim($_POST[$field] ?? '');
    }

    foreach ($phoneFields as $field => $person) {
        $values[$field] = trim($_POST[$field] ?? '');
    }

    foreach (['current_address', 'permanent_address'] as $field) {
        $address = $_POST[$field] ?? $values[$field];
        if (!is_string($address) || mb_strlen(trim($address)) > 500) {
            $errors[] = 'Each address can contain up to 500 characters.';
        } else {
            $values[$field] = trim($address);
        }
    }

    /* CSRF validation */
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($canRecordEnrollmentGrade && isset($_POST['enrollment_grade_id']) && $_POST['enrollment_grade_id'] !== '') {
        $profileEnrollmentGrade = filter_var($_POST['enrollment_grade_id'], FILTER_VALIDATE_INT) ?: null;
        if (($_POST['enrollment_grade_year'] ?? '') !== (string) $gradeYearId || !isset($registrationGrades[$profileEnrollmentGrade])) {
            $errors[] = 'Select a grade level for the active school year.';
        }
    }

    /* Validate student and family email addresses. */
    foreach ($emailFields as $field => $person) {

        $email = $values[$field];

        /* Student email is required; family emails are optional. */
        if ($field === 'email' && $email === '') {
            $errors[] = 'Student email address is required.';
            continue;
        }

        if ($email === '') {
            continue;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = $person . ' email address is invalid.';
        } elseif (strlen($email) > 150) {
            $errors[] = $person . ' email address must not exceed 150 characters.';
        }
    }

    /* Validate all four Philippine phone numbers */
    foreach ($phoneFields as $field => $person) {

        if (
            $values[$field] !== '' &&
            !preg_match('/^9[0-9]{9}$/', $values[$field])
        ) {
            $errors[] = $person . ' phone number must contain exactly 10 digits after +63.';
        }
    }

    /* Check duplicate student login email */
    if (!$errors) {

        $emailCheck = $pdo->prepare(
            'SELECT COUNT(*)
             FROM users
             WHERE email = :email
               AND user_id <> :user_id'
        );

        $emailCheck->execute([
            'email' => $values['email'],
            'user_id' => $userId
        ]);

        if ((int) $emailCheck->fetchColumn() > 0) {
            $errors[] = 'That student email address is already being used by another account.';
        }
    }

    /* Save contact information */
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            /* Update student email */
            $updateUser = $pdo->prepare(
                'UPDATE users
                 SET email = :email
                 WHERE user_id = :user_id'
            );

            $updateUser->execute([
                'email' => $values['email'],
                'user_id' => $userId
            ]);

            /* Update student phone number */
            $updateStudent = $pdo->prepare(
                'UPDATE students
                 SET contact_number = :contact_number,
                     current_address = :current_address,
                     permanent_address = :permanent_address
                 WHERE student_id = :student_id'
            );

            $updateStudent->execute([
                'contact_number' => $values['contact_number'] !== ''
                    ? '+63' . $values['contact_number']
                    : null,
                'current_address' => $values['current_address'] !== '' ? $values['current_address'] : null,
                'permanent_address' => $values['permanent_address'] !== '' ? $values['permanent_address'] : null,
                'student_id' => $studentId
            ]);

            if ($profileEnrollmentGrade !== null && $profileEnrollmentGrade !== $savedEnrollmentGrade) {
                if ((int) (active_enrollment_school_year($pdo)['school_year_id'] ?? 0) !== $gradeYearId
                    || enrollment_application_exists($pdo, $studentId, $gradeYearId)) {
                    throw new RuntimeException('The enrollment application or active school year changed. Reload the profile before saving the grade.');
                }
                save_registered_enrollment_grade($pdo, $studentId, $gradeYearId, $profileEnrollmentGrade);
            }

            /* Update mother's email and phone number */
            if (!empty($parents)) {

                $updateMother = $pdo->prepare(
                    'UPDATE student_parent_information
                     SET mother_email = :email,
                         mother_contact_number = :contact_number
                     WHERE student_id = :student_id'
                );

                $updateMother->execute([
                    'email' => $values['mother_email'] !== ''
                        ? $values['mother_email']
                        : null,
                    'contact_number' => $values['mother_contact_number'] !== ''
                        ? '+63' . $values['mother_contact_number']
                        : null,
                    'student_id' => $studentId
                ]);

                /* Update father's email and phone number */
                $updateFather = $pdo->prepare(
                    'UPDATE student_parent_information
                     SET father_email = :email,
                         father_contact_number = :contact_number
                     WHERE student_id = :student_id'
                );

                $updateFather->execute([
                    'email' => $values['father_email'] !== ''
                        ? $values['father_email']
                        : null,
                    'contact_number' => $values['father_contact_number'] !== ''
                        ? '+63' . $values['father_contact_number']
                        : null,
                    'student_id' => $studentId
                ]);
            }

            /* Update guardian email and phone number */
            if (!empty($guardian) && !empty($guardian['guardian_id'])) {

                $updateGuardian = $pdo->prepare(
                    'UPDATE student_guardians
                     SET email = :email,
                         contact_number = :contact_number
                     WHERE guardian_id = :guardian_id
                       AND student_id = :student_id'
                );

                $updateGuardian->execute([
                    'email' => $values['guardian_email'] !== ''
                        ? $values['guardian_email']
                        : null,
                    'contact_number' => $values['guardian_contact_number'] !== ''
                        ? '+63' . $values['guardian_contact_number']
                        : null,
                    'guardian_id' => $guardian['guardian_id'],
                    'student_id' => $studentId
                ]);
            }

            $pdo->commit();

            $success = $profileEnrollmentGrade !== $savedEnrollmentGrade
                ? 'Student profile updated successfully.'
                : 'Student contact information updated successfully.';

            /* Refresh student information */
            $studentQuery->execute(['profile_key' => $profileKey]);
            $student = $studentQuery->fetch();

            $parentQuery->execute(['student_id' => $studentId]);
            $parents = $parentQuery->fetch() ?: [];

            $guardianQuery->execute(['student_id' => $studentId]);
            $guardian = $guardianQuery->fetch() ?: [];

            /* Refresh editable values */
            $values = [
                'email' => $student['email'] ?? '',
                'contact_number' => phone_digits_for_display($student['contact_number'] ?? ''),
                'current_address' => $student['current_address'] ?? '',
                'permanent_address' => $student['permanent_address'] ?? '',

                'mother_email' => $parents['mother_email'] ?? '',
                'mother_contact_number' => phone_digits_for_display($parents['mother_contact_number'] ?? ''),

                'father_email' => $parents['father_email'] ?? '',
                'father_contact_number' => phone_digits_for_display($parents['father_contact_number'] ?? ''),

                'guardian_email' => $guardian['email'] ?? '',
                'guardian_contact_number' => phone_digits_for_display($guardian['contact_number'] ?? '')
            ];

            $isEditing = false;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (get_class($exception) === RuntimeException::class) {
                $errors[] = $exception->getMessage();
            } else {
                error_log('Student profile update error: ' . $exception->getMessage());
                $errors[] = 'The student profile could not be saved. Please try again.';
            }
        }
    }
}

/* Student personal information */
$personalInformation = [
    'Learner Reference Number (LRN)' => $student['lrn'] ?? '',
    'First Name' => $student['first_name'] ?? '',
    'Middle Name' => $student['middle_name'] ?? '',
    'Last Name' => $student['last_name'] ?? '',
    'Date of Birth' => $student['birth_date'] ?? '',
    'Place of Birth' => $student['birthplace'] ?? '',
    'Sex' => $student['sex'] ?? '',
    'Civil Status' => $student['civil_status'] ?? '',
    'Nationality' => $student['nationality'] ?? '',
    'Religion' => $student['religion'] ?? ''
];

$pageTitle = $canEdit ? 'Student Profile' : 'My Profile';
require_once __DIR__ . '/header.php';
?>

<div class="student-account-shell">
    <div class="portal-back-row">
        <a class="portal-back-link" href="<?= BASE_URL . e($backPath) ?>"><?= $fromCorrection ? 'Back to Correction Request' : ($canEdit ? 'Back to Student Record' : 'Back to Settings') ?></a>
    </div>
    <section class="form-card form-card-wide <?= $isEditing ? 'profile-editing' : ($canEdit ? '' : 'student-profile-readonly') ?>">


        <h1><?= e($pageTitle) ?></h1>

        <?php if ($student['account_number'] !== null): ?>
            <p class="muted">Student Number <strong><?= e($student['account_number']) ?></strong></p>
        <?php endif; ?>

        <p class="muted">
            <?= $canEdit
                ? ($canRecordEnrollmentGrade ? 'Update contact information or confirm the student’s grade before they apply.' : 'You can update addresses and contact information on this profile.')
                : 'Send a request to the registrar to correct your profile.' ?>
        </p>
        <?php if (!$canEdit): ?>
            <div class="form-actions">
                <a class="button button-outline" href="<?= BASE_URL ?>/student/profile_corrections.php">Profile Correction Requests</a>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $message): ?>
            <div class="alert alert-error">
                <?= e($message) ?>
            </div>
        <?php endforeach; ?>

        <form method="post" class="form-grid"<?= !$isEditing ? ' data-live-region="Student profile"' : '' ?>>

            <?php if ($isEditing): ?>
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >
            <?php endif; ?>

            <?php if ($canRecordEnrollmentGrade): ?>
                <h2>Enrollment Grade</h2>
                <label>
                    Grade Level to Enroll · <?= e($gradeYear['school_year']) ?>
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="enrollment_grade_year" value="<?= $gradeYearId ?>">
                        <select name="enrollment_grade_id">
                            <option value="">Select grade level</option>
                            <?php foreach ($registrationGrades as $grade): ?>
                                <option value="<?= (int) $grade['grade_level_id'] ?>" <?= $profileEnrollmentGrade === (int) $grade['grade_level_id'] ? 'selected' : '' ?>>Grade <?= e($grade['grade_level']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" value="<?= isset($registrationGrades[$profileEnrollmentGrade]) ? 'Grade ' . e($registrationGrades[$profileEnrollmentGrade]['grade_level']) : 'Not recorded' ?>" readonly>
                    <?php endif; ?>
                </label>
            <?php endif; ?>

            <!-- 1. Student Personal Information -->
            <h2>1. Student Personal Information</h2>

            <?php foreach ($personalInformation as $label => $value): ?>
                <label>
                    <?= e($label) ?>

                    <input
                        type="text"
                        value="<?= e($value !== '' ? $value : 'Not provided') ?>"
                        disabled
                    >
                </label>
            <?php endforeach; ?>

            <!-- 2. Student Contact Information -->
            <h2>2. Contact Information</h2>

            <label>
                Email Address

                <input
                    type="email"
                    name="email"
                    maxlength="150"
                    placeholder="example@gmail.com"
                    value="<?= e($values['email']) ?>"
                    <?= !$isEditing ? 'disabled' : 'required' ?>
                >
            </label>

            <label>
                Phone Number

                <div class="phone-input-wrapper" style="display: flex; align-items: center; flex-wrap: nowrap; width: 100%; min-height: 45px; box-sizing: border-box; padding: 0 12px; border: 1px solid #ced4da; border-radius: 8px;">
                    <span class="phone-prefix" style="flex: 0 0 auto; white-space: nowrap; padding-right: 12px;">+63</span>
                    <span class="phone-divider" aria-hidden="true" style="flex: 0 0 1px; height: 22px; background: #ced4da; margin-right: 12px;"></span>

                    <input
                        type="tel"
                        style="flex: 1 1 auto; min-width: 0; width: 100%; box-sizing: border-box; border: 0; outline: 0; box-shadow: none; background: transparent; padding: 12px 0; margin: 0;"
                        name="contact_number"
                        inputmode="numeric"
                        pattern="9[0-9]{9}"
                        minlength="10"
                        maxlength="10"
                        placeholder="9123456789"
                        value="<?= e($values['contact_number']) ?>"
                        <?= !$isEditing ? 'disabled' : '' ?>
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                    >
                </div>
            </label>

            <label for="profile-current-address">Current Address</label>
            <textarea id="profile-current-address" name="current_address" rows="2" maxlength="500" <?= !$isEditing ? 'disabled' : '' ?>><?= e($values['current_address']) ?></textarea>
            <label for="profile-permanent-address">Permanent Address</label>
            <textarea id="profile-permanent-address" name="permanent_address" rows="2" maxlength="500" <?= !$isEditing ? 'disabled' : '' ?>><?= e($values['permanent_address']) ?></textarea>

            <!-- 3. Mother's Information -->
            <h2>3. Mother's Information</h2>

            <label>
                Mother's Full Name

                <input
                    type="text"
                    value="<?= e(($parents['mother_name'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Contact Number

                <div class="phone-input-wrapper" style="display: flex; align-items: center; flex-wrap: nowrap; width: 100%; min-height: 45px; box-sizing: border-box; padding: 0 12px; border: 1px solid #ced4da; border-radius: 8px;">
                    <span class="phone-prefix" style="flex: 0 0 auto; white-space: nowrap; padding-right: 12px;">+63</span>
                    <span class="phone-divider" aria-hidden="true" style="flex: 0 0 1px; height: 22px; background: #ced4da; margin-right: 12px;"></span>

                    <input
                        type="tel"
                        style="flex: 1 1 auto; min-width: 0; width: 100%; box-sizing: border-box; border: 0; outline: 0; box-shadow: none; background: transparent; padding: 12px 0; margin: 0;"
                        name="mother_contact_number"
                        inputmode="numeric"
                        pattern="9[0-9]{9}"
                        minlength="10"
                        maxlength="10"
                        placeholder="9123456789"
                        value="<?= e($values['mother_contact_number']) ?>"
                        <?= !$isEditing ? 'disabled' : '' ?>
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                    >
                </div>
            </label>

            <label>
                Occupation

                <input
                    type="text"
                    value="<?= e(($parents['mother_occupation'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Email Address

                <input
                    type="email"
                    name="mother_email"
                    maxlength="150"
                    placeholder="example@gmail.com"
                    value="<?= e($values['mother_email']) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
                >
            </label>

            <label>
                Address

                <input
                    type="text"
                    value="<?= e(($parents['mother_address'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <!-- 4. Father's Information -->
            <h2>4. Father's Information</h2>

            <label>
                Father's Full Name

                <input
                    type="text"
                    value="<?= e(($parents['father_name'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Contact Number

                <div class="phone-input-wrapper" style="display: flex; align-items: center; flex-wrap: nowrap; width: 100%; min-height: 45px; box-sizing: border-box; padding: 0 12px; border: 1px solid #ced4da; border-radius: 8px;">
                    <span class="phone-prefix" style="flex: 0 0 auto; white-space: nowrap; padding-right: 12px;">+63</span>
                    <span class="phone-divider" aria-hidden="true" style="flex: 0 0 1px; height: 22px; background: #ced4da; margin-right: 12px;"></span>

                    <input
                        type="tel"
                        style="flex: 1 1 auto; min-width: 0; width: 100%; box-sizing: border-box; border: 0; outline: 0; box-shadow: none; background: transparent; padding: 12px 0; margin: 0;"
                        name="father_contact_number"
                        inputmode="numeric"
                        pattern="9[0-9]{9}"
                        minlength="10"
                        maxlength="10"
                        placeholder="9123456789"
                        value="<?= e($values['father_contact_number']) ?>"
                        <?= !$isEditing ? 'disabled' : '' ?>
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                    >
                </div>
            </label>

            <label>
                Occupation

                <input
                    type="text"
                    value="<?= e(($parents['father_occupation'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Email Address

                <input
                    type="email"
                    name="father_email"
                    maxlength="150"
                    placeholder="example@gmail.com"
                    value="<?= e($values['father_email']) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
                >
            </label>

            <label>
                Address

                <input
                    type="text"
                    value="<?= e(($parents['father_address'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <!-- 5. Additional Guardian Information -->
            <h2>5. Additional Guardian Information</h2>

            <p class="muted">
                This section displays the additional guardian information
                provided during student enrollment.
            </p>

            <label>
                Guardian's Full Name

                <input
                    type="text"
                    value="<?= e(($guardian['full_name'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Contact Number

                <div class="phone-input-wrapper" style="display: flex; align-items: center; flex-wrap: nowrap; width: 100%; min-height: 45px; box-sizing: border-box; padding: 0 12px; border: 1px solid #ced4da; border-radius: 8px;">
                    <span class="phone-prefix" style="flex: 0 0 auto; white-space: nowrap; padding-right: 12px;">+63</span>
                    <span class="phone-divider" aria-hidden="true" style="flex: 0 0 1px; height: 22px; background: #ced4da; margin-right: 12px;"></span>

                    <input
                        type="tel"
                        style="flex: 1 1 auto; min-width: 0; width: 100%; box-sizing: border-box; border: 0; outline: 0; box-shadow: none; background: transparent; padding: 12px 0; margin: 0;"
                        name="guardian_contact_number"
                        inputmode="numeric"
                        pattern="9[0-9]{9}"
                        minlength="10"
                        maxlength="10"
                        placeholder="9123456789"
                        value="<?= e($values['guardian_contact_number']) ?>"
                        <?= !$isEditing ? 'disabled' : '' ?>
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                    >
                </div>
            </label>

            <label>
                Relationship to Student

                <input
                    type="text"
                    value="<?= e(($guardian['relationship'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Email Address

                <input
                    type="email"
                    name="guardian_email"
                    maxlength="150"
                    placeholder="example@gmail.com"
                    value="<?= e($values['guardian_email']) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
                >
            </label>

            <label>
                Occupation

                <input
                    type="text"
                    value="<?= e(($guardian['occupation'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <label>
                Address

                <input
                    type="text"
                    value="<?= e(($guardian['address'] ?? '') ?: 'Not provided') ?>"
                    disabled
                >
            </label>

            <!-- Profile actions -->
            <div class="form-actions student-profile-actions">

                <?php if ($isEditing): ?>

                    <button
                        class="button button-primary"
                        type="submit"
                    >
                        Save Changes
                    </button>

                    <a
                        href="<?= BASE_URL . e($profilePath) ?>"
                        class="button button-secondary"
                    >
                        Cancel
                    </a>

                <?php elseif ($canEdit): ?>

                    <a
                        href="<?= BASE_URL . e($profilePath . '&edit=1') ?>"
                        class="button button-outline portal-record-action"
                    >
                        Edit Profile
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
