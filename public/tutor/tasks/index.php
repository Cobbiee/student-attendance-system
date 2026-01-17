<?php
/**
 * Tutor - Task Inbox
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require tutor authentication
Auth::requireRole('tutor');

$user = Auth::user();
$taskModel = new Task();

// Get filter status
$status = $_GET['status'] ?? null;
$tasks = $taskModel->getAssignedTasks($user['user_id'], $status);

$pageTitle = 'My Tasks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/tutor-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>

            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">My Tasks</h1>
                    <p class="page-subtitle">Manage your assignments and submissions</p>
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
                    <div class="card-title">Task List</div>
                    <div class="card-actions">
                        <a href="?status=" class="btn btn-sm <?= !$status ? 'btn-primary' : 'btn-ghost' ?>">All</a>
                        <a href="?status=assigned" class="btn btn-sm <?= $status === 'assigned' ? 'btn-primary' : 'btn-ghost' ?>">New</a>
                        <a href="?status=acknowledged" class="btn btn-sm <?= $status === 'acknowledged' ? 'btn-primary' : 'btn-ghost' ?>">In Progress</a>
                        <a href="?status=completed" class="btn btn-sm <?= $status === 'completed' ? 'btn-primary' : 'btn-ghost' ?>">Completed</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($tasks)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-check-circle"></i></div>
                            <div class="empty-state-title">No tasks found</div>
                            <div class="empty-state-text">You're all caught up!</div>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Assigned By</th>
                                        <th>Due Date</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($task['title']) ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($task['created_by_name']) ?></td>
                                            <td>
                                                <?php 
                                                $dueDate = strtotime($task['due_date']);
                                                $isOverdue = $dueDate < time() && !in_array($task['status'], ['submitted', 'completed']);
                                                ?>
                                                <span class="<?= $isOverdue ? 'text-danger font-bold' : '' ?>">
                                                    <?= date('M d, Y', $dueDate) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= $task['priority'] === 'urgent' ? 'danger' : ($task['priority'] === 'high' ? 'warning' : 'info') ?>">
                                                    <?= ucfirst($task['priority']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'assigned' ? 'warning' : 'primary') ?>">
                                                    <?= ucfirst($task['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="/tutor/tasks/view.php?id=<?= $task['task_id'] ?>" class="btn btn-sm btn-primary">
                                                    View Details
                                                </a>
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
