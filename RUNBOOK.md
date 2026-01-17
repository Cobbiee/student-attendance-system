# SAMS Production Deployment Runbook

This runbook details the procedures for deploying, monitoring, and maintaining the Student Attendance Management System (SAMS) in a production environment.

## 1. Architecture Overview

The production environment consists of:
- **Application Server**: Dockerized PHP 8.2 with Apache, served via `sams-app` container.
- **Database Server**: MySQL 8.0, served via `sams-db` container.
- **Networking**: Containers communicate via `sams_network` bridge network. Port 80 is exposed to the host (mapped to 8080 by default in compose).

## 2. Prerequisites

- Docker Engine (v20.10+)
- Docker Compose (v2.0+)
- Git
- Access to the production server via SSH
- Environment variables configured in `.env` (see below)

## 3. Deployment Procedures

### Initial Deployment

1.  **Clone the repository**:
    ```bash
    git clone https://github.com/nmtcd/student-attendance-management-system.git /opt/sams
    cd /opt/sams
    ```

2.  **Configure Environment**:
    Copy the example config and edit production secrets.
    ```bash
    cp config/database.example.php config/database.php
    # Edit config/database.php with production credentials
    ```
    Create a `.env` file for Docker Compose:
    ```bash
    cat <<EOF > .env
    DB_HOST=db
    DB_DATABASE=sams_prod
    DB_USERNAME=sams_user
    DB_PASSWORD=YOUR_SECURE_PASSWORD
    MYSQL_ROOT_PASSWORD=YOUR_ROOT_PASSWORD
    APP_ENV=production
    APP_DEBUG=false
    EOF
    ```

3.  **Start Services**:
    ```bash
    docker-compose up -d --build
    ```

4.  **Run Migrations & Seed**:
    ```bash
    docker-compose exec app php database/migrations/create_tables.php
    docker-compose exec app php database/seeders/DatabaseSeeder.php
    ```

### Continuous Deployment (Automated)

The project uses GitHub Actions for CI/CD.
- Pushing to `main` triggers:
    1.  Asset minification & Unit tests.
    2.  Docker image build & push to GitHub Container Registry (GHCR).
    3.  (Optional) SSH trigger to pull the new image on the server.

### Manual Update

If CI/CD is not configured, pull changes and rebuild:

```bash
cd /opt/sams
git pull origin main
docker-compose down
docker-compose up -d --build
# Run migrations if schema changed
docker-compose exec app php database/migrations/create_tables.php
```

## 4. Post-Deployment Validation

After deployment, verify system health:

1.  **Smoke Test**: Access `http://your-domain.com/login.php`.
2.  **Validation Script**:
    Run the automated deployment test suite inside the container:
    ```bash
    docker-compose exec app vendor/bin/phpunit tests/Validation/DeploymentTest.php
    ```
3.  **Check Logs**:
    ```bash
    docker-compose logs -f app
    ```

## 5. Rollback Procedures

If a deployment fails:

1.  **Revert Code**:
    ```bash
    git checkout <previous-commit-hash>
    ```
2.  **Rebuild**:
    ```bash
    docker-compose up -d --build
    ```
3.  **Database Rollback**:
    (Note: Current migration system is forward-only. Restore from backup if schema is corrupted.)
    ```bash
    cat backup.sql | docker-compose exec -T db mysql -u root -p$MYSQL_ROOT_PASSWORD sams_prod
    ```

## 6. Backup & Recovery

- **Database**:
    Daily cron job on host:
    ```bash
    0 3 * * * docker-compose exec db mysqldump -u root -p$MYSQL_ROOT_PASSWORD sams_prod > /backups/sams_$(date +\%F).sql
    ```
- **Files**:
    Backup `storage/uploads` directory.

## 7. Monitoring & Troubleshooting

- **Application Logs**: `docker-compose logs app`
- **Database Logs**: `docker-compose logs db`
- **Performance**: Monitor Docker stats `docker stats`.

### Common Issues

- **500 Error**: Check `docker-compose logs app`. Ensure `config/database.php` has correct credentials.
- **Permission Denied**: Ensure `storage/` is writable (`chown -R www-data:www-data storage/`).
