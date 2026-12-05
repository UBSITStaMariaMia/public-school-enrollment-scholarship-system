<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('Teacher');
require_once __DIR__ . '/../includes/teacher_roster.php';

$pageTitle = 'My Assigned Sections';
$rosterSql = teacher_roster_membership_sql();
$query = $pdo->prepare("SELECT s.section_id, s.section_name, g.grade_level, y.school_year,
        (SELECT GROUP_CONCAT(sub.subject_name ORDER BY sub.subject_name SEPARATOR ', ')
         FROM teacher_assignment_subjects assigned
         JOIN subjects sub ON sub.subject_id = assigned.subject_id
         WHERE assigned.assignment_id = a.assignment_id) AS assigned_subjects,
        (SELECT COUNT(*) FROM ($rosterSql) roster
         WHERE roster.section_id = s.section_id AND roster.school_year_id = y.school_year_id) AS student_count
    FROM teacher_section_assignments a
    JOIN sections s ON s.section_id = a.section_id AND s.school_year_id = a.school_year_id
    JOIN grade_levels g ON g.grade_level_id = s.grade_level_id
    JOIN school_years y ON y.school_year_id = a.school_year_id AND y.status = 'Active'
    WHERE a.teacher_user_id = :teacher
    ORDER BY g.grade_level, s.section_name");
$query->execute(['teacher' => current_user()['user_id']]);
$sections = $query->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/teacher_roster.css?v=2">
<section class="form-card" data-live-region="Assigned sections">
    <h1>My Assigned Sections</h1>
    <?php if (!$sections): ?>
        <p>You have no assigned sections for the active school year.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="portal-row-table" aria-label="Assigned sections">
                <thead>
                    <tr>
                        <th scope="col">Section</th>
                        <th scope="col">Grade</th>
                        <th scope="col">School Year</th>
                        <th scope="col">Subjects taught</th>
                        <th scope="col" class="portal-table-number">Students</th>
                        <th scope="col" class="portal-table-action-column"><span class="portal-visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sections as $section): ?>
                        <tr>
                            <th scope="row"><?= e($section['section_name']) ?></th>
                            <td><?= e((string) $section['grade_level']) ?></td>
                            <td><?= e($section['school_year']) ?></td>
                            <td><?= e($section['assigned_subjects'] ?: 'General section assignment') ?></td>
                            <td class="portal-table-number"><?= (int) $section['student_count'] ?></td>
                            <td class="portal-table-action-column"><a class="button button-outline" data-teacher-roster
                                   href="<?= BASE_URL ?>/teacher/class_roster.php?section=<?= (int) $section['section_id'] ?>">View roster</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
    <dialog id="teacher-roster-dialog" aria-labelledby="teacher-roster-title">
        <div class="teacher-roster-toolbar">
            <h2 id="teacher-roster-title">Class Roster</h2>
            <div class="teacher-roster-tools">
                <button type="button" class="button button-outline report-export-icon" data-roster-print
                        aria-label="Print class roster" title="Print class roster" disabled>
                    <?php require __DIR__ . '/../includes/print_icon.php'; ?>
                </button>
                <div class="teacher-roster-zoom" role="group" aria-label="Zoom">
                    <button type="button" class="button button-outline" data-roster-zoom-out aria-label="Zoom out" disabled>−</button>
                    <output aria-live="polite" aria-label="Zoom level">100%</output>
                    <button type="button" class="button button-outline" data-roster-zoom-in aria-label="Zoom in" disabled>+</button>
                </div>
            </div>
            <button type="button" class="button button-outline" data-roster-close autofocus>Close</button>
        </div>
        <p class="teacher-roster-loading" role="status" hidden>Loading roster…</p>
        <iframe title="Class Roster document" hidden></iframe>
    </dialog>
    <script src="<?= BASE_URL ?>/assets/js/teacher_roster.js?v=2" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
