<?php

function student_enrollment_deficiencies(array $student): array
{
    $deficiencies = [];
    if (!preg_match('/^[0-9]{12}$/D', (string) ($student['lrn'] ?? ''))) {
        $deficiencies[] = 'A valid 12-digit Learner Reference Number (LRN) is missing from the student record.';
    }
    if (($student['readmission_status'] ?? '') === 'Not Eligible') {
        $deficiencies[] = 'The student record is marked Not Eligible for readmission.';
    }
    return $deficiencies;
}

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

function enrollment_documents_needing_followup(string $type, array $documents): array
{
    return array_filter(
        enrollment_review_documents($type, $documents),
        static fn (string $name): bool => ($documents[$name]['verification_status'] ?? null) !== 'Accepted',
        ARRAY_FILTER_USE_KEY
    );
}

function student_enrollment_document_map(PDO $pdo, int $applicationId, bool $lock = false): array
{
    $query = $pdo->prepare('SELECT document_type, verification_status, remarks, student_ready_for_review
        FROM enrollment_documents WHERE application_id = :id' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute(['id' => $applicationId]);
    return array_column($query->fetchAll(), null, 'document_type');
}
