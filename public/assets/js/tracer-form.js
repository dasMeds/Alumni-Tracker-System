/**
 * K-12 Four Exits Interactive Multi-Step Tracer Survey Wizard
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('tracerWizardForm');
  if (!form) return;

  const isShs = form.getAttribute('data-is-shs') === '1';
  let currentStep = 1;

  const stepItems = document.querySelectorAll('.step-item[data-step-indicator]');
  const panels = document.querySelectorAll('.wizard-panel[data-step-panel]');
  const exitRadios = form.querySelectorAll('input[name="k12_exit"]');
  const categorySections = form.querySelectorAll('[data-exit-section]');
  const errorBanner = document.getElementById('wizardClientError');

  const showError = (msg) => {
    if (!errorBanner) return;
    if (!msg) {
      errorBanner.style.display = 'none';
      errorBanner.textContent = '';
    } else {
      errorBanner.textContent = msg;
      errorBanner.style.display = 'block';
      errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  };

  const getSelectedExit = () => {
    const checked = form.querySelector('input[name="k12_exit"]:checked');
    return checked ? checked.value : '';
  };

  const syncExitCategoryUI = () => {
    const selected = getSelectedExit();
    document.querySelectorAll('.exit-choice-card').forEach((card) => {
      const radio = card.querySelector('input[type="radio"]');
      card.classList.toggle('selected', Boolean(radio && radio.checked));
    });

    categorySections.forEach((sec) => {
      const match = sec.getAttribute('data-exit-section') === selected;
      sec.style.display = match ? 'block' : 'none';
      sec.querySelectorAll('input, select, textarea').forEach((inp) => {
        inp.disabled = !match;
      });
    });
  };

  const validateStep = (step) => {
    showError('');
    if (step === 2) {
      if (!getSelectedExit()) {
        showError('Please choose your current educational or employment status before continuing.');
        return false;
      }
    }

    if (step === 3) {
      const selected = getSelectedExit();
      const activeSec = form.querySelector(`[data-exit-section="${selected}"]`);
      if (!activeSec) {
        showError('Please go back to Step 2 and select an outcome category.');
        return false;
      }

      const requiredFields = activeSec.querySelectorAll('[data-required="1"]');
      for (const field of requiredFields) {
        if (field.type === 'radio') {
          const group = activeSec.querySelectorAll(`input[name="${field.name}"]:checked`);
          if (group.length === 0) {
            showError('Please complete all required fields marked with * before reviewing.');
            return false;
          }
        } else if (!field.value || field.value.trim() === '') {
          field.focus();
          showError('Please fill in all required outcome details marked with * before reviewing.');
          return false;
        }
      }
    }
    return true;
  };

  const exitLabels = {
    Higher_Education: 'Higher Education (College / University)',
    Employment: 'Employment',
    Entrepreneurship: 'Entrepreneurship / Business',
    Middle_Level_Skills: 'Middle-Level Skills / TESDA',
    Unemployed: 'Unemployed',
  };

  const buildReviewSummary = () => {
    const container = document.getElementById('tracerReviewSummary');
    if (!container) return;

    const exit = getSelectedExit();
    const rows = [['Selected K–12 Outcome', exitLabels[exit] || exit]];

    const valOf = (name) => {
      const el = form.querySelector(`[name="${name}"]:not(:disabled)`);
      if (!el) return '';
      if (el.type === 'radio') {
        const ch = form.querySelector(`input[name="${name}"]:checked:not(:disabled)`);
        return ch ? ch.value : '';
      }
      return el.value.trim();
    };

    const alignLabel = (v) => (v === '1' ? 'Yes — Aligned with SHS Strand' : v === '0' ? 'No — Not Aligned' : 'N/A');

    if (exit === 'Higher_Education') {
      rows.push(['College / University', valOf('college_or_university')]);
      rows.push(['Degree / Program', valOf('degree_or_program')]);
      rows.push(['Year Level', valOf('year_level')]);
      rows.push(['City / Location', valOf('institution_address')]);
      if (isShs) rows.push(['SHS Strand Alignment', alignLabel(valOf('he_strand_aligned'))]);
      if (valOf('alignment_explanation')) rows.push(['Notes', valOf('alignment_explanation')]);
    } else if (exit === 'Employment') {
      rows.push(['Company / Employer', valOf('company_name')]);
      rows.push(['Job Title / Position', valOf('job_title')]);
      rows.push(['Employment Type', valOf('employment_type')]);
      rows.push(['Industry', valOf('industry')]);
      rows.push(['Work Location', valOf('work_location')]);
      if (isShs) rows.push(['SHS Strand Alignment', alignLabel(valOf('emp_strand_aligned'))]);
      if (valOf('additional_details')) rows.push(['Additional Details', valOf('additional_details')]);
    } else if (exit === 'Entrepreneurship') {
      rows.push(['Business Name', valOf('business_name')]);
      rows.push(['Business Type', valOf('business_type')]);
      rows.push(['Industry', valOf('business_industry')]);
      rows.push(['Business Location', valOf('business_location')]);
      rows.push(['Year Established', valOf('year_established')]);
      if (isShs) rows.push(['SHS Strand Relationship', alignLabel(valOf('ent_strand_aligned'))]);
    } else if (exit === 'Middle_Level_Skills') {
      rows.push(['TESDA Qualification / Program', valOf('tesda_qualification')]);
      rows.push(['Training Institution', valOf('training_institution')]);
      rows.push(['Certification Status', valOf('certification_status')]);
      rows.push(['Completion Year', valOf('training_completion_year')]);
      if (isShs) rows.push(['SHS Strand Relationship', alignLabel(valOf('tesda_strand_aligned'))]);
    } else if (exit === 'Unemployed') {
      rows.push(['Looking for Employment?', valOf('is_seeking_employment') === '1' ? 'Yes' : 'No']);
      rows.push(['Planning Further Study?', valOf('plan_continue_study') === '1' ? 'Yes' : 'No']);
      rows.push(['Planning a Business?', valOf('plan_start_business') === '1' ? 'Yes' : 'No']);
      if (valOf('unemployment_reason')) rows.push(['Reason (Optional)', valOf('unemployment_reason')]);
    }

    container.innerHTML = '';
    rows.forEach(([dtText, ddText]) => {
      const dt = document.createElement('dt');
      dt.textContent = dtText;
      const dd = document.createElement('dd');
      dd.textContent = ddText || '—';
      container.appendChild(dt);
      container.appendChild(dd);
    });
  };

  const goToStep = (target) => {
    currentStep = Math.max(1, Math.min(4, target));
    panels.forEach((p) => {
      p.classList.toggle('active', Number(p.getAttribute('data-step-panel')) === currentStep);
    });
    stepItems.forEach((item) => {
      const n = Number(item.getAttribute('data-step-indicator'));
      item.classList.toggle('active', n === currentStep);
      item.classList.toggle('completed', n < currentStep);
    });
    if (currentStep === 4) {
      buildReviewSummary();
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  exitRadios.forEach((r) => r.addEventListener('change', syncExitCategoryUI));
  syncExitCategoryUI();

  form.querySelectorAll('[data-next-step]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (validateStep(currentStep)) {
        goToStep(currentStep + 1);
      }
    });
  });

  form.querySelectorAll('[data-prev-step]').forEach((btn) => {
    btn.addEventListener('click', () => {
      showError('');
      goToStep(currentStep - 1);
    });
  });

  form.addEventListener('submit', (ev) => {
    if (!validateStep(2) || !validateStep(3)) {
      ev.preventDefault();
    }
  });
});
