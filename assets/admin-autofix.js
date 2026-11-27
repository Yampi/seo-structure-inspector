/* global BALOA */
/**
 * Baloa Structure Auditor SEO — Problem Resolution & Solution Engine
 * Redesigned UX/UI: Detectar → Revisar → Solucionar → Verificar
 */
if (typeof window.BALOA_Admin !== 'undefined') {
  const admin = window.BALOA_Admin;

  // ── RESOLUTION ENGINE STATE ──
  admin.resolutionState = {
    checkId: null,
    module: null,
    url: null,
    checkData: null,
    infoData: null,
    currentStep: 1,
    isExecuting: false,
    lastTriggerEl: null,
    sourceList: []
  };

  // ── HELPER: GET ICON SVG ──
  function getIcon(name, size, cls) {
    if (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function') {
      return window.baloa.icon(name, { size: size || 18, class: cls || '' });
    }
    const map = {
      'alert-circle': '⚠️',
      'alert-triangle': '⚠️',
      'sparkles': '✨',
      'file-text': '📄',
      'check-circle-2': '✓',
      'shield-check': '🛡️',
      'external-link': '↗',
      'arrow-right': '→',
      'x': '×',
      'chevron-down': '⌄',
      'loader': '⟳'
    };
    return map[name] || '•';
  }

  // ── OPEN RESOLUTION WORKSPACE ──
  admin.openResolutionModal = function (checkId, module, url, triggerEl) {
    admin.resolutionState.checkId = checkId;
    admin.resolutionState.module = module || 'general';
    admin.resolutionState.url = url || (document.getElementById('baloa-url-input') ? document.getElementById('baloa-url-input').value : '') || (typeof BALOA !== 'undefined' ? BALOA.post_url : '') || '';
    admin.resolutionState.isExecuting = false;
    admin.resolutionState.lastTriggerEl = triggerEl || null;
    admin.resolutionState.currentStep = 1;

    // Find check data in globalProblems
    const allProblems = admin.state.globalProblems || [];
    let check = allProblems.find(p => p.id === checkId);
    if (!check && triggerEl) {
      const row = triggerEl.closest('.baloa-prob-row, .problem-card');
      if (row) {
        check = {
          id: checkId,
          module: module,
          title: (row.querySelector('.baloa-prob-title') ? row.querySelector('.baloa-prob-title').textContent : checkId),
          severity: row.getAttribute('data-severity') || 'warning',
          recommendation: (row.querySelector('.baloa-prob-summary-text') ? row.querySelector('.baloa-prob-summary-text').textContent : ''),
          why: (row.querySelector('.baloa-prob-why-text') ? row.querySelector('.baloa-prob-why-text').textContent : '')
        };
      }
    }
    if (!check) {
      check = { id: checkId, module: module, severity: 'warning', title: checkId };
    }
    admin.resolutionState.checkData = check;

    // Build or get overlay
    let overlay = document.getElementById('baloa-fix-overlay');
    const root = document.querySelector('.seoi-dashboard-root');
    let currentTheme = 'dark';
    try {
      currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    } catch (e) {
      currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    }
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'baloa-fix-overlay';
      overlay.className = 'baloa-fix-overlay';
      document.body.appendChild(overlay);
    }
    overlay.setAttribute('data-theme', currentTheme);

    // Accessibility attributes
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'baloa-fix-header-title');

    // Render skeleton & initial frame
    admin.renderResolutionFrame(check);
    overlay.style.display = 'flex';

    // Focus close button or panel
    const closeBtn = overlay.querySelector('.baloa-fix-close');
    if (closeBtn) closeBtn.focus();

    // Fetch AutoFix info from backend
    admin.fetchResolutionInfo(checkId, module, admin.resolutionState.url);
  };

  // ── RENDER INITIAL RESOLUTION FRAME & STEPPER ──
  admin.renderResolutionFrame = function (check) {
    const overlay = document.getElementById('baloa-fix-overlay');
    if (!overlay) return;

    let sevKey = 'warning';
    let sevLabel = 'Advertencia';
    let sevIconName = 'alert-triangle';

    if (check.severity === 'critical' || check.severity === 'error') {
      sevKey = 'critical';
      sevLabel = 'Crítico';
      sevIconName = 'alert-circle';
    } else if (check.severity === 'improvement' || check.severity === 'mejora') {
      sevKey = 'improvement';
      sevLabel = 'Mejora';
      sevIconName = 'sparkles';
    } else if (check.severity === 'info' || check.severity === 'information') {
      sevKey = 'info';
      sevLabel = 'Informativo';
      sevIconName = 'file-text';
    }

    const sevIcon = getIcon(sevIconName, 20);
    const closeIcon = getIcon('x', 18);
    const modName = admin.escHtml(admin.moduleNames[check.module] || check.module || 'General');
    const title = admin.escHtml(check.title || check.id || 'Problema detectado');

    overlay.innerHTML = `
      <div class="baloa-fix-panel" id="baloa-fix-panel">
        <!-- HEADER -->
        <div class="baloa-fix-header">
          <div class="baloa-fix-header-left">
            <div class="baloa-fix-icon ${sevKey}">
              ${sevIcon}
            </div>
            <div class="baloa-fix-header-titles">
              <div class="baloa-fix-title-wrap">
                <h2 class="baloa-fix-title" id="baloa-fix-header-title">${title}</h2>
                <span class="baloa-fix-badge ${sevKey}">${sevLabel}</span>
                ${check.is_expert ? '<span class="baloa-fix-badge expert" style="background: rgba(139, 92, 246, 0.2); color: #a78bfa; border: 1px solid rgba(139, 92, 246, 0.4); font-weight: 600;">Fix Experto</span>' : ''}
              </div>
              <div class="baloa-fix-meta">
                <span class="baloa-fix-meta-tag">${modName}</span>
                <span>•</span>
                <span>1 página afectada</span>
              </div>
            </div>
          </div>
          <button type="button" class="baloa-fix-close" id="baloa-fix-btn-close" aria-label="Cerrar ventana de resolución">
            ${closeIcon}
          </button>
        </div>

        <!-- STEPPER (1 Detectar — 2 Revisar — 3 Solucionar — 4 Verificar) -->
        <div class="baloa-fix-stepper" id="baloa-fix-stepper" aria-label="Progreso de resolución">
          <div class="baloa-fix-step is-active" data-step="1">
            <span class="baloa-fix-step-num">1</span>
            <span class="baloa-fix-step-label">Detectar</span>
          </div>
          <div class="baloa-fix-step-divider"></div>
          <div class="baloa-fix-step" data-step="2">
            <span class="baloa-fix-step-num">2</span>
            <span class="baloa-fix-step-label">Revisar</span>
          </div>
          <div class="baloa-fix-step-divider"></div>
          <div class="baloa-fix-step" data-step="3">
            <span class="baloa-fix-step-num">3</span>
            <span class="baloa-fix-step-label">Solucionar</span>
          </div>
          <div class="baloa-fix-step-divider"></div>
          <div class="baloa-fix-step" data-step="4">
            <span class="baloa-fix-step-num">4</span>
            <span class="baloa-fix-step-label">Verificar</span>
          </div>
        </div>

        <!-- BODY CONTENT AREA -->
        <div class="baloa-fix-body" id="baloa-fix-body-content">
          <div class="baloa-fix-skeleton-wrap">
            <div style="font-size:13px; color:var(--text-secondary); margin-bottom:4px;">
              Estamos preparando la solución recomendada...
            </div>
            <div class="baloa-fix-skeleton-line" style="width: 60%;"></div>
            <div class="baloa-fix-skeleton-box"></div>
            <div class="baloa-fix-skeleton-line" style="width: 85%;"></div>
          </div>
        </div>
      </div>
    `;
  };

  // ── UPDATE STEPPER UI ──
  admin.updateStepperUI = function (stepNumber) {
    admin.resolutionState.currentStep = stepNumber;
    const stepperEl = document.getElementById('baloa-fix-stepper');
    if (!stepperEl) return;

    stepperEl.querySelectorAll('.baloa-fix-step').forEach(stepEl => {
      const stepVal = parseInt(stepEl.getAttribute('data-step'), 10);
      stepEl.classList.remove('is-active', 'is-completed', 'is-pending');
      const numSpan = stepEl.querySelector('.baloa-fix-step-num');

      if (stepVal < stepNumber) {
        stepEl.classList.add('is-completed');
        if (numSpan) numSpan.textContent = '✓';
      } else if (stepVal === stepNumber) {
        stepEl.classList.add('is-active');
        if (numSpan) numSpan.textContent = stepVal;
      } else {
        stepEl.classList.add('is-pending');
        if (numSpan) numSpan.textContent = stepVal;
      }
    });
  };

  // ── FETCH AUTOFIX INFO FROM BACKEND ──
  admin.fetchResolutionInfo = function (checkId, module, url) {
    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_autofix_info',
        nonce: BALOA.nonce,
        check_id: checkId,
        module: module,
        url: url
      })
    })
    .then(res => res.json())
    .then(res => {
      if (res && res.success && res.data) {
        admin.resolutionState.infoData = res.data;
        // Advance to Step 2/3 (Revisar & Solucionar)
        admin.renderReviewAndSolutionView(admin.resolutionState.checkData, res.data);
      } else {
        const errorMsg = (res && res.data && res.data.message) ? res.data.message : 'No hay una solución automática configurada para este check.';
        admin.renderResolutionErrorView({
          title: 'Solución manual requerida',
          desc: errorMsg,
          technical: res && res.data ? JSON.stringify(res.data, null, 2) : ''
        });
      }
    })
    .catch(err => {
      admin.renderResolutionErrorView({
        title: 'No pudimos conectar con el servidor',
        desc: 'Ocurrió un error al cargar la información de resolución. Por favor verifica tu conexión.',
        technical: err.toString(),
        isConnectionError: true
      });
    });
  };

  // ── RENDER REVIEW & SOLUTION WORKSPACE (STEPS 2 & 3) ──
  admin.renderReviewAndSolutionView = function (check, info) {
    admin.updateStepperUI(2);

    const bodyEl = document.getElementById('baloa-fix-body-content');
    if (!bodyEl) return;

    const extLinkIcon = getIcon('external-link', 12);
    const chevronIcon = getIcon('chevron-down', 14);
    const sparklesIcon = getIcon('sparkles', 14);
    const arrowRightIcon = getIcon('arrow-right', 14);

    const isExpert = !!(info.is_expert || check.is_expert);
    const requiresDisclaimer = !!(info.requires_disclaimer || check.requires_disclaimer || isExpert);
    const isResolved = !!(info.is_resolved || check.is_resolved);

    // Update header badge if expert
    if (isExpert) {
      const titleWrap = document.querySelector('.baloa-fix-title-wrap');
      if (titleWrap && !titleWrap.querySelector('.baloa-fix-badge.expert')) {
        const expBadge = document.createElement('span');
        expBadge.className = 'baloa-fix-badge expert';
        expBadge.style.cssText = 'background: rgba(139, 92, 246, 0.2); color: #a78bfa; border: 1px solid rgba(139, 92, 246, 0.4); font-weight: 600;';
        expBadge.textContent = 'Fix Experto';
        titleWrap.appendChild(expBadge);
      }
    }

    const checkUrl = admin.resolutionState.url || (typeof BALOA !== 'undefined' ? BALOA.home_url : window.location.origin);
    const whyText = admin.escHtml(check.why || info.description || 'Optimizar este elemento mejora la relevancia para motores de búsqueda y la comprensión para asistentes de IA.');
    const issueSummary = admin.escHtml(check.recommendation || check.why || info.description || 'Se detectó una discrepancia en la estructura SEO.');

    // Build Resolved Banner if already active
    let resolvedBannerHtml = '';
    if (isResolved) {
      const rotateIcon = getIcon('rotate-ccw', 13);
      resolvedBannerHtml = `
        <div class="baloa-fix-resolved-banner" style="margin-bottom: 16px; padding: 12px 16px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 8px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <span style="color: var(--green); font-size: 18px; font-weight: 700;">✓</span>
            <div>
              <strong style="color: var(--green); font-size: 13px; display: block;">Solución ya aplicada en tu sitio</strong>
              <span style="font-size: 12px; color: var(--text-secondary);">Esta optimización se encuentra activa y funcionando.</span>
            </div>
          </div>
          <button type="button" class="baloa-btn-fix-secondary btn-revert-autofix" data-id="${admin.escHtml(check.id)}" data-module="${admin.escHtml(check.module)}" data-url="${admin.escHtml(checkUrl)}" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); font-size: 12px; font-weight: 600; padding: 6px 12px; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px;">
            ${rotateIcon} Revertir a estado original
          </button>
        </div>
      `;
    }

    // Build Before & After data cards
    const beforeAfterHtml = admin.buildBeforeAfterPreview(check, info);

    // Build form inputs if required
    let formInputsHtml = '';
    if (info.requires_input && Array.isArray(info.fields) && info.fields.length > 0) {
      formInputsHtml = `
        <div style="margin-top: 16px;">
          <div style="font-size: 13px; font-weight: 700; color: var(--text-primary); margin-bottom: 10px;">
            Personalizar solución:
          </div>
          <div style="display: flex; flex-direction: column; gap: 12px;">
            ${info.fields.map(f => {
              const fName = admin.escHtml(f.name);
              const fLabel = admin.escHtml(f.label || f.name);
              const fVal = admin.escHtml(f.value || '');
              const fPlace = admin.escHtml(f.placeholder || '');
              const isTextarea = f.type === 'textarea';

              // Suggested character limits
              let maxLen = 0;
              let charCountHint = '';
              if (f.name.includes('title')) {
                maxLen = 60;
                charCountHint = '50–60 caracteres recomendados';
              } else if (f.name.includes('desc')) {
                maxLen = 160;
                charCountHint = '120–160 caracteres recomendados';
              }

              const isGeoPos = f.name === 'geo_position';
              const mapIcon = getIcon('map', 13);
              const geoHelperHtml = isGeoPos ? `
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-top: 6px;">
                  <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-detect-geo" style="padding: 5px 12px; font-size: 11px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                    ${mapIcon} Detectar mi ubicación actual
                  </button>
                  <span class="baloa-fix-field-helper" style="font-size: 11px; color: var(--text-muted); margin: 0;">
                    Formato: latitud;longitud
                  </span>
                </div>
              ` : '';

              return `
                <div class="baloa-fix-input-group">
                  <div class="baloa-fix-input-header">
                    <label for="baloa-af-field-${fName}" class="baloa-fix-input-label">${fLabel}</label>
                    <span class="baloa-fix-char-counter" id="baloa-char-cnt-${fName}">
                      ${fVal.length} ${maxLen ? '/ ' + maxLen : 'caracteres'}
                    </span>
                  </div>
                  ${isTextarea 
                    ? `<textarea id="baloa-af-field-${fName}" class="baloa-fix-textarea baloa-dyn-input" data-name="${fName}" data-max="${maxLen}" placeholder="${fPlace}">${fVal}</textarea>`
                    : `<input type="text" id="baloa-af-field-${fName}" class="baloa-fix-input baloa-dyn-input" data-name="${fName}" data-max="${maxLen}" value="${fVal}" placeholder="${fPlace}">`
                  }
                  ${geoHelperHtml}
                  ${charCountHint ? `<span class="baloa-fix-field-helper">${charCountHint}</span>` : ''}
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `;
    }

    // Disclaimer Box for Expert Fixes
    let disclaimerHtml = '';
    if (requiresDisclaimer) {
      disclaimerHtml = `
        <div class="baloa-fix-disclaimer-card" style="margin-top: 16px; padding: 14px 16px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 8px;">
          <div style="display: flex; align-items: flex-start; gap: 10px;">
            <span style="font-size: 20px; line-height: 1;">⚠️</span>
            <div style="flex: 1;">
              <strong style="color: #f59e0b; font-size: 13px; display: block; margin-bottom: 4px;">Aviso de Responsabilidad — Fix Experto</strong>
              <p style="margin: 0 0 10px 0; font-size: 12px; color: var(--text-secondary); line-height: 1.5;">
                Esta corrección optimiza la estructura en tiempo de ejecución cumpliendo estrictamente los estándares de WordPress. No altera archivos físicos de tu servidor ni de tu tema. No obstante, al modificar la salida HTML o reglas de rastreo, te recomendamos revisar visualmente la página tras la aplicación. Recuerda que puedes <strong>revertir el cambio a su estado inicial en cualquier momento</strong> con 1 solo clic.
              </p>
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12px; font-weight: 600; color: var(--text-primary);">
                <input type="checkbox" id="baloa-af-accept-risk" style="accent-color: #f59e0b; width: 16px; height: 16px; cursor: pointer;">
                <span>He leído el aviso, comprendo la modificación y deseo aplicar este Fix Experto</span>
              </label>
            </div>
          </div>
        </div>
      `;
    }

    // Secondary Disclosure for Technical Details
    const heur = admin.getHeuristics ? admin.getHeuristics(check, check.module, check.severity) : { seo_impact: 'Medio', ai_impact: 'Media', tiempo_min: 5 };
    const technicalDisclosureHtml = `
      <details class="baloa-fix-disclosure">
        <summary class="baloa-fix-disclosure-summary">
          <span>Más información y contexto técnico</span>
          <span>${chevronIcon}</span>
        </summary>
        <div class="baloa-fix-disclosure-content">
          <div style="display:flex; justify-content:space-between; gap:10px; font-size:12px;">
            <span><strong>Impacto SEO:</strong> ${heur.seo_impact}</span>
            <span><strong>AI Readiness:</strong> ${heur.ai_impact}</span>
            <span><strong>Tiempo estimado:</strong> ${heur.tiempo_min} min</span>
          </div>
          <p style="margin:0; font-size:12px; line-height:1.5;">${admin.escHtml(info.description || '')}</p>
        </div>
      </details>
    `;

    // Action button determination
    const hasFields = Array.isArray(info.fields) && info.fields.length > 0;
    const hasAutogen = info.supports_autogen === true && hasFields;
    let primaryBtnText = isExpert ? '🧠 Aplicar Fix Experto' : 'Aplicar solución';
    if (info.supports_autogen === true && !hasFields) {
      primaryBtnText = isExpert ? '🧠 Aplicar Fix Experto' : 'Aplicar solución automática';
    }

    let checkUrlLabel = checkUrl;
    try {
      const parsedU = new URL(checkUrl);
      if (parsedU.pathname === '/' || !parsedU.pathname) {
        checkUrlLabel = '🏠 Inicio / Portada ( / )';
      } else {
        checkUrlLabel = '📄 ' + parsedU.pathname;
      }
    } catch(e) {}

    bodyEl.innerHTML = `
      <div class="baloa-fix-grid">
        <!-- LEFT COLUMN: REVISAR (¿Qué está mal? & ¿Por qué importa?) -->
        <div class="baloa-fix-card baloa-fix-review-col">
          <h3 class="baloa-fix-card-title">2. Revisar problema</h3>
          
          <div class="baloa-fix-issue-box">
            <strong style="color:var(--text-primary); display:block; margin-bottom:4px;">¿Qué ocurre?</strong>
            <p style="margin:0; color:var(--text-secondary); font-size:13px; line-height:1.55;">${issueSummary}</p>
          </div>

          <div class="baloa-fix-url-row">
            <span style="color:var(--text-muted); font-size:12px;">Página afectada:</span>
            <a href="${admin.escHtml(checkUrl)}" target="_blank" rel="noopener noreferrer" class="baloa-fix-url-link" title="${admin.escHtml(checkUrl)}">
              <span>${admin.escHtml(checkUrlLabel)}</span>
              ${extLinkIcon}
            </a>
          </div>

          <div class="baloa-fix-why-box">
            <strong style="color:var(--accent-bright); display:block; margin-bottom:4px; font-size:12px; text-transform:uppercase; letter-spacing:0.04em;">¿Por qué importa?</strong>
            <p style="margin:0; font-size:13px;">${whyText}</p>
          </div>

          ${technicalDisclosureHtml}
        </div>

        <!-- RIGHT COLUMN: SOLUCIONAR (Antes vs Después & Acciones) -->
        <div class="baloa-fix-card baloa-fix-solution-col">
          <h3 class="baloa-fix-card-title">3. Solución propuesta</h3>
          
          ${resolvedBannerHtml}
          ${beforeAfterHtml}
          ${formInputsHtml}
          ${disclaimerHtml}
        </div>
      </div>

      <!-- FOOTER ACTIONS -->
      <div class="baloa-fix-footer" style="margin: 0 -24px -24px -24px; border-radius: 0 0 var(--radius) var(--radius);">
        <div class="baloa-fix-footer-left">
          <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-cancel-fix">
            Cancelar
          </button>
        </div>
        <div class="baloa-fix-footer-right">
          ${hasAutogen ? `
            <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-generate-fix">
              ${sparklesIcon}
              <span>Generar propuesta</span>
            </button>
          ` : ''}
          <button type="button" class="baloa-btn-fix-primary" id="baloa-btn-apply-fix" ${requiresDisclaimer ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''}>
            <span>${primaryBtnText}</span>
            ${arrowRightIcon}
          </button>
        </div>
      </div>
    `;

    // Disclaimer risk acceptance checkbox handler
    if (requiresDisclaimer) {
      const riskBox = bodyEl.querySelector('#baloa-af-accept-risk');
      const applyBtn = bodyEl.querySelector('#baloa-btn-apply-fix');
      if (riskBox && applyBtn) {
        riskBox.addEventListener('change', function () {
          applyBtn.disabled = !this.checked;
          applyBtn.style.opacity = this.checked ? '1' : '0.5';
          applyBtn.style.cursor = this.checked ? 'pointer' : 'not-allowed';
        });
      }
    }

    // Bind dynamic character counter updates
    bodyEl.querySelectorAll('.baloa-dyn-input').forEach(input => {
      input.addEventListener('input', function () {
        const name = this.getAttribute('data-name');
        const max = parseInt(this.getAttribute('data-max'), 10) || 0;
        const cntEl = document.getElementById('baloa-char-cnt-' + name);
        if (cntEl) {
          const len = this.value.length;
          cntEl.textContent = max ? `${len} / ${max}` : `${len} caracteres`;
          if (max && len >= (max - 10) && len <= max) {
            cntEl.className = 'baloa-fix-char-counter optimal';
          } else if (max && len > max) {
            cntEl.className = 'baloa-fix-char-counter warning';
          } else {
            cntEl.className = 'baloa-fix-char-counter';
          }
        }
      });
    });

    // Bind geolocation detection button
    const detectGeoBtn = bodyEl.querySelector('#baloa-btn-detect-geo');
    if (detectGeoBtn) {
      detectGeoBtn.addEventListener('click', function () {
        if (!navigator.geolocation) {
          alert('Tu navegador no admite geolocalización.');
          return;
        }
        const originalHtml = detectGeoBtn.innerHTML;
        detectGeoBtn.disabled = true;
        detectGeoBtn.innerHTML = getIcon('loader', 12, 'baloa-spin') + ' Obteniendo ubicación...';

        navigator.geolocation.getCurrentPosition(
          function (position) {
            const lat = Number(position.coords.latitude.toFixed(6));
            const lng = Number(position.coords.longitude.toFixed(6));
            const targetInput = bodyEl.querySelector('#baloa-af-field-geo_position');
            if (targetInput) {
              targetInput.value = `${lat};${lng}`;
              targetInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
            detectGeoBtn.innerHTML = getIcon('check', 12) + ' Ubicación detectada';
            detectGeoBtn.disabled = false;
            setTimeout(() => {
              detectGeoBtn.innerHTML = originalHtml;
            }, 3000);
          },
          function (err) {
            detectGeoBtn.disabled = false;
            detectGeoBtn.innerHTML = originalHtml;
            let errMsg = 'No se pudo obtener la ubicación.';
            if (err.code === 1) {
              errMsg = 'Permiso denegado. Permite el acceso a tu ubicación en el navegador para autocompletar.';
            } else if (err.code === 2) {
              errMsg = 'Posición no disponible en tu dispositivo o red.';
            } else if (err.code === 3) {
              errMsg = 'Tiempo de espera agotado al consultar tu ubicación.';
            }
            alert(errMsg);
          },
          { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
      });
    }

    // Advance stepper visual state to Step 3 (Solucionar)
    admin.updateStepperUI(3);
  };

  // ── BUILD BEFORE & AFTER COMPARISON PREVIEW ──
  admin.buildBeforeAfterPreview = function (check, info) {
    const id = check.id;
    let beforeVal = (info && info.current_value) ? String(info.current_value) : 'Sin configurar o incompleto';
    let afterVal = (info && info.suggested_value)
      ? (typeof info.suggested_value === 'string' ? info.suggested_value : JSON.stringify(info.suggested_value))
      : 'Optimizado automáticamente según los estándares SEO';
    let beforeMetric = '';
    let afterMetric = '';
    const hasRealPreview = Boolean(info && (info.current_value || info.suggested_value));

    if (!hasRealPreview) {
      if (id === 'meta_title') {
        beforeVal = 'Título actual de la página fuera de rango (30–60 caracteres).';
        afterVal = 'Nuevo <title> personalizado inyectado en <head>.';
      } else if (id === 'missing_meta_desc' || id === 'meta_description') {
        beforeVal = 'No se encontró etiqueta meta description en el encabezado <head>.';
        afterVal = 'Meta descripción generada desde el contenido real de la página (120–155 caracteres).';
      } else if (id === 'meta_canonical') {
        beforeVal = 'Etiqueta rel="canonical" ausente o no apunta a la URL original.';
        afterVal = admin.resolutionState.url || 'URL canónica oficial de esta página';
      } else if (id === 'meta_robots') {
        beforeVal = 'Directiva robots ausente o restrictiva.';
        afterVal = 'index, follow';
      } else if (id.includes('og_') || id.includes('twitter')) {
        beforeVal = 'Metadatos de Open Graph / Twitter Card ausentes o incompletos.';
        afterVal = 'Tarjetas sociales completas con título, descripción e imagen de la página.';
      } else if (id === 'llms_txt_present') {
        beforeVal = 'Archivo /llms.txt no disponible o con un texto fijo que no se actualiza.';
        afterVal = '/llms.txt generado dinámicamente en cada visita con tus páginas publicadas.';
      } else if (id === 'images_missing_alt' || id === 'images_empty_alt') {
        beforeVal = 'Imágenes con atributo alt vacío o ausente.';
        afterVal = 'Atributos alt completados desde el nombre limpio del archivo o título del post (reversible en Biblioteca de Medios).';
      } else if (id === 'single_h1') {
        beforeVal = 'Múltiples etiquetas <h1> en el documento (confunden la jerarquía).';
        afterVal = 'Se conserva el primer <h1> principal; los <h1> secundarios del contenido pasan a <h2>.';
      } else if (id === 'has_main') {
        beforeVal = 'Etiqueta semántica <main> ausente en el contenido de la página.';
        afterVal = 'El contenido principal se envuelve de forma no destructiva en <main role="main">.';
      } else if (id === 'has_footer') {
        beforeVal = 'Etiqueta semántica <footer> ausente en el documento.';
        afterVal = 'Se inyecta una etiqueta semántica <footer> con los datos del sitio al pie.';
      } else if (id === 'semantic_tags') {
        beforeVal = 'Estructura sin etiquetas semánticas HTML5 (<article>, <section>).';
        afterVal = 'El contenido se envuelve en una etiqueta semántica <article>.';
      } else if (id === 'has_paragraphs') {
        beforeVal = 'Texto plano sin envolver en etiquetas semánticas de párrafo <p>.';
        afterVal = 'El contenido se formatea automáticamente en párrafos legibles mediante wpautop.';
      } else if (id === 'robots_txt_present') {
        beforeVal = 'Archivo robots.txt virtual ausente o inaccesible.';
        afterVal = 'Directivas estándar generadas con declaración de Sitemap.';
      } else if (id === 'sitemap_present') {
        beforeVal = 'Sin sitemap XML accesible para buscadores.';
        afterVal = 'Sitemap nativo de WordPress activo en /wp-sitemap.xml.';
      } else if (id === 'robots_sitemap_directive') {
        beforeVal = 'robots.txt no indica dónde está el sitemap.';
        afterVal = 'Línea «Sitemap:» añadida a robots.txt con la dirección real de tu sitemap.';
      } else if (id === 'ai_crawlers_wildcard_blocked' || id.includes('crawler_blocked')) {
        beforeVal = 'Directivas robots.txt bloquean a rastreadores de IA mediante reglas restrictivas.';
        afterVal = 'Reglas Allow explícitas añadidas en robots.txt virtual.';
      } else if (id === 'schema_json_ld_valid' || id === 'schema_json_ld_present' || id === 'schema_present') {
        beforeVal = 'Marcado estructurado JSON-LD ausente o inválido.';
        afterVal = 'Esquema Schema.org JSON-LD validado e inyectado en <head>.';
      } else if (id === 'aeo_faq_schema') {
        beforeVal = 'Contenido de preguntas y respuestas sin marcado estructurado.';
        afterVal = 'Preguntas y respuestas extraídas y formateadas en JSON-LD.';
      } else if (id === 'aeo_speakable_schema') {
        beforeVal = 'Contenido sin marcado SpeakableSpecification.';
        afterVal = 'Propiedad speakable inyectada en JSON-LD.';
      } else if (id === 'geo_local_schema' || id.includes('geo_meta')) {
        beforeVal = 'Metadatos o esquema local ausentes.';
        afterVal = id === 'geo_meta_position'
          ? 'Etiqueta <meta name="geo.position"> inyectada en <head>.'
          : (id === 'geo_meta_region'
              ? 'Etiqueta <meta name="geo.region"> inyectada en <head>.'
              : 'Esquema LocalBusiness inyectado con los datos locales indicados.');
      } else if (id === 'eeat_author_bio' || id === 'eeat_author_schema') {
        beforeVal = 'Caja de biografía y credenciales del autor ausente en la publicación.';
        afterVal = 'Caja semántica de autor con foto y biografía al pie del contenido.';
      } else if (id === 'eeat_date_visible') {
        beforeVal = 'Fecha de publicación o actualización no visible para el lector.';
        afterVal = 'Insignia visible de fecha con <time datetime> inyectada al inicio del artículo.';
      } else if (id === 'eeat_contact_linked' || id === 'eeat_privacy_linked') {
        beforeVal = 'Enlaces de contacto o política de privacidad ausentes en el documento.';
        afterVal = 'Enlaces de transparencia inyectados al pie del contenido.';
      } else if (id === 'images_missing_lazy_loading') {
        beforeVal = 'Imágenes fuera de pantalla cargan sin lazy-loading.';
        afterVal = 'Atributo loading="lazy" añadido a las imágenes secundarias (la primera imagen queda prioritaria).';
      } else if (id === 'image_cls_prevention') {
        beforeVal = 'Imágenes sin atributos explícitos width y height (provocan saltos de diseño CLS).';
        afterVal = 'Dimensiones width y height y regla CSS aspect-ratio inyectadas dinámicamente.';
      } else if (id === 'links_external_security') {
        beforeVal = 'Enlaces externos sin rel="noopener noreferrer".';
        afterVal = 'Atributo rel="noopener noreferrer" añadido a los enlaces externos.';
      } else if (id === 'kw_in_alt') {
        beforeVal = 'Imágenes sin palabra clave en el atributo alt.';
        afterVal = 'Palabra clave objetivo incorporada en el texto alt.';
      } else if (id === 'kw_in_meta_description') {
        beforeVal = 'La meta descripción no contiene la palabra clave objetivo.';
        afterVal = 'Palabra clave integrada en la meta descripción.';
      }
    }

    if (id === 'meta_title' && afterVal) {
      beforeMetric = `${beforeVal.length} car.`;
      afterMetric = `${afterVal.length} car. (Óptimo: 30–60)`;
    } else if ((id === 'meta_description' || id === 'missing_meta_desc') && afterVal) {
      afterMetric = `${afterVal.length} car. (Óptimo: 120–155)`;
    }

    const surfaceNote = (info && (info.target_surface || info.rollback_summary))
      ? `<div style="margin-top:8px;font-size:11px;color:var(--text-muted);display:flex;flex-wrap:wrap;gap:10px;">
          ${info.target_surface ? `<span><strong>Dónde se aplica:</strong> ${admin.escHtml(info.target_surface)}</span>` : ''}
          ${info.rollback_summary ? `<span><strong>Reversión:</strong> ${admin.escHtml(info.rollback_summary)}</span>` : ''}
        </div>`
      : '';

    return `
      <div class="baloa-fix-before-after">
        <div class="baloa-fix-diff-box before">
          <div class="baloa-fix-diff-header before">
            <span>Antes</span>
            ${beforeMetric ? `<span class="baloa-fix-diff-metric">${admin.escHtml(beforeMetric)}</span>` : ''}
          </div>
          <div class="baloa-fix-diff-content">${admin.escHtml(beforeVal)}</div>
        </div>

        <div class="baloa-fix-diff-box after">
          <div class="baloa-fix-diff-header after">
            <span>Propuesta (Después)</span>
            ${afterMetric ? `<span class="baloa-fix-diff-metric">${admin.escHtml(afterMetric)}</span>` : ''}
          </div>
          <div class="baloa-fix-diff-content">${admin.escHtml(afterVal)}</div>
        </div>
      </div>
      ${surfaceNote}
    `;
  };

  // ── EXECUTE RESOLUTION (ASYNC + STEP 4 VERIFICAR + SUCCESS) ──
  admin.executeResolution = function (isAutogen) {
    if (admin.resolutionState.isExecuting) return;
    admin.resolutionState.isExecuting = true;

    const checkId = admin.resolutionState.checkId;
    const module = admin.resolutionState.module;
    const url = admin.resolutionState.url;

    // Collect field data if any
    let inputData = {};
    if (isAutogen) {
      inputData = { autogenerate: 'true' };
    } else {
      document.querySelectorAll('.baloa-dyn-input').forEach(el => {
        const name = el.getAttribute('data-name');
        if (name) inputData[name] = el.value;
      });
    }

    // Render Executing State (Step 3)
    admin.updateStepperUI(3);
    const bodyEl = document.getElementById('baloa-fix-body-content');
    if (bodyEl) {
      bodyEl.innerHTML = `
        <div class="baloa-fix-state-box">
          <div class="baloa-fix-spinner"></div>
          <h3 class="baloa-fix-state-title">Aplicando solución...</h3>
          <p class="baloa-fix-state-desc">Estamos actualizando el contenido de tu sitio. Por favor espera unos segundos.</p>
        </div>
      `;
    }

    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_execute_autofix',
        nonce: BALOA.nonce,
        check_id: checkId,
        module: module,
        url: url,
        input_data: JSON.stringify(inputData)
      })
    })
    .then(res => res.json())
    .then(res => {
      admin.resolutionState.isExecuting = false;

      if (res && res.success) {
        admin.updateStepperUI(4);
        admin.handleSuccessfulAutoFix(checkId, res.data ? res.data.report_update : null);
        admin.renderSuccessScreen(checkId, res.data ? res.data.message : 'Cambio guardado. Puedes deshacerlo en cualquier momento desde Reversión.');
      } else {
        const msg = (res && res.data && res.data.message) ? res.data.message : 'No se pudo completar la operación.';
        admin.renderResolutionErrorView({
          title: 'No pudimos aplicar la solución',
          desc: msg,
          technical: res && res.data ? JSON.stringify(res.data, null, 2) : ''
        });
      }
    })
    .catch(err => {
      admin.resolutionState.isExecuting = false;
      admin.renderResolutionErrorView({
        title: 'No pudimos conectar con el servidor',
        desc: 'No se pudo completar la operación debido a un fallo de conexión.',
        technical: err.toString(),
        isConnectionError: true
      });
    });
  };

  // ── RENDER SUCCESS SCREEN (¡LISTO! + SIGUIENTE PROBLEMA) ──
  admin.renderSuccessScreen = function (solvedCheckId, successMessage) {
    admin.updateStepperUI(4);
    const bodyEl = document.getElementById('baloa-fix-body-content');
    if (!bodyEl) return;

    const checkIcon = getIcon('shield-check', 36);
    const arrowRightIcon = getIcon('arrow-right', 14);

    // Calculate remaining problems
    const remainingProblems = (admin.state.globalProblems || []).filter(p => p.id !== solvedCheckId && p.severity !== 'pass');
    const nextProblem = remainingProblems.length > 0 ? remainingProblems[0] : null;

    let primaryActionBtn = '';
    if (nextProblem) {
      primaryActionBtn = `
        <button type="button" class="baloa-btn-fix-primary" id="baloa-btn-next-fix" data-id="${nextProblem.id}" data-module="${nextProblem.module}">
          <span>Siguiente problema (${admin.escHtml(nextProblem.title || nextProblem.id)})</span>
          ${arrowRightIcon}
        </button>
      `;
    } else {
      primaryActionBtn = `
        <button type="button" class="baloa-btn-fix-primary" id="baloa-btn-go-summary">
          <span>Ver resumen general</span>
          ${arrowRightIcon}
        </button>
      `;
    }

    bodyEl.innerHTML = `
      <div class="baloa-fix-success-state">
        <div class="baloa-fix-success-icon">
          ${checkIcon}
        </div>
        <h3 class="baloa-fix-success-title">¡Listo!</h3>
        <p class="baloa-fix-success-desc">
          El problema fue solucionado correctamente. La auditoría confirmó que este elemento ya no requiere atención.
        </p>

        <div class="baloa-fix-success-summary-card">
          <div style="font-size:12px; font-weight:700; color:var(--green); text-transform:uppercase; letter-spacing:0.05em; display:flex; align-items:center; gap:6px;">
            <span>✓</span> <span>Problema solucionado</span>
          </div>
          <div style="font-size:13px; color:var(--text-secondary); line-height:1.5;">
            ${admin.escHtml(successMessage || 'Los cambios fueron aplicados y guardados con éxito.')}
          </div>
        </div>
      </div>

      <!-- FOOTER ACTIONS -->
      <div class="baloa-fix-footer" style="margin: 0 -24px -24px -24px; border-radius: 0 0 var(--radius) var(--radius);">
        <div class="baloa-fix-footer-left" style="display:flex; gap:10px; align-items:center;">
          <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-finish-fix">
            Volver a problemas
          </button>
          <button type="button" class="baloa-btn-fix-secondary btn-revert-autofix" id="baloa-btn-undo-now" data-id="${admin.escHtml(solvedCheckId)}" data-module="${admin.escHtml(admin.resolutionState.module)}" data-url="${admin.escHtml(admin.resolutionState.url)}" style="background:rgba(239,68,68,0.08); color:#ef4444; border:1px solid rgba(239,68,68,0.25); font-weight:600; display:inline-flex; align-items:center; gap:6px;">
            ${getIcon('rotate-ccw', 13)} Deshacer cambio ahora
          </button>
        </div>
        <div class="baloa-fix-footer-right">
          ${primaryActionBtn}
        </div>
      </div>
    `;
  };

  // ── RENDER ERROR SCREEN (FRIENDLY + TECHNICAL DISCLOSURE) ──
  admin.renderResolutionErrorView = function (errData) {
    const bodyEl = document.getElementById('baloa-fix-body-content');
    if (!bodyEl) return;

    const errIcon = getIcon('alert-triangle', 32);
    const chevronIcon = getIcon('chevron-down', 14);

    bodyEl.innerHTML = `
      <div class="baloa-fix-error-state">
        <div class="baloa-fix-error-icon">
          ${errIcon}
        </div>
        <h3 class="baloa-fix-error-title">${admin.escHtml(errData.title || 'No pudimos aplicar la solución')}</h3>
        <p class="baloa-fix-error-desc">${admin.escHtml(errData.desc || 'Ocurrió un error inesperado al procesar la solicitud.')}</p>

        ${errData.technical ? `
          <details class="baloa-fix-tech-details">
            <summary class="baloa-fix-disclosure-summary" style="padding: 10px 14px;">
              <span>Ver detalles técnicos</span>
              <span>${chevronIcon}</span>
            </summary>
            <pre class="baloa-fix-tech-pre">${admin.escHtml(errData.technical)}</pre>
          </details>
        ` : ''}
      </div>

      <!-- FOOTER ACTIONS -->
      <div class="baloa-fix-footer" style="margin: 0 -24px -24px -24px; border-radius: 0 0 var(--radius) var(--radius);">
        <div class="baloa-fix-footer-left">
          <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-finish-fix">
            Volver a problemas
          </button>
        </div>
        <div class="baloa-fix-footer-right">
          <button type="button" class="baloa-btn-fix-primary" id="baloa-btn-retry-fix">
            Intentar nuevamente
          </button>
        </div>
      </div>
    `;
  };

  // ── CLOSE RESOLUTION WORKSPACE WITH SAFE EXIT CONFIRMATION ──
  admin.closeResolutionModal = function (force) {
    const overlay = document.getElementById('baloa-fix-overlay');
    if (!overlay) return;

    if (admin.resolutionState.isExecuting && !force) {
      // Show confirmation dialog inside panel
      const panel = document.getElementById('baloa-fix-panel');
      if (panel && !panel.querySelector('.baloa-fix-confirm-dialog')) {
        const confirmDialog = document.createElement('div');
        confirmDialog.className = 'baloa-fix-confirm-dialog';
        confirmDialog.innerHTML = `
          <div class="baloa-fix-confirm-card">
            <h4 style="margin:0; font-size:16px; font-weight:700; color:var(--text-primary);">¿Salir de la solución?</h4>
            <p style="margin:0; font-size:13px; color:var(--text-secondary); line-height:1.5;">
              La operación está en curso en el servidor. Si sales ahora, los cambios podrían completarse en segundo plano.
            </p>
            <div style="display:flex; justify-content:center; gap:10px; margin-top:8px;">
              <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-stay-fix">Continuar esperando</button>
              <button type="button" class="baloa-btn-fix-primary" style="background:var(--red);" id="baloa-btn-force-exit">Salir</button>
            </div>
          </div>
        `;
        panel.appendChild(confirmDialog);
      }
      return;
    }

    overlay.style.display = 'none';
    admin.resolutionState.isExecuting = false;

    // Restore focus
    if (admin.resolutionState.lastTriggerEl && typeof admin.resolutionState.lastTriggerEl.focus === 'function') {
      admin.resolutionState.lastTriggerEl.focus();
    }
  };

  // ── MULTI-FIX SEQUENTIAL RESOLUTION WORKSPACE ──
  admin.executeSequentialAutofixes = function (fixes, progressCallback, completionCallback) {
    // Defense-in-depth: Exclude non-autogen or sensitive checks from batch execution
    const validFixes = (fixes || []).filter(f => {
      if (!f || !f.id) return false;
      if (f.id === 'images_missing_alt' || f.id === 'images_empty_alt' || f.id === 'llms_txt_present' || f.id === 'llms_full_txt_present') {
        return false;
      }
      if (f.supports_autogen === false) {
        return false;
      }
      return true;
    });

    if (!validFixes || validFixes.length === 0) {
      if (typeof completionCallback === 'function') {
        completionCallback({ successCount: 0, totalCount: 0 });
      }
      return;
    }

    let overlay = document.getElementById('baloa-fix-overlay');
    const root = document.querySelector('.seoi-dashboard-root');
    let currentTheme = 'dark';
    try {
      currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    } catch (e) {
      currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    }
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'baloa-fix-overlay';
      overlay.className = 'baloa-fix-overlay';
      document.body.appendChild(overlay);
    }
    overlay.setAttribute('data-theme', currentTheme);

    const totalCount = validFixes.length;
    let currentIndex = 0;
    let successCount = 0;
    const checkIcon = getIcon('check-circle-2', 18);
    const closeIcon = getIcon('x', 18);

    function renderBatchFrame() {
      const pct = Math.round((currentIndex / totalCount) * 100);
      overlay.innerHTML = `
        <div class="baloa-fix-panel" style="max-width: 680px;">
          <div class="baloa-fix-header">
            <div class="baloa-fix-header-left">
              <div class="baloa-fix-icon improvement">
                ${getIcon('sparkles', 20)}
              </div>
              <div class="baloa-fix-header-titles">
                <h2 class="baloa-fix-title">Resolviendo problemas</h2>
                <div class="baloa-fix-meta">
                  <span id="baloa-batch-count-text">${currentIndex} de ${totalCount} completados</span>
                </div>
              </div>
            </div>
            <button type="button" class="baloa-fix-close" id="baloa-fix-btn-close" aria-label="Cerrar">
              ${closeIcon}
            </button>
          </div>

          <div class="baloa-fix-body">
            <div class="baloa-fix-batch-wrap">
              <div class="baloa-fix-progress-track">
                <div class="baloa-fix-progress-bar" id="baloa-batch-progress-bar" style="width: ${pct}%;"></div>
              </div>

              <div class="baloa-fix-batch-list" id="baloa-batch-item-list">
                ${validFixes.map((f, idx) => {
                  let statusCls = 'pending';
                  let statusText = '○ Pendiente';
                  if (idx < currentIndex) {
                    statusCls = 'done';
                    statusText = '✓ Solucionado';
                  } else if (idx === currentIndex) {
                    statusCls = 'current';
                    statusText = '⟳ Aplicando...';
                  }
                  return `
                    <div class="baloa-fix-batch-item ${idx < currentIndex ? 'is-done' : (idx === currentIndex ? 'is-current' : '')}" id="baloa-batch-row-${idx}">
                      <div class="baloa-fix-batch-item-left">
                        <span>${admin.escHtml(f.title || f.postTitle || f.id)}</span>
                      </div>
                      <span class="baloa-fix-batch-status ${statusCls}">
                        ${statusText}
                      </span>
                    </div>
                  `;
                }).join('')}
              </div>
            </div>
          </div>
        </div>
      `;
      overlay.style.display = 'flex';
    }

    renderBatchFrame();

    function processNext() {
      if (currentIndex >= totalCount) {
        // Complete
        const pBar = document.getElementById('baloa-batch-progress-bar');
        if (pBar) pBar.style.width = '100%';
        const countTxt = document.getElementById('baloa-batch-count-text');
        if (countTxt) countTxt.textContent = `${successCount} de ${totalCount} solucionados con éxito`;

        setTimeout(() => {
          const bodyEl = overlay.querySelector('.baloa-fix-body');
          if (bodyEl) {
            bodyEl.innerHTML = `
              <div class="baloa-fix-success-state" style="padding:20px 0;">
                <div class="baloa-fix-success-icon">
                  ${checkIcon}
                </div>
                <h3 class="baloa-fix-success-title">${successCount} problemas solucionados</h3>
                <p class="baloa-fix-success-desc">
                  ${totalCount - successCount > 0 
                    ? `${totalCount - successCount} problemas requieren información personalizada.` 
                    : 'Todos los problemas automáticos del lote han sido resueltos y verificados.'}
                </p>
                <div style="margin-top:14px;">
                  <button type="button" class="baloa-btn-fix-primary" id="baloa-btn-finish-batch">
                    Entendido
                  </button>
                </div>
              </div>
            `;
          }
          if (typeof completionCallback === 'function') {
            completionCallback({ successCount: successCount, totalCount: totalCount });
          }
        }, 600);
        return;
      }

      const fix = validFixes[currentIndex];
      if (typeof progressCallback === 'function') {
        progressCallback(currentIndex, totalCount, fix);
      }

      // Update current row state in batch list
      const currentRow = document.getElementById('baloa-batch-row-' + currentIndex);
      if (currentRow) {
        currentRow.className = 'baloa-fix-batch-item is-current';
        const st = currentRow.querySelector('.baloa-fix-batch-status');
        if (st) { st.className = 'baloa-fix-batch-status current'; st.textContent = '⟳ Aplicando...'; }
        currentRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }

      fetch(BALOA.ajax_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'baloa_structure_auditor_seo_execute_autofix',
          nonce: BALOA.nonce,
          check_id: fix.id,
          module: fix.module,
          url: fix.url,
          input_data: JSON.stringify({ autogenerate: 'true' })
        })
      })
      .then(res => res.json())
      .then(res => {
        if (res && res.success) {
          successCount++;
          if (currentRow) {
            currentRow.className = 'baloa-fix-batch-item is-done';
            const st = currentRow.querySelector('.baloa-fix-batch-status');
            if (st) { st.className = 'baloa-fix-batch-status done'; st.textContent = '✓ Solucionado'; }
          }
          admin.handleSuccessfulAutoFix(fix.id, res.data ? res.data.report_update : null);
        } else if (currentRow) {
          const st = currentRow.querySelector('.baloa-fix-batch-status');
          if (st) { st.className = 'baloa-fix-batch-status pending'; st.textContent = '⚠ Requiere revisión'; }
        }
      })
      .catch(err => {
        console.error('[BALOA] Sequential fix error for', fix.id, err);
        if (currentRow) {
          const st = currentRow.querySelector('.baloa-fix-batch-status');
          if (st) { st.className = 'baloa-fix-batch-status pending'; st.textContent = '✗ Error'; }
        }
      })
      .finally(() => {
        currentIndex++;
        const pBar = document.getElementById('baloa-batch-progress-bar');
        if (pBar) pBar.style.width = Math.round((currentIndex / totalCount) * 100) + '%';
        const countTxt = document.getElementById('baloa-batch-count-text');
        if (countTxt) countTxt.textContent = `${currentIndex} de ${totalCount} completados`;
        setTimeout(processNext, 250);
      });
    }

    processNext();
  };

  // ── REDESIGNED MANUAL FIXES MODAL ──
  admin.openWpManualFixesModal = function (item, manualProblems, afterAutomatic) {
    let overlay = document.getElementById('baloa-fix-overlay');
    const root = document.querySelector('.seoi-dashboard-root');
    let currentTheme = 'dark';
    try {
      currentTheme = localStorage.getItem('baloa_structure_auditor_seo_theme') || (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    } catch (e) {
      currentTheme = (root && root.getAttribute('data-theme')) || (window.BALOA && window.BALOA.ui_theme) || 'dark';
    }
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'baloa-fix-overlay';
      overlay.className = 'baloa-fix-overlay';
      document.body.appendChild(overlay);
    }
    overlay.setAttribute('data-theme', currentTheme);

    const closeIcon = getIcon('x', 18);
    const itemTitle = item ? (item.title || item.url) : 'Página analizada';
    const subtext = afterAutomatic 
      ? 'Se completaron las soluciones automáticas. Los siguientes problemas requieren información personalizada que solo tú puedes proporcionar:' 
      : 'Los siguientes problemas requieren información personalizada para solucionarse:';

    overlay.innerHTML = `
      <div class="baloa-fix-panel" style="max-width: 760px;">
        <div class="baloa-fix-header">
          <div class="baloa-fix-header-left">
            <div class="baloa-fix-icon warn">
              ${getIcon('alert-triangle', 20)}
            </div>
            <div class="baloa-fix-header-titles">
              <h2 class="baloa-fix-title">Necesitamos tu ayuda</h2>
              <div class="baloa-fix-meta">
                <span>${admin.escHtml(itemTitle)}</span>
              </div>
            </div>
          </div>
          <button type="button" class="baloa-fix-close" id="baloa-fix-btn-close" aria-label="Cerrar">
            ${closeIcon}
          </button>
        </div>

        <div class="baloa-fix-body">
          <p style="font-size:13px; color:var(--text-secondary); margin:0 0 14px 0; line-height:1.5;">
            ${subtext}
          </p>

          <div style="display:flex; flex-direction:column; gap:10px;">
            ${manualProblems.map(p => {
              const isCrit = p.severity === 'critical' || p.severity === 'error';
              const sevKey = isCrit ? 'crit' : 'warn';
              const sevLabel = isCrit ? 'Crítico' : 'Advertencia';

              return `
                <div style="display:flex; justify-content:space-between; align-items:center; background:var(--bg-secondary); border:1px solid var(--border); border-radius:var(--radius-sm); padding:14px 18px; gap:16px;">
                  <div style="flex:1;">
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                      <span class="baloa-fix-badge ${sevKey}">${sevLabel}</span>
                      <strong style="font-size:13px; color:var(--text-primary);">${admin.escHtml(p.title || p.id)}</strong>
                    </div>
                    <div style="font-size:12px; color:var(--text-secondary); line-height:1.4;">
                      ${admin.escHtml(p.recommendation || p.why || '')}
                    </div>
                  </div>
                  <div>
                    <button type="button" class="baloa-btn-fix-primary btn-autofix" data-id="${admin.escHtml(p.id)}" data-module="${admin.escHtml(p.module || 'general')}" data-url="${admin.escHtml(item.url)}">
                      <span>Resolver</span>
                      <span>→</span>
                    </button>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        </div>

        <div class="baloa-fix-footer" style="margin: 0 -24px -24px -24px; border-radius: 0 0 var(--radius) var(--radius);">
          <div class="baloa-fix-footer-left"></div>
          <div class="baloa-fix-footer-right">
            <button type="button" class="baloa-btn-fix-secondary" id="baloa-btn-finish-fix">
              Cerrar
            </button>
          </div>
        </div>
      </div>
    `;
    overlay.style.display = 'flex';
  };

  // ── REUSABLE STATE SYNCHRONIZATION AFTER FIX ──
  admin.handleSuccessfulAutoFix = function (id, reportUpdate) {
    // Nota y módulos que devuelve el servidor tras guardar el fix: se pintan sin volver a analizar.
    const current = admin.state.lastDashboardResult;
    if (reportUpdate && current && typeof current === 'object') {
      Object.keys(reportUpdate.modules || {}).forEach(k => {
        current[k] = Object.assign(current[k] || {}, reportUpdate.modules[k]);
      });
      if (typeof reportUpdate.global_score === 'number') {
        current.global_score = reportUpdate.global_score;
      }
    }

    const currentUrl = admin.resolutionState.url;
    if (currentUrl) {
      const isWpItem = (admin.state.wpPosts || []).concat(admin.state.wpPages || []).some(p => p.url === currentUrl);
      if (isWpItem && typeof admin.refreshWpItem === 'function') {
        admin.refreshWpItem(currentUrl);
      }
    }

    // Find row/card and animate resolution transition
    let row = null;
    document.querySelectorAll('.baloa-prob-row, .problem-card, .baloa-prob-master-item').forEach(c => {
      if (c.getAttribute('data-id') === id || c.querySelector('button[data-id="' + id + '"]')) {
        row = c;
      }
    });

    if (row) {
      const isCrit = row.classList.contains('sev-critical') || row.classList.contains('prob-card-crit');
      const actionBtn = row.querySelector('.btn-autofix, .baloa-btn-action-dominant');
      if (actionBtn) {
        actionBtn.disabled = true;
        actionBtn.innerHTML = '<span>✓ Solucionado</span>';
        actionBtn.style.background = 'var(--green)';
        actionBtn.style.boxShadow = 'none';
      }

      row.classList.add('is-resolved');

      setTimeout(() => {
        row.classList.add('is-resolving');
        setTimeout(() => {
          row.remove();
          if (typeof admin.applyProblemsFilters === 'function') {
            admin.applyProblemsFilters();
          }
          if (typeof admin.setStepperStep === 'function') {
            admin.setStepperStep(4);
          }
        }, 350);
      }, 500);

      // Marca el check como resuelto en el resultado y repinta con la misma función de conteo
      // que la carga inicial (admin.updateDashboardStatsOnly → computeDashboardStats): así los
      // contadores no se descuadran al repintar ni al recargar.
      const res = admin.state.lastDashboardResult;
      if (res && typeof res === 'object' && typeof admin.updateDashboardStatsOnly === 'function') {
        Object.keys(res).forEach(k => {
          const mod = res[k];
          if (mod && Array.isArray(mod.checks)) {
            mod.checks.forEach(c => {
              if (c && c.id === id) {
                c.severity = 'pass';
                c.passed = true;
              }
            });
          }
        });
        admin.updateDashboardStatsOnly(res);
        if (typeof admin.renderTopPriorities === 'function') {
          admin.renderTopPriorities(admin.state.globalProblems, res);
        }
        if (typeof admin.updateFilterChipCounts === 'function') {
          admin.updateFilterChipCounts();
        }
      } else {
        const fixedCheck = (admin.state.globalProblems || []).find(p => p.id === id);
        admin.state.globalProblems = (admin.state.globalProblems || []).filter(p => p.id !== id);
        if (fixedCheck) {
          fixedCheck.passed = true;
          fixedCheck.severity = 'pass';
          if (!admin.state.globalCorrectos) admin.state.globalCorrectos = [];
          admin.state.globalCorrectos.unshift(fixedCheck);
        }

        // Update KPI counters
        if (isCrit) {
          const critCount = document.getElementById('baloa-count-crit');
          if (critCount) {
            let val = parseInt(critCount.textContent) || 0;
            critCount.textContent = Math.max(0, val - 1);
          }
        } else {
          const warnCount = document.getElementById('baloa-count-warn');
          if (warnCount) {
            let val = parseInt(warnCount.textContent) || 0;
            warnCount.textContent = Math.max(0, val - 1);
          }
        }
        const passCount = document.getElementById('baloa-count-pass');
        if (passCount) {
          let passVal = parseInt(passCount.textContent) || 0;
          passCount.textContent = passVal + 1;
        }

        const minsToSubtract = isCrit ? 10 : 5;
        const timeVal = document.getElementById('baloa-time-est');
        if (timeVal) {
          let currentMins = parseInt(timeVal.textContent) || 0;
          let newMins = Math.max(0, currentMins - minsToSubtract);
          timeVal.innerHTML = newMins + ' <span>min</span>';
        }

        if (typeof admin.renderQuickWinsAndCorrectos === 'function') {
          admin.renderQuickWinsAndCorrectos(admin.state.globalProblems, admin.state.globalCorrectos);
        }
        if (typeof admin.renderTopPriorities === 'function') {
          admin.renderTopPriorities(admin.state.globalProblems, admin.state.lastDashboardResult);
        }
        if (typeof admin.updateFilterChipCounts === 'function') {
          admin.updateFilterChipCounts();
        }
      }
    } else if (reportUpdate && current && typeof admin.updateDashboardStatsOnly === 'function') {
      admin.updateDashboardStatsOnly(current);
    }
  };

  // ── REVERT AUTOFIX TO POINT OF ORIGIN ──
  admin.revertAutoFix = function (checkId, module, url, callback) {
    if (!confirm('¿Deseas revertir esta corrección y volver al estado inicial? Los cambios aplicados por Baloa serán desactivados de inmediato.')) {
      return;
    }
    const targetUrl = url || admin.resolutionState.url || (typeof BALOA !== 'undefined' ? BALOA.post_url : '') || '';

    fetch(BALOA.ajax_url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'baloa_structure_auditor_seo_revert_check_fix',
        nonce: BALOA.nonce,
        check_id: checkId,
        url: targetUrl
      })
    })
    .then(res => res.json())
    .then(res => {
      if (res && res.success) {
        // Mark problem as un-resolved in state
        const prob = (admin.state.globalProblems || []).find(p => p.id === checkId);
        if (prob) {
          prob.is_resolved = false;
        }
        admin.closeResolutionModal(true);
        if (typeof callback === 'function') {
          callback();
        } else if (typeof admin.runAnalysis === 'function' && targetUrl) {
          admin.runAnalysis(targetUrl);
        } else {
          window.location.reload();
        }
      } else {
        alert((res && res.data && res.data.message) ? res.data.message : 'No se pudo revertir la corrección.');
      }
    })
    .catch(err => {
      alert('Error de conexión al intentar revertir la corrección.');
    });
  };

  // ── GLOBAL EVENT DELEGATION FOR RESOLUTION MODAL ──
  document.addEventListener('click', (e) => {
    // 0. Revert AutoFix button
    const btnRevert = e.target.closest('.btn-revert-autofix');
    if (btnRevert) {
      e.preventDefault();
      const id = btnRevert.getAttribute('data-id') || admin.resolutionState.checkId;
      const module = btnRevert.getAttribute('data-module') || admin.resolutionState.module;
      const url = btnRevert.getAttribute('data-url') || admin.resolutionState.url;
      admin.revertAutoFix(id, module, url);
      return;
    }

    // 1. Trigger "Solucionar ahora" button
    const btnAutofix = e.target.closest('.btn-autofix, .baloa-btn-action-dominant');
    if (btnAutofix && !btnAutofix.closest('#baloa-fix-overlay') && !btnAutofix.closest('#baloa-modal-overlay') && btnAutofix.id !== 'btn-autofix-all-problems' && btnAutofix.id !== 'btn-qw-apply') {
      e.preventDefault();
      const id = btnAutofix.getAttribute('data-id');
      const module = btnAutofix.getAttribute('data-module');
      const url = btnAutofix.getAttribute('data-url');
      admin.openResolutionModal(id, module, url, btnAutofix);
      return;
    }

    // 2. Close resolution modal
    if (e.target.closest('#baloa-fix-btn-close') || e.target.closest('#baloa-btn-cancel-fix') || e.target.closest('#baloa-btn-finish-fix') || e.target.closest('#baloa-btn-finish-batch')) {
      e.preventDefault();
      admin.closeResolutionModal(false);
      return;
    }

    // 3. Confirm exit dialog buttons
    if (e.target.closest('#baloa-btn-stay-fix')) {
      const dialog = document.querySelector('.baloa-fix-confirm-dialog');
      if (dialog) dialog.remove();
      return;
    }
    if (e.target.closest('#baloa-btn-force-exit')) {
      admin.closeResolutionModal(true);
      return;
    }

    // 4. Apply solution button
    if (e.target.closest('#baloa-btn-apply-fix')) {
      e.preventDefault();
      const inputs = document.querySelectorAll('.baloa-dyn-input');
      const info = admin.resolutionState.autofixInfo || {};
      const allEmpty = inputs.length > 0 && Array.from(inputs).every(el => !el.value.trim());
      // If no inputs exist (or user left inputs empty on an autogen-capable fix), run autogen; otherwise apply user values.
      admin.executeResolution((inputs.length === 0 || allEmpty) && info.supports_autogen === true);
      return;
    }

    // 5. Generate proposal button: populate editable fields for review instead of silently committing
    if (e.target.closest('#baloa-btn-generate-fix')) {
      e.preventDefault();
      const info = admin.resolutionState.autofixInfo || {};
      const inputs = document.querySelectorAll('.baloa-dyn-input');
      if (inputs.length > 0 && info.suggested_value) {
        const firstInput = inputs[0];
        firstInput.value = typeof info.suggested_value === 'string'
          ? info.suggested_value
          : JSON.stringify(info.suggested_value, null, 2);
        firstInput.dispatchEvent(new Event('input', { bubbles: true }));
        firstInput.focus();
      } else {
        const riskBox = document.querySelector('#baloa-af-accept-risk');
        if (riskBox && !riskBox.checked) {
          riskBox.focus();
          return;
        }
        admin.executeResolution(true);
      }
      return;
    }

    // 6. Retry on error
    if (e.target.closest('#baloa-btn-retry-fix')) {
      e.preventDefault();
      admin.openResolutionModal(admin.resolutionState.checkId, admin.resolutionState.module, admin.resolutionState.url, admin.resolutionState.lastTriggerEl);
      return;
    }

    // 7. Next Problem button from Success screen
    const nextBtn = e.target.closest('#baloa-btn-next-fix');
    if (nextBtn) {
      e.preventDefault();
      const nextId = nextBtn.getAttribute('data-id');
      const nextMod = nextBtn.getAttribute('data-module');
      admin.openResolutionModal(nextId, nextMod, admin.resolutionState.url, null);
      return;
    }

    // 8. Go to summary button
    if (e.target.closest('#baloa-btn-go-summary')) {
      e.preventDefault();
      admin.closeResolutionModal(true);
      if (typeof admin.switchTab === 'function') {
        admin.switchTab('resumen');
      } else {
        const summaryTab = document.querySelector('.nav-item[data-tab="resumen"]');
        if (summaryTab) summaryTab.click();
      }
      return;
    }

    // 9. Overlay backdrop click protection
    if (e.target.id === 'baloa-fix-overlay') {
      admin.closeResolutionModal(false);
    }
  });

  // ── KEYBOARD SHORTCUTS & ACCESSIBILITY ──
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const overlay = document.getElementById('baloa-fix-overlay');
      if (overlay && overlay.style.display !== 'none') {
        admin.closeResolutionModal(false);
      }
    }
  });

  // ── DEEP-LINKING: AUTO-OPEN MODAL FROM REPORTS ──
  function checkUrlForAutoFixDeepLink() {
    try {
      const params = new URLSearchParams(window.location.search);
      const openCheck = params.get('open_autofix');
      if (openCheck) {
        const openMod = params.get('autofix_module') || 'general';
        const targetUrl = params.get('target_url') || '';
        setTimeout(() => {
          if (typeof admin.openResolutionModal === 'function') {
            admin.openResolutionModal(openCheck, openMod, targetUrl);
          }
        }, 400);
      }
    } catch (err) {
      console.warn('AutoFix deep-link check error:', err);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', checkUrlForAutoFixDeepLink);
  } else {
    checkUrlForAutoFixDeepLink();
  }
}

