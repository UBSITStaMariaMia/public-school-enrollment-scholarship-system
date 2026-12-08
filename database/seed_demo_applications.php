<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/enrollment_documents.php';
require_once __DIR__ . '/../includes/portal_account_number.php';
require_once __DIR__ . '/../includes/grading_periods.php';

$examples = [
    'demo_approved_scholar' => ['Juan', 'Luna', 7, 'Approved', 'Approved', 'Arts'],
    'demo_enrolled' => ['Ana', 'Reyes', 7, 'Approved', 'Pending Review', 'Foreign Language'],
    'demo_pending' => ['Miguel', 'Santos', 7, 'Pending Review', 'For Screening', 'Journalism'],
    'demo_incomplete' => ['Sofia', 'Cruz', 7, 'Incomplete Requirements', null, null],
    'demo_no_application' => ['Gabriel', 'Ramos', 7, null, null, null],
    'demo_sports' => ['Elena', 'Garcia', 8, 'Approved', 'Approved', 'Sports'],
    'demo_foreign_language' => ['Marco', 'Rivera', 9, 'Approved', 'Approved', 'Foreign Language'],
    'demo_journalism' => ['Isabel', 'Flores', 10, 'Approved', 'Approved', 'Journalism'],
];

try {
    $pdo->beginTransaction();

    $yearId = (int) $pdo->query("SELECT school_year_id FROM school_years
        WHERE status = 'Active' ORDER BY school_year_id DESC LIMIT 1")->fetchColumn();
    $roleId = (int) $pdo->query("SELECT role_id FROM roles WHERE role_name = 'Student'")->fetchColumn();
    if (!$roleId || !$yearId) {
        throw new RuntimeException('The demo needs a Student role and an active school year.');
    }
    $sectionQuery = $pdo->prepare('SELECT gl.grade_level, sec.grade_level_id, sec.section_id
        FROM sections sec JOIN grade_levels gl ON gl.grade_level_id = sec.grade_level_id
        WHERE sec.school_year_id = :year AND gl.grade_level IN (7, 8, 9, 10)
        ORDER BY sec.section_name, sec.section_id');
    $sectionQuery->execute(['year' => $yearId]);
    $sections = [];
    foreach ($sectionQuery->fetchAll() as $section) {
        $sections[(int) $section['grade_level']] ??= $section;
    }

    $programs = $pdo->query("SELECT p.program_name, p.program_id FROM special_programs p
        WHERE p.status = 'Active'
        AND (p.available_slots IS NULL OR p.available_slots > (
            SELECT COUNT(*) FROM scholarship_applications a
            WHERE a.program_id = p.program_id AND a.application_status = 'Approved'
        ))")->fetchAll(PDO::FETCH_KEY_PAIR);

    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
    $credentials = [];
    $existingUser = $pdo->prepare('SELECT user_id, username, email, role_id, account_number FROM users WHERE username = :username OR email = :email');
    $insertUser = $pdo->prepare(
        'INSERT INTO users (role_id, username, email, password_hash, account_number, must_change_password)
         VALUES (:role, :username, :email, :hash, :number, 1)'
    );
    $demoAccount = static function (string $username, string $email, int $role) use ($pdo, $now, $existingUser, $insertUser, &$credentials): array {
        $existingUser->execute(['username' => $username, 'email' => $email]);
        $existing = $existingUser->fetchAll();
        if ($existing) {
            if (count($existing) !== 1 || $existing[0]['username'] !== $username
                || $existing[0]['email'] !== $email || (int) $existing[0]['role_id'] !== $role) {
                throw new RuntimeException('A demo identifier is already in use. No records were added.');
            }
            return $existing[0] + ['created' => false];
        }

        $number = issue_portal_account_number($pdo, $now);
        $temporaryPassword = bin2hex(random_bytes(8));
        $insertUser->execute([
            'role' => $role, 'username' => $username, 'email' => $email, 'number' => $number,
            'hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
        ]);
        $credentials[$username] = $temporaryPassword;
        return ['created' => true, 'user_id' => (int) $pdo->lastInsertId(), 'account_number' => $number];
    };

    $insertStudent = $pdo->prepare('INSERT INTO students
        (user_id, lrn, first_name, last_name, current_grade_level_id, current_section_id)
        VALUES (:user, :lrn, :first_name, :last_name, :grade, :section)');
    $insertEnrollment = $pdo->prepare("INSERT INTO enrollment_applications
        (student_id, school_year_id, lrn, enrollment_type, requested_grade_level_id, assigned_section_id, application_status, remarks, reviewed_at)
        VALUES (:student, :year, :lrn, :type, :grade, :section, :status, :remarks, :reviewed_at)");
    $insertDocument = $pdo->prepare('INSERT INTO enrollment_documents (application_id, document_type, verification_status, remarks)
        VALUES (:application, :type, :status, :remarks)');
    $insertScholarship = $pdo->prepare('INSERT INTO scholarship_applications
        (student_id, program_id, school_year_id, application_status, remarks, screening_date, screening_time, screening_venue,
         screening_attendance, reviewed_at)
        VALUES (:student, :program, :year, :status, :remarks, :screening_date, :screening_time, :screening_venue,
         :attendance, :reviewed_at)');

    $studentIds = [];
    $index = 0;
    $findStudent = $pdo->prepare('SELECT student_id FROM students WHERE user_id = :user AND lrn = :lrn');

    foreach ($examples as $username => [$firstName, $surname, $grade, $enrollment, $scholarship, $program]) {
        $email = $username . '@example.test';
        $lrn = '99000000000' . ++$index;
        $account = $demoAccount($username, $email, $roleId);
        if (!$account['created']) {
            $findStudent->execute(['user' => $account['user_id'], 'lrn' => $lrn]);
            $studentIds[$username] = (int) $findStudent->fetchColumn();
            if (!$studentIds[$username]) {
                throw new RuntimeException('An existing demo account does not match its student profile.');
            }
            continue;
        }
        if (!isset($sections[$grade]) || ($program !== null && !isset($programs[$program]))) {
            throw new RuntimeException("Missing section or available program for $username.");
        }
        $gradeId = (int) $sections[$grade]['grade_level_id'];
        $sectionId = (int) $sections[$grade]['section_id'];
        $type = $grade === 7 ? 'Incoming Grade 7' : 'Transferee';

        $enrolled = $enrollment === 'Approved';
        $insertStudent->execute([
            'user' => $account['user_id'], 'lrn' => $lrn, 'first_name' => $firstName, 'last_name' => $surname,
            'grade' => $enrolled ? $gradeId : null, 'section' => $enrolled ? $sectionId : null,
        ]);
        $studentId = (int) $pdo->lastInsertId();
        $studentIds[$username] = $studentId;

        if ($enrollment !== null) {
            $missingDocument = $enrollment === 'Incomplete Requirements';
            $insertEnrollment->execute([
                'student' => $studentId, 'year' => $yearId, 'lrn' => $lrn, 'type' => $type, 'grade' => $gradeId,
                'section' => $enrolled ? $sectionId : null, 'status' => $enrollment,
                'remarks' => $missingDocument ? 'Demo: Please submit your School Form 9 (report card).' : null,
                'reviewed_at' => $enrollment === 'Pending Review' ? null : $now->format('Y-m-d H:i:s'),
            ]);
            $applicationId = (int) $pdo->lastInsertId();
            foreach (array_keys(enrollment_document_options_for($type)) as $type) {
                $missing = $missingDocument && $type === 'Old School Card (before moving up)';
                $insertDocument->execute([
                    'application' => $applicationId, 'type' => $type,
                    'status' => $missing ? 'Not Submitted' : ($enrolled || $missingDocument ? 'Accepted' : 'Not Submitted'),
                    'remarks' => $missing ? 'Demo: Report card still required.' : null,
                ]);
            }
        }

        if ($scholarship !== null) {
            $screening = $scholarship === 'For Screening';
            $approved = $scholarship === 'Approved';
            $insertScholarship->execute([
                'student' => $studentId, 'program' => $programs[$program],
                'year' => $yearId, 'status' => $scholarship,
                'remarks' => $approved ? 'Demo: Application approved after screening.' : null,
                'screening_date' => $screening ? $now->modify('+7 days')->format('Y-m-d') : ($approved ? $now->format('Y-m-d') : null),
                'screening_time' => $screening || $approved ? '09:00:00' : null,
                'screening_venue' => $screening || $approved ? 'Main Building' : null,
                'attendance' => $approved ? 'Present' : 'Pending',
                'reviewed_at' => $scholarship === 'Pending Review' ? null : $now->format('Y-m-d H:i:s'),
            ]);
        }
    }

    $teacherRole = (int) $pdo->query("SELECT role_id FROM roles WHERE role_name = 'Teacher'")->fetchColumn();
    if (!$teacherRole) {
        throw new RuntimeException('The demo needs a Teacher role.');
    }
    $teacher = $demoAccount('ramos_e', 'elena.ramos@demo.example.test', $teacherRole);
    $teacherId = (int) $teacher['user_id'];
    if ($teacher['created']) {
        $profile = $pdo->prepare(
            "INSERT INTO staff_profiles (user_id, employee_id, first_name, last_name, position_title)
             VALUES (:user, :employee_id, 'Elena', 'Ramos', 'Teacher')"
        );
        $profile->execute(['user' => $teacherId, 'employee_id' => $teacher['account_number']]);
    }

    $assignTeacher = $pdo->prepare(
        'INSERT INTO teacher_section_assignments (teacher_user_id, section_id, school_year_id)
         SELECT :teacher, section_id, school_year_id FROM sections
         WHERE school_year_id = :year AND section_name IN ("Camia", "Kamagong")
         ON DUPLICATE KEY UPDATE assignment_id = teacher_section_assignments.assignment_id'
    );
    $assignTeacher->execute(['teacher' => $teacherId, 'year' => $yearId]);

    $seedSubjects = $pdo->prepare(
        "INSERT INTO student_subject_enrollments (student_id, subject_id, school_year_id, enrollment_status, auto_assigned)
         SELECT ea.student_id, sub.subject_id, ea.school_year_id, 'Enrolled', 1
         FROM enrollment_applications ea
         JOIN sections sec ON sec.section_id = ea.assigned_section_id AND sec.school_year_id = ea.school_year_id
         JOIN subjects sub ON sub.grade_level_id = sec.grade_level_id AND sub.is_core = 1
         WHERE ea.student_id = :student AND ea.school_year_id = :year AND ea.application_status = 'Approved'
         ON DUPLICATE KEY UPDATE auto_assigned = student_subject_enrollments.auto_assigned"
    );
    foreach ($studentIds as $studentId) {
        $seedSubjects->execute(['student' => $studentId, 'year' => $yearId]);
    }

    $grades = [
        'AP7' => [92, 93], 'ENG7' => [91, 93], 'ESP7' => [94, 95], 'FIL7' => [90, 92],
        'MAPEH7' => [92, 96], 'MATH7' => [87, 89], 'SCI7' => [90, 91], 'TLE7' => [93, 94],
    ];
    $yearQuery = $pdo->prepare('SELECT school_year FROM school_years WHERE school_year_id = :year');
    $yearQuery->execute(['year' => $yearId]);
    $schoolYear = $yearQuery->fetchColumn();
    $periods = school_grading_periods($schoolYear);
    $juanId = $studentIds['demo_approved_scholar'];
    $subjectIds = $pdo->query('SELECT subject_code, subject_id FROM subjects')->fetchAll(PDO::FETCH_KEY_PAIR);
    if (array_diff_key($grades, $subjectIds)) {
        throw new RuntimeException('Apply the junior high subject migration before seeding demo data.');
    }

    $insertGrade = $pdo->prepare(
        "INSERT INTO academic_records (student_id, subject_id, school_year_id, grading_period, grade, remarks)
         SELECT :student, :subject, :year, :period, :grade, 'Demo data for Juan Luna'
         WHERE NOT EXISTS (
             SELECT 1 FROM academic_records WHERE student_id = :existing_student
             AND subject_id = :existing_subject AND school_year_id = :existing_year AND grading_period = :existing_period
         )"
    );
    foreach ($grades as $subjectCode => $marks) {
        foreach ($marks as $index => $grade) {
            $scope = ['student' => $juanId, 'subject' => $subjectIds[$subjectCode], 'year' => $yearId, 'period' => $periods[$index]];
            $insertGrade->execute($scope + array_combine(['existing_student', 'existing_subject', 'existing_year', 'existing_period'], $scope) + ['grade' => $grade]);
        }
    }

    $insertMapeh = $pdo->prepare(
        'INSERT INTO mapeh_component_grades (student_id, subject_id, school_year_id, grading_period, component, grade)
         VALUES (:student, :subject, :year, :period, :component, :grade)
         ON DUPLICATE KEY UPDATE grade = mapeh_component_grades.grade'
    );
    foreach (['music_arts' => 91, 'pe_health' => 92] as $component => $grade) {
        $insertMapeh->execute([
            'student' => $juanId, 'subject' => $subjectIds['MAPEH7'], 'year' => $yearId,
            'period' => $periods[0], 'component' => $component, 'grade' => $grade,
        ]);
    }

    $insertAttendance = $pdo->prepare(
        "INSERT INTO attendance_records (student_id, subject_id, attendance_date, attendance_status, recorded_by)
         SELECT :student, :subject, :date, 'Present', :teacher
         WHERE NOT EXISTS (SELECT 1 FROM attendance_records
                           WHERE student_id = :existing_student AND subject_id = :existing_subject AND attendance_date = :existing_date)"
    );
    $attendanceDate = $schoolYear === '2026-2027' ? '2026-12-06' : $now->format('Y-m-d');
    foreach ([$juanId, $studentIds['demo_enrolled']] as $studentId) {
        $insertAttendance->execute([
            'student' => $studentId, 'subject' => $subjectIds['AP7'], 'date' => $attendanceDate, 'teacher' => $teacherId,
            'existing_student' => $studentId, 'existing_subject' => $subjectIds['AP7'], 'existing_date' => $attendanceDate,
        ]);
    }

    $pdo->commit();
    echo 'Demo data ready. Created ', count($credentials), ' account(s).', PHP_EOL;
    foreach ($credentials as $username => $password) {
        echo $username, ' temporary password: ', $password, PHP_EOL;
    }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Demo seed failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}