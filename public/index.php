<?php
/**
 * Application Entry Point
 * Redirects to login or dashboard based on authentication status
 */

require_once __DIR__ . '/../app/bootstrap.php';

// Redirect to appropriate page based on authentication
if (!Auth::check()) {
    redirect('/login.php');
} else {
    $role = Auth::role();
    redirect($role === 'administrator' ? '/admin/dashboard.php' : '/tutor/dashboard.php');
}
