<div class="page-header">
  <div>
    <h1>Missing / Nonrespondent Alumni (Survey Year <?= (int) $surveyYear ?>)</h1>
    <p>Identify active graduates who have not yet submitted their <?= (int) $surveyYear ?> tracer response and send follow-up notifications.</p>
  </div>
  <?php if (!empty($pager['items'])): ?>
    <form method="post" action="<?= e(url('/coordinator/non-respondents/remind')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="survey_year" value="<?= (int) $surveyYear ?>">
      <button type="submit" class="btn btn-gold" data-confirm="Send in-app tracer survey reminders to all <?= (int) $pager['total'] ?> nonrespondent alumni for <?= (int) $surveyYear ?>?">
        Notify All <?= (int) $pager['total'] ?> Nonrespondents
      </button>
    </form>
  <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/coordinator/non-respondents')) ?>" class="filter-bar">
  <div class="filter-field">
    <label>Survey Year</label>
    <input type="number" name="survey_year" class="form-control" value="<?= (int) $surveyYear ?>">
  </div>
  <div class="filter-field" style="flex:2 1 200px;">
    <label>Search Name / LRN</label>
    <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Graduate name or LRN...">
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
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/coordinator/non-respondents')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-body" style="padding:0;">
    <?php if (empty($pager['items'])): ?>
      <div class="empty-state">
        <h3 class="text-success">100% Participation Achieved for Current Filter!</h3>
        <p>Every active alumnus matching these criteria has submitted a <?= (int) $surveyYear ?> tracer survey.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>LRN</th>
              <th>Graduate Name</th>
              <th>Batch Year</th>
              <th>Exit Level &amp; Strand</th>
              <th>Email / Contact</th>
              <th>Last Portal Sign-In</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pager['items'] as $item): ?>
              <tr>
                <td class="mono fw-semibold"><?= e($item['lrn']) ?></td>
                <td><strong><?= e($item['full_name']) ?></strong></td>
                <td>Batch <?= (int) $item['batch_year'] ?></td>
                <td>
                  <?= e(exit_level_label($item['exit_level'])) ?>
                  <?= !empty($item['shs_strand']) ? ' (' . e($item['shs_strand']) . ')' : '' ?>
                </td>
                <td class="small">
                  <?= e($item['email'] ?? 'No email') ?><br>
                  <span class="text-muted"><?= e($item['contact_no'] ?? '') ?></span>
                </td>
                <td class="small text-muted"><?= e($item['last_login'] ?? 'Never') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!empty($pager['items'])): ?>
    <div class="card-footer">
      <?php $baseUrl = '/coordinator/non-respondents'; require BASE_PATH . '/resources/views/components/pagination.php'; ?>
    </div>
  <?php endif; ?>
</div>
