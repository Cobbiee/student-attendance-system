<?php
/**
 * API endpoint for updating levels via AJAX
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

// Get level ID
$levelId = $_POST['level_id'] ?? '';
if (empty($levelId)) {
    echo json_encode(['success' => false, 'message' => 'Level ID is required.']);
    exit;
}

// Verify level exists
$levelData = $db->fetchOne("SELECT * FROM levels WHERE level_id = ?", [$levelId]);
if (!$levelData) {
    echo json_encode(['success' => false, 'message' => 'Level not found.']);
    exit;
}

// Get and sanitize form data
$formData['level_code'] = sanitize($_POST['level_code'] ?? '');
$formData['level_name'] = sanitize($_POST['level_name'] ?? '');
$formData['level_order'] = $_POST['level_order'] ?? '';

// Validation
if (empty($formData['level_code'])) {
    $errors[] = 'Level code is required.';
}

if (empty($formData['level_name'])) {
    $errors[] = 'Level name is required.';
}

if (empty($formData['level_order'])) {
    $errors[] = 'Level order is required.';
} elseif (!is_numeric($formData['level_order']) || $formData['level_order'] < 1) {
    $errors[] = 'Level order must be a positive number.';
}

// Check for duplicate level code
if (empty($errors) && $formData['level_code'] !== $levelData['level_code']) {
    $existing = $db->fetchOne(
        "SELECT level_id FROM levels WHERE level_code = ? AND level_id != ?",
        [$formData['level_code'], $levelId]
    );
    if ($existing) {
        $errors[] = 'Level code already exists.';
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    $db->execute(
        "UPDATE levels SET level_code = ?, level_name = ?, level_order = ? WHERE level_id = ?",
        [$formData['level_code'], $formData['level_name'], $formData['level_order'], $levelId]
    );

    Auth::logAction('update', 'levels', $levelId, "Updated level: {$formData['level_name']}");

    echo json_encode([
        'success' => true,
        'message' => "Level '{$formData['level_name']}' has been updated successfully!"
    ]);

} catch (Exception $e) {
    error_log("Level update error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update level. Please try again.'
    ]);
}
