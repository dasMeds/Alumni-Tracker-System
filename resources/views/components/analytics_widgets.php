<?php
declare(strict_types=1);

$kpis = $metrics['kpis'] ?? [];
?>
<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Total Registered Alumni</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['total_alumni'] ?? 0)) ?></div>
    <div class="kpi-sub">Active verified graduates</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Total JHS Completers</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['total_jhs'] ?? 0)) ?></div>
    <div class="kpi-sub">Grade 10 completers</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Total SHS Graduates</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['total_shs'] ?? 0)) ?></div>
    <div class="kpi-sub">Grade 12 graduates</div>
  </div>
  <div class="kpi-card accent-gold">
    <div class="kpi-label">Tracer Respondents (<?= (int) $metrics['survey_year'] ?>)</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['respondents'] ?? 0)) ?></div>
    <div class="kpi-sub"><?= number_format((int) ($kpis['non_respondents'] ?? 0)) ?> nonrespondents</div>
  </div>
  <div class="kpi-card accent-success">
    <div class="kpi-label">Overall Response Rate</div>
    <div class="kpi-value text-success"><?= number_format((float) ($kpis['response_rate'] ?? 0), 1) ?>%</div>
    <div class="kpi-sub">Survey Year <?= (int) $metrics['survey_year'] ?></div>
  </div>
  <div class="kpi-card accent-gold">
    <div class="kpi-label">SHS Strand Alignment</div>
    <div class="kpi-value text-navy"><?= number_format((float) ($kpis['alignment_rate'] ?? 0), 1) ?>%</div>
    <div class="kpi-sub"><?= (int) ($kpis['aligned_count'] ?? 0) ?> of <?= (int) ($kpis['alignment_determined'] ?? 0) ?> determined</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Higher Education</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['higher_education'] ?? 0)) ?></div>
    <div class="kpi-sub">College / University</div>
  </div>
  <div class="kpi-card accent-success">
    <div class="kpi-label">Employment</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['employment'] ?? 0)) ?></div>
    <div class="kpi-sub">Public / Private / Overseas</div>
  </div>
  <div class="kpi-card accent-gold">
    <div class="kpi-label">Entrepreneurship</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['entrepreneurship'] ?? 0)) ?></div>
    <div class="kpi-sub">Business / Self-Employed</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Middle-Level Skills</div>
    <div class="kpi-value"><?= number_format((int) ($kpis['middle_level_skills'] ?? 0)) ?></div>
    <div class="kpi-sub">TESDA / Tech-Voc</div>
  </div>
  <div class="kpi-card accent-danger">
    <div class="kpi-label">Unemployed</div>
    <div class="kpi-value text-danger"><?= number_format((int) ($kpis['unemployed'] ?? 0)) ?></div>
    <div class="kpi-sub">Seeking support / transition</div>
  </div>
</div>

<!-- 7 Dynamic Visualizations -->
<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>1. K–12 Four Exits Distribution (<?= (int) $metrics['survey_year'] ?>)</h2>
      <span class="badge badge-navy">Click slice to inspect records</span>
    </div>
    <div class="card-body" id="chartExitDoughnut"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>2. Alumni Population by Batch Year</h2>
      <span class="badge badge-muted">JHS &amp; SHS Breakdown</span>
    </div>
    <div class="card-body" id="chartBatchPopulation"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>3. Graduate Outcomes by SHS Strand</h2>
      <a href="<?= e(url('/coordinator/analytics')) ?>" class="btn btn-sm btn-outline">Full Strand View</a>
    </div>
    <div class="card-body" id="chartStrandOutcomes"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>4. Survey Response Rate by Batch</h2>
    </div>
    <div class="card-body" id="chartBatchResponseRate"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>5. Survey Response Rate by SHS Strand</h2>
    </div>
    <div class="card-body" id="chartStrandResponseRate"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>6. SHS Strand Alignment Comparison</h2>
      <span class="badge badge-gold">Aligned / Determined %</span>
    </div>
    <div class="card-body" id="chartStrandAlignment"></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>7. Annual Graduate Outcome Trends Across Survey Years</h2>
  </div>
  <div class="card-body" id="chartAnnualTrends"></div>
</div>

<script type="application/json" id="dashboardMetricsPayload" data-tracer-url="<?= e(url('/coordinator/tracer')) ?>">
<?= json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>
