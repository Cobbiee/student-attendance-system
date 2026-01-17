<?php
/**
 * Submit Correction Request
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireTutor();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendanceId = $_POST['attendance_id'] ?? null;
    $proposedStatus = $_POST['proposed_status'] ?? null;
    $reason = trim($_POST['reason'] ?? '');
    
    if (!$attendanceId || !$proposedStatus || empty($reason)) {
        $_SESSION['error'] = 'All fields are required.';
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
    
    $db = Database::getInstance();
    
    // Validate record exists and belongs to tutor (or allowed)
    $record = $db->fetchOne("SELECT * FROM attendance_records WHERE attendance_id = ?", [$attendanceId]);
    
    if (!$record) {
        $_SESSION['error'] = 'Record not found.';
        header('Location: /tutor/attendance/history.php');
        exit;
    }
    
    // Create Request
    require_once __DIR__ . '/../../app/Models/CorrectionRequest.php';
    $model = new CorrectionRequest();
    
    try {
        $model->create([
            'attendance_id' => $attendanceId,
            'requester_id' => Auth::id(),
            'current_status' => $record['attendance_status'],
            'proposed_status' => $proposedStatus,
            'reason' => $reason
        ]);
        
        $_SESSION['success'] = 'Correction request submitted successfully.';
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to submit request: ' . $e->getMessage();
    }
    
    header('Location: /tutor/requests/index.php');
    exit;
}
