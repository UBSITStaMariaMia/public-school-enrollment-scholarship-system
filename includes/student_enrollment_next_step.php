<?php if ($enrollmentApplication['application_status'] === 'Incomplete Requirements'): ?>
    <?php
    $requirements = enrollment_documents_needing_followup($enrollmentApplication['enrollment_type'], $enrollmentDocuments);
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
