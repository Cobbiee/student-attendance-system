<?php
/**
 * Delete User Handler
 * Handles user deletion with safety checks
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$currentUser = Auth::user();
$userModel = new User();
$db = Database::getInstance();

// Get user ID from URL
$userId = $_GET['id'] ?? null;

if (!$userId) {
    $_SESSION['error'] = 'No user ID provided.';
    redirect('/admin/users.php');
}

// Prevent self-deletion
if ($userId == $currentUser['user_id']) {
    $_SESSION['error'] = 'You cannot delete your own account.';
    redirect('/admin/users.php');
}

// Get user data
$userData = $userModel->find($userId);

if (!$userData) {
    $_SESSION['error'] = 'User not found.';
    redirect('/admin/users.php');
}

// Check if this is a confirmation request (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect('/admin/users.php');
    }
    
    try {
        // Check for related records
        $hasAttendanceRecords = $db->fetchOne(
            "SELECT COUNT(*) as count FROM attendance_records WHERE tutor_id = ?",
            [$userId]
        )['count'] > 0;
        
        if ($hasAttendanceRecords) {
            // Soft delete - just mark as inactive rather than full deletion
            $userModel->update($userId, ['status' => 'deleted']);
            Auth::logAction('soft_delete', 'users', $userId, "Soft deleted user (has attendance records): {$userData['full_name']}");
            $_SESSION['success'] = "User '{$userData['full_name']}' has been deactivated (attendance records preserved).";
        } else {
            // Hard delete - no related records
            $userModel->delete($userId);
            Auth::logAction('delete', 'users', $userId, "Deleted user: {$userData['full_name']}");
            $_SESSION['success'] = "User '{$userData['full_name']}' has been permanently deleted.";
        }
        
        redirect('/admin/users.php');
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete user. Please try again.';
        redirect('/admin/users.php');
    }
}

// Show confirmation page for GET request
$pageTitle = 'Delete User';

// Check for related records to inform user
$attendanceCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM attendance_records WHERE tutor_id = ?",
    [$userId]
)['count'] ?? 0;

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>

        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb">
                        <a href="/admin/dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/admin/users.php">Users</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Delete</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-trash-alt" style="color: var(--color-error);"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Confirm deletion of user account</p>
                </div>
            </div>

            <div class="delete-confirmation-container">
                <div class="content-card card-danger-border">
                    <div class="card-header card-header-danger">
                        <span><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</span>
                    </div>
                    <div class="card-body">
                        <div class="user-info-box">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="user-details">
                                <h3><?= htmlspecialchars($userData['full_name']) ?></h3>
                                <p class="user-email"><?= htmlspecialchars($userData['email']) ?></p>
                                <span class="badge <?= $userData['role'] === 'administrator' ? 'badge-error' : 'badge-info' ?>">
                                    <?= strtoupper($userData['role']) ?>
                                </span>
                                <span class="badge <?= $userData['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                                    <?= strtoupper($userData['status']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="warning-message">
                            <i class="fas fa-exclamation-circle"></i>
                            <div>
                                <strong>Warning:</strong> You are about to delete this user account. 
                                <?php if ($attendanceCount > 0): ?>
                                    <br><br>
                                    <span class="text-warning">
                                        <i class="fas fa-info-circle"></i>
                                        This user has <strong><?= number_format($attendanceCount) ?></strong> attendance record(s). 
                                        The user will be <strong>deactivated</strong> instead of deleted to preserve data integrity.
                                    </span>
                                <?php else: ?>
                                    <br><br>
                                    <span class="text-danger">
                                        This action is <strong>permanent</strong> and cannot be undone.
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST" action="" class="delete-form">
                            <?= csrf_field() ?>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-danger btn-lg">
                                    <i class="fas fa-trash"></i> 
                                    <?= $attendanceCount > 0 ? 'Deactivate User' : 'Delete User' ?>
                                </button>
                                <a href="/admin/users.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>

    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            margin-bottom: var(--space-8);
        }
        
        .breadcrumb a {
            color: var(--color-text-secondary);
            text-decoration: none;
            transition: color var(--duration-fast);
        }
        
        .breadcrumb a:hover {
            color: var(--color-primary);
        }
        
        .breadcrumb i {
            font-size: 10px;
            color: var(--color-text-disabled);
        }

        .delete-confirmation-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card-danger-border {
            border: 2px solid var(--color-error-light);
        }

        .card-header-danger {
            background: linear-gradient(135deg, var(--color-error), var(--color-error-dark));
            color: white;
        }
        
        .card-header-danger span {
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .user-info-box {
            display: flex;
            align-items: center;
            gap: var(--space-20);
            padding: var(--space-24);
            background: var(--color-gray-50);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
        }

        .user-avatar {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-full);
            background: var(--color-gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--color-text-secondary);
        }

        .user-details h3 {
            font-family: var(--font-secondary);
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0 0 var(--space-4);
        }

        .user-email {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            margin: 0 0 var(--space-12);
        }

        .user-details .badge {
            margin-right: var(--space-8);
        }

        .warning-message {
            display: flex;
            gap: var(--space-16);
            padding: var(--space-20);
            background: #FEF3C7;
            border: 1px solid var(--color-warning);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
            font-size: var(--font-size-14);
            line-height: 1.6;
        }

        .warning-message > i {
            font-size: 24px;
            color: var(--color-warning);
            flex-shrink: 0;
        }

        .text-warning {
            color: var(--color-warning-dark);
        }

        .text-danger {
            color: var(--color-error);
        }

        .delete-form .form-actions {
            display: flex;
            gap: var(--space-16);
            justify-content: flex-start;
        }
    </style>
</body>
</html>
