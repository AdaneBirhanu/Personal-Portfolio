# Adane Birhanu — Personal Portfolio

A personal portfolio website for Adane Birhanu, a Software Engineering student at Bahir Dar University. The public site preserves the original blue theme, dark mode, and responsive layout, and incorporates a robust PHP/MySQL contact backend, message statistics, search, read/unread status management, and a protected admin dashboard.

## Features

- **Public Portfolio:**
  - Responsive single-page layout (Home, About, Skills, Projects, Contact, Footer).
  - Light/dark mode theme preference saved in `localStorage`.
  - Responsive mobile navigation with hamburger toggle and keyboard accessibility.
  - Grouped skills (Frontend Development, Programming Languages, Development Tools) with Devicon SVG logos.
  - Project cards featuring real screenshots, technology badges, live demo links, and GitHub repository links.
  - Contact form with client-side validation, anti-spam honeypot, timing traps, rate limiting, and server-side validation.
- **Admin Dashboard:**
  - Secure session-based authentication with login rate limiting and lockout protection.
  - Dashboard statistics showing **Total**, **Unread**, and **Read** message counts.
  - Search functionality by sender name or email with pagination support and clear-search capability.
  - Read/unread message status indicators and toggle actions.
  - Message deletion (immediate execution) and email reply actions.

## Required Software

To run and test this project locally, you need:
1. **XAMPP Control Panel** (or standalone Apache 2.4+, PHP 8.4+, and MySQL / MariaDB).
2. **Web Browser** (Google Chrome, Mozilla Firefox, Microsoft Edge, or Safari).

## Project Structure

```text
Personal-Portfolio/
├── index.html
├── style.css
├── script.js                 # Theme toggle, mobile menu, footer year
├── contact.js                # Contact form AJAX + client validation & notifications
├── profile.png
├── assets/
│   ├── icons/                # Devicon technology logos
│   └── projects/             # Real project screenshots
├── backend/
│   ├── bootstrap.php         # Error handling, secure sessions, headers
│   ├── db.php                # PDO database connection
│   ├── helpers.php           # Escaping, JSON, CSRF, flash and session helpers
│   ├── auth.php              # Admin session guard + login throttling
│   ├── csrf.php              # CSRF token endpoint for contact form
│   ├── contact.php           # Validates and stores visitor messages
│   ├── create_admin.php      # CLI admin account creation/update script
│   ├── config/
│   │   ├── config.example.php
│   │   ├── config.local.php  # Local database secrets — ignored by Git
│   │   └── .htaccess
│   └── logs/                 # Runtime error logs — ignored by Git
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── index.php             # Message dashboard with stats, search & pagination
│   ├── delete.php            # POST-only delete handler
│   ├── toggle-read.php       # POST-only read/unread status toggle handler
│   └── assets/
│       ├── admin.css
│       └── admin.js
├── database/
│   ├── schema.sql            # Complete database schema (tables & indexes)
│   ├── migration_add_is_read.sql # Migration for existing databases
│   └── .htaccess
├── .gitignore
└── README.md
```

## Setup and Installation Guide

### 1. Start XAMPP (Apache and MySQL)
1. Open the **XAMPP Control Panel**.
2. Start **Apache** and **MySQL** by clicking their respective **Start** buttons.

### 2. Place the Project in Apache's Document Root
1. Copy the entire `Personal-Portfolio` folder into `C:\xampp\htdocs\` (resulting in `C:\xampp\htdocs\Personal-Portfolio` or `C:\xampp\htdocs\personal-portfolio`).
2. Alternatively, you can run the built-in PHP development server from the project root for testing without Apache:
   ```powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
   ```

### 3. Create the MySQL Database
You can create the database either via phpMyAdmin or the MySQL command line.

- **Option A (phpMyAdmin):**
  1. Open your browser and go to `http://localhost/phpmyadmin/`.
  2. Click on the **SQL** tab.
  3. Copy the contents of `database/schema.sql`, paste them into the SQL query box, and click **Go**. This creates the `portfolio_db` database along with `messages`, `admins`, and `login_attempts` tables.

- **Option B (MySQL Command Line):**
  ```powershell
  & 'C:\xampp\mysql\bin\mysql.exe' -u root -e "CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  & 'C:\xampp\mysql\bin\mysql.exe' -u root portfolio_db < database/schema.sql
  ```

### 4. Create a Dedicated Database User (Recommended)
Avoid using `root` in production. Run the following in phpMyAdmin SQL tab or MySQL shell:
```sql
CREATE USER IF NOT EXISTS 'portfolio_app'@'127.0.0.1' IDENTIFIED BY 'YourSecurePasswordHere';
GRANT SELECT, INSERT, UPDATE, DELETE ON portfolio_db.* TO 'portfolio_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

### 5. Configure the Application (`config.local.php`)
1. Copy `backend/config/config.example.php` to `backend/config/config.local.php`:
   ```powershell
   Copy-Item backend\config\config.example.php backend\config\config.local.php
   ```
2. Open `backend/config/config.local.php` in a text editor and update your database settings:
   - `'name'` => `'portfolio_db'`
   - `'user'` => `'portfolio_app'`
   - `'pass'` => `'YourSecurePasswordHere'`
   - `'ip_pepper'` => a long random security string
3. Note: `config.local.php` is listed in `.gitignore` and will never be committed to Git.

### 6. Create the Initial Admin Account
Run the PHP CLI script from the project root directory:
```powershell
& 'C:\xampp\php\php.exe' backend\create_admin.php adane
```
The script prompts you to enter and confirm an admin password (minimum 10 characters, hidden while typing) and stores only its secure hash.

### 7. Run and Access the Portfolio Locally
- **Public Portfolio Website:**
  - If using XAMPP Apache: `http://localhost/Personal-Portfolio/`
  - If using PHP development server: `http://127.0.0.1:8080/`
- **Admin Dashboard Login:**
  - If using XAMPP Apache: `http://localhost/Personal-Portfolio/admin/login.php`
  - If using PHP development server: `http://127.0.0.1:8080/admin/login.php`

---

## Common Setup Errors and Troubleshooting

1. **Database Connection Error (`Connection refused` or `Access denied`)**
   - **Cause:** Incorrect database credentials in `backend/config/config.local.php` or MySQL is not running.
   - **Solution:** Verify that MySQL is running in the XAMPP Control Panel, ensure `portfolio_db` exists, and check that `config.local.php` has the correct username and password.

2. **CSRF Token Error / Session Expired on Form Submit (`419` status code)**
   - **Cause:** Mixing `localhost` and `127.0.0.1` URLs or third-party cookie blocking.
   - **Solution:** Access the site consistently using either `localhost` or `127.0.0.1` (do not switch between them during a session). Ensure browser cookies are enabled.

3. **Apache Fails to Start (Port 80 Conflict)**
   - **Cause:** Another application (such as Skype, IIS, or another web server) is using port 80.
   - **Solution:** Stop the conflicting application or change Apache's port in XAMPP (Config > httpd.conf).

4. **Missing `is_read` Column on an Existing Database**
   - **Cause:** The database was created before the read/unread tracking feature was added.
   - **Solution:** Run the migration script in phpMyAdmin (`database/migration_add_is_read.sql`):
     ```sql
     USE portfolio_db;
     ALTER TABLE messages ADD COLUMN IF NOT EXISTS is_read TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER ip_hash;
     ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_messages_read (is_read);
     ```

## Security Notes

- Never commit `backend/config/config.local.php` to version control.
- In production, always deploy over HTTPS so session cookies inherit the `Secure` flag.
- Set `'app.env' => 'production'` in `config.local.php` on live servers.
- `.htaccess` files protect sensitive folders (`backend/config`, `backend/logs`, and `database`) from web access.

## Contact

- **Student:** Adane Birhanu
- **University:** Bahir Dar University
- **Email:** adanebirhanu19@gmail.com
- **GitHub:** https://github.com/AdaneBirhanu
