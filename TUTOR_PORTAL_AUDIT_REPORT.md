# Tutor Portal Technical Audit Report

**Date:** 2026-01-17
**Auditor:** Trae AI

## 1. Executive Summary
A comprehensive technical audit of the Tutor Portal (`/public/tutor/`) was conducted to evaluate performance, functionality, and stability. While the system is functionally complete and stable, **critical performance bottlenecks** were identified in the Dashboard and History modules, resulting in page load times exceeding 3-4 seconds. These issues are primarily driven by unoptimized database queries (N+1 problems) and inefficient data retrieval strategies.

## 2. Performance Testing Results

| Page | Load Time | Status | Root Cause |
| :--- | :--- | :--- | :--- |
| **Dashboard** (`dashboard.php`) | **3.71s** | 🔴 Critical | N+1 Query in "Pending Attendance" calculation; heavy cold-cache statistical aggregation. |
| **History** (`history.php`) | **4.36s** | 🔴 Critical | Inefficient `COUNT(*)` query performing unnecessary `JOIN`s on large tables. |
| **Reports** (`reports.php`) | **2.82s** | 🟡 Warning | Complex `DISTINCT` queries with multiple joins for filter dropdowns. |
| **Mark Attendance** (`mark.php`) | **2.06s** | 🟢 Acceptable | Standard processing time for data retrieval. |

### Detailed Analysis

#### A. Dashboard (`dashboard.php`)
*   **Issue:** The system iterates through every assigned course to check for pending attendance, executing a separate database query for each course (Lines 41-51).
*   **Impact:** If a tutor has 20 courses, this results in 20+ extra database round-trips on every page load.
*   **Recommendation:** Refactor to a single SQL query using `GROUP BY` or `LEFT JOIN` to fetch pending counts for all courses at once.

#### B. Attendance History (`history.php`)
*   **Issue:** The pagination logic runs a `COUNT(*)` query (Lines 63-69) that includes all the heavy `JOIN`s (students, courses, class_groups, users) used in the main data query.
*   **Impact:** The database performs expensive join operations twice—once for the count and once for the data—doubling the workload unnecessarily.
*   **Recommendation:** Optimize the count query to remove `JOIN`s that are not required for the active filters (e.g., if filtering only by date, joining the `students` table is unnecessary for the count).

## 3. Functional Testing

### A. Attendance Marking
*   **Submit Attendance:** ✅ **PASSED**.
    *   Correctly saves records to `attendance_records`.
    *   Updates existing records (Upsert logic verified).
    *   Clears dashboard cache upon submission.
*   **Save as Draft:** ✅ **PASSED**.
    *   Correctly sets `is_draft = 1`.
    *   UI accurately reflects "Draft Mode" badge.
    *   Allows later completion and submission.

### B. Input Validation
*   **Server-side:** ✅ **PASSED**. Validates Course ID, Class Group ID, and Date before processing.
*   **Client-side:** ✅ **PASSED**. JavaScript prevents empty submissions and provides visual feedback.

### C. UI/Interactive Elements
*   **Alerts:** ✅ **PASSED**. Success/Error flash messages appear and auto-dismiss.
*   **Filters:** ✅ **PASSED**. Dropdowns populate correctly based on assigned courses.

## 4. Error Detection & Logs
*   **PHP Errors:** None detected in happy-path scenarios.
*   **Broken Links:** All internal navigation links verified.
*   **Console Errors:** Static analysis of JS indicates standard event handling without obvious syntax errors.

## 5. Recommendations for Improvement

### Priority 1: Critical Performance Fixes
1.  **Optimize Dashboard "Pending Attendance" Logic:**
    *   Replace the `foreach` loop query with a single SQL statement:
        ```sql
        SELECT c.course_id, COUNT(ar.attendance_id) as marked_count
        FROM course_assignments ca
        JOIN courses c ON ca.course_id = c.course_id
        LEFT JOIN attendance_records ar ON ... AND ar.attendance_date = CURRENT_DATE
        WHERE ca.tutor_id = ?
        GROUP BY c.course_id
        ```
2.  **Optimize History Count Query:**
    *   Strip unnecessary joins from the pagination count query when no search filters are active.

### Priority 2: Code Quality & Maintenance
1.  **Refactor Reports Query:** Cache the list of assigned courses/groups as they change infrequently, speeding up the `reports.php` load time.
2.  **Enhance Locking Logic:** The current `isLocked` check in `mark.php` relies on `is_locked` flag OR time difference. Ensure this logic is consistent across the application (helper method recommended).

### Priority 3: User Experience
1.  **Loading States:** While buttons have loading states, the initial page load for Dashboard is slow. Implement "Skeleton Loading" or defer the loading of heavy statistics charts using AJAX to make the page feel instant.
