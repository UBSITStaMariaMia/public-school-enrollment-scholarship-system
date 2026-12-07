<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/teacher_roster.php';
header('Cache-Control: private, no-store');
header('X-Frame-Options: SAMEORIGIN');
require_role('Teacher');

$sectionId = filter_var($_GET['section'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if (!$sectionId) {
    http_response_code(404);
    exit('Class roster not found.');
}

$rosterSql = teacher_roster_membership_sql();
$query = $pdo->prepare(
    "SELECT sec.section_name, g.grade_level, sy.school_year,
            st.student_id, st.lrn, st.first_name, st.middle_name, st.last_name,
            st.sex, st.contact_number, sg.full_name AS guardian_name,
            COALESCE(ea.application_status, 'Enrolled') AS enrollment_status
     FROM teacher_section_assignments tsa
     INNER JOIN sections sec ON sec.section_id = tsa.section_id AND sec.school_year_id = tsa.school_year_id
     INNER JOIN grade_levels g ON g.grade_level_id = sec.grade_level_id
     INNER JOIN school_years sy ON sy.school_year_id = sec.school_year_id AND sy.status = 'Active'
     LEFT JOIN ($rosterSql) roster ON roster.section_id = sec.section_id AND roster.school_year_id = sy.school_year_id
     LEFT JOIN students st ON st.student_id = roster.student_id
     LEFT JOIN enrollment_applications ea ON ea.student_id = st.student_id AND ea.school_year_id = sy.school_year_id
     LEFT JOIN student_guardians sg ON sg.guardian_id = (
         SELECT primary_guardian.guardian_id
         FROM student_guardians primary_guardian
         WHERE primary_guardian.student_id = st.student_id AND primary_guardian.is_primary = 1
         ORDER BY primary_guardian.guardian_id DESC
         LIMIT 1
     )
     WHERE tsa.teacher_user_id = :teacher_id AND tsa.section_id = :section_id
     ORDER BY st.last_name, st.first_name, st.middle_name, st.student_id"
);
$query->execute(['teacher_id' => current_user()['user_id'], 'section_id' => $sectionId]);
$students = $query->fetchAll();
if (!$students) {
    http_response_code(404);
    exit('Class roster not found.');
}

$section = $students[0];
if ($section['student_id'] === null) {
    $students = [];
}
$asOfDate = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$formalLandscape = true;
$embedded = ($_GET['embedded'] ?? '') === '1';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Class Roster | <?= e($section['section_name']) ?></title>
    <?php require __DIR__ . '/../includes/formal_report_styles.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/teacher_roster.css?v=2">
</head>
<body class="teacher-roster-document<?= $embedded ? ' teacher-roster-embedded' : '' ?>">
    <?php if (!$embedded): ?>
        <nav class="report-actions" aria-label="Document actions">
            <a class="portal-back-link" href="<?= BASE_URL ?>/teacher/my_sections.php">Back to assigned sections</a>
            <button type="button" class="report-export-icon" onclick="window.print()" aria-label="Print class roster" title="Print class roster">
                <?php require __DIR__ . '/../includes/print_icon.php'; ?>
            </button>
        </nav>
    <?php endif; ?>
    <main class="report-page" data-live-region="Class roster">
        <header class="report-header">
            <h1 class="school-name">Baguio City National High School</h1>
        </header>
        <h2 class="report-title">Class Roster</h2>
        <dl class="teacher-roster-details">
            <div><dt>Section</dt><dd><?= e($section['section_name']) ?></dd></div>
            <div><dt>Grade level</dt><dd>Grade <?= (int) $section['grade_level'] ?></dd></div>
            <div><dt>School year</dt><dd><?= e($section['school_year']) ?></dd></div>
            <div><dt>As of</dt><dd><?= e($asOfDate->format('j F Y')) ?></dd></div>
        </dl>
        <?php if ($students): ?>
            <table aria-label="Students in this section">
                <thead>
                    <tr>
                        <th scope="col">LRN / Student ID</th>
                        <th scope="col">Full name</th>
                        <th scope="col">Sex</th>
                        <th scope="col">Contact number</th>
                        <th scope="col">Guardian name</th>
                        <th scope="col">Enrollment status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php $firstNames = trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '')); ?>
                        <tr>
                            <td><?= e($student['lrn'] ?: 'ID ' . $student['student_id']) ?></td>
                            <th scope="row"><?= e($student['last_name'] . ', ' . $firstNames) ?></th>
                            <td><?= e($student['sex'] ?: '—') ?></td>
                            <td><?= e($student['contact_number'] ?: '—') ?></td>
                            <td><?= e($student['guardian_name'] ?: '—') ?></td>
                            <td><?= e($student['enrollment_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No students are enrolled in this section.</p>
        <?php endif; ?>
        <footer class="report-footer">Total students: <?= count($students) ?></footer>
    </main>
    <script src="<?= BASE_URL ?>/assets/js/live_regions.js?v=2" defer></script>
</body>
</html>
