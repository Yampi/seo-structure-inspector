/* global BALOA */
if (typeof window.BALOA_Admin !== 'undefined') {
  const admin = window.BALOA_Admin;
  let kpiCardsOriginalHtml = {};

  admin.updateDonut = function (score) {
    const tier   = admin.scoreTier(score);
    const offset = admin.DONUT_CIRC - ( Math.max(0, Math.min(100, score)) / 100 ) * admin.DONUT_CIRC;
    const donutFill = document.querySelector('.donut-fill');
    if (donutFill) {
      donutFill.style.strokeDasharray = admin.DONUT_CIRC;
      donutFill.style.strokeDashoffset = offset;
      donutFill.style.stroke = tier.color;
    }
    const status = document.getElementById('baloa-global-status');
    if (status) {
      status.textContent = tier.label;
      status.className = 'donut-status ' + tier.tier;
      status.style.color = tier.color;
    }
  };

  admin.updateRadar = function (data) {
    const cx = 100;
    const cy = 100;
    const pts = admin.RADAR_AXES.map(function (axis) {
      const mod   = data[axis.key];
      const score = admin.moduleScore(mod);
      const t     = score === null ? 0 : Math.max(0, Math.min(100, score)) / 100;
      const x     = cx + (axis.x - cx) * t;
      const y     = cy + (axis.y - cy) * t;
      return x.toFixed(1) + ',' + y.toFixed(1);
    });
    const poly = document.getElementById('baloa-radar-data');
    if (poly) {
      const avg = admin.scoreTier(data.global_score ?? 0);
      poly.setAttribute('points', pts.join(' '));
      poly.style.stroke = avg.color;
      poly.style.fill = admin.hexToRgba(avg.color, 0.15);
    }
  };

  admin.calculateCombinedAiScore = function (data) {
    if (!data) return null;
    const llmsScore = admin.moduleScore(data.llms);
    const geoScore = admin.moduleScore(data.geo);
    const aeoScore = admin.moduleScore(data.aeo);

    let sum = 0;
    let weight = 0;

    if ( llmsScore !== null ) {
      sum += llmsScore * 0.25;
      weight += 0.25;
    }
    if ( geoScore !== null ) {
      sum += geoScore * 0.25;
      weight += 0.25;
    }
    if ( aeoScore !== null ) {
      sum += aeoScore * 0.50;
      weight += 0.50;
    }

    if ( weight > 0 ) {
      return Math.round( sum / weight );
    }
    return null;
  };

  admin.updateSidebarBadges = function (data) {
    document.querySelectorAll('[data-score-for]').forEach(function (el) {
      const key = el.getAttribute('data-score-for');
      let score = null;
      if ( key === 'llms' ) {
        score = admin.calculateCombinedAiScore(data);
      } else {
        const mod = data[key];
        score = admin.moduleScore(mod);
      }
      
      if ( score === null ) {
        if ( key === 'eeat' ) {
          el.textContent = 'N/A';
          el.className = 'score-badge badge-orange';
          el.setAttribute('title', 'Analizando senales E-E-A-T (Experience, Expertise, Authoritativeness, Trustworthiness)');
        } else {
          el.textContent = '—';
          el.className = 'score-badge badge-orange';
          el.removeAttribute('title');
        }
        return;
      }
      el.textContent = score;
      el.className = 'score-badge ' + admin.badgeClass(score);
      el.removeAttribute('title');
    });
  };
 
  admin.updateAiCard = function (data) {
    const aiScore = admin.calculateCombinedAiScore(data);
    const tier    = admin.scoreTier(aiScore ?? 0);
    const aiScoreEl = document.getElementById('baloa-ai-card-score');
    if (aiScoreEl) aiScoreEl.textContent = aiScore === null ? '—' : aiScore;
    const aiLabelEl = document.getElementById('baloa-ai-label');
    if (aiLabelEl) {
      aiLabelEl.textContent = aiScore === null ? '' : tier.label;
      aiLabelEl.className = 'ai-score-label ' + tier.tier;
    }
    const aiDescEl = document.getElementById('baloa-ai-desc');
    if (aiDescEl) {
      if ( aiScore !== null && aiScore < 40 ) {
        aiDescEl.textContent = 'La visibilidad para IA es baja. Revisa llms.txt, estructura de respuestas y políticas en robots.txt.';
      } else if ( aiScore !== null && aiScore < 60 ) {
        aiDescEl.textContent = 'Hay margen de mejora en GEO y señales para crawlers de IA.';
      } else {
        aiDescEl.textContent = 'Tu contenido tiene buena visibilidad para sistemas de IA, pero puedes seguir optimizando.';
      }
    }

    // Sub-score bars (aeo=50%, llms=25%, geo=25%)
    var subs = [
      { key: 'aeo',  bar: 'baloa-ai-bar-aeo',  val: 'baloa-ai-val-aeo' },
      { key: 'llms', bar: 'baloa-ai-bar-llms', val: 'baloa-ai-val-llms' },
      { key: 'geo',  bar: 'baloa-ai-bar-geo',  val: 'baloa-ai-val-geo' }
    ];
    subs.forEach(function (s) {
      var score = admin.moduleScore(data[s.key]);
      var barEl = document.getElementById(s.bar);
      var valEl = document.getElementById(s.val);
      if (score !== null && score !== undefined) {
        if (valEl) valEl.textContent = score;
        if (barEl) barEl.style.width = Math.max(0, Math.min(100, score)) + '%';
      } else {
        if (valEl) valEl.textContent = '—';
        if (barEl) barEl.style.width = '0%';
      }
    });

    // Contextual tip
    var tipBox = document.getElementById('baloa-ai-tip-box');
    var tipText = document.getElementById('baloa-ai-tip-text');
    if (tipText) {
      if (aiScore === null) {
        tipText.textContent = 'Ejecuta un análisis para recibir un tip personalizado según tu puntuación.';
      } else if (aiScore < 40) {
        tipText.textContent = 'Prioriza crear o mejorar tu archivo llms.txt con resúmenes estructurados. Asegúrate de que tus páginas clave tengan datos semánticos bien definidos y revisa que robots.txt no bloquee crawlers de IA.';
      } else if (aiScore < 60) {
        tipText.textContent = 'Refuerza las señales de autoría y entidad (EEAT) en tu contenido. Incluye citas, fuentes verificables y estructura de preguntas frecuentes para mejorar la visibilidad en motores de respuesta.';
      } else if (aiScore < 80) {
        tipText.textContent = 'Optimiza el formato de tu contenido para fragmentos destacados: listas numeradas, tablas comparativas y respuestas concisas. Esto mejora tu posicionamiento en asistentes de IA.';
      } else {
        tipText.textContent = 'Excelente visibilidad IA. Para mantenerla, actualiza periódicamente tus contenidos clave, monitorea cambios en los algoritmos de los principales asistentes y expande tu cobertura semántica con nuevos términos relacionados.';
      }
    }
  };

  admin.updateRecommendation = function (problems) {
    const recTitle = document.getElementById('baloa-rec-title');
    const recDesc = document.getElementById('baloa-rec-desc');
    const recBtn = document.getElementById('baloa-rec-btn');

    if ( ! problems.length ) {
      if (recTitle) recTitle.textContent = 'Sin problemas críticos';
      if (recDesc) recDesc.textContent = 'Mantén el monitoreo periódico y revisa advertencias menores.';
      if (recBtn) recBtn.disabled = true;
      return;
    }
    const top = problems[0];
    if (recTitle) recTitle.textContent = top.title || top.id || 'Mejora detectada';
    if (recDesc) recDesc.innerHTML = admin.escHtml(top.recommendation || top.why || 'Revisa este punto en el módulo ' + (top.module || '') + '.');
    if (recBtn) recBtn.disabled = false;
  };

  admin.cacheKpiCardsHtml = function () {
    if (Object.keys(kpiCardsOriginalHtml).length > 0) return;
    
    document.querySelectorAll('.dash-kpis .kpi-card').forEach(function(card, index) {
      const cardId = card.getAttribute('id') || 'kpi-card-index-' + index;
      kpiCardsOriginalHtml[cardId] = card.innerHTML;
    });
  };

  admin.restoreKpiCardsHtml = function () {
    const wrap = document.querySelector('.baloa-dashboard-main') || document.querySelector('.wrap');
    if (wrap) wrap.classList.remove('is-analyzing');

    if (Object.keys(kpiCardsOriginalHtml).length === 0) return;
    
    document.querySelectorAll('.dash-kpis .kpi-card').forEach(function(card, index) {
      const cardId = card.getAttribute('id') || 'kpi-card-index-' + index;
      if (kpiCardsOriginalHtml[cardId]) {
        card.innerHTML = kpiCardsOriginalHtml[cardId];
      }
    });
  };

  admin.showMainUIAnalysisLoading = function () {
    const wrap = document.querySelector('.baloa-dashboard-main') || document.querySelector('.wrap');
    if (wrap) wrap.classList.add('is-analyzing');

    admin.cacheKpiCardsHtml();

    document.querySelectorAll('.dash-kpis .kpi-card').forEach(function(card, index) {
      const cardId = card.getAttribute('id') || 'kpi-card-index-' + index;

      if (cardId.indexOf('kpi-card-index-0') !== -1) {
        card.innerHTML =
          '<div class="kpi-title">SEO Score</div>' +
          '<div class="baloa-skeleton baloa-skeleton-circle" style="margin-top: 12px;"></div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 70px; margin: 16px auto 0; height: 14px;"></div>';
      } else if (cardId.indexOf('kpi-card-index-1') !== -1) {
        card.innerHTML =
          '<div class="kpi-title">Legibilidad</div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 50px; height: 32px; margin: 26px auto 26px;"></div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 70px; margin: 0 auto; height: 14px;"></div>';
      } else if (cardId.indexOf('kpi-card-index-2') !== -1) {
        card.innerHTML =
          '<div class="kpi-title">IA / Visibilidad</div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 50px; height: 32px; margin: 26px auto 26px;"></div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 70px; margin: 0 auto; height: 14px;"></div>';
      } else if (cardId.indexOf('kpi-card-index-3') !== -1) {
        card.innerHTML =
          '<div class="kpi-title" style="margin-bottom:0">Problemas encontrados</div>' +
          '<div style="display:flex; flex-direction:column; gap:16px; margin-top:20px; width:100%;">' +
            '<div style="display:flex; align-items:center; gap:8px;">' +
              '<div class="baloa-skeleton" style="width:16px; height:16px; border-radius:50%; flex-shrink: 0;"></div>' +
              '<div class="baloa-skeleton baloa-skeleton-text" style="width:70%; height:12px; margin:0;"></div>' +
            '</div>' +
            '<div style="display:flex; align-items:center; gap:8px;">' +
              '<div class="baloa-skeleton" style="width:16px; height:16px; border-radius:50%; flex-shrink: 0;"></div>' +
              '<div class="baloa-skeleton baloa-skeleton-text" style="width:60%; height:12px; margin:0;"></div>' +
            '</div>' +
            '<div style="display:flex; align-items:center; gap:8px;">' +
              '<div class="baloa-skeleton" style="width:16px; height:16px; border-radius:50%; flex-shrink: 0;"></div>' +
              '<div class="baloa-skeleton baloa-skeleton-text" style="width:50%; height:12px; margin:0;"></div>' +
            '</div>' +
          '</div>';
      } else if (cardId === 'baloa-time-kpi-card' || cardId === 'baloa-wp-kpi-card') {
        card.innerHTML =
          '<div class="baloa-skeleton" style="width: 32px; height: 32px; border-radius: 50%; margin: 8px auto 12px;"></div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 80px; height: 28px; margin: 0 auto 12px;"></div>' +
          '<div class="baloa-skeleton baloa-skeleton-text" style="width: 100px; height: 12px; margin: 0 auto 8px;"></div>';
      }
    });

    let skeletonListHtml = '';
    for (let i = 0; i < 4; i++) {
      skeletonListHtml += 
        '<div class="baloa-prob-row" style="opacity: 0.85; padding: 14px 18px; display: flex; align-items: center; gap: 16px;">' +
          '<div class="baloa-skeleton" style="width: 36px; height: 36px; border-radius: 8px; flex-shrink: 0;"></div>' +
          '<div style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px;">' +
            '<div class="baloa-skeleton baloa-skeleton-title" style="width: 40%; height: 16px; margin: 0;"></div>' +
            '<div class="baloa-skeleton baloa-skeleton-text" style="width: 75%; height: 12px; margin: 0;"></div>' +
          '</div>' +
          '<div class="baloa-skeleton" style="width: 110px; height: 32px; border-radius: 6px; flex-shrink: 0;"></div>' +
        '</div>';
    }
    const probList = document.getElementById('baloa-problems-list');
    if (probList) probList.innerHTML = skeletonListHtml;
  };

  admin.showDashboardError = function (msg) {
    admin.restoreKpiCardsHtml();
    const probList = document.getElementById('baloa-problems-list');
    if (probList) {
      const errIcon = (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function')
        ? window.baloa.icon('alert-circle', { size: 32 })
        : '⚠';
      probList.innerHTML =
        '<div class="baloa-prob-empty-state error">' +
          '<div class="baloa-prob-empty-icon">' + errIcon + '</div>' +
          '<h3 class="baloa-prob-empty-title">No pudimos cargar los problemas</h3>' +
          '<p class="baloa-prob-empty-desc">Ocurrió un inconveniente al analizar la página. Por favor verifica que la URL sea accesible e inténtalo nuevamente.</p>' +
          '<button type="button" class="btn btn-primary" onclick="document.getElementById(\'baloa-analyze-btn-dash\')?.click()" style="margin-top: 8px;">' +
            '<span>Reintentar</span>' +
          '</button>' +
        '</div>';
    }
    const lastText = document.getElementById('baloa-last-analyzed');
    if (lastText) lastText.textContent = 'Error en el análisis';
  };

  admin.adaptApiResponse = function (d) {
    if ( ! d ) return d;
    admin.MODULE_KEYS.forEach(k => {
      if ( d[k] && Array.isArray(d[k].checks) ) {
        d[k].checks.forEach(c => {
          if ( c.severity === 'error' ) {
            c.severity = 'critical';
          }
          if ( c.severity === 'pass' ) {
            c.passed = true;
          }
        });
      }
    });
    return d;
  };

  /**
   * Cuenta los checks de un resultado. Única fuente de verdad para todos los
   * contadores del resumen (carga inicial, recarga y resultados diferidos).
   */
  admin.computeDashboardStats = function (d) {
    let total = 0, critical = 0, warning = 0, good = 0, skipped = 0;
    const problems = [];
    const correctos = [];

    (admin.MODULE_KEYS || []).forEach(modKey => {
      const mod = d ? d[modKey] : null;
      if ( ! mod ) return;
      if ( mod.skipped || mod.error ) {
        skipped++;
        return;
      }
      if ( ! Array.isArray(mod.checks) ) return;
      mod.checks.forEach(c => {
        total++;
        if ( c.severity === 'pass' || c.passed ) {
          good++;
          correctos.push(Object.assign({}, c, { module: modKey }));
        } else {
          if ( c.severity === 'critical' || c.severity === 'error' ) critical++;
          else if ( c.severity === 'warning' ) warning++;
          problems.push(Object.assign({}, c, { module: modKey }));
        }
      });
    });

    problems.sort((a, b) => {
      const tierWeight = { high: 3, medium: 2, low: 1 };
      const pA = tierWeight[a.priority_tier] || (a.severity === 'critical' || a.severity === 'error' ? 3 : (a.severity === 'warning' ? 2 : 1));
      const pB = tierWeight[b.priority_tier] || (b.severity === 'critical' || b.severity === 'error' ? 3 : (b.severity === 'warning' ? 2 : 1));
      if (pB !== pA) return pB - pA;
      const autoA = a.supports_autofix ? 1 : 0;
      const autoB = b.supports_autofix ? 1 : 0;
      if (autoB !== autoA) return autoB - autoA;
      return (b.score_impact_pts || 0) - (a.score_impact_pts || 0);
    });

    return { total, critical, warning, good, skipped, problems, correctos };
  };

  /**
   * Pinta el resumen (nota global, KPIs, contadores, prioridades y badges) a partir
   * de un resultado. La usan la carga inicial y la llegada de módulos diferidos.
   */
  admin.paintDashboardSummary = function (d) {
    // 1. UPDATE HERO SCORE & GAUGE
    const gScore = d.global_score ?? 0;
    const scoreValEl = document.getElementById('baloa-global-score');
    if (scoreValEl) scoreValEl.textContent = gScore;

    const gTier = admin.scoreTier(gScore);
    const gStatusEl = document.getElementById('baloa-global-status');
    if (gStatusEl) {
      gStatusEl.textContent = gTier.label;
      gStatusEl.className = 'baloa-hero-badge ' + gTier.tier;
    }

    const heroSubEl = document.getElementById('baloa-hero-subtext');
    if (heroSubEl) {
      if (gScore >= 80) {
        heroSubEl.textContent = 'Tu sitio cuenta con una base sólida de preparación para IA. Corrige las oportunidades pendientes para maximizar tu citabilidad en respuestas generativas.';
      } else if (gScore >= 60) {
        heroSubEl.textContent = 'Tienes una buena base, pero existen optimizaciones clave que limitan cómo los sistemas de IA comprenden y citan tu contenido.';
      } else if (gScore > 0) {
        heroSubEl.textContent = 'Se detectaron señales críticas que dificultan la interpretación y citabilidad de tu contenido por motores de búsqueda y LLMs.';
      }
    }
    
    // Animate Hexagon (Perimeter: 426)
    const circle = document.getElementById('baloa-global-donut');
    if (circle) {
      const circ = 426;
      const offset = circ - (Math.max(0, Math.min(100, gScore)) / 100) * circ;
      circle.style.strokeDasharray = '426';
      circle.style.strokeDashoffset = offset;
      circle.style.stroke = gTier.color;
    }

    // Draw Mobile Wave Chart
    admin.drawMobileHeroWave(gScore);

    const readScore = admin.moduleScore(d.readability) ?? 0;
    const readScoreEl = document.getElementById('baloa-read-score');
    if (readScoreEl) readScoreEl.textContent = readScore;
    const readStatusEl = document.getElementById('baloa-read-status');
    if (readStatusEl) {
      readStatusEl.textContent = admin.scoreTier(readScore).label;
      readStatusEl.className = 'kpi-footer ' + (readScore >= 80 ? 'good' : (readScore >= 50 ? 'warning' : 'critical'));
    }

    const combinedAiScore = admin.calculateCombinedAiScore(d);
    const finalAiScore = combinedAiScore ?? 0;
    const aiScoreEl = document.getElementById('baloa-ai-score');
    if (aiScoreEl) aiScoreEl.textContent = finalAiScore;
    const aiStatusEl = document.getElementById('baloa-ai-status');
    if (aiStatusEl) {
      aiStatusEl.textContent = admin.scoreTier(finalAiScore).label;
      aiStatusEl.className = 'kpi-footer ' + (finalAiScore >= 80 ? 'good' : (finalAiScore >= 50 ? 'warning' : 'critical'));
    }

    admin.updateAiCard(d);

    // 2. TALLY ALL STATS (función única de conteo)
    const stats = admin.computeDashboardStats(d);
    const { total, critical, warning, skipped, problems, correctos } = stats;

    const countCritEl = document.getElementById('baloa-count-crit');
    if (countCritEl) countCritEl.textContent = critical;
    const countWarnEl = document.getElementById('baloa-count-warn');
    if (countWarnEl) countWarnEl.textContent = warning;
    const countPassEl = document.getElementById('baloa-count-pass');
    if (countPassEl) countPassEl.textContent = total;
    const countSkippedEl = document.getElementById('baloa-count-skipped');
    if (countSkippedEl) countSkippedEl.textContent = skipped;

    // Actualizar estados visuales de las tarjetas de impacto en Resumen
    const critCard = document.querySelector('.baloa-metric-card.crit');
    const warnCard = document.querySelector('.baloa-metric-card.warn');
    if (critCard) {
      const critSub = critCard.querySelector('.baloa-metric-card-sub');
      if (critSub) {
        critSub.textContent = critical === 0 ? 'Sin problemas críticos detectados' : 'Requieren atención inmediata';
      }
    }
    if (warnCard) {
      const warnSub = warnCard.querySelector('.baloa-metric-card-sub');
      if (warnSub) {
        warnSub.textContent = warning === 0 ? 'Sin advertencias pendientes' : 'Recomendaciones importantes';
      }
    }

    // 3. COMPILE LISTS AND RENDER
    admin.state.globalProblems = problems;
    admin.state.globalCorrectos = correctos;
    admin.state.dashboardStats = {
      total: total,
      critical: critical,
      warning: warning,
      good: stats.good,
      skipped: skipped,
      problems: problems.length
    };

    // Render Top Priorities section in Resumen
    admin.renderTopPriorities(problems, d);

    // Time estimate Heuristic
    let totalMin = 0;
    problems.forEach(p => totalMin += admin.getHeuristics(p, p.module, p.severity).tiempo_min);
    const timeEstEl = document.getElementById('baloa-time-est');
    if (timeEstEl) timeEstEl.innerHTML = totalMin + ' <span>min</span>';

    admin.updateSidebarBadges(d);
    return stats;
  };

  admin.renderDashboardResults = function (d) {
    d = admin.adaptApiResponse(d);
    admin.restoreKpiCardsHtml();
    admin.state.lastDashboardResult = d;

    const summary = admin.paintDashboardSummary(d);
    const problems = summary.problems;
    const correctos = summary.correctos;

    if (admin.state.activeModule !== 'problemas') {
      admin.state.activeModule = 'resumen';
    }
    admin.state.activeSeverity = 'all';
    admin.state.activeSearch = '';
    
    const searchInp = document.getElementById('baloa-problems-search');
    if (searchInp) searchInp.value = '';
    const searchClr = document.getElementById('baloa-search-clear');
    if (searchClr) searchClr.style.display = 'none';

    document.querySelectorAll('.filter-chip').forEach(el => el.classList.remove('active'));
    const allChip = document.querySelector('.filter-chip[data-severity="all"]');
    if (allChip) allChip.classList.add('active');

    const probTitle = document.getElementById('baloa-prob-section-title');
    if (probTitle) probTitle.textContent = 'Problemas por Prioridad: Resumen General';
    
    if (typeof admin.applyProblemsFilters === 'function') {
      admin.applyProblemsFilters();
    }

    // RENDER CONDICIONAL DE WORDPRESS
    const timeKpiCard = document.getElementById('baloa-time-kpi-card');
    const wpKpiCard = document.getElementById('baloa-wp-kpi-card');
    const wpToggleGroup = document.getElementById('baloa-wp-toggle-group');
    const qwTitleText = document.getElementById('baloa-qw-title-text');
    const qwIconSymbol = document.getElementById('baloa-qw-icon-symbol');
    const wpStatusText = document.getElementById('baloa-wp-status-text');

    if (d.wordpress_data && d.wordpress_data.is_wordpress) {
      admin.state.wpPosts = d.wordpress_data.posts || [];
      admin.state.wpPages = d.wordpress_data.pages || [];
      admin.state.wpActiveTab = 'posts';

      if (timeKpiCard) timeKpiCard.style.display = 'none';
      if (wpKpiCard) wpKpiCard.style.display = 'flex';
      if (wpToggleGroup) wpToggleGroup.style.display = 'flex';
      if (qwTitleText) qwTitleText.textContent = 'Optimizador de Contenido WP';
      if (qwIconSymbol) qwIconSymbol.textContent = '🌐';
      if (wpStatusText) wpStatusText.textContent = 'Cargando optimizaciones...';

      admin.state.wpIsLocal = d.wordpress_data.is_local;
      if (typeof admin.renderWpPostsList === 'function') {
        admin.renderWpPostsList(admin.state.wpIsLocal);
      }
      if (typeof admin.lazyAnalyzeWpContent === 'function') {
        admin.lazyAnalyzeWpContent(admin.state.wpIsLocal);
      }
    } else {
      if (timeKpiCard) timeKpiCard.style.display = 'flex';
      if (wpKpiCard) wpKpiCard.style.display = 'none';
      if (wpToggleGroup) wpToggleGroup.style.display = 'none';
      if (qwTitleText) qwTitleText.textContent = 'Quick wins';
      if (qwIconSymbol) qwIconSymbol.textContent = '⚡';

      if (typeof admin.renderQuickWinsAndCorrectos === 'function') {
        admin.renderQuickWinsAndCorrectos(problems, correctos);
      }
    }
  };

  /**
   * Renders the Top Priorities (Improve your AI Readiness) section in Resumen.
   */
  admin.renderTopPriorities = function (problems, data) {
    const container = document.getElementById('baloa-top-priorities-list');
    const section = document.getElementById('baloa-top-priorities-section');
    if (!container || !section) return;

    if (!problems || problems.length === 0) {
      section.style.display = 'none';
      return;
    }

    const topItems = problems.filter(p => p.priority_tier !== 'low' || p.supports_autofix).slice(0, 4);
    if (topItems.length === 0) {
      section.style.display = 'none';
      return;
    }

    section.style.display = 'block';

    let html = '';
    topItems.forEach((item, idx) => {
      const isAuto = Boolean(item.supports_autofix);
      const tier = item.priority_tier || (item.severity === 'critical' || item.severity === 'error' ? 'high' : 'medium');
      const tierLabel = tier === 'high' ? 'Alto impacto' : (tier === 'medium' ? 'Impacto medio' : 'Mejora de calidad');
      const tierClass = tier === 'high' ? 'tier-high' : (tier === 'medium' ? 'tier-medium' : 'tier-low');
      
      const impactDelta = Number(item.score_impact_pts) || 0;
      const impactBadge = impactDelta >= 1 
        ? `<span class="baloa-impact-pts-badge">+${impactDelta} pts est.</span>`
        : `<span class="baloa-impact-tier-badge ${tierClass}">${tierLabel}</span>`;

      const actionBadge = isAuto
        ? `<span class="baloa-action-type-badge auto">✨ AutoFix Disponible</span>`
        : `<span class="baloa-action-type-badge manual">🛠️ Cambio Manual</span>`;

      const title = admin.escHtml(item.title || item.name || item.id || 'Optimización requerida');
      const desc = admin.escHtml(item.problem || item.message || '');
      const why = admin.escHtml(item.why || 'Mejora la comprensión semántica y citabilidad de tu contenido.');
      const actionText = isAuto ? 'Corregir automáticamente' : 'Cómo corregir paso a paso';
      const btnClass = isAuto ? 'baloa-btn-priority-action auto' : 'baloa-btn-priority-action manual';

      const analyzedUrl = (document.getElementById('baloa-url-input') ? document.getElementById('baloa-url-input').value : '') || (typeof BALOA !== 'undefined' ? BALOA.post_url : '');

      html += `
        <div class="baloa-priority-card" data-check-id="${admin.escHtml(item.id)}" data-module="${admin.escHtml(item.module || '')}">
          <div class="baloa-priority-card-num">${idx + 1}</div>
          <div class="baloa-priority-card-body">
            <div class="baloa-priority-card-header">
              <div class="baloa-priority-badges">
                ${actionBadge}
                ${impactBadge}
              </div>
              <span class="baloa-priority-module-tag">${admin.escHtml(admin.getModuleName(item.module) || item.module || '')}</span>
            </div>
            <h3 class="baloa-priority-card-title">${title}</h3>
            <p class="baloa-priority-card-desc">${desc}</p>
            <div class="baloa-priority-card-why">
              <span class="why-label">Por qué importa:</span>
              <span class="why-text">${why}</span>
            </div>
          </div>
          <div class="baloa-priority-card-action">
            <button type="button" class="${btnClass}" data-id="${admin.escHtml(item.id)}" data-module="${admin.escHtml(item.module || '')}" data-url="${admin.escHtml(analyzedUrl)}">
              <span>${actionText}</span>
              <span class="btn-arrow">→</span>
            </button>
          </div>
        </div>
      `;
    });

    container.innerHTML = html;

    // Bind click events on priority action buttons
    container.querySelectorAll('.baloa-btn-priority-action').forEach(btn => {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        const id = this.getAttribute('data-id');
        const mod = this.getAttribute('data-module');
        const url = this.getAttribute('data-url');
        const isAutoFix = this.classList.contains('auto');

        if (isAutoFix && typeof admin.openResolutionModal === 'function') {
          admin.openResolutionModal(id, mod, url, this);
        } else {
          // Switch to problems tab and select this problem
          const alpineRoot = document.querySelector('.seoi-dashboard-root');
          if (alpineRoot && window.Alpine) {
            const data = window.Alpine.$data(alpineRoot);
            if (data && typeof data.setModule === 'function') {
              data.setModule('problemas');
            }
          }
          admin.state.activeModule = 'problemas';
          admin.state.selectedProblemId = id;
          if (typeof admin.applyProblemsFilters === 'function') {
            admin.applyProblemsFilters();
          }
        }
      });
    });
  };

  /**
   * Draws a smooth wave chart for Mobile Hero (<768px).
   */
  admin.drawMobileHeroWave = function (score) {
    const canvas = document.getElementById('baloa-hero-wave-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const w = canvas.width;
    const h = canvas.height;
    ctx.clearRect(0, 0, w, h);

    const points = [
      { x: 12, y: h * 0.72 },
      { x: w * 0.18, y: h * 0.68 },
      { x: w * 0.35, y: h * 0.32 },
      { x: w * 0.52, y: h * 0.64 },
      { x: w * 0.70, y: h * 0.40 },
      { x: w * 0.85, y: h * 0.36 },
      { x: w - 12, y: h * 0.18 }
    ];

    const grad = ctx.createLinearGradient(0, 0, w, 0);
    grad.addColorStop(0, '#8B5CF6');
    grad.addColorStop(0.5, '#3B82F6');
    grad.addColorStop(1, '#10B981');

    ctx.beginPath();
    ctx.moveTo(points[0].x, points[0].y);
    for (let i = 0; i < points.length - 1; i++) {
      const xc = (points[i].x + points[i + 1].x) / 2;
      const yc = (points[i].y + points[i + 1].y) / 2;
      ctx.quadraticCurveTo(points[i].x, points[i].y, xc, yc);
    }
    ctx.lineTo(points[points.length - 1].x, points[points.length - 1].y);
    ctx.strokeStyle = grad;
    ctx.lineWidth = 2.5;
    ctx.stroke();

    points.forEach((p, idx) => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, idx === points.length - 1 ? 4.5 : 3.5, 0, Math.PI * 2);
      ctx.fillStyle = idx === points.length - 1 ? '#10B981' : (idx === 2 ? '#8B5CF6' : '#3B82F6');
      ctx.fill();
      ctx.strokeStyle = '#FFFFFF';
      ctx.lineWidth = 1.5;
      ctx.stroke();
    });
  };
}
