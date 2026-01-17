<?php
/**
 * Task Submission Model
 */

require_once __DIR__ . '/Model.php';

class TaskSubmission extends Model {
    protected $table = 'task_submissions';
    protected $primaryKey = 'submission_id';
    
    /**
     * Get submissions for a task
     */
    public function getByTask($taskId) {
        $sql = "SELECT s.*, u.full_name as submitted_by_name 
                FROM {$this->table} s 
                JOIN users u ON s.submitted_by = u.user_id 
                WHERE s.task_id = ? 
                ORDER BY s.version DESC";
        return $this->db->fetchAll($sql, [$taskId]);
    }
    
    /**
     * Create a new submission and update task status
     */
    public function submit($data) {
        // Get current version count
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE task_id = ?";
        $result = $this->db->fetchOne($sql, [$data['task_id']]);
        $version = ($result['count'] ?? 0) + 1;
        
        $data['version'] = $version;
        $submissionId = $this->create($data);
        
        // Update task status
        if ($submissionId) {
            require_once __DIR__ . '/Task.php';
            $taskModel = new Task();
            $taskModel->markAsSubmitted($data['task_id']);
        }
        
        return $submissionId;
    }

    /**
     * Review submission
     */
    public function review($submissionId, $adminId, $status, $feedback) {
        $sql = "UPDATE {$this->table} 
                SET status = ?, feedback = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP 
                WHERE submission_id = ?";
        return $this->db->query($sql, [$status, $feedback, $adminId, $submissionId]);
    }
}
