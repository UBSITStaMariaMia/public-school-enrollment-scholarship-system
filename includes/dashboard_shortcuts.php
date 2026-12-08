<div class="portal-dashboard<?= isset($dashboardClass) ? ' ' . e($dashboardClass) : '' ?>" data-shortcut-count="<?= count($dashboardLinks) ?>">
    <header class="portal-dashboard-heading<?= !empty($dashboardIntro) ? ' portal-dashboard-heading-with-intro' : '' ?>">
        <div>
            <h1>Welcome, <?= e($dashboardDisplayName ?? $sidebarDisplayName) ?></h1>
            <?php if (!empty($dashboardIntro)): ?>
                <p><?= e($dashboardIntro) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($sidebarRoleIcon && !in_array($sidebarRole, ['School Registrar', 'Student', 'Scholarship Coordinator', 'System Administrator', 'Teacher'], true)): ?>
            <span class="sidebar-nav-icon portal-dashboard-role-mark" aria-hidden="true"><?= $sidebarIcons[$sidebarRoleIcon] ?></span>
        <?php endif; ?>
    </header>
    <?php if (!empty($dashboardUpdatesView)): ?>
        <?php require $dashboardUpdatesView; ?>
    <?php endif; ?>
    <nav aria-label="Dashboard shortcuts">
        <ul class="portal-dashboard-links" role="list">
            <?php foreach ($dashboardLinks as [$label, $path, $icon, $description]): ?>
                <li>
                    <a class="portal-dashboard-link" href="<?= e(BASE_URL . $path) ?>">
                        <span class="portal-dashboard-card-top" aria-hidden="true">
                            <span class="sidebar-nav-icon"><?= $sidebarIcons[$icon] ?></span>
                            <span class="portal-dashboard-arrow">&rarr;</span>
                        </span>
                        <h2><?= e($label) ?></h2>
                        <p><?= e($description) ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</div>
