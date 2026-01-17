# SQL Scripts for Neon Cloud Database Setup

Since PHP CLI is not available on your system, I've created pure SQL scripts that you can run directly in the Neon Console.

## 📋 Files

1. **`01_create_tables.sql`** - Creates all 12 database tables
2. **`02_seed_data.sql`** - Populates the database with initial data

## 🚀 How to Run These Scripts

### Method 1: Using Neon SQL Editor (Recommended)

1. **Go to Neon Console**
   - Visit: https://console.neon.tech
   - Login to your account
   - Select your project

2. **Open SQL Editor**
   - Click on "SQL Editor" in the left sidebar
   - Or click "Query" tab

3. **Run Migration Script**
   - Open the file `01_create_tables.sql` in a text editor
   - Copy ALL the content (Ctrl+A, then Ctrl+C)
   - Paste into the Neon SQL Editor
   - Click "Run" or press Ctrl+Enter
   - Wait for completion (should take 5-10 seconds)
   - You should see: "SUCCESS" messages for each table created

4. **Run Seeder Script**
   - Open the file `02_seed_data.sql` in a text editor
   - Copy ALL the content
   - Paste into the Neon SQL Editor
   - Click "Run" or press Ctrl+Enter
   - You should see: "INSERT 0 X" messages for each insert

5. **Verify Success**
   - Run this query to check tables:
     ```sql
     SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename;
     ```
   - You should see 12 tables listed

   - Run this query to verify data:
     ```sql
     SELECT COUNT(*) as user_count FROM users;
     SELECT COUNT(*) as student_count FROM students;
     SELECT COUNT(*) as course_count FROM courses;
     ```
   - You should see: 2 users, 10 students, 7 courses

### Method 2: Using psql Command Line

If you have PostgreSQL client installed:

```bash
# Navigate to the sql directory
cd database/sql

# Run migration
psql 'postgresql://neondb_owner:npg_D5tynQbPr4pB@ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech/neondb?sslmode=require' -f 01_create_tables.sql

# Run seeder
psql 'postgresql://neondb_owner:npg_D5tynQbPr4pB@ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech/neondb?sslmode=require' -f 02_seed_data.sql
```

### Method 3: Using DBeaver, pgAdmin, or Other Database Tools

1. Connect to your Neon database using these credentials:
   - Host: `ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech`
   - Port: `5432`
   - Database: `neondb`
   - Username: `neondb_owner`
   - Password: `npg_D5tynQbPr4pB`
   - SSL Mode: `require`

2. Open the SQL editor in your tool
3. Load and execute `01_create_tables.sql`
4. Load and execute `02_seed_data.sql`

## ✅ What Gets Created

### Tables Created (12 total):
- ✅ users
- ✅ programmes
- ✅ levels
- ✅ academic_years
- ✅ semesters
- ✅ class_groups
- ✅ students
- ✅ courses
- ✅ course_assignments
- ✅ attendance_records
- ✅ attendance_rules
- ✅ system_logs

### Initial Data Seeded:

**Users (2):**
- Administrator: `admin@sams.edu` / `Admin@2024`
- Tutor: `tutor@sams.edu` / `Tutor@2024`

**Programmes (2):**
- Nursing Programme (3 years)
- Midwifery Programme (3 years)

**Levels (3):**
- Level 100
- Level 200
- Level 300

**Academic Year (1):**
- 2024/2025 (September 2024 - June 2025)

**Semesters (2):**
- First Semester 2024/2025 (Current)
- Second Semester 2024/2025

**Class Groups (6):**
- NUR100-A, NUR100-B (Nursing Level 100)
- NUR200-A (Nursing Level 200)
- NUR300-A (Nursing Level 300)
- MID100-A (Midwifery Level 100)
- MID200-A (Midwifery Level 200)

**Courses (7):**
- NUR101: Introduction to Nursing
- NUR102: Anatomy and Physiology I
- NUR103: Health Assessment
- NUR201: Medical-Surgical Nursing I
- NUR202: Pharmacology
- MID101: Introduction to Midwifery
- MID102: Maternal Health

**Students (10):**
- 5 Nursing students
- 2 Nursing Level 200 students
- 3 Midwifery students

**Attendance Rules (1):**
- 75% minimum attendance
- 5 days absent threshold
- 10 late count threshold
- 24-hour edit lock period

**Course Assignments (4):**
- Default tutor assigned to sample courses

## 🔍 Verification Queries

After running both scripts, use these queries to verify everything worked:

```sql
-- Check all tables exist
SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename;

-- Count records in each table
SELECT 'users' as table_name, COUNT(*) as count FROM users
UNION ALL SELECT 'programmes', COUNT(*) FROM programmes
UNION ALL SELECT 'levels', COUNT(*) FROM levels
UNION ALL SELECT 'academic_years', COUNT(*) FROM academic_years
UNION ALL SELECT 'semesters', COUNT(*) FROM semesters
UNION ALL SELECT 'class_groups', COUNT(*) FROM class_groups
UNION ALL SELECT 'students', COUNT(*) FROM students
UNION ALL SELECT 'courses', COUNT(*) FROM courses
UNION ALL SELECT 'course_assignments', COUNT(*) FROM course_assignments
UNION ALL SELECT 'attendance_rules', COUNT(*) FROM attendance_rules;

-- View sample data
SELECT * FROM users;
SELECT * FROM programmes;
SELECT student_number, first_name, last_name, email FROM students;
SELECT course_code, course_name FROM courses;
```

## ⚠️ Important Notes

1. **Run in Order**: Always run `01_create_tables.sql` BEFORE `02_seed_data.sql`
2. **Clean Slate**: `01_create_tables.sql` drops existing tables, so any existing data will be lost
3. **Password Hashes**: The seeded passwords are pre-hashed with bcrypt
4. **Sequential IDs**: PostgreSQL uses SERIAL which auto-generates sequential IDs starting from 1

## 🎯 Next Steps

After successfully running both scripts:

1. ✅ Database is fully set up
2. ✅ Login to the application:
   - Admin: `admin@sams.edu` / `Admin@2024`
   - Tutor: `tutor@sams.edu` / `Tutor@2024`
3. ✅ Start using the Student Attendance Management System!

## 🆘 Troubleshooting

**Error: relation "XXX" already exists**
- Solution: The migration script drops tables first, so this shouldn't happen
- If it does, manually drop the table or run the migration again

**Error: duplicate key value violates unique constraint**
- Solution: You may be running the seeder twice
- Drop all data and re-run both scripts

**Error: insert or update on table violates foreign key constraint**
- Solution: Ensure you ran `01_create_tables.sql` successfully first
- The seeder depends on the table structure being created

**Connection timeout**
- Solution: Check your internet connection
- Verify Neon service is online at https://neonstatus.com

## 📚 Resources

- Neon Console: https://console.neon.tech
- Neon Documentation: https://neon.tech/docs
- PostgreSQL Documentation: https://www.postgresql.org/docs/

---

**Ready to start tracking attendance at the Nursing and Midwifery Training College, Dadiesoaba! 🎓✨**
