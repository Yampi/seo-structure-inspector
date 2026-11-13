/**
 * Baloa Structure Auditor SEO - Action Plan Interactivity
 * Manages task completion, progress tracking, code copying, and filter controls.
 */

document.addEventListener('DOMContentLoaded', function() {
  const urlParam = new URL(window.location.href).searchParams.get('url') || window.location.pathname;
  const storageKey = 'baloa_ap_completed_' + btoa(urlParam).substring(0, 32);

  // 1. Load saved state from localStorage
  let completedTasks = {};
  try {
    const saved = localStorage.getItem(storageKey);
    if (saved) {
      completedTasks = JSON.parse(saved);
    }
  } catch (e) {}

  const checkboxes = document.querySelectorAll('.task-checkbox');
  const cards = document.querySelectorAll('.baloa-action-card');
  const totalTasks = checkboxes.length;

  function updateProgress() {
    let completedCount = 0;
    checkboxes.forEach(function(cb) {
      const card = cb.closest('.baloa-action-card');
      const id = cb.getAttribute('data-id');
      if (completedTasks[id]) {
        cb.checked = true;
        if (card) card.classList.add('is-completed');
        completedCount++;
      } else {
        cb.checked = false;
        if (card) card.classList.remove('is-completed');
      }
    });

    const pct = totalTasks > 0 ? Math.round((completedCount / totalTasks) * 100) : 0;
    const bar = document.getElementById('baloa-ap-progress-bar');
    const text = document.getElementById('baloa-ap-progress-text');
    if (bar) bar.style.width = pct + '%';
    if (text) text.textContent = pct + '% (' + completedCount + '/' + totalTasks + ')';
  }

  // Initial state setup
  updateProgress();

  // 2. Bind Checkbox changes
  checkboxes.forEach(function(cb) {
    cb.addEventListener('change', function() {
      const id = cb.getAttribute('data-id');
      if (cb.checked) {
        completedTasks[id] = true;
      } else {
        delete completedTasks[id];
      }
      try {
        localStorage.setItem(storageKey, JSON.stringify(completedTasks));
      } catch (e) {}
      updateProgress();
    });
  });

  // 3. Toggle All Tasks Button
  const toggleAllBtn = document.getElementById('baloa-toggle-all-btn');
  if (toggleAllBtn) {
    toggleAllBtn.addEventListener('click', function() {
      const allCompleted = Object.keys(completedTasks).length === totalTasks;
      if (allCompleted) {
        completedTasks = {};
        toggleAllBtn.textContent = '✓ Marcar todas';
      } else {
        checkboxes.forEach(function(cb) {
          const id = cb.getAttribute('data-id');
          if (id) completedTasks[id] = true;
        });
        toggleAllBtn.textContent = 'Desmarcar todas';
      }
      try {
        localStorage.setItem(storageKey, JSON.stringify(completedTasks));
      } catch (e) {}
      updateProgress();
    });
  }

  // 4. Filter Buttons (All, Critical, Warning, Pending)
  const filterBtns = document.querySelectorAll('.baloa-filter-btn');
  filterBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      const filter = btn.getAttribute('data-filter');
      cards.forEach(function(card) {
        const sev = card.getAttribute('data-severity');
        const id = card.getAttribute('data-id');
        const isDone = !!completedTasks[id];

        if (filter === 'all') {
          card.style.display = 'block';
        } else if (filter === 'critical') {
          card.style.display = (sev === 'critical') ? 'block' : 'none';
        } else if (filter === 'warning') {
          card.style.display = (sev === 'warning') ? 'block' : 'none';
        } else if (filter === 'pending') {
          card.style.display = (!isDone) ? 'block' : 'none';
        }
      });
    });
  });

  // 5. Code Block Copy Buttons
  document.querySelectorAll('.baloa-code-block-wrap').forEach(function(wrap) {
    if (wrap.querySelector('.baloa-solution-copy-btn')) return;
    const pre = wrap.querySelector('.baloa-solution-code');
    if (!pre) return;

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'baloa-solution-copy-btn';
    btn.textContent = 'Copiar código';
    btn.addEventListener('click', function() {
      const code = pre.querySelector('code') || pre;
      const textToCopy = code.textContent;

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textToCopy).then(function() {
          btn.textContent = '¡Copiado!';
          setTimeout(function() { btn.textContent = 'Copiar código'; }, 2000);
        });
      } else {
        const ta = document.createElement('textarea');
        ta.value = textToCopy;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        btn.textContent = '¡Copiado!';
        setTimeout(function() { btn.textContent = 'Copiar código'; }, 2000);
      }
    });
    wrap.appendChild(btn);
  });
});

// Print management
window.addEventListener('beforeprint', function() {
  const printBtn = document.getElementById('print-btn');
  if (printBtn) printBtn.style.display = 'none';
});
window.addEventListener('afterprint', function() {
  const printBtn = document.getElementById('print-btn');
  if (printBtn) printBtn.style.display = 'inline-flex';
});

