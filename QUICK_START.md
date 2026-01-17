# 🚀 SAMS Quick Start Guide

## ✅ Database Setup Complete!

Since PHP CLI is not available on your system, I've created **ready-to-run SQL scripts** for your Neon Cloud Database.

---

## 📁 Files Created

Located in `database/sql/`:

1. **[01_create_tables.sql](database/sql/01_create_tables.sql)** (300 lines)
   - Creates all 12 database tables
   - Drops existing tables if present
   - Creates custom PostgreSQL types
   - Sets up all indexes and foreign keys

2. **[02_seed_data.sql](database/sql/02_seed_data.sql)** (171 lines)
   - Inserts default administrator and tutor accounts
   - Adds sample programmes, levels, and courses
   - Creates sample students and class groups
   - Sets default attendance rules

3. **[README.md](database/sql/README.md)** (221 lines)
   - Detailed instructions for running the scripts
   - Multiple methods (Neon Console, psql, database tools)
   - Verification queries
   - Troubleshooting guide

---

## 🎯 How to Run (Easiest Method)

### Using Neon SQL Editor:

1. **Go to Neon Console**
   - Visit: https://console.neon.tech
   - Login and select your project
   - Click "SQL Editor"

2. **Run Migration Script**
   - Open `database/sql/01_create_tables.sql`
   - Copy ALL content (Ctrl+A, Ctrl+C)
   - Paste into Neon SQL Editor
   - Click "Run"
   - ✅ Creates 12 tables

3. **Run Seeder Script**
   - Open `database/sql/02_seed_data.sql`
   - Copy ALL content
   - Paste into Neon SQL Editor
   - Click "Run"
   - ✅ Populates with sample data

4. **Verify Success**
   ```sql
   -- Check tables
   SELECT tablename FROM pg_tables WHERE schemaname = 'public';
   
   -- Check data
   SELECT COUNT(*) FROM users;      -- Should be 2
   SELECT COUNT(*) FROM students;   -- Should be 10
   SELECT COUNT(*) FROM courses;    -- Should be 7
   ```

---

## 🔑 Default Login Credentials

After seeding, you can login with:

**Administrator:**
- Email: `admin@sams.edu`
- Password: `Admin@2024`

**Tutor:**
- Email: `tutor@sams.edu`
- Password: `Tutor@2024`

---

## 📊 What Gets Created

### Database Tables (12):
✅ users  
✅ programmes  
✅ levels  
✅ academic_years  
✅ semesters  
✅ class_groups  
✅ students  
✅ courses  
✅ course_assignments  
✅ attendance_records  
✅ attendance_rules  
✅ system_logs  

### Sample Data:
✅ 2 Users (Admin + Tutor)  
✅ 2 Programmes (Nursing, Midwifery)  
✅ 3 Levels (100, 200, 300)  
✅ 1 Academic Year (2024/2025)  
✅ 2 Semesters  
✅ 6 Class Groups  
✅ 7 Courses  
✅ 10 Students  
✅ 4 Course Assignments  
✅ 1 Attendance Rule (75% minimum)  

---

## 🌟 After Setup

Once the scripts run successfully:

1. **Set up a Web Server**
   - If you have PHP: `php -S localhost:8000 -t public`
   - Or use Apache/Nginx

2. **Access the Application**
   - Navigate to your application URL
   - Login with admin credentials

3. **Add College Logo**
   - Place logo at: `public/assets/images/logo.png`
   - The logo will appear throughout the system

4. **Start Using SAMS!**
   - Manage students and courses
   - Mark attendance
   - Generate reports

---

## 📚 Documentation

- **SQL Setup**: [database/sql/README.md](database/sql/README.md)
- **Neon Cloud Setup**: [NEON_CLOUD_SETUP.md](NEON_CLOUD_SETUP.md)
- **System README**: [README.md](README.md)
- **Deployment Guide**: [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)

---

## 🔗 Your Database Connection

```
Host: ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech
Port: 5432
Database: neondb
Username: neondb_owner
Password: npg_D5tynQbPr4pB
SSL: require
```

---

## ✨ You're All Set!

The Student Attendance Management System for the **Nursing and Midwifery Training College, Dadiesoaba** is ready to use!

Just run the two SQL scripts in Neon Console, and you're good to go! 🎓
