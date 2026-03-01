# Hostinger Deployment (Frontend + PHP API + MySQL)

This repository already contains the built frontend (`index.html`, `static/*`) and the recreated PHP backend (`api/*`).

## 1) Upload files to `public_html`

Upload everything in this folder to Hostinger `public_html` while preserving structure:

- `public_html/index.html`
- `public_html/static/...`
- `public_html/images/...`
- `public_html/api/*.php`
- `public_html/api/auth/*.php`
- `public_html/api/includes/*.php`
- `public_html/api/uploads/` (must be writable)
- `public_html/database/schema.sql` (optional to keep on server)

## 2) Create database schema

1. Open Hostinger `phpMyAdmin`.
2. Select your database.
3. Run SQL from `database/schema.sql`.

This creates shared tables for:

- Main website content (products/categories)
- Public forms (contacts/inquiries)
- Admin panel (users/auth/tokens/dashboard)

## 3) Configure API credentials

Edit `api/config.php`:

- `db_host`
- `db_port`
- `db_name`
- `db_user`
- `db_pass`

Keep `upload_dir` as `__DIR__ . '/uploads'` and ensure `api/uploads` is writable.

## 4) Default admin login

Seed admin from SQL:

- Email: `admin@dreamfield.local`
- Password: `Admin@12345`

Change this password immediately by creating a new admin/staff user from the Users page and updating/removing the default account in DB.

## 5) Verify

- API health: `https://yourdomain.com/api/health.php`
- Admin auth check:
  - Login endpoint: `https://yourdomain.com/api/auth/login.php`
  - Me endpoint: `https://yourdomain.com/api/auth/me.php`
- Public API:
  - Products: `https://yourdomain.com/api/products.php`
  - Contact submit: `https://yourdomain.com/api/contacts.php`
  - Inquiry submit: `https://yourdomain.com/api/inquiries.php`

