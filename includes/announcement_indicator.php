<?php
declare(strict_types=1);

function portal_unseen_announcements(PDO $pdo, int $userId, bool $viewingPublished): int
{
    if ($userId < 1) {
        return 0;
    }

    try {
        $published = $pdo->query("SELECT announcement_id, publish_date FROM announcements
            WHERE status = 'Published'
              AND publish_date <= (UTC_TIMESTAMP() + INTERVAL 8 HOUR)
              AND (expiry_date IS NULL OR expiry_date >= (UTC_TIMESTAMP() + INTERVAL 8 HOUR))")
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $exception) {
        error_log('Announcement indicator: ' . $exception->getMessage());
        return 0;
    }

    if ($viewingPublished && !is_portal_live_refresh()) {
        $_SESSION['seen_announcements'][$userId] = $published;
        return 0;
    }

    $seen = $_SESSION['seen_announcements'][$userId] ?? [];
    $unseen = 0;
    foreach ($published as $id => $publishDate) {
        if (($seen[$id] ?? null) !== $publishDate) {
            $unseen++;
        }
    }

    return $unseen;
}
