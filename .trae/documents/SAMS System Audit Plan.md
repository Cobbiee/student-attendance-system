I will perform a comprehensive system audit based on the `SAMS Specifications` (identified as `README.md`) and the findings from the codebase analysis.

**Steps:**
1.  **Codebase Verification (Evidence Gathering)**:
    *   Read `public/admin/users/create.php` to verify User Management and CSRF implementation.
    *   Read `app/Helpers/Auth.php` to verify Security Protocols (RBAC, Session handling).
    *   Read `public/tutor/dashboard.php` to analyze the reported performance bottleneck (N+1 query).
    *   Read `config/database.php` to confirm Technical Stack details.

2.  **Report Generation**:
    *   Create `SYSTEM_AUDIT_REPORT_FINAL.md` containing:
        *   **System Scan**: Verified configurations (Hardware, Software, Network, Security).
        *   **Comparison**: Actual implementation vs. `README.md` specifications.
        *   **Discrepancies**:
            *   Architecture (Page-Controller vs. MVC).
            *   Performance (Dashboard load times vs. <2s target).
            *   Missing features (e.g., Middleware folder).
        *   **Findings**: detailed with code snippets and impact assessment.
        *   **Recommendations**: Remediation steps for identified issues.
        *   **Compliance Score**: A calculated score based on the audit.

3.  **Final Output**:
    *   Present the `SYSTEM_AUDIT_REPORT_FINAL.md` to the user.