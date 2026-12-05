<?php
declare(strict_types=1);

function issue_portal_account_number(PDO $pdo, ?DateTimeImmutable $now = null): string
{
    if (!$pdo->inTransaction()) {
        throw new LogicException('Issue the account number within the account creation transaction.');
    }

    $timezone = new DateTimeZone('Asia/Manila');
    $issuedAt = ($now ?? new DateTimeImmutable())->setTimezone($timezone);
    $date = ['issued_on' => $issuedAt->format('Y-m-d')];
    $advance = $pdo->prepare(
        'INSERT INTO account_number_sequences (issued_on, last_number)
         VALUES (:issued_on, 1)
         ON DUPLICATE KEY UPDATE last_number = last_number + 1'
    );
    $sequence = $pdo->prepare('SELECT last_number FROM account_number_sequences WHERE issued_on = :issued_on');
    $occupied = $pdo->prepare(
        'SELECT EXISTS (SELECT 1 FROM users WHERE account_number = :number)
             OR EXISTS (SELECT 1 FROM staff_profiles WHERE employee_id = :employee_id)'
    );

    // Keep the date row locked until commit and skip IDs already issued in imported data.
    do {
        $advance->execute($date);
        $sequence->execute($date);
        $number = $issuedAt->format('Ymd') . str_pad((string) $sequence->fetchColumn(), 3, '0', STR_PAD_LEFT);
        $occupied->execute(['number' => $number, 'employee_id' => $number]);
    } while ($occupied->fetchColumn());

    return $number;
}
