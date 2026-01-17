<?php
/**
 * Admin: Correction Requests Review
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireAdmin();

require_once __DIR__ . '/../../app/Models/CorrectionRequest.php';
$model = new CorrectionRequest();
$requests = $model->getPendingRequests();

$pageTitle = 'Review Correction Requests';
include __DIR__ . '/../../app/views/components/head.php';
?>

<div class="app-container">
    <?php include __DIR__ . '/../../app/views/components/admin-sidebar.php'; ?>
    
    <main class="app-content">
        <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="content-header">
                <div>
                    <h1 class="page-title">Correction Requests</h1>
                    <p class="page-description">Review and approve attendance change requests from tutors</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Requester</th>
                                    <th>Student</th>
                                    <th>Change</th>
                                    <th>Reason</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No pending requests.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($requests as $req): ?>
                                        <tr>
                                            <td>
                                                <div class="font-medium"><?= date('M d, Y', strtotime($req['created_at'])) ?></div>
                                                <div class="text-xs text-muted">For: <?= date('M d', strtotime($req['attendance_date'])) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($req['requester_name']) ?></td>
                                            <td>
                                                <div class="font-medium"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></div>
                                                <div class="text-xs text-muted"><?= htmlspecialchars($req['student_number']) ?></div>
                                            </td>
                                            <td>
                                                <div class="flex items-center gap-2">
                                                    <span class="badge badge-sm badge-outline-secondary"><?= ucfirst($req['current_status']) ?></span>
                                                    <i class="fas fa-arrow-right text-xs text-gray-400"></i>
                                                    <span class="badge badge-sm badge-outline-primary"><?= ucfirst($req['proposed_status']) ?></span>
                                                </div>
                                            </td>
                                            <td style="max-width: 250px;">
                                                <?= htmlspecialchars($req['reason']) ?>
                                            </td>
                                            <td>
                                                <div class="flex gap-2">
                                                    <button onclick="openReviewModal(<?= $req['request_id'] ?>, 'approve')" class="btn btn-sm btn-success">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button onclick="openReviewModal(<?= $req['request_id'] ?>, 'reject')" class="btn btn-sm btn-error">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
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

<!-- Review Modal -->
<div id="reviewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Review Request</h3>
            <button class="modal-close" onclick="closeReviewModal()">&times;</button>
        </div>
        <form id="reviewForm" method="POST">
            <div class="modal-body">
                <input type="hidden" name="request_id" id="requestId">
                <div class="form-group">
                    <label class="form-label">Remarks (Optional)</label>
                    <textarea name="remarks" class="form-textarea" rows="3" placeholder="Add a note..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeReviewModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="confirmBtn">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReviewModal(id, action) {
    const modal = document.getElementById('reviewModal');
    const form = document.getElementById('reviewForm');
    const title = document.getElementById('modalTitle');
    const btn = document.getElementById('confirmBtn');
    const input = document.getElementById('requestId');
    
    input.value = id;
    form.action = `/admin/requests/${action}.php`;
    
    if (action === 'approve') {
        title.textContent = 'Approve Request';
        btn.className = 'btn btn-success';
        btn.textContent = 'Approve';
    } else {
        title.textContent = 'Reject Request';
        btn.className = 'btn btn-error';
        btn.textContent = 'Reject';
    }
    
    modal.classList.add('active');
}

function closeReviewModal() {
    document.getElementById('reviewModal').classList.remove('active');
}
</script>

<?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
