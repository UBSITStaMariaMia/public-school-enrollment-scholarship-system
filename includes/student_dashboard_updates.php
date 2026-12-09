<?php if ($updateFeedback): ?>
    <div class="alert <?= $updateFeedback['error'] ? 'alert-error' : 'alert-success' ?>"
         role="<?= $updateFeedback['error'] ? 'alert' : 'status' ?>">
        <strong><?= e($updateFeedback['message']) ?></strong>
        <?php if (!empty($updateFeedback['scholarship_dismissed'])): ?>
            <span>Your scholarship status is still available in
                <a href="<?= BASE_URL ?>/student/my_applications.php#scholarship-applications">My Applications</a>.
            </span>
        <?php endif; ?>
    </div>
<?php endif; ?>
<div data-live-region="Application updates">
    <?php if ($applicationUpdates): ?>
        <section class="student-dashboard-updates" aria-labelledby="student-application-updates">
            <h2 id="student-application-updates">Application Updates</h2>
            <?php foreach ($applicationUpdates as $slot => $update): ?>
                <div class="alert portal-list-toolbar student-attendance-notice">
                    <div>
                        <strong><?= e($update['title']) ?></strong>
                        <?php if ($update['action_required']): ?>
                            <span class="student-update-read-status"><?= $update['is_read'] ? 'Read' : 'Unread' ?></span>
                        <?php endif; ?>
                        <p><?= e($update['detail']) ?></p>
                    </div>
                    <div class="student-update-actions">
                        <a class="button button-outline" href="<?= BASE_URL ?>/student/my_applications.php#<?= e($slot) ?>"><?= e($update['action']) ?></a>
                        <?php if (!$update['is_read']): ?>
                            <form method="post" action="<?= BASE_URL ?>/student/dashboard.php">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="update_slot" value="<?= e($slot) ?>">
                                <input type="hidden" name="version" value="<?= e($update['version']) ?>">
                                <?php if ($update['action_required']): ?>
                                    <button class="button button-outline" type="submit">
                                        Mark as read<span class="portal-visually-hidden"> · <?= e($update['title'] . ' · ' . $update['detail']) ?></span>
                                    </button>
                                <?php else: ?>
                                    <button class="button button-outline student-update-dismiss" type="submit" title="Dismiss update"
                                            aria-label="<?= e('Dismiss update · ' . $update['title'] . ' · ' . $update['detail']) ?>">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
<div data-live-region="Attendance updates">
    <?php if ($attendanceUpdate): ?>
        <div class="alert portal-list-toolbar student-attendance-notice">
            <div>
                <strong>Attendance update</strong>
                <p><?= e($attendanceUpdate['subject_name'] ?? 'General Attendance') ?> ·
                    <?= e(date('j M Y', strtotime($attendanceUpdate['attendance_date']))) ?> ·
                    <strong><?= e($attendanceUpdate['attendance_status']) ?></strong>
                </p>
                <p class="muted">Recorded <?= e(format_attendance_recorded_at($attendanceUpdate['recorded_at'])) ?> PHT</p>
            </div>
            <div class="student-update-actions">
                <a class="button button-outline" href="<?= BASE_URL ?>/student/records.php?view=attendance#my-attendance">View Attendance</a>
                <form method="post" action="<?= BASE_URL ?>/student/dashboard.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="attendance_id" value="<?= (int) $attendanceUpdate['attendance_id'] ?>">
                    <input type="hidden" name="version" value="<?= e($attendanceUpdate['recorded_at']) ?>">
                    <button class="button button-outline student-update-dismiss" type="submit"
                            title="Dismiss attendance update" aria-label="Dismiss attendance update">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
