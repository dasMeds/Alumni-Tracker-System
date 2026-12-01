/**
 * Batch Importer Client Enhancements
 */
document.addEventListener('DOMContentLoaded', () => {
  const fileInput = document.getElementById('rosterFileInput');
  const fileLabel = document.getElementById('selectedFileName');
  if (fileInput && fileLabel) {
    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files.length > 0) {
        const f = fileInput.files[0];
        const kb = (f.size / 1024).toFixed(1);
        fileLabel.textContent = `Selected: ${f.name} (${kb} KB)`;
      } else {
        fileLabel.textContent = '';
      }
    });
  }

  // Tab toggling between Valid and Invalid preview lists
  document.querySelectorAll('[data-import-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-import-tab');
      document.querySelectorAll('[data-import-tab]').forEach((b) => b.classList.remove('btn-primary'));
      document.querySelectorAll('[data-import-tab]').forEach((b) => b.classList.add('btn-outline'));
      btn.classList.remove('btn-outline');
      btn.classList.add('btn-primary');

      document.querySelectorAll('[data-import-pane]').forEach((pane) => {
        pane.style.display = pane.getAttribute('data-import-pane') === target ? 'block' : 'none';
      });
    });
  });
});
