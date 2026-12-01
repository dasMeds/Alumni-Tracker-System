<div class="page-header">
  <div>
    <h1>Academic Batches &amp; DepEd SHS Strands</h1>
    <p>Configure graduation batch years and Senior High School tracks/strands available across registries and tracer surveys.</p>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Manage Academic Batch Years</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/academics/batch')) ?>" class="mb-3">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Batch Year <span class="req">*</span></label>
            <input type="number" name="batch_year" class="form-control" min="1995" max="<?= (int) date('Y') + 5 ?>" placeholder="e.g. 2027" required>
          </div>
          <div class="form-group">
            <label class="form-label">Academic Year Label</label>
            <input type="text" name="academic_year" class="form-control" placeholder="e.g. SY 2026-2027">
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" placeholder="Class of 2027">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="Active">Active</option>
              <option value="Archived">Archived</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Batch Year</button>
      </form>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Batch</th>
              <th>Academic Year</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($batches as $b): ?>
              <tr>
                <td><strong><?= (int) $b['batch_year'] ?></strong></td>
                <td><?= e($b['academic_year']) ?></td>
                <td>
                  <span class="badge <?= $b['status'] === 'Active' ? 'badge-success' : 'badge-muted' ?>"><?= e($b['status']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Manage DepEd SHS Strands</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/academics/strand')) ?>" class="mb-3">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Strand Code <span class="req">*</span></label>
            <input type="text" name="strand_code" class="form-control mono" placeholder="e.g. STEM or TVL-ICT" required>
          </div>
          <div class="form-group">
            <label class="form-label">Track <span class="req">*</span></label>
            <select name="track" class="form-select">
              <option value="Academic">Academic</option>
              <option value="TVL">TVL (Technical-Vocational-Livelihood)</option>
              <option value="Arts and Design">Arts and Design</option>
              <option value="Sports">Sports</option>
            </select>
          </div>
          <div class="form-group col-span-2">
            <label class="form-label">Full Strand Name <span class="req">*</span></label>
            <input type="text" name="strand_name" class="form-control" placeholder="Full strand title" required>
          </div>
          <div class="form-group col-span-2">
            <label class="d-flex align-center gap-1">
              <input type="checkbox" name="is_active" value="1" checked>
              <span>Active for new SHS graduate assignments</span>
            </label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Save SHS Strand</button>
      </form>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Track &amp; Strand Name</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($strands as $st): ?>
              <tr>
                <td class="mono fw-bold"><?= e($st['strand_code']) ?></td>
                <td>
                  <strong><?= e($st['track']) ?></strong>
                  <div class="small text-muted"><?= e($st['strand_name']) ?></div>
                </td>
                <td>
                  <span class="badge <?= !empty($st['is_active']) ? 'badge-success' : 'badge-muted' ?>">
                    <?= !empty($st['is_active']) ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
