# AfriAsante Agency Platform (v2.1)

A full-stack talent agency, campaign management, and booking platform built with **PHP 8**, **MySQL (MySQLi)**, **Bootstrap 5**, and **vanilla JavaScript / jQuery** (zero external runtime CDN dependencies — all vendor libraries and fonts are self-hosted).

## Key Features

- **Public Site**: Dynamic home showcase, talent roster with category/tier/search filters, individual talent profiles, campaign gallery with anonymous visitor likes, moderated visitor testimonials, talent application portal, and booking/contact enquiries.
- **Admin Portal (`/admin`)**: Dashboard analytics, talent & application review workflow, campaign CRUD with multi-image galleries, testimonial moderation, rate cards, quotations with one-click conversion to invoices, team & site settings management, and admin account management.
- **Automated Migrations (`includes/migrations.php`)**: Idempotent, additive schema migrations (`001–013`) that run automatically on initial setup.

## Security Architecture

- **Authentication & Sessions**: `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, `HttpOnly` + `SameSite=Lax` + `Secure` cookies, idle (30 min) and absolute (8 hr) session timeouts, User-Agent binding, timing-safe login, DB-backed multi-tier login throttling, and strong password enforcement.
- **CSRF & State Safety**: Per-session CSRF tokens (`hash_equals`) + `Origin` header validation on every form and AJAX `POST` endpoint. All state-changing actions use `POST` (`actionForm()`), never `GET`.
- **Hardened File Uploads**: Server-side MIME sniffing (`finfo`), strict MIME-to-extension allowlist (`jpg`, `png`, `webp`, `pdf`), random filenames (`random_bytes`), pixel-bomb checks, GD image re-encoding (strips EXIF and embedded payloads), and Apache `uploads/.htaccess` rules disabling script execution with a `sandbox` CSP.
- **Defense in Depth**: Nonce-based strict Content-Security-Policy (`default-src 'self'`), `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy`, HSTS on HTTPS, honeypot traps + IP rate limiting on public forms, and parameterized prepared statements across all database queries.

## Local Setup

1. Create a MySQL database (UTF-8 / `utf8mb4`).
2. Copy the example configuration file and add your local credentials:
   ```bash
   cp includes/config.local.php.example includes/config.local.php
   ```
3. Edit `includes/config.local.php` with your `db_host`, `db_user`, `db_pass`, `db_name`, and `site_url` (set `'env' => 'development'` for local debugging).
4. Point Apache (or PHP's built-in server) at the project root and ensure `logs/`, `storage/`, and `uploads/` are writable. Schema migrations run automatically on first load.

> **Note:** `includes/config.local.php` is excluded via `.gitignore` and blocked from web access by `.htaccess`. Never commit live credentials.
