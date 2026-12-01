<?php
declare(strict_types=1);

$isShs = ($alumnus['exit_level'] ?? '') === 'SHS_Graduate';
$cur = $currentResponse ?? [];
$v = static fn (string $k, mixed $def = ''): mixed => old($k, $cur[$k] ?? $def);
$curExit = (string) $v('k12_exit', '');
$curAligned = $cur['is_strand_aligned'] ?? null;
?>
<div class="page-header">
  <div>
    <h1>Annual K–12 Four Exits Tracer Survey (<?= (int) $surveyYear ?>)</h1>
    <p>Help our school monitor graduate pathways across Higher Education, Employment, Entrepreneurship, and Middle-Level Skills.</p>
  </div>
  <?php if (!empty($currentResponse)): ?>
    <span class="badge badge-success">
      <?= (int) $surveyYear ?> Status: <?= e($currentResponse['survey_status']) ?> (v<?= (int) $currentResponse['version_no'] ?>)
    </span>
  <?php else: ?>
    <span class="badge badge-gold"><?= (int) $surveyYear ?> Survey Pending</span>
  <?php endif; ?>
</div>

<?php if (!empty($justSubmitted) && !empty($currentResponse)): ?>
  <!-- STEP 5: SUCCESSFUL SUBMISSION CONFIRMATION -->
  <div class="card" style="border-left:5px solid var(--success);">
    <div class="card-body">
      <div class="d-flex justify-between align-center flex-wrap gap-2">
        <div>
          <span class="badge badge-success mb-1">Step 5 — Submission Recorded</span>
          <h2 class="text-success">Graduate Tracer Response Confirmed!</h2>
          <p class="mb-1">
            Outcome Category: <strong><?= e(k12_exit_label($currentResponse['k12_exit'])) ?></strong>
            <?= !empty($currentResponse['institution_or_company']) ? ' • ' . e($currentResponse['institution_or_company']) : '' ?>
          </p>
          <div class="small text-muted">
            Recorded Date: <strong><?= e(date('F d, Y g:i A', strtotime((string) $currentResponse['updated_at']))) ?></strong> &bull;
            Version: v<?= (int) $currentResponse['version_no'] ?>
          </div>
        </div>
        <a href="<?= e(url('/alumni/dashboard')) ?>" class="btn btn-primary">Return to My Dashboard</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($policy['allowed'])): ?>
  <div class="alert alert-warning">
    <div><strong>Survey Submission Notice:</strong> <?= e($policy['reason'] ?? 'Submissions are currently unavailable.') ?></div>
  </div>
<?php else: ?>
  <div class="stepper">
    <div class="step-item active" data-step-indicator="1">
      <span class="step-num">1</span>
      <span>Basic Information</span>
    </div>
    <div class="step-item" data-step-indicator="2">
      <span class="step-num">2</span>
      <span>Graduate Status</span>
    </div>
    <div class="step-item" data-step-indicator="3">
      <span class="step-num">3</span>
      <span>Outcome Details</span>
    </div>
    <div class="step-item" data-step-indicator="4">
      <span class="step-num">4</span>
      <span>Review &amp; Submit</span>
    </div>
  </div>

  <div id="wizardClientError" class="alert alert-danger" style="display:none;"></div>

  <form method="post" action="<?= e(url('/alumni/tracer')) ?>" id="tracerWizardForm" data-is-shs="<?= $isShs ? '1' : '0' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="survey_year" value="<?= (int) $surveyYear ?>">

    <!-- STEP 1: BASIC INFORMATION (Pre-populated from authenticated profile) -->
    <div class="card wizard-panel active" data-step-panel="1">
      <div class="card-header">
        <h2>Step 1: Verified Graduate Information</h2>
        <span class="badge badge-navy">Auto-Retrieved from Registry</span>
      </div>
      <div class="card-body">
        <p class="small text-muted">Verify your pre-populated academic profile below. No duplicate typing is required.</p>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Graduate Full Name</label>
            <input type="text" class="form-control" value="<?= e($alumnus['full_name']) ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">DepEd LRN</label>
            <input type="text" class="form-control mono" value="<?= e($alumnus['lrn']) ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">Batch Year</label>
            <input type="text" class="form-control" value="Batch <?= (int) $alumnus['batch_year'] ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">Verified Exit Level</label>
            <input type="text" class="form-control" value="<?= e(exit_level_label($alumnus['exit_level'])) ?>" readonly>
          </div>
          <?php if ($isShs): ?>
            <div class="form-group">
              <label class="form-label">Completed SHS Strand</label>
              <input type="text" class="form-control" value="<?= e($alumnus['shs_strand'] ?: 'N/A') ?>" readonly>
            </div>
          <?php endif; ?>
          <div class="form-group">
            <label class="form-label">Tracer Survey Year</label>
            <input type="text" class="form-control fw-bold" value="<?= (int) $surveyYear ?>" readonly>
          </div>
        </div>
        <div class="d-flex justify-between align-center mt-2">
          <a href="<?= e(url('/alumni/profile')) ?>" class="small">Need to update your email or phone? Edit Profile</a>
          <button type="button" class="btn btn-primary" data-next-step>Continue to Step 2 &rarr;</button>
        </div>
      </div>
    </div>

    <!-- STEP 2: CURRENT GRADUATE STATUS -->
    <div class="card wizard-panel" data-step-panel="2">
      <div class="card-header">
        <h2>Step 2: What is your current educational or employment status?</h2>
      </div>
      <div class="card-body">
        <div class="exit-choice-grid">
          <?php
            $choices = [
              'Higher_Education' => ['Higher Education', 'Enrolled in college, university, or bachelor degree program'],
              'Employment' => ['Employment', 'Working full-time, part-time, contractual, or in public/private service'],
              'Entrepreneurship' => ['Entrepreneurship', 'Operating your own business, startup, store, or livelihood enterprise'],
              'Middle_Level_Skills' => ['Middle-Level Skills / TESDA', 'Enrolled in or completed technical-vocational / TESDA NC training'],
              'Unemployed' => ['Unemployed', 'Not currently employed, enrolled in college, or running a business'],
            ];
            foreach ($choices as $code => [$title, $desc]):
          ?>
            <label class="exit-choice-card <?= $curExit === $code ? 'selected' : '' ?>">
              <div class="fw-bold text-navy mb-1">
                <input type="radio" name="k12_exit" value="<?= e($code) ?>" <?= $curExit === $code ? 'checked' : '' ?>>
                <?= e($title) ?>
              </div>
              <div class="small text-muted"><?= e($desc) ?></div>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="d-flex justify-between mt-3">
          <button type="button" class="btn btn-outline" data-prev-step>&larr; Back</button>
          <button type="button" class="btn btn-primary" data-next-step>Continue to Step 3 &rarr;</button>
        </div>
      </div>
    </div>

    <!-- STEP 3: DYNAMIC CATEGORY QUESTIONS -->
    <div class="card wizard-panel" data-step-panel="3">
      <div class="card-header">
        <h2>Step 3: Specific Outcome Details</h2>
      </div>
      <div class="card-body">
        <!-- 3A: HIGHER EDUCATION -->
        <div data-exit-section="Higher_Education" style="display:none;">
          <h3 class="text-navy mb-2">Higher Education Pathway Details</h3>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">College / University Name <span class="req">*</span></label>
              <input type="text" name="college_or_university" class="form-control" data-required="1" value="<?= e($v('college_or_university')) ?>" placeholder="e.g. University of the Philippines / CvSU">
            </div>
            <div class="form-group">
              <label class="form-label">Course or Degree Program <span class="req">*</span></label>
              <input type="text" name="degree_or_program" class="form-control" data-required="1" value="<?= e($v('degree_or_program')) ?>" placeholder="e.g. BS Information Technology">
            </div>
            <div class="form-group">
              <label class="form-label">Current Year Level <span class="req">*</span></label>
              <?php $yl = $v('year_level'); ?>
              <select name="year_level" class="form-select" data-required="1">
                <option value="">— Select Year Level —</option>
                <?php foreach (['1st Year College', '2nd Year College', '3rd Year College', '4th Year College', '5th Year / Graduating', 'Graduated College'] as $opt): ?>
                  <option value="<?= e($opt) ?>" <?= $yl === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">City / Municipality Location <span class="req">*</span></label>
              <input type="text" name="institution_address" class="form-control" data-required="1" value="<?= e($v('institution_address')) ?>" placeholder="e.g. Dasmariñas City, Cavite">
            </div>
            <?php if ($isShs): ?>
              <div class="form-group col-span-2">
                <label class="form-label">Is this degree program aligned with your SHS Strand (<?= e($alumnus['shs_strand']) ?>)? <span class="req">*</span></label>
                <select name="he_strand_aligned" class="form-select" data-required="1">
                  <option value="">— Select Alignment —</option>
                  <option value="1" <?= $curAligned !== null && (int) $curAligned === 1 ? 'selected' : '' ?>>Yes — Directly or closely aligned with my SHS strand</option>
                  <option value="0" <?= $curAligned !== null && (int) $curAligned === 0 ? 'selected' : '' ?>>No — Different field from my SHS strand</option>
                </select>
              </div>
            <?php endif; ?>
            <div class="form-group col-span-2">
              <label class="form-label">Optional Explanation / Scholarship Notes</label>
              <textarea name="alignment_explanation" rows="2" class="form-control" placeholder="Optional context about your program choice"><?= e($v('alignment_explanation')) ?></textarea>
            </div>
          </div>
        </div>

        <!-- 3B: EMPLOYMENT -->
        <div data-exit-section="Employment" style="display:none;">
          <h3 class="text-navy mb-2">Employment Pathway Details</h3>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Company or Employer Name <span class="req">*</span></label>
              <input type="text" name="company_name" class="form-control" data-required="1" value="<?= e(old('company_name', $curExit === 'Employment' ? ($cur['institution_or_company'] ?? '') : '')) ?>" placeholder="Employer / Organization">
            </div>
            <div class="form-group">
              <label class="form-label">Job Title or Position <span class="req">*</span></label>
              <input type="text" name="job_title" class="form-control" data-required="1" value="<?= e(old('job_title', $curExit === 'Employment' ? ($cur['course_or_job_title'] ?? '') : '')) ?>" placeholder="e.g. IT Support Specialist">
            </div>
            <div class="form-group">
              <label class="form-label">Employment Type <span class="req">*</span></label>
              <?php $et = $v('employment_type'); ?>
              <select name="employment_type" class="form-select" data-required="1">
                <option value="">— Select Type —</option>
                <?php foreach (['Full-Time / Regular', 'Probationary', 'Contractual / Project-Based', 'Part-Time', 'Government / Public Sector', 'Overseas (OFW)'] as $opt): ?>
                  <option value="<?= e($opt) ?>" <?= $et === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Industry Sector <span class="req">*</span></label>
              <input type="text" name="industry" class="form-control" data-required="1" value="<?= e($v('industry')) ?>" placeholder="e.g. IT / BPO, Manufacturing, Retail, Healthcare">
            </div>
            <div class="form-group col-span-2">
              <label class="form-label">Work Location (City / Province / Country) <span class="req">*</span></label>
              <input type="text" name="work_location" class="form-control" data-required="1" value="<?= e($v('work_location')) ?>" placeholder="e.g. Makati City, Metro Manila">
            </div>
            <?php if ($isShs): ?>
              <div class="form-group col-span-2">
                <label class="form-label">Is your current job aligned with your SHS Strand (<?= e($alumnus['shs_strand']) ?>)? <span class="req">*</span></label>
                <select name="emp_strand_aligned" class="form-select" data-required="1">
                  <option value="">— Select Alignment —</option>
                  <option value="1" <?= $curAligned !== null && (int) $curAligned === 1 ? 'selected' : '' ?>>Yes — Related to skills/knowledge from my SHS strand</option>
                  <option value="0" <?= $curAligned !== null && (int) $curAligned === 0 ? 'selected' : '' ?>>No — Unrelated to my SHS strand</option>
                </select>
              </div>
            <?php endif; ?>
            <div class="form-group col-span-2">
              <label class="form-label">Additional Employment Details (Optional)</label>
              <textarea name="additional_details" rows="2" class="form-control"><?= e($v('additional_details')) ?></textarea>
            </div>
          </div>
        </div>

        <!-- 3C: ENTREPRENEURSHIP -->
        <div data-exit-section="Entrepreneurship" style="display:none;">
          <h3 class="text-navy mb-2">Entrepreneurship / Business Details</h3>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Business Name <span class="req">*</span></label>
              <input type="text" name="business_name" class="form-control" data-required="1" value="<?= e($v('business_name')) ?>" placeholder="Registered or trade name">
            </div>
            <div class="form-group">
              <label class="form-label">Business Type <span class="req">*</span></label>
              <?php $bt = $v('business_type'); ?>
              <select name="business_type" class="form-select" data-required="1">
                <option value="">— Select Business Type —</option>
                <?php foreach (['Sole Proprietorship', 'Online / E-Commerce Venture', 'Family Enterprise Partner', 'Partnership / Corporation', 'Freelance / Independent Contractor'] as $opt): ?>
                  <option value="<?= e($opt) ?>" <?= $bt === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Business Industry <span class="req">*</span></label>
              <input type="text" name="business_industry" class="form-control" data-required="1" value="<?= e($v('business_industry')) ?>" placeholder="e.g. Food & Beverage, Digital Printing, Agri-Trade">
            </div>
            <div class="form-group">
              <label class="form-label">Year Established <span class="req">*</span></label>
              <input type="number" name="year_established" class="form-control" data-required="1" min="1995" max="<?= (int) date('Y') + 1 ?>" value="<?= e($v('year_established', date('Y'))) ?>">
            </div>
            <div class="form-group col-span-2">
              <label class="form-label">Business Location <span class="req">*</span></label>
              <input type="text" name="business_location" class="form-control" data-required="1" value="<?= e($v('business_location')) ?>" placeholder="City / Municipality">
            </div>
            <?php if ($isShs): ?>
              <div class="form-group col-span-2">
                <label class="form-label">Is your business related to your SHS Strand (<?= e($alumnus['shs_strand']) ?>)? <span class="req">*</span></label>
                <select name="ent_strand_aligned" class="form-select" data-required="1">
                  <option value="">— Select Relationship —</option>
                  <option value="1" <?= $curAligned !== null && (int) $curAligned === 1 ? 'selected' : '' ?>>Yes — Related to my SHS strand</option>
                  <option value="0" <?= $curAligned !== null && (int) $curAligned === 0 ? 'selected' : '' ?>>No — Not directly related to my SHS strand</option>
                </select>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- 3D: MIDDLE-LEVEL SKILLS / TESDA -->
        <div data-exit-section="Middle_Level_Skills" style="display:none;">
          <h3 class="text-navy mb-2">Middle-Level Skills / TESDA Qualification Details</h3>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">TESDA Qualification / Tech-Voc Program <span class="req">*</span></label>
              <input type="text" name="tesda_qualification" class="form-control" data-required="1" value="<?= e($v('tesda_qualification')) ?>" placeholder="e.g. Computer Systems Servicing NC II">
            </div>
            <div class="form-group">
              <label class="form-label">Training Institution / Assessment Center <span class="req">*</span></label>
              <input type="text" name="training_institution" class="form-control" data-required="1" value="<?= e($v('training_institution')) ?>" placeholder="e.g. TESDA Provincial Training Center">
            </div>
            <div class="form-group">
              <label class="form-label">Certification Status <span class="req">*</span></label>
              <?php $cs = $v('certification_status'); ?>
              <select name="certification_status" class="form-select" data-required="1">
                <option value="">— Select Status —</option>
                <?php foreach (['NC Certified (Passed Assessment)', 'Completed Training — Awaiting Assessment', 'Currently Enrolled in Training'] as $opt): ?>
                  <option value="<?= e($opt) ?>" <?= $cs === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Training Completion Year <span class="req">*</span></label>
              <input type="number" name="training_completion_year" class="form-control" data-required="1" min="2015" max="<?= (int) date('Y') + 3 ?>" value="<?= e($v('training_completion_year', date('Y'))) ?>">
            </div>
            <?php if ($isShs): ?>
              <div class="form-group col-span-2">
                <label class="form-label">Is this TESDA program related to your SHS Strand (<?= e($alumnus['shs_strand']) ?>)? <span class="req">*</span></label>
                <select name="tesda_strand_aligned" class="form-select" data-required="1">
                  <option value="">— Select Relationship —</option>
                  <option value="1" <?= $curAligned !== null && (int) $curAligned === 1 ? 'selected' : '' ?>>Yes — Related to my SHS strand</option>
                  <option value="0" <?= $curAligned !== null && (int) $curAligned === 0 ? 'selected' : '' ?>>No — Different specialization</option>
                </select>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- 3E: UNEMPLOYED -->
        <div data-exit-section="Unemployed" style="display:none;">
          <h3 class="text-navy mb-2">Current Plans &amp; Support Needs</h3>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Currently looking for employment? <span class="req">*</span></label>
              <?php $sk = (string) $v('is_seeking_employment', ''); ?>
              <select name="is_seeking_employment" class="form-select" data-required="1">
                <option value="">— Select —</option>
                <option value="1" <?= $sk === '1' ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= $sk === '0' ? 'selected' : '' ?>>No</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Planning to continue studying? <span class="req">*</span></label>
              <?php $ps = (string) $v('plan_continue_study', ''); ?>
              <select name="plan_continue_study" class="form-select" data-required="1">
                <option value="">— Select —</option>
                <option value="1" <?= $ps === '1' ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= $ps === '0' ? 'selected' : '' ?>>No</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Planning to establish a business? <span class="req">*</span></label>
              <?php $pb = (string) $v('plan_start_business', ''); ?>
              <select name="plan_start_business" class="form-select" data-required="1">
                <option value="">— Select —</option>
                <option value="1" <?= $pb === '1' ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= $pb === '0' ? 'selected' : '' ?>>No</option>
              </select>
            </div>
            <div class="form-group col-span-2">
              <label class="form-label">Optional Reason / Career Assistance Needed</label>
              <textarea name="unemployment_reason" rows="2" class="form-control" placeholder="Optional (e.g. preparing for board/entrance exam, family responsibilities, awaiting job placement)"><?= e($v('unemployment_reason')) ?></textarea>
            </div>
          </div>
        </div>

        <div class="d-flex justify-between mt-3">
          <button type="button" class="btn btn-outline" data-prev-step>&larr; Back to Step 2</button>
          <button type="button" class="btn btn-primary" data-next-step>Review Responses &rarr;</button>
        </div>
      </div>
    </div>

    <!-- STEP 4: REVIEW AND CONFIRMATION -->
    <div class="card wizard-panel" data-step-panel="4">
      <div class="card-header">
        <h2>Step 4: Review &amp; Confirm Your Tracer Response</h2>
        <span class="badge badge-gold">Survey Year <?= (int) $surveyYear ?></span>
      </div>
      <div class="card-body">
        <p class="small text-muted">Please review your answers carefully before submitting. You can step back to edit any detail.</p>
        <dl class="review-dl mb-3" id="tracerReviewSummary"></dl>

        <div class="alert alert-info">
          <div>
            I certify that the graduate outcome information above is true and accurate to the best of my knowledge for official school tracer reporting.
          </div>
        </div>

        <div class="d-flex justify-between mt-2">
          <button type="button" class="btn btn-outline" data-prev-step>&larr; Edit Responses</button>
          <button type="submit" class="btn btn-gold btn-lg">
            <?= !empty($currentResponse) ? 'Confirm & Update ' . (int) $surveyYear . ' Survey' : 'Confirm & Submit ' . (int) $surveyYear . ' Tracer Survey' ?>
          </button>
        </div>
      </div>
    </div>
  </form>
<?php endif; ?>

<!-- PREVIOUS SUBMISSIONS & SURVEY HISTORY -->
<div class="card mt-3">
  <div class="card-header">
    <h2>My Tracer Survey Submission History</h2>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($history)): ?>
      <div class="empty-state">
        <h3>No Previous Submissions</h3>
        <p>Once you submit your annual tracer survey above, your historical records will be listed here.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Survey Year</th>
              <th>K–12 Outcome</th>
              <th>Institution / Employer / Venture</th>
              <th>Course / Role / Qualification</th>
              <th>Strand Alignment</th>
              <th>Status</th>
              <th>Updated</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><strong><?= (int) $h['survey_year'] ?></strong></td>
                <td><span class="badge badge-navy"><?= e(k12_exit_label($h['k12_exit'])) ?></span></td>
                <td><?= e($h['institution_or_company'] ?? '—') ?></td>
                <td><?= e($h['course_or_job_title'] ?? '—') ?></td>
                <td>
                  <?php if ($h['is_strand_aligned'] === null): ?>
                    <span class="badge badge-muted">N/A</span>
                  <?php elseif ((int) $h['is_strand_aligned'] === 1): ?>
                    <span class="badge badge-success">Aligned</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Not Aligned</span>
                  <?php endif; ?>
                </td>
                <td><?= e($h['survey_status']) ?> (v<?= (int) $h['version_no'] ?>)</td>
                <td class="small text-muted"><?= e(date('M d, Y', strtotime((string) $h['updated_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
