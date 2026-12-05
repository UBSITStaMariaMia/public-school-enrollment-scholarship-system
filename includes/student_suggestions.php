<?php
require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

$scope = $_GET['scope'] ?? null;
$scholarshipRoles = ['System Administrator', 'Scholarship Coordinator'];
$scopes = [
    'accounts' => ['System Administrator'],
    'staff_records' => ['System Administrator'],
    'admin_records' => ['System Administrator'],
    'registrar_records' => ['School Registrar'],
    'enrollment' => ['School Registrar'],
    'sections' => ['School Registrar'],
    'teachers' => ['School Registrar'],
    'scholarship_applications' => $scholarshipRoles,
    'scholars' => $scholarshipRoles,
    'masterlist' => $scholarshipRoles,
    'stipends' => $scholarshipRoles,
];
$role = current_user()['role_name'] ?? '';
if (!is_string($scope) || !in_array($role, $scopes[$scope] ?? [], true)) {
    http_response_code(403);
    echo '[]';
    exit;
}

function search_filter(string $key): string
{
    return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
}

$term = mb_substr(trim(search_filter('q')), 0, 100);
if (mb_strlen($term) < 2) {
    echo '[]';
    exit;
}

$pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
$conditions = [];
$params = [];
$filter = static function (string $key, string $column, ?array $choices = null) use (&$conditions, &$params): void {
    $value = search_filter($key);
    $valid = $choices === null
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
        : in_array($value, $choices, true);
    if ($valid) {
        $conditions[] = "$column = :$key";
        $params[$key] = $value;
    }
};

$studentName = "CONCAT_WS(' ', s.first_name, NULLIF(s.middle_name, ''), s.last_name)";
$shortName = "CONCAT_WS(' ', s.first_name, s.last_name)";
$surnameFirst = "CONCAT_WS(' ', s.last_name, s.first_name, NULLIF(s.middle_name, ''))";
$from = 'FROM students s JOIN users u ON u.user_id = s.user_id';
$fields = ['s.lrn' => 's.lrn', $studentName => $studentName, $shortName => $studentName];

try {
    switch ($scope) {
        case 'teachers':
            require_once __DIR__ . '/teacher_section_assignments.php';
            $subject = (int) search_filter('teacher_subject');
            $suggestions = [];
            foreach (active_assignment_teachers($pdo) as $teacher) {
                $name = teacher_assignment_name($teacher);
                if (($subject && $subject !== (int) $teacher['primary_subject_id'])
                    || mb_stripos($name . ' ' . $teacher['username'], $term) === false) {
                    continue;
                }
                $label = $name . ($teacher['primary_subject'] ? ' · ' . $teacher['primary_subject'] : '');
                $value = mb_stripos($name, $term) !== false || mb_stripos($teacher['username'], $term) === false
                    ? $name
                    : $teacher['username'];
                $suggestions[] = ['value' => $value, 'label' => $value === $name ? $label : "$value · $label"];
                if (count($suggestions) === 8) {
                    break;
                }
            }
            echo json_encode($suggestions, JSON_INVALID_UTF8_SUBSTITUTE);
            exit;

        case 'sections':
            $from = 'FROM sections s JOIN grade_levels g ON g.grade_level_id = s.grade_level_id';
            $fields = ['s.section_name' => 's.section_name'];
            $filter('grade', 'g.grade_level', ['7', '8', '9', '10']);
            $filter('year', 's.school_year_id');
            break;

        case 'accounts':
        case 'staff_records':
            $staffRoles = ['School Registrar', 'Teacher', 'Scholarship Coordinator'];
            $from = 'FROM users u JOIN roles r ON r.role_id = u.role_id';
            if ($scope === 'staff_records') {
                $staffRoles[] = 'Enrollment Committee';
                $from .= ' LEFT JOIN staff_profiles sp ON sp.user_id = u.user_id';
            }
            $conditions[] = "r.role_name IN ('" . implode("', '", $staffRoles) . "')";
            $filter('role', 'r.role_name', $staffRoles);
            $staffName = "CONCAT_WS(' ', sp.first_name, NULLIF(sp.middle_name, ''), sp.last_name)";
            $fields = $scope === 'accounts' ? ['u.username' => 'u.username', 'u.email' => 'u.email'] : match (search_filter('search_by')) {
                'id' => ['sp.employee_id' => 'sp.employee_id'],
                'role' => ['r.role_name' => 'r.role_name'],
                'position' => ['sp.position_title' => 'sp.position_title', 'sp.department' => 'sp.department'],
                'username' => ['u.username' => 'u.username'],
                default => [$staffName => $staffName],
            };
            $grade = search_filter('grade');
            if ($scope === 'staff_records' && in_array($grade, ['7', '8', '9', '10'], true)) {
                $conditions[] = "r.role_name = 'Teacher' AND EXISTS (
                    SELECT 1 FROM teacher_section_assignments a
                    JOIN sections sec ON sec.section_id = a.section_id AND sec.school_year_id = a.school_year_id
                    JOIN school_years y ON y.school_year_id = a.school_year_id AND y.status = 'Active'
                    JOIN grade_levels g ON g.grade_level_id = sec.grade_level_id
                    WHERE a.teacher_user_id = u.user_id AND g.grade_level = :grade
                )";
                $params['grade'] = $grade;
            }
            break;

        case 'admin_records':
        case 'registrar_records':
            $from .= ' LEFT JOIN grade_levels g ON g.grade_level_id = s.current_grade_level_id';
            $filter('grade', 'g.grade_level', ['7', '8', '9', '10']);
            if ($scope === 'admin_records') {
                $fields = match (search_filter('search_by')) {
                    'lrn' => ['s.lrn' => 's.lrn'],
                    'username' => ['u.username' => 'u.username'],
                    default => [$studentName => $studentName],
                };
            } else {
                if (search_filter('grade') === 'unassigned') {
                    $conditions[] = 's.current_grade_level_id IS NULL';
                }
                $filter('section', 's.current_section_id');
                $fields["CONCAT_WS(' ', s.last_name, s.first_name)"] = $studentName;
            }
            break;

        case 'enrollment':
            $from .= " JOIN enrollment_applications ea ON ea.student_id = s.student_id
                JOIN grade_levels g ON g.grade_level_id = CASE
                    WHEN ea.enrollment_type = 'Incoming Grade 7'
                    THEN (SELECT grade_level_id FROM grade_levels WHERE grade_level = 7 LIMIT 1)
                    ELSE ea.requested_grade_level_id END";
            $fields = ['ea.lrn' => 'ea.lrn', $studentName => $studentName, $shortName => $studentName,
                's.middle_name' => $studentName, 'u.email' => 'u.email'];
            $filter('status', 'ea.application_status', ['Pending Review', 'Incomplete Requirements', 'Approved', 'Rejected']);
            $filter('grade', 'g.grade_level_id');
            $filter('school_year', 'ea.school_year_id');
            $documentStatus = search_filter('document_status');
            if ($documentStatus === 'Not Available') {
                $conditions[] = "ea.enrollment_type IN ('Incoming Grade 7', 'Transferee', 'Returning')
                    AND NOT EXISTS (SELECT 1 FROM enrollment_documents ed WHERE ed.application_id = ea.application_id
                        AND ed.document_type = 'Old School Card (before moving up)')";
            } elseif ($documentStatus !== '') {
                $legacy = $documentStatus === 'For Verification' ? " OR ed.verification_status IN ('Not Submitted', 'Submitted')" : '';
                $conditions[] = "EXISTS (SELECT 1 FROM enrollment_documents ed WHERE ed.application_id = ea.application_id
                    AND (ed.verification_status = :document_status $legacy))";
                $params['document_status'] = $documentStatus;
            }
            break;

        case 'scholarship_applications':
        case 'scholars':
        case 'masterlist':
        case 'stipends':
            $from .= ' JOIN scholarship_applications sa ON sa.student_id = s.student_id';
            $filter('program', 'sa.program_id');
            if ($scope === 'scholarship_applications') {
                $filter('year', 'sa.school_year_id');
                $filter('status', 'sa.application_status', ['Pending Review', 'For Screening', 'Approved', 'Rejected']);
                $fields[$surnameFirst] = $studentName;
            } elseif ($scope === 'stipends') {
                $from .= ' JOIN stipend_records sr ON sr.scholarship_application_id = sa.scholarship_application_id';
                $filter('status', 'sr.claiming_status', ['Pending Claim', 'Claimed', 'Unclaimed']);
                $fields['sr.recipient_name'] = 'sr.recipient_name';
            } else {
                $conditions[] = "sa.application_status = 'Approved'";
                $filter('school_year', 'sa.school_year_id');
                $filter('grade', 's.current_grade_level_id');
                $filter('section', 's.current_section_id');
                $from .= " LEFT JOIN scholarship_monitoring sm ON sm.monitoring_id = (
                    SELECT latest.monitoring_id FROM scholarship_monitoring latest
                    WHERE latest.scholarship_application_id = sa.scholarship_application_id
                    ORDER BY latest.monitoring_date DESC, latest.monitoring_id DESC LIMIT 1
                )";
                if ($scope === 'masterlist') {
                    $from .= ' JOIN special_programs sp ON sp.program_id = sa.program_id';
                    $conditions[] = "COALESCE(sm.participation_status, 'Not Monitored') <> 'Removed'";
                    $fields['s.contact_number'] = 's.contact_number';
                    $fields['sp.program_name'] = 'sp.program_name';
                }
                if ($scope === 'masterlist' && search_filter('participation') === 'Not Monitored') {
                    $conditions[] = 'sm.participation_status IS NULL';
                } else {
                    $filter('participation', 'sm.participation_status', ['Qualified', 'Currently Enrolled', 'Removed']);
                }
                if ($scope === 'scholars' && search_filter('status') === 'Not Monitored') {
                    $conditions[] = 'sm.monitoring_id IS NULL';
                } elseif ($scope === 'scholars') {
                    $filter('status', 'sm.renewal_eligibility', ['Eligible', 'Not Eligible', 'Pending']);
                }
            }
            if ($scope !== 'scholarship_applications') {
                unset($fields[$shortName]);
                $fields['s.first_name'] = $studentName;
                $fields['s.last_name'] = $studentName;
                if ($scope !== 'stipends') {
                    $fields['s.middle_name'] = $studentName;
                }
            }
            break;
    }

    // Prefer a matching identifier when it is what the user typed, otherwise use the display name.
    $matches = [];
    $values = [];
    foreach ($fields as $column => $value) {
        $index = count($matches);
        $matches[] = "$column LIKE :match$index ESCAPE '!'";
        $values[] = "WHEN $column LIKE :value$index ESCAPE '!' THEN $value";
        $params["match$index"] = $pattern;
        $params["value$index"] = $pattern;
    }
    $conditions[] = '(' . implode(' OR ', $matches) . ')';
    $where = implode(' AND ', $conditions);
    $valueSql = implode(' ', $values);
    $query = $pdo->prepare("SELECT DISTINCT CASE $valueSql END AS value $from WHERE $where ORDER BY value LIMIT 8");
    $query->execute($params);
    $suggestions = [];
    foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $value) {
        if ($value !== null && $value !== '') {
            $suggestions[] = ['value' => (string) $value, 'label' => (string) $value];
        }
    }
    echo json_encode($suggestions, JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('Search suggestions: ' . $exception->getMessage());
    http_response_code(500);
    echo '[]';
}
