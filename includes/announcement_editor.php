<div class="announcement-form-card" data-portal-dialog-fragment>
    <?php if ($announcementDialog && $errors): ?>
        <div class="alert alert-error" role="alert" tabindex="-1" data-portal-dialog-errors>
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!$announcementDialog || $isAddingAnnouncement || $values['announcement_id'] !== ''): ?>
    <form method="post" class="announcement-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <input
            type="hidden"
            name="announcement_id"
            value="<?= e($values['announcement_id']) ?>"
        >

        <label>
            Announcement Title

            <input
                type="text"
                name="title"
                maxlength="200"
                placeholder="Enter announcement title"
                value="<?= e($values['title']) ?>"
                required
            >
        </label>

        <label>
            Announcement Category

            <select name="announcement_type" required>

                <?php foreach ($announcementTypes as $type => $label): ?>
                    <option
                        value="<?= e($type) ?>"
                        <?= $values['announcement_type'] === $type ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Announcement Details

            <textarea
                name="content"
                placeholder="Write the announcement details here..."
                required
            ><?= e($values['content']) ?></textarea>
        </label>

        <label>
            Publication
            <select name="publication_mode" id="announcementPublicationMode" required>
                <?php foreach ($publicationOptions as $choice => $caption): ?>
                    <option value="<?= e($choice) ?>" <?= $publicationMode === $choice ? 'selected' : '' ?>>
                        <?= e($caption) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php foreach (['publish_date' => 'Publication', 'expiry_date' => 'Expiry'] as $field => $label): ?>
            <?php
            [$selectedDay, $selectedTime] = array_pad(explode('T', $values[$field], 2), 2, '');
            $savedDay = substr($savedSchedule[$field] ?? '', 0, 10);
            $hasPastDate = $savedDay !== '' && $savedDay < $today;
            $keepPastDate = $hasPastDate && $savedDay === $selectedDay;
            $isPublication = $field === 'publish_date';
            $required = $isPublication && $publicationMode === 'schedule';
            ?>
            <?php if (!$isPublication && $hasPastDate): ?>
                <p class="muted">
                    Previous <?= e(strtolower($label)) ?>: <?= e(substr($savedSchedule[$field], 0, 16)) ?>.
                    Enter a new date and time to replace it.
                </p>
            <?php endif; ?>
            <div class="form-grid two-columns" <?= $isPublication ? 'id="announcementScheduleFields"' : '' ?>>
                <label>
                    <?= e($label) ?> Date<?= $field === 'expiry_date' ? ' (optional)' : '' ?>
                    <input type="date" name="<?= e($field) ?>" min="<?= e($today) ?>"
                        value="<?= e($keepPastDate ? '' : $selectedDay) ?>" <?= $required ? 'required' : '' ?>>
                </label>
                <label>
                    <?= e($label) ?> Time<?= $field === 'expiry_date' ? ' (optional)' : '' ?>
                    <input type="time" name="<?= e($field) ?>_time"
                        value="<?= e($keepPastDate ? '' : $selectedTime) ?>" <?= $required ? 'required' : '' ?>>
                </label>
            </div>
            <?php if ($field === 'expiry_date' && $hasPastDate): ?>
                <label style="display: block">
                    <input type="checkbox" name="remove_past_expiry" value="1"
                        <?= isset($_POST['remove_past_expiry']) ? 'checked' : '' ?>>
                    Remove the previous expiry date
                </label>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="announcement-form-actions">

            <button
                type="submit"
                class="button button-primary"
            >
                <?= $values['announcement_id'] !== ''
                    ? 'Save Changes'
                    : 'Create Announcement' ?>
            </button>

            <?php if (!$announcementDialog): ?>
                <a href="<?= e($announcementListUrl) ?>" class="button button-outline">Cancel</a>
            <?php endif; ?>

        </div>

    </form>
    <?php endif; ?>
</div>
