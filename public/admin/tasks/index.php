<?php
/**
 * Admin - Task Management
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$user = Auth::user();
$db = Database::getInstance();
$taskModel = new Task();

// Get filter status
$status = $_GET['status'] ?? null;
$tasks = $taskModel->getCreatedTasks($user['user_id'], $status);

$pageTitle = 'Task Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>

            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">Task Management</h1>
                    <p class="page-subtitle">Assign and track tasks for tutors</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/tasks/create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Assign New Task
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> mb-4">
                    <?= $_SESSION['flash_message'] ?>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="card-header">
                    <div class="card-title">Tasks</div>
                    <div class="card-actions">
                        <a href="?status=" class="btn btn-sm <?= !$status ? 'btn-primary' : 'btn-ghost' ?>">All</a>
                        <a href="?status=assigned" class="btn btn-sm <?= $status === 'assigned' ? 'btn-primary' : 'btn-ghost' ?>">Assigned</a>
                        <a href="?status=submitted" class="btn btn-sm <?= $status === 'submitted' ? 'btn-primary' : 'btn-ghost' ?>">Submitted</a>
                        <a href="?status=completed" class="btn btn-sm <?= $status === 'completed' ? 'btn-primary' : 'btn-ghost' ?>">Completed</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($tasks)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-tasks"></i></div>
                            <div class="empty-state-title">No tasks found</div>
                            <div class="empty-state-text">Create a new task to get started</div>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Assigned To</th>
                                        <th>Due Date</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($task['title']) ?></strong><br>
                                                <small class="text-muted">Created: <?= date('M d, Y', strtotime($task['created_at'])) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($task['assigned_to_name']) ?></td>
                                            <td><?= date('M d, Y', strtotime($task['due_date'])) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $task['priority'] === 'urgent' ? 'danger' : ($task['priority'] === 'high' ? 'warning' : 'info') ?>">
                                                    <?= ucfirst($task['priority']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'submitted' ? 'primary' : 'secondary') ?>">
                                                    <?= ucfirst($task['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="/admin/tasks/view.php?id=<?= $task['task_id'] ?>" class="btn btn-sm btn-ghost">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <?php if ($task['status'] === 'submitted'): ?>
                                                    <a href="/admin/tasks/review.php?id=<?= $task['task_id'] ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-check-circle"></i> Review
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
