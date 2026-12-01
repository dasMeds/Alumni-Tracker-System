# System Architecture Specification

---

## 1. Single-Device, Single-Port Monolith

The **JHS Completer & SHS Graduate Alumni Tracking System** is architected intentionally as a lightweight, self-contained PHP monolith so any Philippine secondary school can deploy it on a single campus server or workstation without external cloud dependencies, Node.js servers, or microservices.

```text
Browser (Desktop / Tablet / Mobile)
        |
        | HTTP (Single Port: localhost:8000)
        v
public/index.php  (Front Controller & Security Headers)
        |
        +---> bootstrap/app.php (.env, PSR-4 Autoloader, Hardened Session)
        |
        +---> routes/web.php -> Router + Middleware (CSRF, Auth, Role)
        |
        +---> app/Controllers/*Controller.php
                |
                +---> app/Validators/*  (Input Validation)
                +---> app/Services/*    (Import, Tracer, Analytics, Reports, Audit)
                +---> app/Models/*      (PDO Prepared Queries)
                +---> resources/views/* (Escaped HTML/SVG/Print Views)
                        |
                        v
        config/database.php (Singleton PDO Connection)
                        |
                        v
        MySQL / MariaDB: jhs_shs_alumni_tracking
```

---

## 2. Separation of Responsibilities

1. **Document Root Isolation (`public/`):** Only `public/index.php` and static CSS/JS/image assets reside inside `public/`. `.env`, `app/`, `config/`, `database/`, and `storage/` are inaccessible directly via URL.
2. **Private File Streaming (`storage/`):** Uploaded profile avatars, temporary import rosters, error CSVs, and SQL backups live under `storage/` and are streamed only after controller authorization checks.
3. **Zero-CDN Offline Readiness:** All CSS layouts, multi-step wizard logic, interactive SVG charts, PDF 1.4 generation, and CSV/XLSX processing run locally without requiring external internet access.
