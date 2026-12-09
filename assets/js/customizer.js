(() => {
  const cfg = window.MR_CUSTOMIZER; if (!cfg) return;
  const $ = id => document.getElementById(id);
  const W = 1200; let H, stage, main, uiLayer, tr, drawing = null;
  const hist = []; let hi = -1; let busy = false;
  const S = { tool: 'select' };
  const FINISH = { gloss: ['color', .92], matte: ['color', .72], metallic: ['overlay', .85], pearl: ['soft-light', .95] };
  const SWATCHES = ['#E10600', '#1c3d8f', '#0b0b0b', '#e8e8e8', '#6d7479', '#f28c00', '#1f8a4c', '#8e2de2'];

  const img = new Image();
  img.onload = init; img.onerror = () => $('status').textContent = 'Could not load the vehicle photo.';
  img.src = cfg.image;

  function col() { return $('slot').value === '2' ? $('color2').value : $('color1').value; }
  function layers() { return main.getChildren(n => n.name() !== 'base'); }
  function snapshot() { return JSON.stringify(layers().map(n => n.toJSON())); }

  function init() {
    H = Math.round(W * img.naturalHeight / img.naturalWidth);
    stage = new Konva.Stage({ container: 'stage', width: W, height: H });
    main = new Konva.Layer(); uiLayer = new Konva.Layer();
    main.add(new Konva.Image({ image: img, width: W, height: H, name: 'base', listening: false }));
    stage.add(main, uiLayer);
    tr = new Konva.Transformer({ rotateEnabled: true, keepRatio: false, borderStroke: '#E10600', anchorStroke: '#E10600' });
    uiLayer.add(tr);
    if (cfg.state && Array.isArray(cfg.state.layers)) restore(JSON.stringify(cfg.state.layers));
    fit(); window.addEventListener('resize', fit);
    SWATCHES.forEach(c => { const b = document.createElement('button'); b.className = 'swatch'; b.style.background = c; b.onclick = () => { $('color1').value = c; $('slot').value = '1'; }; $('swatches').appendChild(b); });
    bind(); pushHist(); setTool('select');
    $('status').textContent = 'Ready. Pick a tool on the left.';
  }

  function fit() {
    const w = $('stageWrap').clientWidth; const k = w / W;
    stage.width(w); stage.height(H * k); stage.scale({ x: k, y: k });
  }

  function pushHist() { hist.splice(hi + 1); hist.push(snapshot()); hi = hist.length - 1; }
  function restore(json) {
    tr.nodes([]); layers().forEach(n => n.destroy());
    JSON.parse(json).forEach(s => { const n = Konva.Node.create(s); main.add(n); });
    layers().forEach(n => n.draggable(S.tool === 'select'));
    main.batchDraw();
  }
  function undo() { if (hi > 0) { hi--; restore(hist[hi]); } }
  function redo() { if (hi < hist.length - 1) { hi++; restore(hist[hi]); } }

  function setTool(t) {
    S.tool = t; tr.nodes([]);
    document.querySelectorAll('.tool-btn').forEach(b => b.classList.toggle('active', b.dataset.tool === t));
    document.querySelectorAll('#opts [data-for]').forEach(el => el.style.display = el.dataset.for.split(' ').includes(t) ? '' : 'none');
    stage.container().style.cursor = ['paint', 'tint', 'glow'].includes(t) ? 'crosshair' : 'default';
    main.getChildren(n => n.name() !== 'base').forEach(n => n.draggable(t === 'select'));
    $('sizeVal').textContent = $('size').value; $('rimVal').textContent = $('rimSize').value; $('tyreVal').textContent = $('tyre').value;
  }

  function pos() { return main.getRelativePointerPosition(); }

  function brushProps() {
    const size = +$('size').value;
    if (S.tool === 'tint') return { stroke: '#000', opacity: .55, globalCompositeOperation: 'multiply', strokeWidth: size };
    if (S.tool === 'glow') return { stroke: col(), opacity: .85, globalCompositeOperation: 'screen', strokeWidth: size, shadowColor: col(), shadowBlur: size, shadowOpacity: .9 };
    const [op, a] = FINISH[$('finish').value];
    return { stroke: col(), opacity: a, globalCompositeOperation: op, strokeWidth: size };
  }

  function bind() {
    const down = e => {
      if (e.target.getParent()?.className === 'Transformer') return;
      const t = S.tool, p = pos();
      if (['paint', 'tint', 'glow'].includes(t)) {
        drawing = new Konva.Line({ points: [p.x, p.y], lineCap: 'round', lineJoin: 'round', tension: .35, name: 'stroke', ...brushProps() });
        main.add(drawing);
      } else if (t === 'rim') place(makeRim(p)); else if (t === 'part') place(makePart(p));
      else if (t === 'stripe') place(makeStripe(p)); else if (t === 'text') place(makeText(p));
      else if (t === 'erase') { const n = e.target; if (n && n.name() !== 'base' && n.getLayer() === main) { (n.getParent() !== main ? n.getParent() : n).destroy(); pushHist(); } }
      else if (t === 'select') {
        const n = e.target; if (n === stage || n.name() === 'base') tr.nodes([]);
        else { const top = n.getParent() !== main ? n.getParent() : n; if (top.getLayer() === main) tr.nodes([top]); }
      }
    };
    stage.on('mousedown touchstart', down);
    stage.on('mousemove touchmove', () => { if (drawing) { const p = pos(); drawing.points(drawing.points().concat([p.x, p.y])); main.batchDraw(); } });
    window.addEventListener('mouseup', end); window.addEventListener('touchend', end);
    stage.on('dragend transformend', pushHist);

    document.querySelectorAll('.tool-btn').forEach(b => b.onclick = () => setTool(b.dataset.tool));
    ['size', 'rimSize', 'tyre'].forEach(id => $(id).oninput = () => { $('sizeVal').textContent = $('size').value; $('rimVal').textContent = $('rimSize').value; $('tyreVal').textContent = $('tyre').value; });
    $('undo').onclick = undo; $('redo').onclick = redo;
    $('reset').onclick = () => { if (confirm('Remove all layers?')) { layers().forEach(n => n.destroy()); tr.nodes([]); pushHist(); } };
    $('delSel').onclick = () => { tr.nodes().forEach(n => n.destroy()); tr.nodes([]); pushHist(); };
    const hide = v => { tr.nodes([]); layers().forEach(n => n.visible(v)); main.batchDraw(); };
    ['mousedown', 'touchstart'].forEach(ev => $('compare').addEventListener(ev, () => hide(false)));
    ['mouseup', 'mouseleave', 'touchend'].forEach(ev => $('compare').addEventListener(ev, () => hide(true)));
    document.addEventListener('keydown', e => {
      if (/input|textarea|select/i.test(e.target.tagName)) return;
      if (e.key === 'Delete' || e.key === 'Backspace') $('delSel').click();
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); e.shiftKey ? redo() : undo(); }
    });
    $('dlPng').onclick = () => download(1); $('dlHd').onclick = () => download(2);
    $('save').onclick = save;
    document.querySelectorAll('[data-del-project]').forEach(b => b.onclick = async () => {
      if (!confirm('Delete this saved version?')) return;
      await MR.post('/api/customization/save.php', { action: 'delete', id: +b.dataset.delProject }); location.reload();
    });
  }
  function end() { if (drawing) { drawing = null; pushHist(); } }
  function place(node) { main.add(node); node.draggable(false); tr.nodes([]); pushHist(); main.batchDraw(); }

  function makeRim(p) {
    const R = +$('rimSize').value / 2, c = col(), g = new Konva.Group({ x: p.x, y: p.y, name: 'rim' });
    g.add(new Konva.Circle({ radius: R + +$('tyre').value, stroke: '#0a0a0a', strokeWidth: +$('tyre').value * 1.4, opacity: .55 }));
    g.add(new Konva.Circle({ radius: R, fill: '#0e0e0e', opacity: .92 }));
    const d = $('rimDesign').value, cfgD = { five: [5, .15], multi: [12, .055], mesh: [28, .03], racing: [6, .11] }[d];
    for (let i = 0; i < cfgD[0]; i++) g.add(new Konva.Rect({ width: R * .88, height: R * cfgD[1] * 2, offsetY: R * cfgD[1], fill: c, rotation: i * 360 / cfgD[0] + (d === 'multi' ? 8 : 0), cornerRadius: 2 }));
    if (d === 'mesh') [.35, .62].forEach(f => g.add(new Konva.Circle({ radius: R * f, stroke: c, strokeWidth: R * .03 })));
    g.add(new Konva.Circle({ radius: R, stroke: c, strokeWidth: R * .08 }));
    g.add(new Konva.Circle({ radius: R * .17, fill: c, stroke: '#111', strokeWidth: 2 }));
    return g;
  }
  function partFill(c) { return $('carbon').checked ? { fillLinearGradientStartPoint: { x: 0, y: 0 }, fillLinearGradientEndPoint: { x: 40, y: 40 }, fillLinearGradientColorStops: [0, '#2a2a2a', .5, '#0d0d0d', 1, '#3a3a3a'] } : { fill: c }; }
  function makePart(p) {
    const t = $('partType').value, c = col(), f = partFill(c), g = new Konva.Group({ x: p.x, y: p.y, name: 'part' });
    const o = { stroke: '#000', strokeWidth: 1.5, ...f };
    if (t === 'spoiler') { g.add(new Konva.Rect({ x: -6, y: 0, width: 8, height: 46, ...o }), new Konva.Rect({ x: 120, y: 0, width: 8, height: 46, ...o }), new Konva.Line({ points: [-20, 4, 140, 0, 144, 16, -16, 22], closed: true, ...o })); }
    else if (t === 'splitter') g.add(new Konva.Line({ points: [0, 0, 190, 0, 160, 18, 20, 18], closed: true, ...o }));
    else if (t === 'skirt') g.add(new Konva.Line({ points: [0, 0, 360, 0, 345, 16, 12, 16], closed: true, ...o }));
    else if (t === 'diffuser') { g.add(new Konva.Line({ points: [0, 0, 170, 0, 150, 30, 20, 30], closed: true, ...o })); for (let i = 1; i < 6; i++) g.add(new Konva.Line({ points: [20 + i * 25, 2, 24 + i * 22, 28], stroke: '#000', strokeWidth: 3 })); }
    else if (t === 'exhaust') [0, 52].forEach(x => g.add(new Konva.Circle({ x: x, y: 0, radius: 18, stroke: '#c9c9c9', strokeWidth: 6, fill: '#050505' })));
    else if (t === 'scoop') g.add(new Konva.Line({ points: [0, 40, 20, 0, 150, 0, 170, 40], closed: true, tension: 0, ...o }), new Konva.Rect({ x: 30, y: 8, width: 110, height: 14, fill: '#000', cornerRadius: 3 }));
    return g;
  }
  function makeStripe(p) {
    const t = $('stripeType').value, c = col(), g = new Konva.Group({ x: p.x - 300, y: p.y - 20, name: 'stripe' });
    const bar = (y, h) => new Konva.Rect({ x: 0, y, width: 600, height: h, fill: c, opacity: .92, skewX: -.15 });
    if (t === 'dual') g.add(bar(0, 22), bar(32, 22)); else if (t === 'single') g.add(bar(0, 36)); else g.add(bar(0, 7));
    return g;
  }
  function makeText(p) {
    return new Konva.Text({ x: p.x - 80, y: p.y - 18, text: $('decalText').value || 'MODINOSE', fontSize: 40, fontStyle: 'italic bold', fontFamily: 'Barlow Condensed, Arial', fill: col(), stroke: '#000', strokeWidth: .6, name: 'decal' });
  }

  function exportURL(mult, type, q, targetW) {
    tr.nodes([]); const k = stage.scaleX();
    const ratio = targetW ? targetW / (W * k) : (W / (W * k)) * mult;
    return stage.toDataURL({ pixelRatio: ratio, mimeType: type, quality: q });
  }
  function download(m) {
    const a = document.createElement('a'); a.href = exportURL(m, 'image/png'); a.download = 'modinose-red-build' + (m > 1 ? '-hd' : '') + '.png'; a.click();
  }
  async function save() {
    if (busy) return; const name = prompt('Name this version:', cfg.projectName || 'Build ' + new Date().toLocaleDateString()); if (!name) return;
    busy = true; $('status').textContent = 'Saving…';
    try {
      const r = await MR.post('/api/customization/save.php', { vehicle_id: cfg.vehicleId, name, thumb: exportURL(1, 'image/jpeg', .8, 480), state: { image_id: cfg.imageId, layers: JSON.parse(snapshot()) } });
      location.href = location.pathname + '?project=' + r.id;
    } catch (e) { $('status').textContent = 'Save failed: ' + e.message; busy = false; }
  }
})();
