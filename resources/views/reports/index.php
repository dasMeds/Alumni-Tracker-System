<?php
declare(strict_types=1);

$exportQuery = http_build_query([
    'type' => $selectedType,
    'survey_year' => $filters['survey_year'] ?? '',
    'batch_year' => $filters['batch_year'] ?? '',
    'shs_strand' => $filters['shs_strand'] ?? '',
]);
?>
<div class="page-header">
  <div>
    <h1>SGC &amp; Schools Division Tracer Reports</h1>
    <p>Generate official printable and downloadable DepEd K–12 graduate tracer reports.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/reports?' . $exportQuery . '&print=1')) ?>" target="_blank" class="btn btn-primary">Printer-Friendly HTML</a>
    <a href="<?= e(url('/reports/export?' . $exportQuery . '&format=pdf')) ?>" class="btn btn-gold">Download PDF</a>
    <a href="<?= e(url('/reports/export?' . $exportQuery . '&format=csv')) ?>" class="btn btn-outline">Export CSV</a>
    <a href="<?= e(url('/reports/export?' . $exportQuery . '&format=xlsx')) ?>" class="btn btn-outline">Export Excel</a>
  </div>
</div>

<form method="get" action="<?= e(url('/reports')) ?>" class="filter-bar">
  <div class="filter-field" style="flex:2 1 260px;">
    <label>Report Template</label>
    <select name="type" class="form-select">
      <?php foreach ($reportTypes as $key => $title): ?>
        <option value="<?= e($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= e($title) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <label>Survey Year</label>
    <input type="number" name="survey_year" class="form-control" value="<?= e($filters['survey_year'] ?? '') ?>">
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
  <button type="submit" class="btn btn-primary">Generate Preview</button>
</form>

<div class="card">
  <div class="card-header">
    <div>
      <h2><?= e($report['title']) ?></h2>
      <div class="small text-muted"><?= e($report['subtitle']) ?> &bull; Generated <?= date('F d, Y g:i A') ?></div>
    </div>
    <span class="badge badge-navy">Live SQL View Report</span>
  </div>
  <div class="card-body">
    <div class="kpi-grid">
      <?php foreach ($report['summary'] as $sLabel => $sVal): ?>
        <div class="kpi-card">
          <div class="kpi-label"><?= e($sLabel) ?></div>
          <div class="kpi-value" style="font-size:1.45rem;"><?= e((string) $sVal) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <?php foreach ($report['headers'] as $th): ?>
              <th><?= e($th) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($report['rows'])): ?>
            <tr>
              <td colspan="<?= count($report['headers']) ?>" class="text-muted" style="text-align:center;padding:2rem;">
                No records available for the selected parameters.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($report['rows'] as $r): ?>
              <tr>
                <?php foreach ($r as $idx => $cell): ?>
                  <td class="<?= $idx === 0 ? 'fw-bold' : '' ?>"><?= e((string) $cell) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="grid-3 mt-3 small text-muted" style="border-top:1px solid var(--border);padding-top:1rem;">
      <div><strong>Prepared by:</strong> <?= e($signatories['prepared_by']) ?></div>
      <div><strong>Reviewed by:</strong> <?= e($signatories['reviewed_by']) ?></div>
      <div><strong>Approved by:</strong> <?= e($signatories['approved_by']) ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body d-flex justify-between align-center flex-wrap gap-2">
    <div>
      <strong>F. Individual Alumni Tracer Record</strong>
      <div class="small text-muted">Generate a graduate-specific printable history sheet or PDF from any Alumni Registry or Tracer Response detail page.</div>
    </div>
    <a href="<?= e(url('/coordinator/tracer')) ?>" class="btn btn-sm btn-outline">Browse Individual Graduates &rarr;</a>
  </div>
</div>
