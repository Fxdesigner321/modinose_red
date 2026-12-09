// Illustrative tuning model. All numbers are estimates from the user's own inputs, not measurements.
(() => {
  const $ = id => document.getElementById(id);
  const PRESETS = { daily: { timing: 0, afr: 14.7, throttle: 0, revlimit: 0 }, sport: { timing: 1.5, afr: 14.0, throttle: 20, revlimit: 200 },
                    performance: { timing: 3, afr: 13.0, throttle: 35, revlimit: 500 }, track: { timing: 4, afr: 12.6, throttle: 50, revlimit: 800 } };
  const COLORS = { daily: '#A0A0A0', sport: '#4da3ff', performance: '#f5a623', track: '#E10600' };
  let profile = 'daily';
  const ids = ['timing', 'afr', 'throttle', 'revlimit'];

  function model(p, stockHp, redline) {
    // Illustrative gain: more timing & richer mixture & sharper throttle => modest estimated gain.
    const gain = 1 + 0.006 * p.timing + Math.max(0, 14.7 - p.afr) * 0.012 + 0.0004 * p.throttle + 0.00002 * p.revlimit;
    const rl = redline + p.revlimit, rt = 0.62 * redline + p.timing * 40, w = 0.55 * redline;
    const pts = []; let maxRaw = 0;
    for (let r = 1000; r <= rl; r += 250) { const t = Math.exp(-(((r - rt) / w) ** 2)); const hp = t * r; maxRaw = Math.max(maxRaw, hp); pts.push([r, t, hp]); }
    const k = stockHp / maxRaw, out = pts.map(([r, t, hp]) => ({ r, hp: hp * k * gain, tq: (hp * k * gain * 745.7) / (2 * Math.PI * r / 60) }));
    return { out, hp: Math.max(...out.map(o => o.hp)), tq: Math.max(...out.map(o => o.tq)), gain, rl };
  }
  const cur = () => ({ profile, stockHp: +$('stockHp').value || 150, redline: +$('redline').value || 6500, timing: +$('timing').value, afr: +$('afr').value, throttle: +$('throttle').value, revlimit: +$('revlimit').value });

  const curve = new Chart($('curve'), { type: 'line', data: { datasets: [] }, options: { animation: false, parsing: false, scales: { x: { type: 'linear', title: { display: true, text: 'RPM' }, grid: { color: '#2e2e2e' } }, y: { grid: { color: '#2e2e2e' }, title: { display: true, text: 'hp / Nm' } } }, plugins: { legend: { labels: { color: '#ccc' } } } } });
  const cmp = new Chart($('compare'), { type: 'line', data: { datasets: [] }, options: { animation: false, parsing: false, scales: { x: { type: 'linear', grid: { color: '#2e2e2e' } }, y: { grid: { color: '#2e2e2e' } } }, plugins: { legend: { labels: { color: '#ccc' } } } } });

  function update() {
    const p = cur(); ids.forEach(i => $(i + 'V').textContent = p[i]);
    const m = model(p, p.stockHp, p.redline), base = model(PRESETS.daily, p.stockHp, p.redline);
    $('kHp').textContent = m.hp.toFixed(0); $('kHpD').textContent = 'hp (' + (m.gain >= 1 ? '+' : '') + ((m.gain - 1) * 100).toFixed(1) + '% est.)';
    $('kTq').textContent = m.tq.toFixed(0); $('kRev').textContent = m.rl; $('kAfr').textContent = p.afr.toFixed(1); $('kTim').textContent = (p.timing >= 0 ? '+' : '') + p.timing + '° timing';
    curve.data.datasets = [
      { label: 'Stock hp', data: base.out.map(o => ({ x: o.r, y: o.hp })), borderColor: '#555', borderDash: [5, 5], pointRadius: 0, tension: .3 },
      { label: 'Selected hp', data: m.out.map(o => ({ x: o.r, y: o.hp })), borderColor: '#E10600', pointRadius: 0, tension: .3 },
      { label: 'Selected torque (Nm)', data: m.out.map(o => ({ x: o.r, y: o.tq })), borderColor: '#ffffff', pointRadius: 0, tension: .3 }]; curve.update();
    const w = []; if (p.afr < 12.2) w.push('Very rich target: fuel economy, plug fouling and emissions suffer.'); if (p.afr > 15) w.push('Very lean target: engine-damage risk on a real engine.');
    if (p.timing > 4) w.push('High timing advance: knock risk on a real engine without knock monitoring.'); if (p.revlimit > 800) w.push('Raising a rev limit stresses valvetrain and bearings.');
    $('warn').innerHTML = w.map(t => `<div class="text-warning mb-1"><i class="bi bi-exclamation-triangle"></i> ${t}</div>`).join('');
    cmp.data.datasets = Object.keys(PRESETS).map(k => ({ label: k[0].toUpperCase() + k.slice(1) + ' hp', data: model(PRESETS[k], p.stockHp, p.redline).out.map(o => ({ x: o.r, y: o.hp })), borderColor: COLORS[k], pointRadius: 0, tension: .3, borderWidth: k === profile ? 3 : 1.5 })); cmp.update();
  }
  function setProfile(k) { profile = k; document.querySelectorAll('#profiles button').forEach(b => b.classList.toggle('active', b.dataset.p === k)); ids.forEach(i => $(i).value = PRESETS[k][i]); update(); }
  document.querySelectorAll('#profiles button').forEach(b => b.onclick = () => setProfile(b.dataset.p));
  [...ids, 'stockHp', 'redline'].forEach(i => $(i).oninput = update);
  $('saveCfg').onclick = async () => { try { await MR.post('/api/tuning/save.php', { name: $('cfgName').value, vehicle_id: $('vehicle').value, params: cur() }); location.reload(); } catch (e) { alert(e.message); } };
  document.querySelectorAll('[data-load]').forEach(b => b.onclick = () => { const p = JSON.parse(b.dataset.load); $('stockHp').value = p.stockHp; $('redline').value = p.redline; setProfile(p.profile); ids.forEach(i => $(i).value = p[i]); update(); });
  document.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => { if (confirm('Delete this setup?')) { await MR.post('/api/tuning/save.php', { action: 'delete', id: +b.dataset.del }); location.reload(); } });
  setProfile('daily');
})();
