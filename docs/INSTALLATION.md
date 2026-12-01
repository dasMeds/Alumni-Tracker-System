# Installation Guide

This guide covers installing and running the **JHS Completer & SHS Graduate Alumni Tracking System** on a single school computer or server.

---

## 1. Prerequisites

- **Operating System:** Windows 10/11, Ubuntu/Debian Linux, or macOS
- **PHP:** Version 8.2 or newer (CLI & built-in server or Apache/XAMPP)
- **Database:** MySQL 8.0+ or MariaDB 10.4+
- **Required PHP Extensions:** `pdo`, `pdo_mysql`, `json`, `session`, `filter`, `hash`
- **Recommended PHP Extensions:** `mbstring`, `fileinfo`, `gd`, `zip` (used for native `.xlsx` reading/writing; automatic CSV/XML fallback is included)

---

## 2. Step-by-Step Setup

### 2.1 Obtain the Source Code

```bash
git clone https://github.com/USERNAME/jhs-shs-alumni-tracking-system.git
cd jhs-shs-alumni-tracking-system
```

### 2.2 Create `.env`

Copy `.env.example` to `.env`:

```bash
cp .env.example .env
```

Update database credentials in `.env`:

```env
APP_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jhs_shs_alumni_tracking
DB_USERNAME=root
DB_PASSWORD=
```

### 2.3 Import the Single SQL Installation File

Ensure MySQL / MariaDB is running, then import `database/alumni_tracking.sql`:

- **Command Line:**
  ```bash
  mysql -u root -p < database/alumni_tracking.sql
  ```
- **phpMyAdmin:**
  Open `http://localhost/phpmyadmin` -> **Import** -> Choose `database/alumni_tracking.sql` -> **Import**.

This single SQL script creates `jhs_shs_alumni_tracking`, all 13 relational tables, foreign keys, triggers, the `vw_exit_summary` view, roles, DepEd SHS strands, academic batches, and default school settings.

### 2.4 Start the Single-Port Application Server

From the repository root:

```bash
php -S localhost:8000 -t public
```

> **Windows / Custom PHP CLI Tip:** If `php --ini` shows `Loaded Configuration File: (none)`, copy `php.ini-development` to `php.ini` in your PHP folder and uncomment `extension_dir = "ext"` and `extension=pdo_mysql`, or launch directly with:
> ```powershell
> php -d extension_dir=ext -d extension=pdo_mysql -d extension=mbstring -d extension=zip -S localhost:8000 -t public
> ```

### 2.5 Complete Secure First-Time Administrator Setup

Open `http://localhost:8000/setup` in your browser (or run `php bin/setup-admin.php`).

1. Enter your official School Name, Schools Division Office, and School Address.
2. Create the initial **School ICT Administrator** account.
3. Optionally create the initial **Guidance / Career Coordinator** account.
4. Click **Initialize System & Lock Setup**.

Once an administrator exists, `/setup` is permanently disabled.
