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

$personalFields = [
    'lrn' => ['Learner Reference Number (LRN)', 12],
    'first_name' => ['First Name', 100],
    'middle_name' => ['Middle Name', 100],
    'last_name' => ['Last Name', 100],
    'birth_date' => ['Date of Birth', 10],
    'birthplace' => ['Place of Birth', 150],
    'sex' => ['Sex', 17],
    'civil_status' => ['Civil Status', 40],
    'nationality' => ['Nationality', 80],
    'religion' => ['Religion', 100],
];
$registrationOptions = require __DIR__ . '/student_registration_options.php';
$profileOptions = $registrationOptions;
if (!empty($student['civil_status']) && !in_array($student['civil_status'], $profileOptions['civil_status'], true)) {
    $profileOptions['civil_status'][] = $student['civil_status'];
}
$customChoices = ['nationality', 'religion'];
$personalValues = [];
foreach ($personalFields as $field => $definition) {
    $personalValues[$field] = $student[$field] ?? '';
}

$familyFields = [
    'mother_name' => [$parents['mother_name'] ?? '', 150],
    'mother_occupation' => [$parents['mother_occupation'] ?? '', 150],
    'mother_address' => [$parents['mother_address'] ?? '', 500],
    'father_name' => [$parents['father_name'] ?? '', 150],
    'father_occupation' => [$parents['father_occupation'] ?? '', 150],
    'father_address' => [$parents['father_address'] ?? '', 500],
    'guardian_name' => [$guardian['full_name'] ?? '', 150],
    'guardian_relationship' => [$guardian['relationship'] ?? '', 60],
    'guardian_occupation' => [$guardian['occupation'] ?? '', 150],
    'guardian_address' => [$guardian['address'] ?? '', 500],
];
$familyValues = array_map(static fn (array $field): string => $field[0], $familyFields);
$isEditing = $canEdit && ($_GET['edit'] ?? '') === '1';

/* Handle profile update */
if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $isEditing = true;

    foreach ($personalFields as $field => [$label, $limit]) {
        $submitted = $_POST[$field] ?? $personalValues[$field];
        if (!is_string($submitted)) {
            $errors[] = "Enter a valid value for $label.";
            continue;
        }
        $personalValues[$field] = trim($submitted);
        if (mb_strlen($personalValues[$field]) > $limit) {
            $errors[] = "$label must contain at most $limit characters.";
        }
    }

    foreach ($profileOptions as $field => $options) {
        $choice = $_POST[$field . '_choice'] ?? null;
        if ($choice === null) {
            continue;
        }
        if (!is_string($choice) || ($choice !== '' && !in_array($choice, $options, true))) {
            $errors[] = 'Select a valid ' . strtolower($personalFields[$field][0]) . ' option.';
            continue;
        }
        if ($choice === 'Other' && in_array($field, $customChoices, true)) {
            $custom = $_POST[$field . '_other'] ?? '';
            $personalValues[$field] = is_string($custom) ? trim($custom) : '';
            if ($personalValues[$field] === '' || mb_strlen($personalValues[$field]) > $personalFields[$field][1]) {
                $errors[] = 'Enter a valid custom ' . $field . '.';
            }
        } else {
            $personalValues[$field] = $choice;
        }
    }

    foreach ($familyFields as $field => [$savedValue, $limit]) {
        $submitted = $_POST[$field] ?? $savedValue;
        if (!is_string($submitted) || mb_strlen(trim($submitted)) > $limit) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must contain at most $limit characters.";
            continue;
        }
        $familyValues[$field] = trim($submitted);
    }

    if ($personalValues['first_name'] === '' || $personalValues['last_name'] === '') {
        $errors[] = 'First name and last name are required.';
    }

    $lrn = $personalValues['lrn'];
    if (($lrn !== '' || !empty($student['lrn'])) && !preg_match('/^[0-9]{12}$/D', $lrn)) {
        $errors[] = 'LRN must contain exactly 12 digits.';
    } elseif ($lrn !== '' && $lrn !== $student['lrn']) {
        $lrnCheck = $pdo->prepare('SELECT student_id FROM students WHERE lrn = :lrn AND student_id <> :student_id LIMIT 1');
        $lrnCheck->execute(['lrn' => $lrn, 'student_id' => $studentId]);
        if ($lrnCheck->fetchColumn()) {
            $errors[] = 'That LRN is already registered to another student.';
        }
    }

    $birthDate = $personalValues['birth_date'];
    if ($birthDate !== '') {
        $date = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $birthDate)
            ? DateTime::createFromFormat('!Y-m-d', $birthDate)
            : false;
        if (!$date || $date->format('Y-m-d') !== $birthDate || $date > new DateTime('today')) {
            $errors[] = 'Enter a valid date of birth that is today or earlier.';
        }
    }

    if ($personalValues['sex'] !== '' && !in_array($personalValues['sex'], $profileOptions['sex'], true)) {
        $errors[] = 'Select a valid sex option.';
    }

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

    if ($familyValues['guardian_name'] === '' && ($guardian || $familyValues['guardian_relationship'] !== ''
        || $familyValues['guardian_occupation'] !== '' || $familyValues['guardian_address'] !== ''
        || $values['guardian_email'] !== '' || $values['guardian_contact_number'] !== '')) {
        $errors[] = 'Enter the guardian’s full name when saving guardian information.';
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

    /* Save the student profile. */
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

            $updateStudent = $pdo->prepare(
                'UPDATE students
                 SET lrn = :lrn,
                     first_name = :first_name,
                     middle_name = :middle_name,
                     last_name = :last_name,
                     birth_date = :birth_date,
                     birthplace = :birthplace,
                     sex = :sex,
                     civil_status = :civil_status,
                     nationality = :nationality,
                     religion = :religion,
                     contact_number = :contact_number,
                     current_address = :current_address,
                     permanent_address = :permanent_address
                 WHERE student_id = :student_id'
            );

            $updateStudent->execute(array_map(static fn (string $value): ?string => $value === '' ? null : $value, $personalValues) + [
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

            $parentDetails = [
                'mother_name' => ($familyValues['mother_name'] ?: null),
                'mother_occupation' => ($familyValues['mother_occupation'] ?: null),
                'mother_contact_number' => $values['mother_contact_number'] !== '' ? '+63' . $values['mother_contact_number'] : null,
                'mother_email' => ($values['mother_email'] ?: null),
                'mother_address' => ($familyValues['mother_address'] ?: null),
                'father_name' => ($familyValues['father_name'] ?: null),
                'father_occupation' => ($familyValues['father_occupation'] ?: null),
                'father_contact_number' => $values['father_contact_number'] !== '' ? '+63' . $values['father_contact_number'] : null,
                'father_email' => ($values['father_email'] ?: null),
                'father_address' => ($familyValues['father_address'] ?: null),
            ];
            if ($parents || array_filter($parentDetails)) {
                $saveParents = $pdo->prepare(
                    'INSERT INTO student_parent_information
                        (student_id, mother_name, mother_occupation, mother_contact_number, mother_email, mother_address,
                         father_name, father_occupation, father_contact_number, father_email, father_address)
                     VALUES (:student_id, :mother_name, :mother_occupation, :mother_contact_number, :mother_email, :mother_address,
                             :father_name, :father_occupation, :father_contact_number, :father_email, :father_address)
                     ON DUPLICATE KEY UPDATE
                        mother_name = VALUES(mother_name), mother_occupation = VALUES(mother_occupation),
                        mother_contact_number = VALUES(mother_contact_number), mother_email = VALUES(mother_email),
                        mother_address = VALUES(mother_address), father_name = VALUES(father_name),
                        father_occupation = VALUES(father_occupation), father_contact_number = VALUES(father_contact_number),
                        father_email = VALUES(father_email), father_address = VALUES(father_address)'
                );
                $saveParents->execute($parentDetails + ['student_id' => $studentId]);
            }

            if ($familyValues['guardian_name'] !== '') {
                $guardianDetails = [
                    'student_id' => $studentId,
                    'full_name' => $familyValues['guardian_name'],
                    'relationship' => $familyValues['guardian_relationship'] ?: null,
                    'occupation' => $familyValues['guardian_occupation'] ?: null,
                    'address' => $familyValues['guardian_address'] ?: null,
                    'email' => $values['guardian_email'] ?: null,
                    'contact_number' => $values['guardian_contact_number'] !== '' ? '+63' . $values['guardian_contact_number'] : null,
                ];
                // The student row is already locked by the profile update.
                $existingGuardian = $pdo->prepare('SELECT guardian_id FROM student_guardians WHERE student_id = :student_id AND is_primary = 1 ORDER BY guardian_id DESC LIMIT 1 FOR UPDATE');
                $existingGuardian->execute(['student_id' => $studentId]);
                $guardianId = $existingGuardian->fetchColumn();
                if ($guardianId) {
                    $saveGuardian = $pdo->prepare(
                        'UPDATE student_guardians SET full_name = :full_name, relationship = :relationship, occupation = :occupation,
                            address = :address, email = :email, contact_number = :contact_number
                         WHERE guardian_id = :guardian_id AND student_id = :student_id'
                    );
                    $guardianDetails['guardian_id'] = $guardianId;
                } else {
                    $saveGuardian = $pdo->prepare(
                        'INSERT INTO student_guardians
                            (student_id, full_name, relationship, occupation, address, email, contact_number, is_primary)
                         VALUES (:student_id, :full_name, :relationship, :occupation, :address, :email, :contact_number, 1)'
                    );
                }
                $saveGuardian->execute($guardianDetails);
            }

            $pdo->commit();

            $success = 'Student profile updated successfully.';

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
                ? ($canRecordEnrollmentGrade ? 'Update the student’s profile or record their grade level before they apply.' : 'Update the student’s personal and contact information.')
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

            <?php foreach ($personalFields as $field => [$label, $limit]): ?>
                <?php $value = $isEditing ? $personalValues[$field] : ($student[$field] ?? ''); ?>
                <label>
                    <?= e($label) ?>

                    <?php if (!$isEditing): ?>
                        <input type="text" value="<?= e($value !== '' ? $value : 'Not provided') ?>" disabled>
                    <?php elseif (isset($profileOptions[$field])): ?>
                        <?php
                        $hasCustomChoice = in_array($field, $customChoices, true);
                        $choice = $hasCustomChoice && $value !== '' && !in_array($value, $profileOptions[$field], true) ? 'Other' : $value;
                        ?>
                        <select name="<?= e($field) ?>_choice" <?= $hasCustomChoice ? 'data-profile-custom-choice' : '' ?>>
                            <option value="">Select <?= e(strtolower($label)) ?></option>
                            <?php foreach ($profileOptions[$field] as $option): ?>
                                <?php if ($option === '') continue; ?>
                                <option value="<?= e($option) ?>" <?= $choice === $option ? 'selected' : '' ?>><?= e($option === 'Other' ? 'Other (please specify)' : $option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($hasCustomChoice): ?>
                            <input type="text" name="<?= e($field) ?>_other" maxlength="<?= $limit ?>"
                                aria-label="Specify <?= e(strtolower($label)) ?>"
                                value="<?= e($choice === 'Other' && $value !== 'Other' ? $value : '') ?>"
                                <?= $choice !== 'Other' ? 'hidden disabled' : 'required' ?>>
                        <?php endif; ?>
                    <?php elseif ($field === 'birth_date'): ?>
                        <input type="date" name="birth_date" value="<?= e($value) ?>" max="<?= e(date('Y-m-d')) ?>">
                    <?php else: ?>
                        <input type="text" name="<?= e($field) ?>" value="<?= e($value) ?>" maxlength="<?= $limit ?>"
                            <?= in_array($field, ['first_name', 'last_name'], true) || ($field === 'lrn' && !empty($student['lrn'])) ? 'required' : '' ?>
                            <?php if ($field === 'lrn'): ?>
                                inputmode="numeric" pattern="[0-9]{12}" title="Enter exactly 12 digits."
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);"
                            <?php endif; ?>>
                    <?php endif; ?>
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
                    name="mother_name" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['mother_name'] : (($parents['mother_name'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="mother_occupation" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['mother_occupation'] : (($parents['mother_occupation'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="mother_address" maxlength="500"
                    value="<?= e($isEditing ? $familyValues['mother_address'] : (($parents['mother_address'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
                >
            </label>

            <!-- 4. Father's Information -->
            <h2>4. Father's Information</h2>

            <label>
                Father's Full Name

                <input
                    type="text"
                    name="father_name" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['father_name'] : (($parents['father_name'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="father_occupation" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['father_occupation'] : (($parents['father_occupation'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="father_address" maxlength="500"
                    value="<?= e($isEditing ? $familyValues['father_address'] : (($parents['father_address'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="guardian_name" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['guardian_name'] : (($guardian['full_name'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="guardian_relationship" maxlength="60"
                    value="<?= e($isEditing ? $familyValues['guardian_relationship'] : (($guardian['relationship'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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
                    name="guardian_occupation" maxlength="150"
                    value="<?= e($isEditing ? $familyValues['guardian_occupation'] : (($guardian['occupation'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
                >
            </label>

            <label>
                Address

                <input
                    type="text"
                    name="guardian_address" maxlength="500"
                    value="<?= e($isEditing ? $familyValues['guardian_address'] : (($guardian['address'] ?? '') ?: 'Not provided')) ?>"
                    <?= !$isEditing ? 'disabled' : '' ?>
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

<?php if ($isEditing): ?>
<script>
document.querySelectorAll('[data-profile-custom-choice]').forEach(function (select) {
    const custom = select.nextElementSibling;
    select.addEventListener('change', function () {
        const show = select.value === 'Other';
        custom.hidden = !show;
        custom.disabled = !show;
        custom.required = show;
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
