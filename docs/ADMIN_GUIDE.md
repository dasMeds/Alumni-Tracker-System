# Administrator Guide — School ICT Coordinator

---

## 1. Alumni Registry Management (`/admin/alumni`)

- **Manual Registration:** Click **+ Register Graduate** to add an individual Grade 10 completer or Grade 12 graduate.
- **Account Lifecycle:** Open any graduate record to **Deactivate**, **Reactivate**, or **Archive** the account without breaking historical foreign keys.
- **Directory Moderation:** Toggle **Approve Directory** / **Hide from Directory** to moderate public profile listings.
- **Password Recovery Assistance:** Filter the registry by `Reset Requested` or open a graduate's profile to issue a temporary password.

---

## 2. Grade 10 & Grade 12 Batch Importer (`/admin/import`)

1. Download the official **CSV Template** or **Excel (.xlsx) Template**.
2. Populate graduate records (`lrn`, `last_name`, `first_name`, `middle_name`, `suffix`, `batch_year`, `exit_level`, `shs_strand`, `email`, `contact_no`, `gender`, `current_address`).
3. Upload the `.csv` or `.xlsx` file.
4. Verify or adjust the **Column Mapping** dropdowns and click **Re-Validate Mapped Columns** if needed.
5. Inspect **Valid Records** and **Invalid / Duplicate Records** in separate tabs:
   - Duplicate 12-digit LRNs (whether already in MySQL or repeated inside the spreadsheet) are automatically blocked.
   - Download the **Error Report CSV** to share row-by-row corrections with class advisers or the registrar.
6. Click **Confirm & Import Valid Records** to insert all clean rows inside an atomic database transaction.

---

## 3. Staff Accounts, Batches & SHS Strands

- **Staff Accounts (`/admin/users`):** Create and manage Administrator and Guidance/Career Coordinator accounts, update roles, or reset staff passwords.
- **Batches & Strands (`/admin/academics`):** Add upcoming graduation batch years and configure DepEd Senior High School tracks and strands.

---

## 4. System Configuration, Privacy & Backups (`/admin/settings`)

- Configure school name, DepEd School ID, Division, Region, active tracer survey year, submission window dates, RA 10173 retention period, and official report signatories (*Prepared by*, *Reviewed by*, *Approved by*).
- Click **Generate SQL Backup Now** to store a timestamped `.sql` dump inside `storage/backups/` (outside `public/` and ignored by Git).
- Use **Restore Selected Backup** only when recovering from verified administrative snapshots.

---

## 5. Security Audit Logs (`/admin/audit-logs`)

Review chronological audit entries covering authentication events, failed sign-ins, batch imports, profile edits, report exports, and backup operations.
