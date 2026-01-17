<?php
/**
 * API endpoint for creating class groups via AJAX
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
$formData = [];

// CSRF validation
if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

// Get and sanitize form data
$formData['group_code'] = sanitize($_POST['group_code'] ?? '');
$formData['class_group_name'] = sanitize($_POST['class_group_name'] ?? '');
$formData['programme_id'] = $_POST['programme_id'] ?? '';
$formData['level_id'] = $_POST['level_id'] ?? '';
$formData['academic_year_id'] = $_POST['academic_year_id'] ?? '';
$formData['status'] = $_POST['status'] ?? 'active';

// Validation
if (empty($formData['group_code'])) {
    $errors[] = 'Group code is required.';
}

if (empty($formData['class_group_name'])) {
    $errors[] = 'Class group name is required.';
}

if (empty($formData['programme_id'])) {
    $errors[] = 'Programme is required.';
}

if (empty($formData['level_id'])) {
    $errors[] = 'Level is required.';
}

if (empty($formData['academic_year_id'])) {
    $errors[] = 'Academic year is required.';
}

// Check for duplicate group code
if (empty($errors)) {
    $existing = $db->fetchOne(
        "SELECT class_group_id FROM class_groups WHERE group_code = ?",
        [$formData['group_code']]
    );
    if ($existing) {
        $errors[] = 'Group code already exists.';
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    $db->execute(
        "INSERT INTO class_groups (group_code, class_group_name, programme_id, level_id, academic_year_id, status) 
         VALUES (?, ?, ?, ?, ?, ?)",
        [
            $formData['group_code'],
            $formData['class_group_name'],
            $formData['programme_id'],
            $formData['level_id'],
            $formData['academic_year_id'],
            $formData['status']
        ]
    );

    Auth::logAction('create', 'class_groups', $db->getConnection()->lastInsertId(), 
                   "Created class group: {$formData['class_group_name']}");

    echo json_encode([
        'success' => true,
        'message' => "Class group '{$formData['class_group_name']}' has been created successfully!"
    ]);

} catch (Exception $e) {
    error_log("Class group creation error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create class group. Please try again.'
    ]);
}
