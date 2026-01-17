# Scaling Implementation Plan: Security, Performance, and Reliability

This plan outlines the immediate execution steps to address the critical bottlenecks identified in the Scaling Assessment.

## 1. Objectives & KPIs
*   **Security:** Achieve **Zero** successful brute-force breaches. Implement strict rate limiting on all public endpoints.
*   **Performance:** Reduce Attendance Marking transaction time from **O(N)** to **O(1)** (constant batch operations). Target < 500ms for class sizes up to 100 students.
*   **Reliability:** Achieve **100%** automated testing on deployment with Zero Downtime potential.

## 2. Implementation Roadmap

### Phase 1: Security Hardening (Critical)
**Goal:** Eliminate brute-force vulnerabilities and protect API resources.
1.  **Database Migration**:
    *   Create `login_attempts` table (Columns: `id`, `ip_address`, `attempt_count`, `last_attempt_at`, `locked_until`).
2.  **Auth Logic Update (`app/Helpers/Auth.php`)**:
    *   Refactor `isLockedOut()` to query `login_attempts` by IP address instead of checking `$_SESSION`.
    *   Refactor `recordFailedAttempt()` to upsert into `login_attempts`.
    *   Implement `resetAttempts()` to clear records on successful login.
3.  **API Rate Limiting (`app/Helpers/RateLimiter.php`)**:
    *   Create a simple `RateLimiter` helper using the Database or File Cache.
    *   Apply middleware check to `public/admin/api/*.php` endpoints (Limit: 60 req/min).

### Phase 2: Performance Optimization
**Goal:** Fix the "N+1" Query Bottleneck in Attendance Marking.
1.  **Refactor `public/tutor/attendance/mark.php`**:
    *   Replace the `foreach ($students as $student)` loop.
    *   Collect all attendance data into a single array.
    *   Use `Performance::batchInsert()` to perform a bulk `INSERT` (for new records).
    *   *Note:* Since `batchInsert` is currently INSERT-only, we will modify it or write a custom `upsert` query to handle updates efficiently (`ON CONFLICT DO UPDATE`).

### Phase 3: DevOps & Reliability
**Goal:** Establish a safe, automated deployment pipeline.
1.  **CI/CD Setup (`.github/workflows/ci.yml`)**:
    *   Define GitHub Actions workflow.
    *   **Jobs**:
        *   `Lint`: Check PHP syntax (`php -l`).
        *   `Test`: Run Unit Tests (to be created).
2.  **Test Suite Initialization**:
    *   Install `phpunit/phpunit`.
    *   Create basic unit tests for `Auth` and `Performance` helpers.

## 3. Resource Allocation
*   **Technical**: 1 Senior Developer (Current Role).
*   **Infrastructure**: Existing Neon PostgreSQL instance is sufficient. No new costs required for Phase 1 & 2.

## 4. Risk Assessment
*   **Lockout Risk**: Strict IP blocking might affect users behind a shared NAT (e.g., campus WiFi).
    *   *Mitigation:* Set high threshold (e.g., 10 attempts) and short lockout duration (15 mins).
*   **Data Integrity**: Batch updates might fail partially if not wrapped in a transaction.
    *   *Mitigation:* Ensure `Database::beginTransaction()` wraps the entire batch operation.

## 5. Next Steps
Upon approval, I will proceed in the following order:
1.  **Security**: Create `login_attempts` table and update `Auth.php`.
2.  **Performance**: Refactor `mark.php`.
3.  **DevOps**: Create CI workflow.
