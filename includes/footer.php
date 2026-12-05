</main>
<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> Baguio City National High School. All rights reserved.</p>
</footer>
<?php if (current_user()): ?>
    <dialog class="portal-delete-dialog" id="portalDeleteDialog" aria-labelledby="portalDeleteTitle" aria-describedby="portalDeleteMessage">
        <div class="logout-modal-heading">
            <div class="logout-modal-icon portal-delete-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="M3 6h18M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M5 6l1 13a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-13M10 10v7m4-7v7"/>
                </svg>
            </div>
            <div>
                <h2 id="portalDeleteTitle">Confirm removal</h2>
                <p>Baguio City National High School Portal</p>
            </div>
        </div>
        <p id="portalDeleteMessage"></p>
        <form method="dialog" class="portal-delete-actions">
            <button class="button button-outline" value="cancel" autofocus>Cancel</button>
            <button class="button button-primary" id="portalDeleteConfirm" value="confirm">Delete</button>
        </form>
    </dialog>
    <script src="<?= BASE_URL ?>/assets/js/delete_confirmation.js?v=5" defer></script>
<?php endif; ?>
<script src="<?= BASE_URL ?>/assets/js/student_suggestions.js?v=2"
        data-suggestion-url="<?= BASE_URL ?>/includes/student_suggestions.php" defer></script>
<script src="<?= BASE_URL ?>/assets/js/live_regions.js?v=2" defer></script>
<script src="<?= BASE_URL ?>/assets/js/row_actions.js?v=4" defer></script>
<script src="<?= BASE_URL ?>/assets/js/responsive_tables.js?v=3" defer></script>
<script src="<?= BASE_URL ?>/assets/js/print_report.js" defer></script>
<?php if (!empty($usePortalDialog)): ?>
    <dialog id="portal-record-dialog" class="portal-record-dialog" aria-labelledby="portal-record-dialog-title">
        <div class="portal-record-dialog-header">
            <h2 id="portal-record-dialog-title" tabindex="-1"></h2>
            <button type="button" class="button button-outline portal-record-dialog-close"
                    data-portal-dialog-close aria-label="Close dialog" autofocus>&times;</button>
        </div>
        <div class="portal-record-dialog-content" data-portal-dialog-content></div>
    </dialog>
    <script src="<?= BASE_URL ?>/assets/js/portal_record_dialog.js?v=4" defer></script>
<?php endif; ?>
</body>
</html>
