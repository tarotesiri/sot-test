(function () {
  const v = document.getElementById('lms-video');
  if (!v) return;

  const batchId = v.dataset.batch;
  const uid     = v.dataset.uid;
  const url     = v.dataset.progressUrl;
  const csrf    = v.dataset.csrf;
  const resume  = parseInt(v.dataset.resume || '0', 10);
  const minPct = parseInt(v.dataset.minPct || '100', 10); // ดึงค่ามา
  
  let lastSent  = 0;
  let duration  = 0;

  v.addEventListener('loadedmetadata', () => {
    duration = Math.floor(v.duration) || 0;
    if (resume > 0 && resume < duration - 2) v.currentTime = resume;
  });

  function send(force) {
    if (duration <= 0) return;
    const now = Math.floor(v.currentTime);
    if (!force && now - lastSent < 10) return;
    lastSent = now;
    fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-CSRF-Token': csrf
      },
      body: `_token=${encodeURIComponent(csrf)}&batch_id=${batchId}&lesson_uid=${encodeURIComponent(uid)}&lesson_type=video&current=${now}&duration=${duration}&min_pct=${minPct}`,
      keepalive: true,
    }).catch(() => {});
  }

  v.addEventListener('timeupdate', () => send(false));
  v.addEventListener('pause',      () => send(true));
  v.addEventListener('ended',      () => send(true));
  v.addEventListener('seeked',     () => send(true));
  window.addEventListener('beforeunload', () => send(true));
})();