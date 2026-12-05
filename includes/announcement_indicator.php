<?php
declare(strict_types=1);

function portal_unseen_announcements(PDO $pdo, int $userId, array $viewedAnnouncements): int
{
    if ($userId < 1) {
        return 0;
    }

    $visible = "a.status = 'Published'
        AND a.publish_date <= (UTC_TIMESTAMP() + INTERVAL 8 HOUR)
        AND (a.expiry_date IS NULL OR a.expiry_date >= (UTC_TIMESTAMP() + INTERVAL 8 HOUR))";
    $viewed = array_column($viewedAnnouncements, 'publish_date', 'announcement_id');

    try {
        if ($viewed && !is_portal_live_refresh()) {
            $seen = $pdo->prepare(
                "INSERT INTO announcement_reads (user_id, announcement_id, seen_publish_date)
                 SELECT :user_id, a.announcement_id, a.publish_date
                 FROM announcements a WHERE a.announcement_id = :id AND a.publish_date = :date AND $visible
                 ON DUPLICATE KEY UPDATE seen_publish_date = VALUES(seen_publish_date)"
            );
            foreach ($viewed as $id => $date) {
                $seen->execute(['user_id' => $userId, 'id' => $id, 'date' => $date]);
            }
        }

        $count = $pdo->prepare(
            "SELECT COUNT(*) FROM announcements a
             LEFT JOIN announcement_reads ar ON ar.user_id = :user_id AND ar.announcement_id = a.announcement_id
                AND ar.seen_publish_date = a.publish_date
             WHERE $visible AND ar.user_id IS NULL"
        );
        $count->execute(['user_id' => $userId]);
        return (int) $count->fetchColumn();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1146) {
            error_log('Announcement indicator: ' . $exception->getMessage());
            return 0;
        }
    }

    // Existing installations can still track views within a session before the migration is applied.
    try {
        $published = $pdo->query("SELECT a.announcement_id, a.publish_date FROM announcements a WHERE $visible")
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!is_portal_live_refresh() && $viewed) {
            $seen = $_SESSION['seen_announcements'][$userId] ?? [];
            $_SESSION['seen_announcements'][$userId] = array_replace($seen, $viewed);
        }

        return count(array_diff_assoc($published, $_SESSION['seen_announcements'][$userId] ?? []));
    } catch (PDOException $exception) {
        error_log('Announcement indicator: ' . $exception->getMessage());
        return 0;
    }
}
