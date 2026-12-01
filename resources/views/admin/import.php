<div class="page-header">
  <div>
    <h1>Grade 10 &amp; Grade 12 Batch Importer</h1>
    <p>Upload JHS completer and SHS graduate rosters (.csv or .xlsx), map columns, validate LRNs, and commit clean records.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/admin/import/template/csv')) ?>" class="btn btn-outline">Download CSV Template</a>
    <a href="<?= e(url('/admin/import/template/xlsx')) ?>" class="btn btn-gold">Download Excel Template</a>
  </div>
</div>

<?php if (!empty($importSummary)): ?>
  <div class="card" style="border-left:5px solid var(--success);">
    <div class="card-body">
      <h3 class="text-success mb-1">Batch Import Summary</h3>
      <p class="mb-2">
        Processed <strong><?= (int) $importSummary['total'] ?></strong> rows:
        <strong class="text-success"><?= (int) $importSummary['inserted'] ?> imported</strong>,
        <strong class="text-danger"><?= (int) $importSummary['failed'] ?> skipped/invalid</strong>
        (<?= (int) $importSummary['duplicates'] ?> duplicate LRNs prevented).
      </p>
      <?php if (!empty($importSummary['error_report_file'])): ?>
        <a href="<?= e(url('/admin/import/errors/' . $importSummary['error_report_file'])) ?>" class="btn btn-sm btn-danger">
          Download Skipped Rows Error Report (CSV)
        </a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($pendingImport)): ?>
  <div class="card">
    <div class="card-header">
      <h2>Step 1: Upload Graduate Roster (.csv or .xlsx)</h2>
      <span class="badge badge-navy">Duplicate LRN Protection Active</span>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/import/preview')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Select CSV or Excel (.xlsx) File <span class="req">*</span></label>
          <input type="file" name="roster_file" id="rosterFileInput" class="form-control" accept=".csv,.xlsx" required>
          <span class="form-hint" id="selectedFileName"></span>
          <span class="form-hint">
            Required fields: <code>lrn</code> (12 digits), graduate name, <code>batch_year</code>, <code>exit_level</code> (<code>JHS_Completer</code> or <code>SHS_Graduate</code>), and <code>shs_strand</code> for SHS graduates.
            Imported alumni receive initial password <code>DTech@&lt;last 6 digits of LRN&gt;</code> and are prompted to change it upon first login.
          </span>
        </div>
        <button type="submit" class="btn btn-primary">Upload &amp; Preview Records</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <?php
    $headers = $pendingImport['headers'] ?? [];
    $mapping = $pendingImport['mapping'] ?? [];
    $validRows = $pendingImport['valid'] ?? [];
    $invalidRows = $pendingImport['invalid'] ?? [];
  ?>
  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Uploaded File</div>
      <div class="kpi-value" style="font-size:1.1rem;word-break:break-all;"><?= e($pendingImport['original_name']) ?></div>
      <div class="kpi-sub"><?= (int) $pendingImport['total_rows'] ?> data rows detected</div>
    </div>
    <div class="kpi-card accent-success">
      <div class="kpi-label">Valid Records Ready</div>
      <div class="kpi-value text-success"><?= count($validRows) ?></div>
      <div class="kpi-sub">Passed LRN, batch, strand &amp; email checks</div>
    </div>
    <div class="kpi-card accent-danger">
      <div class="kpi-label">Invalid / Skipped Rows</div>
      <div class="kpi-value text-danger"><?= count($invalidRows) ?></div>
      <div class="kpi-sub"><?= (int) ($pendingImport['duplicate_count'] ?? 0) ?> duplicate LRNs blocked</div>
    </div>
  </div>

  <!-- Step 2 & 3: Spreadsheet Preview + Column Mapping -->
  <div class="card">
    <div class="card-header">
      <h2>Step 2: Map Spreadsheet Columns to Database Fields</h2>
      <form method="post" action="<?= e(url('/admin/import/cancel')) ?>" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-outline">Cancel &amp; Upload Another File</button>
      </form>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/import/validate')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid-3">
          <?php foreach ($mappableFields as $dbField => $label): ?>
            <div class="form-group">
              <label class="form-label"><?= e($label) ?></label>
              <select name="mapping[<?= e($dbField) ?>]" class="form-select">
                <option value="">— Not Mapped —</option>
                <?php foreach ($headers as $idx => $hText): ?>
                  <option value="<?= (int) $idx ?>" <?= (isset($mapping[$dbField]) && (int) $mapping[$dbField] === (int) $idx) ? 'selected' : '' ?>>
                    Col <?= (int) $idx + 1 ?>: <?= e($hText) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-outline">Re-Validate Mapped Columns</button>
      </form>

      <?php if (!empty($pendingImport['preview_rows'])): ?>
        <h3 class="mt-3 mb-1" style="font-size:0.92rem;">Raw File Preview (First <?= count($pendingImport['preview_rows']) ?> Rows)</h3>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>Row #</th>
                <?php foreach ($headers as $h): ?>
                  <th><?= e($h) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingImport['preview_rows'] as $rNum => $rCols): ?>
                <tr>
                  <td class="mono"><?= (int) $rNum ?></td>
                  <?php foreach ($headers as $cIdx => $_): ?>
                    <td><?= e($rCols[$cIdx] ?? '') ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Step 3: Validation Results & Confirm Import -->
  <div class="card">
    <div class="card-header">
      <div class="d-flex gap-2 align-center flex-wrap">
        <button type="button" class="btn btn-sm btn-primary" data-import-tab="valid">
          Valid Records (<?= count($validRows) ?>)
        </button>
        <button type="button" class="btn btn-sm btn-outline" data-import-tab="invalid">
          Invalid / Duplicate Records (<?= count($invalidRows) ?>)
        </button>
      </div>

      <div class="d-flex gap-2 align-center flex-wrap">
        <?php if (!empty($pendingImport['error_report_file'])): ?>
          <a href="<?= e(url('/admin/import/errors/' . $pendingImport['error_report_file'])) ?>" class="btn btn-sm btn-danger">
            Download Error Report CSV
          </a>
        <?php endif; ?>
        <?php if (count($validRows) > 0): ?>
          <form method="post" action="<?= e(url('/admin/import/confirm')) ?>" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-gold" data-confirm="Import <?= count($validRows) ?> validated alumni records into the registry?">
              Confirm &amp; Import <?= count($validRows) ?> Valid Records
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="card-body" style="padding:0;">
      <div data-import-pane="valid" style="display:block;">
        <?php if (empty($validRows)): ?>
          <div class="empty-state">
            <h3>No Valid Records Found</h3>
            <p>Check your column mappings above or inspect the Invalid Records tab for details.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>Row</th>
                  <th>LRN</th>
                  <th>Full Name</th>
                  <th>Batch</th>
                  <th>Exit Level</th>
                  <th>SHS Strand</th>
                  <th>Email</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (array_slice($validRows, 0, 100) as $vr): ?>
                  <tr>
                    <td class="mono"><?= (int) $vr['row_number'] ?></td>
                    <td class="mono fw-semibold"><?= e($vr['lrn']) ?></td>
                    <td><?= e($vr['full_name']) ?></td>
                    <td><?= (int) $vr['batch_year'] ?></td>
                    <td><span class="badge badge-navy"><?= e($vr['exit_level']) ?></span></td>
                    <td><?= e($vr['shs_strand'] ?? '—') ?></td>
                    <td><?= e($vr['email'] ?? '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div data-import-pane="invalid" style="display:none;">
        <?php if (empty($invalidRows)): ?>
          <div class="empty-state">
            <h3 class="text-success">Zero Validation Errors!</h3>
            <p>Every row in your uploaded roster passed validation.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>Row</th>
                  <th>LRN</th>
                  <th>Full Name</th>
                  <th>Batch</th>
                  <th>Exit Level / Strand</th>
                  <th>Detected Validation Issues</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($invalidRows as $ir): ?>
                  <tr>
                    <td class="mono"><?= (int) $ir['row_number'] ?></td>
                    <td class="mono"><?= e($ir['lrn'] ?: 'Missing') ?></td>
                    <td><?= e($ir['full_name'] ?: 'Missing') ?></td>
                    <td><?= e($ir['batch_year_raw'] ?: 'Missing') ?></td>
                    <td><?= e($ir['exit_level'] ?: '—') ?> <?= !empty($ir['shs_strand']) ? '(' . e($ir['shs_strand']) . ')' : '' ?></td>
                    <td class="text-danger small fw-semibold"><?= e(implode(' • ', $ir['errors'] ?? [])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Recent Import History -->
<div class="card">
  <div class="card-header">
    <h2>Batch Import Execution History</h2>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($importLogs)): ?>
      <div class="empty-state">
        <h3>No Batch Imports Recorded Yet</h3>
        <p>Completed roster imports will be logged here for ICT audit tracking.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Filename</th>
              <th>Administrator</th>
              <th>Total</th>
              <th>Imported</th>
              <th>Skipped</th>
              <th>Duplicates</th>
              <th>Error Report</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($importLogs as $log): ?>
              <tr>
                <td class="small"><?= e(date('M d, Y g:i A', strtotime((string) $log['imported_at']))) ?></td>
                <td class="fw-semibold"><?= e($log['uploaded_filename']) ?></td>
                <td><?= e($log['admin_name'] ?? 'Admin') ?></td>
                <td><?= (int) $log['total_records'] ?></td>
                <td class="text-success fw-bold"><?= (int) $log['successful_records'] ?></td>
                <td class="text-danger"><?= (int) $log['failed_records'] ?></td>
                <td><?= (int) $log['duplicate_records'] ?></td>
                <td>
                  <?php if (!empty($log['error_report_file'])): ?>
                    <a href="<?= e(url('/admin/import/errors/' . $log['error_report_file'])) ?>" class="btn btn-sm btn-outline">CSV</a>
                  <?php else: ?>
                    <span class="small text-muted">None</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
