# Scaling Assessment & Technical Roadmap

**Date:** 2026-01-17
**System:** Student Attendance Management System (SAMS)
**Scope:** Scaling Readiness, Security, and Operational Maturity

---

## 1. Infrastructure Capacity & Scalability
*   **Current State:**
    *   Traditional Monolithic PHP Application.
    *   Stateless web tier (mostly) but relies on local file storage for session files (default PHP behavior) and backups.
    *   Database hosted on Neon (PostgreSQL Serverless).
*   **Bottlenecks:**
    *   **Vertical Scaling Only:** The application runs as a single unit. Heavy reporting loads will slow down user-facing attendance marking.
    *   **Session Storage:** Default file-based sessions prevent easy horizontal scaling (adding multiple web servers behind a load balancer).
*   **Improvements:**
    *   **Externalize Sessions:** Move PHP sessions to Redis or Database to allow horizontal scaling.
    *   **Object Storage:** Move PDF reports and backups to S3-compatible storage instead of local disk (`storage/`).
*   **Timeline:** 1-2 Months.

## 2. Database Performance & Optimization
*   **Current State:**
    *   PostgreSQL with Persistent Connections enabled (`PDO::ATTR_PERSISTENT`).
    *   Schema uses strict types (`ENUM`) and Foreign Keys.
*   **Bottlenecks:**
    *   **N+1 Query Issue:** The attendance marking logic executes one query per student. For 500+ students, this will timeout.
    *   **Lack of Read Replicas:** All reads (heavy reports) and writes hit the primary instance.
*   **Improvements:**
    *   **Batch Processing:** Rewrite `mark.php` to use `INSERT ... ON CONFLICT` for bulk updates.
    *   **Caching:** Implement application-level caching (Redis) for static data like Course Lists and Student Rosters.
*   **Timeline:** Immediate (Batch Processing), 1-3 Months (Caching).

## 3. System Architecture & Microservices
*   **Current State:**
    *   Tightly coupled Monolith.
    *   "Micro-framework" style with custom routing and helpers.
*   **Bottlenecks:**
    *   **Hard to Decouple:** The "Reporting" logic is embedded directly in the admin controllers.
    *   **Single Point of Failure:** A syntax error in a shared helper (`Database.php`) brings down the entire site.
*   **Improvements:**
    *   **Service-Oriented Architecture (SOA):** Refactor "Reporting" into a separate background worker service to process PDFs asynchronously.
    *   **Queue System:** Introduce a message queue (RabbitMQ/Redis) for decoupled tasks (Emails, PDF Generation).
*   **Timeline:** 3-6 Months.

## 4. API Rate Limiting & Throttling
*   **Current State:**
    *   **None.** `public/admin/api/` endpoints are unprotected against high-frequency requests.
*   **Bottlenecks:**
    *   **DoS Vulnerability:** A script can hammer the `get-record.php` endpoint to exhaust database connections.
*   **Improvements:**
    *   **Middleware:** Implement a Token Bucket algorithm (using Redis) to limit requests (e.g., 60 req/min per IP).
    *   **API Gateway:** If scaling significantly, put an API Gateway (Kong/Nginx) in front.
*   **Timeline:** Immediate (Critical Security Fix).

## 5. Monitoring & Alerting
*   **Current State:**
    *   **Internal:** `logs.php` tracks user actions. `Performance.php` shows dev-mode stats.
    *   **Missing:** No real-time production monitoring or error alerting.
*   **Bottlenecks:**
    *   **Reactive:** You only know the site is down when a user complains.
*   **Improvements:**
    *   **APM:** Integrate New Relic or Datadog for transaction tracing.
    *   **Error Tracking:** Integrate Sentry/GlitchTip to catch PHP exceptions in real-time.
    *   **Uptime Checks:** Configure Pingdom/UptimeRobot.
*   **Timeline:** 1 Month.

## 6. Security & Compliance
*   **Current State:**
    *   RBAC (Admin/Tutor), CSRF Tokens, Input Sanitization.
*   **Bottlenecks:**
    *   **Weak Lockout:** Login lockout is session-based and easily bypassed by clearing cookies.
    *   **Audit Logs:** Stored in the same DB as application data (tampering risk).
*   **Improvements:**
    *   **IP-Based Lockout:** Store failed attempts in Redis/DB keyed by IP address.
    *   **MFA:** Enforce 2FA for all Admin accounts (currently optional/code-based).
*   **Timeline:** Immediate (Lockout Fix).

## 7. Deployment & CI/CD
*   **Current State:**
    *   **Manual.** No `.github/workflows` or CI configuration found.
*   **Bottlenecks:**
    *   **High Risk:** Deployments likely involve FTP or `git pull` on the server, leading to potential downtime or broken states.
    *   **No Testing:** No automated test suite runs before merge.
*   **Improvements:**
    *   **Pipeline:** Create GitHub Actions workflow for: `Linting` -> `Unit Tests` -> `Build` -> `Deploy (SSH/Artifact)`.
    *   **Zero-Downtime:** Implement atomic deployments (symlink switching) via Deployer (PHP) or Capistrano.
*   **Timeline:** 1 Month.

## 8. Team Capacity (Technical Implication)
*   **Current State:**
    *   Standard PHP Stack. Easy to hire for.
*   **Bottlenecks:**
    *   **Custom Framework:** New hires must learn the "SAMS way" instead of a standard framework (Laravel/Symfony).
*   **Improvements:**
    *   **Documentation:** Enhance `README.md` and inline docs (currently good).
    *   **Standardization:** Consider migrating to a micro-framework like Slim or Lumen if custom code becomes unmaintainable.
*   **Timeline:** Ongoing.

## 9. Cost Projections
*   **Current Drivers:**
    *   **Compute:** Low (1 VPS).
    *   **Database:** Variable (Neon pricing based on compute hours/storage).
*   **Scaling Costs:**
    *   **Redis:** +$10-20/mo.
    *   **S3 Storage:** +$5/mo (cheap).
    *   **Monitoring (Sentry/New Relic):** +$50-100/mo.
*   **Recommendation:** Budget for **$100-200/mo** for a fully redundant, monitored production stack.

## 10. Disaster Recovery (DR)
*   **Current State:**
    *   Manual/Admin-triggered SQL Backups stored locally (`storage/backups/`).
*   **Bottlenecks:**
    *   **Local Storage:** If the server disk fails, backups are lost.
    *   **RPO (Recovery Point Objective):** Dependent on when the admin last clicked "Backup".
*   **Improvements:**
    *   **Automated Offsite Backups:** Cron job to dump DB and upload to S3 every 6 hours.
    *   **Drill:** Perform a full restoration test.
*   **Timeline:** 2 Weeks.

---

### **Success Metrics & Monitoring**
| Area | Metric | Target | Tool |
|------|--------|--------|------|
| **Performance** | Page Load Time (P95) | < 500ms | New Relic / `Performance.php` |
| **Scalability** | Concurrent Users | 500+ | Load Runner / JMeter |
| **Stability** | Uptime | 99.9% | UptimeRobot |
| **Quality** | Deployment Failure Rate | < 1% | GitHub Actions |
| **Security** | Vulnerability Scan | 0 High | OWASP ZAP |
