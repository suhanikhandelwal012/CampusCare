# Project Plan: Student Supervision and Well-being Support System

## Overview
A college DBMS mini-project built with **Core PHP (PDO)**, **MySQL 8 / MariaDB (InnoDB, utf8mb4)**, **HTML5/CSS3/JS**, **Bootstrap 5 (CDN)**, and **Chart.js (CDN)**.
Designed for easy viva explanation, strict role isolation, 3NF database normalization, and clear demonstration of advanced SQL features.

## Phases

### Phase 1: Schema, Constraints, Seed Data, DB Users/Privileges
- Design 3NF schema in `database/schema.sql` with all 24 required tables, PKs, FKs (`ON DELETE`/`ON UPDATE`), `NOT NULL`, `UNIQUE`, `CHECK` constraints, and indexes.
- Implement views (`database/views.sql`), stored function & procedures (`database/procedures.sql`), triggers (`database/triggers.sql`), least-privilege DB users (`database/users_privileges.sql`), realistic seed data (`database/seed.sql`), and annotated SQL showcase (`database/demo_queries.sql`).
- **Verification:** Load all SQL files into local MySQL/MariaDB, verify zero errors, verify row counts, test constraints, test triggers/procedures/views, and test DB user privilege isolation (`admin_user` denied on psychological tables).

### Phase 2: Auth, Sessions, Role-Based Routing, Shared Layout
- Create `config/db.php` (role-aware PDO connection + AES key config) and `includes/auth.php`, `includes/csrf.php`, `includes/helpers.php`, `includes/header.php`, `includes/footer.php`.
- Implement landing page (`index.php`), login (`login.php`) with `password_verify()`, `session_regenerate_id()`, login attempt limiting, session timeout, and logout (`logout.php`).
- Implement shared CSS (`assets/css/style.css`) and JS (`assets/js/main.js`).
- **Verification:** Test PHP syntax across all files, test login/logout, CSRF rejection, session timeout, and cross-role URL blocking.

### Phase 3: Admin Module
- Build `admin/dashboard.php` (KPIs, anonymous aggregate well-being stats via `v_admin_anonymous_wellbeing_stats` where group size >= 5, recent audit logs).
- Build CRUD pages for Departments, Subjects, Semesters, Users/Students/Counselors, Counselor Assignments (with start/end dates), Announcements, and Audit Log viewer.
- **Verification:** Test CRUD operations, verify admin cannot access any individual psychological records, verify audit log triggers fire.

### Phase 4: Student Academic View & Academic Counselor Module
- Build `student/dashboard.php`, `student/academics.php`, `student/notifications.php`, `student/resources.php`.
- Build `academic/dashboard.php`, `academic/students.php`, `academic/attendance.php` (including CSV import), `academic/marks.php` (including CSV import), `academic/sessions.php`, `academic/plans.php`, `academic/early_warning.php`.
- Enforce strict assignment ownership so Academic Counselors see ONLY assigned students and NO psychological data.
- **Verification:** Test attendance/marks entry, CSV import, trigger auto-calculation & low-attendance alert, and early-warning declining-marks detection (`LAG()`).

### Phase 5: Psychological Module with Privacy & Consent Controls
- Build `student/wellbeing.php` (voluntary weekly mood/stress/workload check-in, mood/stress Chart.js trend line, rule-based Tele-MANAS 14416 safety banner), `student/consent.php`, `student/counseling.php` (slot booking via `book_appointment()` transaction, status, post-session feedback).
- Build `psychological/dashboard.php`, `psychological/slots.php`, `psychological/requests.php`, `psychological/checkins.php` (strictly filtered by consent), `psychological/sessions.php` (AES_ENCRYPT/AES_DECRYPT confidential notes & follow-ups), `psychological/resources.php`.
- **Verification:** Verify consent gating (non-consented check-ins hidden), verify AES encryption in DB and decryption in UI, verify `book_appointment()` prevents double booking.

### Phase 6: Triggers, Procedures, Views, Window Functions, Charts, Notifications, CSV Import, Printable Report
- Build `academic/report.php` and `student/report.php` calling `generate_student_report()` stored procedure with printable CSS layout (`@media print`).
- Build `database/demo_queries.sql` + `admin/sql_demo.php` (optional read-only/educational verification or CLI script) and verify `EXPLAIN` before/after index optimization.
- Verify all Chart.js charts (attendance bar, marks trend, mood/stress line, admin anonymous dept stress).
- **Verification:** Execute every query in `demo_queries.sql` against the live DB and confirm expected output.

### Phase 7: Testing, Bug Fixing, Documentation
- Write complete documentation in `/docs`: `README.md`, `ER_DIAGRAM.md` (+ draw.io XML if helpful), `RELATIONAL_SCHEMA.md`, `NORMALIZATION.md`, `DATA_DICTIONARY.md`, `SQL_DEMO_GUIDE.md`, `TEST_PLAN.md` (30+ test cases with actual execution results), `VIVA_QA.md` (25+ Q&As), `USER_MANUAL.md`.
- Run full automated verification suite (PHP lint, SQL test suite, HTTP/curl role-isolation & workflow tests) and fix any defects.
