# DTEX Commerce ERP — cPanel Deployment Guide

> **Requirements:** PHP 8.3 or 8.4, MySQL 5.7+/8+, extensions:
> `pdo_mysql, mbstring, openssl, tokenizer, ctype, json, bcmath, fileinfo`.
> Set the PHP version first in cPanel → **MultiPHP Manager**.

---

## Step 1 — Build assets on your local machine

Shared cPanel hosting has no Node/Vite. Run these **locally** before uploading:

```bash
npm run build                                    # creates public/build/
composer install --no-dev --optimize-autoloader  # creates vendor/
```

Both `public/build/` and `vendor/` are git-ignored — they must be uploaded manually.

---

## Step 2 — Upload files

### Option A — Zip upload (recommended for most users)
1. Zip the entire project folder **including** `vendor/` and `public/build/`.
2. Upload via cPanel → **File Manager** → Extract into e.g. `~/dtex-erp/`.

### Option B — Git clone + build
```bash
# In cPanel Terminal:
git clone YOUR_REPO ~/dtex-erp
cd ~/dtex-erp
composer install --no-dev --optimize-autoloader
# Then upload public/build/ from your local machine (no Node on server)
```

---

## Step 3 — Point the domain to `public/`

Laravel must be served from its **`public/`** subfolder.

**Recommended:** cPanel → **Domains** → edit the domain → set Document Root to  
`/home/USERNAME/dtex-erp/public`

**Fallback (if Document Root can't change):**  
Copy everything inside `dtex-erp/public/` into `public_html/`, then edit the two
paths in `public_html/index.php`:
```php
require __DIR__.'/../dtex-erp/vendor/autoload.php';
$app = require_once __DIR__.'/../dtex-erp/bootstrap/app.php';
```

---

## Step 4 — Create the database

cPanel → **MySQL Databases**:
1. Create a database (e.g. `cpaneluser_dtex`)
2. Create a user and set a strong password
3. Add the user to the database with **ALL PRIVILEGES**

---

## Step 5 — Configure `.env`

Copy `.env.production.example` to `.env` and fill in:

```env
APP_NAME="DTEX Commerce ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_KEY=                          # see below

DB_HOST=127.0.0.1
DB_DATABASE=cpaneluser_dtex
DB_USERNAME=cpaneluser_dtex
DB_PASSWORD=your_db_password

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

**APP_KEY:** Generate locally with `php artisan key:generate --show`, then paste the
`base64:...` value into `.env` on the server.

---

## Step 6 — Set permissions

In cPanel File Manager, set these folders to **755** (writable):
- `storage/` (and all subdirectories)
- `bootstrap/cache/`

Or via Terminal: `chmod -R 755 storage bootstrap/cache`

---

## Step 7 — Import the database schema

### Method A — cPanel → phpMyAdmin (no Terminal needed)

1. Open cPanel → **phpMyAdmin** → select your database
2. Click **Import** → choose file → upload `database/dtex_fresh_install.sql`
3. Click **Go**

This creates all tables + the migrations registry + roles/permissions in one step.

### Method B — cPanel Terminal

```bash
cd ~/dtex-erp
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder
```

> **DO NOT** run `DemoDataSeeder` in production — that's test data only.

---

## Step 8 — Create the admin account

### Method A — cPanel Terminal (easiest)

```bash
cd ~/dtex-erp
php artisan dtex:create-admin
```

It will ask for admin name, email, password and company name interactively.

Or pass all options at once:
```bash
php artisan dtex:create-admin \
  --name="Your Name" \
  --email="admin@yourshop.com" \
  --password="StrongPass123" \
  --company="Your Shop Name"
```

### Method B — phpMyAdmin (if Terminal is blocked)

Run this SQL in phpMyAdmin (replace values in `< >`):

```sql
-- 1. Create the company
INSERT INTO `companies`
  (`name`, `slug`, `country`, `currency`, `inventory_mode`, `primary_color`, `secondary_color`, `is_active`, `created_at`, `updated_at`)
VALUES
  ('<Your Shop Name>', '<yourshop>', 'Bangladesh', 'BDT', 'clothing', '#2563eb', '#1f2937', 1, NOW(), NOW());

SET @company_id = LAST_INSERT_ID();

-- 2. Create the admin user (password below = 'password' — change it after first login!)
INSERT INTO `users`
  (`company_id`, `name`, `email`, `password`, `email_verified_at`, `created_at`, `updated_at`)
VALUES
  (@company_id, '<Admin Name>', '<admin@email.com>',
   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- = 'password'
   NOW(), NOW(), NOW());

SET @user_id = LAST_INSERT_ID();

-- 3. Assign Super Admin role (role id=1)
INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`)
VALUES (1, 'App\\Models\\User', @user_id);

-- 4. Create default warehouse
INSERT INTO `warehouses`
  (`company_id`, `name`, `code`, `is_default`, `is_active`, `created_at`, `updated_at`)
VALUES
  (@company_id, 'Main Warehouse', 'MAIN', 1, 1, NOW(), NOW());

-- 5. Write install lock (optional — stops /install from re-running)
-- Done automatically by dtex:create-admin; if using SQL only,
-- create the file storage/app/installed manually (empty file is fine).
```

> **Important:** The hashed password above is the bcrypt hash of `password`.
> Log in and change it immediately under Settings → Profile.

---

## Step 9 — Final setup

Run these in cPanel Terminal (or skip if no Terminal — the app still works):

```bash
cd ~/dtex-erp
php artisan storage:link      # required for logo/image uploads to show
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**If no Terminal:** `storage:link` creates a symlink at `public/storage` → `storage/app/public`.
Without it, uploaded images won't show. You can create the symlink manually in File Manager:
in `public/`, create a folder named `storage`, then copy the contents of
`storage/app/public/` into it (not ideal, but works as a fallback).

---

## Step 10 — Cron job (optional but recommended)

cPanel → **Cron Jobs** → add (every minute):

```
* * * * * /usr/local/bin/php /home/USERNAME/dtex-erp/artisan schedule:run >> /dev/null 2>&1
```

This enables scheduled email reports and low-stock alerts.

---

## Go-live checklist

- [ ] HTTPS/SSL active — cPanel → **SSL/TLS Status** → AutoSSL
- [ ] `APP_DEBUG=false` in `.env`
- [ ] Can log in with your admin email
- [ ] Upload a company logo under **Settings → General**
- [ ] **Settings → Integrations** — connect SMS gateway (sms.net.bd or Twilio) and SMTP
- [ ] **Settings → Notifications** — enable order/delivery SMS and email
- [ ] First backup taken via **Settings → Backup & Restore**
- [ ] Cron job added for scheduled tasks

---

## Updating later (new code release)

```bash
# 1. Upload changed files (or git pull in Terminal)
# 2. Upload freshly-built public/build/ from your local machine
# 3. In Terminal:
cd ~/dtex-erp
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

If you get a 500 error after update:
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| Blank white page | Check `storage/logs/laravel.log`. Usually missing APP_KEY or wrong DB credentials. |
| 500 on every page | Run `php artisan config:clear` in Terminal, or delete `bootstrap/cache/*.php` via File Manager. |
| `/install` returns 404 | LiteSpeed WAF blocks URLs containing "install". Use **phpMyAdmin + dtex:create-admin** instead (Steps 7–8 above). |
| Images not showing | Run `php artisan storage:link` or create the `public/storage` symlink manually. |
| Email not sending | Set SMTP credentials in `.env` OR connect an SMTP gateway under Settings → Integrations. |
| "Class not found" error | Run `composer install --no-dev --optimize-autoloader` and re-upload `vendor/`. |
| Session expires too fast | Increase `SESSION_LIFETIME` in `.env` (default 120 minutes). |

---

## SMS & Email gateway setup (after going live)

1. Go to **Settings → Integrations → Email & SMS**
2. Click **+ Email (SMTP)** — enter your SMTP credentials (Gmail/Mailgun/Brevo etc.)
3. Click **+ SMS · sms.net.bd** — enter your API key and sender ID
4. Click **Test** on each — a live test message will be sent to the recipient in the input box
5. Go to **Settings → Notifications** — enable which events trigger SMS/email (new order, delivery, etc.)
6. View sent/failed messages at **Settings → Message Log**
