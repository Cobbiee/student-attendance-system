<?php
/**
 * Create Correction Request UI
 */

require_once __DIR__ . '/../../app/bootstrap.php';
Auth::requireTutor();

$attendanceId = $_GET['id'] ?? null;
if (!$attendanceId) {
    header('Location: /tutor/attendance/history.php');
    exit;
}

$db = Database::getInstance();
$record = $db->fetchOne("
    SELECT ar.*, s.first_name, s.last_name, s.student_number, c.course_name, c.course_code
    FROM attendance_records ar
    JOIN students s ON ar.student_id = s.student_id
    JOIN courses c ON ar.course_id = c.course_id
    WHERE ar.attendance_id = ?
", [$attendanceId]);

if (!$record) {
    die("Record not found");
}

$pageTitle = 'Request Correction';
include __DIR__ . '/../../app/views/components/head.php';
?>

<div class="app-container">
    <?php include __DIR__ . '/../../app/views/components/tutor-sidebar.php'; ?>
    
    <main class="app-content">
        <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
        
        <div class="content-wrapper">
            <div class="max-w-2xl mx-auto">
                <div class="content-header">
                    <div>
                        <a href="/tutor/attendance/history.php" class="back-link">
                            <i class="fas fa-arrow-left"></i> Back to History
                        </a>
                        <h1 class="page-title mt-2">Request Correction</h1>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="record-summary mb-6 p-4 bg-gray-50 rounded-lg">
                            <h3 class="text-sm font-bold text-gray-500 uppercase mb-3">Record Details</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-xs text-gray-500 block">Student</span>
                                    <span class="font-medium"><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block">Date</span>
                                    <span class="font-medium"><?= date('M d, Y', strtotime($record['attendance_date'])) ?></span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block">Course</span>
                                    <span class="font-medium"><?= htmlspecialchars($record['course_code']) ?></span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block">Current Status</span>
                                    <span class="badge badge-outline-secondary"><?= ucfirst($record['attendance_status']) ?></span>
                                </div>
                            </div>
                        </div>

                        <form action="/tutor/requests/store.php" method="POST">
                            <input type="hidden" name="attendance_id" value="<?= $record['attendance_id'] ?>">
                            
                            <div class="form-group mb-4">
                                <label class="form-label">Proposed Status</label>
                                <select name="proposed_status" class="form-select" required>
                                    <option value="">Select Status</option>
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="late">Late</option>
                                    <option value="excused">Excused</option>
                                </select>
                            </div>
                            
                            <div class="form-group mb-6">
                                <label class="form-label">Reason for Correction</label>
                                <textarea name="reason" class="form-textarea" rows="4" required placeholder="Explain why this record needs to be changed..."></textarea>
                            </div>
                            
                            <div class="flex justify-end gap-3">
                                <a href="/tutor/attendance/history.php" class="btn btn-ghost">Cancel</a>
                                <button type="submit" class="btn btn-primary">Submit Request</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
