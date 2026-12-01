<?php
declare(strict_types=1);

$kpis = $metrics['kpis'] ?? [];
?>
<div class="page-header">
  <div>
    <h1>SHS Strand-Alignment Analytics</h1>
    <p>Evaluate whether Senior High School graduates pursue higher education, employment, entrepreneurship, or TESDA programs aligned with their completed strand.</p>
  </div>
  <a href="<?= e(url('/reports?type=strand&survey_year=' . urlencode((string) $metrics['survey_year']))) ?>" class="btn btn-gold">
    Export Strand Report
  </a>
</div>

<div class="alert alert-info">
  <div>
    <strong>Alignment Formula:</strong>
    <code>Strand Alignment Rate = (Strand-Aligned Graduates &divide; Respondents with Determined Alignment) &times; 100</code>.
    Missing or inapplicable alignment values (such as Unemployed or JHS records) are never misclassified as Not Aligned.
  </div>
</div>

<form method="get" action="<?= e(url('/coordinator/analytics')) ?>" class="filter-bar">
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
    <label>SHS Strand</label>
    <select name="shs_strand" class="form-select">
      <option value="">All SHS Strands</option>
      <?php foreach ($strands as $st): ?>
        <option value="<?= e($st['strand_code']) ?>" <?= ($filters['shs_strand'] ?? '') === $st['strand_code'] ? 'selected' : '' ?>>
          <?= e($st['strand_code']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <label>Exit Category</label>
    <select name="k12_exit" class="form-select">
      <option value="">All K–12 Exits</option>
      <option value="Higher_Education" <?= ($filters['k12_exit'] ?? '') === 'Higher_Education' ? 'selected' : '' ?>>Higher Education</option>
      <option value="Employment" <?= ($filters['k12_exit'] ?? '') === 'Employment' ? 'selected' : '' ?>>Employment</option>
      <option value="Entrepreneurship" <?= ($filters['k12_exit'] ?? '') === 'Entrepreneurship' ? 'selected' : '' ?>>Entrepreneurship</option>
      <option value="Middle_Level_Skills" <?= ($filters['k12_exit'] ?? '') === 'Middle_Level_Skills' ? 'selected' : '' ?>>Middle-Level Skills</option>
      <option value="Unemployed" <?= ($filters['k12_exit'] ?? '') === 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Analyze</button>
    <a href="<?= e(url('/coordinator/analytics')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">SHS Graduates in Scope</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['total_shs'] ?? 0)) ?></div>
    <div class="kpi-sub"><?= number_format((int) ($kpis['respondents'] ?? 0)) ?> tracer respondents</div>
  </div>
  <div class="kpi-card accent-success">
    <div class="kpi-label">Strand-Aligned Graduates</div>
    <div class="kpi-value text-success"><?= number_format((int) ($kpis['aligned_count'] ?? 0)) ?></div>
    <div class="kpi-sub">Pursuing strand-related paths</div>
  </div>
  <div class="kpi-card accent-warning">
    <div class="kpi-label">Not Strand-Aligned</div>
    <div class="kpi-value text-warning"><?= number_format((int) ($kpis['not_aligned_count'] ?? 0)) ?></div>
    <div class="kpi-sub">Shifted to other disciplines</div>
  </div>
  <div class="kpi-card accent-gold">
    <div class="kpi-label">Overall Alignment Rate</div>
    <div class="kpi-value text-navy"><?= number_format((float) ($kpis['alignment_rate'] ?? 0), 1) ?>%</div>
    <div class="kpi-sub">Out of <?= (int) ($kpis['alignment_determined'] ?? 0) ?> determined</div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2>SHS Outcomes Distribution</h2></div>
    <div class="card-body" id="strandPageDoughnut"></div>
  </div>
  <div class="card">
    <div class="card-header"><h2>Alignment Rate by SHS Strand</h2></div>
    <div class="card-body" id="strandPageBars"></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Comprehensive SHS Strand Outcome &amp; Alignment Matrix</h2>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>SHS Strand</th>
            <th>Graduates</th>
            <th>Respondents</th>
            <th>Higher Ed</th>
            <th>Employed</th>
            <th>Entrepreneur</th>
            <th>TESDA</th>
            <th>Unemployed</th>
            <th>Aligned</th>
            <th>Not Aligned</th>
            <th>Alignment %</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($strandBreakdown as $row): ?>
            <tr>
              <td>
                <strong><?= e($row['strand_code']) ?></strong>
                <div class="small text-muted"><?= e($row['track']) ?></div>
              </td>
              <td><?= (int) $row['total_graduates'] ?></td>
              <td><?= (int) $row['respondents'] ?> (<?= number_format((float) $row['response_rate'], 0) ?>%)</td>
              <td><?= (int) $row['Higher_Education'] ?></td>
              <td><?= (int) $row['Employment'] ?></td>
              <td><?= (int) $row['Entrepreneurship'] ?></td>
              <td><?= (int) $row['Middle_Level_Skills'] ?></td>
              <td><?= (int) $row['Unemployed'] ?></td>
              <td class="text-success fw-bold"><?= (int) $row['aligned_count'] ?></td>
              <td class="text-warning"><?= (int) $row['not_aligned_count'] ?></td>
              <td>
                <?php if ((int) $row['determined_count'] > 0): ?>
                  <span class="badge badge-gold"><?= number_format((float) $row['alignment_rate'], 1) ?>%</span>
                <?php else: ?>
                  <span class="small text-muted">N/A</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Drill-Down Records Behind Current Analytics View -->
<div class="card">
  <div class="card-header">
    <h2>Underlying Graduate Tracer Records (<?= count($drillDown) ?>)</h2>
    <span class="badge badge-navy">Live Drill-Down</span>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($drillDown)): ?>
      <div class="empty-state">
        <h3>No Tracer Records Match Current Filters</h3>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Graduate</th>
              <th>Batch &amp; Strand</th>
              <th>K–12 Exit</th>
              <th>Institution / Company</th>
              <th>Course / Role</th>
              <th>Alignment</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($drillDown as $rec): ?>
              <tr>
                <td>
                  <strong><?= e($rec['full_name']) ?></strong>
                  <div class="small mono text-muted"><?= e($rec['lrn']) ?></div>
                </td>
                <td>Batch <?= (int) $rec['batch_year'] ?> &bull; <?= e($rec['shs_strand'] ?: 'JHS') ?></td>
                <td><span class="badge badge-navy"><?= e(k12_exit_label($rec['k12_exit'])) ?></span></td>
                <td><?= e($rec['institution_or_company'] ?? '—') ?></td>
                <td><?= e($rec['course_or_job_title'] ?? '—') ?></td>
                <td>
                  <?php if ($rec['is_strand_aligned'] === null): ?>
                    <span class="badge badge-muted">Undetermined</span>
                  <?php elseif ((int) $rec['is_strand_aligned'] === 1): ?>
                    <span class="badge badge-success">Aligned</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Not Aligned</span>
                  <?php endif; ?>
                </td>
                <td><a href="<?= e(url('/coordinator/tracer/' . (int) $rec['tracer_id'])) ?>" class="btn btn-sm btn-outline">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!window.DTechCharts) return;
  const dist = <?= json_encode($metrics['exit_distribution'] ?? []) ?>;
  const strands = <?= json_encode($strandBreakdown) ?>;

  DTechCharts.renderDoughnut('strandPageDoughnut', dist, (exitKey) => {
    const u = new URL(window.location.href);
    u.searchParams.set('k12_exit', exitKey);
    window.location.href = u.toString();
  });

  const barItems = strands
    .filter((s) => Number(s.determined_count || 0) > 0)
    .map((s) => ({
      label: s.strand_code,
      subLabel: `${s.aligned_count} aligned of ${s.determined_count} determined`,
      value: s.alignment_rate,
      suffix: '%',
      color: 'linear-gradient(90deg, #000098, #0d8a52)',
    }));
  DTechCharts.renderHorizontalBars('strandPageBars', barItems, {
    maxValue: 100,
    suffix: '%',
    emptyTitle: 'No Determined Strand Alignment Records Yet',
  });
});
</script>
