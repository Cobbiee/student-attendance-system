<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$programmeId = $_GET['programme_id'] ?? '';
$levelId = $_GET['level_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$format = $_GET['format'] ?? 'html';

// Build query
$query = "SELECT s.student_number, s.first_name, s.last_name, s.email,
                 p.programme_name, l.level_name, cg.class_group_name,
                 COUNT(DISTINCT ar.attendance_id) as total_records,
                 SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
                 SUM(CASE WHEN ar.attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                 SUM(CASE WHEN ar.attendance_status = 'late' THEN 1 ELSE 0 END) as late_count,
                 ROUND((SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(ar.attendance_id)), 2) as attendance_percentage
          FROM students s
          LEFT JOIN programmes p ON s.programme_id = p.programme_id
          LEFT JOIN levels l ON s.level_id = l.level_id
          LEFT JOIN class_groups cg ON s.class_group_id = cg.class_group_id
          LEFT JOIN attendance_records ar ON s.student_id = ar.student_id";

$whereConditions = [];
$params = [];

if ($programmeId) {
    $whereConditions[] = "s.programme_id = ?";
    $params[] = $programmeId;
}

if ($levelId) {
    $whereConditions[] = "s.level_id = ?";
    $params[] = $levelId;
}

if ($dateFrom) {
    $whereConditions[] = "ar.attendance_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $whereConditions[] = "ar.attendance_date <= ?";
    $params[] = $dateTo;
}

if (!empty($whereConditions)) {
    $query .= " WHERE " . implode(" AND ", $whereConditions);
}

$query .= " GROUP BY s.student_id ORDER BY s.student_number";

$students = $db->fetchAll($query, $params);

// Get report metadata
$reportTitle = "Student Attendance Report";
$reportDate = date('F d, Y \a\t H:i');
$filters = [];
if ($programmeId) {
    $prog = $db->fetchOne("SELECT programme_name FROM programmes WHERE programme_id = ?", [$programmeId]);
    $filters[] = "Programme: " . $prog['programme_name'];
}
if ($levelId) {
    $lev = $db->fetchOne("SELECT level_name FROM levels WHERE level_id = ?", [$levelId]);
    $filters[] = "Level: " . $lev['level_name'];
}
if ($dateFrom) $filters[] = "From: " . date('M d, Y', strtotime($dateFrom));
if ($dateTo) $filters[] = "To: " . date('M d, Y', strtotime($dateTo));

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student-attendance-report-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Student Number', 'Name', 'Programme', 'Level', 'Class Group', 'Total Records', 'Present', 'Absent', 'Late', 'Attendance %']);
    
    foreach ($students as $student) {
        fputcsv($output, [
            $student['student_number'],
            $student['first_name'] . ' ' . $student['last_name'],
            $student['programme_name'] ?? 'N/A',
            $student['level_name'] ?? 'N/A',
            $student['class_group_name'] ?? 'N/A',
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
    
    $pdf = new SAMSPdfReport('Student Attendance Report', 'L', 'A4');
    
    // Build metadata section
    $metadata = '<div class="metadata">';
    $metadata .= '<p><strong>Report Generated:</strong> ' . date('F d, Y \\a\\t H:i') . '</p>';
    
    if (!empty($filters)) {
        $metadata .= '<p><strong>Applied Filters:</strong></p>';
        $metadata .= '<ul style="margin: 8px 0 0 20px;">';
        foreach ($filters as $filter) {
            $metadata .= '<li>' . htmlspecialchars($filter) . '</li>';
        }
        $metadata .= '</ul>';
    }
    
    $metadata .= '<p><strong>Total Students:</strong> ' . count($students) . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Student Number', 'Name', 'Programme', 'Level', 'Total Records', 'Present', 'Absent', 'Late', 'Attendance %'];
    $rows = [];
    
    foreach ($students as $student) {
        $attendancePercent = $student['attendance_percentage'] ?? 0;
        $rows[] = [
            $student['student_number'] ?? 'N/A',
            ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''),
            $student['programme_name'] ?? 'N/A',
            $student['level_name'] ?? 'N/A',
            $student['total_records'] ?: '0',
            $student['present_count'] ?: '0',
            $student['absent_count'] ?: '0',
            $student['late_count'] ?: '0',
            number_format($attendancePercent, 2) . '%'
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'left', 'left', 'center', 'center', 'center', 'center', 'center']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'student-attendance-report-' . date('Y-m-d') . '.pdf');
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
        
        .metadata strong {
            color: var(--color-gray-800);
        }
        
        .filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        
        .filter-tag {
            background: var(--color-primary);
            color: white;
            padding: 4px 12px;
            border-radius: 16px;
            font-size: 11px;
            font-weight: 500;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-size: 11px;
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
            font-size: 10px;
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
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: var(--color-gray-500);
        }
        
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
            table { font-size: 9px; }
            th, td { padding: 6px 8px; }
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

    <div class="metadata">
        <p><strong><i class="fas fa-clock"></i> Generated:</strong> <?php echo $reportDate; ?></p>
        <p><strong><i class="fas fa-users"></i> Total Students:</strong> <?php echo count($students); ?></p>
        <?php if (!empty($filters)): ?>
            <div class="filter-tags">
                <strong style="line-height: 24px;"><i class="fas fa-filter"></i> Filters:</strong>
                <?php foreach ($filters as $filter): ?>
                    <span class="filter-tag"><?php echo htmlspecialchars($filter); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student No.</th>
                <th>Name</th>
                <th>Programme</th>
                <th>Level</th>
                <th>Class</th>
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
                    <td colspan="10" class="empty-message">
                        <i class="fas fa-inbox"></i> No student data available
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
                        <td><?php echo htmlspecialchars($student['programme_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($student['level_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($student['class_group_name'] ?? 'N/A'); ?></td>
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
