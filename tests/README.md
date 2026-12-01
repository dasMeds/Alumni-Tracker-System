# Automated & Manual Testing Guide

---

## 1. Running the Automated Test Suite

Ensure MySQL/MariaDB is running and `database/alumni_tracking.sql` has been imported, then run:

```bash
php tests/run_tests.php
```

*(If your PHP CLI binary requires explicit extension flags on Windows, run: `php -d extension_dir=ext -d extension=pdo_mysql -d extension=mbstring -d extension=zip tests/run_tests.php`.)*

### What `tests/run_tests.php` Verifies
1. **Unit Tests (`tests/Unit/ValidationAndSecurityTest.php`):**
   - 12-digit DepEd LRN validation, email validation, batch year bounds, K–12 exit category validation
   - Password hashing (`password_hash` / `password_verify`), password strength enforcement, CSRF token generation & constant-time verification
   - CSV & Excel `.xlsx` generation and parsing round-trip (`SpreadsheetHelper`)
   - Pure-PHP PDF 1.4 header/xref generation (`PdfExporter`)
2. **Integration Tests (`tests/Integration/DatabaseAndServicesTest.php`):**
   - Centralized MySQL connection to `jhs_shs_alumni_tracking`, presence of all 13 tables and `vw_exit_summary`
   - Batch importer validation (valid JHS & SHS rows, duplicate LRN detection, missing strand detection, invalid email detection) and transactional commit
   - Alumni authentication via LRN and via email, plus invalid credential rejection
   - Tracer survey submission across all 5 K–12 Exit categories (`Higher_Education`, `Employment`, `Entrepreneurship`, `Middle_Level_Skills`, `Unemployed`), version update trigger `trg_tracer_bu_history`, and duplicate submission policy lock
   - SHS Strand-Alignment math (verifying `Unemployed` / `JHS` `NULL` alignments are excluded from alignment denominators)
   - All 5 aggregate report builders (`overall`, `exits`, `batch`, `strand`, `annual`)
   - Full rollback/cleanup of temporary test fixtures so zero fake records remain in the database

---

## 2. Live HTTP Feature Verification (`tests/Feature/SinglePortHttpTest.php`)

With the single-port server running (`php -S 127.0.0.1:8000 -t public`), run:

```bash
php tests/Feature/SinglePortHttpTest.php
```

This tests live HTTP status codes, session cookies, CSRF enforcement on `POST`, role authorization redirects, public directory privacy, and static asset serving on one port.
