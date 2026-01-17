<?php

require_once __DIR__ . '/Model.php';

class CorrectionRequest extends Model {
    protected $table = 'correction_requests';
    protected $primaryKey = 'request_id';
    
    /**
     * Create a new correction request
     */
    public function create($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['status'] = 'pending';
        
        $sql = "INSERT INTO {$this->table} 
                (attendance_id, requester_id, current_status, proposed_status, reason, status, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $this->db->execute($sql, [
            $data['attendance_id'],
            $data['requester_id'],
            $data['current_status'],
            $data['proposed_status'],
            $data['reason'],
            $data['status'],
            $data['created_at'],
            $data['updated_at']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Approve a request
     */
    public function approve($requestId, $reviewerId, $remarks = '') {
        $request = $this->find($requestId);
        if (!$request || $request['status'] !== 'pending') {
            return false;
        }
        
        $this->db->beginTransaction();
        
        try {
            // 1. Update Request Status
            $sql = "UPDATE {$this->table} 
                    SET status = 'approved', 
                        reviewer_id = ?, 
                        admin_remarks = ?, 
                        reviewed_at = NOW(), 
                        updated_at = NOW() 
                    WHERE request_id = ?";
            
            $this->db->execute($sql, [$reviewerId, $remarks, $requestId]);
            
            // 2. Update Attendance Record
            $sql = "UPDATE attendance_records 
                    SET attendance_status = ?, 
                        edited_at = NOW(), 
                        edited_by = ?, 
                        remarks = CONCAT(COALESCE(remarks, ''), ' [Correction Approved: ', ? , ']')
                    WHERE attendance_id = ?";
            
            $this->db->execute($sql, [
                $request['proposed_status'], 
                $reviewerId, 
                $remarks, 
                $request['attendance_id']
            ]);
            
            // Notification
            $this->notifyRequester($request, 'approved', $remarks);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
    
    /**
     * Reject a request
     */
    public function reject($requestId, $reviewerId, $remarks = '') {
        $sql = "UPDATE {$this->table} 
                SET status = 'rejected', 
                    reviewer_id = ?, 
                    admin_remarks = ?, 
                    reviewed_at = NOW(), 
                    updated_at = NOW() 
                WHERE request_id = ?";
        
        $result = $this->db->execute($sql, [$reviewerId, $remarks, $requestId]);
        
        if ($result) {
            $request = $this->find($requestId);
            $this->notifyRequester($request, 'rejected', $remarks);
        }
        
        return $result;
    }
    
    /**
     * Send email notification
     */
    private function notifyRequester($request, $status, $remarks) {
        $sql = "SELECT u.email, u.full_name, s.first_name, s.last_name, c.course_code
                FROM users u
                JOIN correction_requests cr ON cr.requester_id = u.user_id
                JOIN attendance_records ar ON cr.attendance_id = ar.attendance_id
                JOIN students s ON ar.student_id = s.student_id
                JOIN courses c ON ar.course_id = c.course_id
                WHERE cr.request_id = ?";
                
        $data = $this->db->fetchOne($sql, [$request['request_id']]);
        
        if ($data && Email::isEnabled()) {
            Email::sendCorrectionStatusEmail(
                $data['email'],
                $data['full_name'],
                $data['first_name'] . ' ' . $data['last_name'],
                $data['course_code'],
                $status,
                $remarks
            );
        }
    }
    
    /**
     * Get pending requests with details
     */
    public function getPendingRequests() {
        $sql = "SELECT cr.*, 
                       u.full_name as requester_name,
                       s.first_name, s.last_name, s.student_number,
                       c.course_name, c.course_code,
                       ar.attendance_date
                FROM {$this->table} cr
                JOIN users u ON cr.requester_id = u.user_id
                JOIN attendance_records ar ON cr.attendance_id = ar.attendance_id
                JOIN students s ON ar.student_id = s.student_id
                JOIN courses c ON ar.course_id = c.course_id
                WHERE cr.status = 'pending'
                ORDER BY cr.created_at ASC";
                
        return $this->db->fetchAll($sql);
    }

    /**
     * Get requests by requester
     */
    public function getRequestsByUserId($userId) {
        $sql = "SELECT cr.*, 
                       s.first_name, s.last_name,
                       c.course_code,
                       ar.attendance_date
                FROM {$this->table} cr
                JOIN attendance_records ar ON cr.attendance_id = ar.attendance_id
                JOIN students s ON ar.student_id = s.student_id
                JOIN courses c ON ar.course_id = c.course_id
                WHERE cr.requester_id = ?
                ORDER BY cr.created_at DESC";
                
        return $this->db->fetchAll($sql, [$userId]);
    }
}
