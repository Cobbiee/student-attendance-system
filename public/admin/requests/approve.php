<?php
/**
 * Approve Correction Request
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = $_POST['request_id'] ?? null;
    $remarks = $_POST['remarks'] ?? '';
    
    if ($requestId) {
        require_once __DIR__ . '/../../app/Models/CorrectionRequest.php';
        $model = new CorrectionRequest();
        
        if ($model->approve($requestId, Auth::id(), $remarks)) {
            $_SESSION['success'] = 'Request approved and attendance record updated.';
            
            // Log Action
            Auth::logAction('approve_correction', 'correction_requests', $requestId, "Approved correction request. Remarks: $remarks");
            
        } else {
            $_SESSION['error'] = 'Failed to approve request.';
        }
    }
    
    header('Location: /admin/requests/index.php');
    exit;
}
