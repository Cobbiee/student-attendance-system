<?php
/**
 * Task Model
 */

require_once __DIR__ . '/Model.php';

class Task extends Model {
    protected $table = 'tasks';
    protected $primaryKey = 'task_id';
    
    /**
     * Get tasks assigned to a specific tutor
     */
    public function getAssignedTasks($tutorId, $status = null) {
        $sql = "SELECT t.*, u.full_name as created_by_name 
                FROM {$this->table} t 
                JOIN users u ON t.created_by = u.user_id 
                WHERE t.assigned_to = ?";
        $params = [$tutorId];
        
        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY t.due_date ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get tasks created by an admin
     */
    public function getCreatedTasks($adminId, $status = null) {
        $sql = "SELECT t.*, u.full_name as assigned_to_name 
                FROM {$this->table} t 
                JOIN users u ON t.assigned_to = u.user_id 
                WHERE t.created_by = ?";
        $params = [$adminId];
        
        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Acknowledge a task
     */
    public function acknowledge($taskId, $tutorId) {
        $sql = "UPDATE {$this->table} 
                SET status = 'acknowledged', acknowledged_at = CURRENT_TIMESTAMP 
                WHERE task_id = ? AND assigned_to = ? AND status = 'assigned'";
        return $this->db->query($sql, [$taskId, $tutorId]);
    }

    /**
     * Mark task as submitted (internal update when submission happens)
     */
    public function markAsSubmitted($taskId) {
        $sql = "UPDATE {$this->table} 
                SET status = 'submitted' 
                WHERE task_id = ?";
        return $this->db->query($sql, [$taskId]);
    }
    
    /**
     * Mark task as completed
     */
    public function markAsCompleted($taskId) {
        $sql = "UPDATE {$this->table} 
                SET status = 'completed', completed_at = CURRENT_TIMESTAMP 
                WHERE task_id = ?";
        return $this->db->query($sql, [$taskId]);
    }
}
