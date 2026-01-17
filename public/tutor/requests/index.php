<?php
/**
 * My Correction Requests
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireTutor();

require_once __DIR__ . '/../../app/Models/CorrectionRequest.php';
$model = new CorrectionRequest();
$requests = $model->getRequestsByUserId(Auth::id());

$pageTitle = 'My Correction Requests';
include __DIR__ . '/../../app/views/components/head.php';
?>

<div class="app-container">
    <?php include __DIR__ . '/../../app/views/components/tutor-sidebar.php'; ?>
    
    <main class="app-content">
        <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="content-header">
                <div>
                    <h1 class="page-title">Correction Requests</h1>
                    <p class="page-description">Track status of your attendance change requests</p>
                </div>
                <div class="content-actions">
                    <a href="/tutor/attendance/history.php" class="btn btn-outline">
                        <i class="fas fa-plus"></i> New Request
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Change</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No requests found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($requests as $req): ?>
                                        <tr>
                                            <td><?= date('M d, Y', strtotime($req['created_at'])) ?></td>
                                            <td>
                                                <div class="font-medium"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($req['course_code']) ?></td>
                                            <td>
                                                <span class="badge badge-outline-secondary">
                                                    <?= ucfirst($req['current_status']) ?>
                                                </span>
                                                <i class="fas fa-arrow-right mx-2 text-muted"></i>
                                                <span class="badge badge-outline-primary">
                                                    <?= ucfirst($req['proposed_status']) ?>
                                                </span>
                                            </td>
                                            <td class="text-truncate" style="max-width: 200px;">
                                                <?= htmlspecialchars($req['reason']) ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    $statusClass = match($req['status']) {
                                                        'approved' => 'badge-success',
                                                        'rejected' => 'badge-error',
                                                        default => 'badge-warning'
                                                    };
                                                ?>
                                                <span class="badge <?= $statusClass ?>">
                                                    <?= ucfirst($req['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
