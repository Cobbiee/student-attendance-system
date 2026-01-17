<?php
/**
 * Tutor - View Task
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require tutor authentication
Auth::requireRole('tutor');

$user = Auth::user();
$db = Database::getInstance();
$taskId = $_GET['id'] ?? null;

if (!$taskId) {
    header("Location: /tutor/tasks/index.php");
    exit;
}

$taskModel = new Task();
$submissionModel = new TaskSubmission();

$task = $taskModel->find($taskId);

// Verify ownership
if (!$task || $task['assigned_to'] != $user['user_id']) {
    die("Task not found or access denied");
}

$submissions = $submissionModel->getByTask($taskId);

// Handle Acknowledgement
if (isset($_POST['action']) && $_POST['action'] === 'acknowledge') {
    if ($taskModel->acknowledge($taskId, $user['user_id'])) {
        $_SESSION['flash_message'] = "Task acknowledged";
        $_SESSION['flash_type'] = "success";
        header("Location: /tutor/tasks/view.php?id=$taskId");
        exit;
    }
}

// Handle Submission
if (isset($_POST['action']) && $_POST['action'] === 'submit') {
    $comments = $_POST['comments'];
    $file = $_FILES['submission_file'];
    
    // Simple file upload logic
    $uploadDir = BASE_PATH . '/public/uploads/submissions/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = time() . '_' . basename($file['name']);
    $targetPath = $uploadDir . $fileName;
    $publicPath = '/uploads/submissions/' . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $submissionId = $submissionModel->submit([
            'task_id' => $taskId,
            'submitted_by' => $user['user_id'],
            'file_path' => $publicPath,
            'comments' => $comments
        ]);
        
        if ($submissionId) {
            Email::sendSubmissionReceipt($user['email'], $user['full_name'], $task['title']);
            
            $_SESSION['flash_message'] = "Work submitted successfully";
            $_SESSION['flash_type'] = "success";
            header("Location: /tutor/tasks/view.php?id=$taskId");
            exit;
        }
    } else {
        $_SESSION['flash_message'] = "File upload failed";
        $_SESSION['flash_type'] = "danger";
    }
}

$pageTitle = 'Task Details';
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
                    <h1 class="page-title">Task Details</h1>
                    <a href="/tutor/tasks/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Back to Inbox</a>
                </div>
            </div>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> mb-4">
                    <?= $_SESSION['flash_message'] ?>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                </div>
            <?php endif; ?>

            <div class="grid-2 gap-8">
                <!-- Task Info -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title"><?= htmlspecialchars($task['title']) ?></h2>
                        <span class="badge badge-<?= $task['priority'] === 'urgent' ? 'danger' : 'info' ?>">
                            <?= ucfirst($task['priority']) ?> Priority
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="mb-6">
                            <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-2">Description</h3>
                            <div class="prose max-w-none">
                                <?= nl2br(htmlspecialchars($task['description'])) ?>
                            </div>
                        </div>
                        
                        <div class="grid-2 gap-4 mb-6">
                            <div>
                                <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Due Date</h3>
                                <p class="text-lg"><?= date('F d, Y', strtotime($task['due_date'])) ?></p>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Status</h3>
                                <p class="text-lg"><?= ucfirst($task['status']) ?></p>
                            </div>
                        </div>

                        <?php if ($task['status'] === 'assigned'): ?>
                            <div class="bg-blue-50 p-4 rounded-lg border border-blue-100">
                                <p class="mb-4 text-blue-800">Please acknowledge that you have received this assignment.</p>
                                <form action="" method="POST">
                                    <input type="hidden" name="action" value="acknowledge">
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-check"></i> Acknowledge Receipt
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Submission Area -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">Submission</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($submissions)): ?>
                            <div class="mb-6">
                                <h3 class="text-lg font-bold mb-4">Submission History</h3>
                                <?php foreach ($submissions as $sub): ?>
                                    <div class="border-l-4 <?= $sub['status'] === 'approved' ? 'border-green-500' : 'border-gray-300' ?> pl-4 mb-4">
                                        <p class="text-sm text-gray-500">Version <?= $sub['version'] ?> • <?= date('M d, Y H:i', strtotime($sub['created_at'])) ?></p>
                                        <p class="mb-2"><?= htmlspecialchars($sub['comments']) ?></p>
                                        <a href="<?= htmlspecialchars($sub['file_path']) ?>" target="_blank" class="text-primary text-sm">
                                            <i class="fas fa-paperclip"></i> View File
                                        </a>
                                        <?php if ($sub['status'] !== 'pending'): ?>
                                            <div class="mt-2 p-3 bg-gray-50 rounded">
                                                <strong>Review (<?= ucfirst($sub['status']) ?>):</strong>
                                                <p><?= htmlspecialchars($sub['feedback']) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (in_array($task['status'], ['acknowledged', 'returned', 'submitted'])): ?>
                            <div class="mt-6">
                                <h3 class="text-lg font-bold mb-4">Submit Work</h3>
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="submit">
                                    
                                    <div class="form-group mb-4">
                                        <label class="form-label">Upload File</label>
                                        <input type="file" name="submission_file" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group mb-4">
                                        <label class="form-label">Comments</label>
                                        <textarea name="comments" class="form-control" rows="3"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-upload"></i> Submit Work
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($task['status'] === 'assigned'): ?>
                            <p class="text-muted text-center py-8">Please acknowledge the task before submitting work.</p>
                        <?php elseif ($task['status'] === 'completed'): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> This task has been completed and approved.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
