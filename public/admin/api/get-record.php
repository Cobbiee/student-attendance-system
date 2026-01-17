<?php
/**
 * API endpoint to fetch single record data for editing
 */
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

// Apply Rate Limiting: 60 requests per minute
RateLimiter::throttle(60, 60);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$db = Database::getInstance();
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

if (empty($type) || empty($id)) {
    echo json_encode(['success' => false, 'message' => 'Type and ID are required']);
    exit;
}

try {
    switch ($type) {
        case 'academic_year':
            $data = $db->fetchOne(
                "SELECT * FROM academic_years WHERE academic_year_id = ?",
                [$id]
            );
            break;

        case 'semester':
            $data = $db->fetchOne(
                "SELECT * FROM semesters WHERE semester_id = ?",
                [$id]
            );
            break;

        case 'level':
            $data = $db->fetchOne(
                "SELECT * FROM levels WHERE level_id = ?",
                [$id]
            );
            break;

        case 'class_group':
            $data = $db->fetchOne(
                "SELECT * FROM class_groups WHERE class_group_id = ?",
                [$id]
            );
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid type']);
            exit;
    }

    if ($data) {
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Record not found']);
    }
} catch (Exception $e) {
    error_log("Get record error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to fetch record']);
}
