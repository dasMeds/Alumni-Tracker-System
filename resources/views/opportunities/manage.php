<?php
declare(strict_types=1);

$opp = $editingOpp ?? [];
$ann = $editingAnn ?? [];
?>
<div class="page-header">
  <div>
    <h1>Manage Opportunities &amp; Alumni Announcements</h1>
    <p>Publish scholarships, local job openings, reunion notices, and official school bulletins.</p>
  </div>
  <a href="<?= e(url('/opportunities')) ?>" class="btn btn-outline">Preview Alumni Portal</a>
</div>

<div class="grid-2">
  <!-- Publish / Edit Opportunity -->
  <div class="card">
    <div class="card-header">
      <h2><?= !empty($opp) ? 'Edit Opportunity Post' : 'Publish Scholarship / Job / Reunion' ?></h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/opportunities/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="opp_id" value="<?= (int) ($opp['opp_id'] ?? 0) ?>">

        <div class="form-grid">
          <div class="form-group col-span-2">
            <label class="form-label">Post Title <span class="req">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= e($opp['title'] ?? '') ?>" required placeholder="e.g. CHED Merit Scholarship / Junior Technician Opening">
          </div>
          <div class="form-group">
            <label class="form-label">Category <span class="req">*</span></label>
            <?php $oc = $opp['category'] ?? 'Scholarship'; ?>
            <select name="category" class="form-select">
              <option value="Scholarship" <?= $oc === 'Scholarship' ? 'selected' : '' ?>>Scholarship Opportunity</option>
              <option value="Job_Opening" <?= $oc === 'Job_Opening' ? 'selected' : '' ?>>Local Job Opening</option>
              <option value="Reunion" <?= $oc === 'Reunion' ? 'selected' : '' ?>>Alumni Reunion</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <?php $os = $opp['status'] ?? 'Published'; ?>
            <select name="status" class="form-select">
              <option value="Published" <?= $os === 'Published' ? 'selected' : '' ?>>Published</option>
              <option value="Draft" <?= $os === 'Draft' ? 'selected' : '' ?>>Draft</option>
              <option value="Archived" <?= $os === 'Archived' ? 'selected' : '' ?>>Archived</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Partner Organization / Company</label>
            <input type="text" name="organization" class="form-control" value="<?= e($opp['organization'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Location</label>
            <input type="text" name="location" class="form-control" value="<?= e($opp['location'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Publication Date <span class="req">*</span></label>
            <input type="date" name="publication_date" class="form-control" value="<?= e($opp['publication_date'] ?? date('Y-m-d')) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Expiration Date</label>
            <input type="date" name="expiration_date" class="form-control" value="<?= e($opp['expiration_date'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Application Link (URL)</label>
            <input type="url" name="application_link" class="form-control" value="<?= e($opp['application_link'] ?? '') ?>" placeholder="https://...">
          </div>
          <div class="form-group">
            <label class="form-label">Contact Information</label>
            <input type="text" name="contact_information" class="form-control" value="<?= e($opp['contact_information'] ?? '') ?>" placeholder="Email or phone">
          </div>
          <div class="form-group col-span-2">
            <label class="form-label">Description &amp; Qualifications <span class="req">*</span></label>
            <textarea name="description" rows="3" class="form-control" required><?= e($opp['description'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary"><?= !empty($opp) ? 'Update Opportunity' : 'Publish Opportunity' ?></button>
          <?php if (!empty($opp)): ?>
            <a href="<?= e(url('/opportunities/manage')) ?>" class="btn btn-outline">Cancel Edit</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Publish / Edit School Announcement -->
  <div class="card">
    <div class="card-header">
      <h2><?= !empty($ann) ? 'Edit School Bulletin' : 'Publish School Announcement / Update' ?></h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/announcements/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="announcement_id" value="<?= (int) ($ann['announcement_id'] ?? 0) ?>">

        <div class="form-grid">
          <div class="form-group col-span-2">
            <label class="form-label">Announcement Title <span class="req">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= e($ann['title'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Bulletin Category</label>
            <?php $ac = $ann['category'] ?? 'School_Announcement'; ?>
            <select name="category" class="form-select">
              <option value="School_Announcement" <?= $ac === 'School_Announcement' ? 'selected' : '' ?>>School Announcement</option>
              <option value="Important_Update" <?= $ac === 'Important_Update' ? 'selected' : '' ?>>Important Alumni Update</option>
              <option value="Bulletin" <?= $ac === 'Bulletin' ? 'selected' : '' ?>>General Bulletin</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Target Audience</label>
            <?php $aud = $ann['audience'] ?? 'All'; ?>
            <select name="audience" class="form-select">
              <option value="All" <?= $aud === 'All' ? 'selected' : '' ?>>All Alumni</option>
              <option value="SHS_Graduate" <?= $aud === 'SHS_Graduate' ? 'selected' : '' ?>>SHS Graduates</option>
              <option value="JHS_Completer" <?= $aud === 'JHS_Completer' ? 'selected' : '' ?>>JHS Completers</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Office / Organization</label>
            <input type="text" name="organization" class="form-control" value="<?= e($ann['organization'] ?? 'Guidance & Alumni Office') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Contact Info</label>
            <input type="text" name="contact_information" class="form-control" value="<?= e($ann['contact_information'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Publication Date</label>
            <input type="date" name="publication_date" class="form-control" value="<?= e($ann['publication_date'] ?? date('Y-m-d')) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Expiration Date</label>
            <input type="date" name="expiration_date" class="form-control" value="<?= e($ann['expiration_date'] ?? '') ?>">
          </div>
          <div class="form-group col-span-2">
            <label class="form-label">Content <span class="req">*</span></label>
            <textarea name="content" rows="3" class="form-control" required><?= e($ann['content'] ?? '') ?></textarea>
          </div>
          <div class="form-group col-span-2">
            <label class="d-flex align-center gap-1">
              <input type="checkbox" name="is_pinned" value="1" <?= !empty($ann['is_pinned']) ? 'checked' : '' ?>>
              <span>Pin this bulletin at the top of the portal</span>
            </label>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-gold"><?= !empty($ann) ? 'Update Bulletin' : 'Publish Bulletin' ?></button>
          <?php if (!empty($ann)): ?>
            <a href="<?= e(url('/opportunities/manage')) ?>" class="btn btn-outline">Cancel Edit</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Existing Opportunities Table -->
<div class="card">
  <div class="card-header"><h2>Published &amp; Archived Opportunities</h2></div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($opportunities)): ?>
      <div class="empty-state"><h3>No Opportunities Created Yet</h3></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>Title</th><th>Category</th><th>Organization</th><th>Dates</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($opportunities as $item): ?>
              <tr>
                <td><strong><?= e($item['title']) ?></strong></td>
                <td><span class="badge badge-navy"><?= e(str_replace('_', ' ', (string) $item['category'])) ?></span></td>
                <td><?= e($item['organization'] ?? '—') ?></td>
                <td class="small"><?= e($item['publication_date']) ?> &rarr; <?= e($item['expiration_date'] ?? 'Open') ?></td>
                <td>
                  <span class="badge <?= $item['status'] === 'Published' ? 'badge-success' : ($item['status'] === 'Expired' ? 'badge-danger' : 'badge-muted') ?>">
                    <?= e($item['status']) ?>
                  </span>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= e(url('/opportunities/manage?edit_opp=' . (int) $item['opp_id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                    <?php if ($item['status'] !== 'Archived'): ?>
                      <form method="post" action="<?= e(url('/opportunities/' . (int) $item['opp_id'] . '/status')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="Archived">
                        <button type="submit" class="btn btn-sm btn-danger">Archive</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Existing Announcements Table -->
<div class="card">
  <div class="card-header"><h2>School Bulletins &amp; Announcements</h2></div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($announcements)): ?>
      <div class="empty-state"><h3>No Announcements Created Yet</h3></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>Title</th><th>Category</th><th>Audience</th><th>Published</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($announcements as $item): ?>
              <tr>
                <td><strong><?= e($item['title']) ?></strong></td>
                <td><?= e(str_replace('_', ' ', (string) $item['category'])) ?></td>
                <td><?= e($item['audience']) ?></td>
                <td class="small"><?= e($item['publication_date']) ?></td>
                <td><span class="badge badge-navy"><?= e($item['publication_status']) ?></span></td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= e(url('/opportunities/manage?edit_ann=' . (int) $item['announcement_id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                    <?php if ($item['publication_status'] !== 'Archived'): ?>
                      <form method="post" action="<?= e(url('/announcements/' . (int) $item['announcement_id'] . '/status')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="Archived">
                        <button type="submit" class="btn btn-sm btn-danger">Archive</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
