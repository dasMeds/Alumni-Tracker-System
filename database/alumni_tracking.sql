-- ============================================================================
-- JHS COMPLETER & SHS GRADUATE ALUMNI TRACKING SYSTEM
-- Primary Centralized MySQL / MariaDB Installation File
-- Database: jhs_shs_alumni_tracking
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `jhs_shs_alumni_tracking`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `jhs_shs_alumni_tracking`;

-- ----------------------------------------------------------------------------
-- 1. roles
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_slug` VARCHAR(40) NOT NULL,
  `role_name` VARCHAR(100) NOT NULL,
  `deped_equivalent` VARCHAR(120) DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_roles_slug` (`role_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. users (Administrators / School ICT & Guidance / Career Coordinators)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` TINYINT UNSIGNED NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `full_name` VARCHAR(160) NOT NULL,
  `designation` VARCHAR(120) DEFAULT NULL,
  `contact_no` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `account_status` ENUM('Active', 'Inactive', 'Locked') NOT NULL DEFAULT 'Active',
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`account_status`),
  CONSTRAINT `fk_users_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. academic_batches
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `academic_batches` (
  `batch_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `batch_year` SMALLINT UNSIGNED NOT NULL,
  `academic_year` VARCHAR(25) NOT NULL,
  `description` VARCHAR(200) DEFAULT NULL,
  `status` ENUM('Active', 'Archived') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`batch_id`),
  UNIQUE KEY `uq_academic_batches_year` (`batch_year`),
  KEY `idx_academic_batches_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. shs_strands
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shs_strands` (
  `strand_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `strand_code` VARCHAR(30) NOT NULL,
  `strand_name` VARCHAR(160) NOT NULL,
  `track` VARCHAR(80) NOT NULL DEFAULT 'Academic',
  `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`strand_id`),
  UNIQUE KEY `uq_shs_strands_code` (`strand_code`),
  KEY `idx_shs_strands_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. alumni_profiles (MANDATORY PRD TABLE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alumni_profiles` (
  `alumni_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lrn` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(200) NOT NULL,
  `first_name` VARCHAR(80) NOT NULL DEFAULT '',
  `middle_name` VARCHAR(80) DEFAULT NULL,
  `last_name` VARCHAR(80) NOT NULL DEFAULT '',
  `suffix` VARCHAR(20) DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Prefer_Not_To_Say') DEFAULT NULL,
  `birth_date` DATE DEFAULT NULL,
  `batch_year` SMALLINT UNSIGNED NOT NULL,
  `exit_level` ENUM('JHS_Completer', 'SHS_Graduate') NOT NULL,
  `shs_strand` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `contact_no` VARCHAR(30) DEFAULT NULL,
  `current_address` TEXT DEFAULT NULL,
  `current_occupation_or_school` VARCHAR(200) DEFAULT NULL,
  `public_bio` VARCHAR(500) DEFAULT NULL,
  `profile_photo` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  `password_reset_requested` TINYINT(1) NOT NULL DEFAULT 0,
  `password_reset_requested_at` DATETIME DEFAULT NULL,
  `password_reset_note` VARCHAR(255) DEFAULT NULL,
  `account_status` ENUM('Active', 'Inactive', 'Archived') NOT NULL DEFAULT 'Active',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified_at` DATETIME DEFAULT NULL,
  `directory_visibility` ENUM('Public', 'Alumni_Only', 'Hidden') NOT NULL DEFAULT 'Alumni_Only',
  `directory_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `privacy_consent_at` DATETIME DEFAULT NULL,
  `profile_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`alumni_id`),
  UNIQUE KEY `uq_alumni_lrn` (`lrn`),
  UNIQUE KEY `uq_alumni_email` (`email`),
  KEY `idx_alumni_batch_year` (`batch_year`),
  KEY `idx_alumni_exit_level` (`exit_level`),
  KEY `idx_alumni_shs_strand` (`shs_strand`),
  KEY `idx_alumni_status_visibility` (`account_status`, `directory_visibility`, `directory_approved`),
  KEY `idx_alumni_full_name` (`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. tracer_responses (MANDATORY PRD TABLE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tracer_responses` (
  `tracer_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alumni_id` INT UNSIGNED NOT NULL,
  `survey_year` SMALLINT UNSIGNED NOT NULL,
  `k12_exit` ENUM('Higher_Education', 'Employment', 'Entrepreneurship', 'Middle_Level_Skills', 'Unemployed') NOT NULL,
  `institution_or_company` VARCHAR(200) DEFAULT NULL,
  `course_or_job_title` VARCHAR(200) DEFAULT NULL,
  `is_strand_aligned` TINYINT(1) DEFAULT NULL,
  `college_or_university` VARCHAR(200) DEFAULT NULL,
  `degree_or_program` VARCHAR(200) DEFAULT NULL,
  `year_level` VARCHAR(50) DEFAULT NULL,
  `institution_address` VARCHAR(255) DEFAULT NULL,
  `alignment_explanation` TEXT DEFAULT NULL,
  `employment_status` VARCHAR(80) DEFAULT NULL,
  `employment_type` VARCHAR(80) DEFAULT NULL,
  `industry` VARCHAR(120) DEFAULT NULL,
  `work_location` VARCHAR(200) DEFAULT NULL,
  `additional_details` TEXT DEFAULT NULL,
  `business_name` VARCHAR(200) DEFAULT NULL,
  `business_type` VARCHAR(120) DEFAULT NULL,
  `business_industry` VARCHAR(120) DEFAULT NULL,
  `business_location` VARCHAR(200) DEFAULT NULL,
  `year_established` SMALLINT UNSIGNED DEFAULT NULL,
  `tesda_qualification` VARCHAR(200) DEFAULT NULL,
  `training_institution` VARCHAR(200) DEFAULT NULL,
  `certification_status` VARCHAR(80) DEFAULT NULL,
  `training_completion_year` SMALLINT UNSIGNED DEFAULT NULL,
  `is_seeking_employment` TINYINT(1) DEFAULT NULL,
  `plan_continue_study` TINYINT(1) DEFAULT NULL,
  `plan_start_business` TINYINT(1) DEFAULT NULL,
  `unemployment_reason` TEXT DEFAULT NULL,
  `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
  `survey_status` ENUM('Submitted', 'Updated') NOT NULL DEFAULT 'Submitted',
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`tracer_id`),
  UNIQUE KEY `uq_tracer_alumni_year` (`alumni_id`, `survey_year`),
  KEY `idx_tracer_survey_year` (`survey_year`),
  KEY `idx_tracer_k12_exit` (`k12_exit`),
  KEY `idx_tracer_strand_aligned` (`is_strand_aligned`),
  CONSTRAINT `fk_tracer_alumni`
    FOREIGN KEY (`alumni_id`) REFERENCES `alumni_profiles` (`alumni_id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. tracer_response_history (Versioned Audit Trail for Tracer Updates)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tracer_response_history` (
  `history_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tracer_id` INT UNSIGNED NOT NULL,
  `alumni_id` INT UNSIGNED NOT NULL,
  `survey_year` SMALLINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `k12_exit` VARCHAR(40) NOT NULL,
  `institution_or_company` VARCHAR(200) DEFAULT NULL,
  `course_or_job_title` VARCHAR(200) DEFAULT NULL,
  `is_strand_aligned` TINYINT(1) DEFAULT NULL,
  `previous_submitted_at` DATETIME DEFAULT NULL,
  `archived_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `idx_tracer_history_alumni` (`alumni_id`, `survey_year`),
  KEY `idx_tracer_history_tracer` (`tracer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. alumni_opportunities (MANDATORY PRD TABLE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alumni_opportunities` (
  `opp_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `category` ENUM('Scholarship', 'Job_Opening', 'Reunion') NOT NULL,
  `description` TEXT NOT NULL,
  `organization` VARCHAR(200) DEFAULT NULL,
  `location` VARCHAR(200) DEFAULT NULL,
  `application_link` VARCHAR(500) DEFAULT NULL,
  `contact_information` VARCHAR(255) DEFAULT NULL,
  `target_strand` VARCHAR(30) DEFAULT NULL,
  `publication_date` DATE NOT NULL,
  `expiration_date` DATE DEFAULT NULL,
  `status` ENUM('Published', 'Draft', 'Archived', 'Expired') NOT NULL DEFAULT 'Published',
  `posted_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`opp_id`),
  KEY `idx_opp_category_status` (`category`, `status`),
  KEY `idx_opp_dates` (`publication_date`, `expiration_date`),
  KEY `idx_opp_posted_by` (`posted_by`),
  CONSTRAINT `fk_opp_posted_by`
    FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. announcements (School Bulletins & Important Alumni Updates)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `category` ENUM('School_Announcement', 'Important_Update', 'Bulletin') NOT NULL DEFAULT 'School_Announcement',
  `content` TEXT NOT NULL,
  `organization` VARCHAR(200) DEFAULT NULL,
  `location` VARCHAR(200) DEFAULT NULL,
  `application_link` VARCHAR(500) DEFAULT NULL,
  `contact_information` VARCHAR(255) DEFAULT NULL,
  `audience` ENUM('All', 'JHS_Completer', 'SHS_Graduate') NOT NULL DEFAULT 'All',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `publication_status` ENUM('Published', 'Draft', 'Archived', 'Expired') NOT NULL DEFAULT 'Published',
  `publication_date` DATE NOT NULL,
  `expiration_date` DATE DEFAULT NULL,
  `author_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_announcements_status_date` (`publication_status`, `publication_date`),
  KEY `idx_announcements_author` (`author_id`),
  CONSTRAINT `fk_announcements_author`
    FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. notifications
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_type` ENUM('alumni', 'user') NOT NULL,
  `recipient_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(50) NOT NULL DEFAULT 'general',
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `action_url` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_recipient` (`recipient_type`, `recipient_id`, `is_read`),
  KEY `idx_notifications_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. audit_logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `audit_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_type` ENUM('user', 'alumni', 'system') NOT NULL DEFAULT 'system',
  `actor_id` INT UNSIGNED DEFAULT NULL,
  `actor_name` VARCHAR(160) DEFAULT NULL,
  `action_type` VARCHAR(80) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `affected_record` VARCHAR(120) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`audit_id`),
  KEY `idx_audit_actor` (`actor_type`, `actor_id`),
  KEY `idx_audit_action` (`action_type`, `module`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. system_settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `uq_system_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. import_logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `import_logs` (
  `import_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uploaded_filename` VARCHAR(255) NOT NULL,
  `imported_by` INT UNSIGNED DEFAULT NULL,
  `total_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `successful_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `failed_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `duplicate_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `error_report_file` VARCHAR(255) DEFAULT NULL,
  `summary_notes` TEXT DEFAULT NULL,
  `imported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`import_id`),
  KEY `idx_import_logs_user` (`imported_by`),
  KEY `idx_import_logs_date` (`imported_at`),
  CONSTRAINT `fk_import_logs_user`
    FOREIGN KEY (`imported_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TRIGGERS (Single-statement syntax for universal SQL client compatibility)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS `trg_alumni_bi_fullname`;
CREATE TRIGGER `trg_alumni_bi_fullname`
BEFORE INSERT ON `alumni_profiles`
FOR EACH ROW
SET NEW.`full_name` = IF(
  TRIM(COALESCE(NEW.`full_name`, '')) = '',
  TRIM(CONCAT_WS(' ',
    NULLIF(TRIM(NEW.`first_name`), ''),
    NULLIF(TRIM(NEW.`middle_name`), ''),
    NULLIF(TRIM(NEW.`last_name`), ''),
    NULLIF(TRIM(NEW.`suffix`), '')
  )),
  TRIM(NEW.`full_name`)
);

DROP TRIGGER IF EXISTS `trg_alumni_bu_fullname`;
CREATE TRIGGER `trg_alumni_bu_fullname`
BEFORE UPDATE ON `alumni_profiles`
FOR EACH ROW
SET NEW.`full_name` = IF(
  TRIM(COALESCE(NEW.`full_name`, '')) = '',
  TRIM(CONCAT_WS(' ',
    NULLIF(TRIM(NEW.`first_name`), ''),
    NULLIF(TRIM(NEW.`middle_name`), ''),
    NULLIF(TRIM(NEW.`last_name`), ''),
    NULLIF(TRIM(NEW.`suffix`), '')
  )),
  TRIM(NEW.`full_name`)
);

DROP TRIGGER IF EXISTS `trg_tracer_bu_history`;
CREATE TRIGGER `trg_tracer_bu_history`
BEFORE UPDATE ON `tracer_responses`
FOR EACH ROW
INSERT INTO `tracer_response_history` (
  `tracer_id`,
  `alumni_id`,
  `survey_year`,
  `version_no`,
  `k12_exit`,
  `institution_or_company`,
  `course_or_job_title`,
  `is_strand_aligned`,
  `previous_submitted_at`
) VALUES (
  OLD.`tracer_id`,
  OLD.`alumni_id`,
  OLD.`survey_year`,
  OLD.`version_no`,
  OLD.`k12_exit`,
  OLD.`institution_or_company`,
  OLD.`course_or_job_title`,
  OLD.`is_strand_aligned`,
  OLD.`updated_at`
);

-- ----------------------------------------------------------------------------
-- MANDATORY DATABASE VIEW: vw_exit_summary
-- Groups active graduate tracer outcomes by batch_year, shs_strand, and k12_exit
-- while retaining survey_year and exit_level for filtered SGC/Division analytics.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `vw_exit_summary` AS
SELECT
  ap.`batch_year` AS `batch_year`,
  ap.`exit_level` AS `exit_level`,
  COALESCE(NULLIF(TRIM(ap.`shs_strand`), ''), 'JHS_Completer') AS `shs_strand`,
  tr.`survey_year` AS `survey_year`,
  tr.`k12_exit` AS `k12_exit`,
  COUNT(DISTINCT tr.`alumni_id`) AS `graduate_count`,
  SUM(CASE WHEN tr.`is_strand_aligned` = 1 THEN 1 ELSE 0 END) AS `aligned_count`,
  SUM(CASE WHEN tr.`is_strand_aligned` = 0 THEN 1 ELSE 0 END) AS `not_aligned_count`,
  SUM(CASE WHEN tr.`is_strand_aligned` IS NOT NULL THEN 1 ELSE 0 END) AS `alignment_determined_count`
FROM `tracer_responses` tr
INNER JOIN `alumni_profiles` ap ON ap.`alumni_id` = tr.`alumni_id`
WHERE ap.`account_status` = 'Active'
GROUP BY
  ap.`batch_year`,
  ap.`exit_level`,
  COALESCE(NULLIF(TRIM(ap.`shs_strand`), ''), 'JHS_Completer'),
  tr.`survey_year`,
  tr.`k12_exit`;

-- ----------------------------------------------------------------------------
-- INITIAL SEED DATA: Roles, DepEd SHS Strands, Academic Batches, System Settings
-- (No hardcoded production admin passwords or mock alumni records)
-- ----------------------------------------------------------------------------
INSERT INTO `roles` (`role_id`, `role_slug`, `role_name`, `deped_equivalent`, `description`) VALUES
  (1, 'admin', 'Administrator', 'School ICT Coordinator', 'Full administrative control over alumni registry, batch imports, accounts, settings, and backups.'),
  (2, 'coordinator', 'Guidance / Career Coordinator', 'SHS Career Advocate / Guidance', 'Monitors graduate tracer survey participation, strand alignment, opportunities, and SGC/Division reports.'),
  (3, 'alumni', 'Alumnus / Graduate', 'JHS Completer / SHS Graduate', 'Updates personal profile, submits annual K-12 Four Exits tracer survey, and browses directory and opportunities.')
ON DUPLICATE KEY UPDATE
  `role_name` = VALUES(`role_name`),
  `deped_equivalent` = VALUES(`deped_equivalent`),
  `description` = VALUES(`description`);

INSERT INTO `shs_strands` (`strand_code`, `strand_name`, `track`, `description`, `is_active`) VALUES
  ('STEM', 'Science, Technology, Engineering, and Mathematics', 'Academic', 'Prepares students for science, engineering, healthcare, computing, and mathematics pathways.', 1),
  ('ABM', 'Accountancy, Business, and Management', 'Academic', 'Focuses on financial management, corporate operations, entrepreneurship, and accounting.', 1),
  ('HUMSS', 'Humanities and Social Sciences', 'Academic', 'Prepares learners for education, social sciences, journalism, communication, and public service.', 1),
  ('GAS', 'General Academic Strand', 'Academic', 'Multidisciplinary academic strand offering electives across humanities, business, and sciences.', 1),
  ('TVL-ICT', 'Technical-Vocational-Livelihood: Information and Communications Technology', 'TVL', 'Covers computer systems servicing, programming, networking, digital animation, and contact center services.', 1),
  ('TVL-HE', 'Technical-Vocational-Livelihood: Home Economics', 'TVL', 'Covers culinary arts, bread and pastry, tourism, caregiving, and hospitality services.', 1),
  ('TVL-IA', 'Technical-Vocational-Livelihood: Industrial Arts', 'TVL', 'Covers electrical installation, automotive servicing, shielded metal arc welding, and construction.', 1),
  ('TVL-AFA', 'Technical-Vocational-Livelihood: Agri-Fishery Arts', 'TVL', 'Covers agricultural crop production, animal production, aquaculture, and food processing.', 1),
  ('ARTS-DESIGN', 'Arts and Design Track', 'Arts and Design', 'Prepares students for creative industries, performing arts, visual media, and industrial design.', 1),
  ('SPORTS', 'Sports Track', 'Sports', 'Focuses on physical education, coaching, fitness leadership, and athletic officiating.', 1)
ON DUPLICATE KEY UPDATE
  `strand_name` = VALUES(`strand_name`),
  `track` = VALUES(`track`);

INSERT INTO `academic_batches` (`batch_year`, `academic_year`, `description`, `status`) VALUES
  (2022, 'SY 2021-2022', 'Class of 2022 JHS Completers & SHS Graduates', 'Active'),
  (2023, 'SY 2022-2023', 'Class of 2023 JHS Completers & SHS Graduates', 'Active'),
  (2024, 'SY 2023-2024', 'Class of 2024 JHS Completers & SHS Graduates', 'Active'),
  (2025, 'SY 2024-2025', 'Class of 2025 JHS Completers & SHS Graduates', 'Active'),
  (2026, 'SY 2025-2026', 'Class of 2026 JHS Completers & SHS Graduates', 'Active')
ON DUPLICATE KEY UPDATE
  `academic_year` = VALUES(`academic_year`);

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
  ('school_name', 'DTech Integrated Secondary School', 'school'),
  ('school_id', '301001', 'school'),
  ('school_division', 'Schools Division Office', 'school'),
  ('school_region', 'Region IV-A (CALABARZON)', 'school'),
  ('school_address', 'Philippines', 'school'),
  ('school_logo', '/assets/images/logo.png', 'school'),
  ('school_contact_email', 'guidance.alumni@school.edu.ph', 'school'),
  ('active_survey_year', '2026', 'survey'),
  ('survey_open', '1', 'survey'),
  ('survey_start_date', '2026-01-01', 'survey'),
  ('survey_end_date', '2027-03-31', 'survey'),
  ('allow_same_year_survey_update', '1', 'survey'),
  ('default_directory_visibility', 'Alumni_Only', 'privacy'),
  ('public_directory_enabled', '1', 'privacy'),
  ('retention_years', '10', 'privacy'),
  ('privacy_notice_text', 'In compliance with Republic Act No. 10173 (Data Privacy Act of 2012), personal and career data collected in this portal are used solely for official DepEd K-12 Graduate Tracer Studies, SGC/Division educational planning, and verified alumni services.', 'privacy'),
  ('report_prepared_by', 'Guidance / Career Coordinator', 'reports'),
  ('report_reviewed_by', 'Senior High School Assistant Principal', 'reports'),
  ('report_approved_by', 'School Principal IV', 'reports'),
  ('setup_completed', '0', 'system')
ON DUPLICATE KEY UPDATE
  `setting_group` = VALUES(`setting_group`);

SET FOREIGN_KEY_CHECKS = 1;
