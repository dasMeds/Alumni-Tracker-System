<div class="page-header">
  <div>
    <h1>Scholarships, Job Openings, Reunions &amp; Announcements</h1>
    <p>Verified career opportunities, college scholarships, batch reunions, and official school updates.</p>
  </div>
  <?php if (in_array(current_auth()['role'] ?? '', ['admin', 'coordinator'], true)): ?>
    <a href="<?= e(url('/opportunities/manage')) ?>" class="btn btn-gold">Manage Portal Posts</a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/opportunities')) ?>" class="filter-bar">
  <div class="filter-field" style="flex:2 1 220px;">
    <label>Search Keyword</label>
    <input type="text" name="q" class="form-control" value="<?= e($searchQuery ?? '') ?>" placeholder="Search title, company, or scholarship...">
  </div>
  <div class="filter-field">
    <label>Category</label>
    <select name="category" class="form-select">
      <option value="">All Categories</option>
      <option value="Scholarship" <?= ($selectedCategory ?? '') === 'Scholarship' ? 'selected' : '' ?>>Scholarship Opportunities</option>
      <option value="Job_Opening" <?= ($selectedCategory ?? '') === 'Job_Opening' ? 'selected' : '' ?>>Local Job Openings</option>
      <option value="Reunion" <?= ($selectedCategory ?? '') === 'Reunion' ? 'selected' : '' ?>>Alumni Reunions</option>
      <option value="School_Announcement" <?= ($selectedCategory ?? '') === 'School_Announcement' ? 'selected' : '' ?>>School Announcements</option>
      <option value="Important_Update" <?= ($selectedCategory ?? '') === 'Important_Update' ? 'selected' : '' ?>>Important Alumni Updates</option>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/opportunities')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<?php if (!empty($announcements)): ?>
  <h2 class="mb-2" style="font-size:1.15rem;color:var(--navy);">School Bulletins &amp; Important Updates</h2>
  <div class="grid-2 mb-3">
    <?php foreach ($announcements as $ann): ?>
      <div class="card" style="margin-bottom:0;border-left:4px solid var(--navy);">
        <div class="card-body">
          <div class="d-flex justify-between align-center mb-1 flex-wrap gap-1">
            <div class="d-flex gap-1 align-center">
              <?php if (!empty($ann['is_pinned'])): ?>
                <span class="badge badge-gold">Pinned</span>
              <?php endif; ?>
              <span class="badge badge-navy"><?= e(str_replace('_', ' ', (string) $ann['category'])) ?></span>
            </div>
            <?php if ($ann['publication_status'] === 'Expired'): ?>
              <span class="badge badge-danger">Expired</span>
            <?php else: ?>
              <span class="small text-muted">Posted <?= e($ann['publication_date']) ?></span>
            <?php endif; ?>
          </div>
          <h3 style="font-size:1.05rem;"><?= e($ann['title']) ?></h3>
          <p class="small text-muted" style="white-space:pre-line;"><?= e($ann['content']) ?></p>
          <div class="small text-muted">
            <?php if (!empty($ann['organization'])): ?><strong>Office:</strong> <?= e($ann['organization']) ?> &bull; <?php endif; ?>
            <?php if (!empty($ann['location'])): ?><strong>Location:</strong> <?= e($ann['location']) ?> &bull; <?php endif; ?>
            <?php if (!empty($ann['contact_information'])): ?><strong>Contact:</strong> <?= e($ann['contact_information']) ?><?php endif; ?>
          </div>
          <?php if (!empty($ann['application_link']) && $ann['publication_status'] !== 'Expired'): ?>
            <div class="mt-2">
              <a href="<?= e($ann['application_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">Open Link &nearr;</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="mb-2" style="font-size:1.15rem;color:var(--navy);">Scholarships, Local Job Openings &amp; Reunions</h2>
<?php if (empty($opportunities)): ?>
  <div class="card">
    <div class="empty-state">
      <h3>No Matching Opportunities</h3>
      <p>New scholarship programs, job openings, and batch reunion notices will appear here when published.</p>
    </div>
  </div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($opportunities as $opp): ?>
      <div class="card opp-card cat-<?= e($opp['category']) ?>" style="margin-bottom:0;">
        <div class="card-body">
          <div class="d-flex justify-between align-center mb-1 flex-wrap gap-1">
            <span class="badge <?= $opp['category'] === 'Scholarship' ? 'badge-gold' : ($opp['category'] === 'Job_Opening' ? 'badge-success' : 'badge-navy') ?>">
              <?= e(str_replace('_', ' ', (string) $opp['category'])) ?>
            </span>
            <?php if ($opp['status'] === 'Expired'): ?>
              <span class="badge badge-danger">Expired</span>
            <?php elseif (!empty($opp['expiration_date'])): ?>
              <span class="badge badge-muted">Valid until <?= e($opp['expiration_date']) ?></span>
            <?php endif; ?>
          </div>

          <h3 style="font-size:1.08rem;"><?= e($opp['title']) ?></h3>
          <?php if (!empty($opp['organization']) || !empty($opp['location'])): ?>
            <div class="small fw-semibold text-navy mb-1">
              <?= e($opp['organization'] ?? '') ?><?= !empty($opp['location']) ? ' • ' . e($opp['location']) : '' ?>
            </div>
          <?php endif; ?>

          <p class="small text-muted" style="white-space:pre-line;"><?= e($opp['description']) ?></p>

          <div class="d-flex justify-between align-center flex-wrap gap-2 mt-2">
            <div class="small text-muted">
              <?php if (!empty($opp['contact_information'])): ?>
                <strong>Contact:</strong> <?= e($opp['contact_information']) ?>
              <?php endif; ?>
            </div>
            <?php if (!empty($opp['application_link']) && $opp['status'] !== 'Expired'): ?>
              <a href="<?= e($opp['application_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">
                Apply / Learn More &nearr;
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
