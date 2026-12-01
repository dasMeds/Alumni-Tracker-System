<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validation;
use App\Models\Announcement;
use App\Models\Opportunity;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\SettingsService;

final class OpportunityController
{
    public function browse(): void
    {
        $auth = current_auth();
        $category = Validation::clean($_GET['category'] ?? '');
        $q = Validation::clean($_GET['q'] ?? '');
        $tab = Validation::clean($_GET['tab'] ?? 'all');

        $oppFilters = ['q' => $q];
        if (in_array($category, ['Scholarship', 'Job_Opening', 'Reunion'], true)) {
            $oppFilters['category'] = $category;
        }

        $annFilters = [];
        if (in_array($category, ['School_Announcement', 'Important_Update', 'Bulletin'], true)) {
            $annFilters['category'] = $category;
        }
        if (($auth['role'] ?? '') === 'alumni' && !empty($auth['exit_level'])) {
            $annFilters['audience'] = $auth['exit_level'];
        }

        $opportunities = ($tab === 'announcements') ? [] : Opportunity::listForPortal($oppFilters, false, 80);
        $announcements = ($tab === 'opportunities') ? [] : Announcement::listForPortal($annFilters, false, 50);

        Response::view('opportunities/index', [
            'pageTitle' => 'Scholarships, Job Openings & Alumni Announcements',
            'breadcrumbs' => [['label' => 'Opportunities & Announcements']],
            'opportunities' => $opportunities,
            'announcements' => $announcements,
            'selectedCategory' => $category,
            'searchQuery' => $q,
            'activeTab' => $tab,
        ]);
    }

    public function manage(): void
    {
        $editOppId = (int) ($_GET['edit_opp'] ?? 0);
        $editAnnId = (int) ($_GET['edit_ann'] ?? 0);

        Response::view('opportunities/manage', [
            'pageTitle' => 'Manage Opportunities & School Bulletins',
            'breadcrumbs' => [
                ['label' => 'Outreach & Portal'],
                ['label' => 'Manage Posts'],
            ],
            'opportunities' => Opportunity::listForPortal([], true, 120),
            'announcements' => Announcement::listForPortal([], true, 80),
            'editingOpp' => $editOppId > 0 ? Opportunity::findById($editOppId) : null,
            'editingAnn' => $editAnnId > 0 ? Announcement::findById($editAnnId) : null,
            'strands' => SettingsService::strands(true),
        ]);
    }

    public function saveOpportunity(): void
    {
        $auth = current_auth();
        $oppId = (int) ($_POST['opp_id'] ?? 0);

        $title = Validation::clean($_POST['title'] ?? '');
        $category = Validation::clean($_POST['category'] ?? 'Scholarship');
        $description = Validation::clean($_POST['description'] ?? '');
        $pubDate = Validation::clean($_POST['publication_date'] ?? date('Y-m-d'));
        $expDate = Validation::clean($_POST['expiration_date'] ?? '');
        $appLink = Validation::clean($_POST['application_link'] ?? '');

        if ($title === '' || $description === '') {
            Response::redirect('/opportunities/manage', null, 'Title and description are required.');
        }
        if (!in_array($category, ['Scholarship', 'Job_Opening', 'Reunion'], true)) {
            Response::redirect('/opportunities/manage', null, 'Invalid opportunity category.');
        }
        if ($appLink !== '' && !filter_var($appLink, FILTER_VALIDATE_URL)) {
            Response::redirect('/opportunities/manage', null, 'Application link must be a valid URL starting with http:// or https://.');
        }

        $payload = [
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'organization' => Validation::clean($_POST['organization'] ?? ''),
            'location' => Validation::clean($_POST['location'] ?? ''),
            'application_link' => $appLink,
            'contact_information' => Validation::clean($_POST['contact_information'] ?? ''),
            'target_strand' => Validation::clean($_POST['target_strand'] ?? ''),
            'publication_date' => Validation::isValidDate($pubDate) ? $pubDate : date('Y-m-d'),
            'expiration_date' => Validation::isValidDate($expDate) ? $expDate : null,
            'status' => in_array($_POST['status'] ?? '', ['Published', 'Draft', 'Archived'], true) ? $_POST['status'] : 'Published',
            'posted_by' => (int) $auth['id'],
        ];

        if ($oppId > 0) {
            Opportunity::update($oppId, $payload);
            AuditService::log('UPDATE_OPPORTUNITY', 'opportunities', 'opp:' . $oppId, "Updated {$category}: {$title}");
            Response::redirect('/opportunities/manage', 'Opportunity post updated.');
        }

        $newId = Opportunity::create($payload);
        if ($payload['status'] === 'Published') {
            $catLabel = str_replace('_', ' ', $category);
            NotificationService::notifyAllActiveAlumni(
                "New {$catLabel}: {$title}",
                substr($description, 0, 140),
                strtolower($category),
                '/opportunities?category=' . urlencode($category)
            );
        }

        AuditService::log('CREATE_OPPORTUNITY', 'opportunities', 'opp:' . $newId, "Published {$category}: {$title}");
        Response::redirect('/opportunities/manage', "Opportunity '{$title}' published.");
    }

    public function archiveOpportunity(array $params): void
    {
        $oppId = (int) ($params['id'] ?? 0);
        $status = Validation::clean($_POST['status'] ?? 'Archived');
        Opportunity::setStatus($oppId, $status);
        AuditService::log('STATUS_OPPORTUNITY', 'opportunities', 'opp:' . $oppId, "Set status to {$status}");
        Response::redirect('/opportunities/manage', "Opportunity status updated to {$status}.");
    }

    public function saveAnnouncement(): void
    {
        $auth = current_auth();
        $annId = (int) ($_POST['announcement_id'] ?? 0);

        $title = Validation::clean($_POST['title'] ?? '');
        $category = Validation::clean($_POST['category'] ?? 'School_Announcement');
        $content = Validation::clean($_POST['content'] ?? '');
        $pubDate = Validation::clean($_POST['publication_date'] ?? date('Y-m-d'));
        $expDate = Validation::clean($_POST['expiration_date'] ?? '');

        if ($title === '' || $content === '') {
            Response::redirect('/opportunities/manage', null, 'Announcement title and content are required.');
        }

        $payload = [
            'title' => $title,
            'category' => in_array($category, ['School_Announcement', 'Important_Update', 'Bulletin'], true) ? $category : 'School_Announcement',
            'content' => $content,
            'organization' => Validation::clean($_POST['organization'] ?? ''),
            'location' => Validation::clean($_POST['location'] ?? ''),
            'application_link' => Validation::clean($_POST['application_link'] ?? ''),
            'contact_information' => Validation::clean($_POST['contact_information'] ?? ''),
            'audience' => in_array($_POST['audience'] ?? '', ['All', 'JHS_Completer', 'SHS_Graduate'], true) ? $_POST['audience'] : 'All',
            'is_pinned' => isset($_POST['is_pinned']) ? 1 : 0,
            'publication_status' => in_array($_POST['publication_status'] ?? '', ['Published', 'Draft', 'Archived'], true) ? $_POST['publication_status'] : 'Published',
            'publication_date' => Validation::isValidDate($pubDate) ? $pubDate : date('Y-m-d'),
            'expiration_date' => Validation::isValidDate($expDate) ? $expDate : null,
            'author_id' => (int) $auth['id'],
        ];

        if ($annId > 0) {
            Announcement::update($annId, $payload);
            AuditService::log('UPDATE_ANNOUNCEMENT', 'announcements', 'ann:' . $annId, "Updated bulletin: {$title}");
            Response::redirect('/opportunities/manage', 'Announcement updated.');
        }

        $newId = Announcement::create($payload);
        if ($payload['publication_status'] === 'Published') {
            $audFilter = $payload['audience'] === 'All' ? null : $payload['audience'];
            NotificationService::notifyAllActiveAlumni(
                "Announcement: {$title}",
                substr($content, 0, 140),
                'announcement',
                '/opportunities?tab=announcements',
                $audFilter
            );
        }

        AuditService::log('CREATE_ANNOUNCEMENT', 'announcements', 'ann:' . $newId, "Published bulletin: {$title}");
        Response::redirect('/opportunities/manage', 'School announcement published.');
    }

    public function archiveAnnouncement(array $params): void
    {
        $annId = (int) ($params['id'] ?? 0);
        $status = Validation::clean($_POST['status'] ?? 'Archived');
        Announcement::setStatus($annId, $status);
        AuditService::log('STATUS_ANNOUNCEMENT', 'announcements', 'ann:' . $annId, "Set announcement status to {$status}");
        Response::redirect('/opportunities/manage', "Announcement status updated to {$status}.");
    }
}
