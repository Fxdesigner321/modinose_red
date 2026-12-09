(() => {
  const share = async id => { const u = location.origin + location.pathname.replace(/\/profile\/.*|\/community\/.*/, '/community/') + '?post=' + id;
    try { await navigator.clipboard.writeText(u); } catch (e) { prompt('Copy link:', u); return; } };
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-act]'); if (!b) return; const a = b.dataset.act;
    try {
      if (a === 'like' || a === 'save') { const r = await MR.post('/api/community/action.php', { action: a, post_id: +b.dataset.post });
        b.classList.toggle('text-danger', r.on && a === 'like'); b.classList.toggle('text-warning', r.on && a === 'save'); b.querySelector('i').className = 'bi ' + (a === 'like' ? (r.on ? 'bi-heart-fill' : 'bi-heart') : (r.on ? 'bi-bookmark-fill' : 'bi-bookmark')); const c = b.querySelector('.n'); if (c) c.textContent = r.count; }
      else if (a === 'follow') { const r = await MR.post('/api/community/action.php', { action: 'follow', user_id: +b.dataset.user }); b.textContent = r.on ? 'Following' : 'Follow'; b.classList.toggle('btn-red', !r.on); b.classList.toggle('btn-outline-light', r.on); }
      else if (a === 'share') { await share(b.dataset.post); b.innerHTML = '<i class="bi bi-check2"></i> Link copied'; }
      else if (a === 'delete') { if (confirm('Delete this post?')) { await MR.post('/api/community/action.php', { action: 'delete_post', post_id: +b.dataset.post }); b.closest('.post').remove(); } }
      else if (a === 'toggle-comments') document.getElementById('cm' + b.dataset.post).classList.toggle('d-none');
    } catch (err) { alert(err.message); }
  });
  document.addEventListener('submit', async e => {
    const f = e.target.closest('[data-comment-form]'); if (!f) return; e.preventDefault();
    const inp = f.querySelector('input'); if (!inp.value.trim()) return;
    try { const r = await MR.post('/api/community/action.php', { action: 'comment', post_id: +f.dataset.commentForm, body: inp.value });
      const d = document.createElement('div'); d.className = 'small py-1'; const s = document.createElement('strong'); s.textContent = r.username + ' '; d.append(s, document.createTextNode(r.body));
      f.parentElement.querySelector('.clist').append(d); inp.value = ''; const n = document.querySelector(`[data-act=toggle-comments][data-post="${f.dataset.commentForm}"] .n`); if (n) n.textContent = +n.textContent + 1;
    } catch (err) { alert(err.message); }
  });
})();
