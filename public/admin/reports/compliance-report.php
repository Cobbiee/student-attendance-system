<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get parameters
$semesterId = $_GET['semester_id'] ?? '';
$threshold = $_GET['threshold'] ?? 75;
$format = $_GET['format'] ?? 'html';

// Get attendance rules
$rules = $db->fetchOne("SELECT minimum_attendance_percentage FROM attendance_rules WHERE rule_id = 1");
$minAttendance = $rules['minimum_attendance_percentage'] ?? 75;

if (empty($threshold)) {
    $threshold = $minAttendance;
}

// Build query for students below threshold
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
          INNER JOIN attendance_records ar ON s.student_id = ar.student_id";

$params = [];

if ($semesterId) {
    $query .= " INNER JOIN courses c ON ar.course_id = c.course_id
                WHERE c.semester_id = ?";
    $params[] = $semesterId;
}

$query .= " GROUP BY s.student_id
            HAVING attendance_percentage < ?
            ORDER BY attendance_percentage ASC";

$params[] = $threshold;

$students = $db->fetchAll($query, $params);

$reportTitle = "Attendance Compliance Report";
$reportDate = date('F d, Y \a\t H:i');

// Export as CSV
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="compliance-report-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Attendance Compliance Report']);
    fputcsv($output, ['Threshold', $threshold . '%']);
    fputcsv($output, ['']);
    fputcsv($output, ['Student Number', 'Name', 'Programme', 'Level', 'Class Group', 'Total Records', 'Present', 'Absent', 'Late', 'Attendance %', 'Shortfall']);
    
    foreach ($students as $student) {
        $shortfall = $threshold - ($student['attendance_percentage'] ?? 0);
        fputcsv($output, [
            $student['student_number'],
            $student['first_name'] . ' ' . $student['last_name'],
            $student['programme_name'],
            $student['level_name'],
            $student['class_group_name'],
            $student['total_records'],
            $student['present_count'],
            $student['absent_count'],
            $student['late_count'],
            $student['attendance_percentage'],
            number_format($shortfall, 2) . '%'
        ]);
    }
    
    fclose($output);
    exit;
}

// Export as PDF
if ($format === 'pdf') {
    require_once __DIR__ . '/../../../app/Libraries/SAMSPdfReport.php';
    
    $pdf = new SAMSPdfReport('Attendance Compliance Report', 'L', 'A4');
    
    // Build alert section
    $metadata = '<div class="alert" style="background: #FEF3C7; border: 2px solid #F59E0B; padding: 16px; border-radius: 8px; margin-bottom: 20px;">';
    $metadata .= '<p style="color: #92400E; font-weight: 600; margin-bottom: 8px;">⚠️ Compliance Alert</p>';
    $metadata .= '<p style="color: #78350F;">The following students have attendance below the required threshold of <strong>' . $threshold . '%</strong></p>';
    $metadata .= '</div>';
    
    // Build metadata section
    $metadata .= '<div class="metadata">';
    $metadata .= '<p><strong>Minimum Required Attendance:</strong> ' . $threshold . '%</p>';
    $metadata .= '<p><strong>Students Below Threshold:</strong> ' . count($students) . '</p>';
    
    if ($semesterId) {
        $semester = $db->fetchOne("SELECT semester_name FROM semesters WHERE semester_id = ?", [$semesterId]);
        $metadata .= '<p><strong>Semester:</strong> ' . htmlspecialchars($semester['semester_name'] ?? 'N/A') . '</p>';
    }
    
    $metadata .= '<p><strong>Report Generated:</strong> ' . $reportDate . '</p>';
    $metadata .= '</div>';
    
    // Build table data
    $headers = ['Student Number', 'Name', 'Programme', 'Level', 'Class Group', 'Total', 'Present', 'Absent', 'Late', 'Attendance %', 'Shortfall'];
    $rows = [];
    
    foreach ($students as $student) {
        $attendancePercent = $student['attendance_percentage'] ?? 0;
        $shortfall = $threshold - $attendancePercent;
        
        $rows[] = [
            $student['student_number'] ?? 'N/A',
            ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''),
            $student['programme_name'] ?? 'N/A',
            $student['level_name'] ?? 'N/A',
            $student['class_group_name'] ?? 'N/A',
            $student['total_records'] ?: '0',
            $student['present_count'] ?: '0',
            $student['absent_count'] ?: '0',
            $student['late_count'] ?: '0',
            number_format($attendancePercent, 2) . '%',
            number_format($shortfall, 2) . '%'
        ];
    }
    
    // Generate table HTML
    $tableHtml = SAMSPdfReport::generateTable($headers, $rows, ['left', 'left', 'left', 'left', 'left', 'center', 'center', 'center', 'center', 'center', 'center']);
    
    // Combine content
    $content = $metadata . $tableHtml;
    
    // Generate PDF
    $pdf->generateFromHTML($content, 'compliance-report-' . date('Y-m-d') . '.pdf');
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
        
        .alert {
            background: #FEF3C7;
            border: 1px solid var(--color-warning);
            border-left: 4px solid var(--color-warning);
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .alert-icon {
            font-size: 20px;
            color: var(--color-warning);
        }
        
        .alert-content {
            flex: 1;
        }
        
        .alert-title {
            font-weight: 600;
            color: var(--color-gray-800);
            margin-bottom: 4px;
        }
        
        .alert-text {
            font-size: 13px;
            color: var(--color-gray-700);
        }
        
        .metadata {
            background: var(--color-gray-50);
            border: 1px solid var(--color-gray-200);
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        
        .metadata-item {
            display: flex;
            gap: 8px;
        }
        
        .metadata-label {
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .metadata-value {
            color: var(--color-gray-600);
        }
        
        .count-badge {
            display: inline-block;
            background: var(--color-danger);
            color: white;
            padding: 4px 12px;
            border-radius: 16px;
            font-weight: 600;
            font-size: 13px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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
            font-size: 10px;
            color: var(--color-gray-600);
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-warning { background: var(--color-warning); color: white; }
        .badge-danger { background: var(--color-danger); color: white; }
        
        .shortfall {
            color: var(--color-danger);
            font-weight: 600;
        }
        
        .success-message {
            text-align: center;
            padding: 40px;
            color: var(--color-success);
            font-weight: 600;
        }
        
        .success-message i {
            font-size: 48px;
            margin-bottom: 16px;
        }
        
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
            table { font-size: 9px; }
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

    <div class="alert">
        <div class="alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="alert-content">
            <div class="alert-title">Non-Compliant Students Alert</div>
            <div class="alert-text">This report identifies students with attendance below the <?php echo $threshold; ?>% threshold. Immediate intervention may be required.</div>
        </div>
    </div>

    <div class="metadata">
        <div class="metadata-item">
            <span class="metadata-label"><i class="fas fa-clock"></i> Generated:</span>
            <span class="metadata-value"><?php echo $reportDate; ?></span>
        </div>
        <div class="metadata-item">
            <span class="metadata-label"><i class="fas fa-percentage"></i> Threshold:</span>
            <span class="metadata-value"><?php echo $threshold; ?>%</span>
        </div>
        <div class="metadata-item">
            <span class="metadata-label"><i class="fas fa-users"></i> Students Below Threshold:</span>
            <span class="count-badge"><?php echo count($students); ?></span>
        </div>
        <div class="metadata-item">
            <span class="metadata-label"><i class="fas fa-check-circle"></i> Minimum Required:</span>
            <span class="metadata-value"><?php echo $minAttendance; ?>%</span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student No.</th>
                <th>Name</th>
                <th>Programme</th>
                <th>Level</th>
                <th>Total</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Attendance</th>
                <th>Shortfall</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="9" class="success-message">
                        <i class="fas fa-check-circle"></i><br>
                        All students are meeting the attendance requirement!
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <?php
                    $percentage = $student['attendance_percentage'] ?? 0;
                    $shortfall = $threshold - $percentage;
                    $badgeClass = $percentage >= 50 ? 'badge-warning' : 'badge-danger';
                    ?>
                    <tr>
                        <td class="student-number"><?php echo htmlspecialchars($student['student_number']); ?></td>
                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($student['programme_name']); ?></td>
                        <td><?php echo htmlspecialchars($student['level_name']); ?></td>
                        <td><?php echo $student['total_records']; ?></td>
                        <td style="color: var(--color-success); font-weight: 600;"><?php echo $student['present_count']; ?></td>
                        <td style="color: var(--color-danger); font-weight: 600;"><?php echo $student['absent_count']; ?></td>
                        <td>
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo number_format($percentage, 1); ?>%
                            </span>
                        </td>
                        <td class="shortfall">-<?php echo number_format($shortfall, 1); ?>%</td>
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
