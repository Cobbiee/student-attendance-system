<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$courseId = $_GET['course_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$format = $_GET['format'] ?? 'html';

if (empty($courseId)) {
    die('Course ID is required');
}

// Get course details
$course = $db->fetchOne(
    "SELECT c.*, p.programme_name, l.level_name, s.semester_name, ay.year_name
     FROM courses c
     LEFT JOIN programmes p ON c.programme_id = p.programme_id
     LEFT JOIN levels l ON c.level_id = l.level_id
     LEFT JOIN semesters s ON c.semester_id = s.semester_id
     LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
     WHERE c.course_id = ?",
    [$courseId]
);

if (!$course) {
    die('Course not found');
}

// Build attendance query
$query = "SELECT ar.attendance_date, ar.attendance_status,
                 COUNT(*) as student_count,
                 cg.class_group_name,
                 u.full_name as tutor_name
          FROM attendance_records ar
          JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
          JOIN users u ON ar.tutor_id = u.user_id
          WHERE ar.course_id = ?";

$params = [$courseId];

if ($dateFrom) {
    $query .= " AND ar.attendance_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $query .= " AND ar.attendance_date <= ?";
    $params[] = $dateTo;
}

$query .= " GROUP BY ar.attendance_date, ar.attendance_status, cg.class_group_id
            ORDER BY ar.attendance_date DESC, cg.class_group_name";

$records = $db->fetchAll($query, $params);

// Calculate summary statistics
$totalPresent = 0;
$totalAbsent = 0;
$totalLate = 0;

foreach ($records as $record) {
    if ($record['attendance_status'] === 'present') $totalPresent += $record['student_count'];
    if ($record['attendance_status'] === 'absent') $totalAbsent += $record['student_count'];
    if ($record['attendance_status'] === 'late') $totalLate += $record['student_count'];
}

$totalRecords = $totalPresent + $totalAbsent + $totalLate;
$attendanceRate = $totalRecords > 0 ? round(($totalPresent / $totalRecords) * 100, 2) : 0;

$reportTitle = "Course Attendance Report";
$reportDate = date('F d, Y \a\t H:i');

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="course-attendance-' . $course['course_code'] . '-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Course Attendance Report']);
    fputcsv($output, ['Course', $course['course_code'] . ' - ' . $course['course_name']]);
    fputcsv($output, ['Programme', $course['programme_name']]);
    fputcsv($output, ['']);
    fputcsv($output, ['Date', 'Class Group', 'Tutor', 'Status', 'Student Count']);
    
    foreach ($records as $record) {
        fputcsv($output, [
            $record['attendance_date'],
            $record['class_group_name'],
            $record['tutor_name'],
            ucfirst($record['attendance_status']),
            $record['student_count']
        ]);
    }
    
    fclose($output);
    exit;
}

// Export as PDF
if ($format === 'pdf') {
    require_once __DIR__ . '/../../../app/Libraries/SAMSPdfReport.php';
    
    $pdf = new SAMSPdfReport('Course Attendance Report', 'L', 'A4');
    
    // Build course information section
    $metadata = '<div class="metadata">';
    $metadata .= '<p class="course-code"><strong>Course:</strong> ' . htmlspecialchars($course['course_code']) . ' - ' . htmlspecialchars($course['course_name']) . '</p>';
    $metadata .= '<p><strong>Programme:</strong> ' . htmlspecialchars($course['programme_name'] ?? 'N/A') . '</p>';
    $metadata .= '<p><strong>Level:</strong> ' . htmlspecialchars($course['level_name'] ?? 'N/A') . '</p>';
    $metadata .= '<p><strong>Semester:</strong> ' . htmlspecialchars($course['semester_name'] ?? 'N/A') . ' (' . htmlspecialchars($course['year_name'] ?? 'N/A') . ')</p>';
    
    if ($dateFrom || $dateTo) {
        $metadata .= '<p><strong>Date Range:</strong> ';
        $metadata .= ($dateFrom ? date('F d, Y', strtotime($dateFrom)) : 'Start');
        $metadata .= ' to ';
        $metadata .= ($dateTo ? date('F d, Y', strtotime($dateTo)) : 'Present');
        $metadata .= '</p>';
    }
    
    $metadata .= '<hr style="margin: 12px 0; border: none; border-top: 1px solid #e2e8f0;">';
    $metadata .= '<p><strong>Total Records:</strong> ' . $totalRecords . '</p>';
    $metadata .= '<p><strong>Present:</strong> ' . $totalPresent . ' | <strong>Absent:</strong> ' . $totalAbsent . ' | <strong>Late:</strong> ' . $totalLate . '</p>';
    $metadata .= '<p><strong>Attendance Rate:</strong> ' . number_format($attendanceRate, 2) . '%</p>';
    $metadata .= '<p><strong>Report Generated:</strong> ' . $reportDate . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Date', 'Class Group', 'Tutor', 'Status', 'Student Count'];
    $rows = [];
    
    foreach ($records as $record) {
        $rows[] = [
            date('M d, Y', strtotime($record['attendance_date'])),
            $record['class_group_name'] ?? 'N/A',
            $record['tutor_name'] ?? 'N/A',
            ucfirst($record['attendance_status']),
            $record['student_count']
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'left', 'center', 'center']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'course-attendance-' . $course['course_code'] . '-' . date('Y-m-d') . '.pdf');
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
        
        .course-info {
            background: var(--color-gray-50);
            border: 1px solid var(--color-gray-200);
            border-left: 4px solid var(--color-primary);
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 20px;
        }
        
        .course-info p {
            margin: 6px 0;
            font-size: 13px;
        }
        
        .course-code {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .course-name {
            color: var(--color-gray-500);
            font-size: 12px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin: 20px 0;
        }
        
        .stat-card {
            background: #fff;
            border: 1px solid var(--color-gray-200);
            padding: 18px;
            text-align: center;
            border-radius: 8px;
        }
        
        .stat-value {
            font-family: 'Poppins', sans-serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 4px;
        }
        
        .stat-value.success { color: var(--color-success); }
        .stat-value.danger { color: var(--color-danger); }
        .stat-value.warning { color: var(--color-warning); }
        
        .stat-label {
            font-size: 11px;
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
        
        .status-present { color: var(--color-success); font-weight: 600; }
        .status-absent { color: var(--color-danger); font-weight: 600; }
        .status-late { color: var(--color-warning); font-weight: 600; }
        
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

    <div class="course-info">
        <p class="course-code">
            <i class="fas fa-book"></i> 
            <?php echo htmlspecialchars($course['course_code']); ?>
            <span class="course-name">— <?php echo htmlspecialchars($course['course_name']); ?></span>
        </p>
        <p><strong>Programme:</strong> <?php echo htmlspecialchars($course['programme_name']); ?> | 
           <strong>Level:</strong> <?php echo htmlspecialchars($course['level_name']); ?> |
           <strong>Semester:</strong> <?php echo htmlspecialchars($course['year_name'] . ' - ' . $course['semester_name']); ?></p>
        <p><strong><i class="fas fa-clock"></i> Generated:</strong> <?php echo $reportDate; ?></p>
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
                <th>Date</th>
                <th>Class Group</th>
                <th>Tutor</th>
                <th>Status</th>
                <th>Student Count</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($records)): ?>
                <tr>
                    <td colspan="5" class="empty-message">
                        <i class="fas fa-inbox"></i> No attendance records found
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($records as $record): ?>
                    <?php
                    $statusClass = 'status-' . $record['attendance_status'];
                    ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                        <td><?php echo htmlspecialchars($record['class_group_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['tutor_name']); ?></td>
                        <td class="<?php echo $statusClass; ?>"><?php echo ucfirst($record['attendance_status']); ?></td>
                        <td><strong><?php echo $record['student_count']; ?></strong></td>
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
