<?php
/**
 * Admin - Review Task Submission
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$user = Auth::user();
$db = Database::getInstance();
$taskId = $_GET['id'] ?? null;

if (!$taskId) {
    header("Location: /admin/tasks/index.php");
    exit;
}

$taskModel = new Task();
$submissionModel = new TaskSubmission();

$task = $taskModel->find($taskId);
$submissions = $submissionModel->getByTask($taskId);

if (!$task) {
    die("Task not found");
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submissionId = $_POST['submission_id'];
    $status = $_POST['status'];
    $feedback = $_POST['feedback'];
    
    $submissionModel->review($submissionId, $user['user_id'], $status, $feedback);
    
    // Update task status if approved
    if ($status === 'approved') {
        $taskModel->markAsCompleted($taskId);
    } else if ($status === 'rejected') {
        $db->query("UPDATE tasks SET status = 'returned' WHERE task_id = ?", [$taskId]);
    }
    
    // Notify tutor
    $tutor = $db->fetchOne("SELECT * FROM users WHERE user_id = ?", [$task['assigned_to']]);
    Email::sendFeedbackNotification($tutor['email'], $tutor['full_name'], $task['title'], $status, $feedback);
    
    $_SESSION['flash_message'] = "Review submitted successfully";
    $_SESSION['flash_type'] = "success";
    header("Location: /admin/tasks/index.php");
    exit;
}

$pageTitle = 'Review Submission';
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
                    <h1 class="page-title">Review Submission</h1>
                    <p class="page-subtitle">Task: <?= htmlspecialchars($task['title']) ?></p>
                </div>
            </div>

            <div class="grid-2 gap-8">
                <!-- Task Details -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">Task Details</h2>
                    </div>
                    <div class="card-body">
                        <p><strong>Description:</strong></p>
                        <p><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                        <hr class="my-4">
                        <div class="grid-2">
                            <div><strong>Due Date:</strong> <?= date('M d, Y', strtotime($task['due_date'])) ?></div>
                            <div><strong>Priority:</strong> <span class="badge badge-info"><?= ucfirst($task['priority']) ?></span></div>
                        </div>
                    </div>
                </div>

                <!-- Latest Submission -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">Latest Submission</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($submissions)): ?>
                            <p class="text-muted">No submissions yet.</p>
                        <?php else: ?>
                            <?php $latest = $submissions[0]; ?>
                            <div class="mb-4">
                                <p><strong>Submitted By:</strong> <?= htmlspecialchars($latest['submitted_by_name']) ?></p>
                                <p><strong>Date:</strong> <?= date('M d, Y H:i', strtotime($latest['created_at'])) ?></p>
                                <p><strong>File:</strong> <a href="<?= htmlspecialchars($latest['file_path']) ?>" target="_blank" class="text-primary"><i class="fas fa-paperclip"></i> View File</a></p>
                                <p><strong>Comments:</strong></p>
                                <p class="bg-gray-50 p-3 rounded"><?= nl2br(htmlspecialchars($latest['comments'])) ?></p>
                            </div>

                            <?php if ($latest['status'] === 'pending'): ?>
                                <form action="" method="POST" class="border-t pt-4">
                                    <input type="hidden" name="submission_id" value="<?= $latest['submission_id'] ?>">
                                    <div class="form-group mb-4">
                                        <label class="form-label">Feedback</label>
                                        <textarea name="feedback" class="form-control" rows="3" required></textarea>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label class="form-label">Action</label>
                                        <div class="flex gap-4">
                                            <label class="radio-inline">
                                                <input type="radio" name="status" value="approved" checked> Approve
                                            </label>
                                            <label class="radio-inline">
                                                <input type="radio" name="status" value="rejected"> Request Changes
                                            </label>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-block">Submit Review</button>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-<?= $latest['status'] === 'approved' ? 'success' : 'warning' ?>">
                                    <strong>Status:</strong> <?= ucfirst($latest['status']) ?><br>
                                    <strong>Feedback:</strong> <?= htmlspecialchars($latest['feedback']) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
