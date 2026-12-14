PROJECT: UniFest - Campus Event Management System
VERSION: v2.0.0-dev (branch: refactor-db-security)
STUDENT NAME & MATRIC NO:
1.LIANA SYAFIERA BINTI LAI CHIU HIUNG (BI23110318)
2.ABIGAIL ALAU R.SADOM (BI23110260)
3.NURAINI BINTI MATNOR (BI23110295)
4.OLYN OLIVIA HERMAN (BI23110311)
5.NANDA RISTAH BINTI MUHD YUSUF (BI23110249)

--- PROJECT DESCRIPTION ---
UniFest is a web-based Campus Event Management System designed to help
students and staff organize, browse, and register for university events.
It features role-based access (Admin, Staff, Student, Public), event
attendance tracking, and simulated email notifications.

--- REQUIREMENTS ---
XAMPP with PHP 8.1 or newer and MariaDB 10.4+.
Apache must allow .htaccess files (XAMPP default: AllowOverride All).

--- INSTALLATION INSTRUCTIONS (fresh install) ---
1. Copy the 'unifest' folder to your local server directory
   (e.g., C:\xampp\htdocs\unifest).
2. Open phpMyAdmin (http://localhost/phpmyadmin).
3. Create a NEW database named 'UniFest_db'.
4. Click 'Import' and select 'unifest_db.sql' (the v1.0.0 baseline).
5. Run the migrations IN ORDER (phpMyAdmin > UniFest_db > SQL tab, paste, Go):
     migrations/001_security_schema_fixes.sql
     migrations/002_login_attempts.sql
     migrations/003_seed_demo_data.sql   (categories + demo accounts/events;
                                           optional for production, re-runnable)
6. Open your browser and go to: http://localhost/unifest/
   Administrators sign in at:   http://localhost/unifest/admin_login.php

--- UPGRADING AN EXISTING v1.0.0 INSTALL ---
1. Export a backup of UniFest_db first (phpMyAdmin > Export > Quick > SQL).
2. Copy your current htdocs/unifest folder somewhere safe.
3. Extract the new files over it.
4. Run the migrations in step 5 above (001 and 002 only ONCE; 003 may be
   run again at any time to reset the demo data).
See CHANGES.txt for everything that changed.

--- DATABASE SETTINGS ---
Defaults (config/db.php) match XAMPP: host localhost, user root, empty
password. On another server, set the environment variables
UNIFEST_DB_HOST, UNIFEST_DB_NAME, UNIFEST_DB_USER and UNIFEST_DB_PASS
instead of editing the file.

--- LOGIN ---
Users:          login.php
Administrators: admin_login.php (the "Admin Portal" link in the footer).
                Admin accounts are redirected there from login.php.
Admin account:  admin@gmail.com (password from the original v1.0.0
                hand-over; change it under My Profile).
Demo accounts:  created by migration 003 (*@unifest.test). Their shared
                test password is listed in CHANGES.txt, not here.
New admins can only be created by an existing admin (Manage Users > Edit).

--- FOLDERS ---
config/      database settings              (blocked from the web)
includes/    init.php bootstrap, helpers    (blocked from the web)
migrations/  database upgrade scripts       (blocked from the web)
storage/     email_log.txt (simulated mail) (blocked from the web)
assets/      style.css, default-poster.png, uploads/ (posters; scripts
             cannot run there)
