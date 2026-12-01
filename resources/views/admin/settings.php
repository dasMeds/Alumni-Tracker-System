<div class="page-header">
  <div>
    <h1>System Configuration &amp; Database Backup</h1>
    <p>Configure school identity, annual tracer survey window, RA 10173 retention policies, report signatories, and SQL backups.</p>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>School, Survey Window &amp; Privacy Settings</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/settings')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group col-span-2">
            <label class="form-label">Official School Name</label>
            <input type="text" name="school_name" class="form-control" value="<?= e($settings['school_name'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">DepEd School ID</label>
            <input type="text" name="school_id" class="form-control" value="<?= e($settings['school_id'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Schools Division Office</label>
            <input type="text" name="school_division" class="form-control" value="<?= e($settings['school_division'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Region</label>
            <input type="text" name="school_region" class="form-control" value="<?= e($settings['school_region'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Guidance / ICT Contact Email</label>
            <input type="email" name="school_contact_email" class="form-control" value="<?= e($settings['school_contact_email'] ?? '') ?>">
          </div>
          <div class="form-group col-span-2">
            <label class="form-label">School Address</label>
            <input type="text" name="school_address" class="form-control" value="<?= e($settings['school_address'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Active Tracer Survey Year</label>
            <input type="number" name="active_survey_year" class="form-control" value="<?= e($settings['active_survey_year'] ?? date('Y')) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Data Retention Period (Years)</label>
            <input type="number" name="retention_years" class="form-control" min="1" max="50" value="<?= e($settings['retention_years'] ?? '10') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Survey Start Date</label>
            <input type="date" name="survey_start_date" class="form-control" value="<?= e($settings['survey_start_date'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Survey End Date</label>
            <input type="date" name="survey_end_date" class="form-control" value="<?= e($settings['survey_end_date'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Default Directory Visibility</label>
            <select name="default_directory_visibility" class="form-select">
              <?php $dv = $settings['default_directory_visibility'] ?? 'Alumni_Only'; ?>
              <option value="Alumni_Only" <?= $dv === 'Alumni_Only' ? 'selected' : '' ?>>Alumni Only</option>
              <option value="Public" <?= $dv === 'Public' ? 'selected' : '' ?>>Public</option>
              <option value="Hidden" <?= $dv === 'Hidden' ? 'selected' : '' ?>>Hidden</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Report Signatory — Prepared By</label>
            <input type="text" name="report_prepared_by" class="form-control" value="<?= e($settings['report_prepared_by'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Report Signatory — Reviewed By</label>
            <input type="text" name="report_reviewed_by" class="form-control" value="<?= e($settings['report_reviewed_by'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Report Signatory — Approved By</label>
            <input type="text" name="report_approved_by" class="form-control" value="<?= e($settings['report_approved_by'] ?? '') ?>">
          </div>

          <div class="form-group col-span-2">
            <label class="d-flex align-center gap-1 mb-1">
              <input type="checkbox" name="survey_open" value="1" <?= ($settings['survey_open'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span>Annual Graduate Tracer Survey is open for submissions</span>
            </label>
            <label class="d-flex align-center gap-1 mb-1">
              <input type="checkbox" name="allow_same_year_survey_update" value="1" <?= ($settings['allow_same_year_survey_update'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span>Allow graduates to update current-year responses (previous version archived automatically)</span>
            </label>
            <label class="d-flex align-center gap-1">
              <input type="checkbox" name="public_directory_enabled" value="1" <?= ($settings['public_directory_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span>Allow guests to browse profiles explicitly marked Public</span>
            </label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Save System Configuration</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Centralized Database Backup &amp; Recovery</h2>
      <span class="badge badge-gold">Stored Outside public/</span>
    </div>
    <div class="card-body">
      <p class="small text-muted">
        Generate an on-demand SQL snapshot of <code>jhs_shs_alumni_tracking</code> stored privately inside <code>storage/backups/</code> (excluded from Git via <code>.gitignore</code>).
      </p>

      <form method="post" action="<?= e(url('/admin/backups/create')) ?>" class="mb-3">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-gold">Generate SQL Backup Now</button>
      </form>

      <?php if (!empty($backups)): ?>
        <h3 style="font-size:0.95rem;" class="mb-1">Available Private Backups</h3>
        <div class="table-responsive mb-3">
          <table class="table">
            <thead>
              <tr>
                <th>Filename</th>
                <th>Size</th>
                <th>Created</th>
                <th>Download</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($backups as $bk): ?>
                <tr>
                  <td class="mono small"><?= e($bk['name']) ?></td>
                  <td class="small"><?= number_format(((int) $bk['size']) / 1024, 1) ?> KB</td>
                  <td class="small"><?= date('M d, Y g:i A', (int) $bk['mtime']) ?></td>
                  <td>
                    <a href="<?= e(url('/admin/backups/download/' . $bk['name'])) ?>" class="btn btn-sm btn-outline">Download</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <form method="post" action="<?= e(url('/admin/backups/restore')) ?>">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Restore From Stored Backup</label>
            <select name="backup_file" class="form-select" required>
              <?php foreach ($backups as $bk): ?>
                <option value="<?= e($bk['name']) ?>"><?= e($bk['name']) ?> (<?= date('Y-m-d H:i', (int) $bk['mtime']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-danger btn-sm" data-confirm="Restore the centralized database from the selected backup? Current records will be replaced.">
            Restore Selected Backup
          </button>
        </form>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Backups Created Yet</h3>
          <p>Click "Generate SQL Backup Now" above to create a snapshot before major imports or academic year rollovers.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
