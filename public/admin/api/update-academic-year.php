<?php
/**
 * API endpoint for updating academic years via AJAX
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

// Get year ID
$yearId = $_POST['year_id'] ?? '';
if (empty($yearId)) {
    echo json_encode(['success' => false, 'message' => 'Academic year ID is required.']);
    exit;
}

// Verify year exists
$yearData = $db->fetchOne("SELECT * FROM academic_years WHERE academic_year_id = ?", [$yearId]);
if (!$yearData) {
    echo json_encode(['success' => false, 'message' => 'Academic year not found.']);
    exit;
}

// Get and sanitize form data
$formData['year_code'] = sanitize($_POST['year_code'] ?? '');
$formData['year_name'] = sanitize($_POST['year_name'] ?? '');
$formData['start_date'] = $_POST['start_date'] ?? '';
$formData['end_date'] = $_POST['end_date'] ?? '';
$formData['is_current'] = isset($_POST['is_current']);
$formData['status'] = $_POST['status'] ?? 'active';

// Validation
if (empty($formData['year_code'])) {
    $errors[] = 'Year code is required.';
}

if (empty($formData['year_name'])) {
    $errors[] = 'Year name is required.';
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

// Check for duplicate year code
if (empty($errors) && $formData['year_code'] !== $yearData['year_code']) {
    $existing = $db->fetchOne(
        "SELECT academic_year_id FROM academic_years WHERE year_code = ? AND academic_year_id != ?",
        [$formData['year_code'], $yearId]
    );
    if ($existing) {
        $errors[] = 'Year code already exists.';
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    // If setting as current, unset other current years
    if ($formData['is_current']) {
        $db->execute("UPDATE academic_years SET is_current = FALSE WHERE is_current = TRUE AND academic_year_id != ?", [$yearId]);
    }

    $db->execute(
        "UPDATE academic_years 
         SET year_code = ?, year_name = ?, start_date = ?, end_date = ?, is_current = ?, status = ?
         WHERE academic_year_id = ?",
        [
            $formData['year_code'],
            $formData['year_name'],
            $formData['start_date'],
            $formData['end_date'],
            $formData['is_current'],
            $formData['status'],
            $yearId
        ]
    );

    Auth::logAction('update', 'academic_years', $yearId, "Updated academic year: {$formData['year_name']}");

    echo json_encode([
        'success' => true,
        'message' => "Academic year '{$formData['year_name']}' has been updated successfully!"
    ]);

} catch (Exception $e) {
    error_log("Academic year update error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update academic year. Please try again.'
    ]);
}
