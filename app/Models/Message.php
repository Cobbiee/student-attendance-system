<?php
/**
 * Message Model
 */

require_once __DIR__ . '/Model.php';

class Message extends Model {
    protected $table = 'messages';
    protected $primaryKey = 'message_id';
    
    /**
     * Get conversation between two users or inbox
     */
    public function getInbox($userId) {
        $sql = "SELECT m.*, u.full_name as sender_name 
                FROM {$this->table} m 
                JOIN users u ON m.sender_id = u.user_id 
                WHERE m.receiver_id = ? 
                ORDER BY m.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Get unread count
     */
    public function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE receiver_id = ? AND is_read = FALSE";
        $result = $this->db->fetchOne($sql, [$userId]);
        return $result['count'] ?? 0;
    }
    
    /**
     * Send a message
     */
    public function sendMessage($data) {
        return $this->create($data);
    }
    
    /**
     * Mark message as read
     */
    public function markAsRead($messageId, $userId) {
        $sql = "UPDATE {$this->table} 
                SET is_read = TRUE 
                WHERE message_id = ? AND receiver_id = ?";
        return $this->db->query($sql, [$messageId, $userId]);
    }
    
    /**
     * Get thread
     */
    public function getThread($messageId) {
        // Simple implementation: get message and its parent, or children
        // For now, let's just get the single message details
        $sql = "SELECT m.*, s.full_name as sender_name, r.full_name as receiver_name 
                FROM {$this->table} m 
                JOIN users s ON m.sender_id = s.user_id 
                JOIN users r ON m.receiver_id = r.user_id 
                WHERE m.message_id = ?";
        return $this->db->fetchOne($sql, [$messageId]);
    }
}
