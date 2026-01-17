<?php
/**
 * Bulk Student Import
 * CSV/Excel file upload and batch student enrollment
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get dropdown data for mapping
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");
$classGroups = $db->fetchAll("SELECT * FROM class_groups ORDER BY class_group_name");

$successCount = 0;
$errorCount = 0;
$errors = [];
$imported = [];

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect('/admin/students/upload.php');
    }

    $file = $_FILES['csv_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds maximum upload size',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form maximum size',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        ];
        $_SESSION['error'] = $uploadErrors[$file['error']] ?? 'Unknown upload error';
        redirect('/admin/students/upload.php');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['csv', 'txt'])) {
        $_SESSION['error'] = 'Please upload a CSV file (.csv or .txt)';
        redirect('/admin/students/upload.php');
    }

    // Parse CSV
    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        $_SESSION['error'] = 'Unable to read uploaded file';
        redirect('/admin/students/upload.php');
    }

    // Read header row
    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        $_SESSION['error'] = 'CSV file appears to be empty';
        redirect('/admin/students/upload.php');
    }

    // Normalize headers
    $header = array_map(function($h) {
        return strtolower(trim(str_replace([' ', '-'], '_', $h)));
    }, $header);

    // Define column mapping
    $columnMap = [
        'student_number' => ['student_number', 'student_no', 'studentno', 'id', 'student_id', 'matric_no', 'matricno'],
        'first_name' => ['first_name', 'firstname', 'given_name', 'givenname'],
        'last_name' => ['last_name', 'lastname', 'surname', 'family_name', 'familyname'],
        'full_name' => ['full_name', 'fullname', 'name', 'student_name', 'studentname'],
        'email' => ['email', 'email_address', 'e_mail'],
        'phone_number' => ['phone_number', 'phone', 'tel', 'telephone', 'mobile', 'cell'],
        'date_of_birth' => ['date_of_birth', 'dob', 'birth_date', 'birthdate'],
        'gender' => ['gender', 'sex'],
        'address' => ['address', 'home_address'],
        'enrollment_date' => ['enrollment_date', 'enrolment_date', 'enrolled_date', 'admission_date'],
    ];

    // Find column indices
    $columnIndices = [];
    foreach ($columnMap as $field => $aliases) {
        foreach ($aliases as $alias) {
            $idx = array_search($alias, $header);
            if ($idx !== false) {
                $columnIndices[$field] = $idx;
                break;
            }
        }
    }

    // Check required columns - need either first_name+last_name OR full_name
    $hasFirstLast = isset($columnIndices['first_name']) && isset($columnIndices['last_name']);
    $hasFullName = isset($columnIndices['full_name']);
    
    if (!isset($columnIndices['student_number']) || (!$hasFirstLast && !$hasFullName)) {
        fclose($handle);
        $_SESSION['error'] = 'CSV must contain "Student Number" and either "First Name" + "Last Name" OR "Full Name" columns';
        redirect('/admin/students/upload.php');
    }

    // Get default values from form
    $defaultProgramme = $_POST['default_programme'] ?? null;
    $defaultLevel = $_POST['default_level'] ?? null;
    $defaultClassGroup = $_POST['default_class_group'] ?? null;
    $skipDuplicates = isset($_POST['skip_duplicates']);

    // Process rows
    $rowNumber = 1;
    while (($row = fgetcsv($handle)) !== false) {
        $rowNumber++;
        
        // Skip empty rows
        if (count(array_filter($row)) === 0) {
            continue;
        }

        $studentNumber = trim($row[$columnIndices['student_number']] ?? '');
        
        // Handle name columns - support both first_name/last_name and full_name
        $firstName = '';
        $lastName = '';
        
        if (isset($columnIndices['first_name']) && isset($columnIndices['last_name'])) {
            $firstName = trim($row[$columnIndices['first_name']] ?? '');
            $lastName = trim($row[$columnIndices['last_name']] ?? '');
        } elseif (isset($columnIndices['full_name'])) {
            $fullName = trim($row[$columnIndices['full_name']] ?? '');
            // Split full name into first and last
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0] ?? '';
            $lastName = $nameParts[1] ?? '';
        }
        
        $displayName = trim($firstName . ' ' . $lastName);

        // Validate required fields
        if (empty($studentNumber)) {
            $errors[] = "Row $rowNumber: Missing student number";
            $errorCount++;
            continue;
        }

        if (empty($firstName)) {
            $errors[] = "Row $rowNumber: Missing first name for student $studentNumber";
            $errorCount++;
            continue;
        }
        
        if (empty($lastName)) {
            $errors[] = "Row $rowNumber: Missing last name for student $studentNumber";
            $errorCount++;
            continue;
        }

        // Check for duplicates
        $existing = $db->fetchOne(
            "SELECT student_id FROM students WHERE student_number = ?",
            [$studentNumber]
        );

        if ($existing) {
            if ($skipDuplicates) {
                $errors[] = "Row $rowNumber: Student $studentNumber already exists (skipped)";
                continue;
            } else {
                $errors[] = "Row $rowNumber: Student $studentNumber already exists";
                $errorCount++;
                continue;
            }
        }

        // Build student data
        $studentData = [
            'student_number' => $studentNumber,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => isset($columnIndices['email']) ? trim($row[$columnIndices['email']] ?? '') : null,
            'phone_number' => isset($columnIndices['phone_number']) ? trim($row[$columnIndices['phone_number']] ?? '') : null,
            'enrollment_date' => isset($columnIndices['enrollment_date']) ? trim($row[$columnIndices['enrollment_date']] ?? '') : date('Y-m-d'),
            'programme_id' => $defaultProgramme ?: null,
            'level_id' => $defaultLevel ?: null,
            'class_group_id' => $defaultClassGroup ?: null,
            'enrollment_status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        // Validate enrollment date format
        if ($studentData['enrollment_date'] && !strtotime($studentData['enrollment_date'])) {
            $studentData['enrollment_date'] = date('Y-m-d');
        }

        try {
            // Insert student
            $columns = implode(', ', array_keys($studentData));
            $placeholders = implode(', ', array_fill(0, count($studentData), '?'));
            
            $db->query(
                "INSERT INTO students ($columns) VALUES ($placeholders)",
                array_values($studentData)
            );

            $successCount++;
            $imported[] = [
                'number' => $studentNumber,
                'name' => $displayName
            ];
        } catch (Exception $e) {
            $errors[] = "Row $rowNumber: Failed to insert $studentNumber - " . $e->getMessage();
            $errorCount++;
        }
    }

    fclose($handle);

    // Set result message
    if ($successCount > 0) {
        $_SESSION['upload_success'] = $successCount;
        $_SESSION['upload_imported'] = $imported;
    }
    if ($errorCount > 0) {
        $_SESSION['upload_errors'] = $errors;
        $_SESSION['upload_error_count'] = $errorCount;
    }

    redirect('/admin/students/upload.php?result=1');
}

// Get results from session
$uploadSuccess = $_SESSION['upload_success'] ?? 0;
$uploadImported = $_SESSION['upload_imported'] ?? [];
$uploadErrors = $_SESSION['upload_errors'] ?? [];
$uploadErrorCount = $_SESSION['upload_error_count'] ?? 0;
$hasResult = isset($_GET['result']);

// Clear session data
unset($_SESSION['upload_success'], $_SESSION['upload_imported'], $_SESSION['upload_errors'], $_SESSION['upload_error_count']);

// Generate CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pageTitle = 'Import Students';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
        
        <main class="main-content">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="/admin/dashboard.php" class="breadcrumb-item">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                <a href="/admin/students.php" class="breadcrumb-item">Students</a>
                <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                <span class="breadcrumb-item active">Bulk Import</span>
            </nav>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-file-import"></i>
                        Bulk Student Import
                    </h1>
                    <p class="page-subtitle">Import multiple students from a CSV file</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/students.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Students
                    </a>
                </div>
            </div>

            <?php if ($hasResult && ($uploadSuccess > 0 || $uploadErrorCount > 0)): ?>
                <!-- Import Results -->
                <div class="results-container">
                    <?php if ($uploadSuccess > 0): ?>
                        <div class="result-card result-success">
                            <div class="result-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="result-content">
                                <h3>Import Successful</h3>
                                <p><strong><?= $uploadSuccess ?></strong> students were successfully imported.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($uploadErrorCount > 0): ?>
                        <div class="result-card result-error">
                            <div class="result-icon">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                            <div class="result-content">
                                <h3>Import Errors</h3>
                                <p><strong><?= $uploadErrorCount ?></strong> records could not be imported.</p>
                                
                                <div class="error-list-container">
                                    <button class="toggle-errors" onclick="toggleErrors()">
                                        <i class="fas fa-chevron-down"></i> Show Details
                                    </button>
                                    <ul class="error-list" id="errorList" style="display: none;">
                                        <?php foreach ($uploadErrors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="result-actions">
                        <a href="/admin/students.php" class="btn btn-primary">
                            <i class="fas fa-users"></i> View All Students
                        </a>
                        <a href="/admin/students/upload.php" class="btn btn-secondary">
                            <i class="fas fa-upload"></i> Import More
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="upload-container">
                    <!-- Instructions Card -->
                    <div class="instructions-card">
                        <h3><i class="fas fa-info-circle"></i> Import Instructions</h3>
                        <div class="instructions-content">
                            <div class="instruction-step">
                                <span class="step-number">1</span>
                                <div class="step-content">
                                    <h4>Prepare Your CSV File</h4>
                                    <p>Create a CSV file with student data. Required columns: <strong>Student Number</strong> and <strong>Full Name</strong>.</p>
                                </div>
                            </div>
                            <div class="instruction-step">
                                <span class="step-number">2</span>
                                <div class="step-content">
                                    <h4>Optional Columns</h4>
                                    <p>You can also include: Email, Phone Number, Date of Birth, Gender, Address, Enrollment Date.</p>
                                </div>
                            </div>
                            <div class="instruction-step">
                                <span class="step-number">3</span>
                                <div class="step-content">
                                    <h4>Set Default Values</h4>
                                    <p>Select default programme, level, and class group for all imported students.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Sample CSV Download -->
                        <div class="sample-download">
                            <a href="javascript:downloadSample()" class="btn btn-ghost">
                                <i class="fas fa-download"></i> Download Sample CSV
                            </a>
                        </div>
                    </div>

                    <!-- Upload Form -->
                    <form method="POST" enctype="multipart/form-data" class="upload-form" id="uploadForm">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <!-- File Upload Area -->
                        <div class="upload-area" id="uploadArea">
                            <input type="file" name="csv_file" id="csvFile" accept=".csv,.txt" required>
                            <div class="upload-content">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="upload-text">
                                    <span class="upload-title">Drag & drop your CSV file here</span>
                                    <span class="upload-subtitle">or click to browse</span>
                                </div>
                                <span class="upload-formats">Supported formats: CSV, TXT</span>
                            </div>
                            <div class="file-selected" id="fileSelected" style="display: none;">
                                <i class="fas fa-file-csv"></i>
                                <span class="file-name" id="fileName"></span>
                                <button type="button" class="remove-file" onclick="removeFile()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Default Values -->
                        <div class="form-section">
                            <h4>Default Values for Imported Students</h4>
                            <p class="section-desc">These values will be applied to all imported students.</p>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Programme</label>
                                    <select name="default_programme" class="form-select">
                                        <option value="">-- Select Programme --</option>
                                        <?php foreach ($programmes as $prog): ?>
                                            <option value="<?= $prog['programme_id'] ?>">
                                                <?= htmlspecialchars($prog['programme_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Level</label>
                                    <select name="default_level" class="form-select">
                                        <option value="">-- Select Level --</option>
                                        <?php foreach ($levels as $level): ?>
                                            <option value="<?= $level['level_id'] ?>">
                                                <?= htmlspecialchars($level['level_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Class Group</label>
                                    <select name="default_class_group" class="form-select">
                                        <option value="">-- Select Class Group --</option>
                                        <?php foreach ($classGroups as $cg): ?>
                                            <option value="<?= $cg['class_group_id'] ?>">
                                                <?= htmlspecialchars($cg['class_group_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="form-section">
                            <h4>Import Options</h4>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="skip_duplicates" checked>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">
                                        Skip duplicate student numbers
                                        <span class="checkbox-hint">Existing students with the same ID will be skipped without error</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="form-actions">
                            <a href="/admin/students.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary" id="importBtn" disabled>
                                <i class="fas fa-file-import"></i> Import Students
                            </button>
                        </div>
                    </form>

                    <!-- Column Reference -->
                    <div class="column-reference">
                        <h4><i class="fas fa-table"></i> Supported Column Names</h4>
                        <div class="columns-grid">
                            <div class="column-item">
                                <span class="column-name">Student Number *</span>
                                <span class="column-aliases">student_number, student_no, id, matric_no</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">First Name *</span>
                                <span class="column-aliases">first_name, firstname, given_name</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">Last Name *</span>
                                <span class="column-aliases">last_name, lastname, surname, family_name</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">Full Name (alt) *</span>
                                <span class="column-aliases">full_name, name (will be split into first/last)</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">Email</span>
                                <span class="column-aliases">email, email_address</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">Phone Number</span>
                                <span class="column-aliases">phone_number, phone, mobile, tel</span>
                            </div>
                            <div class="column-item">
                                <span class="column-name">Enrollment Date</span>
                                <span class="column-aliases">enrollment_date, admission_date</span>
                            </div>
                        </div>
                        <p class="column-note">* Required: Student Number + (First Name & Last Name) OR (Full Name)</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const csvFile = document.getElementById('csvFile');
        const fileSelected = document.getElementById('fileSelected');
        const fileName = document.getElementById('fileName');
        const importBtn = document.getElementById('importBtn');
        const uploadContent = uploadArea?.querySelector('.upload-content');

        // Drag and drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea?.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea?.addEventListener(eventName, () => {
                uploadArea.classList.add('drag-over');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea?.addEventListener(eventName, () => {
                uploadArea.classList.remove('drag-over');
            });
        });

        uploadArea?.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        });

        csvFile?.addEventListener('change', function() {
            if (this.files.length > 0) {
                handleFile(this.files[0]);
            }
        });

        function handleFile(file) {
            const ext = file.name.split('.').pop().toLowerCase();
            if (!['csv', 'txt'].includes(ext)) {
                alert('Please select a CSV file');
                return;
            }

            fileName.textContent = file.name;
            uploadContent.style.display = 'none';
            fileSelected.style.display = 'flex';
            importBtn.disabled = false;
        }

        function removeFile() {
            csvFile.value = '';
            uploadContent.style.display = 'flex';
            fileSelected.style.display = 'none';
            importBtn.disabled = true;
        }

        function downloadSample() {
            const csvContent = `Student Number,First Name,Last Name,Email,Phone Number
STU001,John,Smith,john.smith@email.com,+1234567890
STU002,Jane,Doe,jane.doe@email.com,+0987654321
STU003,Bob,Johnson,bob.johnson@email.com,+1122334455`;

            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'student-import-template.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }

        function toggleErrors() {
            const list = document.getElementById('errorList');
            const btn = document.querySelector('.toggle-errors');
            if (list.style.display === 'none') {
                list.style.display = 'block';
                btn.innerHTML = '<i class="fas fa-chevron-up"></i> Hide Details';
            } else {
                list.style.display = 'none';
                btn.innerHTML = '<i class="fas fa-chevron-down"></i> Show Details';
            }
        }

        // Form validation
        document.getElementById('uploadForm')?.addEventListener('submit', function(e) {
            if (!csvFile.files.length) {
                e.preventDefault();
                alert('Please select a CSV file to import');
            }
        });
    </script>

    <style>
        .upload-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .instructions-card {
            background: linear-gradient(135deg, var(--color-primary-pale) 0%, #E0F2FE 100%);
            border: 1px solid var(--color-primary-light);
            border-radius: var(--radius-lg);
            padding: var(--space-24);
            margin-bottom: var(--space-24);
        }

        .instructions-card h3 {
            display: flex;
            align-items: center;
            gap: var(--space-10);
            font-family: var(--font-family-heading);
            font-size: var(--font-size-18);
            color: var(--color-primary-dark);
            margin-bottom: var(--space-20);
        }

        .instructions-content {
            display: flex;
            flex-direction: column;
            gap: var(--space-16);
        }

        .instruction-step {
            display: flex;
            gap: var(--space-16);
            align-items: flex-start;
        }

        .step-number {
            width: 28px;
            height: 28px;
            background: var(--color-primary);
            color: white;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-14);
            flex-shrink: 0;
        }

        .step-content h4 {
            font-size: var(--font-size-14);
            color: var(--color-text-primary);
            margin-bottom: var(--space-4);
        }

        .step-content p {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .sample-download {
            margin-top: var(--space-20);
            padding-top: var(--space-16);
            border-top: 1px solid var(--color-primary-light);
        }

        .upload-form {
            background: white;
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            padding: var(--space-24);
            margin-bottom: var(--space-24);
        }

        .upload-area {
            border: 2px dashed var(--color-border-medium);
            border-radius: var(--radius-lg);
            padding: var(--space-40);
            text-align: center;
            cursor: pointer;
            position: relative;
            transition: all var(--duration-normal);
            margin-bottom: var(--space-24);
        }

        .upload-area:hover, .upload-area.drag-over {
            border-color: var(--color-primary);
            background: var(--color-primary-pale);
        }

        .upload-area input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }

        .upload-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--space-12);
        }

        .upload-icon {
            width: 64px;
            height: 64px;
            background: var(--color-primary-pale);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .upload-icon i {
            font-size: 28px;
            color: var(--color-primary);
        }

        .upload-title {
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            font-size: var(--font-size-16);
        }

        .upload-subtitle {
            color: var(--color-text-secondary);
            font-size: var(--font-size-14);
        }

        .upload-formats {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }

        .file-selected {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-12);
            padding: var(--space-16);
            background: var(--color-success-light);
            border-radius: var(--radius-md);
        }

        .file-selected i {
            font-size: 24px;
            color: var(--color-success);
        }

        .file-name {
            font-weight: var(--font-weight-medium);
            color: var(--color-success-dark);
        }

        .remove-file {
            background: none;
            border: none;
            padding: var(--space-8);
            cursor: pointer;
            color: var(--color-text-secondary);
            border-radius: var(--radius-full);
            transition: all var(--duration-fast);
        }

        .remove-file:hover {
            background: var(--color-error-light);
            color: var(--color-error);
        }

        .form-section {
            margin-bottom: var(--space-24);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border-light);
        }

        .form-section h4 {
            font-size: var(--font-size-16);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }

        .section-desc {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
            margin-bottom: var(--space-16);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: var(--space-16);
        }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }

        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: var(--space-12);
        }

        .checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: var(--space-12);
            cursor: pointer;
        }

        .checkbox-label input {
            position: absolute;
            opacity: 0;
        }

        .checkbox-custom {
            width: 20px;
            height: 20px;
            border: 2px solid var(--color-border-medium);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
            transition: all var(--duration-fast);
        }

        .checkbox-label input:checked + .checkbox-custom {
            background: var(--color-primary);
            border-color: var(--color-primary);
        }

        .checkbox-label input:checked + .checkbox-custom::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 11px;
            color: white;
        }

        .checkbox-text {
            display: flex;
            flex-direction: column;
        }

        .checkbox-hint {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
            margin-top: var(--space-4);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: var(--space-12);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border-light);
        }

        .column-reference {
            background: var(--color-gray-50);
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            padding: var(--space-20);
        }

        .column-reference h4 {
            display: flex;
            align-items: center;
            gap: var(--space-10);
            font-size: var(--font-size-16);
            color: var(--color-text-primary);
            margin-bottom: var(--space-16);
        }

        .columns-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-12);
        }

        @media (max-width: 640px) {
            .columns-grid { grid-template-columns: 1fr; }
        }

        .column-item {
            background: white;
            padding: var(--space-12);
            border-radius: var(--radius-md);
            border: 1px solid var(--color-border-light);
        }

        .column-name {
            display: block;
            font-weight: var(--font-weight-medium);
            color: var(--color-text-primary);
            margin-bottom: var(--space-4);
        }

        .column-aliases {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
            font-family: 'SF Mono', Monaco, monospace;
        }

        .column-note {
            margin-top: var(--space-12);
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }

        /* Results */
        .results-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .result-card {
            display: flex;
            gap: var(--space-20);
            padding: var(--space-24);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-16);
        }

        .result-success {
            background: var(--color-success-light);
            border: 1px solid var(--color-success);
        }

        .result-error {
            background: var(--color-error-light);
            border: 1px solid var(--color-error);
        }

        .result-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .result-success .result-icon {
            background: var(--color-success);
            color: white;
        }

        .result-error .result-icon {
            background: var(--color-error);
            color: white;
        }

        .result-icon i { font-size: 20px; }

        .result-content h3 {
            font-size: var(--font-size-18);
            margin-bottom: var(--space-4);
        }

        .result-success .result-content h3 { color: var(--color-success-dark); }
        .result-error .result-content h3 { color: var(--color-error-dark); }

        .result-content p {
            font-size: var(--font-size-14);
        }

        .result-success .result-content p { color: var(--color-success-dark); }
        .result-error .result-content p { color: var(--color-error-dark); }

        .toggle-errors {
            background: none;
            border: none;
            color: var(--color-error-dark);
            cursor: pointer;
            font-size: var(--font-size-13);
            padding: var(--space-8) 0;
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .error-list {
            margin-top: var(--space-12);
            padding-left: var(--space-20);
            font-size: var(--font-size-13);
        }

        .error-list li {
            margin-bottom: var(--space-6);
            color: var(--color-error-dark);
        }

        .result-actions {
            display: flex;
            justify-content: center;
            gap: var(--space-12);
            margin-top: var(--space-24);
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            margin-bottom: var(--space-24);
            font-size: var(--font-size-14);
        }

        .breadcrumb-item {
            color: var(--color-text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: var(--space-6);
        }

        .breadcrumb-item:hover:not(.active) {
            color: var(--color-primary);
        }

        .breadcrumb-item.active {
            color: var(--color-text-primary);
            font-weight: var(--font-weight-medium);
        }

        .breadcrumb-separator {
            color: var(--color-text-disabled);
            font-size: 10px;
        }
    </style>
</body>
</html>
