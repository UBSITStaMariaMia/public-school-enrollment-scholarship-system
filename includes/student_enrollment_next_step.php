<?php if ($enrollmentApplication['application_status'] === 'Incomplete Requirements'): ?>
    <?php
    $requirements = array_filter(
        enrollment_review_documents($enrollmentApplication['enrollment_type'], $enrollmentDocuments),
        static fn (string $name): bool => in_array(
            $enrollmentDocuments[$name]['verification_status'] ?? null,
            [null, 'Not Submitted', 'Rejected'],
            true
        ),
        ARRAY_FILTER_USE_KEY
    );
    ?>
    <div class="application-next-step">
        <?php if ($requirements): ?>
            <p><strong>Next step:</strong> Submit these requirements to the registrar.</p>
            <ul>
                <?php foreach ($requirements as $label): ?>
                    <li><?= e($label) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p><strong>Next step:</strong> Contact the registrar to confirm which requirements still need attention.</p>
        <?php endif; ?>
        <?php if (!empty($enrollmentApplication['remarks'])): ?>
            <p><strong>Registrar’s remarks:</strong> <?= e($enrollmentApplication['remarks']) ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
