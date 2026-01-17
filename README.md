# Student Attendance Management System (SAMS)

## Overview
The Student Attendance Management System (SAMS) is a comprehensive web-based platform designed for the **Nursing and Midwifery Training College, Dadiesoaba** to manage student attendance tracking, reporting, and institutional compliance.

### Institution Details
- **Name**: Nursing and Midwifery Training College, Dadiesoaba
- **Location**: Dadiesoaba, Ahafo Region
- **Established**: 2015
- **Motto**: "Premiering Excellence with Knowledge & Care"

## Features

### Administrative Portal
- **User Management**: Create, edit, and deactivate administrator and tutor accounts
- **Academic Structure Setup**: Manage programmes, levels, academic years, semesters, and class groups
- **Student Management**: Individual and bulk student enrollment via CSV/Excel import
- **Course Management**: Create courses and assign to tutors and class groups
- **Attendance Rules Configuration**: Set minimum attendance percentage, absence thresholds, and edit lock periods
- **Comprehensive Reporting**: Generate student, class, course, tutor, and compliance reports with PDF/Excel export
- **System Administration**: View system logs, audit trails, and manage backups

### Tutor Portal
- **Dashboard**: View assigned courses, pending attendance tasks, and recent activity
- **Attendance Marking**: Mark attendance with bulk operations and draft saving
- **Attendance History**: View and edit attendance records (within configured lock period)
- **Notifications**: Receive alerts for pending attendance and course assignments

## Technology Stack
- **Backend**: PHP (Laravel-like MVC architecture)
- **Frontend**: HTML5, CSS3, JavaScript (with Bootstrap for responsive design)
- **Database**: MySQL
- **Authentication**: Session-based with bcrypt password hashing
- **Security**: CSRF protection, SQL injection prevention, role-based access control

## System Requirements

### Server Requirements
- **Operating System**: Windows/Linux/macOS
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Web Server**: Apache or Nginx
- **Memory**: Minimum 2GB RAM
- **Storage**: Minimum 10GB available space

### Browser Support
- Chrome (latest 2 versions)
- Firefox (latest 2 versions)
- Safari (latest 2 versions)
- Edge (latest 2 versions)

## Installation

### Step 1: Database Setup
1. Configure your PostgreSQL database credentials in `config/database.php`.
   (The project is pre-configured for Neon Tech PostgreSQL).

### Step 2: Application Configuration
1. Copy `config/database.example.php` to `config/database.php` (if not already present)
2. Update database credentials in `config/database.php`
3. Set session secret in `config/app.php`

### Step 3: Database Migration
Run the database setup script:
```bash
php setup/migrate.php
```

### Step 4: Seed Initial Data
Run the database seeder:
```bash
php setup/seed.php
```

This creates:
- Default administrator account: admin@example.com / Admin@123
- Default attendance rule
- Sample academic data (optional)

### Step 5: Configure Web Server
Point your web server document root to the `public` directory.

#### Apache Configuration Example
```apache
<VirtualHost *:80>
    ServerName sams.local
    DocumentRoot "C:/path/to/SAMS/public"
    <Directory "C:/path/to/SAMS/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Step 6: File Permissions
Ensure the following directories are writable:
- `storage/logs`
- `storage/uploads`
- `storage/backups`

## Default Login Credentials
**Administrator Account**
- Email: admin@sams.edu
- Password: Admin@2024

**Important**: Change the default administrator password immediately after first login.

## Project Structure
```
SAMS/
├── app/
│   ├── Controllers/      # Application controllers
│   ├── Models/           # Database models
│   ├── Middleware/       # Request middleware
│   └── Helpers/          # Helper functions
├── config/               # Configuration files
├── database/
│   ├── migrations/       # Database migration scripts
│   └── seeders/          # Database seeders
├── public/               # Public web root
│   ├── assets/           # CSS, JS, images
│   └── index.php         # Entry point
├── resources/
│   └── views/            # View templates
├── routes/               # Route definitions
├── storage/              # Logs, uploads, backups
└── setup/                # Installation scripts
```

## User Guide

### For Administrators
1. **Setup Academic Structure**: Configure programmes, levels, academic years, and semesters
2. **Create User Accounts**: Add tutor accounts for staff members
3. **Enroll Students**: Add students individually or via bulk import
4. **Create Courses**: Define courses and assign to tutors and class groups
5. **Configure Attendance Rules**: Set institutional attendance policies
6. **Generate Reports**: Access comprehensive attendance reports

### For Tutors
1. **View Assigned Courses**: See all courses and classes assigned to you
2. **Mark Attendance**: Select course, class, and date to mark attendance
3. **Bulk Marking**: Use "Mark All Present" for quick marking
4. **Edit Attendance**: Modify attendance within the configured lock period
5. **View Reports**: Access attendance reports for your courses

## Security Features
- Bcrypt password hashing
- Session-based authentication with timeout
- CSRF token protection
- SQL injection prevention via prepared statements
- Role-based access control (RBAC)
- Activity logging and audit trails
- Configurable session timeout (default: 30 minutes)

## Backup and Recovery
- **Automated Backups**: Configurable daily database backups
- **Manual Backups**: Trigger backups from admin panel
- **Backup Location**: `storage/backups/`
- **Retention Policy**: Keep backups for 30 days

## Support and Maintenance
For technical support and maintenance inquiries, contact your system administrator.

## License
Proprietary software developed for Nursing and Midwifery Training College, Dadiesoaba.

## Version
Version 1.0.0 - December 2024

---

**Nursing and Midwifery Training College, Dadiesoaba**  
*Premiering Excellence with Knowledge & Care*
