# Gap Analysis: Current System vs. Requirements

## Executive Summary
The current Student Attendance Management System (SAMS) is a functional **PHP Monolith** that covers the core requirements of attendance recording and reporting. However, it significantly diverges from the proposed **API + SPA** architecture and lacks the enterprise-grade granularity (RBAC, explicit Sessions) outlined in the requirements.

## 1. Architecture & Technology Stack

| Feature | Requirement (Write-up) | Current System | Status |
| :--- | :--- | :--- | :--- |
| **Backend** | Node.js / Java / .NET | **PHP** (Custom MVC) | ❌ Mismatch |
| **Frontend** | SPA (React/Vue/Angular) | **Server-Side Rendered** (PHP + HTML) | ❌ Mismatch |
| **Database** | PostgreSQL / MySQL | MySQL (compatible) | ✅ Match |
| **Deployment** | Decoupled Client/Server | Monolithic | ❌ Mismatch |

**Impact:** The current architecture is simpler to deploy for small scale but harder to scale horizontally or extend with mobile apps compared to the proposed API-first design.

## 2. Database Structure

### 2.1 Missing Entities
*   **`AttendanceSession`**: The system does not have a dedicated table for sessions. It implies a session exists if there are `attendance_records` for a specific `course_id` and `date`.
    *   *Consequence:* Cannot track "Session Start Time", "Session Status" (Open/Closed), or "Session Type" (Lab/Lecture) independently of the records.
*   **`CorrectionRequest`**: There is no workflow table for requesting changes.
    *   *Consequence:* Corrections are done via direct edits, not a request/approve flow.

### 2.2 Simplified Entities
*   **User Roles (RBAC)**:
    *   *Requirement:* `Roles`, `Permissions`, `RolePermissions` tables.
    *   *Current:* Simple `ENUM` in `users` table (`administrator`, `tutor`).
    *   *Consequence:* Cannot create custom roles or fine-tune permissions (e.g., "View Only" tutor).
*   **Audit Log**:
    *   *Requirement:* `AuditLog` entity.
    *   *Current:* `system_logs` table. Functionally similar but less structured than a full Audit model.

### 2.3 Matched Entities
*   `Students`
*   `Courses`
*   `Programmes`
*   `AcademicYears`
*   `Semesters`

## 3. Functional Features

| Feature | Requirement | Current Implementation | Gap |
| :--- | :--- | :--- | :--- |
| **Attendance** | Mark Present/Absent/Late | Tutors mark status via grid UI | ✅ None |
| **Corrections** | Request -> Approve Workflow | Direct Edit within Time Window | ⚠️ Workflow missing |
| **Reports** | Dashboard & Export | PDF/CSV Exports available | ✅ None |
| **Notifications**| SMS/Push/Email Templates | Basic Email (via PHPMailer/SMTP) | ⚠️ Missing SMS/Push |
| **Security** | OAuth2/OIDC/SAML | Form-based Auth + 2FA | ⚠️ Missing SSO |

## 4. Recommendations

To align the current system with the requirements without a full rewrite:

1.  **Database Refactoring**:
    *   Create `attendance_sessions` table to group records.
    *   Implement `permissions` and `role_permissions` tables to replace the ENUM role.
2.  **Feature Implementation**:
    *   Build a `correction_requests` table and UI for the "Request/Approve" workflow.
    *   Enhance `Notification` system to support templates and multiple channels.
3.  **Architecture**:
    *   *Option A (Keep PHP):* Refactor to expose JSON APIs for mobile support.
    *   *Option B (Rewrite):* If the "API + SPA" requirement is strict, a complete rewrite of the frontend (to React/Vue) and backend (to API-only) is needed.
