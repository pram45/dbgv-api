(() => {
  if (!document.querySelector('#gv-account, #gvo, #gv-users')) return;
  document.querySelectorAll('.gv-navbar .gv-preview-label').forEach(el => {
    if (el.textContent.trim() === 'Preview mode') el.remove();
  });
  document.querySelectorAll('.gv-navbar .gv-profile-copy small').forEach(el => {
    if (/\s*·\s*Demo\s*$/.test(el.textContent)) el.textContent = el.textContent.replace(/\s*·\s*Demo\s*$/, '');
  });
  document.querySelectorAll('.gv-footer').forEach(el => {
    if (/^GridVoice Database\s*·\s*Frontend preview$/.test(el.textContent.trim().replace(/\s+/g,' '))) el.textContent = 'GridVoice Database';
  });
})();
