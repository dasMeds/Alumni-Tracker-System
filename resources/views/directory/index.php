<div style="width:100%;max-width:1180px;margin:0 auto;">
  <div class="page-header">
    <div>
      <h1 style="<?= current_auth() === null ? 'color:#ffffff;' : '' ?>">Verified Alumni Directory</h1>
      <p style="<?= current_auth() === null ? 'color:rgba(255,255,255,0.85);' : '' ?>">
        Connect with fellow JHS completers and SHS graduates. Sensitive identifiers (such as LRNs and private contacts) are strictly protected.
      </p>
    </div>
  </div>

  <form method="get" action="<?= e(url('/directory')) ?>" class="filter-bar">
    <div class="filter-field" style="flex:2 1 220px;">
      <label>Search Graduate Name</label>
      <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Enter name...">
    </div>
    <div class="filter-field">
      <label>Batch Year</label>
      <select name="batch_year" class="form-select">
        <option value="">All Batches</option>
        <?php foreach ($batches as $b): ?>
          <option value="<?= (int) $b['batch_year'] ?>" <?= (string) ($filters['batch_year'] ?? '') === (string) $b['batch_year'] ? 'selected' : '' ?>>
            Class of <?= (int) $b['batch_year'] ?>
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
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="<?= e(url('/directory')) ?>" class="btn btn-outline">Reset</a>
    </div>
  </form>

  <?php if (empty($pager['items'])): ?>
    <div class="card">
      <div class="empty-state">
        <h3>No Directory Profiles Found</h3>
        <p>Only verified alumni who have opted into directory visibility appear here.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="directory-grid">
      <?php foreach ($pager['items'] as $item): ?>
        <div class="alumni-card">
          <div class="alumni-card-top">
            <img src="<?= e(url('/files/avatar/' . (int) $item['alumni_id'])) ?>" alt="<?= e($item['full_name']) ?>" class="alumni-avatar">
            <div>
              <h3 style="font-size:1rem;margin-bottom:0.2rem;"><?= e($item['full_name']) ?></h3>
              <div class="d-flex gap-1 flex-wrap">
                <span class="badge badge-navy">Batch <?= (int) $item['batch_year'] ?></span>
                <?php if ($item['exit_level'] === 'SHS_Graduate' && !empty($item['shs_strand'])): ?>
                  <span class="badge badge-gold"><?= e($item['shs_strand']) ?></span>
                <?php else: ?>
                  <span class="badge badge-muted">JHS Completer</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="small" style="flex:1;">
            <?php if (!empty($item['current_occupation_or_school'])): ?>
              <div class="fw-semibold text-navy"><?= e($item['current_occupation_or_school']) ?></div>
            <?php elseif (!empty($item['latest_role']) || !empty($item['latest_institution'])): ?>
              <div class="fw-semibold text-navy">
                <?= e($item['latest_role'] ?? k12_exit_label($item['latest_k12_exit'] ?? '')) ?>
                <?= !empty($item['latest_institution']) ? ' • ' . e($item['latest_institution']) : '' ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($item['public_bio'])): ?>
              <p class="text-muted mt-1" style="margin-bottom:0;"><?= e($item['public_bio']) ?></p>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card mt-3">
      <div class="card-body" style="padding:0.65rem 1.2rem;">
        <?php $baseUrl = '/directory'; require BASE_PATH . '/resources/views/components/pagination.php'; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
