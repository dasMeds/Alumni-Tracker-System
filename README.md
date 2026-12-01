# JHS Completer & SHS Graduate Alumni Tracking System

A monolithic, single-port web application for Philippine secondary schools to manage, monitor, and track Junior High School (JHS) completers and Senior High School (SHS) graduates across the Department of Education (DepEd) **K–12 Four Exits** framework.

- **Project Name:** JHS Completer & SHS Graduate Alumni Tracking System
- **Purpose:** Centralized alumni registry, periodic graduate tracer portal, SHS strand-alignment analytics, opportunity bulletin board, and SGC/Division report generator
- **Technology Stack:** PHP 8.2+, MySQL 8.0+ / MariaDB 10.4+, HTML5, CSS3, Vanilla ES6 JavaScript, Interactive SVG/Canvas Charts, PDO
- **Project Status:** Active — Production-Ready Single-Device School Deployment

---

## 1. Project Overview

Public and private secondary schools in the Philippines are tasked with monitoring the post-graduation pathways of Grade 10 JHS completers and Grade 12 SHS graduates, yet many schools rely on fragmented spreadsheets and ad-hoc online forms.

This system provides a unified, self-hosted school portal operating on **one application port** backed by **one centralized MySQL database** (`jhs_shs_alumni_tracking`). It categorizes alumni by batch year, exit level, and SHS strand, collects structured annual graduate tracer responses, computes SHS strand-alignment metrics, publishes scholarships and job opportunities, and generates printable reports for School Governance Council (SGC) and Schools Division Office (SDO) submissions.

### Supported DepEd K–12 Tracer Outcome Categories

1. **Higher Education** (`Higher_Education`) — Graduates enrolled in colleges, universities, or post-secondary degree programs.
2. **Employment** (`Employment`) — Graduates working in local, national, or international public/private organizations.
3. **Entrepreneurship** (`Entrepreneurship`) — Graduates operating their own business, enterprise, or self-employed venture.
4. **Middle-Level Skills / TESDA** (`Middle_Level_Skills`) — Graduates pursuing technical-vocational training or National Certification (NC I–IV).
5. **Unemployed** (`Unemployed`) — Recorded fifth tracer category for graduates currently seeking work, preparing for further study, or temporarily out of the workforce.

---

## 2. Key Features

- **Role-Based Authentication & Access Control:** Dedicated interfaces and strict server-side middleware guards for Administrators, Guidance/Career Coordinators, and Alumni.
- **LRN & Email Login:** Alumni can sign in using either their 12-digit DepEd Learner Reference Number (LRN) or registered email address; staff sign in with their username or email.
- **Alumni Registry Management:** Manual creation, editing, verification, account activation/deactivation, archival, and directory visibility moderation.
- **Grade 10 & Grade 12 Batch Importer:** Multi-step CSV and XLSX roster import workflow featuring file preview, column mapping, field/LRN/email/batch validation, downloadable CSV error reports, duplicate protection, and import audit logs.
- **Adaptive K–12 Four Exits Tracer Survey:** Interactive 5-step JavaScript wizard that pre-populates verified graduate details, reveals category-specific questions dynamically, validates required inputs, supports versioned annual updates, and stores historical snapshots via database triggers.
- **K–12 Four Exits & Response Rate Analytics:** Real-time summary cards and interactive SVG/Canvas visualizations powered directly by MySQL and the `vw_exit_summary` aggregation view.
- **SHS Strand-Alignment Analytics:** Tracks whether SHS graduates pursue higher education, employment, business, or TESDA pathways aligned with their completed strand, properly excluding undetermined records from alignment denominators, with record drill-down tables.
- **Privacy-Aware Alumni Directory:** Searchable and paginated directory of approved alumni profiles with graduate-controlled visibility (`Public`, `Alumni_Only`, `Hidden`) and zero exposure of LRNs or sensitive credentials.
- **Scholarships, Job Openings, Reunions & Announcements:** Categorized opportunity and school bulletin portal with publication/expiration scheduling and automatic expiration labeling.
- **Internal Database Notifications:** In-app notification center alerting alumni to survey reminders and new opportunities, and notifying coordinators of tracer submissions and batch imports.
- **Printable SGC/Division Reports & Exports:** Six structured report types (Overall Alumni, K–12 Four Exits, Batch-Specific Tracer, SHS Strand, Annual Tracer, Individual Alumni Record) exportable to **PDF**, **CSV**, **Excel-compatible XLSX/XML**, and **Printer-Friendly HTML**.
- **Audit Logging & Database Backup/Restore:** Automatic tracking of security-sensitive actions plus administrative SQL backup export and restore utilities stored outside `public/`.

---

## 3. User Roles

| Role | DepEd School Equivalent | Core Capabilities |
| :--- | :--- | :--- |
| **Administrator** | School ICT Coordinator | Full system statistics; manual alumni CRUD; Grade 10/12 CSV & XLSX batch importer; user/coordinator management; password resets; academic batches & SHS strands setup; survey period configuration; directory moderation; audit logs; database backup & restore. |
| **Guidance / Career Coordinator** | SHS Career Advocate / Guidance Counselor | Response-rate and K–12 Four Exits monitoring; full tracer response browser and submission history; SHS strand-alignment analytics with drill-down; scholarships, job openings, reunions, and bulletin publishing; SGC/Division printable & downloadable reports. |
| **Alumnus / Graduate** | JHS Completer / SHS Graduate | LRN or email sign-in; personal dashboard with profile completion meter; contact/career profile updates and photo upload (LRN, batch year, and exit level remain protected); annual K–12 Four Exits tracer survey & history; privacy-controlled alumni directory; opportunities & announcements feed. |

---

## 4. Technology Stack

- **Backend:** PHP 8.2+ (strict typing, custom PSR-4 autoloader, front-controller router, MVC + Services architecture)
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (`InnoDB`, `utf8mb4_unicode_ci`, views, triggers, foreign keys)
- **Database Layer:** PHP `PDO` (`ext-pdo`, `ext-pdo_mysql`) with prepared statements and transactions
- **Frontend:** Semantic HTML5, Custom Responsive CSS3 Design System (DTech Navy `#000098` & Web Gold `#FFD700`), Vanilla ES6+ JavaScript
- **Visualizations:** Built-in interactive SVG & HTML5 Canvas chart engine (`public/assets/js/analytics.js`) — zero external internet or CDN dependency required
- **Document Exports:** Native PHP PDF 1.4 generator, RFC-4180 CSV exporter, and native OpenXML `.xlsx` / SpreadsheetML reader-writer
- **Version Control:** Git

---

## 5. System Architecture

The entire system runs on a **single machine**, listening on **one browser-facing port**, connected to **one centralized MySQL database**:

```text
             USER BROWSER
                  |
                  |
             ONE PORT
          localhost:8000
                  |
                  |
          PHP APPLICATION
         (public/index.php)
                  |
        ---------------------
        |         |         |
      Routes   Controllers  Views
        |         |         |
        ---------------------
                  |
               Services
                  |
               PHP PDO
         (config/database.php)
                  |
                  |
          ONE MYSQL DATABASE
                  |
                  |
       jhs_shs_alumni_tracking
```

- Every page, form submission, AJAX/JSON analytics filter, file download, and printable report is served from the single PHP origin (`http://localhost:8000`).
- No separate Node.js server, React dev server, microservice, or secondary database is used.
- `public/` is the sole web document root; configuration, application code, SQL schema, logs, private uploads, exports, and backups reside outside `public/`.

---

## 6. System Requirements

### Required Software
- **PHP:** 8.2 or newer (tested up to PHP 8.5)
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (e.g., XAMPP MySQL/MariaDB or standalone MySQL Server)
- **Required PHP Extensions:** `pdo`, `pdo_mysql`, `session`, `json`, `filter`, `hash`
- **Recommended PHP Extensions:** `mbstring`, `fileinfo`, `gd` (image validation), `zip` (native `.xlsx` reading/writing; automatic XML/CSV fallback is built in if `zip` is disabled)
- **Browser:** Any modern desktop or mobile browser (Chrome, Edge, Firefox, Safari)

### Optional Tools
- **Composer** (optional; a built-in PSR-4 autoloader is included in `bootstrap/app.php` so the application runs immediately without requiring Composer)
- **phpMyAdmin** or **MySQL Workbench** for graphical SQL import and inspection

---

## 7. Installation Instructions

### Step 1: Clone the Repository

```bash
git clone https://github.com/USERNAME/jhs-shs-alumni-tracking-system.git
cd jhs-shs-alumni-tracking-system
```

*(Replace `USERNAME/jhs-shs-alumni-tracking-system` with your actual GitHub repository path.)*

### Step 2: Configure Environment Variables

Copy `.env.example` to `.env`:

```bash
cp .env.example .env
```

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Edit `.env` with your local MySQL credentials. Never commit `.env` to Git.

### Step 3: Install PHP Dependencies (Optional)

The application has zero mandatory third-party Composer packages and includes a built-in PSR-4 autoloader. If you use Composer in your workflow, you may optionally generate its optimized classmap:

```bash
composer install --no-dev --optimize-autoloader
```

### Step 4: Create the Database (Single SQL File)

Start your local MySQL / MariaDB server and import `database/alumni_tracking.sql` in one step:

- **Via Command Line:**
  ```bash
  mysql -u root -p < database/alumni_tracking.sql
  ```
- **Via phpMyAdmin / MySQL Workbench:**
  Open the Import tab, select `database/alumni_tracking.sql`, and execute. It automatically creates the `jhs_shs_alumni_tracking` database, all tables, foreign keys, triggers, the `vw_exit_summary` view, default roles, DepEd SHS strands, academic batches, and baseline system settings.

### Step 5: Verify `.env` Database Keys

Ensure `.env` matches your MySQL server settings:

```env
APP_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jhs_shs_alumni_tracking
DB_USERNAME=root
DB_PASSWORD=
```

### Step 6: Initialize the First Administrator

No hardcoded production administrator password is stored in the repository. Initialize the first School ICT Administrator using **either** method:

1. **Web Setup Wizard:** Start the application and visit `http://localhost:8000/setup`. Fill in the school details and create the initial Administrator account (plus an optional Guidance/Career Coordinator account). Once completed, `/setup` permanently locks itself.
2. **CLI Setup Command:**
   ```bash
   php bin/setup-admin.php
   ```

### Step 7: Run the Application on One Port

From the project root:

```bash
php -S localhost:8000 -t public
```

*(Note: If your PHP CLI installation does not load a `php.ini` with `pdo_mysql` enabled by default, either uncomment `extension=pdo_mysql` in `php.ini` or run `php -d extension_dir=ext -d extension=pdo_mysql -S localhost:8000 -t public`.)*

Open `http://localhost:8000` in your browser.

---

## 8. Database Structure

All modules share the centralized `jhs_shs_alumni_tracking` schema defined in [database/alumni_tracking.sql](database/alumni_tracking.sql):

| Object | Type | Purpose |
| :--- | :--- | :--- |
| `alumni_profiles` | Table | Master registry of JHS completers and SHS graduates (LRN, full/split names, batch year, exit level, SHS strand, contact info, password hash, directory visibility, verification & account status). |
| `tracer_responses` | Table | Consolidated annual K–12 Four Exits survey responses per `(alumni_id, survey_year)` including category-specific education, employment, entrepreneurship, TESDA, and unemployment fields plus strand alignment (`1`, `0`, or `NULL`). |
| `tracer_response_history` | Table | Automatic versioned archive populated by trigger `trg_tracer_history_bu` whenever an alumnus updates an existing survey submission. |
| `alumni_opportunities` | Table | Scholarships, local job openings, and alumni reunion postings with publication/expiration dates and status management. |
| `users` | Table | Administrative (School ICT) and Guidance/Career Coordinator staff accounts, password hashes, lockouts, and login metadata. |
| `roles` | Table | Role definitions (`admin`, `coordinator`, `alumni`) and permission scopes. |
| `academic_batches` | Table | Managed graduation/completion batch years and school-year labels. |
| `shs_strands` | Table | Configured DepEd Senior High School tracks and strands (`STEM`, `ABM`, `HUMSS`, `GAS`, `TVL-ICT`, `TVL-HE`, `TVL-IA`, `TVL-AFA`, `ARTS-DESIGN`, `SPORTS`). |
| `announcements` | Table | School bulletins, announcements, and important alumni updates. |
| `audit_logs` | Table | Immutable trail of logins, imports, profile edits, status changes, settings updates, and exports. |
| `notifications` | Table | Internal notifications targeted to specific alumni or staff users. |
| `system_settings` | Table | School name, address, logo path, active survey year, submission window policy, retention rules, and setup state. |
| `import_logs` | Table | Batch importer execution history, record counts, and private error report references. |
| `vw_exit_summary` | View | Real-time SQL aggregation grouping active alumni tracer responses by `batch_year`, `exit_level`, `shs_strand`, `survey_year`, and `k12_exit` with graduate and strand-alignment counts. |

See [docs/DATABASE_STRUCTURE.md](docs/DATABASE_STRUCTURE.md) for complete column definitions and relationship details.

---

## 9. Project Directory Structure

```text
Alumni-Tracker-System/
├── app/
│   ├── Controllers/      # HTTP request handlers per module/role
│   ├── Helpers/          # Security, Validation, Response, PDF & Spreadsheet helpers
│   ├── Middleware/       # Auth, Role, and CSRF request guards
│   ├── Models/           # PDO data access models
│   ├── Services/         # Import, Tracer, Analytics, Report, Auth & Notification logic
│   └── Validators/       # Alumni & Tracer input validation rules
├── bin/
│   └── setup-admin.php   # Interactive CLI first-time administrator initializer
├── bootstrap/
│   └── app.php           # Environment loader, autoloader, session & error setup
├── config/
│   ├── app.php           # Application metadata & paths
│   ├── database.php      # Centralized singleton PDO connection
│   └── session.php       # Secure session cookie settings
├── database/
│   └── alumni_tracking.sql  # Single complete MySQL installation file
├── docs/                 # Installation, User, Admin, Database & Architecture guides
├── public/               # Sole web-accessible document root
│   ├── index.php         # Application front controller
│   ├── .htaccess         # Apache rewrite rules (optional XAMPP support)
│   └── assets/           # CSS, JavaScript, DTech logo & SVG placeholders
├── resources/
│   ├── templates/        # Sample import templates & printable report partials
│   └── views/            # Modular PHP view templates by role and feature
├── routes/
│   └── web.php           # Centralized HTTP route definitions
├── storage/              # Non-public uploads, imports, exports, backups, logs & cache
├── tests/                # Automated unit, integration & feature verification scripts
├── .env.example          # Safe environment configuration template
├── .gitattributes        # Cross-platform line-ending & binary rules
├── .gitignore            # Excludes secrets, uploads, exports, backups & logs
├── composer.json         # Project metadata & PSR-4 autoloading map
└── README.md             # Primary repository documentation
```

---

## 10. Git Workflow

Common commands for ongoing school maintenance:

```bash
git status
git switch -c feature/describe-feature
git add .
git commit -m "feat: describe your changes"
git pull origin main
git push origin main
```

### Branch Naming Conventions
- `main` — Stable, verified school release branch
- `develop` — Optional integration branch
- `feature/<topic>` — New functionality
- `fix/<topic>` — Bug fixes
- `docs/<topic>` — Documentation updates

### Commit Message Prefixes
- `feat:` new functionality
- `fix:` bug fixes
- `docs:` documentation updates
- `style:` UI or CSS refinements
- `refactor:` internal restructuring
- `test:` automated or manual test updates
- `chore:` configuration and maintenance

---

## 11. Security and Data Privacy

Designed in alignment with **Republic Act No. 10173 (Philippine Data Privacy Act of 2012)**:

- **Password Security:** Passwords hashed exclusively with `password_hash(..., PASSWORD_DEFAULT)` and verified via `password_verify()`.
- **SQL Injection Prevention:** 100% PDO prepared statements with bound parameters (`ATTR_EMULATE_PREPARES => false`).
- **CSRF Protection:** Per-session cryptographic CSRF tokens validated by `CsrfMiddleware` on every state-changing `POST` request.
- **XSS Prevention:** Strict output escaping helper `e()` applied across all rendered views and report templates.
- **Session Hardening:** `HttpOnly`, `SameSite=Lax`, strict mode, and `session_regenerate_id(true)` upon authentication and privilege changes.
- **Login Throttling:** Failed sign-in counter with temporary account lockout after configurable threshold (`MAX_LOGIN_ATTEMPTS`).
- **Role & Ownership Guards:** Alumni can read/update only their own `alumni_id` profile and tracer submissions; LRN, batch year, and verified exit level are locked against graduate tampering.
- **Secure File Uploads:** Profile photos and batch import files validate extension, MIME/image signature, and byte size, and are stored outside `public/` under `storage/app/` with randomized filenames.
- **Data Privacy Controls:** Explicit Data Privacy Notice & consent timestamping, graduate-controlled directory visibility, zero public exposure of LRNs, and `.gitignore` protection against committing `.env`, alumni spreadsheets, exports, or backups.

---

## 12. Testing

### Automated Verification Suite

With MySQL running and `.env` configured, execute the automated test runner:

```bash
php tests/run_tests.php
```

This verifies input validators, CSRF/security helpers, database schema & `vw_exit_summary` integrity, LRN/email authentication, CSV batch import validation & duplicate rejection, all five K–12 Four Exits tracer workflows, strand-alignment math, and PDF/CSV/XLSX report generation.

### Key Manual Test Scenarios
1. Complete `/setup` once and confirm subsequent visits to `/setup` redirect away.
2. Upload a CSV roster in **Admin -> Batch Importer**, inspect valid vs. invalid rows, download the error CSV, and commit valid records.
3. Sign in as an imported alumnus via **LRN**, update contact details, and submit a **K–12 Four Exits Tracer Survey** across different exit categories.
4. Sign in as a **Guidance/Career Coordinator**, filter analytics by batch and strand, inspect drill-down records, post a scholarship, and print/export an SGC Tracer Report.

See [tests/README.md](tests/README.md) for detailed test documentation.

---

## 13. Backup and Recovery

- **Create a Backup:** Sign in as Administrator -> **System Settings & Backups** -> **Generate SQL Backup** (saved privately in `storage/backups/` with restricted download access), or run:
  ```bash
  mysqldump -u root -p --routines --triggers jhs_shs_alumni_tracking > storage/backups/backup_YYYYMMDD.sql
  ```
- **Storage Security:** Keep all `.sql` backups strictly outside `public/` on encrypted or access-restricted school storage. **Never commit database backups to Git.**
- **Restore Procedure:** Use the Admin Restore utility for verified backup files or run:
  ```bash
  mysql -u root -p jhs_shs_alumni_tracking < storage/backups/backup_YYYYMMDD.sql
  ```

---

## 14. Troubleshooting

| Issue | Resolution |
| :--- | :--- |
| **Database connection failed (`SQLSTATE[HY000] [2002]`)** | Confirm MySQL / MariaDB is running on `DB_HOST`:`DB_PORT` and that `jhs_shs_alumni_tracking` has been imported from `database/alumni_tracking.sql`. |
| **Missing `pdo_mysql` driver (`could not find driver`)** | Enable `extension=pdo_mysql` in your active `php.ini` (check `php --ini`), or launch with `php -d extension_dir=ext -d extension=pdo_mysql -S localhost:8000 -t public`. |
| **Port `8000` already in use** | Stop the existing process on port `8000` or pick another single port (e.g., `php -S localhost:8080 -t public`) and update `APP_URL` in `.env`. |
| **Database import error** | Ensure you are running MySQL 8.0+ or MariaDB 10.4+ and importing `database/alumni_tracking.sql` directly from the root SQL context. |
| **Missing `.env` configuration** | Copy `.env.example` to `.env` and verify `DB_DATABASE=jhs_shs_alumni_tracking`. |
| **File upload / storage permission denied** | Ensure the OS user running PHP has read/write permissions on `storage/app/uploads`, `storage/app/imports`, `storage/exports`, `storage/backups`, and `storage/logs`. |
| **CSS/JS/Logo assets returning 404** | Always pass `-t public` when starting PHP's built-in server: `php -S localhost:8000 -t public`. |
| **Invalid login or locked account** | Verify LRN/email spelling, wait out the `LOCKOUT_MINUTES` window if locked after repeated failed attempts, or ask the School ICT Administrator to reset the password. |

---

## 15. Contributing and Maintenance

1. Create a descriptive branch from `main` (`git switch -c feature/your-feature`).
2. Keep all database changes backward-compatible and consolidated inside `database/alumni_tracking.sql`.
3. Follow PSR-4 namespaces under `app/` and escape all view output with `e()`.
4. Run `php tests/run_tests.php` and verify `git status` + `git check-ignore .env` before committing.
5. Update relevant documentation in `README.md` and `docs/`.

---

## 16. Documentation Index

- [Installation Guide](docs/INSTALLATION.md)
- [User Guide (Alumni & Coordinator)](docs/USER_GUIDE.md)
- [Administrator Guide (School ICT)](docs/ADMIN_GUIDE.md)
- [Database Structure Reference](docs/DATABASE_STRUCTURE.md)
- [System Architecture Specification](docs/SYSTEM_ARCHITECTURE.md)
- [Testing Guide](tests/README.md)

---

## 17. License and Acknowledgment

Project license to be designated by the deploying institution / repository owner prior to public distribution. Built in support of school-level graduate tracer monitoring aligned with the Department of Education K–12 curriculum exits framework.
