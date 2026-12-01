<?php
declare(strict_types=1);

$auth = current_auth();
$role = (string) ($auth['role'] ?? 'guest');
$schoolName = (string) ($systemSettings['school_name'] ?? 'DTech Integrated Secondary School');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static fn (string $prefix): string => str_starts_with($currentPath, url($prefix)) ? 'active' : '';
$flashSuccess = flash('success');
$flashError = flash('error');
$unreadCount = (int) ($unreadNotifications ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Portal') ?> — <?= e($schoolName) ?></title>
  <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/forms.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="appSidebar">
    <a href="<?= e(url('/')) ?>" class="sidebar-brand">
      <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" class="sidebar-logo">
      <div class="sidebar-brand-text">
        <strong>DTech Alumni Tracker</strong>
        <span><?= e($schoolName) ?></span>
      </div>
    </a>

    <nav class="sidebar-nav" aria-label="Main Navigation">
      <?php if ($role === 'admin'): ?>
        <div class="nav-section-label">Administration</div>
        <a href="<?= e(url('/admin/dashboard')) ?>" class="nav-link <?= $isActive('/admin/dashboard') ?>">
          <span>Dashboard Overview</span>
        </a>
        <a href="<?= e(url('/admin/alumni')) ?>" class="nav-link <?= $isActive('/admin/alumni') ?>">
          <span>Alumni Registry</span>
        </a>
        <a href="<?= e(url('/admin/import')) ?>" class="nav-link <?= $isActive('/admin/import') ?>">
          <span>Batch Importer (G10/G12)</span>
        </a>

        <div class="nav-section-label">Tracer &amp; Analytics</div>
        <a href="<?= e(url('/coordinator/tracer')) ?>" class="nav-link <?= $isActive('/coordinator/tracer') ?>">
          <span>Tracer Responses</span>
        </a>
        <a href="<?= e(url('/coordinator/analytics')) ?>" class="nav-link <?= $isActive('/coordinator/analytics') ?>">
          <span>Strand Alignment Analytics</span>
        </a>
        <a href="<?= e(url('/reports')) ?>" class="nav-link <?= $isActive('/reports') ?>">
          <span>SGC / Division Reports</span>
        </a>

        <div class="nav-section-label">Community &amp; Portal</div>
        <a href="<?= e(url('/opportunities/manage')) ?>" class="nav-link <?= $isActive('/opportunities') ?>">
          <span>Opportunities &amp; Bulletins</span>
        </a>
        <a href="<?= e(url('/directory')) ?>" class="nav-link <?= $isActive('/directory') ?>">
          <span>Alumni Directory</span>
        </a>

        <div class="nav-section-label">ICT Governance</div>
        <a href="<?= e(url('/admin/users')) ?>" class="nav-link <?= $isActive('/admin/users') ?>">
          <span>Staff Accounts &amp; Roles</span>
        </a>
        <a href="<?= e(url('/admin/academics')) ?>" class="nav-link <?= $isActive('/admin/academics') ?>">
          <span>Batches &amp; SHS Strands</span>
        </a>
        <a href="<?= e(url('/admin/settings')) ?>" class="nav-link <?= $isActive('/admin/settings') ?>">
          <span>Settings &amp; DB Backup</span>
        </a>
        <a href="<?= e(url('/admin/audit-logs')) ?>" class="nav-link <?= $isActive('/admin/audit-logs') ?>">
          <span>Security Audit Logs</span>
        </a>

      <?php elseif ($role === 'coordinator'): ?>
        <div class="nav-section-label">Guidance &amp; Career</div>
        <a href="<?= e(url('/coordinator/dashboard')) ?>" class="nav-link <?= $isActive('/coordinator/dashboard') ?>">
          <span>Coordinator Dashboard</span>
        </a>
        <a href="<?= e(url('/coordinator/tracer')) ?>" class="nav-link <?= $isActive('/coordinator/tracer') ?>">
          <span>Tracer Survey Responses</span>
        </a>
        <a href="<?= e(url('/coordinator/non-respondents')) ?>" class="nav-link <?= $isActive('/coordinator/non-respondents') ?>">
          <span>Missing / Nonrespondents</span>
        </a>
        <a href="<?= e(url('/coordinator/analytics')) ?>" class="nav-link <?= $isActive('/coordinator/analytics') ?>">
          <span>Strand Alignment Analytics</span>
        </a>

        <div class="nav-section-label">Outreach &amp; Reporting</div>
        <a href="<?= e(url('/opportunities/manage')) ?>" class="nav-link <?= $isActive('/opportunities') ?>">
          <span>Opportunities &amp; Bulletins</span>
        </a>
        <a href="<?= e(url('/reports')) ?>" class="nav-link <?= $isActive('/reports') ?>">
          <span>SGC / Division Reports</span>
        </a>
        <a href="<?= e(url('/directory')) ?>" class="nav-link <?= $isActive('/directory') ?>">
          <span>Alumni Directory</span>
        </a>

      <?php elseif ($role === 'alumni'): ?>
        <div class="nav-section-label">My Graduate Portal</div>
        <a href="<?= e(url('/alumni/dashboard')) ?>" class="nav-link <?= $isActive('/alumni/dashboard') ?>">
          <span>My Dashboard</span>
        </a>
        <a href="<?= e(url('/alumni/tracer')) ?>" class="nav-link <?= $isActive('/alumni/tracer') ?>">
          <span>K–12 Four Exits Survey</span>
        </a>
        <a href="<?= e(url('/alumni/profile')) ?>" class="nav-link <?= $isActive('/alumni/profile') ?>">
          <span>My Profile &amp; Security</span>
        </a>

        <div class="nav-section-label">Alumni Network</div>
        <a href="<?= e(url('/opportunities')) ?>" class="nav-link <?= $isActive('/opportunities') ?>">
          <span>Scholarships, Jobs &amp; News</span>
        </a>
        <a href="<?= e(url('/directory')) ?>" class="nav-link <?= $isActive('/directory') ?>">
          <span>Alumni Directory</span>
        </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <div>Survey Year: <strong style="color:var(--gold)"><?= e($systemSettings['active_survey_year'] ?? date('Y')) ?></strong></div>
      <div class="mt-1"><a href="<?= e(url('/privacy-notice')) ?>" style="color:var(--gold)">RA 10173 Privacy Notice</a></div>
    </div>
  </aside>

  <div class="main-area">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Menu">&#9776;</button>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
          <a href="<?= e(url('/')) ?>">Home</a>
          <?php if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
            <?php foreach ($breadcrumbs as $crumb): ?>
              <span>/</span>
              <?php if (!empty($crumb['url'])): ?>
                <a href="<?= e(url((string) $crumb['url'])) ?>"><?= e($crumb['label']) ?></a>
              <?php else: ?>
                <span><?= e($crumb['label']) ?></span>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </nav>
      </div>

      <div class="topbar-right">
        <a href="<?= e(url('/notifications')) ?>" class="notif-trigger" title="System Notifications">
          <span>Alerts</span>
          <?php if ($unreadCount > 0): ?>
            <span class="notif-count"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>

        <div class="user-pill">
          <div class="user-pill-info">
            <strong><?= e($auth['name'] ?? 'User') ?></strong>
            <span><?= e($auth['role_label'] ?? ucfirst($role)) ?></span>
          </div>
        </div>

        <form method="post" action="<?= e(url('/logout')) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-outline">Logout</button>
        </form>
      </div>
    </header>

    <main class="page-content">
      <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status">
          <div><?= e($flashSuccess) ?></div>
          <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

      <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert">
          <div><?= e($flashError) ?></div>
          <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
  <?php foreach ($extraScripts as $script): ?>
    <script src="<?= e(asset($script)) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
