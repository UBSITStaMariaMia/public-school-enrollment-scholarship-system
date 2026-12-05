<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/portal_account_number.php';

$pdo->exec("SET time_zone = '+08:00'");
$timezone = new DateTimeZone('Asia/Manila');
$pdo->beginTransaction();

try {
    $accounts = $pdo->query(
        'SELECT user_id, account_number, created_at FROM users ORDER BY created_at, user_id FOR UPDATE'
    )->fetchAll();
    $save = $pdo->prepare('UPDATE users SET account_number = :number WHERE user_id = :id');
    $syncProfile = $pdo->prepare(
        'UPDATE staff_profiles SET employee_id = :number WHERE user_id = :id AND employee_id <> :existing_number'
    );
    $updatedAccounts = 0;
    $updatedProfiles = 0;

    foreach ($accounts as $account) {
        $number = $account['account_number'];
        if ($number === null) {
            $number = issue_portal_account_number($pdo, new DateTimeImmutable($account['created_at'], $timezone));
            $save->execute(['number' => $number, 'id' => $account['user_id']]);
            $updatedAccounts++;
        }
        $syncProfile->execute(['number' => $number, 'id' => $account['user_id'], 'existing_number' => $number]);
        $updatedProfiles += $syncProfile->rowCount();
    }

    $pdo->commit();
    echo "Assigned $updatedAccounts account numbers and synchronized $updatedProfiles staff IDs.", PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Account ID backfill failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
