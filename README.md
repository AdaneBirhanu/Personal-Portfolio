# Adane Birhanu — Personal Portfolio

A personal portfolio website for Adane Birhanu, a Software Engineering student at Bahir Dar University. The public site keeps the original blue theme, dark mode and responsive layout, and now includes a PHP/MySQL contact backend and a protected admin dashboard for visitor messages.

## Features

- Single-page portfolio: Home, About, Skills, Projects, Contact and Footer.
- Light/dark theme saved in `localStorage`.
- Responsive mobile navigation.
- Skills grouped into Frontend Development, Programming Languages and Development Tools with technology cards and logos.
- Project cards with real project screenshots, technology badges, GitHub and Live Demo buttons.
- Contact form with:
  - client-side and server-side validation,
  - CSRF protection, honeypot and timing checks,
  - per-IP message rate limiting,
  - success and error notifications,
  - messages stored in MySQL/MariaDB.
- Admin dashboard with secure session login, login throttling, message listing and delete confirmation.
- No PHP frameworks or Composer dependencies.

## Built With

- HTML
- CSS
- JavaScript
- PHP 8.4
- MySQL / MariaDB (`PDO`, prepared statements)
- XAMPP (Apache, PHP, MySQL/MariaDB)

## Project Structure

```text
Personal-Portfolio/
├── index.html
├── style.css
├── script.js                 # Theme, mobile menu, footer year
├── contact.js                # Contact form AJAX + notifications
├── profile.png
├── assets/
│   ├── icons/                # Devicon technology logos
│   └── projects/             # Real screenshots of the three projects
├── backend/
│   ├── bootstrap.php         # Config, error handling, secure sessions, headers
│   ├── db.php                # PDO connection
│   ├── helpers.php           # Escaping, JSON, CSRF, flash and session helpers
│   ├── auth.php              # Admin session guard + login throttling
│   ├── csrf.php              # Issues a CSRF token for the contact form
│   ├── contact.php           # Validates and stores visitor messages
│   ├── create_admin.php      # CLI-only admin creation/update script
│   ├── config/
│   │   ├── config.example.php
│   │   ├── config.local.php  # Local secrets — ignored by Git
│   │   └── .htaccess
│   └── logs/                 # Runtime error log — ignored by Git
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── index.php             # Message dashboard
│   ├── delete.php            # POST-only delete handler
│   └── assets/
│       ├── admin.css
│       └── admin.js
├── database/
│   ├── schema.sql
│   └── .htaccess
├── .gitignore
└── README.md
```

## Setup with XAMPP

### 1. Start XAMPP

Start **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Place the project where Apache can serve it

Put the project folder inside `C:\xampp\htdocs` (for example `C:\xampp\htdocs\personal-portfolio`) or configure an Apache virtual host that points to this folder. The `.htaccess` protection files require Apache with `AllowOverride All` (XAMPP's default).

For a quick local test without Apache, you can also run the XAMPP PHP development server from the project root:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
```

Then open `http://127.0.0.1:8080/`. MySQL must already be running for the contact form and admin pages to work.

### 3. Create the database

Import `database/schema.sql` using phpMyAdmin, or run:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "source C:/xampp/htdocs/personal-portfolio/database/schema.sql"
```

This creates the `portfolio_db` database and the `messages`, `admins` and `login_attempts` tables.

### 4. Create a dedicated database user

Do not use `root` in the application. Run the following in phpMyAdmin or the MySQL shell, replacing the password with a strong one:

```sql
CREATE USER IF NOT EXISTS 'portfolio_app'@'127.0.0.1' IDENTIFIED BY 'your-strong-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON portfolio_db.* TO 'portfolio_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

### 5. Configure the application

Copy `backend/config/config.example.php` to `backend/config/config.local.php`:

```powershell
Copy-Item backend\config\config.example.php backend\config\config.local.php
```

Edit `config.local.php` and set:

- `db.user` = `portfolio_app`
- `db.pass` = the database password you chose
- `security.ip_pepper` = a long random string
- `app.env` = `development` locally, `production` on a live server

`config.local.php` is ignored by Git and must not be committed.

### 6. Create the admin account

Run from the project root:

```powershell
& 'C:\xampp\php\php.exe' backend\create_admin.php adane
```

The script asks for a password twice (minimum 10 characters, hidden while typing) and stores only its hash. Running it again with the same username updates the password.

You can also set the password through an environment variable for setup automation:

```powershell
$env:ADMIN_PASSWORD = 'choose-a-strong-password'
& 'C:\xampp\php\php.exe' backend\create_admin.php adane
Remove-Item Env:\ADMIN_PASSWORD
```

### 7. Open the site

- Public site: `http://localhost/personal-portfolio/` (or `http://127.0.0.1:8080/` with the PHP development server)
- Admin login: `http://localhost/personal-portfolio/admin/login.php` (or `http://127.0.0.1:8080/admin/login.php`)

## How It Works

1. `contact.js` requests a CSRF token from `backend/csrf.php` and stores it in the form.
2. On submit, the form sends a `POST` request to `backend/contact.php`.
3. `contact.php` checks the CSRF token, honeypot, timing trap, validation rules and rate limit.
4. Valid messages are inserted with a PDO prepared statement; the IP is stored only as an HMAC-SHA256 hash.
5. The JSON response is shown in the contact form as a success or error message.
6. Admins sign in through `admin/login.php`. Sessions are regenerated on login, protected by CSRF tokens, and expire after 30 minutes of inactivity.
7. Delete and logout actions accept `POST` only and require a valid CSRF token.

## Security Notes

- Keep `backend/config/config.local.php` out of Git.
- Use HTTPS in production so session cookies are sent with the `Secure` flag.
- Set `app.env` to `production` on a live server.
- `.htaccess` files block web access to `backend/config`, `backend/logs` and `database`.
- File permissions and server-level protections are still the host's responsibility.
- If a `LinkedIn` profile URL is added later, replace the placeholder URL in `index.html`.

## Contact

- Email: adanebirhanu19@gmail.com
- GitHub: https://github.com/AdaneBirhanu
