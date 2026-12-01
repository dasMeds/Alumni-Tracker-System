<div class="page-header">
  <div>
    <h1>Guidance &amp; Career Coordinator Dashboard</h1>
    <p>Monitor graduate tracer participation, K–12 Four Exits pathways, SHS strand alignment, and SGC/Division reporting.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/coordinator/non-respondents')) ?>" class="btn btn-outline">Follow Up Nonrespondents</a>
    <a href="<?= e(url('/opportunities/manage')) ?>" class="btn btn-gold">+ Post Opportunity</a>
    <a href="<?= e(url('/reports')) ?>" class="btn btn-primary">Generate Tracer Report</a>
  </div>
</div>

<form method="get" action="<?= e(url('/coordinator/dashboard')) ?>" class="filter-bar">
  <div class="filter-field">
    <label>Survey Year</label>
    <input type="number" name="survey_year" class="form-control" value="<?= e($filters['survey_year'] ?: $metrics['survey_year']) ?>">
  </div>
  <div class="filter-field">
    <label>Batch Year</label>
    <select name="batch_year" class="form-select">
      <option value="">All Batches</option>
      <?php foreach ($batches as $b): ?>
        <option value="<?= (int) $b['batch_year'] ?>" <?= (string) ($filters['batch_year'] ?? '') === (string) $b['batch_year'] ? 'selected' : '' ?>>
          Batch <?= (int) $b['batch_year'] ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <label>Exit Level</label>
    <select name="exit_level" class="form-select">
      <option value="">All Levels</option>
      <option value="SHS_Graduate" <?= ($filters['exit_level'] ?? '') === 'SHS_Graduate' ? 'selected' : '' ?>>SHS Graduate</option>
      <option value="JHS_Completer" <?= ($filters['exit_level'] ?? '') === 'JHS_Completer' ? 'selected' : '' ?>>JHS Completer</option>
    </select>
  </div>
  <div class="filter-field">
    <label>SHS Strand</label>
    <select name="shs_strand" class="form-select">
      <option value="">All Strands</option>
      <?php foreach ($strands as $st): ?>
        <option value="<?= e($st['strand_code']) ?>" <?= ($filters['shs_strand'] ?? '') === $st['strand_code'] ? 'selected' : '' ?>>
          <?= e($st['strand_code']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Filter Dashboard</button>
    <a href="<?= e(url('/coordinator/dashboard')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<?php require BASE_PATH . '/resources/views/components/analytics_widgets.php'; ?>
