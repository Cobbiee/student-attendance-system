<?php
/**
 * Admin - Create Task
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$user = Auth::user();
$db = Database::getInstance();
$userModel = new User();
$tutors = $userModel->getTutors();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assigned_to = $_POST['assigned_to'];
    $due_date = $_POST['due_date'];
    $priority = $_POST['priority'];
    
    if (empty($title)) $errors[] = "Title is required";
    if (empty($assigned_to)) $errors[] = "Tutor is required";
    if (empty($due_date)) $errors[] = "Due date is required";
    
    if (empty($errors)) {
        $taskModel = new Task();
        $taskId = $taskModel->create([
            'title' => $title,
            'description' => $description,
            'assigned_to' => $assigned_to,
            'created_by' => $user['user_id'],
            'due_date' => $due_date,
            'priority' => $priority,
            'status' => 'assigned'
        ]);
        
        if ($taskId) {
            // Send notification
            $tutor = $db->fetchOne("SELECT * FROM users WHERE user_id = ?", [$assigned_to]);
            if ($tutor) {
                Email::sendTaskAssignmentNotification($tutor['email'], $tutor['full_name'], $title, $due_date, $priority);
            }
            
            $_SESSION['flash_message'] = "Task assigned successfully";
            $_SESSION['flash_type'] = "success";
            header("Location: /admin/tasks/index.php");
            exit;
        } else {
            $errors[] = "Failed to create task";
        }
    }
}

$pageTitle = 'Assign Task';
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
                    <h1 class="page-title">Assign Task</h1>
                    <a href="/admin/tasks/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left"></i> Back to Tasks</a>
                </div>
            </div>

            <div class="content-card max-w-2xl">
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger mb-4">
                            <?php foreach ($errors as $error): ?>
                                <p><?= htmlspecialchars($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="form-group mb-4">
                            <label class="form-label">Task Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label">Assign To</label>
                            <select name="assigned_to" class="form-control" required>
                                <option value="">Select Tutor</option>
                                <?php foreach ($tutors as $tutor): ?>
                                    <option value="<?= $tutor['user_id'] ?>"><?= htmlspecialchars($tutor['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid-2 gap-4 mb-4">
                            <div class="form-group">
                                <label class="form-label">Due Date</label>
                                <input type="date" name="due_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-control">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-actions text-right">
                            <button type="submit" class="btn btn-primary">Assign Task</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
