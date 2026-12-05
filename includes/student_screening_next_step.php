<?php if ($screeningApplication['application_status'] === 'For Screening'): ?>
    <div class="application-next-step">
        <?php if ($screeningApplication['screening_date'] && $screeningApplication['screening_time'] && $screeningApplication['screening_venue']): ?>
            <p><strong>Next step:</strong> Attend your scholarship screening.</p>
            <dl class="application-screening-details">
                <div><dt>Date</dt><dd><?= e(date('F j, Y', strtotime($screeningApplication['screening_date']))) ?></dd></div>
                <div><dt>Time</dt><dd><?= e(date('g:i A', strtotime($screeningApplication['screening_time']))) ?></dd></div>
                <div><dt>Venue</dt><dd><?= e($screeningApplication['screening_venue']) ?></dd></div>
                <div><dt>Attendance</dt><dd><?= e($screeningApplication['screening_attendance'] ?? 'Pending') ?></dd></div>
            </dl>
        <?php else: ?>
            <p><strong>Next step:</strong> Check back for your screening date, time, and venue.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>
