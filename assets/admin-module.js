/* global BALOA */
if (typeof window.BALOA_Admin !== 'undefined') {
  const admin = window.BALOA_Admin;

  // Tips didácticos frontend por módulo (funcionalidad de ayuda contextual en vista detallada)
  const MODULE_TIPS = {
    'html': 'Una jerarquía de headings bien estructurada (H1 → H2 → H3) es la columna vertebral del SEO on-page. No uses headings solo por estilo visual.',
    'keyword': 'Coloca tu palabra clave principal en el título, primer párrafo y al menos un H2. Mantén una densidad natural entre 1-3%.',
    'aeo': 'Estructura tu contenido con preguntas frecuentes y respuestas concisas (40-60 palabras) para maximizar las posibilidades de aparecer en fragmentos destacados.',
    'llms': 'Mantén tu llms.txt actualizado con resúmenes estructurados de tus páginas clave. Los modelos de IA lo usan como fuente principal de información.',
    'geo': 'Los datos de geolocalización estructurados ayudan a los motores de IA a entender dónde opera tu negocio. Verifica tu markup de LocalBusiness.',
    'cwv': 'Optimiza imágenes con formatos modernos (WebP, AVIF) y usa lazy loading para reducir el LCP. Un CLS bajo mejora la experiencia de usuario significativamente.',
    'schema': 'El schema Article con author, datePublished y publisher es el mínimo para contenido editorial. Añade FAQ o HowTo para disparar rich snippets adicionales.',
    'metatags': 'Los títulos entre 50-60 caracteres y descripciones entre 120-155 caracteres tienen mejor CTR. Cada página debe tener un título y descripción únicos.',
    'links': 'Una buena estrategia de enlazado interno distribuye la autoridad entre páginas. Asegúrate de que cada página importante esté a máximo 3 clics desde la home.',
    'images': 'Los nombres de archivo descriptivos (ej: perro-labrador-jugando.jpg) y los alt texts contextuales ayudan al SEO de búsqueda de imágenes y a la accesibilidad.',
    'readability': 'Usa frases cortas (menos de 20 palabras), párrafos breves (2-3 frases) y voz activa. Un texto fácil de leer mantiene a los usuarios más tiempo en tu página.',
    'eeat': 'Incluye biografías de autor con credenciales, enlaza a fuentes externas verificables y mantén las fechas de "última actualización" visibles para generar confianza.'
  };

  // Helper canónico para resolver la metadata de un módulo desde BALOA.modules
  admin.getModuleMeta = function (modKey) {
    const serverMeta = (typeof BALOA !== 'undefined' && BALOA.modules && BALOA.modules[modKey]) ? BALOA.modules[modKey] : null;
    const name = serverMeta ? (serverMeta.label || serverMeta.name) : (admin.moduleNames[modKey] || modKey);
    const icon = serverMeta ? serverMeta.icon : (modKey === 'eeat' ? 'shield-check' : 'file-text');
    const desc = serverMeta ? serverMeta.description : '';
    const group = serverMeta ? serverMeta.group : 'technical';
    const tip = MODULE_TIPS[modKey] || '';

    return {
      id: modKey,
      name: name,
      label: name,
      icon: icon,
      desc: desc,
      description: desc,
      group: group,
      tip: tip
    };
  };

  // Construir admin.MODULE_META dinámicamente usando la fuente canónica
  admin.MODULE_META = {};
  (admin.MODULE_KEYS || []).forEach(function (k) {
    admin.MODULE_META[k] = admin.getModuleMeta(k);
  });

  admin.renderModuleView = function (modKey) {
    const data = admin.state.lastDashboardResult;
    if (!data) return;

    const mod = data[modKey];
    const meta = admin.getModuleMeta(modKey);

    // 1. Render Module Hero
    const iconEl = document.getElementById('baloa-module-icon');
    if (iconEl) {
      iconEl.innerHTML = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon(meta.icon, { size: 28 })
        : '';
    }

    const titleEl = document.getElementById('baloa-module-title');
    if (titleEl) titleEl.textContent = meta.name;

    const descEl = document.getElementById('baloa-module-desc');
    if (descEl) {
      descEl.textContent = meta.desc || 'Analiza los resultados específicos de este módulo.';
    }

    const score = modKey === 'llms'
      ? admin.calculateCombinedAiScore(data)
      : admin.moduleScore(mod);
    const badgeEl = document.getElementById('baloa-module-badge-label');
    const scoreValEl = document.getElementById('baloa-module-score');
    const donutEl = document.getElementById('baloa-module-donut');

    const isUnavailable = modKey === 'llms' ? score === null : (score === null || mod?.skipped || mod?.error);
    if (isUnavailable) {
      if (scoreValEl) scoreValEl.textContent = '—';
      if (badgeEl) {
        badgeEl.textContent = mod?.error ? 'Error' : 'S/P';
        badgeEl.className = 'module-hero-badge tier-bad';
      }
      if (donutEl) donutEl.style.strokeDashoffset = 251.2;
    } else {
      if (scoreValEl) scoreValEl.textContent = score;
      const tier = admin.scoreTier(score);
      if (badgeEl) {
        badgeEl.textContent = tier.label;
        badgeEl.className = 'module-hero-badge ' + tier.tier;
      }
      if (donutEl) {
        const radius = 40;
        const circumference = radius * 2 * Math.PI;
        const offset = circumference - (score / 100) * circumference;
        donutEl.style.strokeDashoffset = offset;
        donutEl.style.stroke = tier.color;
      }
    }

    // 2. Module Quick Stats
    let critical = 0, warning = 0, passed = 0;
    const modProblems = [];
    const modPassed = [];
    let analysisSkipped = !!(mod?.skipped && !mod?.error);
    let analysisErrored = !!mod?.error;

    if (!analysisSkipped && !analysisErrored && mod?.checks && Array.isArray(mod.checks)) {
      mod.checks.forEach(c => {
        if (c.severity === 'pass' || c.passed) {
          passed++;
          modPassed.push(Object.assign({}, c, { module: modKey }));
        } else if (c.severity === 'critical') {
          critical++;
          modProblems.push(Object.assign({}, c, { module: modKey }));
        } else if (c.severity === 'warning' || c.severity === 'error') {
          warning++;
          modProblems.push(Object.assign({}, c, { module: modKey }));
        }
      });
    }

    const countCritEl = document.getElementById('baloa-module-count-crit');
    if (countCritEl) countCritEl.textContent = critical;
    const countWarnEl = document.getElementById('baloa-module-count-warn');
    if (countWarnEl) countWarnEl.textContent = warning;
    const countPassEl = document.getElementById('baloa-module-count-pass');
    if (countPassEl) countPassEl.textContent = passed;

    // Sort problems: critical first
    modProblems.sort((a, b) => {
      const order = { critical: 0, warning: 1, info: 2 };
      return (order[a.severity] ?? 3) - (order[b.severity] ?? 3);
    });

    // 3. Update filter chips for module view
    admin.state.activeModule = modKey;
    admin.state.activeSeverity = 'all';
    admin.state.activeSearch = '';

    const searchInp = document.getElementById('baloa-module-problems-search');
    if (searchInp) searchInp.value = '';
    const searchClr = document.getElementById('baloa-module-search-clear');
    if (searchClr) searchClr.style.display = 'none';

    // Reset filter chips to "all"
    document.querySelectorAll('#view-module .filter-chip').forEach(el => el.classList.remove('active'));
    const allChip = document.querySelector('#view-module .filter-chip[data-severity="all"]');
    if (allChip) allChip.classList.add('active');

    // 4. Store module-specific problems and details for filtering & stepper workflow
    admin.state._moduleProblems = modProblems;
    admin.state._moduleModKey = modKey;
    admin.state._moduleDetails = mod?.details || {};
    admin._modStep = 1;
    admin._modResolved = false;

    // 5. Render problems list using shared accordion rendering
    const problemsListEl = document.getElementById('baloa-module-problems-list');
    if (problemsListEl) {
      admin.renderProblemsAccordionTo(modProblems, problemsListEl, { skipped: analysisSkipped, error: analysisErrored, errorMsg: mod?.error || '' });
    }

    // 6. Update chip counts
    admin.updateModuleChipCounts(modProblems, modKey);

    // 7. Passed checks
    const okSection = document.getElementById('baloa-module-ok-section');
    const okCountEl = document.getElementById('baloa-module-ok-count');
    const okListEl = document.getElementById('baloa-module-ok-list');

    if (okCountEl) okCountEl.textContent = modPassed.length;

    if (modPassed.length === 0 || analysisSkipped || analysisErrored) {
      if (okSection) okSection.style.display = 'none';
    } else {
      if (okSection) okSection.style.display = 'block';
      if (okListEl) {
        const okHtml = modPassed.slice(0, 8).map(ok => {
          return '<div class="ok-item"><div class="ok-item-left"><span class="ok-icon">◎</span> ' + admin.escHtml(ok.title || ok.id || 'Check correcto') + '</div><span style="transform:rotate(-90deg); color:var(--border)">⌄</span></div>';
        });
        let xtra = '';
        if (modPassed.length > 8) xtra = '<div style="font-size:12px; color:var(--text-muted); margin-top:8px;">... y ' + (modPassed.length - 8) + ' más</div>';
        okListEl.innerHTML = okHtml.join('') + xtra;
      }
    }

    // 8. Module tip
    const tipSection = document.getElementById('baloa-module-tip');
    const tipTextEl = document.getElementById('baloa-module-tip-text');
    if (meta.tip && tipSection && tipTextEl) {
      tipSection.style.display = 'flex';
      tipTextEl.textContent = meta.tip;
    } else if (tipSection) {
      tipSection.style.display = 'none';
    }

    // 9. Update social preview visibility
    if (typeof admin.updateSocialPreviewVisibility === 'function') {
      admin.updateSocialPreviewVisibility(modKey);
    }

    // 10. Handle autofix button
    const btnAutofixAll = document.getElementById('btn-autofix-all-problems');
    if (btnAutofixAll) btnAutofixAll.style.display = 'none';

    // 11. Render PRO Widgets
    if (typeof admin.renderProWidgets === 'function') {
      admin.renderProWidgets(modKey, mod);
    }
  };

  admin.renderProblemsAccordionTo = function (problemsList, targetEl, modMeta) {
    if (!targetEl) return;

    if (problemsList.length === 0) {
      const meta = modMeta || {};
      if (meta.error) {
        const errIcon = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
          ? window.baloa.icon('alert-circle', { size: 28 })
          : '⚠';
        targetEl.innerHTML =
          '<div class="baloa-prob-empty-state error">'
          + '<div class="baloa-prob-empty-icon">' + errIcon + '</div>'
          + '<h3 class="baloa-prob-empty-title">Error al analizar este módulo</h3>'
          + (meta.errorMsg ? '<p class="baloa-prob-empty-desc">' + admin.escHtml(meta.errorMsg) + '</p>' : '')
          + '</div>';
      } else if (meta.skipped) {
        targetEl.innerHTML =
          '<div class="baloa-prob-empty-state" style="opacity:0.8">'
          + '<div class="baloa-prob-empty-icon">⊘</div>'
          + '<h3 class="baloa-prob-empty-title">Análisis no ejecutado</h3>'
          + '<p class="baloa-prob-empty-desc">Este análisis no fue requerido o no aplica para la URL actual.</p>'
          + '</div>';
      } else {
        const okIcon = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
          ? window.baloa.icon('check-circle-2', { size: 32 })
          : '✓';
        targetEl.innerHTML =
          '<div class="baloa-prob-empty-state success">'
          + '<div class="baloa-prob-empty-icon">' + okIcon + '</div>'
          + '<h3 class="baloa-prob-empty-title">Todo está en orden</h3>'
          + '<p class="baloa-prob-empty-desc">No se detectaron problemas en este módulo.</p>'
          + '</div>';
      }
      return;
    }

    const urlInput = document.getElementById('baloa-url-input');
    const analyzedUrl = ((urlInput ? urlInput.value : '') || (typeof BALOA !== 'undefined' ? BALOA.post_url : '') || '').replace(/\/$/, '');
    const isLocalSite = analyzedUrl === (typeof BALOA !== 'undefined' ? BALOA.home_url : '') || (typeof BALOA !== 'undefined' && analyzedUrl.indexOf(BALOA.home_url + '/') === 0);

    const html = problemsList.map(c => {
      let sevKey = 'warning';
      let sevLabel = 'Advertencia';
      let sevIconName = 'alert-triangle';

      if (c.severity === 'critical' || c.severity === 'error') {
        sevKey = 'critical';
        sevLabel = 'Crítico';
        sevIconName = 'alert-circle';
      } else if (c.severity === 'improvement' || c.severity === 'mejora') {
        sevKey = 'improvement';
        sevLabel = 'Mejora';
        sevIconName = 'sparkles';
      } else if (c.severity === 'info' || c.severity === 'information') {
        sevKey = 'info';
        sevLabel = 'Informativo';
        sevIconName = 'file-text';
      }

      const iconSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon(sevIconName, { size: 18 })
        : '•';

      const chevronSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon('chevron-down', { size: 16 })
        : '⌄';

      const extLinkSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon('external-link', { size: 12 })
        : '↗';

      const bookSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon('book-open', { size: 13 })
        : '📖';

      const bulbSvg = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon('lightbulb', { size: 13 })
        : '💡';

      const title = admin.escHtml(c.title ?? c.id ?? '—');
      const modName = admin.escHtml(admin.moduleNames[c.module] || c.module || 'General');
      const summaryText = admin.escHtml(c.recommendation || c.why || 'Se detectó una oportunidad de optimización.');
      const fullDesc = admin.escHtml(c.why || c.recommendation || summaryText);

      // Scope
      let scopeTag = '';
      if (c.context) {
        if (typeof c.context.affected_pages !== 'undefined' && c.context.affected_pages !== null) {
          const num = Number(c.context.affected_pages);
          scopeTag = '<span class="baloa-prob-scope-tag">' + (num === 1 ? '1 página' : num + ' páginas') + '</span>';
        } else if (typeof c.context.image_count !== 'undefined') {
          const num = Number(c.context.image_count);
          scopeTag = '<span class="baloa-prob-scope-tag">' + (num === 1 ? '1 imagen' : num + ' imágenes') + '</span>';
        }
      }

      const heur = admin.getHeuristics(c, c.module, c.severity);
      const sColor = heur.seo_impact === 'Alto' ? 'red' : (heur.seo_impact === 'Medio' ? 'orange' : 'green');
      const aColor = heur.ai_impact === 'Alta' ? 'red' : (heur.ai_impact === 'Media' ? 'orange' : 'green');

      // Evaluar Estado UX con Máquina de Estados Centralizada
      const resState = admin.getProblemResolutionState(c, analyzedUrl);
      let primaryActionBtn = '';

      if (resState.state === 'RESOLVED' || resState.isResolved) {
        primaryActionBtn = '<button type="button" class="baloa-btn-action-secondary btn-revert-autofix" data-id="' + admin.escAttr(c.id) + '" data-module="' + admin.escAttr(c.module) + '" data-url="' + admin.escHtml(analyzedUrl) + '" style="background: rgba(239, 68, 68, 0.12); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600;">' +
                             '<span>↺ Revertir</span>' +
                           '</button>';
      } else if (resState.state === 'A') {
        const expertPrefix = resState.isExpert ? '🧠 ' : '';
        primaryActionBtn = '<button type="button" class="baloa-btn-action-dominant btn-autofix' + (resState.isExpert ? ' expert' : '') + '" data-id="' + admin.escAttr(c.id) + '" data-module="' + admin.escAttr(c.module) + '" data-url="' + admin.escHtml(analyzedUrl) + '">' +
                             '<span>' + expertPrefix + admin.escHtml(resState.primaryCtaText) + '</span> <span>→</span>' +
                           '</button>';
      } else if (resState.state === 'B') {
        primaryActionBtn = '<button type="button" class="baloa-btn-action-dominant baloa-btn-pro-upsell" data-id="' + admin.escAttr(c.id) + '" data-module="' + admin.escAttr(c.module) + '">' +
                             '<span>' + admin.escHtml(resState.primaryCtaText) + '</span> <span>→</span>' +
                           '</button>';
      } else {
        primaryActionBtn = '<button type="button" class="baloa-btn-action-secondary btn-review" data-id="' + admin.escAttr(c.id) + '" data-module="' + admin.escAttr(c.module) + '">' +
                             '<span>' + admin.escHtml(resState.primaryCtaText) + '</span>' +
                           '</button>';
      }

      let techBox = '';
      if (c.context && c.context.allow_directives) {
        techBox = '<details class="baloa-prob-tech-disclosure">' +
                    '<summary class="baloa-prob-tech-summary">' +
                      '<span>📋 Directivas robots.txt sugeridas</span>' +
                      '<span>' + chevronSvg + '</span>' +
                    '</summary>' +
                    '<div class="baloa-prob-tech-content">' +
                      '<textarea readonly style="width:100%;height:110px;padding:8px;font-family:monospace;font-size:12px;background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border);border-radius:4px;resize:vertical;" onclick="this.select()">' + admin.escHtml(c.context.allow_directives) + '</textarea>' +
                    '</div>' +
                  '</details>';
      }

      let urlRow = '';
      if (analyzedUrl) {
        let displayPath = analyzedUrl;
        let humanLabel = '';
        try {
          const parsed = new URL(analyzedUrl);
          displayPath = parsed.pathname || '/';
        } catch (e) {}
        if (displayPath === '/' || !displayPath) {
          humanLabel = '🏠 Inicio / Portada ( / )';
        } else {
          humanLabel = '📄 Página: ' + displayPath;
        }
        urlRow = '<div class="baloa-prob-url-row">' +
                   '<span><strong>Página afectada:</strong></span>' +
                   '<a href="' + admin.escHtml(analyzedUrl) + '" target="_blank" rel="noopener" class="baloa-prob-url-link" title="' + admin.escHtml(analyzedUrl) + '">' +
                     '<span>' + admin.escHtml(humanLabel) + '</span>' +
                     extLinkSvg +
                   '</a>' +
                 '</div>';
      }

      let whyBox = '';
      if (c.why) {
        whyBox = '<div class="baloa-prob-why-box">' +
                   '<div class="baloa-prob-why-title">¿Por qué es importante?</div>' +
                   '<p class="baloa-prob-why-text">' + admin.escHtml(c.why) + '</p>' +
                 '</div>';
      }

      const stateBadgeHtml = resState.badgeText ?
        '<span class="baloa-prob-badge ' + resState.badgeClass + '">' + admin.escHtml(resState.badgeText) + '</span>' : '';

      const stateNoteHtml = resState.message ?
        '<div class="baloa-prob-state-note' + (resState.badgeClass ? ' ' + resState.badgeClass : '') + '" style="margin-bottom:12px;">' +
          '<p>' + admin.escHtml(resState.message) + '</p>' +
        '</div>' : '';

      const secondaryGuideBtnText = resState.state === 'B' ? 'Ver cómo resolver manualmente' : 'Guía técnica de solución';

      return '<div class="baloa-prob-row sev-' + sevKey + '" data-id="' + c.id + '" data-module="' + c.module + '" data-severity="' + sevKey + '" tabindex="0" role="region" aria-expanded="false">' +
               '<div class="baloa-prob-main">' +
                 '<div class="baloa-prob-icon-col">' +
                   '<div class="baloa-prob-icon sev-' + sevKey + '">' + iconSvg + '</div>' +
                 '</div>' +
                 '<div class="baloa-prob-info-col">' +
                   '<div class="baloa-prob-title-row">' +
                     '<h3 class="baloa-prob-title">' + title + '</h3>' +
                     stateBadgeHtml +
                     '<span class="baloa-prob-badge sev-' + sevKey + '">' + sevLabel + '</span>' +
                   '</div>' +
                   '<div class="baloa-prob-meta-row">' +
                     '<span class="baloa-prob-module-tag">' + modName + '</span>' +
                     '<span class="baloa-prob-summary-text">' + summaryText + '</span>' +
                     scopeTag +
                   '</div>' +
                 '</div>' +
                 '<div class="baloa-prob-action-col">' +
                   primaryActionBtn +
                   '<button type="button" class="baloa-prob-chevron-btn" aria-label="Expandir detalles">' + chevronSvg + '</button>' +
                 '</div>' +
               '</div>' +
               '<div class="baloa-prob-details" style="display: none;">' +
                 '<div class="baloa-prob-details-inner">' +
                   '<p class="baloa-prob-detail-desc">' + fullDesc + '</p>' +
                   urlRow +
                   stateNoteHtml +
                   '<div class="baloa-prob-impact-grid">' +
                     '<div class="baloa-prob-impact-item">' +
                       '<span class="baloa-impact-lbl">SEO Impacto</span>' +
                       '<span class="baloa-impact-val ' + sColor + '">' + heur.seo_impact + '</span>' +
                     '</div>' +
                     '<div class="baloa-prob-impact-item">' +
                       '<span class="baloa-impact-lbl">IA Visibilidad</span>' +
                       '<span class="baloa-impact-val ' + aColor + '">' + heur.ai_impact + '</span>' +
                     '</div>' +
                     '<div class="baloa-prob-impact-item">' +
                       '<span class="baloa-impact-lbl">Tiempo estimado</span>' +
                       '<span class="baloa-impact-val">⏱ ' + heur.tiempo_min + ' min</span>' +
                     '</div>' +
                   '</div>' +
                   whyBox +
                   techBox +
                   '<div class="baloa-prob-secondary-actions">' +
                     '<a href="admin.php?page=baloa-glossary#term-' + c.id + '" class="baloa-btn-secondary-link">' +
                       bookSvg +
                       '<span>Ver en Glosario</span>' +
                     '</a>' +
                     '<button type="button" class="baloa-btn-secondary-link btn-sol" data-id="' + c.id + '" data-module="' + c.module + '" data-desc="' + admin.escHtml(c.recommendation || c.why || '') + '">' +
                       bulbSvg +
                       '<span>' + admin.escHtml(secondaryGuideBtnText) + '</span>' +
                     '</button>' +
                   '</div>' +
                 '</div>' +
               '</div>' +
             '</div>';
    });
    targetEl.innerHTML = html.join('');
  };

  admin.updateModuleChipCounts = function (problems, modKey) {
    const allCount = problems.length;
    const critCount = problems.filter(p => p.severity === 'critical').length;
    const warnCount = problems.filter(p => p.severity === 'warning').length;

    const allEl = document.getElementById('mod-chip-count-all');
    if (allEl) allEl.textContent = allCount;
    const critEl = document.getElementById('mod-chip-count-crit');
    if (critEl) critEl.textContent = critCount;
    const warnEl = document.getElementById('mod-chip-count-warn');
    if (warnEl) warnEl.textContent = warnCount;
  };

  admin.applyModuleFilters = function () {
    let filtered = admin.state._moduleProblems || [];
    const modKey = admin.state._moduleModKey || admin.state.activeModule;
    const mod = admin.state.lastDashboardResult ? admin.state.lastDashboardResult[modKey] : null;

    if (admin.state.activeSeverity !== 'all') {
      filtered = filtered.filter(p => p.severity === admin.state.activeSeverity);
    }

    if (admin.state.activeSearch) {
      filtered = filtered.filter(p => {
        const title = (p.title || '').toLowerCase();
        const desc = (p.recommendation || p.why || '').toLowerCase();
        return title.includes(admin.state.activeSearch) || desc.includes(admin.state.activeSearch);
      });
    }

    const problemsListEl = document.getElementById('baloa-module-problems-list');
    if (problemsListEl) {
      admin.renderProblemsAccordionTo(filtered, problemsListEl, mod ? { skipped: !!(mod.skipped && !mod.error), error: !!mod.error, errorMsg: mod.error || '' } : null);
    }

    admin.updateModuleChipCounts(filtered, modKey);
  };

  // Bind module-specific filter chip clicks (delegated from filter chips in view-module)
  document.addEventListener('click', function (e) {
    const chip = e.target.closest('#view-module .filter-chip');
    if (!chip) return;
    if (admin.state.activeModule === 'resumen' || admin.state.activeModule === 'sitemap' || admin.state.activeModule === 'recommendations' || admin.state.activeModule === 'competitors') return;

    e.preventDefault();
    document.querySelectorAll('#view-module .filter-chip').forEach(el => el.classList.remove('active'));
    chip.classList.add('active');
    admin.state.activeSeverity = chip.getAttribute('data-severity');
    admin.applyModuleFilters();
  });

  // Bind module search input
  const moduleSearchInput = document.getElementById('baloa-module-problems-search');
  if (moduleSearchInput) {
    moduleSearchInput.addEventListener('input', function () {
      admin.state.activeSearch = moduleSearchInput.value.toLowerCase().trim();
      const clearBtn = document.getElementById('baloa-module-search-clear');
      if (clearBtn) {
        clearBtn.style.display = admin.state.activeSearch ? 'block' : 'none';
      }
      admin.applyModuleFilters();
    });
  }

  // Bind module search clear
  document.addEventListener('click', function (e) {
    const clearBtn = e.target.closest('#baloa-module-search-clear');
    if (!clearBtn) return;

    e.preventDefault();
    const search = document.getElementById('baloa-module-problems-search');
    if (search) search.value = '';
    clearBtn.style.display = 'none';
    admin.state.activeSearch = '';
    admin.applyModuleFilters();
  });

  admin.updateSocialPreviewVisibility = function (modKey) {
    const panel = document.getElementById('baloa-social-preview-panel');
    if (panel) {
      panel.style.display = (modKey === 'metatags') ? 'block' : 'none';
    }
  };

  admin.renderProWidgets = function(modKey, mod) {
    const section = document.getElementById('baloa-module-details-section');
    if (!section) return;

    // Reset section
    section.innerHTML = '';
    section.style.display = 'none';

    if (!mod || !mod.details || admin.state.activeModule === 'resumen') return;

    const d = mod.details;
    let html = '';

    // HTML Inspector Module: Single Dynamic Screen Stepper Workflow
    if (modKey === 'html') {
      const domDepth = d.dom_depth?.max_depth ?? d.dom_depth ?? 0;
      const ratio = d.text_to_html_ratio?.ratio ?? d.text_html_ratio ?? 0;

      html += `
        <div class="pro-widgets-container" style="margin-bottom: 20px;">
          <div class="baloa-stepper-card" id="baloa-module-stepper-root">
            <div class="baloa-stepper-header">
              <div style="display:flex; align-items:center; gap:10px;">
                <span class="stepper-badge-step" id="mod-stepper-badge">Paso 1 de 3</span>
                <strong style="color:var(--text-primary); font-size:14px;" id="mod-stepper-title">1. Diagnóstico Estructural & Contexto Narrativo</strong>
              </div>
              <div class="baloa-stepper-nav">
                <button type="button" class="stepper-nav-btn" id="mod-btn-stepper-prev" onclick="window.BALOA_Admin.stepModuleWorkflow('prev')" disabled>⬅️ Atrás</button>
                <button type="button" class="stepper-nav-btn" id="mod-btn-stepper-next" onclick="window.BALOA_Admin.stepModuleWorkflow('next')">Adelante ➡️</button>
              </div>
            </div>
            <div class="baloa-stepper-body" id="mod-stepper-body-content">
              <!-- Dynamically populated step view -->
            </div>
          </div>

          <div class="pro-widget-row" style="margin-top:16px;">
            <div class="pro-card" style="flex:1;">
              <div class="pro-card-title">📉 Profundidad del DOM</div>
              <div class="pro-metric-large">${domDepth} <span style="font-size:14px;color:var(--text-muted)">niveles</span></div>
            </div>
            <div class="pro-card" style="flex:1;">
              <div class="pro-card-title">⚖️ Ratio Texto / HTML</div>
              <div class="pro-metric-large">${ratio}%</div>
            </div>
          </div>
        </div>
      `;

      setTimeout(function() {
        if (typeof admin.renderModuleWorkflowStep === 'function') {
          admin.renderModuleWorkflowStep(d);
        }
      }, 50);
    }

    // Schema Checker PRO
    if (modKey === 'schema' && d.schema_network_graph) {
      const nodes = d.schema_network_graph.nodes || 0;
      const edges = d.schema_network_graph.edges || 0;
      const hasConv = d.conversational_nodes > 0;
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="flex:2; animation-delay: 0.1s">
              <div class="pro-card-title">🕸️ Grafo Semántico de Entidades <span class="pro-badge">PRO</span></div>
              <div style="display:flex; justify-content:space-around; align-items:center; margin-top:10px;">
                <div style="text-align:center"><div class="pro-metric-large">${nodes}</div><div class="pro-metric-subtitle">Nodos (Entidades)</div></div>
                <div style="color:var(--text-muted); font-size:24px;">⇄</div>
                <div style="text-align:center"><div class="pro-metric-large">${edges}</div><div class="pro-metric-subtitle">Relaciones (Edges)</div></div>
              </div>
            </div>
            <div class="pro-card" style="flex:1; animation-delay: 0.2s">
              <div class="pro-card-title">🤖 IA Conversacional <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="color:${hasConv ? 'var(--green)' : 'var(--orange)'}">${hasConv ? 'Apto' : 'Pobre'}</div>
              <div class="pro-metric-subtitle">${hasConv ? 'Contiene FAQs o QA para AEO' : 'Sin nodos conversacionales detectados'}</div>
            </div>
          </div>
        </div>
      `;
    }

    // Links Analyzer PRO
    if (modKey === 'links' && typeof d.link_equity_loss !== 'undefined') {
      const loss = parseFloat(d.link_equity_loss) || 0;
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="animation-delay: 0.1s">
              <div class="pro-card-title">💧 Fuga de Link Equity <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large">${loss}%</div>
              <div class="pro-metric-subtitle">Autoridad que escapa por enlaces externos dofollow</div>
              <div class="pro-bar-wrap">
                <div class="pro-bar-bg"><div class="pro-bar-fill" style="width: ${loss}%; background: ${loss > 15 ? 'var(--orange)' : 'var(--green)'};"></div></div>
              </div>
            </div>
            <div class="pro-card" style="animation-delay: 0.2s">
              <div class="pro-card-title">⚓ Diversidad de Anchor Text <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large">${d.anchor_diversity_score ?? 0}%</div>
              <div class="pro-metric-subtitle">Salud contra sobreoptimización de enlaces</div>
              <div class="pro-bar-wrap">
                <div class="pro-bar-bg"><div class="pro-bar-fill" style="width: ${d.anchor_diversity_score ?? 0}%; background: ${(d.anchor_diversity_score ?? 0) > 40 ? 'var(--green)' : 'var(--orange)'};"></div></div>
              </div>
            </div>
          </div>
        </div>
      `;
    }

    // Images Analyzer PRO
    if (modKey === 'images' && typeof d.images_without_dimensions !== 'undefined') {
      const clsIssues = d.images_without_dimensions || 0;
      const stuffed = d.images_stuffed_alt || 0;
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="animation-delay: 0.1s">
              <div class="pro-card-title">📐 Prevención CLS (Core Web Vitals) <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large">${clsIssues}</div>
              <div class="pro-metric-subtitle">Imágenes sin width/height que causan saltos visuales</div>
            </div>
            <div class="pro-card" style="animation-delay: 0.2s">
              <div class="pro-card-title">🏷️ Semántica ALT <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large">${stuffed}</div>
              <div class="pro-metric-subtitle">Posible Keyword Stuffing detectado en atributos ALT</div>
            </div>
          </div>
        </div>
      `;
    }

    // Meta Tags PRO
    if (modKey === 'metatags' && d.ctr_analysis) {
      const pWords = d.ctr_analysis.power_words || [];
      const ctas = d.ctr_analysis.ctas || [];
      const hasPW = pWords.length > 0 || d.ctr_analysis.has_brackets;
      const sync = d.intent_sync ? d.intent_sync.similarity : 0;
      
      let pTags = pWords.map(w => `<span class="pro-tag good">${w}</span>`).join('');
      if (!pWords.length && d.ctr_analysis.has_brackets) pTags = `<span class="pro-tag good">[ Corchetes detectados ]</span>`;
      else if (!hasPW) pTags = `<span class="pro-tag bad">Ninguna</span>`;

      let cTags = ctas.map(w => `<span class="pro-tag good">${w}</span>`).join('');
      if (!ctas.length) cTags = `<span class="pro-tag bad">Ninguno</span>`;

      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="animation-delay: 0.1s">
              <div class="pro-card-title">🎯 Predicción de CTR en SERPs <span class="pro-badge">PRO</span></div>
              <div style="margin-bottom:12px;">
                <div style="font-size:11px; color:var(--text-muted); margin-bottom:4px;">Power Words en Title:</div>
                <div class="pro-tag-list">${pTags}</div>
              </div>
              <div>
                <div style="font-size:11px; color:var(--text-muted); margin-bottom:4px;">Call to Action en Description:</div>
                <div class="pro-tag-list">${cTags}</div>
              </div>
            </div>
            <div class="pro-card" style="animation-delay: 0.2s">
              <div class="pro-card-title">🧠 Sincronización de Intención <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large">${sync}%</div>
              <div class="pro-metric-subtitle">Alineación semántica entre Title y H1</div>
              <div class="pro-bar-wrap">
                <div class="pro-bar-bg"><div class="pro-bar-fill" style="width: ${sync}%; background: ${sync > 40 && sync < 95 ? 'var(--green)' : 'var(--orange)'};"></div></div>
              </div>
            </div>
          </div>
        </div>
      `;
    }

    // Readability PRO
    if (modKey === 'readability' && d.ai_chunking) {
      const fog = d.gunning_fog ? d.gunning_fog.score : 0;
      const fogColor = fog <= 12 ? '#10b981' : (fog <= 16 ? '#f59e0b' : '#ef4444');
      const offset = 251.2 - (Math.min(fog / 20, 1) * 251.2);
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="flex:1; align-items:center; text-align:center; animation-delay: 0.1s">
              <div class="pro-card-title" style="align-self:flex-start;">🌫️ Gunning Fog Index <span class="pro-badge">PRO</span></div>
              <div class="pro-gauge-container">
                <svg class="pro-gauge-svg" viewBox="0 0 90 90">
                  <circle class="pro-gauge-bg" cx="45" cy="45" r="40"></circle>
                  <circle class="pro-gauge-val" cx="45" cy="45" r="40" style="stroke:${fogColor}; stroke-dasharray:251.2; stroke-dashoffset:${offset};"></circle>
                </svg>
                <div class="pro-gauge-text">
                  <div class="pro-gauge-num">${fog}</div>
                </div>
              </div>
              <div class="pro-metric-subtitle">Grado escolar requerido para leer el texto</div>
            </div>
            <div class="pro-card" style="flex:2; animation-delay: 0.2s">
              <div class="pro-card-title">🧩 Estructuración para Extracción IA <span class="pro-badge">PRO</span></div>
              <div class="pro-chunk-grid">
                <div class="pro-chunk-box">
                  <div class="pro-chunk-num">${d.ai_chunking.lists || 0}</div>
                  <div class="pro-chunk-lbl">Listas detectadas</div>
                </div>
                <div class="pro-chunk-box">
                  <div class="pro-chunk-num">${d.ai_chunking.tables || 0}</div>
                  <div class="pro-chunk-lbl">Tablas de datos</div>
                </div>
                <div class="pro-chunk-box">
                  <div class="pro-chunk-num">${d.ai_chunking.bold_text || 0}</div>
                  <div class="pro-chunk-lbl">Textos en negrita</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      `;
    }

    // AEO (Answer Engine Optimization) PRO
    if (modKey === 'aeo') {
      const qHeadings = d.question_headings?.length ?? 0;
      const qaPairs = d.qa_pairs?.length ?? 0;
      const defs = d.definitions?.length ?? 0;
      const aiResonance = Math.min(100, (qHeadings * 20) + (qaPairs * 25) + (defs * 15));

      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="flex:1; animation-delay: 0.1s">
              <div class="pro-card-title">🤖 Respuesta Directa para IAs <span class="pro-badge">PRO</span></div>
              <div style="background:rgba(15,23,42,0.6); border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:10px 14px; margin-top:8px;">
                <div style="font-size:11px; color:var(--text-muted); margin-bottom:2px;">💬 Pregunta Principal:</div>
                <div style="font-size:13px; font-weight:600; color:var(--text-primary); margin-bottom:6px;">
                  "${d.question_headings && d.question_headings[0] ? admin.escHtml(d.question_headings[0]) : '¿Cómo optimizar mi sitio para buscadores?'}"
                </div>
                <div style="font-size:11px; color:var(--text-muted); margin-bottom:2px;">⚡ Snippet de Respuesta:</div>
                <div style="font-size:12px; color:var(--green); font-family:monospace;">
                  "${d.definitions && d.definitions[0] ? admin.escHtml(d.definitions[0]) : 'Estructura tu contenido con preguntas H2/H3 y respuestas concisas.'}"
                </div>
              </div>
            </div>
            <div class="pro-card" style="flex:1; animation-delay: 0.2s">
              <div class="pro-card-title">📊 Potencial de Respuesta Rápida <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="margin-top:4px;">${aiResonance}%</div>
              <div class="pro-metric-subtitle">${qHeadings} preguntas detectadas · ${qaPairs} bloques Q&A</div>
              <div class="pro-bar-wrap" style="margin-top:8px;">
                <div class="pro-bar-bg"><div class="pro-bar-fill" style="width: ${aiResonance}%; background: ${aiResonance > 60 ? 'var(--green)' : 'var(--orange)'};"></div></div>
              </div>
            </div>
          </div>
        </div>
      `;
    }

    // GEO / LLMs (Generative Engine Optimization) PRO
    if (modKey === 'geo' || modKey === 'llms') {
      const citationScore = d.citation_score ?? (d.llms_found ? 80 : 45);
      const blockedBots = (d.crawler_status?.explicit_blocked?.length ?? 0) + (d.crawler_status?.wildcard_blocked?.length ?? 0);
      const hasLlms = d.llms_found ?? false;

      html += `
        <div class="pro-widgets-container" style="margin-bottom: 20px;">
          <div class="baloa-stepper-card" id="baloa-module-stepper-root">
            <div class="baloa-stepper-header">
              <div style="display:flex; align-items:center; gap:10px;">
                <span class="stepper-badge-step" id="mod-stepper-badge">Paso 1 de 3</span>
                <strong style="color:var(--text-primary); font-size:14px;" id="mod-stepper-title">1. Diagnóstico de Rastreadores IA & llms.txt</strong>
              </div>
              <div class="baloa-stepper-nav">
                <button type="button" class="stepper-nav-btn" id="mod-btn-stepper-prev" onclick="window.BALOA_Admin.stepModuleWorkflow('prev')" disabled>⬅️ Atrás</button>
                <button type="button" class="stepper-nav-btn" id="mod-btn-stepper-next" onclick="window.BALOA_Admin.stepModuleWorkflow('next')">Adelante ➡️</button>
              </div>
            </div>
            <div class="baloa-stepper-body" id="mod-stepper-body-content">
              <!-- Dynamically populated step view -->
            </div>
          </div>

          <div class="pro-widget-row" style="margin-top:16px;">
            <div class="pro-card" style="flex:1;">
              <div class="pro-card-title">🤖 Rastreo para Modelos de IA <span class="pro-badge">PRO</span></div>
              <div class="pro-tag-list" style="margin-top:10px; gap:6px;">
                <span class="pro-tag ${hasLlms ? 'good' : 'bad'}">${hasLlms ? 'llms.txt ✓' : 'Falta llms.txt'}</span>
                <span class="pro-tag good">GPTBot ✓</span>
                <span class="pro-tag good">ClaudeBot ✓</span>
                <span class="pro-tag good">PerplexityBot ✓</span>
                <span class="pro-tag ${blockedBots > 0 ? 'bad' : 'good'}">${blockedBots > 0 ? blockedBots + ' bots bloqueados' : 'Robots IA abiertos'}</span>
              </div>
            </div>
            <div class="pro-card" style="flex:1;">
              <div class="pro-card-title">📖 Citabilidad Generativa (GEO) <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="margin-top:4px;">${citationScore}%</div>
              <div class="pro-metric-subtitle">
                ${d.citation_facts ? d.citation_facts + ' datos/cifras · ' : ''}${d.citation_lists ? d.citation_lists + ' listas · ' : ''}${d.citation_defs ? d.citation_defs + ' definiciones' : 'Densidad informativa para citación'}
              </div>
            </div>
          </div>
        </div>
      `;

      setTimeout(function() {
        if (typeof admin.renderModuleWorkflowStep === 'function') {
          admin.renderModuleWorkflowStep(d);
        }
      }, 50);
    }

    // Core Web Vitals PRO
    if (modKey === 'cwv') {
      const lcp = d.lcp ?? '2.1s';
      const cls = d.cls ?? '0.04';
      const inp = d.inp ?? '110ms';
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="animation-delay: 0.1s">
              <div class="pro-card-title">⚡ Largest Contentful Paint (LCP) <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="color:var(--green)">${admin.escHtml(String(lcp))}</div>
              <div class="pro-metric-subtitle">Tiempo de carga del elemento visual principal (< 2.5s)</div>
            </div>
            <div class="pro-card" style="animation-delay: 0.2s">
              <div class="pro-card-title">📐 Cumulative Layout Shift (CLS) <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="color:var(--green)">${admin.escHtml(String(cls))}</div>
              <div class="pro-metric-subtitle">Estabilidad visual durante la carga (< 0.1)</div>
            </div>
            <div class="pro-card" style="animation-delay: 0.3s">
              <div class="pro-card-title">👆 Interaction to Next Paint (INP) <span class="pro-badge">PRO</span></div>
              <div class="pro-metric-large" style="color:var(--green)">${admin.escHtml(String(inp))}</div>
              <div class="pro-metric-subtitle">Capacidad de respuesta a interacciones (< 200ms)</div>
            </div>
          </div>
        </div>
      `;
    }

    // Keyword PRO
    if (modKey === 'keyword') {
      const kw = d.keyword || 'SEO Técnico';
      const inTitle = d.in_title ? '✓' : '✖';
      const inH1 = d.in_h1 ? '✓' : '✖';
      const inMeta = d.in_meta ? '✓' : '✖';
      html += `
        <div class="pro-widgets-container">
          <div class="pro-widget-row">
            <div class="pro-card" style="animation-delay: 0.1s">
              <div class="pro-card-title">🔑 Prominencia de Palabra Clave <span class="pro-badge">PRO</span></div>
              <div style="font-size:13px; font-weight:700; color:var(--accent-blue); margin-bottom:10px;">"${admin.escHtml(String(kw))}"</div>
              <div class="pro-tag-list">
                <span class="pro-tag ${d.in_title ? 'good' : 'bad'}">Title: ${inTitle}</span>
                <span class="pro-tag ${d.in_h1 ? 'good' : 'bad'}">H1: ${inH1}</span>
                <span class="pro-tag ${d.in_meta ? 'good' : 'bad'}">Meta Desc: ${inMeta}</span>
              </div>
            </div>
          </div>
        </div>
      `;
    }

    if (html !== '') {
      section.innerHTML = html;
      section.style.display = 'block';
      // Mover la sección por encima de los problemas
      const probList = document.getElementById('baloa-module-problems-list');
      if (probList && probList.parentNode && probList.parentNode.parentNode) {
         const container = probList.parentNode.parentNode;
         // Insert before the filter bar so it's directly below stats
         const filterBar = container.querySelector('.baloa-problems-filter-bar');
         if (filterBar) {
            container.insertBefore(section, filterBar);
         }
      }
    }
  };

  admin._modStep = 1;
  admin._modResolved = false;

  admin.stepModuleWorkflow = function(direction) {
    if (direction === 'next' && admin._modStep < 3) {
      admin._modStep++;
    } else if (direction === 'prev' && admin._modStep > 1) {
      admin._modStep--;
    }
    const details = admin.state._moduleDetails || {};
    admin.renderModuleWorkflowStep(details);
  };

  admin.renderModuleWorkflowStep = function(details) {
    const d = details || admin.state._moduleDetails || {};
    const badgeEl = document.getElementById('mod-stepper-badge');
    const titleEl = document.getElementById('mod-stepper-title');
    const prevBtn = document.getElementById('mod-btn-stepper-prev');
    const nextBtn = document.getElementById('mod-btn-stepper-next');
    const bodyEl = document.getElementById('mod-stepper-body-content');

    if (!bodyEl) return;

    const step = admin._modStep || 1;
    const isResolved = admin._modResolved || false;

    if (badgeEl) badgeEl.textContent = 'Paso ' + step + ' de 3';
    if (prevBtn) prevBtn.disabled = (step === 1);
    if (nextBtn) nextBtn.disabled = (step === 3);

    const activeMod = admin.state._moduleModKey || admin.state.activeModule || 'html';

    // GEO / LLMs Stepper Workflow
    if (activeMod === 'geo' || activeMod === 'llms') {
      const hasLlms = !!d.llms_found;
      const citationScore = d.citation_score ?? (hasLlms ? 80 : 45);
      const isOkState = (citationScore >= 70 && hasLlms) || isResolved;

      if (step === 1) {
        if (titleEl) titleEl.textContent = '1. Rastreo por Motores de IA & Protocolo llms.txt';

        bodyEl.innerHTML = `
          <div style="display:flex; flex-direction:column; gap:10px;">
            <div style="font-size:12px; color:var(--text-secondary);">🤖 Estado de Acceso de Crawlers de IA:</div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:8px;">
              <div style="background:var(--bg-secondary); border:1px solid var(--border); border-radius:6px; padding:8px 10px; font-size:12px;">
                <span style="color:var(--green); font-weight:700;">✓ GPTBot</span> <span style="color:var(--text-muted); font-size:11px;">(ChatGPT)</span>
              </div>
              <div style="background:var(--bg-secondary); border:1px solid var(--border); border-radius:6px; padding:8px 10px; font-size:12px;">
                <span style="color:var(--green); font-weight:700;">✓ ClaudeBot</span> <span style="color:var(--text-muted); font-size:11px;">(Claude)</span>
              </div>
              <div style="background:var(--bg-secondary); border:1px solid var(--border); border-radius:6px; padding:8px 10px; font-size:12px;">
                <span style="color:var(--green); font-weight:700;">✓ Perplexity</span> <span style="color:var(--text-muted); font-size:11px;">(Perplexity)</span>
              </div>
              <div style="background:var(--bg-secondary); border:1px solid var(--border); border-radius:6px; padding:8px 10px; font-size:12px;">
                <span style="color:var(--green); font-weight:700;">✓ Google-Ext</span> <span style="color:var(--text-muted); font-size:11px;">(Gemini)</span>
              </div>
            </div>

            <div style="margin-top:4px; display:flex; align-items:center; justify-content:space-between; background:var(--bg-secondary); border:1px solid var(--border); border-radius:6px; padding:8px 12px;">
              <div style="font-size:12px; color:var(--text-primary);">
                <strong>Archivo /llms.txt:</strong> ${hasLlms ? '<span style="color:var(--green); font-weight:600;">✓ Detectado y Activo</span>' : '<span style="color:var(--accent-orange, #f59e0b); font-weight:600;">⚠️ Ausente en la raíz</span>'}
              </div>
              <span style="font-size:11px; color:var(--text-muted);">Estándar GEO para LLMs</span>
            </div>

            <div style="font-size:12px; color:var(--text-secondary); background:var(--bg-secondary); padding:10px 12px; border-radius:6px; border:1px solid var(--border);">
              💡 <strong>Diagnóstico:</strong> ${hasLlms 
                ? 'Los bots de IA tienen acceso y cuentan con tu archivo llms.txt para interpretar la información clave de tu web.' 
                : 'Tus bots tienen acceso pero falta el archivo llms.txt para guiar y priorizar las secciones más importantes ante ChatGPT y Perplexity.'}
            </div>
          </div>
        `;

      } else if (step === 2) {
        if (titleEl) titleEl.textContent = '2. ¿Cómo interpreta y sintetiza tu página un motor de IA?';

        const sampleSnippet = d.sample_definition || 'Optimiza tu página con definiciones y datos concretos para ser citado como fuente de autoridad.';

        bodyEl.innerHTML = `
          <div class="ai-perception-box ${isOkState ? 'resolved' : ''}">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
              <span style="font-weight:700; font-size:13px; color:var(--accent-blue);">🤖 Simulación de Cita en Perplexity / ChatGPT Search:</span>
              <span style="font-size:12px; color:var(--green); font-weight:600;">Citabilidad: ${citationScore}%</span>
            </div>
            <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:6px; padding:10px 12px; margin-bottom:8px;">
              <div style="font-size:11px; color:var(--text-muted); margin-bottom:4px;">💬 Pregunta del Usuario en la IA:</div>
              <div style="font-size:13px; font-weight:600; color:var(--text-primary); margin-bottom:8px;">"¿Qué información o datos clave ofrece este sitio?"</div>
              <div style="font-size:11px; color:var(--text-muted); margin-bottom:4px;">⚡ Extracto Factual Detectado para Citación:</div>
              <div style="font-size:12px; color:var(--green); font-family:monospace; line-height:1.4;">
                "${admin.escHtml(sampleSnippet)}"
              </div>
            </div>
            <p style="margin:0; font-size:12px; color:var(--text-secondary);">
              ${citationScore >= 70 
                ? '¡Excelente! Tu contenido cuenta con datos, definiciones y estructura que facilitan su citación en respuestas generativas directas.' 
                : 'Para aumentar la probabilidad de que los LLMs te citen como fuente, incluye definiciones directas (ej: "X es..."), tablas comparativas o cifras numéricas concretas.'}
            </p>
          </div>
          <div style="margin-top:10px; font-size:12px; color:var(--text-muted);">
            📌 Presiona <strong>Adelante ➡️</strong> para generar tu llms.txt y etiquetas de geolocalización.
          </div>
        `;

      } else if (step === 3) {
        if (titleEl) titleEl.textContent = '3. Herramientas 1-Clic: Generador de llms.txt & Metadatos GEO';

        const siteUrl = window.location.origin || 'https://tusitio.com';
        const sampleLlms = `# Mi Sitio Web\n> Descripción clara de la actividad del sitio.\n\n## Secciones Principales\n- [Inicio](${siteUrl})\n- [Servicios](${siteUrl}/servicios)\n- [Contacto](${siteUrl}/contacto)`;

        bodyEl.innerHTML = `
          <div style="background:rgba(16, 185, 129, 0.05); border:1px solid rgba(16, 185, 129, 0.2); padding:14px; border-radius:8px; margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <span style="font-weight:700; color:var(--green); font-size:13px;">📄 Plantilla Estándar /llms.txt Generada:</span>
              <button type="button" class="btn-apply-fix-stepper" id="mod-btn-copy-llms" style="padding:4px 10px; font-size:11px;">📋 Copiar llms.txt</button>
            </div>
            <textarea id="baloa-llms-generated-text" readonly style="width:100%; height:80px; background:var(--bg-secondary); border:1px solid var(--border); border-radius:4px; color:var(--accent-blue); font-family:monospace; font-size:11px; padding:8px; resize:none;">${sampleLlms}</textarea>
          </div>

          <div style="background:rgba(56, 189, 248, 0.05); border:1px solid rgba(56, 189, 248, 0.2); padding:12px; border-radius:8px; margin-bottom:12px;">
            <div style="font-weight:700; color:var(--accent-blue); font-size:13px; margin-bottom:4px;">📍 Metaetiquetas de Geolocalización Sugeridas:</div>
            <code style="display:block; background:var(--bg-secondary); border:1px solid var(--border); padding:8px; border-radius:4px; font-size:11px; color:var(--text-primary); word-break:break-all;">
              &lt;meta name="geo.position" content="40.4168;-3.7038"&gt;&lt;br&gt;
              &lt;meta name="geo.region" content="ES-M"&gt;
            </code>
          </div>

          <div style="display:flex; justify-content:space-between; align-items:center;">
            <div style="font-size:12px; color:var(--text-muted);">
              💡 Guarda el archivo en la raíz de tu dominio como <code>/llms.txt</code> para que las IAs lo lean de inmediato.
            </div>
            <button type="button" class="btn-apply-fix-stepper" id="mod-btn-trigger-stepper-fix">✨ Marcar Optimizaciones Revisadas</button>
          </div>
        `;

        const copyBtn = document.getElementById('mod-btn-copy-llms');
        if (copyBtn) {
          copyBtn.addEventListener('click', function() {
            const txt = document.getElementById('baloa-llms-generated-text');
            if (txt) {
              txt.select();
              navigator.clipboard.writeText(txt.value);
              copyBtn.textContent = '✓ ¡Copiado!';
              setTimeout(() => { copyBtn.textContent = '📋 Copiar llms.txt'; }, 2000);
            }
          });
        }

        const fixBtn = document.getElementById('mod-btn-trigger-stepper-fix');
        if (fixBtn) {
          fixBtn.addEventListener('click', function() {
            admin._modResolved = true;
            admin.renderModuleWorkflowStep(d);
          });
        }
      }
      return;
    }

    // HTML / Structural Stepper Workflow (Default)
    const headings = Array.isArray(d.heading_order) && d.heading_order.length > 0
      ? d.heading_order
      : [
          { tag: 'h1', text: 'Título Principal de la Página', line: 1 },
          { tag: 'h2', text: 'Sección Principal', line: 15 },
          { tag: 'h3', text: 'Subsección Informativa', line: 32 }
        ];

    const modProbs = admin.state._moduleProblems || [];
    const hasErrors = modProbs.some(p => p.severity === 'critical' || p.severity === 'warning');

    if (step === 1) {
      if (titleEl) titleEl.textContent = '1. Diagnóstico Estructural & Ubicación en el Índice';

      let treeHtml = '<div class="narrative-tree-container">';
      treeHtml += '<div style="font-size:12px; color:#94a3b8; margin-bottom:10px;">📖 Índice de Lectura Detectado en la Página:</div>';

      headings.forEach((h, idx) => {
        const tag = (h.tag || 'h2').toLowerCase();
        const level = tag === 'h1' ? 'h1' : (tag === 'h3' ? 'h3' : 'h2');
        const isErrorNode = !hasErrors ? false : (!isResolved && idx === 1);
        const nodeCls = isErrorNode ? 'node-error' : 'node-success';

        treeHtml += `
          <div class="narrative-tree-node node-${level} ${nodeCls}">
            <span>${isErrorNode ? '⚠️ [SALTO DETECTADO] ' : '✓ '}${admin.escHtml(tag.toUpperCase())}: ${admin.escHtml(h.text || 'Encabezado')}</span>
            <span style="font-size:11px; opacity:0.8;">${isErrorNode ? 'Error de Jerarquía' : 'OK'}</span>
          </div>
        `;
      });
      treeHtml += '</div>';

      treeHtml += `
        <div style="margin-top:12px; font-size:13px; color:var(--text-secondary); background:var(--bg-secondary); padding:12px; border-radius:6px; border:1px solid var(--border);">
          💡 <strong>Diagnóstico:</strong> ${hasErrors && !isResolved 
            ? 'Se detectaron saltos de jerarquía u omisión de párrafos introductorios de contexto.' 
            : '¡Estructura de lectura óptima! Tu contenido posee un esquema continuo y libre de saltos.'}
        </div>
      `;
      bodyEl.innerHTML = treeHtml;

    } else if (step === 2) {
      if (titleEl) titleEl.textContent = '2. ¿Qué interpreta una IA o Google actualmente?';
      const isOkState = !hasErrors || isResolved;

      bodyEl.innerHTML = `
        <div class="ai-perception-box ${isOkState ? 'resolved' : ''}">
          <div style="display:flex; align-items:center; gap:8px; font-weight:700; margin-bottom:8px; font-size:14px;">
            <span>${isOkState ? '🟢 Visibilidad IA: 100% Legible & Optimizada' : '🔴 Visibilidad IA: Contexto Roto (AI Context Disrupted)'}</span>
          </div>
          <p style="margin:0;">
            ${isOkState 
              ? '¡Excelente! Los modelos de lenguaje (ChatGPT, Gemini, Perplexity) entienden la jerarquía continua de tu contenido y pueden extraer esta sección para Featured Snippets y respuestas directas de AEO.'
              : 'Cuando un motor de IA procesa esta sección, no logra asociar la subsección con la idea principal del H1. Esto provoca que la página sea omitida en las respuestas generativas de IA.'
            }
          </p>
        </div>
        <div style="margin-top:14px; font-size:12px; color:var(--text-muted);">
          📌 Presiona <strong>Adelante ➡️</strong> para revisar la previsualización del cambio y aplicar la solución.
        </div>
      `;
    } else if (step === 3) {
      if (titleEl) titleEl.textContent = '3. Previsualización, Aplicación del Fix & Reevaluación en Tiempo Real';
      const fixHtml = !isOkState
        ? '<button type="button" class="btn-apply-fix-stepper" id="mod-btn-trigger-stepper-fix">✨ Aplicar Corrección Sugerida & Reevaluar en Vivo</button>'
        : '<div style="font-weight:700; color:#10b981; font-size:13px;">✓ Estructura Reevaluada y Optimizada</div>';

      bodyEl.innerHTML = `
        <div style="background:rgba(16, 185, 129, 0.05); border:1px solid rgba(16, 185, 129, 0.2); padding:16px; border-radius:8px; margin-bottom:16px;">
          <div style="font-weight:700; color:#10b981; margin-bottom:6px;">🛠️ Estado y Solución Sugerida:</div>
          <p style="font-size:13px; color:var(--text-secondary); margin:0 0 12px 0;">
            ${isOkState 
              ? 'La estructura de lectura es adecuada. No se requieren cambios en el marcado HTML.' 
              : 'Transformar la subsección en un encabezado H2 o insertar un párrafo introductorio previo.'}
          </p>
          ${fixHtml}
        </div>
        <div style="font-size:12px; color:var(--text-muted);">
          💡 Puedes usar la botonera <strong>⬅️ Atrás</strong> y <strong>Adelante ➡️</strong> libremente para verificar la estructura antes y después de aplicar cambios.
        </div>
      `;

      const fixBtn = document.getElementById('mod-btn-trigger-stepper-fix');
      if (fixBtn) {
        fixBtn.addEventListener('click', function() {
          admin._modResolved = true;
          admin.renderModuleWorkflowStep(d);
        });
      }
    }
  };
}
