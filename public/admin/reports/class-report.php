<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$classGroupId = $_GET['class_group_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$format = $_GET['format'] ?? 'html';

if (empty($classGroupId)) {
    die('Class Group ID is required');
}

// Get class group details
$classGroup = $db->fetchOne(
    "SELECT cg.*, p.programme_name, l.level_name
     FROM class_groups cg
     LEFT JOIN programmes p ON cg.programme_id = p.programme_id
     LEFT JOIN levels l ON cg.level_id = l.level_id
     WHERE cg.class_group_id = ?",
    [$classGroupId]
);

if (!$classGroup) {
    die('Class Group not found');
}

// Get students in the class group with attendance stats
$query = "SELECT s.student_number, s.first_name, s.last_name,
                 COUNT(DISTINCT ar.attendance_id) as total_records,
                 SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
                 SUM(CASE WHEN ar.attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                 SUM(CASE WHEN ar.attendance_status = 'late' THEN 1 ELSE 0 END) as late_count,
                 ROUND((SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(ar.attendance_id)), 2) as attendance_percentage
          FROM students s
          LEFT JOIN attendance_records ar ON s.student_id = ar.student_id";

$params = [$classGroupId];
$query .= " WHERE s.class_group_id = ?";

if ($dateFrom) {
    $query .= " AND ar.attendance_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $query .= " AND ar.attendance_date <= ?";
    $params[] = $dateTo;
}

$query .= " GROUP BY s.student_id ORDER BY s.student_number";

$students = $db->fetchAll($query, $params);

$reportTitle = "Class Group Attendance Report";
$reportDate = date('F d, Y \a\t H:i');

// Calculate class averages
$totalStudents = count($students);
$avgAttendance = 0;
if ($totalStudents > 0) {
    $sum = 0;
    foreach ($students as $student) {
        $sum += $student['attendance_percentage'] ?? 0;
    }
    $avgAttendance = round($sum / $totalStudents, 2);
}

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="class-group-report-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Class Group Attendance Report']);
    fputcsv($output, ['Class Group', $classGroup['class_group_name']]);
    fputcsv($output, ['Programme', $classGroup['programme_name']]);
    fputcsv($output, ['']);
    fputcsv($output, ['Student Number', 'Name', 'Total Records', 'Present', 'Absent', 'Late', 'Attendance %']);
    
    foreach ($students as $student) {
        fputcsv($output, [
            $student['student_number'],
            $student['first_name'] . ' ' . $student['last_name'],
            $student['total_records'] ?: 0,
            $student['present_count'] ?: 0,
            $student['absent_count'] ?: 0,
            $student['late_count'] ?: 0,
            $student['attendance_percentage'] ?? '0.00'
        ]);
    }
    
    fclose($output);
    exit;
}

// Export as PDF
if ($format === 'pdf') {
    require_once __DIR__ . '/../../../app/Libraries/SAMSPdfReport.php';
    
    $pdf = new SAMSPdfReport('Class Group Attendance Report', 'L', 'A4');
    
    // Build class information section
    $metadata = '<div class="metadata">';
    $metadata .= '<p class="class-name"><strong>Class Group:</strong> ' . htmlspecialchars($classGroup['class_group_name']) . '</p>';
    $metadata .= '<p><strong>Programme:</strong> ' . htmlspecialchars($classGroup['programme_name'] ?? 'N/A') . '</p>';
    $metadata .= '<p><strong>Level:</strong> ' . htmlspecialchars($classGroup['level_name'] ?? 'N/A') . '</p>';
    
    if ($dateFrom || $dateTo) {
        $metadata .= '<p><strong>Date Range:</strong> ';
        $metadata .= ($dateFrom ? date('F d, Y', strtotime($dateFrom)) : 'Start');
        $metadata .= ' to ';
        $metadata .= ($dateTo ? date('F d, Y', strtotime($dateTo)) : 'Present');
        $metadata .= '</p>';
    }
    
    $metadata .= '<p><strong>Total Students:</strong> ' . $totalStudents . '</p>';
    $metadata .= '<p><strong>Class Average Attendance:</strong> ' . number_format($avgAttendance, 2) . '%</p>';
    $metadata .= '<p><strong>Report Generated:</strong> ' . $reportDate . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Student Number', 'Name', 'Total Records', 'Present', 'Absent', 'Late', 'Attendance %'];
    $rows = [];
    
    foreach ($students as $student) {
        $attendancePercent = $student['attendance_percentage'] ?? 0;
        $rows[] = [
            $student['student_number'] ?? 'N/A',
            ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''),
            $student['total_records'] ?: '0',
            $student['present_count'] ?: '0',
            $student['absent_count'] ?: '0',
            $student['late_count'] ?: '0',
            number_format($attendancePercent, 2) . '%'
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'center', 'center', 'center', 'center', 'center']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'class-group-report-' . date('Y-m-d') . '.pdf');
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
        
        .class-info {
            background: var(--color-gray-50);
            border: 1px solid var(--color-gray-200);
            border-left: 4px solid var(--color-primary);
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 20px;
        }
        
        .class-info p {
            margin: 6px 0;
            font-size: 13px;
        }
        
        .class-name {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin: 20px 0;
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
            margin-top: 20px;
            font-size: 12px;
        }
        
        th, td {
            border: 1px solid var(--color-gray-200);
            padding: 10px 12px;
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
        
        .student-number {
            font-family: 'SF Mono', Monaco, 'Courier New', monospace;
            font-size: 11px;
            color: var(--color-gray-600);
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-success { background: var(--color-success); color: white; }
        .badge-warning { background: var(--color-warning); color: white; }
        .badge-danger { background: var(--color-danger); color: white; }
        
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
        
        .empty-message { text-align: center; padding: 40px; color: var(--color-gray-500); }
        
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

    <div class="class-info">
        <p class="class-name"><i class="fas fa-users"></i> <?php echo htmlspecialchars($classGroup['class_group_name']); ?></p>
        <p><strong>Programme:</strong> <?php echo htmlspecialchars($classGroup['programme_name']); ?> | 
           <strong>Level:</strong> <?php echo htmlspecialchars($classGroup['level_name']); ?></p>
        <p><strong><i class="fas fa-clock"></i> Generated:</strong> <?php echo $reportDate; ?></p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $totalStudents; ?></div>
            <div class="stat-label">Total Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-value success"><?php echo $avgAttendance; ?>%</div>
            <div class="stat-label">Class Average Attendance</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student No.</th>
                <th>Name</th>
                <th>Total</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Late</th>
                <th>Attendance</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="7" class="empty-message">
                        <i class="fas fa-inbox"></i> No students found in this class group
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <?php
                    $percentage = $student['attendance_percentage'] ?? 0;
                    $badgeClass = $percentage >= 75 ? 'badge-success' : ($percentage >= 50 ? 'badge-warning' : 'badge-danger');
                    ?>
                    <tr>
                        <td class="student-number"><?php echo htmlspecialchars($student['student_number']); ?></td>
                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td><?php echo $student['total_records'] ?: 0; ?></td>
                        <td style="color: var(--color-success); font-weight: 600;"><?php echo $student['present_count'] ?: 0; ?></td>
                        <td style="color: var(--color-danger); font-weight: 600;"><?php echo $student['absent_count'] ?: 0; ?></td>
                        <td style="color: var(--color-warning); font-weight: 600;"><?php echo $student['late_count'] ?: 0; ?></td>
                        <td>
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo number_format($percentage, 1); ?>%
                            </span>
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
