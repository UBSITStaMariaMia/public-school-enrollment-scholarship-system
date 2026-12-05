<div data-portal-dialog-fragment>
    <p class="muted"><?= e($recordStudentName) ?><?php if ($activeSchoolYear): ?> · School year <?= e($activeSchoolYear['school_year']) ?><?php endif; ?></p>
    <?php if ($attendanceRecords): ?>
        <div class="table-responsive">
            <table class="portal-row-table">
                <thead>
                    <tr><th scope="col">Date</th><th scope="col">Subject</th><th scope="col">Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceRecords as $record): ?>
                        <tr>
                            <td><?= e($record['attendance_date']) ?></td>
                            <td><?= e($record['subject_name']) ?></td>
                            <td><?= e($record['attendance_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted">Showing the latest <?= count($attendanceRecords) ?> of <?= number_format((int) $attendanceSummary['total_records']) ?> attendance entries.</p>
    <?php else: ?>
        <p>No attendance records found for this student.</p>
    <?php endif; ?>
    <a class="button button-outline" href="<?= e($attendanceUrl(1)) ?>">Open full attendance history</a>
</div>
