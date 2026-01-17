<?php
/**
 * Reject Correction Request
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = $_POST['request_id'] ?? null;
    $remarks = $_POST['remarks'] ?? '';
    
    if ($requestId) {
        require_once __DIR__ . '/../../app/Models/CorrectionRequest.php';
        $model = new CorrectionRequest();
        
        if ($model->reject($requestId, Auth::id(), $remarks)) {
            $_SESSION['success'] = 'Request rejected.';
            
            // Log Action
            Auth::logAction('reject_correction', 'correction_requests', $requestId, "Rejected correction request. Remarks: $remarks");
            
        } else {
            $_SESSION['error'] = 'Failed to reject request.';
        }
    }
    
    header('Location: /admin/requests/index.php');
    exit;
}
