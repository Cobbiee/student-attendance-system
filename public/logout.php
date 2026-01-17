<?php
/**
 * Logout
 * Terminates user session and redirects to login
 */

require_once __DIR__ . '/../app/bootstrap.php';

Auth::logout();
redirect('/login.php');
