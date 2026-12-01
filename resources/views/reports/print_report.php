<div style="text-align:center;margin-bottom:1.25rem;">
  <h2 style="font-size:1.2rem;color:#000098;margin-bottom:0.2rem;"><?= e($report['title']) ?></h2>
  <div class="small text-muted"><?= e($report['subtitle']) ?> &bull; Generated <?= date('F d, Y g:i A') ?></div>
</div>

<div class="kpi-grid" style="margin-bottom:1.25rem;">
  <?php foreach ($report['summary'] as $label => $value): ?>
    <div class="kpi-card" style="padding:0.75rem 0.9rem;">
      <div class="kpi-label"><?= e($label) ?></div>
      <div class="kpi-value" style="font-size:1.25rem;"><?= e((string) $value) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<table class="table">
  <thead>
    <tr>
      <?php foreach ($report['headers'] as $h): ?>
        <th><?= e($h) ?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($report['rows'])): ?>
      <tr>
        <td colspan="<?= count($report['headers']) ?>" style="text-align:center;padding:1.5rem;">No records found for selected scope.</td>
      </tr>
    <?php else: ?>
      <?php foreach ($report['rows'] as $row): ?>
        <tr>
          <?php foreach ($row as $idx => $cell): ?>
            <td class="<?= $idx === 0 ? 'fw-bold' : '' ?>"><?= e((string) $cell) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>

<div class="signatories">
  <div class="sig-box">
    <div class="small text-muted mb-2">Prepared by:</div>
    <div class="sig-line"><?= e($signatories['prepared_by']) ?></div>
    <div class="small text-muted">Guidance / Career Coordinator</div>
  </div>
  <div class="sig-box">
    <div class="small text-muted mb-2">Reviewed by:</div>
    <div class="sig-line"><?= e($signatories['reviewed_by']) ?></div>
    <div class="small text-muted">SGC / Academic Reviewer</div>
  </div>
  <div class="sig-box">
    <div class="small text-muted mb-2">Approved by:</div>
    <div class="sig-line"><?= e($signatories['approved_by']) ?></div>
    <div class="small text-muted">School Head / Principal</div>
  </div>
</div>
