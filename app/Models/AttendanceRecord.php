<?php
/**
 * AttendanceRecord Model
 */

require_once __DIR__ . '/Model.php';

class AttendanceRecord extends Model {
    protected $table = 'attendance_records';
    protected $primaryKey = 'attendance_id';
    
    /**
     * Mark attendance for a student
     */
    public function markAttendance($data) {
        // Check if attendance already exists for this student, course, and date
        $existing = $this->db->fetchOne(
            "SELECT attendance_id FROM {$this->table} 
             WHERE student_id = ? AND course_id = ? AND attendance_date = ?",
            [$data['student_id'], $data['course_id'], $data['attendance_date']]
        );
        
        if ($existing) {
            // Update existing record
            return $this->update($existing['attendance_id'], $data);
        } else {
            // Create new record
            return $this->create($data);
        }
    }
    
    /**
     * Check if attendance is locked
     */
    public function isLocked($attendanceId) {
        $record = $this->find($attendanceId);
        return $record && $record['is_locked'];
    }
    
    /**
     * Get attendance by course and date
     */
    public function getByCourseAndDate($courseId, $date) {
        $sql = "SELECT ar.*, CONCAT(s.first_name, ' ', s.last_name) as student_name, s.student_number
                FROM {$this->table} ar
                JOIN students s ON ar.student_id = s.student_id
                WHERE ar.course_id = ? AND ar.attendance_date = ?
                ORDER BY s.first_name, s.last_name";
        return $this->db->fetchAll($sql, [$courseId, $date]);
    }
    
    /**
     * Calculate attendance percentage for a student
     */
    public function getStudentAttendancePercentage($studentId, $courseId = null) {
        $sql = "SELECT 
                    COUNT(*) as total_sessions,
                    SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present_count
                FROM {$this->table}
                WHERE student_id = ?";
        $params = [$studentId];
        
        if ($courseId) {
            $sql .= " AND course_id = ?";
            $params[] = $courseId;
        }
        
        $result = $this->db->fetchOne($sql, $params);
        
        if ($result['total_sessions'] == 0) {
            return 0;
        }
        
        return ($result['present_count'] / $result['total_sessions']) * 100;
    }
}
