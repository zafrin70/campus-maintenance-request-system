# Campus Maintenance Request System (CMRS)

PHP 8 + MySQL + vanilla HTML/CSS/JS. Runs on XAMPP (Windows).

## Setup (XAMPP)
1. Install XAMPP (https://www.apachefriends.org), with Apache, MySQL, PHP and phpMyAdmin selected.
2. Open the XAMPP Control Panel and click **Start** next to **Apache** and **MySQL** (both turn green).
3. Copy the whole `cmrs` folder into `C:\xampp\htdocs\` so you have `C:\xampp\htdocs\cmrs\index.php`.
4. Open http://localhost/phpmyadmin, click the **Import** tab, choose `cmrs\database\cmrs.sql`, click **Import** (bottom of page). This creates the database `cmrs_db` and 3 tables.
5. `config/db.php` already uses the XAMPP defaults (user `root`, empty password). Change it only if you changed MySQL settings.
6. Open http://localhost/cmrs/setup_admin.php, create the administrator with your own password, then **delete `setup_admin.php`**.
7. Open http://localhost/cmrs/ .

## Roles
- USER: register on the site (Register button).
- TECHNICIAN: log in as admin > Manage Technicians > Create technician.
- ADMIN: created once with setup_admin.php.

## Test the full workflow
Register a user > submit a request > log in as admin, Assign Technicians > Review & Assign > log in as the technician, open the task, Start work, then Mark as Completed > log in as the user and open the request to see the history and Notifications.
