# Implementation Plan: Admin-Tutor Workflow & Communication System

I have analyzed the existing codebase and identified that while basic role-based access and course assignments exist, the specific workflow for generic task assignment, submission, and two-way communication is missing.

This plan outlines the steps to implement the full workflow as described.

## 1. Database Schema Expansion (PostgreSQL)
We will create a new migration file `database/sql/02_workflow_tables.sql` to add the following:

### New ENUM Types
*   `task_status`: 'assigned', 'acknowledged', 'submitted', 'completed', 'overdue'
*   `priority_level`: 'low', 'medium', 'high', 'urgent'
*   `message_type`: 'text', 'notification', 'system'

### New Tables
1.  **`tasks`**: For generic assignments (admin -> tutor)
    *   `task_id`, `title`, `description`, `assigned_to` (tutor_id), `created_by` (admin_id), `due_date`, `priority`, `status`, `created_at`
2.  **`task_submissions`**: For tutor submissions
    *   `submission_id`, `task_id`, `submitted_by`, `file_path`, `comments`, `version`, `created_at`
3.  **`messages`**: For secure two-way communication
    *   `message_id`, `sender_id`, `receiver_id`, `subject`, `body`, `is_read`, `related_entity_type` (task/submission), `related_entity_id`, `created_at`
4.  **`audit_logs`** (Enhancement):
    *   Extend `system_logs` or use it to track status changes (acknowledged, submitted, approved).

## 2. Backend Implementation (PHP)
We will create new Models and Helper classes to handle the business logic.

### Models (`app/Models/`)
*   **`Task.php`**: Methods for `assign()`, `acknowledge()`, `submit()`, `approve()`.
*   **`Message.php`**: Methods for `send()`, `getConversation()`, `markAsRead()`.
*   **`Submission.php`**: Handling file uploads and versioning.

### Helpers (`app/Helpers/`)
*   **Update `Email.php`**: Add methods for:
    *   `sendTaskAssignmentNotification($tutorEmail, $taskDetails)`
    *   `sendSubmissionReceipt($tutorEmail, $taskDetails)`
    *   `sendFeedbackNotification($tutorEmail, $feedback)`

## 3. Frontend Implementation
We will update the dashboard for both roles.

### Admin Portal (`public/admin/`)
*   **Task Management**:
    *   `tasks/create.php`: Form to assign tasks to tutors.
    *   `tasks/index.php`: Dashboard to track task status and view submissions.
    *   `tasks/review.php`: Interface to review submissions and provide feedback.
*   **Messages**:
    *   `messages/inbox.php`: Secure messaging center.

### Tutor Portal (`public/tutor/`)
*   **Task Inbox**:
    *   `tasks/index.php`: View assigned tasks and deadlines.
    *   `tasks/view.php`: "Acknowledge" button and submission form.
*   **Messages**:
    *   `messages/inbox.php`: Communicate with admins.

## 4. Automation & Performance
*   **Cron Job**: Update `cron/daily-notifications.php` to check for overdue tasks and generate performance metrics.

## Execution Strategy
1.  **Step 1**: Create and run the database migration.
2.  **Step 2**: Implement Backend Models and Email triggers.
3.  **Step 3**: Build the Admin Task creation and review interface.
4.  **Step 4**: Build the Tutor Task acknowledgement and submission interface.
5.  **Step 5**: Implement the Messaging system.
