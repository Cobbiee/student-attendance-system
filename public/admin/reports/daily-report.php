<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$date = $_GET['date'] ?? date('Y-m-d');
$format = $_GET['format'] ?? 'html';

// Get attendance summary for the specified date
$summary = $db->fetchAll(
    "SELECT c.course_code, c.course_name, cg.class_group_name,
            u.full_name as tutor_name,
            SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN ar.attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN ar.attendance_status = 'late' THEN 1 ELSE 0 END) as late_count,
            COUNT(*) as total_students
     FROM attendance_records ar
     JOIN courses c ON ar.course_id = c.course_id
     JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
     JOIN users u ON ar.tutor_id = u.user_id
     WHERE ar.attendance_date = ?
     GROUP BY ar.course_id, ar.class_group_id
     ORDER BY c.course_code, cg.class_group_name",
    [$date]
);

// Calculate overall statistics
$totalPresent = 0;
$totalAbsent = 0;
$totalLate = 0;
$totalRecords = 0;

foreach ($summary as $record) {
    $totalPresent += $record['present_count'];
    $totalAbsent += $record['absent_count'];
    $totalLate += $record['late_count'];
    $totalRecords += $record['total_students'];
}

$attendanceRate = $totalRecords > 0 ? round(($totalPresent / $totalRecords) * 100, 2) : 0;

$reportTitle = "Daily Attendance Summary";
$reportDate = date('F d, Y \a\t H:i');

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="daily-attendance-' . $date . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Daily Attendance Summary']);
    fputcsv($output, ['Date', $date]);
    fputcsv($output, ['']);
    fputcsv($output, ['Course', 'Class Group', 'Tutor', 'Present', 'Absent', 'Late', 'Total']);
    
    foreach ($summary as $record) {
        fputcsv($output, [
            $record['course_code'] . ' - ' . $record['course_name'],
            $record['class_group_name'],
            $record['tutor_name'],
            $record['present_count'],
            $record['absent_count'],
            $record['late_count'],
            $record['total_students']
        ]);
    }
    
    fclose($output);
    exit;
}

// Export as PDF
if ($format === 'pdf') {
    require_once __DIR__ . '/../../../app/Libraries/SAMSPdfReport.php';
    
    $pdf = new SAMSPdfReport('Daily Attendance Summary', 'L', 'A4');
    
    // Build metadata section
    $metadata = '<div class="date-info" style="text-align: center; background: #F1F5F9; padding: 16px; border-radius: 8px; margin-bottom: 20px;">';
    $metadata .= '<h3 style="color: #0EA5E9; margin: 0; font-size: 18px;">' . date('l, F d, Y', strtotime($date)) . '</h3>';
    $metadata .= '</div>';
    
    // Build statistics section
    $metadata .= '<div class="metadata" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">';
    $metadata .= '<div style="text-align: center;"><p style="font-size: 24px; font-weight: bold; color: #0EA5E9; margin: 0;">' . $totalRecords . '</p><p style="font-size: 11px; color: #64748B; margin: 4px 0 0 0;">TOTAL RECORDS</p></div>';
    $metadata .= '<div style="text-align: center;"><p style="font-size: 24px; font-weight: bold; color: #10B981; margin: 0;">' . $totalPresent . '</p><p style="font-size: 11px; color: #64748B; margin: 4px 0 0 0;">PRESENT</p></div>';
    $metadata .= '<div style="text-align: center;"><p style="font-size: 24px; font-weight: bold; color: #EF4444; margin: 0;">' . $totalAbsent . '</p><p style="font-size: 11px; color: #64748B; margin: 4px 0 0 0;">ABSENT</p></div>';
    $metadata .= '<div style="text-align: center;"><p style="font-size: 24px; font-weight: bold; color: #F59E0B; margin: 0;">' . $totalLate . '</p><p style="font-size: 11px; color: #64748B; margin: 4px 0 0 0;">LATE</p></div>';
    $metadata .= '</div>';
    
    $metadata .= '<div class="metadata">';
    $metadata .= '<p><strong>Overall Attendance Rate:</strong> ' . number_format($attendanceRate, 2) . '%</p>';
    $metadata .= '<p><strong>Report Generated:</strong> ' . $reportDate . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Course', 'Class Group', 'Tutor', 'Present', 'Absent', 'Late', 'Total', 'Rate %'];
    $rows = [];
    
    foreach ($summary as $record) {
        $rate = $record['total_students'] > 0 ? round(($record['present_count'] / $record['total_students']) * 100, 2) : 0;
        
        $rows[] = [
            ($record['course_code'] ?? '') . ' - ' . ($record['course_name'] ?? 'N/A'),
            $record['class_group_name'] ?? 'N/A',
            $record['tutor_name'] ?? 'N/A',
            $record['present_count'] ?: '0',
            $record['absent_count'] ?: '0',
            $record['late_count'] ?: '0',
            $record['total_students'] ?: '0',
            number_format($rate, 2) . '%'
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'left', 'center', 'center', 'center', 'center', 'center']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'daily-attendance-' . $date . '.pdf');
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
            --color-gray-50: #F8FAFC;
            --color-gray-100: #F1F5F9;
            --color-gray-200: #E2E8F0;
            --color-gray-300: #CBD5E1;
            --color-gray-500: #64748B;
            --color-gray-600: #475569;
            --color-gray-700: #334155;
            --color-gray-800: #1E293B;
            --color-gray-900: #0F172A;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            margin: 20px;
            font-size: 13px;
            color: var(--color-gray-700);
            line-height: 1.5;
            background: #fff;
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 32px;
            border-bottom: 3px solid var(--color-primary);
            padding-bottom: 20px;
        }
        
        .report-header h1 {
            font-family: 'Poppins', sans-serif;
            margin: 0 0 8px 0;
            color: var(--color-primary);
            font-size: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .report-header h2 {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            color: var(--color-gray-800);
            font-size: 18px;
            font-weight: 600;
        }
        
        .date-info {
            background: var(--color-gray-50);
            border: 1px solid var(--color-gray-200);
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            text-align: center;
        }
        
        .date-info h3 {
            margin: 0;
            color: var(--color-primary);
            font-family: 'Poppins', sans-serif;
            font-size: 17px;
            font-weight: 600;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
        
        .stat-value {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 4px;
        }
        
        .stat-value.success { color: var(--color-success); }
        .stat-value.danger { color: var(--color-danger); }
        .stat-value.warning { color: var(--color-warning); }
        
        .stat-label {
            font-size: 12px;
            color: var(--color-gray-500);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            font-size: 13px;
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
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tbody tr:nth-child(even) {
            background: var(--color-gray-50);
        }
        
        tbody tr:hover {
            background: var(--color-gray-100);
        }
        
        .course-code {
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .course-name {
            font-size: 12px;
            color: var(--color-gray-500);
        }
        
        .count-present {
            color: var(--color-success);
            font-weight: 600;
        }
        
        .count-absent {
            color: var(--color-danger);
            font-weight: 600;
        }
        
        .count-late {
            color: var(--color-warning);
            font-weight: 600;
        }
        
        .no-print {
            margin-bottom: 24px;
            display: flex;
            gap: 12px;
        }
        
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
        
        .btn-primary {
            background: var(--color-primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--color-primary-dark);
        }
        
        .btn-secondary {
            background: var(--color-gray-100);
            color: var(--color-gray-700);
            border: 1px solid var(--color-gray-300);
        }
        
        .btn-secondary:hover {
            background: var(--color-gray-200);
        }
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: var(--color-gray-500);
        }
        
        @media print {
            .no-print { display: none; }
            body { margin: 0; font-size: 11px; }
            .stats-grid { gap: 10px; }
            .stat-card { padding: 12px; }
            .stat-value { font-size: 22px; }
        }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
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

    <div class="date-info">
        <h3><i class="fas fa-calendar-day"></i> <?php echo date('l, F d, Y', strtotime($date)); ?></h3>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $totalRecords; ?></div>
            <div class="stat-label">Total Records</div>
        </div>
        <div class="stat-card">
            <div class="stat-value success"><?php echo $totalPresent; ?></div>
            <div class="stat-label">Present</div>
        </div>
        <div class="stat-card">
            <div class="stat-value danger"><?php echo $totalAbsent; ?></div>
            <div class="stat-label">Absent</div>
        </div>
        <div class="stat-card">
            <div class="stat-value warning"><?php echo $attendanceRate; ?>%</div>
            <div class="stat-label">Attendance Rate</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Course</th>
                <th>Class Group</th>
                <th>Tutor</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Late</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($summary)): ?>
                <tr>
                    <td colspan="7" class="empty-message">
                        <i class="fas fa-inbox"></i> No attendance records for this date
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($summary as $record): ?>
                    <tr>
                        <td>
                            <div class="course-code"><?php echo htmlspecialchars($record['course_code']); ?></div>
                            <div class="course-name"><?php echo htmlspecialchars($record['course_name']); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($record['class_group_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['tutor_name']); ?></td>
                        <td class="count-present"><?php echo $record['present_count']; ?></td>
                        <td class="count-absent"><?php echo $record['absent_count']; ?></td>
                        <td class="count-late"><?php echo $record['late_count']; ?></td>
                        <td><strong><?php echo $record['total_students']; ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 32px; padding-top: 16px; border-top: 1px solid var(--color-gray-200); text-align: center; font-size: 11px; color: var(--color-gray-500);">
        Generated on <?php echo $reportDate; ?> | Student Attendance Management System
    </div>
</body>
</html>
