<?php
/**
 * Programme Model
 */

require_once __DIR__ . '/Model.php';

class Programme extends Model {
    protected $table = 'programmes';
    protected $primaryKey = 'programme_id';
    
    /**
     * Get all active programmes
     */
    public function getActive() {
        return $this->all(['status' => 'active']);
    }
}
