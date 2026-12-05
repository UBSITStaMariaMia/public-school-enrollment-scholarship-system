<?php

function enrollment_document_options(): array
{
    // Keep the document_type values already used by stored applications.
    return [
        'PSA Birth Certificate' => 'Proof of identity (PSA birth certificate or accepted alternative)',
        'Old School Card (before moving up)' => 'School Form 9 (report card) or accepted school record',
    ];
}

function enrollment_document_options_for(string $type): array
{
    $options = enrollment_document_options();
    return match ($type) {
        'Incoming Grade 7', 'Transferee' => $options,
        'Returning' => array_slice($options, 1, 1, true),
        default => [],
    };
}

function enrollment_review_documents(string $type, array $saved): array
{
    $options = enrollment_document_options();
    $checklist = enrollment_document_options_for($type);
    // Identity evidence is submitted once and may already be on file.
    unset($checklist['PSA Birth Certificate']);

    foreach (array_keys($saved) as $key) {
        $checklist[$key] = $options[$key] ?? $key;
    }

    return $checklist;
}

function student_enrollment_document_map(PDO $pdo, int $applicationId): array
{
    $query = $pdo->prepare('SELECT document_type, verification_status, remarks
        FROM enrollment_documents WHERE application_id = :id');
    $query->execute(['id' => $applicationId]);
    return array_column($query->fetchAll(), null, 'document_type');
}
