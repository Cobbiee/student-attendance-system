<?php
/**
 * Student Model
 */

require_once __DIR__ . '/Model.php';

class Student extends Model {
    protected $table = 'students';
    protected $primaryKey = 'student_id';
    
    /**
     * Get all active students
     */
    public function getActive() {
        return $this->all(['enrollment_status' => 'active']);
    }
    
    /**
     * Get students by class group
     */
    public function getByClassGroup($classGroupId) {
        return $this->all(['class_group_id' => $classGroupId, 'enrollment_status' => 'active']);
    }
    
    /**
     * Get students by programme
     */
    public function getByProgramme($programmeId) {
        return $this->all(['programme_id' => $programmeId, 'enrollment_status' => 'active']);
    }
    
    /**
     * Get student with related data
     */
    public function getWithDetails($studentId) {
        $sql = "SELECT s.*, CONCAT(s.first_name, ' ', s.last_name) AS full_name,
                       p.programme_name, l.level_name, cg.class_group_name
                FROM {$this->table} s
                LEFT JOIN programmes p ON s.programme_id = p.programme_id
                LEFT JOIN levels l ON s.level_id = l.level_id
                LEFT JOIN class_groups cg ON s.class_group_id = cg.class_group_id
                WHERE s.student_id = ?";
        return $this->db->fetchOne($sql, [$studentId]);
    }
}
