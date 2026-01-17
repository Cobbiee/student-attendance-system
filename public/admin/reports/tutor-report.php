<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$format = $_GET['format'] ?? 'html';

// Get tutor performance statistics
$query = "SELECT u.full_name, u.email,
                 COUNT(DISTINCT ar.attendance_id) as total_records,
                 COUNT(DISTINCT ar.course_id) as courses_taught,
                 COUNT(DISTINCT DATE(ar.marked_at)) as days_active,
                 COUNT(DISTINCT CASE WHEN ar.edited_at IS NOT NULL THEN ar.attendance_id END) as edited_records,
                 MIN(ar.marked_at) as first_marked,
                 MAX(ar.marked_at) as last_marked
          FROM users u
          INNER JOIN attendance_records ar ON u.user_id = ar.tutor_id
          WHERE u.role = 'tutor'";

$params = [];

if ($dateFrom) {
    $query .= " AND ar.marked_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}

if ($dateTo) {
    $query .= " AND ar.marked_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

$query .= " GROUP BY u.user_id ORDER BY total_records DESC";

$tutors = $db->fetchAll($query, $params);

$reportTitle = "Tutor Performance Report";
$reportDate = date('F d, Y \a\t H:i');

// Calculate totals
$totalRecordsMarked = 0;
$totalCoursesManaged = 0;
foreach ($tutors as $tutor) {
    $totalRecordsMarked += $tutor['total_records'];
    $totalCoursesManaged += $tutor['courses_taught'];
}

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="tutor-performance-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Tutor Performance Report']);
    fputcsv($output, ['']);
    fputcsv($output, ['Tutor Name', 'Email', 'Total Records', 'Courses Taught', 'Days Active', 'Edited Records', 'First Activity', 'Last Activity']);
    
    foreach ($tutors as $tutor) {
        fputcsv($output, [
            $tutor['full_name'],
            $tutor['email'],
            $tutor['total_records'],
            $tutor['courses_taught'],
            $tutor['days_active'],
            $tutor['edited_records'],
            $tutor['first_marked'],
            $tutor['last_marked']
        ]);
    }
    
    fclose($output);
    exit;
}

// Export as PDF
if ($format === 'pdf') {
    require_once __DIR__ . '/../../../app/Libraries/SAMSPdfReport.php';
    
    $pdf = new SAMSPdfReport('Tutor Performance Report', 'L', 'A4');
    
    // Build metadata section
    $metadata = '<div class="metadata">';
    $metadata .= '<p><strong>Report Generated:</strong> ' . $reportDate . '</p>';
    
    if ($dateFrom || $dateTo) {
        $metadata .= '<p><strong>Date Range:</strong> ';
        $metadata .= ($dateFrom ? date('F d, Y', strtotime($dateFrom)) : 'Start');
        $metadata .= ' to ';
        $metadata .= ($dateTo ? date('F d, Y', strtotime($dateTo)) : 'Present');
        $metadata .= '</p>';
    }
    
    $metadata .= '<hr style="margin: 12px 0; border: none; border-top: 1px solid #e2e8f0;">';
    $metadata .= '<p><strong>Total Tutors:</strong> ' . count($tutors) . '</p>';
    $metadata .= '<p><strong>Total Records Marked:</strong> ' . $totalRecordsMarked . '</p>';
    $metadata .= '<p><strong>Total Courses Managed:</strong> ' . $totalCoursesManaged . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Tutor Name', 'Email', 'Total Records', 'Courses Taught', 'Days Active', 'Edited Records', 'First Activity', 'Last Activity'];
    $rows = [];
    
    foreach ($tutors as $tutor) {
        $rows[] = [
            $tutor['full_name'] ?? 'N/A',
            $tutor['email'] ?? 'N/A',
            $tutor['total_records'] ?: '0',
            $tutor['courses_taught'] ?: '0',
            $tutor['days_active'] ?: '0',
            $tutor['edited_records'] ?: '0',
            $tutor['first_marked'] ? date('M d, Y H:i', strtotime($tutor['first_marked'])) : 'N/A',
            $tutor['last_marked'] ? date('M d, Y H:i', strtotime($tutor['last_marked'])) : 'N/A'
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'center', 'center', 'center', 'center', 'left', 'left']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'tutor-performance-' . date('Y-m-d') . '.pdf');
    exit;
}

// HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $reportTitle; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color-primary: #0EA5E9;
            --color-primary-dark: #0284C7;
            --color-success: #10B981;
            --color-warning: #F59E0B;
            --color-danger: #EF4444;
            --color-info: #6366F1;
            --color-gray-50: #F8FAFC;
            --color-gray-100: #F1F5F9;
            --color-gray-200: #E2E8F0;
            --color-gray-300: #CBD5E1;
            --color-gray-500: #64748B;
            --color-gray-700: #334155;
            --color-gray-800: #1E293B;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            margin: 20px;
            font-size: 12px;
            color: var(--color-gray-700);
            line-height: 1.5;
            background: #fff;
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 28px;
            border-bottom: 3px solid var(--color-primary);
            padding-bottom: 16px;
        }
        
        .report-header h1 {
            font-family: 'Poppins', sans-serif;
            margin: 0 0 6px 0;
            color: var(--color-primary);
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .report-header h2 {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            color: var(--color-gray-800);
            font-size: 16px;
            font-weight: 600;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin: 24px 0;
        }
        
        .stat-card {
            background: #fff;
            border: 1px solid var(--color-gray-200);
            padding: 20px;
            text-align: center;
            border-radius: 8px;
        }
        
        .stat-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 22px;
        }
        
        .stat-card-icon.primary { background: rgba(14, 165, 233, 0.1); color: var(--color-primary); }
        .stat-card-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--color-success); }
        .stat-card-icon.info { background: rgba(99, 102, 241, 0.1); color: var(--color-info); }
        
        .stat-value {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--color-gray-800);
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--color-gray-500);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .metadata {
            background: var(--color-gray-50);
            border: 1px solid var(--color-gray-200);
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .metadata p {
            margin: 6px 0;
            font-size: 13px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 12px;
        }
        
        th, td {
            border: 1px solid var(--color-gray-200);
            padding: 12px 14px;
            text-align: left;
        }
        
        th {
            background: var(--color-primary);
            color: white;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tbody tr:nth-child(even) { background: var(--color-gray-50); }
        tbody tr:hover { background: var(--color-gray-100); }
        
        .tutor-name {
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .tutor-email {
            font-size: 11px;
            color: var(--color-gray-500);
        }
        
        .metric {
            font-weight: 600;
            text-align: center;
        }
        
        .metric.highlight { color: var(--color-primary); }
        .metric.success { color: var(--color-success); }
        .metric.warning { color: var(--color-warning); }
        
        .activity-date {
            font-size: 11px;
            color: var(--color-gray-500);
        }
        
        .empty-message { text-align: center; padding: 40px; color: var(--color-gray-500); }
        
        .no-print { margin-bottom: 20px; display: flex; gap: 12px; }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 500;
            border-radius: 6px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            font-family: 'Inter', sans-serif;
        }
        
        .btn-primary { background: var(--color-primary); color: white; }
        .btn-primary:hover { background: var(--color-primary-dark); }
        .btn-secondary { background: var(--color-gray-100); color: var(--color-gray-700); border: 1px solid var(--color-gray-300); }
        .btn-secondary:hover { background: var(--color-gray-200); }
        
        .footer {
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px solid var(--color-gray-200);
            text-align: center;
            font-size: 10px;
            color: var(--color-gray-500);
        }
        
        @media print {
            .no-print { display: none; }
            body { margin: 0; font-size: 10px; }
        }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button class="btn btn-secondary" onclick="window.close()">
            <i class="fas fa-times"></i> Close
        </button>
    </div>

    <div class="report-header">
        <h1>Nursing and Midwifery Training College, Dadiesoaba</h1>
        <h2><?php echo $reportTitle; ?></h2>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-icon primary"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="stat-value"><?php echo count($tutors); ?></div>
            <div class="stat-label">Active Tutors</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon success"><i class="fas fa-clipboard-check"></i></div>
            <div class="stat-value"><?php echo number_format($totalRecordsMarked); ?></div>
            <div class="stat-label">Total Records Marked</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon info"><i class="fas fa-book-open"></i></div>
            <div class="stat-value"><?php echo number_format($totalCoursesManaged); ?></div>
            <div class="stat-label">Courses Managed</div>
        </div>
    </div>

    <div class="metadata">
        <p><strong><i class="fas fa-clock"></i> Generated:</strong> <?php echo $reportDate; ?></p>
        <?php if ($dateFrom || $dateTo): ?>
            <p><strong><i class="fas fa-calendar"></i> Date Range:</strong> 
                <?php echo $dateFrom ? date('M d, Y', strtotime($dateFrom)) : 'Start'; ?> 
                to 
                <?php echo $dateTo ? date('M d, Y', strtotime($dateTo)) : 'Present'; ?>
            </p>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tutor</th>
                <th>Records Marked</th>
                <th>Courses</th>
                <th>Active Days</th>
                <th>Edited Records</th>
                <th>Last Activity</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tutors)): ?>
                <tr>
                    <td colspan="6" class="empty-message">
                        <i class="fas fa-inbox"></i> No tutor activity found
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($tutors as $tutor): ?>
                    <tr>
                        <td>
                            <div class="tutor-name"><?php echo htmlspecialchars($tutor['full_name']); ?></div>
                            <div class="tutor-email"><?php echo htmlspecialchars($tutor['email']); ?></div>
                        </td>
                        <td class="metric highlight"><?php echo number_format($tutor['total_records']); ?></td>
                        <td class="metric success"><?php echo $tutor['courses_taught']; ?></td>
                        <td class="metric"><?php echo $tutor['days_active']; ?></td>
                        <td class="metric <?php echo $tutor['edited_records'] > 0 ? 'warning' : ''; ?>">
                            <?php echo $tutor['edited_records']; ?>
                        </td>
                        <td class="activity-date">
                            <?php echo date('M d, Y', strtotime($tutor['last_marked'])); ?><br>
                            <small><?php echo date('H:i', strtotime($tutor['last_marked'])); ?></small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="footer">
        Generated on <?php echo $reportDate; ?> | Student Attendance Management System
    </div>
</body>
</html>
