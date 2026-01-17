# Technical Assessment Report: Student Attendance Management System (SAMS)

**Date:** 2026-01-17
**Target System:** Custom PHP SAMS Application

---

## 1. System Architecture Analysis

### 1.1 Architecture Overview
The system utilizes a **custom monolithic MVC (Model-View-Controller)** architecture built on native PHP. It eschews heavy frameworks (like Laravel or Symfony) in favor of a lightweight, purpose-built structure.

*   **Backend:** PHP (7.4/8.0+)
*   **Database:** PostgreSQL (hosted on Neon)
*   **Frontend:** Vanilla JavaScript (ES6+), Custom CSS Framework (Bootstrap-inspired)
*   **Infrastructure:** Standard LAMP/LEMP stack compatibility.

### 1.2 Component Infrastructure
| Component | Implementation Detail |
|-----------|----------------------|
| **Entry Point** | `public/index.php` (Router/Dispatcher) |
| **Data Layer** | `app/Helpers/Database.php` (PDO Wrapper, Singleton) |
| **Logic Layer** | `app/Models/` (Active Record style) |
| **Presentation** | `app/views/` (Native PHP templates) |
| **Utilities** | `app/Helpers/` (Auth, Cache, Email, Performance) |
| **Libraries** | Composer managed (`dompdf`, `beberlei/assert`) |

### 1.3 Data Flow
1.  **Request:** User hits `public/*.php`.
2.  **Bootstrap:** `app/bootstrap.php` loads configuration, auto-loaders, and establishes DB connection.
3.  **Auth Check:** `Auth::requireRole()` enforces RBAC before loading the view.
4.  **Data Retrieval:** Controller scripts (e.g., `public/tutor/attendance/mark.php`) call Models (e.g., `AttendanceRecord`).
5.  **Rendering:** Data is passed to `view()` helper or returned as JSON for API endpoints.

---

## 2. Functional Analysis

### 2.1 Core Modules & Features
*   **User Management:** CRUD for Administrators and Tutors.
*   **Academic Structure:** Hierarchical management of Programmes, Levels, Semesters, and Class Groups.
*   **Course Management:** Creation of courses and assignment to Tutors.
*   **Attendance Tracking:**
    *   Daily attendance marking.
    *   Status options: Present, Absent, Late, Excused.
    *   Draft mode (save without finalizing).
    *   Locking mechanism (prevents edits after final submission/timeframe).
*   **Reporting:** Generation of Class, Student, and Compliance reports.

### 2.2 Attendance Workflow
1.  **Initiation:** Tutor logs in and selects a Course/Class Group.
2.  **Validation:** System checks `course_assignments` to verify Tutor permission.
3.  **Data Fetch:** Loads student list for the class.
4.  **Marking:** Tutor selects status for each student.
5.  **Submission:**
    *   **Draft:** Saves with `is_draft = true` (editable).
    *   **Finalize:** Saves with `is_draft = false` and `is_locked = true` (read-only).
6.  **Calculation:** Updates aggregate stats (Percentage) on the fly.

### 2.3 User Roles
*   **Administrator:** Full access to all modules, system settings, and user management.
*   **Tutor:** Restricted access. Can only view assigned courses and mark attendance for those courses. Cannot modify system structure.

---

## 3. Technical Evaluation

### 3.1 Performance Metrics & Bottlenecks
*   **Strength:** **Lightweight footprint.** No framework overhead means extremely fast request lifecycle (TTHFB).
*   **Bottleneck:** **Attendance Marking Loop.** The `mark.php` script iterates through students and executes individual SQL `UPDATE`/`INSERT` queries (N+1 problem). For large classes (e.g., 100+ students), this could cause significant latency.
*   **Optimization:** The `Performance` helper supports `batchInsert`, but it is not currently utilized in the update workflow.

### 3.2 Database Structure
*   **Engine:** PostgreSQL.
*   **Schema Quality:** **High.**
    *   Uses `ENUM` types for strict data validation (`user_role`, `attendance_status`).
    *   Foreign Key constraints enforce referential integrity.
    *   Appropriate indexing is present (e.g., on `student_id`, `course_id`).
*   **Migration:** Manual SQL scripts (`database/sql/`) and PHP-based migrations exist, but lack a unified CLI runner.

### 3.3 Security Assessment
*   **Strengths:**
    *   **CSRF Protection:** Implemented on all forms.
    *   **Input Sanitization:** Global `sanitize()` function used on inputs.
    *   **SQL Injection:** Mitigated via PDO prepared statements.
*   **Critical Weakness:** **Account Lockout Mechanism.**
    *   Failed login attempts are stored in `$_SESSION`.
    *   **Exploit:** An attacker can reset their attempt counter by simply clearing browser cookies/local storage, rendering the brute-force protection ineffective.

---

## 4. Operational Analysis

### 4.1 Usage Patterns
*   **Peak Load:** Anticipated during morning hours (8:00 AM - 10:00 AM) when tutors mark daily attendance.
*   **Reporting:** Heavy read operations expected at month-end for compliance reports.

### 4.2 Manual Processes
*   **Onboarding:** Bulk student upload exists, but database initialization/seeding is largely manual via SQL script execution.
*   **Archival:** No automated process for archiving old academic years/attendance records.

### 4.3 Reporting Capabilities
*   **Formats:** HTML (Screen), PDF (Download), CSV (Excel).
*   **Reliability:** Uses a fallback mechanism (DomPDF -> HTML Print) ensuring reports are accessible even if server-side PDF generation fails.

---

## 5. Recommendations

### 5.1 Immediate Technical Fixes
1.  **Fix Security Vulnerability:** Move failed login attempt tracking from Session to Database (e.g., a `login_attempts` table) or a persistent cache (Redis) to enforce true IP-based or User-based lockouts.
2.  **Optimize Attendance Save:** Refactor `mark.php` to use a single "Upsert" query (PostgreSQL `INSERT ... ON CONFLICT`) or the `Performance::batchInsert` method to eliminate the N+1 query loop.

### 5.2 Future Improvements
1.  **Job Queue:** Implement a background worker for PDF generation and Email notifications to prevent page timeouts during bulk operations.
2.  **API Layer:** Formalize the current ad-hoc JSON endpoints into a RESTful API to support a potential future Mobile App for tutors.
3.  **Automated Testing:** The current test suite is minimal. Add PHPUnit tests for the `Auth` and `Attendance` logic to ensure stability during updates.
