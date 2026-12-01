<div class="page-header">
  <div>
    <h1>Graduate Tracer Survey Responses</h1>
    <p>Monitor, search, and filter annual K–12 Four Exits responses submitted by JHS completers and SHS graduates.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/coordinator/non-respondents')) ?>" class="btn btn-outline">View Missing / Nonrespondents</a>
    <a href="<?= e(url('/reports')) ?>" class="btn btn-gold">Export Reports</a>
  </div>
</div>

<form method="get" action="<?= e(url('/coordinator/tracer')) ?>" class="filter-bar">
  <div class="filter-field" style="flex:2 1 200px;">
    <label>Search Name / LRN / Institution</label>
    <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Graduate or institution...">
  </div>
  <div class="filter-field">
    <label>Survey Year</label>
    <input type="number" name="survey_year" class="form-control" value="<?= e($filters['survey_year'] ?? '') ?>" placeholder="All Years">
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
  <div class="filter-field">
    <label>K–12 Exit Category</label>
    <select name="k12_exit" class="form-select">
      <option value="">All Outcomes</option>
      <option value="Higher_Education" <?= ($filters['k12_exit'] ?? '') === 'Higher_Education' ? 'selected' : '' ?>>Higher Education</option>
      <option value="Employment" <?= ($filters['k12_exit'] ?? '') === 'Employment' ? 'selected' : '' ?>>Employment</option>
      <option value="Entrepreneurship" <?= ($filters['k12_exit'] ?? '') === 'Entrepreneurship' ? 'selected' : '' ?>>Entrepreneurship</option>
      <option value="Middle_Level_Skills" <?= ($filters['k12_exit'] ?? '') === 'Middle_Level_Skills' ? 'selected' : '' ?>>Middle-Level Skills</option>
      <option value="Unemployed" <?= ($filters['k12_exit'] ?? '') === 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Apply</button>
    <a href="<?= e(url('/coordinator/tracer')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-body" style="padding:0;">
    <?php if (empty($pager['items'])): ?>
      <div class="empty-state">
        <h3>No Tracer Responses Found</h3>
        <p>Adjust your filters or check the Nonrespondents list to send reminders.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Survey Yr</th>
              <th>Graduate &amp; LRN</th>
              <th>Batch &amp; Strand</th>
              <th>K–12 Outcome</th>
              <th>Institution / Company</th>
              <th>Program / Position</th>
              <th>Aligned</th>
              <th>Details</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pager['items'] as $row): ?>
              <tr>
                <td><strong><?= (int) $row['survey_year'] ?></strong></td>
                <td>
                  <strong><?= e($row['full_name']) ?></strong>
                  <div class="small mono text-muted"><?= e($row['lrn']) ?></div>
                </td>
                <td>
                  Batch <?= (int) $row['batch_year'] ?>
                  <div class="small text-muted"><?= e($row['shs_strand'] ?: 'JHS Completer') ?></div>
                </td>
                <td><span class="badge badge-navy"><?= e(k12_exit_label($row['k12_exit'])) ?></span></td>
                <td><?= e($row['institution_or_company'] ?? '—') ?></td>
                <td><?= e($row['course_or_job_title'] ?? '—') ?></td>
                <td>
                  <?php if ($row['is_strand_aligned'] === null): ?>
                    <span class="badge badge-muted">N/A</span>
                  <?php elseif ((int) $row['is_strand_aligned'] === 1): ?>
                    <span class="badge badge-success">Yes</span>
                  <?php else: ?>
                    <span class="badge badge-warning">No</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="<?= e(url('/coordinator/tracer/' . (int) $row['tracer_id'])) ?>" class="btn btn-sm btn-outline">Inspect</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!empty($pager['items'])): ?>
    <div class="card-footer">
      <?php $baseUrl = '/coordinator/tracer'; require BASE_PATH . '/resources/views/components/pagination.php'; ?>
    </div>
  <?php endif; ?>
</div>
