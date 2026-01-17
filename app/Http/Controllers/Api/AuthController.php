<?php

require_once __DIR__ . '/Controller.php';

class AuthController extends Controller {

    public function login() {
        $data = $this->input;
        
        if (empty($data['email']) || empty($data['password'])) {
            $this->error('Email and password required');
        }

        $result = Auth::attempt($data['email'], $data['password']);
        
        if ($result['success']) {
            // Check for 2FA requirement
            if ($result['requires_2fa'] ?? false) {
                 $this->json([
                    'status' => 'requires_2fa',
                    'message' => 'Two-Factor Authentication required',
                    'temp_token' => session_id() // Session now holds 2fa_user_id
                ]);
            }

            // For now, return Session ID as token (Simple Monolith approach)
            // In a real API, generate a JWT here.
            $token = session_id(); 
            
            $this->json([
                'status' => 'success',
                'token' => $token,
                'user' => [
                    'id' => Auth::id(),
                    'role' => Auth::role(),
                    'name' => $_SESSION['user_name'] ?? 'User'
                ]
            ]);
        } else {
            $this->error($result['message'] ?? 'Invalid credentials', 401);
        }
    }
}
