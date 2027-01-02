# Adane Birhanu — Personal Portfolio

A personal portfolio website for Adane Birhanu, a Software Engineering student at Bahir Dar University. The public site is built with HTML, CSS and vanilla JavaScript. Its contact form is backed by PHP and MySQL (PDO), and a protected admin dashboard lets the site owner read and manage visitor messages.

## Project Overview

- **Public portfolio:** a responsive single-page site with Home, About, Skills, Projects, Contact and Footer sections, plus light/dark mode and a mobile navigation menu.
- **Contact form:** validates visitor input in the browser and on the server, applies anti-spam checks, and stores messages in MySQL. The application does **not** send email notifications; messages are read in the admin dashboard.
- **Admin dashboard:** session-based login, message statistics, search, pagination, read/unread status, deletion, an email reply link and logout.
- **Stack:** HTML5, CSS3, vanilla JavaScript, PHP 8.1+ (PDO MySQL, sessions), MySQL/MariaDB, Apache with XAMPP. No Composer, npm or build step is required.

## Main Website Features

- **Responsive single-page layout:** Home, About, Skills, Projects, Contact and Footer sections.
- **Light/dark mode:** toggled with the theme button and saved in `localStorage` (defaults to light mode).
- **Mobile navigation:** hamburger menu with `aria-expanded` updates, closes on link click, outside click, Escape key or resize above 700 px.
- **Skills section:** grouped into Frontend Development, Programming Languages and Development Tools, with SVG technology logos.
- **Project cards:** three projects with screenshots, technology badges, GitHub repository links and live demo links (all external links open in a new tab with `rel="noopener noreferrer"`).
- **Footer:** current year filled in by `script.js`.
- **Contact section:** contact form and GitHub, LinkedIn, Email and Telegram links.

## Contact Form Functionality

The form is in `index.html`; its behaviour is in `contact.js`; its server endpoint is `backend/contact.php`.

1. On page load, `contact.js` disables the submit button and requests a CSRF token from `backend/csrf.php` (`GET`). The token and issue time are stored in hidden fields, then the button is enabled.
2. On submit, the browser checks the HTML5 constraints (`required`, `minlength`, `maxlength`, `type="email"`) and stops if invalid.
3. The form is sent with `fetch` as `POST` to `backend/contact.php` using `FormData`, with `X-CSRF-Token`, `X-Requested-With` and `Accept: application/json` headers.
4. Server-side checks in `backend/contact.php`:
   - **Method:** only `POST` is accepted (other methods return `405`).
   - **CSRF:** the token from the `X-CSRF-Token` header or `csrf_token` field must match the session token (constant-time comparison). Failure returns `419`.
   - **Honeypot:** the hidden `website` field must be empty; a filled field returns `422`.
   - **Timing trap:** `form_started_at` must be an integer timestamp and the elapsed time must be between 2 seconds and 24 hours; otherwise a `422` response with code `expired_form` is returned and the client requests a fresh token.
   - **Validation:**
     - Name: 2–100 characters, letters (Unicode), spaces, apostrophes, periods and hyphens only.
     - Email: valid address, maximum 254 characters.
     - Message: 10–5000 characters, valid UTF-8, no disallowed control characters.
     - Invalid input returns `422` with per-field errors; the client highlights the affected fields.
   - **Rate limit:** at most 3 stored messages per 10 minutes from the same hashed client IP (configurable). Exceeding it returns `429`.
   - **Storage:** inserts `name`, `email`, `message` and the HMAC-SHA256 hashed IP (`ip_hash`) into the `messages` table. Success returns `201`.
5. On success, the form is reset, a success message is shown, and a fresh CSRF token is requested for the next submission.

**Notes:**
- The contact form requires JavaScript, because the CSRF token is loaded by JavaScript. There is no no-JS fallback.
- Anti-spam measures (honeypot, timing trap, rate limit) are deterrents, not a substitute for server-level spam protection.
- Client IP is taken from `REMOTE_ADDR` only; proxy headers such as `X-Forwarded-For` are not trusted.

## Admin Dashboard

Admin pages live in `admin/` and require a PHP session created at login.

- **Login (`admin/login.php`):**
  - Protected by a CSRF token.
  - Passwords are stored as `password_hash()` hashes (`PASSWORD_DEFAULT`) and checked with `password_verify()`; hashes are rehashed on successful login when needed.
  - Failed attempts are logged in `login_attempts` with a hashed IP and lowercase username. After 5 failed attempts for the same IP hash + username within 15 minutes, login is temporarily blocked (`429`). Successful login clears those failures.
  - On success, the session ID is regenerated, admin ID/username and last-activity time are stored in the session, and the CSRF token is rotated.
  - Idle admin sessions expire after 30 minutes (configurable) and redirect to login.
- **Dashboard (`admin/index.php`):**
  - Shows global **Total**, **Unread** and **Read** message counts.
  - Lists messages newest first, 8 per page, with **Previous/Next** pagination.
  - Search box filters by sender **name or email** (`LIKE` on the stored values) and includes a **Clear search** link. Search works together with pagination.
  - Each message shows sender name, email, timestamp, body, read/unread badge and a mailto link to reply in the admin's email client.
  - **Mark as Read / Mark as Unread** and **Delete** are `POST` forms protected by CSRF tokens. Actions are performed immediately and return to the current page/search.
  - Flash messages confirm actions or report errors.
- **Logout (`admin/logout.php`):** `POST` only, CSRF protected, destroys the session and expires the session cookie.
- **Account creation (`backend/create_admin.php`):** CLI-only script that creates an admin account or updates the password of an existing username. There is no default admin account and no web-based registration.

## PHP/MySQL Architecture

```text
Browser (HTML/CSS/JS)
  ├── GET  backend/csrf.php      → session CSRF token (JSON)
  ├── POST backend/contact.php   → validation + anti-spam → messages table (JSON)
  └── admin/*.php                → session auth → messages / admins / login_attempts
                                              │
                                              ▼
                                   MySQL / MariaDB via PDO
```

- `backend/bootstrap.php` loads configuration, sets the timezone, configures error display/logging, starts the session with secure cookie settings, loads shared helpers and adds security headers.
- `backend/helpers.php` provides config lookup, HTML escaping, JSON responses, redirects, hashed client IPs, CSRF helpers, flash messages and session destruction.
- `backend/db.php` returns a shared PDO connection with exceptions enabled, associative fetching and native (non-emulated) prepared statements.
- `backend/auth.php` provides admin login checks, idle-timeout enforcement, admin lookup and login throttling helpers.
- Configuration is read from `backend/config/config.local.php`, which is created locally from `config.example.php` and is **not included** in the submission package or Git repository.
- Database tables: `messages`, `admins`, `login_attempts` (defined in `database/schema.sql`).

## Project Structure

```text
Personal-Portfolio/
├── index.html                  # Public single-page portfolio and contact form
├── style.css                   # Public site styles, light/dark themes, responsive rules
├── script.js                   # Theme toggle, mobile navigation, footer year
├── contact.js                  # Contact form validation, CSRF handling and AJAX submit
├── profile.png                 # Hero profile image
├── assets/
│   ├── icons/                  # SVG technology logos
│   └── projects/               # Project screenshots
├── admin/
│   ├── login.php               # Admin sign-in form and authentication
│   ├── logout.php              # POST-only logout handler
│   ├── index.php               # Message dashboard (stats, search, pagination, actions)
│   ├── delete.php              # POST-only delete handler
│   ├── toggle-read.php         # POST-only read/unread handler
│   └── assets/
│       └── admin.css           # Admin dashboard and login styles
├── backend/
│   ├── bootstrap.php           # Shared bootstrap, sessions, headers, error handling
│   ├── db.php                  # PDO database connection
│   ├── helpers.php             # Escaping, JSON, CSRF, flash and IP helpers
│   ├── auth.php                # Admin session guard and login throttling
│   ├── csrf.php                # GET-only CSRF token endpoint for the contact form
│   ├── contact.php             # POST-only contact form endpoint
│   ├── create_admin.php        # CLI-only admin account creation/password update
│   ├── config/
│   │   ├── config.example.php  # Configuration template (no real secrets)
│   │   ├── config.local.php    # Local settings/secrets — NOT included, ignored by Git
│   │   └── .htaccess           # Blocks direct web access to config files
│   └── logs/
│       └── .htaccess           # Blocks web access; runtime logs are not included
├── database/
│   ├── schema.sql              # Creates portfolio_db and all tables/indexes
│   ├── migration_add_is_read.sql # Adds is_read to an older existing database
│   └── .htaccess               # Blocks direct web access to SQL files
├── .gitignore
└── README.md
```

## Requirements

- **XAMPP** (Apache, PHP, MySQL/MariaDB) or equivalent: Apache 2.4+, PHP 8.1+ with `pdo_mysql`, `mbstring`, `session` and `json` extensions, and MySQL 8+ or MariaDB 10.4+.
- Tested with XAMPP: PHP 8.4.29, MariaDB 10.11.20.
- A modern web browser.
- Command-line access to PHP and MySQL is needed for the optional CLI setup steps.

## XAMPP Installation

1. Download XAMPP from <https://www.apachefriends.org/> and install it (default location: `C:\xampp`).
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
3. Confirm Apache is running by opening `http://localhost/` and phpMyAdmin at `http://localhost/phpmyadmin/`.
4. If Apache or MySQL fails to start, see [Troubleshooting](#troubleshooting).

## Setup and Installation

### 1. Place the Project in Apache's Document Root

Copy the `Personal-Portfolio` folder into `C:\xampp\htdocs\`, giving `C:\xampp\htdocs\Personal-Portfolio`.

### 2. Create the MySQL Database and Import the Schema

The schema creates the `portfolio_db` database (if missing) and the `messages`, `admins` and `login_attempts` tables with their indexes.

**Option A — phpMyAdmin (recommended for XAMPP):**

1. Open `http://localhost/phpmyadmin/`.
2. Click the **SQL** tab at the top level.
3. Paste the full contents of `database/schema.sql` into the box and click **Go**.
4. Confirm that `portfolio_db` appears with the three tables.

**Option B — MySQL command line (PowerShell):**

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql'
```

> The schema uses `CREATE ... IF NOT EXISTS`. It will not drop or overwrite existing tables. Do not run destructive SQL against an existing database.

### 3. Create a Dedicated Database User (Recommended)

Avoid using `root` for the application. In phpMyAdmin's SQL tab or the MySQL shell, run (replace the password with your own strong password):

```sql
CREATE USER IF NOT EXISTS 'portfolio_app'@'127.0.0.1' IDENTIFIED BY 'YourSecurePasswordHere';
GRANT SELECT, INSERT, UPDATE, DELETE ON portfolio_db.* TO 'portfolio_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

These privileges are sufficient for the contact form, login throttling and dashboard actions.

### 4. Configure the Application

1. Copy the example configuration:
   ```powershell
   Copy-Item backend\config\config.example.php backend\config\config.local.php
   ```
2. Edit `backend/config/config.local.php`:
   - `app.env`: use `'development'` locally and `'production'` on a live server.
   - `app.timezone`: e.g. `'Africa/Addis_Ababa'`.
   - `db.host`, `db.port`, `db.name`, `db.user`, `db.pass`, `db.charset`: match your database setup.
   - `security.ip_pepper`: a long random string unique to your deployment, used to hash visitor IP addresses.
   - `security.contact_rate_limit`, `contact_rate_window_minutes`, `login_max_attempts`, `login_lockout_minutes`, `admin_idle_timeout_minutes`: adjust if needed.
3. `config.local.php` is ignored by Git and is excluded from the submission package. Never commit it or share its values.

### 5. Create the Initial Admin Account

From the project root, run:

```powershell
& 'C:\xampp\php\php.exe' backend\create_admin.php adane
```

The script prompts for a password and confirmation (minimum 10 characters, hidden while typing) and stores only its secure hash. You can omit `adane` to be prompted for the username. Running the script again for an existing username updates that account's password. The script is CLI-only and cannot be run through the browser.

### 6. Run and Access the Application

- **Public portfolio (Apache):** `http://localhost/Personal-Portfolio/`
- **Admin login (Apache):** `http://localhost/Personal-Portfolio/admin/login.php`

Optional local PHP development server from the project root:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
```

Then open `http://127.0.0.1:8080/` and `http://127.0.0.1:8080/admin/login.php`.

> **Apache is recommended.** The PHP built-in server does not read `.htaccess` files, so its folder protection rules (`backend/config`, `backend/logs`, `database`) are not applied. Use it only for local testing on `127.0.0.1` and never expose it to a network or use it in production.

## Database Details

- **`messages`:** `id`, `name`, `email`, `message`, `ip_hash`, `is_read` (default `0`), `created_at`; indexes on `created_at`, `(ip_hash, created_at)` and `is_read`.
- **`admins`:** `id`, `username` (unique), `password_hash`, `created_at`.
- **`login_attempts`:** `id`, `ip_hash`, `username`, `attempted_at`; indexes for lookup and time-based cleanup. Old rows are cleaned up opportunistically.

**Existing databases created before read/unread tracking:** the fresh `database/schema.sql` already includes `is_read`. For an older database, run `database/migration_add_is_read.sql` in phpMyAdmin or the MySQL client:

```sql
USE portfolio_db;
ALTER TABLE messages ADD COLUMN IF NOT EXISTS is_read TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER ip_hash;
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_messages_read (is_read);
```

The migration file uses MariaDB syntax (`IF NOT EXISTS` for columns/indexes), which works with XAMPP's MariaDB. On MySQL 8, remove `IF NOT EXISTS` and run each statement only if that column/index is missing.

## Troubleshooting

1. **"Application is not configured" or "Invalid application configuration"**
   - **Cause:** `backend/config/config.local.php` is missing or does not return an array.
   - **Solution:** Copy `backend/config/config.example.php` to `backend/config/config.local.php` and update the settings.

2. **Database connection error (`Connection refused`, `Access denied`, or unknown database)**
   - **Cause:** MySQL/MariaDB is not running, `portfolio_db` has not been imported, or the credentials in `config.local.php` are wrong.
   - **Solution:** Start MySQL in the XAMPP Control Panel, import `database/schema.sql`, and verify `db.host`, `db.port`, `db.name`, `db.user` and `db.pass`.

3. **CSRF error / "Your session expired" (`419`) on the contact form or admin login**
   - **Cause:** Mixed `localhost` and `127.0.0.1` URLs, blocked cookies, or an expired session.
   - **Solution:** Use one host name consistently for the session, enable cookies for the site, and reload the page. On the contact form, refreshing the page requests a fresh token. Check that PHP can write session files.

4. **Contact form button stays disabled or says it could not be loaded**
   - **Cause:** `backend/csrf.php` is unreachable, PHP is not running, or the project is not being served from its folder root.
   - **Solution:** Confirm the site is opened through `http://localhost/Personal-Portfolio/` (or the PHP server root) and that `backend/csrf.php` returns JSON.

5. **Every message submit returns "Please take a moment to complete the form" or the form keeps failing the timing check**
   - **Cause:** The form was submitted less than 2 seconds after the token was issued, the system clock changed, or the page was open for more than 24 hours.
   - **Solution:** Wait at least 2 seconds after the page loads before submitting, or reload the page and try again.

6. **Missing `is_read` column error on an existing database**
   - **Cause:** The database was created before read/unread tracking was added.
   - **Solution:** Run `database/migration_add_is_read.sql` as described in [Database Details](#database-details).

7. **Apache fails to start (port 80 or 443 in use)**
   - **Cause:** Another application (Skype, IIS, another web server) is using the port.
   - **Solution:** Stop the conflicting application or change Apache's port in XAMPP (Config → `httpd.conf`), then use the new port in the URL.

8. **PHP version or extension errors (`pdo_mysql`, `mbstring`)**
   - **Cause:** An older PHP version or missing extensions.
   - **Solution:** Use PHP 8.1 or newer and enable `pdo_mysql` and `mbstring` in `php.ini` if they are disabled.

9. **Forgotten admin password**
   - **Solution:** Re-run `backend\create_admin.php <username>` from the command line to set a new password hash. Existing message data is not affected.

## Security Considerations

- **Secrets:** `backend/config/config.local.php` holds database credentials and `ip_pepper`; it is ignored by Git and excluded from the submission package. Generate your own values. `.htaccess` files deny web access to `backend/config`, `backend/logs` and `database` under Apache.
- **Passwords:** Admin passwords are stored with `password_hash()` (`PASSWORD_DEFAULT`) and verified with `password_verify()`; no plaintext passwords or default admin accounts exist.
- **Sessions:** Session cookies are `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS is detected, with strict mode and cookies-only mode enabled. The session ID is regenerated on login, admin sessions time out after inactivity, and logout destroys the session and expires its cookie.
- **CSRF:** Contact form submissions, admin login, logout, delete and read/unread actions validate a per-session token with `hash_equals()`.
- **SQL:** All queries use PDO prepared statements with native prepares and bound values; interval values derived from configuration are cast to integers.
- **Output escaping:** Dynamic HTML output uses `htmlspecialchars()` with `ENT_QUOTES` and UTF-8. Admin message bodies are escaped before `nl2br()`.
- **Input validation and spam controls:** Server-side validation rejects malformed names, emails and messages; the contact form uses a honeypot, a timing check, CSRF validation and a hashed-IP rate limit.
- **Error handling:** In production (`app.env = 'production'`), PHP errors are logged instead of displayed, and uncaught exceptions return generic messages. Security headers (CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) are sent on PHP responses.
- **IP privacy:** Visitor IPs are stored only as HMAC-SHA256 hashes using `ip_pepper`, not as raw addresses.
- **Deployment:** Use HTTPS so session cookies are sent with the `Secure` flag; set `app.env` to `'production'`; ensure Apache allows `.htaccess` overrides; use a dedicated database user with only the required privileges; keep `backend/logs` writable only by the web server and review logs for errors.

### Known Limitations

- The contact form requires JavaScript (no no-JS fallback) and does not send email notifications; messages are read in the admin dashboard and replies use `mailto:` links.
- Throttling is application-level and keyed on `REMOTE_ADDR` (never proxy headers). Behind a reverse proxy, all clients may share one IP; the login limiter is per IP hash + username, not global, and there is no MFA or password-reset flow.
- Message search is a simple `LIKE` substring match, and pagination is fixed at 8 messages per page.
- There is no automated test suite in this repository; setup and verification are manual.
- `.htaccess` protections only work under Apache with overrides enabled; the PHP built-in server ignores them.

## Contact

- **Student:** Adane Birhanu
- **University:** Bahir Dar University
- **Email:** adanebirhanu19@gmail.com
- **GitHub:** https://github.com/AdaneBirhanu
