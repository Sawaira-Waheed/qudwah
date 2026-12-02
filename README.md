# Qudwah Online Quranic Institute - Website

Official website for **Qudwah Online Quranic Institute**. Built with plain **HTML, CSS, JavaScript** on the front end and **PHP + MySQL** on the back end. Enrollment forms are saved to a MySQL database (previously Google Sheets) and managed through a private admin panel.

## Project structure

```
qudwah/
├── index.html              # Public website (structure only)
├── assets/
│   ├── css/style.css       # All styles, dark mode, responsive layout
│   ├── js/main.js          # Interactivity + form submit to PHP API
│   └── images/logo.jpg     # Qudwah logo
├── api/
│   ├── config.example.php  # Template for database + admin settings
│   ├── db.php              # PDO database connection helper
│   └── submit.php          # Enrollment API (validation, spam check, insert)
├── admin/
│   ├── auth.php            # Session, login check, CSRF helpers
│   ├── index.php           # Login + enrollments dashboard
│   ├── export.php          # Download enrollments as CSV (opens in Excel)
│   ├── logout.php
│   └── admin.css
├── database/
│   └── schema.sql          # Creates the enrollments table
├── .gitignore              # Keeps config.php (passwords) out of GitHub
└── README.md
```

## New features compared to the old single-file site

- Dark mode toggle (remembers the visitor's choice)
- Scroll progress bar and animated counters
- Course filter (For kids / For adults)
- FAQ accordion
- Toast notifications and loading state on the form
- Mobile sticky "Book a Free Trial" button
- Honeypot spam protection and a 5-submissions-per-10-minutes limit per IP
- Admin dashboard with search, status tracking (New, Contacted, Trial booked, Enrolled, Closed) and CSV export

## Local setup (XAMPP / WAMP / Laragon)

1. Start Apache and MySQL.
2. Copy the `qudwah` folder into `htdocs` (XAMPP) or `www` (WAMP).
3. Open **phpMyAdmin**, create a database named `qudwah_db` (utf8mb4_unicode_ci), then import `database/schema.sql`.
4. Create a database user with access to `qudwah_db`.
5. Copy `api/config.example.php` to `api/config.php` and fill in your values.
6. Generate an admin password hash:
   ```
   php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT);"
   ```
   Paste the output into `admin_password_hash` in `config.php`.
7. Visit `http://localhost/qudwah/` for the website and `http://localhost/qudwah/admin/` for the admin panel.

## Deploying to a live host (cPanel / shared hosting)

1. Upload all files to `public_html` (or a subfolder) using File Manager or FTP. Do **not** upload your local `config.php` by accident; create it on the server.
2. In cPanel, open **MySQL Databases**, create the database and user, then import `schema.sql` in phpMyAdmin.
3. Create `api/config.php` on the server with the production database details.
4. Make sure PHP 8.0 or newer is selected in cPanel's **MultiPHP** settings.
5. Enable HTTPS (free AutoSSL) and change the admin password.

## Moving existing data from Google Sheets

1. In Google Sheets: **File → Download → Comma-separated values (.csv)**.
2. Open phpMyAdmin → `enrollments` table → **Import**, or map the columns manually.
3. Column mapping: `Name → full_name`, `Email → email`, `Phone → phone`, `Country → country`, `Course → course`, `Message → message`. Leave `status` as `new` or set it manually.

Once the data is safely in MySQL and you have tested a submission, you can stop using the old Apps Script URL.

## Security notes

- Passwords and database credentials live only in `api/config.php`, which is git-ignored.
- All database queries use prepared statements (PDO), which prevents SQL injection.
- The admin panel uses password hashing, a CSRF token on every form and `HttpOnly` session cookies.
- Every value printed in the admin uses `htmlspecialchars`, which prevents XSS.

## Contact

WhatsApp: +92 300 5957751 · Email: qudwahquranicinstitute@gmail.com
