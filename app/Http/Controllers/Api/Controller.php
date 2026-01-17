<?php

class Controller {
    protected $db;
    protected $input;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->input = json_decode(file_get_contents('php://input'), true) ?? [];
    }

    protected function json($data, $status = 200) {
        // Ensure no output before this
        if (ob_get_length()) ob_clean();
        
        http_response_code($status);
        echo json_encode($data);
        exit;
    }
    
    protected function error($message, $status = 400) {
        $this->json(['status' => 'error', 'message' => $message], $status);
    }
}
