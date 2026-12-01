<?php

declare(strict_types=1);

use App\Config\Database;
use App\Helpers\Security;
use App\Models\Alumni;
use App\Models\Opportunity;
use App\Models\TracerResponse;
use App\Models\User;
use App\Services\AlumniImportService;
use App\Services\AnalyticsService;
use App\Services\AuthService;
use App\Services\ReportService;
use App\Services\SettingsService;
use App\Services\TracerService;

return static function (callable $assert): void {
    $pdo = Database::connection();

    // 1. Verify mandatory tables & vw_exit_summary exist in centralized database
    $tables = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
    $names = array_column($tables, 0);
    foreach ([
        'alumni_profiles', 'tracer_responses', 'tracer_response_history', 'alumni_opportunities',
        'users', 'roles', 'academic_batches', 'shs_strands', 'announcements',
        'audit_logs', 'notifications', 'system_settings', 'import_logs', 'vw_exit_summary',
    ] as $requiredObj) {
        $assert(in_array($requiredObj, $names, true), "Database object '{$requiredObj}' exists in jhs_shs_alumni_tracking");
    }

    // Track test-inserted IDs for clean teardown
    $createdUserIds = [];
    $createdAlumniLrns = [
        '999000111201', '999000111202', '999000111203', '999000111204', '999000111205',
    ];
    $createdOppIds = [];

    try {
        // 2. Create temporary Admin & Coordinator accounts and verify staff auth
        $adminId = User::create([
            'role_id' => 1,
            'username' => 'test_ict_admin_' . random_int(1000, 9999),
            'email' => 'test_ict_' . random_int(1000, 9999) . '@school.edu.ph',
            'full_name' => 'Test ICT Admin',
            'designation' => 'ICT Coordinator',
            'password_hash' => Security::hashPassword('AdminTest2026'),
            'account_status' => 'Active',
        ]);
        $createdUserIds[] = $adminId;

        $adminRow = User::findById($adminId);
        $loginRes = AuthService::attempt((string) $adminRow['username'], 'AdminTest2026');
        $assert($loginRes['ok'] === true && $loginRes['redirect'] === '/admin/dashboard', 'Admin authentication succeeds');

        $badLogin = AuthService::attempt((string) $adminRow['username'], 'WrongPassword1');
        $assert($badLogin['ok'] === false, 'Invalid admin password rejected');

        // 3. Test Grade 10 & Grade 12 Batch Importer Validation + Duplicate Detection + Commit
        $headers = ['lrn', 'last_name', 'first_name', 'batch_year', 'exit_level', 'shs_strand', 'email'];
        $mapping = AlumniImportService::autoDetectMapping($headers);
        $rawRows = [
            2 => ['999000111201', 'Santos', 'Ana', '2025', 'SHS_Graduate', 'STEM', 'ana.test201@example.edu.ph'],
            3 => ['999000111202', 'Reyes', 'Ben', '2025', 'SHS_Graduate', 'ABM', 'ben.test202@example.edu.ph'],
            4 => ['999000111203', 'Cruz', 'Carlo', '2025', 'SHS_Graduate', 'TVL-ICT', 'carlo.test203@example.edu.ph'],
            5 => ['999000111204', 'Gomez', 'Diana', '2025', 'SHS_Graduate', 'HUMSS', 'diana.test204@example.edu.ph'],
            6 => ['999000111205', 'Lopez', 'Eli', '2025', 'JHS_Completer', '', 'eli.test205@example.edu.ph'],
            // Invalid rows: duplicate LRN in file, missing SHS strand, invalid email
            7 => ['999000111201', 'Dup', 'Row', '2025', 'SHS_Graduate', 'STEM', 'dup@example.edu.ph'],
            8 => ['999000111299', 'NoStrand', 'SHS', '2025', 'SHS_Graduate', '', 'nostrand@example.edu.ph'],
            9 => ['badlrn', 'Bad', 'Email', '2025', 'JHS_Completer', '', 'not-an-email'],
        ];

        $validated = AlumniImportService::validateMappedRows($rawRows, $mapping);
        $assert(count($validated['valid']) === 5, 'Batch importer identifies all 5 valid JHS & SHS rows');
        $assert(count($validated['invalid']) === 3, 'Batch importer isolates all 3 invalid/duplicate rows');
        $assert($validated['duplicate_count'] === 1, 'Batch importer flags in-file duplicate LRN');

        $summary = AlumniImportService::commitValidRecords(
            $validated['valid'],
            'integration_test_roster.csv',
            count($validated['invalid']),
            $validated['duplicate_count'],
            null,
            $adminId
        );
        $assert($summary['inserted'] === 5, 'Batch importer commits 5 valid alumni transactionally');

        // 4. Test Alumni Login via LRN and via Email
        $ana = Alumni::findByLrn('999000111201');
        $assert($ana !== null, 'Imported SHS STEM graduate retrieved by LRN');
        $lrnAuth = AuthService::attempt('999000111201', 'DTech@111201');
        $assert($lrnAuth['ok'] === true, 'Alumni authentication via 12-digit LRN succeeds');
        $emailAuth = AuthService::attempt('ana.test201@example.edu.ph', 'DTech@111201');
        $assert($emailAuth['ok'] === true, 'Alumni authentication via registered email succeeds');

        // 5. Test Privacy-Safe Directory Never Leaks LRN or Password Hash
        $dirPage = Alumni::paginateDirectory(['q' => 'Ana'], true, 1, 10);
        $assert(!empty($dirPage['items']), 'Approved alumnus appears in authenticated directory');
        $firstDirItem = $dirPage['items'][0];
        $assert(!array_key_exists('lrn', $firstDirItem) && !array_key_exists('password_hash', $firstDirItem), 'Directory query excludes LRN and password_hash');

        // 6. Test All 5 K-12 Four Exits Tracer Categories + Trigger Version History + Strand Alignment Math
        $activeYear = (int) (SettingsService::get('active_survey_year', '2026') ?? 2026);
        SettingsService::set('survey_open', '1', 'survey', $adminId);
        SettingsService::set('allow_same_year_survey_update', '1', 'survey', $adminId);

        // 6a. Higher Education (Aligned = 1)
        $resHe = TracerService::submit($ana, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Higher_Education',
            'college_or_university' => 'State University',
            'degree_or_program' => 'BS Computer Engineering',
            'year_level' => '1st Year College',
            'institution_address' => 'Cavite',
            'he_strand_aligned' => '1',
        ]);
        $assert($resHe['ok'] === true, 'Higher Education tracer submission saved');

        // Update Ana's response to verify trg_tracer_bu_history archives v1!
        $resHeUpdate = TracerService::submit($ana, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Higher_Education',
            'college_or_university' => 'State University Main',
            'degree_or_program' => 'BS Computer Science',
            'year_level' => '2nd Year College',
            'institution_address' => 'Cavite',
            'he_strand_aligned' => '1',
        ]);
        $assert($resHeUpdate['ok'] === true && $resHeUpdate['is_update'] === true, 'Same-year tracer update succeeds when allowed');
        $anaVersions = TracerResponse::versionHistoryByAlumni((int) $ana['alumni_id']);
        $assert(count($anaVersions) === 1, 'SQL trigger trg_tracer_bu_history archived prior submission version');

        // 6b. Employment (Aligned = 1)
        $ben = Alumni::findByLrn('999000111202');
        $resEmp = TracerService::submit($ben, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Employment',
            'company_name' => 'Metro Accounting Firm',
            'job_title' => 'Bookkeeping Associate',
            'employment_type' => 'Full-Time / Regular',
            'industry' => 'Finance',
            'work_location' => 'Makati',
            'emp_strand_aligned' => '1',
        ]);
        $assert($resEmp['ok'] === true, 'Employment tracer submission saved');

        // 6c. Entrepreneurship (Not Aligned = 0)
        $carlo = Alumni::findByLrn('999000111203');
        $resEnt = TracerService::submit($carlo, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Entrepreneurship',
            'business_name' => 'Carlo Bakehouse',
            'business_type' => 'Sole Proprietorship',
            'business_industry' => 'Food & Beverage',
            'business_location' => 'Cavite',
            'year_established' => '2025',
            'ent_strand_aligned' => '0',
        ]);
        $assert($resEnt['ok'] === true, 'Entrepreneurship tracer submission saved');

        // 6d. Middle-Level Skills / TESDA (Aligned = 1)
        $diana = Alumni::findByLrn('999000111204');
        $resTesda = TracerService::submit($diana, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Middle_Level_Skills',
            'tesda_qualification' => 'Events Management Services NC III',
            'training_institution' => 'TESDA Provincial Center',
            'certification_status' => 'NC Certified (Passed Assessment)',
            'training_completion_year' => '2025',
            'tesda_strand_aligned' => '1',
        ]);
        $assert($resTesda['ok'] === true, 'Middle-Level Skills / TESDA tracer submission saved');

        // 6e. Unemployed (JHS Completer -> is_strand_aligned MUST be NULL, not 0!)
        $eli = Alumni::findByLrn('999000111205');
        $resUnemp = TracerService::submit($eli, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Unemployed',
            'is_seeking_employment' => '0',
            'plan_continue_study' => '1',
            'plan_start_business' => '0',
            'unemployment_reason' => 'Enrolling in Senior High School next semester',
        ]);
        $assert($resUnemp['ok'] === true, 'Unemployed tracer submission saved');

        // Verify duplicate block when allow_same_year_survey_update = 0
        SettingsService::set('allow_same_year_survey_update', '0', 'survey', $adminId);
        $blockedDup = TracerService::submit($ben, [
            'survey_year' => $activeYear,
            'k12_exit' => 'Unemployed',
            'is_seeking_employment' => '1',
            'plan_continue_study' => '0',
            'plan_start_business' => '0',
        ]);
        $assert($blockedDup['ok'] === false, 'Duplicate submission prevented when same-year update policy is disabled');
        SettingsService::set('allow_same_year_survey_update', '1', 'survey', $adminId);

        // 7. Verify AnalyticsService & Strand Alignment Formula (3 aligned out of 4 determined = 75.0%; Eli's NULL excluded!)
        $metrics = AnalyticsService::getDashboardMetrics(['survey_year' => $activeYear, 'batch_year' => 2025]);
        $assert($metrics['kpis']['respondents'] >= 5, 'vw_exit_summary reflects all 5 submitted tracer outcomes');
        $assert($metrics['kpis']['aligned_count'] === 3 && $metrics['kpis']['alignment_determined'] === 4, 'NULL alignment excluded from alignment denominator');
        $assert(abs($metrics['kpis']['alignment_rate'] - 75.0) < 0.01, 'Strand alignment rate accurately equals 75.0%');

        // 8. Verify Opportunity Auto-Expiration & Report Builders A-E
        $oppId = Opportunity::create([
            'title' => 'Expired Test Scholarship',
            'category' => 'Scholarship',
            'description' => 'Past deadline test',
            'publication_date' => '2024-01-01',
            'expiration_date' => '2024-02-01',
            'status' => 'Published',
            'posted_by' => $adminId,
        ]);
        $createdOppIds[] = $oppId;
        $fetchedOpp = Opportunity::findById($oppId);
        $assert($fetchedOpp !== null && $fetchedOpp['status'] === 'Expired', 'Expired opportunities are automatically labeled Expired');

        foreach (array_keys(ReportService::REPORT_TYPES) as $rType) {
            $rep = ReportService::buildReport($rType, ['survey_year' => $activeYear]);
            $assert(!empty($rep['headers']), "ReportService builds '{$rType}' report cleanly");
        }
    } finally {
        // Clean teardown of all temporary integration test records
        $inLrns = implode(',', array_map(static fn (string $l): string => $pdo->quote($l), $createdAlumniLrns));
        $pdo->exec("DELETE FROM tracer_response_history WHERE alumni_id IN (SELECT alumni_id FROM alumni_profiles WHERE lrn IN ({$inLrns}))");
        $pdo->exec("DELETE FROM notifications WHERE recipient_type = 'alumni' AND recipient_id IN (SELECT alumni_id FROM alumni_profiles WHERE lrn IN ({$inLrns}))");
        $pdo->exec("DELETE FROM alumni_profiles WHERE lrn IN ({$inLrns})");

        foreach ($createdOppIds as $oid) {
            $pdo->exec('DELETE FROM alumni_opportunities WHERE opp_id = ' . (int) $oid);
        }
        $pdo->exec("DELETE FROM import_logs WHERE uploaded_filename = 'integration_test_roster.csv'");
        foreach ($createdUserIds as $uid) {
            $pdo->exec("DELETE FROM notifications WHERE recipient_type = 'user' AND recipient_id = " . (int) $uid);
            $pdo->exec('DELETE FROM users WHERE user_id = ' . (int) $uid);
        }
        $pdo->exec("DELETE FROM audit_logs WHERE actor_name = 'Test ICT Admin' OR details LIKE '%integration_test_roster.csv%' OR details LIKE '%9990001112%'");
        AuthService::logout();
    }
};
