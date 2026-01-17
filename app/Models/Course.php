<?php
/**
 * Course Model
 */

require_once __DIR__ . '/Model.php';

class Course extends Model {
    protected $table = 'courses';
    protected $primaryKey = 'course_id';
    
    /**
     * Get all active courses
     */
    public function getActive() {
        return $this->all(['status' => 'active']);
    }
    
    /**
     * Get courses by programme
     */
    public function getByProgramme($programmeId) {
        return $this->all(['programme_id' => $programmeId, 'status' => 'active']);
    }
    
    /**
     * Get course with details
     */
    public function getWithDetails($courseId) {
        $sql = "SELECT c.*, p.programme_name, l.level_name, s.semester_name
                FROM {$this->table} c
                LEFT JOIN programmes p ON c.programme_id = p.programme_id
                LEFT JOIN levels l ON c.level_id = l.level_id
                LEFT JOIN semesters s ON c.semester_id = s.semester_id
                WHERE c.course_id = ?";
        return $this->db->fetchOne($sql, [$courseId]);
    }
}
