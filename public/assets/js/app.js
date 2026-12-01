/**
 * DTech Alumni Tracking System — Shared UI Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar toggle
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', (ev) => {
      if (
        window.innerWidth <= 860 &&
        sidebar.classList.contains('open') &&
        !sidebar.contains(ev.target) &&
        !toggleBtn.contains(ev.target)
      ) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Alert close buttons
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alertBox = btn.closest('.alert');
      if (alertBox) {
        alertBox.remove();
      }
    });
  });

  // Confirmation prompts on sensitive actions
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (ev) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    });
  });

  // Dynamic SHS Strand field toggle when Exit Level changes
  document.querySelectorAll('[data-exit-level-select]').forEach((select) => {
    const targetId = select.getAttribute('data-exit-level-select');
    const strandWrapper = targetId ? document.getElementById(targetId) : null;
    const syncStrand = () => {
      if (!strandWrapper) return;
      const isShs = select.value === 'SHS_Graduate';
      strandWrapper.style.display = isShs ? '' : 'none';
      const strandInput = strandWrapper.querySelector('select, input');
      if (strandInput) {
        strandInput.required = isShs;
        if (!isShs) strandInput.value = '';
      }
    };
    select.addEventListener('change', syncStrand);
    syncStrand();
  });
});
