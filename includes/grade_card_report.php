<?php
$studentName = implode(' ', array_filter([$selectedStudent['first_name'], $selectedStudent['middle_name'], $selectedStudent['last_name']]));
$embedded = ($_GET['embedded'] ?? '') === '1';
$editQuery = http_build_query(['section' => $sectionFilter, 'student_id' => $selectedStudentId]);
$periodHeading = str_starts_with($gradingPeriods[0], 'Term') ? 'Term' : 'Quarter';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Grade Card | <?= e($studentName) ?></title>
    <?php require __DIR__ . '/formal_report_styles.php'; ?>
    <?php if ($embedded): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/teacher_roster.css?v=4">
    <?php endif; ?>
    <style>
        .report-header img { width: 48px; height: 48px; }
        .grade-report-details { display: grid; grid-template-columns: 1fr 1fr; gap: 4pt 12pt; margin: 0 0 14pt; }
        .grade-report-details div { display: flex; gap: 6pt; }
        .grade-report-details dt { font-weight: bold; }
        .grade-report-details dd { margin: 0; }
        .grade-report th:not(:first-child), .grade-report td { text-align: center; }
        .grade-report .grade-period-number { text-align: center; }
        .grade-report .mapeh-component-row th { padding-left: 12pt; font-weight: normal; }
        .observed-values-legend { display: flex; flex-wrap: wrap; gap: 4pt 12pt; }
        @media print {
            .grade-card-back { break-before: page; }
        }
    </style>
</head>
<body class="grade-card-document<?= $embedded ? ' teacher-roster-embedded' : '' ?>">
    <?php if (!$embedded): ?>
    <nav class="report-actions" aria-label="Document actions">
        <a class="portal-back-link" href="?<?= e($editQuery) ?>">Back to Grade Card</a>
        <button type="button" class="report-export-icon" onclick="window.print()" aria-label="Print grade card" title="Print grade card">
            <?php require __DIR__ . '/print_icon.php'; ?>
        </button>
    </nav>
    <?php endif; ?>
    <main class="report-page">
        <header class="report-header">
            <img src="<?= BASE_URL ?>/assets/images/school-logo.png" alt="">
            <h1 class="school-name">Baguio City National High School</h1>
            <p>School Year <?= e($activeSchoolYear['school_year']) ?></p>
        </header>
        <dl class="grade-report-details">
            <div><dt>Learner Name</dt><dd><?= e($studentName) ?></dd></div>
            <div><dt>LRN</dt><dd><?= e($selectedStudent['lrn'] ?? '—') ?></dd></div>
            <div><dt>Grade Level</dt><dd><?= e($selectedStudent['grade_level']) ?></dd></div>
            <div><dt>Section</dt><dd><?= e($selectedStudent['section_name']) ?></dd></div>
        </dl>
        <h2 class="report-title">Learning Progress and Achievement</h2>
        <table class="grade-report">
            <thead>
                <tr>
                    <th rowspan="2" scope="col">Learning Areas</th>
                    <th colspan="<?= count($gradingPeriods) ?>" scope="colgroup"><?= e($periodHeading) ?></th>
                    <th rowspan="2" scope="col">Final Grade</th>
                    <th rowspan="2" scope="col">Remarks</th>
                </tr>
                <tr>
                    <?php foreach ($gradingPeriods as $index => $period): ?>
                        <th class="grade-period-number" scope="col"><?= $index + 1 ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignedSubjects as $subject): ?>
                    <?php $subjectId = (int) $subject['subject_id']; $finalGrade = $finalGrades[$subjectId] ?? null; ?>
                    <tr>
                        <th scope="row"><?= e($subject['subject_name']) ?></th>
                        <?php foreach ($gradingPeriods as $period): ?>
                            <?php $grade = $cardGrades[$subjectId][$period] ?? null; ?>
                            <td><?= $grade === null ? '—' : e(rtrim(rtrim(number_format((float) $grade, 2, '.', ''), '0'), '.')) ?></td>
                        <?php endforeach; ?>
                        <td><?= $finalGrade ?? '—' ?></td>
                        <td><?= $finalGrade === null ? '—' : ($finalGrade >= 75 ? 'Passed' : 'Failed') ?></td>
                    </tr>
                    <?php if (is_mapeh_subject($subject['subject_code'])): ?>
                        <?php require __DIR__ . '/mapeh_component_rows.php'; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row" colspan="<?= count($gradingPeriods) + 1 ?>">General Average</th>
                    <td><?= $generalAverage ?? '—' ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <?php if ($generalAverage === null): ?>
            <p>Grades are still in progress.</p>
        <?php endif; ?>
        <section class="grade-card-back">
            <header class="report-header">
                <h2 class="school-name">Baguio City National High School</h2>
                <p><?= e($studentName) ?> · Grade <?= e($selectedStudent['grade_level']) ?> · <?= e($selectedStudent['section_name']) ?></p>
                <p>School Year <?= e($activeSchoolYear['school_year']) ?></p>
            </header>
            <h2 class="report-title">Report on Learner’s Observed Values</h2>
            <?php require __DIR__ . '/observed_values_table.php'; ?>
        </section>
    </main>
</body>
</html>
