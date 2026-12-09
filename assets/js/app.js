(() => {
  const body = document.body;
  const key = 'mr-sidebar-collapsed';
  if (localStorage.getItem(key) === '1' && window.innerWidth >= 992) body.classList.add('sidebar-collapsed');
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    if (window.innerWidth < 992) body.classList.toggle('sidebar-open');
    else { body.classList.toggle('sidebar-collapsed'); localStorage.setItem(key, body.classList.contains('sidebar-collapsed') ? '1' : '0'); }
  });
  document.querySelector('.mr-main')?.addEventListener('click', () => body.classList.remove('sidebar-open'));

  // Garage: live image preview + simple client-side vehicle filter
  document.querySelectorAll('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const img = document.querySelector(inp.dataset.preview), f = inp.files[0];
    if (img && f) { img.src = URL.createObjectURL(f); img.classList.remove('d-none'); }
  }));
  document.getElementById('globalSearch')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('[data-vehicle-name]').forEach(el => el.closest('.col-vehicle').style.display = el.dataset.vehicleName.includes(q) ? '' : 'none');
  });
})();

// Shared helpers for all modules
window.MR = {
  csrf: document.querySelector('meta[name=csrf]')?.content || '',
  base: document.querySelector('link[href*="modinose.css"]')?.href.replace(/\/assets\/css\/.*/, '') || '',
  async post(path, data) {
    const r = await fetch(MR.base + path, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': MR.csrf }, body: JSON.stringify(data) });
    const j = await r.json().catch(() => ({ error: 'Invalid server response' }));
    if (!r.ok) throw new Error(j.error || 'Request failed');
    return j;
  }
};
document.getElementById('bellBtn')?.addEventListener('click', () => {
  if (document.getElementById('bellCount')) MR.post('/api/profile/notifications.php', {}).then(() => document.getElementById('bellCount')?.remove());
});
