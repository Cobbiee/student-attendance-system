<?php
/**
 * Task Performance Report Generation Script
 */

require_once __DIR__ . '/../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$format = $_GET['format'] ?? 'html';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$dateTo = $_GET['date_to'] ?? date('Y-m-t');     // Last day of current month

$db = Database::getInstance();

// 1. Fetch Task Statistics
$sql = "SELECT 
            u.full_name as tutor_name,
            COUNT(t.task_id) as total_assigned,
            SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN t.status = 'overdue' THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN t.status IN ('submitted', 'completed') AND t.due_date >= COALESCE(t.completed_at, t.updated_at) THEN 1 ELSE 0 END) as on_time,
            AVG(CASE WHEN t.status = 'completed' THEN EXTRACT(EPOCH FROM (t.completed_at - t.created_at))/86400 ELSE NULL END) as avg_completion_days
        FROM users u
        LEFT JOIN tasks t ON u.user_id = t.assigned_to
        WHERE u.role = 'tutor' AND u.status = 'active'
        AND (t.created_at BETWEEN ? AND ? OR t.created_at IS NULL)
        GROUP BY u.user_id, u.full_name
        ORDER BY total_assigned DESC";

// Adjust for MySQL vs PostgreSQL date diff if needed, but EXTRACT(EPOCH...) is Postgres specific. 
// Assuming Postgres based on previous context.
if (!$db->isPgsql()) {
     $sql = "SELECT 
            u.full_name as tutor_name,
            COUNT(t.task_id) as total_assigned,
            SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN t.status = 'overdue' THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN t.status IN ('submitted', 'completed') AND t.due_date >= COALESCE(t.completed_at, t.updated_at) THEN 1 ELSE 0 END) as on_time,
            AVG(CASE WHEN t.status = 'completed' THEN DATEDIFF(t.completed_at, t.created_at) ELSE NULL END) as avg_completion_days
        FROM users u
        LEFT JOIN tasks t ON u.user_id = t.assigned_to
        WHERE u.role = 'tutor' AND u.status = 'active'
        AND (t.created_at BETWEEN ? AND ? OR t.created_at IS NULL)
        GROUP BY u.user_id, u.full_name
        ORDER BY total_assigned DESC";
}

$reportData = $db->fetchAll($sql, [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);

// HTML Output
if ($format === 'html') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
        <style>
            body { background: #fff; padding: 20px; }
            .report-header { text-align: center; margin-bottom: 30px; }
            .report-table { width: 100%; border-collapse: collapse; }
            .report-table th, .report-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            .report-table th { background-color: #f8f9fa; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body>
        <div class="no-print mb-4">
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print Report</button>
            <button onclick="window.close()" class="btn btn-secondary"><i class="fas fa-times"></i> Close</button>
        </div>

        <div class="report-header">
            <h1>Task Performance Report</h1>
            <p>Period: <?= date('M d, Y', strtotime($dateFrom)) ?> - <?= date('M d, Y', strtotime($dateTo)) ?></p>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Tutor Name</th>
                    <th>Total Assigned</th>
                    <th>Completed</th>
                    <th>Overdue</th>
                    <th>On-Time Completion</th>
                    <th>Avg. Completion Time</th>
                    <th>Completion Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reportData)): ?>
                    <tr><td colspan="7" class="text-center">No data found for this period.</td></tr>
                <?php else: ?>
                    <?php foreach ($reportData as $row): ?>
                        <?php 
                            $total = $row['total_assigned'];
                            $rate = $total > 0 ? round(($row['completed'] / $total) * 100, 1) : 0;
                            $avgDays = $row['avg_completion_days'] ? round($row['avg_completion_days'], 1) . ' days' : '-';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['tutor_name']) ?></td>
                            <td><?= $total ?></td>
                            <td><?= $row['completed'] ?></td>
                            <td><span class="<?= $row['overdue'] > 0 ? 'text-danger font-bold' : '' ?>"><?= $row['overdue'] ?></span></td>
                            <td><?= $row['on_time'] ?></td>
                            <td><?= $avgDays ?></td>
                            <td>
                                <div class="flex items-center">
                                    <span class="mr-2"><?= $rate ?>%</span>
                                    <div class="w-24 bg-gray-200 rounded-full h-2.5">
                                        <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?= $rate ?>%"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div class="mt-8 text-sm text-gray-500 text-center">
            Generated on <?= date('Y-m-d H:i:s') ?> by <?= Auth::user()['full_name'] ?>
        </div>
    </body>
    </html>
    <?php
} elseif ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="task_performance_report.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tutor Name', 'Total Assigned', 'Completed', 'Overdue', 'On-Time', 'Avg Completion Days', 'Completion Rate (%)']);
    
    foreach ($reportData as $row) {
        $total = $row['total_assigned'];
        $rate = $total > 0 ? round(($row['completed'] / $total) * 100, 1) : 0;
        
        fputcsv($output, [
            $row['tutor_name'],
            $row['total_assigned'],
            $row['completed'],
            $row['overdue'],
            $row['on_time'],
            round($row['avg_completion_days'] ?? 0, 1),
            $rate
        ]);
    }
    fclose($output);
}
