<div class="page-header">
  <div>
    <h1>Welcome back, <?= e($alumnus['full_name']) ?>!</h1>
    <p>
      Batch <?= (int) $alumnus['batch_year'] ?> &bull;
      <?= e(exit_level_label($alumnus['exit_level'])) ?>
      <?= !empty($alumnus['shs_strand']) ? ' (' . e($alumnus['shs_strand']) . ' Strand)' : '' ?>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/alumni/tracer')) ?>" class="btn btn-gold">
      <?= !empty($currentTracer) ? "Update {$activeYear} Tracer Survey" : "Complete {$activeYear} Tracer Survey" ?>
    </a>
    <a href="<?= e(url('/alumni/profile')) ?>" class="btn btn-primary">Edit My Profile</a>
  </div>
</div>

<?php if (empty($currentTracer) && !empty($surveyOpen)): ?>
  <div class="alert alert-warning">
    <div>
      <strong>Annual Graduate Tracer Reminder (<?= (int) $activeYear ?>):</strong>
      You have not yet submitted your <?= (int) $activeYear ?> K–12 Four Exits Tracer Survey. Please take 2 minutes to share your current educational or career update!
    </div>
    <a href="<?= e(url('/alumni/tracer')) ?>" class="btn btn-sm btn-primary">Start Survey</a>
  </div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Profile Completion</div>
    <div class="kpi-value"><?= (int) $completionPercent ?>%</div>
    <div class="progress-track mt-2">
      <div class="progress-fill" style="width:<?= (int) $completionPercent ?>%;"></div>
    </div>
  </div>

  <div class="kpi-card <?= !empty($currentTracer) ? 'accent-success' : 'accent-gold' ?>">
    <div class="kpi-label"><?= (int) $activeYear ?> Tracer Survey Status</div>
    <div class="kpi-value" style="font-size:1.35rem;">
      <?= !empty($currentTracer) ? e($currentTracer['survey_status']) : 'Pending Submission' ?>
    </div>
    <div class="kpi-sub">
      <?= !empty($currentTracer) ? 'Updated ' . e(date('M d, Y', strtotime((string) $currentTracer['updated_at']))) : 'Survey window is open' ?>
    </div>
  </div>

  <div class="kpi-card">
    <div class="kpi-label">Latest Recorded Outcome</div>
    <div class="kpi-value" style="font-size:1.2rem;">
      <?= !empty($latestSubmission) ? e(k12_exit_label($latestSubmission['k12_exit'])) : 'Not Yet Recorded' ?>
    </div>
    <div class="kpi-sub">
      <?= !empty($latestSubmission['institution_or_company']) ? e($latestSubmission['institution_or_company']) : 'Submit tracer survey to update' ?>
    </div>
  </div>

  <div class="kpi-card">
    <div class="kpi-label">Directory Visibility</div>
    <div class="kpi-value" style="font-size:1.25rem;"><?= e(str_replace('_', ' ', (string) $alumnus['directory_visibility'])) ?></div>
    <div class="kpi-sub"><a href="<?= e(url('/alumni/profile')) ?>">Manage privacy &rarr;</a></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Latest School Announcements &amp; Bulletins</h2>
      <a href="<?= e(url('/opportunities?tab=announcements')) ?>" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="card-body">
      <?php if (empty($announcements)): ?>
        <div class="empty-state" style="padding:1.2rem;">
          <h3>No Active Announcements</h3>
          <p class="small">Official school bulletins and alumni updates will appear here.</p>
        </div>
      <?php else: ?>
        <?php foreach ($announcements as $ann): ?>
          <div style="padding-bottom:0.85rem;margin-bottom:0.85rem;border-bottom:1px solid var(--border);">
            <div class="d-flex justify-between align-center mb-1">
              <span class="badge badge-navy"><?= e(str_replace('_', ' ', (string) $ann['category'])) ?></span>
              <span class="small text-muted"><?= e($ann['publication_date']) ?></span>
            </div>
            <strong><?= e($ann['title']) ?></strong>
            <p class="small text-muted mt-1" style="margin-bottom:0;"><?= e(str_sub((string) $ann['content'], 0, 140)) ?><?= str_len((string) $ann['content']) > 140 ? '...' : '' ?></p>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Scholarships &amp; Career Opportunities</h2>
      <a href="<?= e(url('/opportunities')) ?>" class="btn btn-sm btn-outline">Explore Portal</a>
    </div>
    <div class="card-body">
      <?php $combinedOpps = array_slice(array_merge($scholarships, $jobs, $reunions), 0, 5); ?>
      <?php if (empty($combinedOpps)): ?>
        <div class="empty-state" style="padding:1.2rem;">
          <h3>No Active Listings Right Now</h3>
          <p class="small">Check back for college scholarships, local job openings, and batch reunions.</p>
        </div>
      <?php else: ?>
        <?php foreach ($combinedOpps as $opp): ?>
          <div style="padding-bottom:0.85rem;margin-bottom:0.85rem;border-bottom:1px solid var(--border);">
            <div class="d-flex justify-between align-center mb-1">
              <span class="badge <?= $opp['category'] === 'Scholarship' ? 'badge-gold' : ($opp['category'] === 'Job_Opening' ? 'badge-success' : 'badge-navy') ?>">
                <?= e(str_replace('_', ' ', (string) $opp['category'])) ?>
              </span>
              <?php if ($opp['status'] === 'Expired'): ?>
                <span class="badge badge-danger">Expired</span>
              <?php elseif (!empty($opp['expiration_date'])): ?>
                <span class="small text-muted">Until <?= e($opp['expiration_date']) ?></span>
              <?php endif; ?>
            </div>
            <strong><?= e($opp['title']) ?></strong>
            <div class="small text-muted"><?= e($opp['organization'] ?? '') ?><?= !empty($opp['location']) ? ' • ' . e($opp['location']) : '' ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
