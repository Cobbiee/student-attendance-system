<?php
/**
 * User Model
 */

require_once __DIR__ . '/Model.php';

class User extends Model {
    protected $table = 'users';
    protected $primaryKey = 'user_id';
    
    /**
     * Get all active tutors
     */
    public function getTutors() {
        return $this->all(['role' => 'tutor', 'status' => 'active']);
    }
    
    /**
     * Get all administrators
     */
    public function getAdministrators() {
        return $this->all(['role' => 'administrator', 'status' => 'active']);
    }
    
    /**
     * Create a new user with password hashing
     */
    public function createUser($data) {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
            unset($data['password']);
        }
        return $this->create($data);
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? LIMIT 1";
        return $this->db->fetchOne($sql, [$email]);
    }
}
