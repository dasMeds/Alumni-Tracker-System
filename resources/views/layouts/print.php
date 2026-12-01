<?php
declare(strict_types=1);

$schoolName = (string) ($systemSettings['school_name'] ?? 'DTech Integrated Secondary School');
$schoolDivision = (string) ($systemSettings['school_division'] ?? 'Schools Division Office');
$schoolRegion = (string) ($systemSettings['school_region'] ?? 'Department of Education');
$schoolAddress = (string) ($systemSettings['school_address'] ?? 'Philippines');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= e($pageTitle ?? 'Printable Tracer Report') ?> — <?= e($schoolName) ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
  <style>
    body { background: #ffffff; color: #111827; padding: 1.5rem 2rem; }
    .print-header {
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 3px double #000098; padding-bottom: 1rem; margin-bottom: 1.4rem;
    }
    .print-header-center { text-align: center; flex: 1; }
    .print-logo { width: 76px; height: 76px; object-fit: contain; }
    .signatories {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; margin-top: 2.8rem; page-break-inside: avoid;
    }
    .sig-box { text-align: center; padding-top: 1.8rem; }
    .sig-line { border-top: 1px solid #111827; padding-top: 0.35rem; font-weight: 700; }
  </style>
</head>
<body>
  <div class="no-print d-flex justify-between align-center mb-3" style="background:#eef1ff;padding:0.8rem 1.1rem;border-radius:8px;">
    <div><strong>Official Print Preview</strong> — Ready for SGC / Division submission or Save as PDF.</div>
    <div class="d-flex gap-2">
      <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
      <a href="<?= e(url('/reports')) ?>" class="btn btn-outline">Back to Reports</a>
    </div>
  </div>

  <header class="print-header">
    <img src="<?= e(asset('images/logo.png')) ?>" alt="School Logo" class="print-logo">
    <div class="print-header-center">
      <div class="small fw-semibold">Republic of the Philippines &bull; Department of Education</div>
      <div class="small"><?= e($schoolRegion) ?> &bull; <?= e($schoolDivision) ?></div>
      <h1 style="font-size:1.35rem;color:#000098;margin:0.2rem 0;"><?= e($schoolName) ?></h1>
      <div class="small text-muted"><?= e($schoolAddress) ?></div>
    </div>
    <div style="width:76px;text-align:right;font-size:0.75rem;" class="mono">
      Form: SGC-GTS<br><?= date('Y-m-d') ?>
    </div>
  </header>

  <?= $content ?>
</body>
</html>
