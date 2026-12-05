<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('Student');

$applicationId = filter_var($_GET['application_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = null;
if ($applicationId) {
    $query = $pdo->prepare(
        "SELECT ea.application_id, ea.reviewed_at, sy.school_year, gl.grade_level, sec.section_name,
                CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name) AS student_name
         FROM enrollment_applications ea
         JOIN students st ON st.student_id = ea.student_id
         JOIN school_years sy ON sy.school_year_id = ea.school_year_id
         JOIN grade_levels gl ON gl.grade_level_id = ea.requested_grade_level_id
         JOIN sections sec ON sec.section_id = ea.assigned_section_id
            AND sec.grade_level_id = gl.grade_level_id AND sec.school_year_id = sy.school_year_id
         WHERE ea.application_id = :application AND st.user_id = :user
           AND ea.application_status = 'Approved' AND st.archived_at IS NULL"
    );
    $query->execute(['application' => $applicationId, 'user' => current_user()['user_id']]);
    $record = $query->fetch();
}

header('Cache-Control: private, no-store');
if (!$record) {
    http_response_code(404);
    exit('Enrollment confirmation is available after approval and section assignment.');
}

$download = ($_GET['download'] ?? '') === '1';
if ($download) {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="enrollment-confirmation-' . $applicationId . '.html"');
    header('X-Content-Type-Options: nosniff');
}

$formalTitle = 'Enrollment Confirmation';
$formalOffice = 'Records Office';
$formalBackUrl = BASE_URL . '/student/my_applications.php#enrollment-' . $applicationId;
$formalBackLabel = 'Back to My Applications';
if ($download) {
    $formalHideActions = true;
}
require __DIR__ . '/../includes/formal_report_start.php';
?>
<p>This confirms the enrollment recorded in the student portal for the school year shown below.</p>
<table aria-label="Enrollment confirmation details">
    <tbody>
        <tr><th scope="row">Student</th><td><?= e($record['student_name']) ?></td></tr>
        <tr><th scope="row">School Year</th><td><?= e($record['school_year']) ?></td></tr>
        <tr><th scope="row">Grade Level</th><td>Grade <?= (int) $record['grade_level'] ?></td></tr>
        <tr><th scope="row">Section</th><td><?= e($record['section_name']) ?></td></tr>
        <tr><th scope="row">Approval Date</th><td><?= $record['reviewed_at'] ? e(date('F j, Y', strtotime($record['reviewed_at']))) : 'Not recorded' ?></td></tr>
        <tr><th scope="row">Application Reference</th><td>#<?= $applicationId ?></td></tr>
    </tbody>
</table>
</main>
</body>
</html>
