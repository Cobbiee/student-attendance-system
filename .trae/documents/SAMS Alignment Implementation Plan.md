I have prepared the comprehensive implementation plan to align the SAMS system with your requirements.

# SAMS Alignment Implementation Plan

## 1. Recommendations & Gap Analysis

| Recommendation | Priority | Complexity | Write-up Section | Technical Requirement |
| :--- | :--- | :--- | :--- | :--- |
| **Implement RBAC (Role-Based Access Control)** | **Critical** | Medium | *2. Database Structure (User management)* | Create `roles`, `permissions`, `role_permissions` tables. Update `Auth` class to check permissions (e.g., `ATTENDANCE_RECORD_CREATE`). |
| **Create Attendance Sessions Entity** | **Critical** | Low | *2. Database Structure (Attendance)* | Create `attendance_sessions` table (`id`, `class_id`, `start_time`, `status`). Link `attendance_records` to `session_id`. |
| **Implement Correction Workflow** | **High** | Medium | *3. Functional Components (Correction)* | Create `correction_requests` table. Build UI for Tutors to "Request" and Admins to "Approve/Reject". |
| **Architecture Migration (API + SPA)** | **High** | High | *2. Technical Requirements (Software Stack)* | Refactor PHP backend to expose **JSON REST APIs**. Decouple frontend (move to React/Vue or ensure strict API separation). |
| **Enhanced Notification System** | **Medium** | Medium | *2. Database Structure (Notifications)* | Implement `notification_templates` and `notification_logs`. Integrate SMS/Email providers via a queue system. |
| **Audit Log Formalization** | **Medium** | Low | *2. Database Structure (Audit)* | Enhance `system_logs` to store `before_data` and `after_data` JSON snapshots for full traceability. |

## 2. Additional System Components

### A. Core Modules
1.  **Permission Manager:** A dedicated Admin UI to create custom roles and toggle permissions (e.g., "Senior Tutor" vs "Assistant Tutor").
2.  **Session Manager:** Logic to automatically "Open" or "Lock" attendance sessions based on timetables.

### B. Architectural Changes
1.  **API Layer:** Create a standard API response wrapper (`/api/v1/...`) to support future mobile apps and the SPA frontend.
2.  **State Management:** Move from strictly `$_SESSION` to Token-based auth (JWT) for API clients.

### C. Integration Points
1.  **SIS Integration Bridge:** A placeholder service interface to import Students/Classes from external CSV/APIs.
2.  **Notification Gateway:** An abstraction layer to switch between Email (SMTP) and SMS (Twilio/Local) easily.

## 3. Implementation Roadmap

### Phase 1: Foundation (Weeks 1-2)
*   **Goal:** Database Normalization & Security.
*   **Steps:**
    1.  Create `permissions` and `roles` tables.
    2.  Migrate `users.role` ENUM to `user_roles` table.
    3.  Create `attendance_sessions` table and backfill data from existing records.
*   **Testing:** Unit tests for `Auth::hasPermission()`.

### Phase 2: Workflow & Logic (Weeks 3-4)
*   **Goal:** Functional Compliance.
*   **Steps:**
    1.  Implement `CorrectionRequest` Model and Controller.
    2.  Build "My Requests" UI for Tutors and "Approvals" UI for Admins.
    3.  Implement `NotificationService` with template support.
*   **Testing:** Integration test of the "Request -> Approve -> Notification" flow.

### Phase 3: Modernization (Weeks 5-8)
*   **Goal:** Architectural Alignment.
*   **Steps:**
    1.  Expose `GET /api/attendance` and `POST /api/attendance` endpoints.
    2.  Refactor frontend to consume these APIs (gradual migration to SPA concepts).
*   **Success Metric:** 100% of attendance marking happens via API.

## 4. Documentation Requirements

1.  **Technical Specifications:**
    *   **ERD (Entity Relationship Diagram):** Updated with new tables.
    *   **API Reference:** Swagger/OpenAPI definition for new endpoints.
2.  **User Manuals:**
    *   *Admin Guide:* How to configure Permissions and Approve Requests.
    *   *Tutor Guide:* How to use the new "Correction Request" feature.

---

**Next Steps:**
If you approve this plan, I will:
1.  Save this full document to `ALIGNMENT_PLAN.md`.
2.  Create a detailed Todo list.
3.  Begin **Phase 1** by creating the necessary migration files for RBAC and Sessions.
