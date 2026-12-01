<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AlumniController;
use App\Controllers\AuthController;
use App\Controllers\CoordinatorController;
use App\Controllers\DashboardController;
use App\Controllers\ImportController;
use App\Controllers\OpportunityController;
use App\Controllers\ReportController;
use App\Controllers\TracerController;

/** @var \App\Helpers\Router $router */

// Public & Authentication Routes
$router->get('/', [AuthController::class, 'home']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/setup', [AuthController::class, 'showSetup']);
$router->post('/setup', [AuthController::class, 'completeSetup']);

$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'submitForgotPassword']);
$router->get('/privacy-notice', [AuthController::class, 'showPrivacy']);

// Privacy-Controlled Directory & Avatar Streaming
$router->get('/directory', [AlumniController::class, 'directory']);
$router->get('/files/avatar/{id}', [AuthController::class, 'serveAvatar']);

// Shared Authenticated Notifications & Opportunities Feed
$router->get('/notifications', [AuthController::class, 'notifications'], ['auth']);
$router->post('/notifications/{id}/read', [AuthController::class, 'markNotificationRead'], ['auth']);
$router->post('/notifications/read-all', [AuthController::class, 'markAllNotificationsRead'], ['auth']);
$router->get('/opportunities', [OpportunityController::class, 'browse'], ['auth']);

// Alumnus / Graduate Portal Routes
$router->get('/alumni/dashboard', [DashboardController::class, 'alumniDashboard'], ['role:alumni']);
$router->get('/alumni/profile', [AlumniController::class, 'profile'], ['role:alumni']);
$router->post('/alumni/profile', [AlumniController::class, 'updateProfile'], ['role:alumni']);
$router->post('/alumni/profile/password', [AlumniController::class, 'changePassword'], ['role:alumni']);
$router->get('/alumni/tracer', [TracerController::class, 'showSurvey'], ['role:alumni']);
$router->post('/alumni/tracer', [TracerController::class, 'submitSurvey'], ['role:alumni']);

// Guidance / Career Coordinator & Administrator Shared Monitoring/Reporting Routes
$router->get('/coordinator/dashboard', [DashboardController::class, 'coordinatorDashboard'], ['role:coordinator,admin']);
$router->get('/coordinator/tracer', [TracerController::class, 'coordinatorIndex'], ['role:coordinator,admin']);
$router->get('/coordinator/tracer/{id}', [TracerController::class, 'coordinatorShow'], ['role:coordinator,admin']);
$router->get('/coordinator/non-respondents', [TracerController::class, 'nonRespondents'], ['role:coordinator,admin']);
$router->post('/coordinator/non-respondents/remind', [TracerController::class, 'sendSurveyReminders'], ['role:coordinator,admin']);

$router->get('/coordinator/analytics', [CoordinatorController::class, 'strandAnalytics'], ['role:coordinator,admin']);
$router->get('/coordinator/analytics/records', [CoordinatorController::class, 'drillDownJson'], ['role:coordinator,admin']);

$router->get('/opportunities/manage', [OpportunityController::class, 'manage'], ['role:coordinator,admin']);
$router->post('/opportunities/save', [OpportunityController::class, 'saveOpportunity'], ['role:coordinator,admin']);
$router->post('/opportunities/{id}/status', [OpportunityController::class, 'archiveOpportunity'], ['role:coordinator,admin']);
$router->post('/announcements/save', [OpportunityController::class, 'saveAnnouncement'], ['role:coordinator,admin']);
$router->post('/announcements/{id}/status', [OpportunityController::class, 'archiveAnnouncement'], ['role:coordinator,admin']);

$router->get('/reports', [ReportController::class, 'index'], ['role:coordinator,admin']);
$router->get('/reports/export', [ReportController::class, 'export'], ['role:coordinator,admin']);
$router->get('/reports/alumni/{id}', [ReportController::class, 'individualRecord'], ['role:coordinator,admin']);

// School ICT Administrator Exclusive Routes
$router->get('/admin/dashboard', [DashboardController::class, 'adminDashboard'], ['role:admin']);
$router->get('/admin/alumni', [AdminController::class, 'alumniIndex'], ['role:admin']);
$router->get('/admin/alumni/create', [AdminController::class, 'createAlumnusForm'], ['role:admin']);
$router->post('/admin/alumni', [AdminController::class, 'storeAlumnus'], ['role:admin']);
$router->get('/admin/alumni/{id}', [AdminController::class, 'showAlumnus'], ['role:admin']);
$router->get('/admin/alumni/{id}/edit', [AdminController::class, 'editAlumnusForm'], ['role:admin']);
$router->post('/admin/alumni/{id}/update', [AdminController::class, 'updateAlumnus'], ['role:admin']);
$router->post('/admin/alumni/{id}/status', [AdminController::class, 'changeAlumnusStatus'], ['role:admin']);
$router->post('/admin/alumni/{id}/reset-password', [AdminController::class, 'resetAlumnusPassword'], ['role:admin']);

$router->get('/admin/import', [ImportController::class, 'index'], ['role:admin']);
$router->post('/admin/import/preview', [ImportController::class, 'uploadPreview'], ['role:admin']);
$router->post('/admin/import/validate', [ImportController::class, 'remapAndValidate'], ['role:admin']);
$router->post('/admin/import/confirm', [ImportController::class, 'confirmImport'], ['role:admin']);
$router->post('/admin/import/cancel', [ImportController::class, 'cancelImport'], ['role:admin']);
$router->get('/admin/import/template/{format}', [ImportController::class, 'downloadTemplate'], ['role:admin']);
$router->get('/admin/import/errors/{file}', [ImportController::class, 'downloadErrorReport'], ['role:admin']);

$router->get('/admin/users', [AdminController::class, 'usersIndex'], ['role:admin']);
$router->post('/admin/users', [AdminController::class, 'storeUser'], ['role:admin']);
$router->post('/admin/users/{id}/update', [AdminController::class, 'updateUser'], ['role:admin']);

$router->get('/admin/academics', [AdminController::class, 'academicsIndex'], ['role:admin']);
$router->post('/admin/academics/batch', [AdminController::class, 'saveBatch'], ['role:admin']);
$router->post('/admin/academics/strand', [AdminController::class, 'saveStrand'], ['role:admin']);

$router->get('/admin/settings', [AdminController::class, 'settingsIndex'], ['role:admin']);
$router->post('/admin/settings', [AdminController::class, 'updateSettings'], ['role:admin']);
$router->post('/admin/backups/create', [AdminController::class, 'createBackup'], ['role:admin']);
$router->get('/admin/backups/download/{file}', [AdminController::class, 'downloadBackup'], ['role:admin']);
$router->post('/admin/backups/restore', [AdminController::class, 'restoreBackup'], ['role:admin']);

$router->get('/admin/audit-logs', [AdminController::class, 'auditLogs'], ['role:admin']);
