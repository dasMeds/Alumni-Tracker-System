# Database Structure Reference

- **Centralized Database Name:** `jhs_shs_alumni_tracking`
- **Engine & Collation:** `InnoDB`, `utf8mb4_unicode_ci`
- **Single Installation Script:** [database/alumni_tracking.sql](../database/alumni_tracking.sql)

---

## 1. Entity-Relationship Overview

```mermaid
erDiagram
    roles ||--o{ users : "assigns"
    users ||--o{ alumni_opportunities : "posts"
    users ||--o{ announcements : "authors"
    users ||--o{ import_logs : "executes"
    alumni_profiles ||--o{ tracer_responses : "submits"
    tracer_responses ||--o{ tracer_response_history : "archives"
```

---

## 2. Core PRD Tables

### 2.1 `alumni_profiles`
Stores JHS completers and SHS graduates.
- **Primary Key:** `alumni_id` (`INT UNSIGNED AUTO_INCREMENT`)
- **Unique Constraints:** `uq_alumni_lrn (lrn)`, `uq_alumni_email (email)`
- **Mandatory PRD Columns:** `alumni_id`, `lrn`, `full_name`, `batch_year`, `exit_level` (`JHS_Completer`, `SHS_Graduate`), `shs_strand`, `email`, `contact_no`, `password_hash`
- **Extended Columns:** `first_name`, `middle_name`, `last_name`, `suffix`, `gender`, `birth_date`, `current_address`, `current_occupation_or_school`, `public_bio`, `profile_photo`, `must_change_password`, `password_reset_requested`, `account_status`, `is_verified`, `email_verified_at`, `directory_visibility`, `directory_approved`, `privacy_consent_at`, `profile_completed`, `failed_login_attempts`, `locked_until`, `last_login`, `created_at`, `updated_at`

### 2.2 `tracer_responses`
Stores consolidated annual K–12 Four Exits responses per graduate per survey year.
- **Primary Key:** `tracer_id` (`INT UNSIGNED AUTO_INCREMENT`)
- **Foreign Key:** `alumni_id` -> `alumni_profiles(alumni_id)` (`ON DELETE CASCADE`)
- **Unique Constraint:** `uq_tracer_alumni_year (alumni_id, survey_year)`
- **Mandatory PRD Columns:** `tracer_id`, `alumni_id`, `survey_year`, `k12_exit` (`Higher_Education`, `Employment`, `Entrepreneurship`, `Middle_Level_Skills`, `Unemployed`), `institution_or_company`, `course_or_job_title`, `is_strand_aligned` (`1`, `0`, or `NULL`), `updated_at`
- **Pathway-Specific Columns:** `college_or_university`, `degree_or_program`, `year_level`, `institution_address`, `alignment_explanation`, `employment_status`, `employment_type`, `industry`, `work_location`, `additional_details`, `business_name`, `business_type`, `business_industry`, `business_location`, `year_established`, `tesda_qualification`, `training_institution`, `certification_status`, `training_completion_year`, `is_seeking_employment`, `plan_continue_study`, `plan_start_business`, `unemployment_reason`, `version_no`, `survey_status`, `submitted_at`, `created_at`

### 2.3 `alumni_opportunities`
Stores scholarships, local job openings, and batch reunion notices.
- **Primary Key:** `opp_id` (`INT UNSIGNED AUTO_INCREMENT`)
- **Foreign Key:** `posted_by` -> `users(user_id)` (`ON DELETE SET NULL`)
- **Mandatory PRD Columns:** `opp_id`, `title`, `category` (`Scholarship`, `Job_Opening`, `Reunion`), `description`, `posted_by`, `created_at`
- **Extended Columns:** `organization`, `location`, `application_link`, `contact_information`, `target_strand`, `publication_date`, `expiration_date`, `status`, `updated_at`

---

## 3. Supporting Tables

- **`roles`** — System role catalog (`admin`, `coordinator`, `alumni`).
- **`users`** — School ICT Administrators and Guidance/Career Coordinators.
- **`academic_batches`** — Managed batch years (`batch_year`, `academic_year`, `status`).
- **`shs_strands`** — Configured DepEd SHS tracks and strands (`STEM`, `ABM`, `HUMSS`, `GAS`, `TVL-ICT`, `TVL-HE`, `TVL-IA`, `TVL-AFA`, `ARTS-DESIGN`, `SPORTS`).
- **`tracer_response_history`** — Automatic version history populated before updates to `tracer_responses`.
- **`announcements`** — School bulletins and important alumni updates.
- **`notifications`** — Internal database notifications for alumni and staff.
- **`audit_logs`** — Security and administrative activity trail.
- **`system_settings`** — School identity, active survey year, privacy/retention rules, and report signatories.
- **`import_logs`** — Batch importer execution summaries and error report references.

---

## 4. Database Triggers & Aggregation View

- **`trg_alumni_bi_fullname` / `trg_alumni_bu_fullname`:** Keeps `alumni_profiles.full_name` synchronized when split name fields are inserted or updated.
- **`trg_tracer_bu_history`:** Archives the prior version of a `tracer_responses` record into `tracer_response_history` whenever a graduate updates their response.
- **`vw_exit_summary`:** Real-time aggregation view grouping active alumni tracer responses by `batch_year`, `exit_level`, `shs_strand`, `survey_year`, and `k12_exit`, exposing `graduate_count`, `aligned_count`, `not_aligned_count`, and `alignment_determined_count`.
