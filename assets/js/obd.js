// ELM327 over Web Serial / Web Bluetooth. Nothing is shown unless it came from the adapter or Demo mode (labelled).
(() => {
  const $ = id => document.getElementById(id);
  const FUEL = { 1: 'Open loop (engine cold)', 2: 'Closed loop', 4: 'Open loop (load/decel)', 8: 'Open loop (system fault)', 16: 'Closed loop (O2 fault)' };
  let mode = 'none'; // none | obd2 | demo
  let adapterName = '', closer = null, polling = false, supported = null, codes = [];
  const live = {};
  const enc = new TextEncoder(), dec = new TextDecoder();

  // ---------- ELM327 transport ----------
  const elm = { buf: '', waiter: null, write: null, q: Promise.resolve(),
    onData(t) { this.buf += t; if (this.waiter && this.buf.includes('>')) { const w = this.waiter; this.waiter = null; clearTimeout(w.t); const o = this.buf; this.buf = ''; w.res(o.replace(/>/g, '')); } },
    cmd(c, ms = 4000) {
      this.q = this.q.catch(() => {}).then(() => new Promise((res, rej) => {
        this.buf = ''; const t = setTimeout(() => { this.waiter = null; rej(new Error('Adapter timeout on ' + c)); }, ms);
        this.waiter = { res, t }; this.write(c + '\r').catch(rej);
      }));
      return this.q;
    } };

  function bytesOf(txt, cmd) {
    const lines = txt.split(/[\r\n]+/).map(s => s.trim()).filter(s => s && s !== cmd && !/SEARCHING/i.test(s));
    const joined = lines.join(' ');
    if (/NO DATA|UNABLE|ERROR|STOPPED|\?/i.test(joined)) return null;
    const out = [];
    for (let l of lines) { l = l.replace(/^\d+:/, '').trim(); if (/^[0-9A-F]{3}$/i.test(l)) continue; l.split(/\s+/).forEach(h => { if (/^[0-9A-F]{2}$/i.test(h)) out.push(parseInt(h, 16)); }); }
    return out;
  }
  async function pid(p) {
    const cmd = '01' + p, b = bytesOf(await elm.cmd(cmd), cmd); if (!b) return null;
    const i = b.findIndex((x, k) => x === 0x41 && b[k + 1] === parseInt(p, 16)); return i < 0 ? null : b.slice(i + 2);
  }
  async function initAdapter() {
    await elm.cmd('ATZ', 6000); await elm.cmd('ATE0'); await elm.cmd('ATL0'); await elm.cmd('ATH0'); await elm.cmd('ATSP0');
    const ver = (await elm.cmd('ATI')).replace(/[\r\n]+/g, ' ').trim(); adapterName = ver || 'ELM327';
    const r = await elm.cmd('0100', 12000); if (!bytesOf(r, '0100')) throw new Error('Adapter connected, but the ECU did not answer. Turn the ignition ON and check the adapter is seated in the OBD port.');
    supported = new Set();
    for (const base of [0x00, 0x20, 0x40]) {
      const b = await pid(base.toString(16).padStart(2, '0')); if (!b || b.length < 4) break;
      for (let i = 0; i < 32; i++) if (b[i >> 3] & (0x80 >> (i & 7))) supported.add(base + i + 1);
      if (!(b[3] & 1)) break;
    }
  }
  const has = n => !supported || supported.has(n);

  // ---------- Transports ----------
  async function connectSerial() {
    if (!navigator.serial) throw new Error('Web Serial is not available. Use Chrome or Edge on localhost/HTTPS.');
    const port = await navigator.serial.requestPort(); await port.open({ baudRate: +$('baud').value });
    const writer = port.writable.getWriter(), reader = port.readable.getReader();
    (async () => { try { for (;;) { const { value, done } = await reader.read(); if (done) break; elm.onData(dec.decode(value)); } } catch (e) {} })();
    elm.write = s => writer.write(enc.encode(s));
    closer = async () => { try { await reader.cancel(); writer.releaseLock(); await port.close(); } catch (e) {} };
  }
  async function connectBle() {
    if (!navigator.bluetooth) throw new Error('Web Bluetooth is not available. Use Chrome or Edge on localhost/HTTPS.');
    const dev = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: [0xFFF0, 0xFFE0, 0x18F0, 'e7810a71-73ae-499d-8c15-faa9aef0c3f2'] });
    const srv = await dev.gatt.connect(); let wc = null, nc = null;
    for (const s of await srv.getPrimaryServices()) for (const c of await s.getCharacteristics()) {
      if (!nc && c.properties.notify) nc = c; if (!wc && (c.properties.write || c.properties.writeWithoutResponse)) wc = c;
    }
    if (!wc || !nc) { srv.disconnect(); throw new Error('This Bluetooth device does not look like a BLE OBD2 adapter.'); }
    await nc.startNotifications(); nc.addEventListener('characteristicvaluechanged', e => elm.onData(dec.decode(e.target.value)));
    elm.write = async s => { const b = enc.encode(s); for (let i = 0; i < b.length; i += 20) { const ch = b.slice(i, i + 20); wc.properties.writeWithoutResponse ? await wc.writeValueWithoutResponse(ch) : await wc.writeValue(ch); } };
    closer = async () => { try { srv.disconnect(); } catch (e) {} }; adapterName = dev.name || 'BLE adapter';
  }

  // ---------- Gauges / chart ----------
  const G = { rpm: ['gRpm', 'RPM', 0, 8000, ''], speed: ['gSpeed', 'SPEED', 0, 240, 'km/h'], coolant: ['gCool', 'COOLANT', 0, 130, '°C'], throttle: ['gThr', 'THROTTLE', 0, 100, '%'] };
  function gauge(key, val) {
    const [id, label, min, max, unit] = G[key], c = $(id), x = c.getContext('2d'), w = c.width, h = c.height;
    x.clearRect(0, 0, w, h); const cx = w / 2, cy = h - 28, r = 70, a0 = Math.PI, a1 = 2 * Math.PI;
    x.lineWidth = 12; x.lineCap = 'round'; x.strokeStyle = '#333'; x.beginPath(); x.arc(cx, cy, r, a0, a1); x.stroke();
    if (val != null) { const f = Math.max(0, Math.min(1, (val - min) / (max - min))); x.strokeStyle = '#E10600'; x.beginPath(); x.arc(cx, cy, r, a0, a0 + f * Math.PI); x.stroke(); }
    x.fillStyle = '#fff'; x.textAlign = 'center'; x.font = 'italic 800 30px "Barlow Condensed",sans-serif'; x.fillText(val == null ? '--' : Math.round(val), cx, cy - 4);
    x.font = '12px Barlow,sans-serif'; x.fillStyle = '#A0A0A0'; x.fillText(label + (unit ? ' · ' + unit : ''), cx, cy + 18);
  }
  Object.keys(G).forEach(k => gauge(k, null));
  const chart = new Chart($('chart'), { type: 'line', data: { labels: [], datasets: [
    { label: 'RPM', data: [], borderColor: '#E10600', tension: .3, pointRadius: 0, yAxisID: 'y' },
    { label: 'Speed km/h', data: [], borderColor: '#A0A0A0', tension: .3, pointRadius: 0, yAxisID: 'y1' }] },
    options: { animation: false, scales: { y: { grid: { color: '#2e2e2e' } }, y1: { position: 'right', grid: { drawOnChartArea: false } }, x: { display: false } }, plugins: { legend: { labels: { color: '#ccc' } } } } });

  function show(d) {
    Object.assign(live, d);
    ['rpm', 'speed', 'coolant', 'throttle'].forEach(k => gauge(k, live[k] ?? null));
    $('t_iat').textContent = live.iat ?? '--'; $('t_o2').textContent = live.o2 ?? '--'; $('t_fuel').textContent = live.fuel ?? '--'; $('t_voltage').textContent = live.voltage ?? '--';
    if (live.rpm != null) { const d0 = chart.data; d0.labels.push(''); d0.datasets[0].data.push(live.rpm); d0.datasets[1].data.push(live.speed ?? null); if (d0.labels.length > 90) { d0.labels.shift(); d0.datasets.forEach(s => s.data.shift()); } chart.update(); }
  }

  // ---------- Real polling ----------
  async function pollOnce() {
    const d = {}; let b;
    if (has(0x0C) && (b = await pid('0C'))) d.rpm = (b[0] * 256 + b[1]) / 4;
    if (has(0x0D) && (b = await pid('0D'))) d.speed = b[0];
    if (has(0x05) && (b = await pid('05'))) d.coolant = b[0] - 40;
    if (has(0x11) && (b = await pid('11'))) d.throttle = +(b[0] * 100 / 255).toFixed(1);
    if (has(0x0F) && (b = await pid('0F'))) d.iat = b[0] - 40;
    if (has(0x14) && (b = await pid('14'))) d.o2 = +(b[0] / 200).toFixed(3);
    if (has(0x03) && (b = await pid('03'))) d.fuel = FUEL[b[0]] || 'Code ' + b[0];
    if (has(0x42) && (b = await pid('42'))) d.voltage = +((b[0] * 256 + b[1]) / 1000).toFixed(2);
    show(d);
  }
  async function loop() {
    polling = true; $('btnLive').innerHTML = '<i class="bi bi-stop-circle"></i> Stop live data';
    try { while (polling) { mode === 'demo' ? demoTick() : await pollOnce(); await new Promise(r => setTimeout(r, mode === 'demo' ? 400 : 150)); } }
    catch (e) { setMode('error: ' + e.message); polling = false; }
    $('btnLive').innerHTML = '<i class="bi bi-activity"></i> Start live data';
  }

  // ---------- DTCs ----------
  function dtcName(b1, b2) { return 'PCBU'[b1 >> 6] + ((b1 >> 4) & 3) + (b1 & 15).toString(16).toUpperCase() + b2.toString(16).toUpperCase().padStart(2, '0'); }
  async function readCodes() {
    if (mode === 'demo') { codes = ['P0301', 'P0171']; return renderCodes(); }
    const b = bytesOf(await elm.cmd('03', 8000), '03'); if (b === null) { codes = []; return renderCodes(); }
    let i = b.indexOf(0x43); if (i < 0) throw new Error('Unexpected answer to the trouble-code request.'); let d = b.slice(i + 1); if (d.length % 2) d.shift();
    codes = []; for (let k = 0; k + 1 < d.length; k += 2) if (d[k] || d[k + 1]) codes.push(dtcName(d[k], d[k + 1])); renderCodes();
  }
  function renderCodes() {
    const el = $('dtcList'); if (!codes.length) { el.innerHTML = '<span class="text-success">No stored trouble codes.</span>'; return; }
    el.innerHTML = codes.map(c => { const d = (window.MR_DTC || {})[c]; const sev = d ? { high: 'bg-danger', medium: 'bg-warning text-dark', low: 'bg-secondary' }[d.severity] : 'bg-secondary';
      return `<div class="border-top border-secondary-subtle py-2"><strong>${c}</strong> <span class="badge ${sev}">${d ? d.severity : 'unknown'}</span><div>${d ? esc(d.description) : 'Not in the local code database. Look up the manufacturer-specific meaning.'}</div><div class="text-muted">${d ? esc(d.advice) : ''}</div></div>`; }).join('');
  }
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  async function clearCodes() {
    if (!confirm('Clear stored trouble codes and reset the check-engine light? Only do this after the fault is fixed or recorded.')) return;
    if (mode === 'demo') { codes = []; return renderCodes(); }
    const r = await elm.cmd('04', 8000); if (!/44/.test(r)) throw new Error('The ECU did not confirm clearing (some vehicles require ignition ON / engine OFF).'); codes = []; renderCodes();
  }

  // ---------- Demo mode (clearly fake) ----------
  let t0 = 0;
  function demoTick() { t0 += .2; show({ rpm: Math.round(1800 + 900 * Math.sin(t0)), speed: Math.round(60 + 30 * Math.sin(t0 / 2)), coolant: 88, throttle: +(20 + 10 * Math.sin(t0)).toFixed(1), iat: 32, o2: +(0.45 + .3 * Math.sin(t0 * 3)).toFixed(3), fuel: 'Closed loop (DEMO)', voltage: 14.1 }); }

  // ---------- UI ----------
  function setMode(text, cls) { $('modeText').textContent = text; $('modeBanner').className = 'alert py-2 mb-3 ' + (cls || 'alert-secondary'); }
  function connected(m, label) {
    mode = m; ['btnLive', 'btnRead', 'btnClear', 'btnSave', 'btnDisc'].forEach(i => $(i).disabled = false);
    m === 'demo' ? setMode('DEMO MODE: all values are simulated. Nothing here comes from a real vehicle.', 'alert-warning') : setMode('Connected to real vehicle via ' + label + (supported ? ' · ' + supported.size + ' PIDs supported' : ''), 'alert-success');
  }
  async function disconnect() { polling = false; if (closer) await closer(); closer = null; mode = 'none'; ['btnLive', 'btnRead', 'btnClear', 'btnSave', 'btnDisc'].forEach(i => $(i).disabled = true); setMode('Not connected. No data is shown until you connect a real OBD2 adapter or start Demo mode.'); Object.keys(G).forEach(k => gauge(k, null)); }
  const guard = fn => async () => { try { await fn(); } catch (e) { setMode(e.message, 'alert-danger'); if (e.name !== 'NotFoundError') console.error(e); } };

  $('btnSerial').onclick = guard(async () => { setMode('Connecting…'); await connectSerial(); await initAdapter(); connected('obd2', 'USB/Serial · ' + adapterName); });
  $('btnBle').onclick = guard(async () => { setMode('Connecting…'); await connectBle(); await initAdapter(); connected('obd2', 'Bluetooth · ' + adapterName); });
  $('btnDemo').onclick = () => { adapterName = 'Demo'; connected('demo'); };
  $('btnDisc').onclick = disconnect;
  $('btnLive').onclick = () => { polling ? polling = false : loop(); };
  $('btnRead').onclick = guard(readCodes); $('btnClear').onclick = guard(clearCodes);
  $('btnSave').onclick = guard(async () => {
    const r = await MR.post('/api/diagnostics/save.php', { source: mode === 'demo' ? 'demo' : 'obd2', adapter: adapterName, vehicle_id: $('vehicleSel').value, dtcs: codes, live });
    location.href = 'report.php?id=' + r.id;
  });
  document.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => { if (confirm('Delete this report?')) { await MR.post('/api/diagnostics/save.php', { action: 'delete', id: +b.dataset.del }); location.reload(); } });
})();
