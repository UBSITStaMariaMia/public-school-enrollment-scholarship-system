<?php
declare(strict_types=1);

const PORTAL_ATTENDANCE_STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

function format_attendance_recorded_at(string $recordedAt): string
{
    return (new DateTimeImmutable($recordedAt, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Manila'))
        ->format('j M Y, g:i A');
}

function save_subject_attendance(
    PDO $pdo,
    int $studentId,
    int $subjectId,
    string $date,
    string $status,
    int $recorderId,
    ?string $remarks = null,
    ?string $previousStatus = null
): bool {
    if (!$pdo->inTransaction()) {
        throw new LogicException('Save attendance within a transaction.');
    }

    // Both the individual and class forms lock the same student before writing a mark.
    $lock = $pdo->prepare('SELECT student_id FROM students WHERE student_id = :student AND archived_at IS NULL FOR UPDATE');
    $lock->execute(['student' => $studentId]);
    if (!$lock->fetchColumn()) {
        throw new RuntimeException('A student on the roster is no longer active. Reload the roster.');
    }

    $scope = ['student' => $studentId, 'subject' => $subjectId, 'date' => $date];
    $find = $pdo->prepare(
        'SELECT attendance_id, attendance_status, remarks, recorded_at FROM attendance_records
         WHERE student_id = :student AND subject_id = :subject AND attendance_date = :date
         ORDER BY attendance_id DESC LIMIT 1 FOR UPDATE'
    );
    $find->execute($scope);
    $record = $find->fetch();

    if ($previousStatus !== null) {
        $current = $record['attendance_status'] ?? '';
        if ($current === $status) {
            return false;
        }
        if ($current !== $previousStatus) {
            throw new RuntimeException('An attendance mark changed after you loaded this roster. Reload it and try again.');
        }
        $remarks = $record['remarks'] ?? null;
    }

    $mark = ['status' => $status, 'remarks' => $remarks, 'recorder' => $recorderId];
    if ($record) {
        $stamp = $record['attendance_status'] !== $status || $record['recorded_at'] === null
            ? ', recorded_at = UTC_TIMESTAMP(6), student_seen_at = NULL'
            : '';
        $save = $pdo->prepare(
            "UPDATE attendance_records SET attendance_status = :status, remarks = :remarks, recorded_by = :recorder$stamp
             WHERE attendance_id = :id"
        );
        $save->execute($mark + ['id' => $record['attendance_id']]);
    } else {
        $save = $pdo->prepare(
            'INSERT INTO attendance_records
                 (student_id, subject_id, attendance_date, attendance_status, remarks, recorded_by, recorded_at)
             VALUES (:student, :subject, :date, :status, :remarks, :recorder, UTC_TIMESTAMP(6))'
        );
        $save->execute($scope + $mark);
    }
    return true;
}
