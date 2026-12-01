<?php
declare(strict_types=1);

$schoolName = (string) ($systemSettings['school_name'] ?? 'DTech Integrated Secondary School');
$flashSuccess = flash('success');
$flashError = flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Welcome') ?> — <?= e($schoolName) ?></title>
  <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/forms.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body>
<div class="guest-shell">
  <header class="guest-topbar">
    <div class="d-flex align-center gap-2">
      <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" style="width:40px;height:40px;border-radius:50%;background:#fff;padding:2px;">
      <div>
        <strong style="display:block;font-size:0.95rem;"><?= e($schoolName) ?></strong>
        <span style="font-size:0.78rem;opacity:0.85;">JHS Completer &amp; SHS Graduate Alumni Tracking System</span>
      </div>
    </div>
    <div class="d-flex align-center gap-3 small">
      <a href="<?= e(url('/directory')) ?>">Public Directory</a>
      <a href="<?= e(url('/privacy-notice')) ?>">Privacy Notice</a>
      <a href="<?= e(url('/login')) ?>">Sign In</a>
    </div>
  </header>

  <main class="guest-main">
    <div style="width:100%;display:flex;flex-direction:column;align-items:center;">
      <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" style="width:100%;max-width:520px;">
          <div><?= e($flashSuccess) ?></div>
          <button type="button" class="alert-close">&times;</button>
        </div>
      <?php endif; ?>
      <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" style="width:100%;max-width:520px;">
          <div><?= e($flashError) ?></div>
          <button type="button" class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </div>
  </main>

  <footer class="guest-footer">
    &copy; <?= date('Y') ?> <?= e($schoolName) ?> &bull; DepEd K–12 Graduate Tracer Portal &bull;
    <a href="<?= e(url('/privacy-notice')) ?>">RA 10173 Data Privacy Compliance</a>
  </footer>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
