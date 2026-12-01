<div class="page-header">
  <div>
    <h1>Tracer Submission Detail — <?= e($record['full_name']) ?></h1>
    <p>
      LRN: <strong class="mono"><?= e($record['lrn']) ?></strong> &bull;
      Batch <?= (int) $record['batch_year'] ?> &bull;
      <?= e(exit_level_label($record['exit_level'])) ?>
      <?= !empty($record['shs_strand']) ? ' (' . e($record['shs_strand']) . ')' : '' ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/reports/alumni/' . (int) $record['alumni_id'] . '?print=1')) ?>" target="_blank" class="btn btn-gold">Print Individual Tracer</a>
    <a href="<?= e(url('/coordinator/tracer')) ?>" class="btn btn-outline">&larr; Back to Responses</a>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Survey Year <?= (int) $record['survey_year'] ?> — <?= e(k12_exit_label($record['k12_exit'])) ?></h2>
    <span class="badge badge-navy"><?= e($record['survey_status']) ?> (Version <?= (int) $record['version_no'] ?>)</span>
  </div>
  <div class="card-body">
    <dl class="review-dl">
      <dt>K–12 Exit Category</dt>
      <dd><strong><?= e(k12_exit_label($record['k12_exit'])) ?></strong></dd>

      <dt>Primary Institution / Employer</dt>
      <dd><?= e($record['institution_or_company'] ?? '—') ?></dd>

      <dt>Course / Position / Qualification</dt>
      <dd><?= e($record['course_or_job_title'] ?? '—') ?></dd>

      <dt>SHS Strand Alignment</dt>
      <dd>
        <?php if ($record['is_strand_aligned'] === null): ?>
          <span class="badge badge-muted">Not Applicable / Undetermined</span>
        <?php elseif ((int) $record['is_strand_aligned'] === 1): ?>
          <span class="badge badge-success">Aligned with <?= e($record['shs_strand']) ?></span>
        <?php else: ?>
          <span class="badge badge-warning">Not Aligned with <?= e($record['shs_strand']) ?></span>
        <?php endif; ?>
      </dd>

      <?php if ($record['k12_exit'] === 'Higher_Education'): ?>
        <dt>Year Level</dt><dd><?= e($record['year_level'] ?? '—') ?></dd>
        <dt>Campus Location</dt><dd><?= e($record['institution_address'] ?? '—') ?></dd>
        <dt>Alignment Notes</dt><dd><?= e($record['alignment_explanation'] ?? '—') ?></dd>
      <?php elseif ($record['k12_exit'] === 'Employment'): ?>
        <dt>Employment Type</dt><dd><?= e($record['employment_type'] ?? '—') ?></dd>
        <dt>Industry Sector</dt><dd><?= e($record['industry'] ?? '—') ?></dd>
        <dt>Work Location</dt><dd><?= e($record['work_location'] ?? '—') ?></dd>
        <dt>Additional Details</dt><dd><?= e($record['additional_details'] ?? '—') ?></dd>
      <?php elseif ($record['k12_exit'] === 'Entrepreneurship'): ?>
        <dt>Business Type</dt><dd><?= e($record['business_type'] ?? '—') ?></dd>
        <dt>Business Industry</dt><dd><?= e($record['business_industry'] ?? '—') ?></dd>
        <dt>Business Location</dt><dd><?= e($record['business_location'] ?? '—') ?></dd>
        <dt>Year Established</dt><dd><?= e($record['year_established'] ?? '—') ?></dd>
      <?php elseif ($record['k12_exit'] === 'Middle_Level_Skills'): ?>
        <dt>Certification Status</dt><dd><?= e($record['certification_status'] ?? '—') ?></dd>
        <dt>Training Completion Year</dt><dd><?= e($record['training_completion_year'] ?? '—') ?></dd>
      <?php elseif ($record['k12_exit'] === 'Unemployed'): ?>
        <dt>Looking for Employment?</dt><dd><?= (int) ($record['is_seeking_employment'] ?? 0) === 1 ? 'Yes' : 'No' ?></dd>
        <dt>Planning Further Study?</dt><dd><?= (int) ($record['plan_continue_study'] ?? 0) === 1 ? 'Yes' : 'No' ?></dd>
        <dt>Planning Business?</dt><dd><?= (int) ($record['plan_start_business'] ?? 0) === 1 ? 'Yes' : 'No' ?></dd>
        <dt>Optional Reason</dt><dd><?= e($record['unemployment_reason'] ?? '—') ?></dd>
      <?php endif; ?>

      <dt>Submitted At</dt><dd><?= e($record['submitted_at']) ?></dd>
      <dt>Last Updated At</dt><dd><?= e($record['updated_at']) ?></dd>
    </dl>
  </div>
</div>

<?php if (!empty($versions)): ?>
  <div class="card">
    <div class="card-header">
      <h2>Archived Prior Submission Versions</h2>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Survey Year</th>
              <th>Version</th>
              <th>Previous Outcome</th>
              <th>Previous Institution</th>
              <th>Previous Program / Title</th>
              <th>Archived At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($versions as $ver): ?>
              <tr>
                <td><?= (int) $ver['survey_year'] ?></td>
                <td>v<?= (int) $ver['version_no'] ?></td>
                <td><?= e(k12_exit_label($ver['k12_exit'])) ?></td>
                <td><?= e($ver['institution_or_company'] ?? '—') ?></td>
                <td><?= e($ver['course_or_job_title'] ?? '—') ?></td>
                <td class="small text-muted"><?= e($ver['archived_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>
