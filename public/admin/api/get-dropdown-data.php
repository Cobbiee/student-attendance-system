<?php
/**
 * API endpoint to fetch dropdown data for modals
 */
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$db = Database::getInstance();
$type = $_GET['type'] ?? '';

try {
    switch ($type) {
        case 'academic_years':
            $data = $db->fetchAll(
                "SELECT academic_year_id, year_name, year_code 
                 FROM academic_years 
                 WHERE status = 'active' 
                 ORDER BY start_date DESC"
            );
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'programmes':
            $data = $db->fetchAll(
                "SELECT programme_id, programme_name, programme_code 
                 FROM programmes 
                 WHERE status = 'active' 
                 ORDER BY programme_name ASC"
            );
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'levels':
            $data = $db->fetchAll(
                "SELECT level_id, level_name, level_code 
                 FROM levels 
                 ORDER BY level_order ASC"
            );
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'next_level_order':
            $result = $db->fetchOne("SELECT COALESCE(MAX(level_order), 0) + 1 as next_order FROM levels");
            echo json_encode(['success' => true, 'next_order' => $result['next_order']]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid type']);
            break;
    }
} catch (Exception $e) {
    error_log("Dropdown data fetch error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to fetch data']);
}
