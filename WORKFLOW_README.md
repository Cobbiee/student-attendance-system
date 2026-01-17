# Admin-Tutor Workflow & Communication System

## Overview
This module enables structured task assignment, submission tracking, and secure communication between Administrators and Tutors.

## Features

### 1. Task Management
*   **Admin**: Assign tasks with deadlines and priorities.
*   **Tutor**: Receive notifications, acknowledge tasks, and submit work (file uploads).
*   **Review**: Admins can approve or reject submissions with feedback.
*   **Status Tracking**: `Assigned` -> `Acknowledged` -> `Submitted` -> `Approved` / `Returned`.

### 2. Messaging System
*   Secure, internal messaging between Admins and Tutors.
*   Inbox/Sent views.
*   Email notifications for important alerts.

### 3. Automation
*   Daily checks for overdue tasks.
*   Automatic email reminders.

## Setup Instructions

### Prerequisites
*   Ensure `public/uploads/submissions/` directory exists and is writable.
*   Database migration `02_workflow_tables.sql` must be applied (Already done).

### Scheduled Tasks (Windows)
To enable daily notifications for overdue tasks, set up a Scheduled Task to run:
```powershell
php c:\Users\nmtcd\Downloads\SAMS\Student_Attendance_Management_System\cron\daily-notifications.php
```
*Recommendation: Run this script once daily (e.g., at 9:00 AM).*

## Usage Guide

### Administrator
1.  **Assign a Task**: Go to **Workflow > Tasks** and click **Assign New Task**.
2.  **Review Work**: When a tutor submits, the task status changes to `Submitted`. Click **Review** to download the file and provide feedback.
3.  **Messages**: Access **Workflow > Messages** to contact tutors.

### Tutor
1.  **View Tasks**: Go to **Workflow > My Tasks**.
2.  **Acknowledge**: Click **View Details** on a new task and click **Acknowledge**.
3.  **Submit**: Upload your file and add comments.
4.  **Fixes**: If a task is `Returned`, upload a new version based on feedback.

## Database Schema
*   **tasks**: Stores assignment details.
*   **task_submissions**: Stores file paths and version history.
*   **messages**: Stores internal communication.
