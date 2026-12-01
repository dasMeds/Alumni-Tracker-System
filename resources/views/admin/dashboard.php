<div class="page-header">
  <div>
    <h1>School ICT Administrator Dashboard</h1>
    <p>Centralized overview of alumni registry health, K–12 Four Exits analytics, batch imports, and system governance.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/admin/import')) ?>" class="btn btn-gold">Batch Importer (G10/G12)</a>
    <a href="<?= e(url('/admin/alumni/create')) ?>" class="btn btn-primary">+ Add Graduate</a>
    <a href="<?= e(url('/reports')) ?>" class="btn btn-outline">SGC Reports</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Active Staff Accounts</div>
    <div class="kpi-value"><?= (int) ($sysStats['staff_total'] ?? 0) ?></div>
    <div class="kpi-sub">ICT Admins &amp; Career Coordinators</div>
  </div>
  <div class="kpi-card accent-success">
    <div class="kpi-label">Active Graduate Accounts</div>
    <div class="kpi-value"><?= number_format((int) ($sysStats['active_alumni'] ?? 0)) ?></div>
    <div class="kpi-sub"><?= (int) ($sysStats['inactive_or_archived'] ?? 0) ?> inactive/archived</div>
  </div>
  <div class="kpi-card <?= !empty($sysStats['pending_resets']) ? 'accent-danger' : '' ?>">
    <div class="kpi-label">Password Reset Requests</div>
    <div class="kpi-value"><?= (int) ($sysStats['pending_resets'] ?? 0) ?></div>
    <div class="kpi-sub">
      <?php if (!empty($sysStats['pending_resets'])): ?>
        <a href="<?= e(url('/admin/alumni?reset_requested=1')) ?>">Review pending requests &rarr;</a>
      <?php else: ?>
        Zero pending requests
      <?php endif; ?>
    </div>
  </div>
  <div class="kpi-card accent-gold">
    <div class="kpi-label">Database Architecture</div>
    <div class="kpi-value" style="font-size:1.15rem;">Connected</div>
    <div class="kpi-sub mono">jhs_shs_alumni_tracking</div>
  </div>
</div>

<!-- Dashboard Analytics Filter Bar -->
<form method="get" action="<?= e(url('/admin/dashboard')) ?>" class="filter-bar">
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
    <button type="submit" class="btn btn-primary">Update Analytics</button>
    <a href="<?= e(url('/admin/dashboard')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<?php require BASE_PATH . '/resources/views/components/analytics_widgets.php'; ?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Latest System Activities</h2>
      <a href="<?= e(url('/admin/audit-logs')) ?>" class="btn btn-sm btn-outline">All Audit Logs</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($sysStats['recent_audits'])): ?>
        <div class="empty-state"><h3>No Recent Activities</h3></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr><th>Time</th><th>Actor</th><th>Action</th><th>Details</th></tr>
            </thead>
            <tbody>
              <?php foreach ($sysStats['recent_audits'] as $a): ?>
                <tr>
                  <td class="small text-muted"><?= e(date('M d H:i', strtotime((string) $a['created_at']))) ?></td>
                  <td><?= e($a['actor_name'] ?? 'System') ?></td>
                  <td><span class="badge badge-navy mono"><?= e($a['action_type']) ?></span></td>
                  <td class="small"><?= e($a['details'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Recent Batch Roster Imports</h2>
      <a href="<?= e(url('/admin/import')) ?>" class="btn btn-sm btn-outline">Open Importer</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($sysStats['recent_imports'])): ?>
        <div class="empty-state">
          <h3>No Roster Imports Yet</h3>
          <p>Use the Batch Importer to upload Grade 10 and Grade 12 rosters.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr><th>Date</th><th>File</th><th>Imported</th><th>Failed</th></tr>
            </thead>
            <tbody>
              <?php foreach ($sysStats['recent_imports'] as $imp): ?>
                <tr>
                  <td class="small"><?= e(date('M d, Y', strtotime((string) $imp['imported_at']))) ?></td>
                  <td><?= e($imp['uploaded_filename']) ?></td>
                  <td class="text-success fw-bold"><?= (int) $imp['successful_records'] ?></td>
                  <td class="text-danger"><?= (int) $imp['failed_records'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
