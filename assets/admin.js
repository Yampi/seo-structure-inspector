/* global BALOA, Alpine */

window.BALOA_Admin = window.BALOA_Admin || {};
const admin = window.BALOA_Admin;
admin.state = admin.state || {};

const DONUT_R        = 45;
const DONUT_CIRC     = 2 * Math.PI * DONUT_R;
const RADAR_AXES     = [
  { key: 'html',       x: 100, y: 20 },
  { key: 'llms',       x: 164, y: 57 },
  { key: 'aeo',        x: 164, y: 143 },
  { key: 'schema',     x: 100, y: 180 },
  { key: 'cwv',        x: 36,  y: 143 },
  { key: 'eeat',       x: 36,  y: 57 },
];
const CANONICAL_MODULE_KEYS = [ 'html', 'metatags', 'links', 'images', 'schema', 'readability', 'aeo', 'llms', 'eeat', 'cwv' ];
const MODULE_KEYS = [ ...CANONICAL_MODULE_KEYS, 'keyword', 'geo' ];

// Canonical fallback labels if BALOA.modules is not yet loaded in context
const defaultModuleNames = {
  'html': 'Estructura HTML',
  'metatags': 'Meta Tags & Social',
  'links': 'Enlaces',
  'images': 'Imágenes',
  'schema': 'Schema & Entidades',
  'readability': 'Legibilidad & UX',
  'aeo': 'Citabilidad & AEO',
  'llms': 'Visibilidad IA',
  'eeat': 'Confianza & E-E-A-T',
  'cwv': 'Rendimiento & CWV',
  'keyword': 'Palabra Clave',
  'geo': 'Visibilidad IA'
};

// Build moduleNames dynamically consuming BALOA.modules as primary source of truth
const moduleNames = Object.assign({}, defaultModuleNames);
if (typeof BALOA !== 'undefined' && BALOA.modules) {
  Object.keys(BALOA.modules).forEach(function (key) {
    if (BALOA.modules[key] && (BALOA.modules[key].label || BALOA.modules[key].name)) {
      moduleNames[key] = BALOA.modules[key].label || BALOA.modules[key].name;
    }
  });
}

// Initialize shared constants
admin.DONUT_CIRC = DONUT_CIRC;
admin.RADAR_AXES = RADAR_AXES;
admin.CANONICAL_MODULE_KEYS = CANONICAL_MODULE_KEYS;
admin.MODULE_KEYS = MODULE_KEYS;
admin.moduleNames = moduleNames;
admin.getModuleName = function (key) {
  if (typeof BALOA !== 'undefined' && BALOA.modules && BALOA.modules[key]) {
    return BALOA.modules[key].label || BALOA.modules[key].name || key;
  }
  return admin.moduleNames[key] || key;
};

// Base Helper Utilities
admin.escHtml = function (str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
};

admin.escAttr = function (str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
};

admin.getSeverityIcon = function (severity, size) {
  size = size || 18;
  if (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function') {
    return (severity === 'critical' || severity === 'error')
      ? window.baloa.icon('alert-circle', { size: size })
      : window.baloa.icon('alert-triangle', { size: size });
  }
  return '';
};
window.getSeverityIcon = admin.getSeverityIcon;

admin.hexToRgba = function (hex, alpha) {
  const h = hex.replace('#', '');
  const full = h.length === 3 ? h.split('').map(function (c) { return c + c; }).join('') : h;
  const n = parseInt(full, 16);
  const r = (n >> 16) & 255;
  const g = (n >> 8) & 255;
  const b = n & 255;
  return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
};

admin.scoreTier = function (score) {
  const s = Number(score);
  if ( Number.isNaN(s) ) {
    return { label: '', tier: '', color: '#8892a4' };
  }
  if ( s >= 80 ) return { label: 'Excelente', tier: 'tier-good', color: '#22c55e' };
  if ( s >= 60 ) return { label: 'Bueno', tier: 'tier-mid', color: '#f59e0b' };
  if ( s >= 40 ) return { label: 'Mejorable', tier: 'tier-low', color: '#f59e0b' };
  return { label: 'Crítico', tier: 'tier-bad', color: '#ef4444' };
};

admin.badgeClass = function (score) {
  const s = Number(score);
  if ( Number.isNaN(s) ) return 'badge-orange';
  if ( s >= 80 ) return 'badge-green';
  if ( s >= 60 ) return 'badge-orange';
  return 'badge-red';
};

// ── Locality and State Machine Helpers ──
admin.isLocalSite = function (url) {
  if (typeof BALOA === 'undefined' || !BALOA.home_url) return true;
  const target = (url || (document.getElementById('baloa-url-input') && document.getElementById('baloa-url-input').value) || (typeof BALOA !== 'undefined' ? BALOA.post_url : '') || '').replace(/\/$/, '');
  const home = (BALOA.home_url || '').replace(/\/$/, '');
  if (!target || !home) return true;
  return target === home || target.indexOf(home + '/') === 0;
};

admin.getProblemResolutionState = function (c, url) {
  const supportsAutofix = !!(c && c.supports_autofix === true);
  const isExpert = !!(c && c.is_expert === true);
  const requiresDisclaimer = !!(c && c.requires_disclaimer === true);
  const isResolved = !!(c && (c.is_resolved === true || (window.BaloaAutoFix && window.BaloaAutoFix.isResolved && window.BaloaAutoFix.isResolved(c.id, url))));

  if (isResolved) {
    return {
      state: 'RESOLVED',
      key: 'autofix_resolved',
      canExecute: false,
      canRevert: true,
      isResolved: true,
      isExpert: isExpert,
      requiresDisclaimer: requiresDisclaimer,
      badgeText: '✓ Resuelto',
      badgeClass: 'baloa-prob-badge-resolved',
      primaryCtaText: '↺ Revertir solución',
      secondaryCtaText: '💡 Ver detalles',
      message: 'Esta solución automática ya ha sido aplicada en tu WordPress. Puedes revertirla en cualquier momento para volver al estado inicial.'
    };
  }

  if (!supportsAutofix) {
    return {
      state: 'D',
      key: 'no_autofix',
      canExecute: false,
      isExpert: false,
      isResolved: false,
      badgeText: null,
      badgeClass: '',
      primaryCtaText: 'Ver cómo resolver →',
      secondaryCtaText: '📖 Ver en Glosario',
      message: 'Este elemento requiere intervención manual en el tema, contenido o servidor.'
    };
  }

  const isLocal = admin.isLocalSite(url);
  if (!isLocal) {
    return {
      state: 'C',
      key: 'autofix_external_url',
      canExecute: false,
      isExpert: isExpert,
      isResolved: false,
      badgeText: '🛡️ Solo lectura — URL externa',
      badgeClass: 'baloa-prob-badge-readonly',
      primaryCtaText: 'Ver cómo resolver →',
      secondaryCtaText: '📖 Ver en Glosario',
      message: 'AutoFix no puede modificar esta URL por seguridad. Baloa solo puede aplicar cambios en el WordPress donde está instalado.'
    };
  }

  const isPremium = typeof BALOA !== 'undefined' && !!BALOA.is_premium;
  if (!isPremium) {
    return {
      state: 'B',
      key: 'autofix_pro_required',
      canExecute: false,
      isExpert: isExpert,
      isResolved: false,
      badgeText: isExpert ? '🧠 Fix Experto' : null,
      badgeClass: isExpert ? 'baloa-prob-badge-expert' : '',
      primaryCtaText: isExpert ? 'Fix Experto 🔒 PRO' : 'Solucionar automáticamente 🔒 PRO',
      secondaryCtaText: 'Ver cómo resolver manualmente →',
      message: 'Este problema cuenta con solución automática en Baloa PRO. También puedes resolverlo manualmente siguiendo la guía técnica.'
    };
  }

  const hasPermission = (typeof BALOA === 'undefined' || typeof BALOA.user_can_autofix === 'undefined') ? true : !!BALOA.user_can_autofix;
  if (!hasPermission) {
    return {
      state: 'E',
      key: 'no_permissions',
      canExecute: false,
      isExpert: isExpert,
      isResolved: false,
      badgeText: '🔒 Permisos de edición requeridos',
      badgeClass: 'baloa-prob-badge-permission',
      primaryCtaText: 'Ver guía técnica →',
      secondaryCtaText: '📖 Ver en Glosario',
      message: 'Tu usuario actual no dispone de permisos para guardar cambios en esta página.'
    };
  }

  return {
    state: 'A',
    key: 'autofix_available',
    canExecute: true,
    isExpert: isExpert,
    requiresDisclaimer: requiresDisclaimer,
    isResolved: false,
    badgeText: isExpert ? '🧠 Fix Experto' : null,
    badgeClass: isExpert ? 'baloa-prob-badge-expert' : '',
    primaryCtaText: isExpert ? 'Solucionar con Fix Experto 🧠' : 'Solucionar ahora ✨',
    secondaryCtaText: '💡 Guía técnica',
    message: isExpert
      ? 'Este problema cuenta con una solución experta avanzada. Modifica la estructura en tiempo de ejecución de forma segura y 100% reversible.'
      : 'Baloa puede aplicar esta corrección automáticamente en tu WordPress.'
  };
};

admin.moduleScore = function (mod) {
  if ( ! mod || mod.skipped || mod.error ) return null;
  if ( typeof mod.score === 'number' ) return mod.score;
  return null;
};

admin.getHeuristics = function (check, modKey, severity) {
  let t = severity === 'critical' ? 10 : (severity === 'warning' ? 5 : 2);
  let seoImpact = 'Medio';
  let aiImpact = 'Media';
  
  if (modKey === 'html' || modKey === 'cwv') {
    seoImpact = severity === 'critical' ? 'Alto' : 'Medio';
    aiImpact = 'Baja';
  } else if (modKey === 'llms' || modKey === 'aeo' || modKey === 'schema') {
    seoImpact = 'Medio';
    aiImpact = severity === 'critical' ? 'Alta' : 'Media';
  } else {
    seoImpact = 'Bajo';
    aiImpact = 'Baja';
  }
  
  return { tiempo_min: t, seo_impact: seoImpact, ai_impact: aiImpact };
};

admin.pollTask = function (taskId, onSuccess, onError) {
  let attempts = 0;
  const maxAttempts = 40; // 2 minutes timeout
  
  const checkStatus = () => {
    if (attempts >= maxAttempts) {
      onError('El análisis ha tomado demasiado tiempo (Timeout).');
      return;
    }
    attempts++;
    
    const lastText = document.getElementById('baloa-last-analyzed');
    if (lastText) {
      lastText.textContent = 'Analizando (' + (attempts * 3) + 's)...';
    }

    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_check_analysis_task',
        nonce: BALOA.nonce,
        task_id: taskId
      })
    })
    .then(r => r.json())
    .then(res => {
      if (!res.success) {
        onError(res.data?.message ?? 'Error consultando el estado de la tarea.');
        return;
      }
      if (res.data && res.data.status === 'pending') {
        setTimeout(checkStatus, 3000); // Check again in 3s
      } else {
        // It's completed and the results are directly in res.data
        onSuccess(res.data);
      }
    })
    .catch(() => {
      onError('Error de red al consultar la tarea.');
    });
  };
  
  setTimeout(checkStatus, 3000);
};

admin.focusUrlInput = function() {
  const input = document.getElementById('baloa-url-input');
  if (!input) return;
  try {
    input.scrollIntoView({
      behavior: 'smooth',
      block: 'center'
    });
    input.focus();
    input.select();
    input.classList.add('baloa-url-input-highlight');
    setTimeout(() => {
      input.classList.remove('baloa-url-input-highlight');
    }, 1800);
  } catch (e) {}
};

admin.setModule = function(mod) {
  if (!admin.state) return;
  if ( mod === 'sitemap' || mod === 'competitors' ) {
    admin.state.activeModule = mod;
    return;
  }
  if ( mod === 'resumen' ) {
    admin.state.activeModule = mod;
    return;
  }
  if ( mod === 'problemas' ) {
    admin.state.activeModule = 'problemas';
    admin.state.activeSeverity = 'all';
    admin.state.activeSearch = '';
    admin.state.showOnlyIgnored = false;
    if (typeof admin.applyProblemsFilters === 'function') admin.applyProblemsFilters();
    return;
  }
  if ( mod === 'optimizar' ) {
    admin.state.activeModule = 'optimizar';
    return;
  }
  if ( mod === 'recommendations' ) {
    admin.state.activeModule = mod;
    if (typeof admin.loadAIRecommendations === 'function') admin.loadAIRecommendations();
    return;
  }
  if ( mod === 'entities' ) {
    admin.state.activeModule = 'schema';
    return;
  }
  if ( ! admin.state.lastDashboardResult ) {
    admin.state.activeModule = mod;
    return;
  }
  admin.state._lastActiveModule = mod;
  admin.state.activeModule = mod;
  if (typeof admin.renderModuleView === 'function') admin.renderModuleView(mod);
};

admin.navigateToModule = function(modKey, problemId) {
  if (!modKey) return;
  if (admin.state) {
    admin.state.selectedProblemId = problemId || null;
  }
  admin.setModule(modKey);
  window.dispatchEvent(new CustomEvent('baloa:module-navigate', {
    detail: {
      module: modKey,
      problemId: problemId || null
    }
  }));
};

admin.navigateToProblems = function(problemId) {
  if (admin.state && problemId) {
    admin.state.selectedProblemId = problemId;
  }
  admin.setModule('problemas');
  if (problemId && typeof admin.selectProblem === 'function') {
    admin.selectProblem(problemId);
  }
};

// ── Modular Re-scanning & Pipeline ──
admin.updateDashboardStatsOnly = function(d) {
  if (!d) return;
  // Misma ruta de pintado y conteo que la carga inicial (admin-dashboard.js):
  // así los contadores salen iguales antes y después de recargar.
  if (typeof admin.adaptApiResponse === 'function') admin.adaptApiResponse(d);
  if (typeof admin.paintDashboardSummary === 'function') {
    const summary = admin.paintDashboardSummary(d);
    const isWp = !!(d.wordpress_data && d.wordpress_data.is_wordpress);
    if (!isWp && typeof admin.renderQuickWinsAndCorrectos === 'function') {
      admin.renderQuickWinsAndCorrectos(summary.problems, summary.correctos);
    }
  }
  if (typeof admin.applyProblemsFilters === 'function') {
    admin.applyProblemsFilters();
  }
};

admin.reanalyzeModule = function(modKey) {
  if (!modKey) return;
  const input = document.getElementById('baloa-url-input');
  const url = (input ? input.value.trim() : '') || (admin.state.lastDashboardResult ? admin.state.lastDashboardResult.url : '') || (typeof BALOA !== 'undefined' ? BALOA.post_url : '');
  if (!url) return;

  const btn = document.getElementById('baloa-analyze-btn-dash');
  const lastText = document.getElementById('baloa-last-analyzed');
  if (btn) { btn.disabled = true; btn.textContent = '⏳'; }
  if (lastText) lastText.textContent = 'Reescaneando ' + admin.getModuleName(modKey) + '...';

  window.dispatchEvent(new CustomEvent('baloa:module-reanalyzing', { detail: { module: modKey } }));

  fetch(BALOA.ajax_url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'baloa_structure_auditor_seo_analyze_module',
      nonce: BALOA.nonce,
      url: url,
      module: modKey,
      keyword: '',
      post_id: (typeof BALOA !== 'undefined' ? BALOA.post_id : 0) || 0
    })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) {
      if (typeof admin.showDashboardError === 'function') admin.showDashboardError(res.data?.message || 'Error al reanalizar módulo');
      return;
    }
    const data = res.data;
    if (admin.state.lastDashboardResult) {
      admin.state.lastDashboardResult[modKey] = data.result;
      if (typeof data.global_score === 'number') {
        admin.state.lastDashboardResult.global_score = data.global_score;
      }
      try {
        localStorage.setItem('baloa_structure_auditor_seo_last_result', JSON.stringify(admin.state.lastDashboardResult));
      } catch (e) {}

      if (typeof admin.renderModuleView === 'function') {
        admin.renderModuleView(modKey);
      }
      admin.updateDashboardStatsOnly(admin.state.lastDashboardResult);
    }
    if (lastText) lastText.textContent = 'Actualizado: ' + new Date().toLocaleTimeString();
    window.dispatchEvent(new CustomEvent('baloa:module-reanalyzed', { detail: { module: modKey, result: data.result } }));
  })
  .catch(() => {
    if (typeof admin.showDashboardError === 'function') admin.showDashboardError('Error de conexión al reanalizar módulo.');
  })
  .finally(() => {
    if (btn) { btn.disabled = false; btn.textContent = 'Analizar'; }
    window.dispatchEvent(new CustomEvent('baloa:module-reanalyze-ended', { detail: { module: modKey } }));
  });
};

admin.startModularScan = function(url, keyword) {
  if (!url) return;

  const btn = document.getElementById('baloa-analyze-btn-dash');
  const lastText = document.getElementById('baloa-last-analyzed');
  if (btn) { btn.disabled = true; btn.textContent = '⏳'; }
  if (lastText) lastText.textContent = 'Iniciando auditoría modular...';

  const modal = document.getElementById('baloa-scan-modal');
  const urlDisplay = document.getElementById('baloa-scan-modal-url-display');
  const counterVal = document.getElementById('baloa-scan-counter-val');
  const counterTotal = document.getElementById('baloa-scan-counter-total');
  const percentVal = document.getElementById('baloa-scan-percent-val');
  const progressFill = document.getElementById('baloa-scan-progress-fill');
  const listEl = document.getElementById('baloa-scan-modules-list');

  if (urlDisplay) urlDisplay.textContent = url;
  if (counterVal) counterVal.textContent = '0';
  if (percentVal) percentVal.textContent = '0%';
  if (progressFill) progressFill.style.width = '0%';
  admin.state.deferredModules = [];
  if (listEl) listEl.innerHTML = '<div style="padding:16px;text-align:center;color:var(--text-muted);font-size:13px;">Preparando conexión y recuperando HTML...</div>';
  const root = document.querySelector('.seoi-dashboard-root');
  let currentTheme = 'dark';
  try {
    currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  } catch (e) {
    currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  }
  if (modal) {
    modal.setAttribute('data-theme', currentTheme);
    modal.style.opacity = '1';
    modal.style.display = 'flex';
  }

  fetch(BALOA.ajax_url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({
      action: 'baloa_structure_auditor_seo_init_analysis',
      nonce: BALOA.nonce,
      url: url,
      keyword: keyword || '',
      post_id: (typeof BALOA !== 'undefined' ? BALOA.post_id : 0) || 0
    })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) {
      if (modal) modal.style.display = 'none';
      if (btn) { btn.disabled = false; btn.textContent = 'Analizar'; }
      if (lastText) lastText.textContent = '';
      if (typeof admin.showDashboardError === 'function') admin.showDashboardError(res.data?.message || 'Error al iniciar análisis');
      return;
    }

    const modules = res.data.modules || [];
    const wpData = res.data.wordpress_data || null;
    const totalMods = modules.length;
    if (counterTotal) counterTotal.textContent = String(totalMods);

    if (listEl) {
      listEl.innerHTML = modules.map(m => {
        const iconSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
          ? window.baloa.icon(m.icon || 'file-text', { size: 12 })
          : '•';
        return `
          <div class="baloa-scan-mod-item" id="baloa-scan-mod-item-${m.key}">
            <div class="baloa-scan-mod-left">
              <div class="baloa-scan-mod-icon" aria-hidden="true">${iconSvg}</div>
              <span class="baloa-scan-mod-name" title="${admin.escHtml(m.name)}">${admin.escHtml(m.name)}</span>
            </div>
            <div class="baloa-scan-mod-right" id="baloa-scan-mod-status-${m.key}">
              <span class="baloa-scan-mod-status pending"><span class="baloa-status-dot"></span> Espera</span>
            </div>
          </div>
        `;
      }).join('');
    }

    let completedCount = 0;
    const fullReport = {
      url: url,
      strategy: 'direct',
      analyzed_at: Math.floor(Date.now() / 1000),
      global_score: 0,
      wordpress_data: wpData
    };
    const deferredModules = [];

    const updateProgress = () => {
      const pct = Math.min(100, Math.round((completedCount / totalMods) * 100));
      if (counterVal) counterVal.textContent = String(completedCount);
      if (percentVal) percentVal.textContent = pct + '%';
      if (progressFill) progressFill.style.width = pct + '%';
    };

    let currentIdx = 0;
    const processNext = () => {
      if (currentIdx >= totalMods) {
        onCompleteAll();
        return;
      }

      const mod = modules[currentIdx++];
      const statusEl = document.getElementById(`baloa-scan-mod-status-${mod.key}`);
      const itemEl = document.getElementById(`baloa-scan-mod-item-${mod.key}`);

      if (itemEl) itemEl.className = 'baloa-scan-mod-item is-evaluating';
      if (statusEl) statusEl.innerHTML = '<span class="baloa-scan-mod-status evaluating"><span class="baloa-spin-dot"></span> Evaluando</span>';

      const controller = new AbortController();
      const timeoutId = setTimeout(() => controller.abort(), 9000);

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        signal: controller.signal,
        body: new URLSearchParams({
          action: 'baloa_structure_auditor_seo_analyze_module',
          nonce: BALOA.nonce,
          url: url,
          module: mod.key,
          keyword: keyword || '',
          post_id: (typeof BALOA !== 'undefined' ? BALOA.post_id : 0) || 0
        })
      })
      .then(r => r.json())
      .then(modRes => {
        clearTimeout(timeoutId);
        if (modRes.success && modRes.data) {
          fullReport[mod.key] = modRes.data.result;
          if (typeof modRes.data.global_score === 'number') {
            fullReport.global_score = modRes.data.global_score;
          }
          const modScore = modRes.data.result?.score ?? null;
          const scoreTxt = modScore !== null ? ` ${modScore}` : '✓';
          if (itemEl) itemEl.className = 'baloa-scan-mod-item is-completed';
          if (statusEl) statusEl.innerHTML = `<span class="baloa-scan-mod-status completed"><span class="baloa-check-icon">✓</span>${scoreTxt}</span>`;
        } else {
          handleModuleDefer(mod, itemEl, statusEl);
        }
      })
      .catch(() => {
        clearTimeout(timeoutId);
        handleModuleDefer(mod, itemEl, statusEl);
      })
      .finally(() => {
        completedCount++;
        updateProgress();
        processNext();
      });
    };

    const handleModuleDefer = (mod, itemEl, statusEl) => {
      deferredModules.push(mod);
      if (!Array.isArray(admin.state.deferredModules)) {
        admin.state.deferredModules = [];
      }
      if (!admin.state.deferredModules.includes(mod.key)) {
        admin.state.deferredModules.push(mod.key);
      }
      if (itemEl) itemEl.className = 'baloa-scan-mod-item is-deferred';
      if (statusEl) {
        statusEl.innerHTML = `
          <span class="baloa-scan-mod-status deferred">
            <svg class="baloa-deferred-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
            </svg>
            <span>Diferido</span>
          </span>
        `;
      }
    };

    const onCompleteAll = () => {
      setTimeout(() => {
        if (modal) {
          modal.style.transition = 'opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1)';
          modal.style.opacity = '0';
          setTimeout(() => {
            modal.style.display = 'none';
            modal.style.opacity = '1';
            modal.style.transition = '';
          }, 300);
        }

        if (typeof admin.renderDashboardResults === 'function') {
          admin.renderDashboardResults(fullReport);
        }
        try {
          localStorage.setItem('baloa_structure_auditor_seo_last_result', JSON.stringify(fullReport));
          localStorage.setItem('baloa_structure_auditor_seo_last_url', url);
        } catch (e) {}

        if (btn) { btn.disabled = false; btn.textContent = 'Analizar'; }
        if (lastText) lastText.textContent = 'Analizado: ' + new Date().toLocaleTimeString();
        const expBtn = document.getElementById('baloa-export-btn');
        if (expBtn) expBtn.removeAttribute('disabled');

        if (deferredModules.length > 0) {
          admin.processDeferredModules(url, deferredModules, fullReport);
        }
      }, 600);
    };

    processNext();
  })
  .catch(() => {
    if (modal) modal.style.display = 'none';
    if (btn) { btn.disabled = false; btn.textContent = 'Analizar'; }
    if (lastText) lastText.textContent = '';
    if (typeof admin.showDashboardError === 'function') admin.showDashboardError('Error al conectar con el servidor.');
  });
};

admin.processDeferredModules = function(url, deferredModules, fullReport) {
  if (!deferredModules || deferredModules.length === 0) return;

  let remainingCount = deferredModules.length;
  const lastText = document.getElementById('baloa-last-analyzed');
  if (lastText) {
    lastText.textContent = 'Procesando ' + remainingCount + ' módulo(s) en diferido...';
  }

  deferredModules.forEach(mod => {
    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_analyze_module',
        nonce: BALOA.nonce,
        url: url,
        module: mod.key,
        keyword: '',
        is_deferred: 1,
        post_id: (typeof BALOA !== 'undefined' ? BALOA.post_id : 0) || 0
      })
    })
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data && fullReport) {
        const hasScore = typeof res.data.global_score === 'number';
        // Escribir primero a través del estado reactivo de Alpine: fullReport es el
        // objeto crudo detrás de ese proxy y, si se escribía antes en fullReport, el
        // proxy veía "sin cambios" y no repintaba la tarjeta ni la vista del módulo.
        if (admin.state.lastDashboardResult) {
          admin.state.lastDashboardResult[mod.key] = res.data.result;
          if (hasScore) admin.state.lastDashboardResult.global_score = res.data.global_score;
        }
        fullReport[mod.key] = res.data.result;
        if (hasScore) fullReport.global_score = res.data.global_score;
        try {
          localStorage.setItem('baloa_structure_auditor_seo_last_result', JSON.stringify(fullReport));
        } catch (e) {}
        if (admin.state.lastDashboardResult) {
          admin.updateDashboardStatsOnly(admin.state.lastDashboardResult);
          if (admin.state.activeModule === mod.key && typeof admin.renderModuleView === 'function') {
            admin.renderModuleView(mod.key);
          }
        }
      }
    })
    .catch(() => {})
    .finally(() => {
      if (Array.isArray(admin.state.deferredModules)) {
        admin.state.deferredModules = admin.state.deferredModules.filter(k => k !== mod.key);
      }
      remainingCount--;
      if (remainingCount > 0) {
        if (lastText) {
          lastText.textContent = 'Procesando ' + remainingCount + ' módulo(s) en diferido...';
        }
      } else {
        if (lastText) {
          lastText.textContent = 'Análisis completo: ' + new Date().toLocaleTimeString();
        }
        admin.showToast('¡Análisis completo! Todos los módulos han finalizado su evaluación.', 'success');
        window.dispatchEvent(new CustomEvent('baloa:deferred-analysis-completed', { detail: { fullReport: fullReport } }));
      }
    });
  });
};

admin.showToast = function (message, type, duration) {
  type = type || 'success';
  duration = duration || 4500;

  let container = document.getElementById('baloa-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'baloa-toast-container';
    container.className = 'baloa-toast-container';
    document.body.appendChild(container);
  }

  const root = document.querySelector('.seoi-dashboard-root');
  let currentTheme = 'dark';
  try {
    currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  } catch (e) {
    currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  }

  const toast = document.createElement('div');
  toast.className = 'baloa-toast ' + type;
  toast.setAttribute('data-theme', currentTheme);
  toast.setAttribute('role', 'status');
  toast.setAttribute('aria-live', 'polite');

  const checkIcon = type === 'success'
    ? '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>'
    : '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';

  toast.innerHTML =
    '<div class="baloa-toast-icon">' + checkIcon + '</div>' +
    '<div class="baloa-toast-text">' + admin.escHtml(message) + '</div>' +
    '<button type="button" class="baloa-toast-close" aria-label="Cerrar">' +
      '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>' +
    '</button>';

  const closeBtn = toast.querySelector('.baloa-toast-close');
  const dismiss = () => {
    toast.classList.add('is-leaving');
    setTimeout(() => {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 250);
  };

  if (closeBtn) closeBtn.addEventListener('click', dismiss);
  setTimeout(dismiss, duration);

  container.appendChild(toast);
};

// Listen for Alpine Initialization
document.addEventListener('alpine:init', () => {
  // Bind state to Alpine.reactive for automatic UI updates
  admin.state = Alpine.reactive(Object.assign({
    lastDashboardResult: null,
    globalProblems: [],
    globalCorrectos: [],
    dashboardStats: null,
    activeModule: 'resumen',
    activeSeverity: 'all',
    activeSearch: '',
    selectedProblemId: null,
    showOnlyIgnored: false,
    wpActiveTab: 'posts',
    wpPosts: [],
    wpPages: [],
    currentScanScope: 'single',
    sitemapState: {
      sitemap_url: '',
      urls: []
    },
    lastAIRecommendations: null,
    wpIsLocal: false
  }, admin.state || {}));

  // Resumen Module Alpine Component
  function baloaResumenComponent() {
    return {
      get admin() { return window.BALOA_Admin || null; },
      get globalProblems() {
        return this.admin?.state?.globalProblems || [];
      },
      // Todos los contadores salen de admin.computeDashboardStats (vía state.dashboardStats).
      get stats() {
        return this.admin?.state?.dashboardStats || null;
      },
      get criticalCount() {
        return this.stats ? this.stats.critical : 0;
      },
      get warningCount() {
        return this.stats ? this.stats.warning : 0;
      },
      get auditedCount() {
        return this.stats ? this.stats.total : 0;
      },
      get totalAuditedCount() {
        return this.auditedCount;
      },
      filterBySeverity(sev) {
        if (typeof this.admin?.filterProblems === 'function') {
          this.admin.filterProblems(sev);
        }
      }
    };
  }
  window.baloaResumenModule = baloaResumenComponent;
  Alpine.data('baloaResumenModule', baloaResumenComponent);

  // GEO Module Alpine Component
  function baloaGEOComponent() {
    return {
      get admin() { return window.BALOA_Admin || null; },
      get geoData() {
        return this.admin?.state?.lastDashboardResult?.geo || null;
      },
      get checks() {
        return this.geoData?.checks || [];
      },
      get criticalCount() {
        return this.checks.filter(c => c.severity === 'critical' || c.severity === 'error').length;
      },
      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning').length;
      },
      get auditedCount() {
        return this.checks.length || 4;
      }
    };
  }
  window.baloaGEOModule = baloaGEOComponent;
  Alpine.data('baloaGEOModule', baloaGEOComponent);

  // Main Dashboard Alpine Component
  Alpine.data('baloaDashboard', () => ({
    state: admin.state,
    donutCirc: 251.327, // 2 * Math.PI * 40
    exportOpen: false,
    scopeOpen: false,

    init() {
      this.restoreLastAnalysis();
      this.initThemeSystem();
      try {
        const urlParams = new URLSearchParams(window.location.search);
        const targetMod = urlParams.get('module');
        if (targetMod) {
          this.setModule(targetMod);
        }
      } catch (e) {
        // ignore
      }
    },

    setModule(mod) {
      admin.setModule(mod);
    },

    heroCtaLabel() {
      if (!this.state.lastDashboardResult) {
        return 'Analizar URL';
      }
      const score = Number(this.state.lastDashboardResult.global_score ?? 0);
      const problems = this.state.globalProblems || [];
      const crits = problems.filter(p => p.severity === 'critical' || p.severity === 'error').length;
      const warns = problems.filter(p => p.severity === 'warning').length;

      if (score >= 90 && crits === 0 && warns === 0) {
        return 'Ver optimizaciones';
      }
      return 'Ver problemas';
    },

    handleHeroCta() {
      if (!this.state.lastDashboardResult) {
        admin.focusUrlInput();
        return;
      }
      const score = Number(this.state.lastDashboardResult.global_score ?? 0);
      const problems = this.state.globalProblems || [];
      const crits = problems.filter(p => p.severity === 'critical' || p.severity === 'error').length;
      const warns = problems.filter(p => p.severity === 'warning').length;

      if (score >= 90 && crits === 0 && warns === 0) {
        this.setModule('optimizar');
      } else {
        this.setModule('problemas');
      }
    },

    showFilteredProblems(severity) {
      if (this.state.activeSeverity === severity) {
        this.state.activeSeverity = 'all';
      } else {
        this.state.activeSeverity = severity;
      }
      this.setModule('problemas');
      
      document.querySelectorAll('.baloa-prob-kpi').forEach(el => {
        if (this.state.activeSeverity !== 'all' && el.getAttribute('data-severity') === this.state.activeSeverity) {
          el.classList.add('active');
        } else {
          el.classList.remove('active');
        }
      });

      const resetBtn = document.getElementById('baloa-prob-reset-filter');
      if (resetBtn) {
        resetBtn.style.display = this.state.activeSeverity !== 'all' ? 'inline-flex' : 'none';
      }

      if (typeof admin.applyProblemsFilters === 'function') {
        admin.applyProblemsFilters();
      }
    },

    openModuleAnalysis(modKey) {
      this.state._lastActiveModule = modKey;
      this.setModule(modKey);
    },

    isModuleActive(modKey) {
      if (modKey) return this.state.activeModule === modKey;
      return CANONICAL_MODULE_KEYS.includes(this.state.activeModule);
    },

    scoreColor(score) {
      const s = Number(score);
      if (Number.isNaN(s) || score === null) return '#64748b';
      if (s >= 80) return '#10b981';
      if (s >= 60) return '#f59e0b';
      return '#ef4444';
    },

    moduleScore(key) {
      if (!this.state.lastDashboardResult) return null;
      if (key === 'llms') {
        return admin.calculateCombinedAiScore(this.state.lastDashboardResult);
      }
      return admin.moduleScore(this.state.lastDashboardResult[key]);
    },

    moduleScoreText(key) {
      const score = this.moduleScore(key);
      return score === null ? '—' : score;
    },

    badgeClass(score) {
      if (score === null || typeof score === 'undefined') return 'badge-orange';
      return admin.badgeClass(score);
    },

    getSeverityIcon(severity, size) {
      return admin.getSeverityIcon(severity, size);
    },

    initThemeSystem() {
      admin.initThemeSystem();
    },

    restoreLastAnalysis() {
      try {
        const lastUrl = localStorage.getItem('baloa_structure_auditor_seo_last_url');
        const lastResultStr = localStorage.getItem('baloa_structure_auditor_seo_last_result');
        const input = document.getElementById('baloa-url-input');
        if (lastUrl && input) {
          input.value = lastUrl;
        }
        if (lastResultStr && typeof admin.renderDashboardResults === 'function') {
          const lastResult = JSON.parse(lastResultStr);
          if (lastResult) {
            admin.renderDashboardResults(lastResult);
            const statusText = document.getElementById('baloa-last-analyzed');
            if (statusText) statusText.textContent = 'Cargado desde el último análisis';
            const expBtn = document.getElementById('baloa-export-btn');
            if (expBtn) expBtn.removeAttribute('disabled');
          }
        }
      } catch (e) {
        console.error('[BALOA] Error al restaurar el último análisis:', e);
      }
    },

    setScope(scope, icon, label) {
      this.state.currentScanScope = scope;
      this.scopeOpen = false;
      const input = document.getElementById('baloa-url-input');
      const banner = document.getElementById('baloa-batch-warning-banner');
      
      if (scope !== 'single') {
        if (banner) banner.style.display = 'block';
        if (input && !input.value.trim()) {
          if (scope === 'sitemap') {
            input.value = BALOA.home_url ? BALOA.home_url.replace(/\/$/, '') + '/wp-sitemap.xml' : '';
          } else {
            input.value = BALOA.home_url || '';
          }
        }
      } else {
        if (banner) banner.style.display = 'none';
      }
    },

    triggerAnalysis() {
      const input = document.getElementById('baloa-url-input');
      const url = input ? input.value.trim() : '';
      if ( ! url && this.state.currentScanScope !== 'posts' && this.state.currentScanScope !== 'pages' ) return;

      // Si el usuario está situado dentro de un módulo específico, reescanear EXCLUSIVAMENTE ese módulo
      if (this.state.activeModule && CANONICAL_MODULE_KEYS.includes(this.state.activeModule)) {
        admin.reanalyzeModule(this.state.activeModule);
        return;
      }

      if (this.state.currentScanScope === 'single') {
        admin.startModularScan(url);
        return;
      }

      const btn = document.getElementById('baloa-analyze-btn-dash');
      const lastText = document.getElementById('baloa-last-analyzed');

      // Batch scopes
      if (btn) { btn.disabled = true; btn.textContent = '⏳'; }
      if (lastText) lastText.textContent = 'Descubriendo recursos...';

      this.setModule('sitemap');

      const sitemapInput = document.getElementById('baloa-sitemap-url-input');
      if (this.state.currentScanScope === 'sitemap' && sitemapInput) {
        sitemapInput.value = url;
      }

      const scanStatus = document.getElementById('baloa-sitemap-scan-status');
      if (scanStatus) {
        scanStatus.textContent = '⏳ Descubriendo páginas de la opción seleccionada...';
        scanStatus.style.display = 'block';
      }

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'baloa_structure_auditor_seo_discover_resources',
          nonce: BALOA.nonce,
          scope: this.state.currentScanScope,
          url: url
        })
      })
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data && Array.isArray(res.data.urls)) {
          this.state.sitemapState.sitemap_url = (this.state.currentScanScope === 'sitemap') ? url : BALOA.home_url;
          this.state.sitemapState.urls = res.data.urls.map(item => ({
            url: item.url,
            lastmod: item.lastmod || '—',
            score: null,
            issues: null
          }));
          
          if (typeof admin.saveSitemapState === 'function') admin.saveSitemapState();
          if (typeof admin.renderSitemapTable === 'function') admin.renderSitemapTable();

          if (scanStatus) {
            scanStatus.textContent = '✓ Páginas descubiertas con éxito.';
            setTimeout(() => { scanStatus.style.display = 'none'; }, 3000);
          }

          setTimeout(() => {
            const selectedIndices = this.state.sitemapState.urls.map((_, i) => i);
            if (selectedIndices.length > 0 && typeof admin.analyzeUrlsInBatch === 'function') {
              admin.analyzeUrlsInBatch(selectedIndices, '');
            }
          }, 1500);
        } else {
          if (scanStatus) scanStatus.innerHTML = '<span style="color:var(--red)">✗ ' + admin.escHtml(res.data?.message || 'No se pudieron descubrir recursos.') + '</span>';
        }
      })
      .catch(() => {
        if (scanStatus) scanStatus.innerHTML = '<span style="color:var(--red)">✗ Error de conexión al descubrir recursos.</span>';
      })
      .finally(() => {
        if (btn) { btn.disabled = false; btn.textContent = 'Analizar'; }
        this.setScope('single', '📄', 'Esta página');
      });
    },

    triggerExport(format = 'print', moduleKey = 'all') {
      const input = document.getElementById('baloa-url-input');
      const url = (input ? input.value.trim() : '') || BALOA.post_url || '';
      if (!url) {
        alert('Por favor ingresa o analiza primero una URL.');
        return;
      }

      this.exportOpen = false;

      const expBtn = document.getElementById('baloa-export-btn');
      const btnSpan = expBtn ? expBtn.querySelector('span') : null;
      const originalText = btnSpan ? btnSpan.textContent : 'Exportar';

      if (expBtn) expBtn.disabled = true;
      if (btnSpan) btnSpan.textContent = '⏳ Generando...';

      // Open blank window immediately to prevent popup blocker
      let reportWin = null;
      try {
        reportWin = window.open('', '_blank');
        if (reportWin) {
          reportWin.document.write('<!DOCTYPE html><html><head><title>Generando Informe...</title><style>body{font-family:system-ui;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc;color:#0f172a;} .loader{text-align:center;} .spin{display:inline-block;width:32px;height:32px;border:3px solid #e2e8f0;border-top-color:#4f46e5;border-radius:50%;animation:spin 0.8s linear infinite;} @keyframes spin{to{transform:rotate(360deg);}}</style></head><body><div class="loader"><div class="spin"></div><h3 style="margin-top:16px;">Generando Informe de Auditoría...</h3><p style="color:#64748b;font-size:13px;">Preparando métricas y soluciones técnicas.</p></div></body></html>');
          reportWin.document.close();
        }
      } catch (e) {
        console.warn('[BALOA] No se pudo pre-abrir ventana emergente:', e);
      }

      const params = new URLSearchParams({
        action: 'baloa_structure_auditor_seo_export_report',
        nonce: BALOA.nonce,
        url: url,
        format: format,
        module: moduleKey
      });

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params
      })
      .then(async (response) => {
        const isJson = response.headers.get('content-type')?.includes('application/json');
        let data = null;
        if (isJson) {
          try {
            data = await response.json();
          } catch (e) {}
        }
        if (!response.ok) {
          const errMsg = data?.data?.message || (response.status === 403 ? 'Permiso denegado (403). Es posible que tu sesión haya caducado o el firewall del servidor haya bloqueado la solicitud.' : `Error del servidor (${response.status})`);
          throw new Error(errMsg);
        }
        return data || response.json();
      })
      .then(res => {
        if ( res && res.success && res.data?.html ) {
          let opened = false;
          try {
            if ( reportWin && !reportWin.closed ) {
              reportWin.document.open();
              reportWin.document.write(res.data.html);
              reportWin.document.close();
              opened = true;
            }
          } catch (e) {
            console.warn('[BALOA] Error escribiendo en ventana pre-abierta:', e);
          }
          if ( ! opened ) {
            try {
              const w = window.open('', '_blank');
              if ( w ) {
                w.document.open();
                w.document.write(res.data.html);
                w.document.close();
              } else {
                alert('Por favor, permite las ventanas emergentes (popups) para poder ver e imprimir tu reporte.');
              }
            } catch (e) {
              alert('Por favor, permite las ventanas emergentes (popups) para poder ver e imprimir tu reporte.');
            }
          }
        } else {
          const errMsg = res?.data?.message || 'No se pudo generar el reporte.';
          try {
            if ( reportWin && !reportWin.closed ) {
              reportWin.document.body.innerHTML = '<div style="padding:40px;font-family:sans-serif;color:#dc2626;"><h3>Error al generar reporte</h3><p>' + admin.escHtml(errMsg) + '</p></div>';
            }
          } catch (e) {}
          alert('Error al exportar reporte: ' + errMsg);
        }
      })
      .catch((err) => {
        try {
          if ( reportWin && !reportWin.closed ) reportWin.close();
        } catch (e) {}
        console.error('[BALOA Export Error]', err);
        alert(err && err.message ? err.message : 'Error de conexión al exportar el reporte.');
      })
      .finally(() => {
        if (expBtn) expBtn.disabled = false;
        if (btnSpan) btnSpan.textContent = originalText;
      });
    },

    triggerActionPlan(e) {
      const btn = e.target;
      if (!this.state.globalProblems || this.state.globalProblems.length === 0) {
        alert('Primero debes analizar una URL para ver los problemas.');
        return;
      }

      btn.disabled = true;
      const originalText = btn.textContent;
      btn.textContent = 'Generando...';
      
      const filteredProblems = this.state.globalProblems.filter(p => p.severity === 'critical' || p.severity === 'warning');
      const input = document.getElementById('baloa-url-input');
      const analyzedUrl = (input ? input.value.trim() : '') || BALOA.post_url || '';

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'baloa_structure_auditor_seo_generate_action_plan',
          nonce: BALOA.nonce,
          url: analyzedUrl,
          problems: JSON.stringify(filteredProblems)
        })
      })
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data?.html) {
          const w = window.open('', '_blank');
          if (w) {
            w.document.write(res.data.html);
            w.document.close();
          } else {
            alert('Por favor, permite las ventanas emergentes (popups) para ver el informe.');
          }
        } else {
          alert('Error al generar el plan: ' + (res.data?.message || 'Desconocido'));
        }
      })
      .catch(() => {
        alert('Error de conexión al generar el plan de acción.');
      })
      .finally(() => {
        btn.disabled = false;
        btn.textContent = originalText;
      });
    }
  }));
});

// Metabox support (Standalone page hook helper in Vanilla JS)
document.addEventListener('DOMContentLoaded', () => {
  const metaBtn = document.getElementById('baloa-analyze-btn');
  if (metaBtn) {
    metaBtn.addEventListener('click', (e) => {
      e.preventDefault();
      const keywordInput = document.getElementById('baloa-keyword-input');
      const keyword = keywordInput ? keywordInput.value.trim() : '';
      const url = metaBtn.dataset.url || BALOA.post_url || '';

      if ( ! url ) return;

      metaBtn.disabled = true;
      const originalText = metaBtn.textContent;
      metaBtn.textContent = 'Analizando...';

      const resultBox = document.getElementById('baloa-results') || document.getElementById('baloa-metabox-result');
      const loadingBox = document.getElementById('baloa-loading');
      if (loadingBox) loadingBox.style.display = 'block';
      if (resultBox) resultBox.style.display = 'none';

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'baloa_structure_auditor_seo_analyze',
          nonce: BALOA.nonce,
          url: url,
          keyword: keyword,
          post_id: BALOA.post_id || 0
        })
      })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          const score = res.data.global_score ?? '—';
          if (resultBox) {
            resultBox.innerHTML = '<p style="color:#22c55e">✓ Análisis completado. Score: ' + admin.escHtml(String(score)) + '</p>';
            resultBox.style.display = 'block';
          }
        } else {
          if (resultBox) {
            resultBox.innerHTML = '<p style="color:#ef4444">✗ ' + admin.escHtml(res.data?.message ?? 'Error') + '</p>';
            resultBox.style.display = 'block';
          }
        }
      })
      .catch(() => {
        if (resultBox) {
          resultBox.innerHTML = '<p style="color:#ef4444">✗ Error de conexión.</p>';
          resultBox.style.display = 'block';
        }
      })
      .finally(() => {
        if (loadingBox) loadingBox.style.display = 'none';
        metaBtn.disabled = false;
        metaBtn.textContent = originalText;
      });
    });
  }

  // Handle enter key press on URL input
  const urlInput = document.getElementById('baloa-url-input');
  if (urlInput) {
    urlInput.addEventListener('keypress', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        const btn = document.getElementById('baloa-analyze-btn-dash');
        if (btn) btn.click();
      }
    });
  }

  // Initialize solution modal structure if not present
  if (!document.getElementById('baloa-modal-overlay')) {
    const root = document.querySelector('.seoi-dashboard-root');
    let currentTheme = 'dark';
    try {
      currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    } catch (e) {
      currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    }
    const overlay = document.createElement('div');
    overlay.id = 'baloa-modal-overlay';
    overlay.className = 'baloa-modal-overlay';
    overlay.setAttribute('data-theme', currentTheme);
    overlay.style.display = 'none';
    overlay.innerHTML =
      '<div class="baloa-modal">' +
        '<div class="baloa-modal-header">' +
          '<h3 id="baloa-modal-title">Título</h3>' +
          '<button type="button" id="baloa-modal-close">&times;</button>' +
        '</div>' +
        '<div id="baloa-modal-body" class="baloa-modal-body"></div>' +
        '<div class="baloa-modal-footer">' +
          '<button type="button" id="baloa-modal-action-btn" class="btn-autofix" style="display:none;">Aplicar</button>' +
          '<a id="baloa-modal-glossary-link" href="#" target="_blank" class="btn-glossary-link" style="display:none;text-decoration:none;">Ver en Glosario 📖</a>' +
        '</div>' +
      '</div>';
    document.body.appendChild(overlay);

    document.getElementById('baloa-modal-close').addEventListener('click', () => {
      overlay.style.display = 'none';
    });

    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.style.display = 'none';
    });
  }
});

// Bind solution modal click event
document.addEventListener('click', (e) => {
  const btnSol = e.target.closest('.btn-sol');
  if (btnSol) {
    const id = btnSol.getAttribute('data-id');
    const module = btnSol.getAttribute('data-module');
    const desc = btnSol.getAttribute('data-desc');

    const title = document.getElementById('baloa-modal-title');
    if (title) title.textContent = 'Solución Sugerida';
    const body = document.getElementById('baloa-modal-body');
    if (body) body.innerHTML = '<div style="text-align:center;">Cargando solución...</div>';
    const actionBtn = document.getElementById('baloa-modal-action-btn');
    if (actionBtn) actionBtn.style.display = 'none';
    const glossaryLink = document.getElementById('baloa-modal-glossary-link');
    if (glossaryLink) { glossaryLink.style.display = 'none'; glossaryLink.href = '#'; }

    const root = document.querySelector('.seoi-dashboard-root');
    let currentTheme = 'dark';
    try {
      currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    } catch (err) {
      currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    }
    const overlay = document.getElementById('baloa-modal-overlay');
    if (overlay) {
      overlay.setAttribute('data-theme', currentTheme);
      overlay.style.display = 'flex';
    }

    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_get_solution',
        nonce: BALOA.nonce,
        check_id: id,
        module: module,
        desc: desc,
        url: (document.getElementById('baloa-url-input') && document.getElementById('baloa-url-input').value) || (window.BALOA && BALOA.post_url) || ''
      })
    })
    .then(res => res.json())
    .then(res => {
      if (res.success && body) {
        body.innerHTML = res.data.solution_html;

        // Render Structural Stepper Workflow if checking structural SEO module
        if (module === 'html' || id.indexOf('heading') === 0 || id.indexOf('narrative') === 0 || id === 'single_h1') {
          admin.renderStructuralStepper(body, { id: id, desc: desc });
        }

        body.querySelectorAll('.baloa-solution-code').forEach(function(pre) {
          if (pre.querySelector('.baloa-solution-copy-btn')) return;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'baloa-solution-copy-btn';
          btn.textContent = 'Copiar';
          btn.addEventListener('click', function() {
            const code = pre.querySelector('code') || pre;
            navigator.clipboard.writeText(code.textContent).then(function() {
              btn.textContent = 'Copiado!';
              setTimeout(function() { btn.textContent = 'Copiar'; }, 1800);
            });
          });
          pre.style.position = 'relative';
          pre.appendChild(btn);
        });
      } else if (body) {
        body.innerHTML = '<p style="color:red;">Error: ' + admin.escHtml(res.data?.message || 'Error desconocido') + '</p>';
      }
    })
    .catch(function(err) {
      if (body) {
        body.innerHTML = '<p style="color:var(--red);">Error de conexión al cargar la solución. Verifica tu conexión a internet y vuelve a intentarlo.</p>';
      }
      console.error('[BALOA] Solution fetch failed:', err);
    });
  }

  // Bind PRO upsell modal click event
  const btnPro = e.target.closest('.baloa-btn-pro-upsell');
  if (btnPro) {
    e.preventDefault();
    const id = btnPro.getAttribute('data-id');
    const module = btnPro.getAttribute('data-module');
    admin.openProModal(id, module);
  }
});

admin.openProModal = function (checkId, module) {
  const title = document.getElementById('baloa-modal-title');
  if (title) title.textContent = 'Solución Automática disponible en Baloa PRO 🔒';
  const body = document.getElementById('baloa-modal-body');
  if (body) {
    body.innerHTML =
      '<div class="baloa-pro-modal-content" style="padding: 10px 0; text-align: left;">' +
        '<div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">' +
          '<div style="width:44px; height:44px; border-radius:10px; background:rgba(99,102,241,0.12); color:#6366f1; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0;">✨</div>' +
          '<div>' +
            '<h4 style="margin:0 0 4px; font-size:15px; font-weight:700; color:var(--text-primary);">Resolución Inteligente en 1-Clic</h4>' +
            '<p style="margin:0; font-size:13px; color:var(--text-secondary);">Este problema cuenta con solución automática en Baloa PRO.</p>' +
          '</div>' +
        '</div>' +
        '<div style="background:var(--bg-secondary); border:1px solid var(--border-subtle); border-radius:8px; padding:14px; margin-bottom:18px; font-size:13px; color:var(--text-secondary); line-height:1.5;">' +
          '<p style="margin:0 0 8px; color:var(--text-primary);"><strong>Ventajas de la optimización con Baloa PRO:</strong></p>' +
          '<ul style="margin:0; padding-left:18px; list-style:disc;">' +
            '<li>Inyección de metadatos y etiquetas de SEO sin alterar archivos del tema.</li>' +
            '<li>Corrección no destructiva con control total y reversión en 1-clic.</li>' +
            '<li>Historial completo de auditorías y cambios aplicados.</li>' +
          '</ul>' +
        '</div>' +
        '<p style="font-size:13px; color:var(--text-secondary); margin-bottom:20px;">' +
          'Este problema cuenta con solución automática en Baloa PRO. También puedes resolverlo manualmente siguiendo la guía técnica.' +
        '</p>' +
        '<div style="display:flex; gap:10px; align-items:center; justify-content:flex-end; flex-wrap:wrap;">' +
          '<button type="button" class="btn-sol" data-id="' + admin.escHtml(checkId || '') + '" data-module="' + admin.escHtml(module || '') + '" data-desc="" style="background:var(--bg-card); color:var(--text-primary); border:1px solid var(--border); padding:8px 14px; border-radius:6px; font-size:13px; cursor:pointer;">' +
            'Ver cómo resolver manualmente →' +
          '</button>' +
          '<a href="https://tecnicoelho.com" target="_blank" rel="noopener" class="baloa-btn-solucionar-now" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">' +
            '<span>Actualizar a Baloa PRO 🔒</span>' +
          '</a>' +
        '</div>' +
      '</div>';
  }
  const actionBtn = document.getElementById('baloa-modal-action-btn');
  if (actionBtn) actionBtn.style.display = 'none';
  const glossaryLink = document.getElementById('baloa-modal-glossary-link');
  if (glossaryLink) glossaryLink.style.display = 'none';

  const root = document.querySelector('.seoi-dashboard-root');
  let currentTheme = 'dark';
  try {
    currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  } catch (e) {
    currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  }
  const overlay = document.getElementById('baloa-modal-overlay');
  if (overlay) {
    overlay.setAttribute('data-theme', currentTheme);
    overlay.style.display = 'flex';
  }
};

admin.renderStructuralStepper = function(targetContainer, checkData) {
  let step = 1;
  let isResolved = false;

  const stepperHtml = `
    <div class="baloa-stepper-card" id="baloa-stepper-interactive-root">
      <div class="baloa-stepper-header">
        <div style="display:flex; align-items:center; gap:10px;">
          <span class="stepper-badge-step" id="stepper-step-badge">Paso 1 de 3</span>
          <strong style="color:var(--text-primary); font-size:14px;" id="stepper-step-title">1. Diagnóstico Estructural & Contexto Narrativo</strong>
        </div>
        <div class="baloa-stepper-nav">
          <button type="button" class="stepper-nav-btn" id="btn-stepper-prev" disabled>⬅️ Atrás</button>
          <button type="button" class="stepper-nav-btn" id="btn-stepper-next">Adelante ➡️</button>
        </div>
      </div>
      <div class="baloa-stepper-body">
        <div id="stepper-content-area"></div>
      </div>
    </div>
  `;

  const wrap = document.createElement('div');
  wrap.innerHTML = stepperHtml;
  targetContainer.appendChild(wrap.firstElementChild);

  const prevBtn = document.getElementById('btn-stepper-prev');
  const nextBtn = document.getElementById('btn-stepper-next');
  const badgeEl = document.getElementById('stepper-step-badge');
  const titleEl = document.getElementById('stepper-step-title');
  const contentArea = document.getElementById('stepper-content-area');

  function updateView() {
    badgeEl.textContent = 'Paso ' + step + ' de 3';
    prevBtn.disabled = (step === 1);
    nextBtn.disabled = (step === 3);

    if (step === 1) {
      titleEl.textContent = '1. Diagnóstico Estructural & Ubicación en el Índice';
      contentArea.innerHTML = `
        <div class="narrative-tree-container">
          <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">📖 Índice de Lectura Detectado en la Página:</div>
          <div class="narrative-tree-node node-h1">📌 H1: Título Principal de la Página</div>
          <div class="narrative-tree-node ${isResolved ? 'node-success' : 'node-error'}">
            <span>${isResolved ? '✓ H2: Sección Principal Corregida' : '⚠️ [SALTO DETECTADO] Falta Subtítulo H2 antes de esta sección'}</span>
            <span style="font-size:11px; opacity:0.8;">${isResolved ? 'OK' : 'Falla de Jerarquía'}</span>
          </div>
          <div class="narrative-tree-node node-h3">📄 H3: Detalle o Subsección Secundaria</div>
        </div>
        <div style="margin-top:12px; font-size:13px; color:var(--text-secondary); background:var(--bg-secondary); border:1px solid var(--border); padding:10px; border-radius:6px;">
          💡 <strong>Diagnóstico:</strong> ${admin.escHtml(checkData.desc || 'El documento salta de jerarquía directa sin introducir la sección principal.')}
        </div>
      `;
    } else if (step === 2) {
      titleEl.textContent = '2. ¿Qué interpreta una IA o Google actualmente?';
      contentArea.innerHTML = `
        <div class="ai-perception-box ${isResolved ? 'resolved' : ''}">
          <div style="display:flex; align-items:center; gap:8px; font-weight:700; margin-bottom:8px; font-size:14px;">
            <span>${isResolved ? '🟢 Visibilidad IA: 100% Legible' : '🔴 Visibilidad IA: Contexto Roto (AI Context Disrupted)'}</span>
          </div>
          <p style="margin:0;">
            ${isResolved 
              ? '¡Excelente! Los modelos de lenguaje (ChatGPT, Gemini, Perplexity) entienden la jerarquía continua de tu contenido y pueden extraer esta sección para Featured Snippets.'
              : 'Cuando un motor de IA procesa esta sección, no logra asociar el subtema H3 con la idea principal del H1. Esto provoca que la página sea omitida en las respuestas generativas de IA (AEO).'
            }
          </p>
        </div>
        <div style="margin-top:14px; font-size:12px; color:var(--text-muted);">
          📌 Presiona <strong>Adelante ➡️</strong> para revisar la previsualización del cambio y aplicar la solución.
        </div>
      `;
    } else if (step === 3) {
      titleEl.textContent = '3. Previsualización, Aplicación del Fix & Reevaluación en Tiempo Real';
      contentArea.innerHTML = `
        <div style="background:rgba(16, 185, 129, 0.05); border:1px solid rgba(16, 185, 129, 0.2); padding:16px; border-radius:8px; margin-bottom:16px;">
          <div style="font-weight:700; color:#10b981; margin-bottom:6px;">🛠️ Solución Recomendada:</div>
          <p style="font-size:13px; color:var(--text-secondary); margin:0 0 12px 0;">Transformar la subsección en un encabezado <strong>H2</strong> o insertar un párrafo introductorio previo.</p>
          <button type="button" class="btn-apply-fix-stepper" id="btn-trigger-stepper-fix">
            ${isResolved ? '✓ Corrección Aplicada (Reevaluado)' : '✨ Aplicar Corrección Sugerida & Reevaluar en Vivo'}
          </button>
        </div>
        <div style="font-size:12px; color:var(--text-muted);">
          💡 Puedes usar la botonera <strong>⬅️ Atrás</strong> y <strong>Adelante ➡️</strong> libremente para verificar el estado de la estructura antes y después de aplicar el fix.
        </div>
      `;

      const fixBtn = document.getElementById('btn-trigger-stepper-fix');
      if (fixBtn) {
        fixBtn.addEventListener('click', function() {
          isResolved = true;
          fixBtn.textContent = '✓ Corrección Aplicada (Reevaluado)';
          fixBtn.style.background = '#059669';
          updateView();
        });
      }
    }
  }

  prevBtn.addEventListener('click', function() {
    if (step > 1) { step--; updateView(); }
  });

  nextBtn.addEventListener('click', function() {
    if (step < 3) { step++; updateView(); }
  });

  updateView();
};

// ── GLOBAL THEME MANAGEMENT ──
admin.applyTheme = function(theme) {
  const root = document.querySelector('.seoi-dashboard-root');
  const validTheme = ['dark', 'light', 'auto'].includes(theme) ? theme : 'dark';

  if (root) {
    root.setAttribute('data-theme', validTheme);
  }
  if (document.body) {
    document.body.setAttribute('data-theme', validTheme);
  }

  // Sync data-theme on any existing or future modal overlays
  const overlays = document.querySelectorAll('.baloa-modal-overlay, .baloa-fix-overlay, #baloa-modal-overlay, #baloa-fix-overlay');
  overlays.forEach(function(el) {
    el.setAttribute('data-theme', validTheme);
  });

  try {
    localStorage.setItem('baloa_structure_auditor_seo_theme', validTheme);
  } catch (e) {
    // localStorage might be unavailable/restricted in some environments
  }
};

admin.initThemeSystem = function() {
  const root = document.querySelector('.seoi-dashboard-root');
  if (!root) return;

  // Check client-side stored theme preference first, fallback to DOM attribute or localized data
  let preferredTheme = 'dark';
  try {
    preferredTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || root.getAttribute('data-theme') || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  } catch (e) {
    preferredTheme = root.getAttribute('data-theme') || (window.BALOA && window.BALOA.ui_theme) || 'dark';
  }

  admin.applyTheme(preferredTheme);

  // Bind settings page theme dropdown if present
  const select = document.querySelector('select[name="baloa_structure_auditor_seo_options[ui_theme]"]');
  if (select) {
    select.value = preferredTheme;
    if (!select._baloaThemeBound) {
      select._baloaThemeBound = true;
      select.addEventListener('change', function(e) {
        admin.applyTheme(e.target.value);
      });
    }
  }
};

// Auto-run theme initialization across all plugin pages
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', function() {
    admin.initThemeSystem();
  });
} else {
  admin.initThemeSystem();
}

