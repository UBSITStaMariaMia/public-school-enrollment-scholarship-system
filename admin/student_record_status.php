<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('System Administrator');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Submit the student record form.');
}

$csrf = $_POST['csrf_token'] ?? null;
if (!is_string($csrf) || !verify_csrf_token($csrf)) {
    http_response_code(403);
    exit('Your session expired. Refresh the page and try again.');
}

$studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = $_POST['action'] ?? '';
$filters = array_filter(array_intersect_key($_GET, array_flip(['search', 'search_by', 'grade', 'view'])), 'is_string');
if (!$studentId || !in_array($action, ['archive', 'restore'], true)) {
    redirect('/admin/student_records.php?' . http_build_query($filters + ['error' => 'invalid']));
}

$archive = $action === 'archive';
try {
    $pdo->beginTransaction();
    $query = $pdo->prepare(
        "SELECT s.archived_at
         FROM students s JOIN users u ON u.user_id = s.user_id JOIN roles r ON r.role_id = u.role_id
         WHERE s.student_id = :student AND r.role_name = 'Student' FOR UPDATE"
    );
    $query->execute(['student' => $studentId]);
    $student = $query->fetch();
    if (!$student) {
        $pdo->rollBack();
        redirect('/admin/student_records.php?' . http_build_query($filters + ['error' => 'not_found']));
    }

    if ($archive !== ($student['archived_at'] !== null)) {
        $update = $pdo->prepare($archive
            ? 'UPDATE students SET archived_at = NOW() WHERE student_id = :student'
            : 'UPDATE students SET archived_at = NULL WHERE student_id = :student');
        $update->execute(['student' => $studentId]);
        $audit = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details)
             VALUES (:actor, :action, 'Student', :student, :details)"
        );
        $audit->execute([
            'actor' => current_user()['user_id'],
            'action' => $archive ? 'Student Account Archived' : 'Student Account Restored',
            'student' => $studentId,
            'details' => $archive ? 'Student sign-in paused.' : 'Student archive removed.',
        ]);
    }
    $pdo->commit();

    unset($filters['view']);
    if ($archive) {
        $filters['view'] = 'archived';
    }
    redirect('/admin/student_view.php?' . http_build_query($filters + [
        'id' => $studentId,
        'record_status' => $archive ? 'archived' : 'restored',
    ]));
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student account archive: ' . $exception->getMessage());
    redirect('/admin/student_view.php?' . http_build_query($filters + ['id' => $studentId, 'record_status' => 'error']));
}
