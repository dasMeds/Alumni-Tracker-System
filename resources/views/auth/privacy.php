<div class="card" style="max-width:860px;margin:0 auto;">
  <div class="card-header">
    <h2>Data Privacy Notice — Republic Act No. 10173</h2>
    <span class="badge badge-navy">Philippine Data Privacy Act of 2012</span>
  </div>
  <div class="card-body">
    <p>
      <strong><?= e($systemSettings['school_name'] ?? 'The Institution') ?></strong> respects and protects the fundamental human right to privacy of every Junior High School (JHS) completer, Senior High School (SHS) graduate, and staff member using this Alumni Tracking System.
    </p>

    <h3 class="mt-3">1. Purpose of Data Collection</h3>
    <p>
      Personal, academic, and post-graduation outcome information is collected strictly for legitimate educational and institutional purposes:
    </p>
    <ul>
      <li>Conducting annual Department of Education (DepEd) K–12 Four Exits Graduate Tracer Studies;</li>
      <li>Evaluating curriculum relevance and Senior High School strand alignment;</li>
      <li>Generating aggregated statistical reports for the School Governance Council (SGC) and Schools Division Office;</li>
      <li>Sharing verified scholarships, local job openings, and official alumni announcements.</li>
    </ul>

    <h3 class="mt-3">2. Minimal Collection &amp; Protected Identifiers</h3>
    <p>
      Only essential alumni profile and tracer fields are collected. Your Learner Reference Number (LRN), password hash, and private contact information are <strong>never</strong> displayed in public alumni directory listings or exposed in public URLs.
    </p>

    <h3 class="mt-3">3. Role-Restricted Access &amp; Directory Consent</h3>
    <p>
      Access to individual tracer records is restricted to authorized Guidance/Career Coordinators and School ICT Administrators. Graduates retain control over their Alumni Directory visibility (<em>Public</em>, <em>Alumni Only</em>, or <em>Hidden</em>) from their profile settings at any time.
    </p>

    <h3 class="mt-3">4. Retention, Security &amp; Data Subject Rights</h3>
    <p>
      Records are retained in accordance with school archival policies (currently configured for <?= (int) ($systemSettings['retention_years'] ?? 10) ?> years) and safeguarded using encrypted password hashes, prepared database queries, CSRF protection, and audit logging. Under RA 10173, alumni have the right to be informed, access, rectify, and request archival of their personal data through the School ICT or Guidance Office (<strong><?= e($systemSettings['school_contact_email'] ?? 'guidance.alumni@school.edu.ph') ?></strong>).
    </p>
  </div>
</div>
