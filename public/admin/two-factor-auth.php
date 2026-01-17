<?php
/**
 * Two-Factor Authentication Redirect
 * Redirects to the main settings page where 2FA is now integrated
 */

require_once __DIR__ . '/../../app/bootstrap.php';

// Redirect to settings page with 2FA section anchor
header('Location: /admin/settings.php#two-factor');
exit;
