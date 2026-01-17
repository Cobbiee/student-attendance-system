<?php
/**
 * Tutor - Messages
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

// Require tutor authentication
Auth::requireRole('tutor');

$user = Auth::user();
$db = Database::getInstance();
$messageModel = new Message();
$userModel = new User();

// Handle Sending Message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = $_POST['receiver_id'];
    $subject = $_POST['subject'];
    $body = $_POST['body'];
    
    if ($receiver_id && $subject && $body) {
        $messageModel->sendMessage([
            'sender_id' => $user['user_id'],
            'receiver_id' => $receiver_id,
            'subject' => $subject,
            'body' => $body,
            'type' => 'text'
        ]);
        
        $_SESSION['flash_message'] = "Message sent successfully";
        $_SESSION['flash_type'] = "success";
        header("Location: /tutor/messages/index.php");
        exit;
    }
}

$inbox = $messageModel->getInbox($user['user_id']);
$admins = $userModel->getAdministrators();

$pageTitle = 'Messages';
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
                    <h1 class="page-title">Messages</h1>
                    <p class="page-subtitle">Contact Administration</p>
                </div>
                <div class="page-header-actions">
                    <button onclick="document.getElementById('composeModal').style.display='block'" class="btn btn-primary">
                        <i class="fas fa-pen"></i> Compose
                    </button>
                </div>
            </div>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> mb-4">
                    <?= $_SESSION['flash_message'] ?>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="card-body">
                    <?php if (empty($inbox)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-envelope-open"></i></div>
                            <div class="empty-state-title">No messages</div>
                            <div class="empty-state-text">Your inbox is empty</div>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-200">
                            <?php foreach ($inbox as $msg): ?>
                                <div class="py-4 <?= !$msg['is_read'] ? 'bg-blue-50 -mx-4 px-4' : '' ?>">
                                    <div class="flex justify-between items-start mb-1">
                                        <div>
                                            <span class="font-bold text-gray-900"><?= htmlspecialchars($msg['sender_name']) ?></span>
                                            <span class="text-sm text-gray-500 ml-2"><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></span>
                                        </div>
                                        <?php if (!$msg['is_read']): ?>
                                            <span class="badge badge-primary">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="font-medium text-gray-800 mb-1"><?= htmlspecialchars($msg['subject']) ?></h4>
                                    <p class="text-gray-600"><?= nl2br(htmlspecialchars($msg['body'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Compose Modal -->
    <div id="composeModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="modal-content" style="background: white; margin: 10% auto; padding: 20px; width: 500px; border-radius: 8px;">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">New Message</h2>
                <button onclick="document.getElementById('composeModal').style.display='none'" class="text-gray-500 hover:text-gray-700">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="form-group mb-4">
                    <label class="form-label">To</label>
                    <select name="receiver_id" class="form-control" required>
                        <option value="">Select Administrator</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?= $admin['user_id'] ?>"><?= htmlspecialchars($admin['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label">Message</label>
                    <textarea name="body" class="form-control" rows="5" required></textarea>
                </div>
                <div class="text-right">
                    <button type="button" onclick="document.getElementById('composeModal').style.display='none'" class="btn btn-ghost mr-2">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Message</button>
                </div>
            </form>
        </div>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
