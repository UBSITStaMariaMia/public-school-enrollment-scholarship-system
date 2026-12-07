<section class="form-card" data-live-region="Student subject enrollments">
    <div class="portal-list-toolbar">
        <h2>Subjects</h2>
        <a class="button button-outline" href="<?= e(BASE_URL . $manageSubjectsPath) ?>">Manage Subjects</a>
    </div>
    <?php if ($studentEnrollments): ?>
        <div class="table-responsive">
            <table class="portal-row-table" aria-label="Student subject enrollments">
                <thead><tr><th scope="col">Subject Code</th><th scope="col">Subject</th><th scope="col">Enrollment Status</th></tr></thead>
                <tbody>
                    <?php foreach ($studentEnrollments as $enrollment): ?>
                        <tr>
                            <td><?= e($enrollment['subject_code']) ?></td>
                            <th scope="row"><?= e($enrollment['subject_name']) ?></th>
                            <td><?= e($enrollment['enrollment_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>No subjects are enrolled for this school year.</p>
    <?php endif; ?>
</section>

<section class="form-card" data-live-region="Academic history">
    <h2>Academic History</h2>
    <?php if (!$academicHistory): ?>
        <p>No academic history is available for this student.</p>
    <?php endif; ?>
    <?php foreach ($academicHistory as $index => $year): ?>
        <details class="academic-history-year" <?= $index === array_key_first($academicHistory) ? 'open' : '' ?>>
            <summary>Grade <?= e((string) $year['grade_level']) ?> · SY <?= e($year['year']) ?></summary>
            <div class="table-responsive">
                <table class="portal-row-table">
                    <thead>
                        <tr><th scope="col">Learning Area</th><th scope="col" class="portal-table-number">Final Grade</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($year['subjects'] as $subject): ?>
                            <tr>
                                <th scope="row"><?= e($subject['name']) ?></th>
                                <td class="portal-table-number"><?= $subject['final'] ?? '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">General Average</th>
                            <td class="portal-table-number"><?= $year['general_average'] ?? '—' ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </details>
    <?php endforeach; ?>
    <?php if ($academicHistory): ?>
        <p class="muted">Shows school years on file. A dash means a final grade or average is pending.</p>
    <?php endif; ?>
</section>

<section class="form-card" data-live-region="School year attendance summary">
    <h2>Attendance Summary</h2>
    <p>SY <?= e($activeSchoolYear['school_year']) ?></p>
    <?php $dailyMarks = $attendanceSummary['daily']['marks'] ?? null; ?>
    <?php if ($dailyMarks): ?>
        <p><strong><?= $dailyMarks['Present'] + $dailyMarks['Late'] ?> of <?= array_sum($dailyMarks) ?></strong> recorded days attended.</p>
    <?php else: ?>
        <p class="muted">Daily school attendance is unavailable for this school year.</p>
    <?php endif; ?>

    <?php if ($attendanceSummary): ?>
        <div class="table-responsive">
            <table class="portal-row-table" aria-label="Recorded attendance totals">
                <thead>
                    <tr>
                        <th scope="col">Record</th>
                        <th scope="col" class="portal-table-number">Present</th>
                        <th scope="col" class="portal-table-number">Late</th>
                        <th scope="col" class="portal-table-number">Absent</th>
                        <th scope="col" class="portal-table-number">Excused</th>
                        <th scope="col" class="portal-table-number">Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceSummary as $entry): ?>
                        <tr>
                            <th scope="row"><?= e($entry['subject']) ?></th>
                            <?php foreach (['Present', 'Late', 'Absent', 'Excused'] as $status): ?>
                                <td class="portal-table-number"><?= $entry['marks'][$status] ?></td>
                            <?php endforeach; ?>
                            <td class="portal-table-number"><?= array_sum($entry['marks']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted">Subject totals are recorded class sessions. The official school-day total comes from the school calendar.</p>
        <details class="academic-history-year">
            <summary>Recent attendance details</summary>
            <div class="table-responsive">
                <table class="portal-row-table">
                    <thead><tr><th scope="col">Date</th><th scope="col">Record</th><th scope="col">Status</th><th scope="col">Remarks</th></tr></thead>
                    <tbody>
                        <?php foreach ($attendanceDetails as $entry): ?>
                            <tr>
                                <td><?= e($entry['attendance_date']) ?></td>
                                <td><?= e($entry['subject_name'] ?? 'Daily Attendance') ?></td>
                                <td><?= e($entry['attendance_status']) ?></td>
                                <td><?= e($entry['remarks'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php else: ?>
        <p>No attendance marks are available for this school year.</p>
    <?php endif; ?>
</section>
