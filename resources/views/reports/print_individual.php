<div class="no-print mb-2" style="text-align:right;">
  <a href="<?= e(url('/reports/alumni/' . (int) $alumnus['alumni_id'] . '?format=pdf')) ?>" class="btn btn-sm btn-gold">Download Individual PDF</a>
</div>

<div style="text-align:center;margin-bottom:1.2rem;">
  <h2 style="font-size:1.2rem;color:#000098;margin-bottom:0.2rem;">F. INDIVIDUAL ALUMNI TRACER RECORD</h2>
  <div class="small text-muted">Generated on <?= date('F d, Y g:i A') ?></div>
</div>

<div class="card">
  <div class="card-header"><h3>Verified Graduate Profile</h3></div>
  <div class="card-body">
    <dl class="review-dl">
      <dt>Full Name</dt><dd><strong><?= e($alumnus['full_name']) ?></strong></dd>
      <dt>DepEd LRN</dt><dd class="mono"><?= e($alumnus['lrn']) ?></dd>
      <dt>Batch Year</dt><dd>Class of <?= (int) $alumnus['batch_year'] ?></dd>
      <dt>Exit Level</dt><dd><?= e(exit_level_label($alumnus['exit_level'])) ?></dd>
      <dt>SHS Strand</dt><dd><?= e($alumnus['shs_strand'] ?: 'N/A (JHS Completer)') ?></dd>
      <dt>Contact / Email</dt><dd><?= e($alumnus['email'] ?: '—') ?> / <?= e($alumnus['contact_no'] ?: '—') ?></dd>
      <dt>Current Headline</dt><dd><?= e($alumnus['current_occupation_or_school'] ?: '—') ?></dd>
    </dl>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>Annual K–12 Four Exits Tracer History</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="table">
      <thead>
        <tr>
          <th>Survey Year</th>
          <th>K–12 Outcome</th>
          <th>Institution / Employer / Business</th>
          <th>Course / Position / Qualification</th>
          <th>Strand Aligned</th>
          <th>Date Recorded</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="6" style="text-align:center;padding:1.5rem;">No tracer survey submissions recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><strong><?= (int) $h['survey_year'] ?></strong></td>
              <td><?= e(k12_exit_label($h['k12_exit'])) ?></td>
              <td><?= e($h['institution_or_company'] ?? '—') ?></td>
              <td><?= e($h['course_or_job_title'] ?? '—') ?></td>
              <td>
                <?= $h['is_strand_aligned'] === null ? 'N/A' : ((int) $h['is_strand_aligned'] === 1 ? 'Aligned' : 'Not Aligned') ?>
              </td>
              <td><?= e(date('Y-m-d', strtotime((string) $h['updated_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="signatories">
  <div class="sig-box">
    <div class="small text-muted mb-2">Prepared by:</div>
    <div class="sig-line"><?= e($signatories['prepared_by']) ?></div>
  </div>
  <div class="sig-box">
    <div class="small text-muted mb-2">Reviewed by:</div>
    <div class="sig-line"><?= e($signatories['reviewed_by']) ?></div>
  </div>
  <div class="sig-box">
    <div class="small text-muted mb-2">Approved by:</div>
    <div class="sig-line"><?= e($signatories['approved_by']) ?></div>
  </div>
</div>
