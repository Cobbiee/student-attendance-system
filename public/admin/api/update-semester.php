<?php
/**
 * API endpoint for updating semesters via AJAX
 */
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$db = Database::getInstance();
$errors = [];

// CSRF validation
if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

// Get semester ID
$semesterId = $_POST['semester_id'] ?? '';
if (empty($semesterId)) {
    echo json_encode(['success' => false, 'message' => 'Semester ID is required.']);
    exit;
}

// Verify semester exists
$semesterData = $db->fetchOne("SELECT * FROM semesters WHERE semester_id = ?", [$semesterId]);
if (!$semesterData) {
    echo json_encode(['success' => false, 'message' => 'Semester not found.']);
    exit;
}

// Get and sanitize form data
$formData['academic_year_id'] = $_POST['academic_year_id'] ?? '';
$formData['semester_code'] = sanitize($_POST['semester_code'] ?? '');
$formData['semester_name'] = sanitize($_POST['semester_name'] ?? '');
$formData['start_date'] = $_POST['start_date'] ?? '';
$formData['end_date'] = $_POST['end_date'] ?? '';
$formData['is_current'] = isset($_POST['is_current']);
$formData['status'] = $_POST['status'] ?? 'active';

// Validation
if (empty($formData['academic_year_id'])) {
    $errors[] = 'Academic year is required.';
}

if (empty($formData['semester_code'])) {
    $errors[] = 'Semester code is required.';
}

if (empty($formData['semester_name'])) {
    $errors[] = 'Semester name is required.';
}

if (empty($formData['start_date'])) {
    $errors[] = 'Start date is required.';
} elseif (!DateTime::createFromFormat('Y-m-d', $formData['start_date'])) {
    $errors[] = 'Invalid start date format.';
}

if (empty($formData['end_date'])) {
    $errors[] = 'End date is required.';
} elseif (!DateTime::createFromFormat('Y-m-d', $formData['end_date'])) {
    $errors[] = 'Invalid end date format.';
} elseif (strtotime($formData['end_date']) < strtotime($formData['start_date'])) {
    $errors[] = 'End date must be after start date.';
}

// Check for duplicate semester code
if (empty($errors) && $formData['semester_code'] !== $semesterData['semester_code']) {
    $existing = $db->fetchOne(
        "SELECT semester_id FROM semesters WHERE semester_code = ? AND semester_id != ?",
        [$formData['semester_code'], $semesterId]
    );
    if ($existing) {
        $errors[] = 'Semester code already exists.';
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    // If setting as current, unset other current semesters
    if ($formData['is_current']) {
        $db->execute("UPDATE semesters SET is_current = FALSE WHERE is_current = TRUE AND semester_id != ?", [$semesterId]);
    }

    $db->execute(
        "UPDATE semesters 
         SET academic_year_id = ?, semester_code = ?, semester_name = ?, start_date = ?, end_date = ?, is_current = ?, status = ?
         WHERE semester_id = ?",
        [
            $formData['academic_year_id'],
            $formData['semester_code'],
            $formData['semester_name'],
            $formData['start_date'],
            $formData['end_date'],
            $formData['is_current'],
            $formData['status'],
            $semesterId
        ]
    );

    Auth::logAction('update', 'semesters', $semesterId, "Updated semester: {$formData['semester_name']}");

    echo json_encode([
        'success' => true,
        'message' => "Semester '{$formData['semester_name']}' has been updated successfully!"
    ]);

} catch (Exception $e) {
    error_log("Semester update error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update semester. Please try again.'
    ]);
}
