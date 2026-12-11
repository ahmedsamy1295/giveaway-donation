/* GiveHope - front-end behaviour (validation, countdowns, animations) */
document.addEventListener('DOMContentLoaded', () => {

  /* Scroll reveal */
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('visible'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    reveals.forEach(el => io.observe(el));
  } else { reveals.forEach(el => el.classList.add('visible')); }

  /* Animated progress bars (width set from data-percent) */
  document.querySelectorAll('.progress-bar[data-percent]').forEach(bar => {
    requestAnimationFrame(() => setTimeout(() => { bar.style.width = bar.dataset.percent + '%'; }, 150));
  });

  /* Count-up numbers */
  document.querySelectorAll('[data-count]').forEach(el => {
    const target = parseFloat(el.dataset.count), prefix = el.dataset.prefix || '', suffix = el.dataset.suffix || '';
    const fmt = n => prefix + Math.round(n).toLocaleString('en-US') + suffix;
    let started = false;
    const run = () => {
      if (started) return; started = true;
      const t0 = performance.now(), dur = 1400;
      const tick = now => {
        const p = Math.min(1, (now - t0) / dur);
        el.textContent = fmt(target * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((es, o) => { if (es[0].isIntersecting) { run(); o.disconnect(); } }).observe(el);
    } else { run(); }
  });

  /* Countdown timers: <div class="countdown" data-deadline="2026-12-31T23:59:00"> */
  const timers = document.querySelectorAll('.countdown[data-deadline]');
  const pad = n => String(n).padStart(2, '0');
  function updateTimers() {
    timers.forEach(el => {
      const end = new Date(el.dataset.deadline.replace(' ', 'T')).getTime();
      let diff = Math.floor((end - Date.now()) / 1000);
      if (isNaN(end)) return;
      if (diff <= 0) {
        el.classList.add('ended');
        el.innerHTML = '<div class="unit"><b>Ended</b><span>Deadline passed</span></div>';
        el.removeAttribute('data-deadline');
        return;
      }
      const d = Math.floor(diff / 86400); diff %= 86400;
      const h = Math.floor(diff / 3600); diff %= 3600;
      const m = Math.floor(diff / 60), s = diff % 60;
      el.innerHTML = `<div class="unit"><b>${d}</b><span>Days</span></div><div class="unit"><b>${pad(h)}</b><span>Hrs</span></div>` +
                     `<div class="unit"><b>${pad(m)}</b><span>Min</span></div><div class="unit"><b>${pad(s)}</b><span>Sec</span></div>`;
    });
  }
  if (timers.length) { updateTimers(); setInterval(updateTimers, 1000); }

  /* Quick-amount buttons on donation forms */
  document.querySelectorAll('[data-amount]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.querySelector(btn.dataset.target || '#amount');
      if (input) { input.value = btn.dataset.amount; input.dispatchEvent(new Event('input')); input.focus(); }
    });
  });

  /* Confirm dialogs for destructive actions */
  document.querySelectorAll('form[data-confirm]').forEach(f => {
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  /* Client-side validation (backend validates again) */
  const rules = {
    required: (v) => v.trim() !== '' || 'This field is required.',
    email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Enter a valid email address.',
    minlength: (v, n) => v.length >= n || `Must be at least ${n} characters.`,
    min: (v, n) => parseFloat(v) >= parseFloat(n) || `Minimum value is ${n}.`,
    max: (v, n) => parseFloat(v) <= parseFloat(n) || `Maximum value is ${n}.`,
  };
  document.querySelectorAll('form.needs-validation').forEach(form => {
    form.setAttribute('novalidate', '');
    const fields = () => form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), textarea, select');

    function check(field) {
      const v = field.value;
      let msg = '';
      if (field.required) { const r = rules.required(v); if (r !== true) msg = r; }
      if (!msg && v !== '') {
        if (field.type === 'email') { const r = rules.email(v); if (r !== true) msg = r; }
        if (!msg && field.minLength > 0) { const r = rules.minlength(v, field.minLength); if (r !== true) msg = r; }
        if (!msg && field.type === 'number') {
          if (field.min !== '') { const r = rules.min(v, field.min); if (r !== true) msg = r; }
          if (!msg && field.max !== '') { const r = rules.max(v, field.max); if (r !== true) msg = r; }
        }
        if (!msg && field.dataset.match) {
          const other = form.querySelector(field.dataset.match);
          if (other && other.value !== v) msg = 'Passwords do not match.';
        }
        if (!msg && field.dataset.pattern) {
          if (!new RegExp(field.dataset.pattern).test(v)) msg = field.dataset.patternMsg || 'Invalid format.';
        }
      }
      field.classList.toggle('is-invalid', msg !== '');
      field.classList.toggle('is-valid', msg === '' && v !== '');
      let fb = field.parentElement.querySelector('.invalid-feedback.js');
      if (msg) {
        if (!fb) { fb = document.createElement('div'); fb.className = 'invalid-feedback js'; field.insertAdjacentElement('afterend', fb); }
        fb.textContent = msg;
      } else if (fb) { fb.remove(); }
      return msg === '';
    }
    form.addEventListener('submit', e => {
      let ok = true;
      fields().forEach(f => { if (!check(f)) ok = false; });
      if (!ok) { e.preventDefault(); const bad = form.querySelector('.is-invalid'); if (bad) bad.focus(); }
    });
    form.addEventListener('input', e => { if (e.target.matches('input, textarea, select') && e.target.type !== 'hidden') check(e.target); });
  });

  /* Password visibility toggle */
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.querySelector(btn.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  });

  /* Auto-dismiss flash messages */
  setTimeout(() => {
    document.querySelectorAll('.flash-wrap .alert').forEach(a => { if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(a).close(); });
  }, 6000);
});
