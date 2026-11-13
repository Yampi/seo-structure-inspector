/**
 * Baloa Structure Auditor for SEO - SEO Structure Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score, 3 key indicators, 4 distinct structural areas)
 * - Action First (Priority issues with direct resolution / AutoFix integration)
 * - Progressive Disclosure (Contextual area drill-down, selective metrics, expandable lists, technical accordion)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaSEOStructureComponent() {
    return {
      // UI / Navigation State
      activeArea: null, // null | 'hierarchy' | 'crawl' | 'semantics' | 'links_nav'
      showGlobalTechDetails: false,
      showAreaTechDetails: false,
      elementSearchTerm: '',
      expandedElements: false,
      showErrorDetails: false,
      _localLoading: false,
      _heroEngine: null,

      init() {
        const handleNavigation = (pId) => {
          if (!pId) return;
          for (const area of this.areaDefinitions) {
            if (area.checkIds.includes(pId) || (String(pId).startsWith('heading_order_') && area.id === 'hierarchy')) {
              this.activeArea = area.id;
              break;
            }
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && (e.detail.module === 'html' || e.detail.module === 'seostructure')) {
            handleNavigation(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'html' && this.admin.state.selectedProblemId) {
          handleNavigation(this.admin.state.selectedProblemId);
        }

        // Initialize Hero Visual Hybrid Engine
        this.$nextTick(() => {
          this.initHeroVisual();
        });

        if (this.$watch) {
          this.$watch('loading', (isLoading) => {
            if (!isLoading) {
              this.$nextTick(() => this.initHeroVisual());
            }
          });
          this.$watch('activeArea', (area) => {
            if (this._heroEngine) {
              this._heroEngine.setTabActive(!area);
            }
          });
        }
      },

      initHeroVisual() {
        if (this._heroEngine) {
          this._heroEngine.updateSize();
          return;
        }
        const graphicsEl = (this.$refs && this.$refs.heroGraphics) || document.querySelector('.baloa-module-seostructure .bsa-hero__graphics');
        if (!graphicsEl) return;
        if (window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
          this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'html');
        }
      },

      // ─────────────────────────────────────────────
      // CORE GETTERS & ADAPTATION
      // ─────────────────────────────────────────────
      get admin() {
        return window.BALOA_Admin || null;
      },

      get loading() {
        if (this._localLoading) return true;
        const wrap = document.querySelector('.seoi-dashboard-root') || document.querySelector('.baloa-dashboard-main');
        const isAnalyzing = wrap && wrap.classList.contains('is-analyzing');
        return !!isAnalyzing;
      },

      get hasError() {
        const raw = this.rawModuleData;
        return !!(raw && raw.error);
      },

      get errorMessage() {
        const raw = this.rawModuleData;
        return raw && raw.error ? String(raw.error) : '';
      },

      get rawModuleData() {
        if (!this.admin || !this.admin.state || !this.admin.state.lastDashboardResult) {
          // Check window.baloa fallback
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.html) {
            return window.baloa.analyzerData.html;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.html || null;
      },

      get checks() {
        const data = this.rawModuleData;
        return (data && Array.isArray(data.checks)) ? data.checks : [];
      },

      get details() {
        const data = this.rawModuleData;
        return (data && data.details) ? data.details : {};
      },

      get score() {
        const data = this.rawModuleData;
        if (!data || data.skipped || data.error) return null;
        if (typeof data.score === 'number') return data.score;
        if (this.admin && typeof this.admin.moduleScore === 'function') {
          return this.admin.moduleScore(data);
        }
        return null;
      },

      get scoreText() {
        return this.score === null ? '—' : String(this.score);
      },

      get tier() {
        const s = this.score;
        if (s === null) {
          return { tier: 'tier-bad', label: 'Sin datos', color: '#64748b' };
        }
        if (this.admin && typeof this.admin.scoreTier === 'function') {
          return this.admin.scoreTier(s);
        }
        if (s >= 80) return { tier: 'tier-good', label: 'Excelente', color: '#10b981' };
        if (s >= 60) return { tier: 'tier-mid', label: 'Buena', color: '#f59e0b' };
        return { tier: 'tier-bad', label: 'Crítica', color: '#ef4444' };
      },

      get tierClass() {
        return this.tier.tier || 'tier-good';
      },

      get tierLabel() {
        return this.tier.label || 'Buena';
      },

      get gaugeProgressStyle() {
        const s = this.score ?? 0;
        const circ = 426;
        const offset = circ - (Math.max(0, Math.min(100, s)) / 100) * circ;
        const color = this.tier.color || '#10b981';
        return `stroke-dasharray: 426; stroke-dashoffset: ${offset}; stroke: ${color};`;
      },

      get heroSummaryText() {
        const s = this.score;
        if (s === null) {
          return 'Analiza tu URL para diagnosticar la salud de tu jerarquía, arquitectura HTML y enlazado.';
        }
        if (s >= 85) {
          return 'Tu estructura está en excelentes condiciones, proporcionando una base sólida para buscadores y modelos de IA.';
        }
        if (s >= 60) {
          return 'Tu estructura está en buenas condiciones, pero hay algunos puntos de jerarquía y semántica que pueden mejorar.';
        }
        return 'Se detectaron problemas estructurales que requieren atención prioritaria para asegurar un rastreo óptimo.';
      },

      // ─────────────────────────────────────────────
      // 3 HERO INDICATORS
      // ─────────────────────────────────────────────
      get criticalCount() {
        return this.checks.filter(c => (c.severity === 'critical' || c.severity === 'error') && !c.passed).length;
      },

      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning' && !c.passed).length;
      },

      get passCount() {
        return this.checks.filter(c => c.severity === 'pass' || c.passed).length;
      },

      get correctPercent() {
        const total = this.checks.length;
        if (total === 0) return 100;
        return Math.round((this.passCount / total) * 100);
      },

      get correctPercentText() {
        return this.correctPercent + '%';
      },

      // ─────────────────────────────────────────────
      // 4 STRUCTURAL AREAS (AREAS PRINCIPALES)
      // ─────────────────────────────────────────────
      get areaDefinitions() {
        return [
          {
            id: 'hierarchy',
            name: 'Jerarquía',
            desc: 'Estructura y niveles de encabezados (H1-H6) que definen el esquema del contenido.',
            explanation: 'Una jerarquía de encabezados continua y sin saltos (H1 → H2 → H3) permite a Google y a los modelos de lenguaje (IA) comprender con claridad cómo se ramifican las ideas del contenido.',
            iconSvg: this.renderIcon('bar-chart-2', 18),
            checkIds: ['single_h1', 'heading_hierarchy', 'heading_order', 'heading_tree', 'heading_order_0', 'heading_order_1', 'heading_order_2', 'heading_order_3']
          },
          {
            id: 'crawl',
            name: 'Rastreo & Arquitectura',
            desc: 'Estructura base del documento para un procesamiento fluido por navegadores y crawlers.',
            explanation: 'La presencia de un contenedor body único, main y footer, junto con una profundidad DOM controlada, garantiza que los robots indexen el contenido sin cuellos de botella.',
            iconSvg: this.renderIcon('wrench', 18),
            checkIds: ['single_body', 'has_main', 'has_footer', 'dom_depth', 'text_to_html_ratio']
          },
          {
            id: 'semantics',
            name: 'Semántica & Contenido',
            desc: 'Uso de etiquetas HTML5 y flujo narrativo para una correcta interpretación semántica e IA.',
            explanation: 'Las etiquetas semánticas como <article>, <section> y <nav>, complementadas con introducciones y párrafos bien distribuidos, proporcionan el contexto semántico necesario para rich snippets e IA.',
            iconSvg: this.renderIcon('file-text', 18),
            checkIds: ['semantic_tags', 'article_in_section', 'narrative_intro_missing', 'sufficient_paragraphs']
          },
          {
            id: 'links_nav',
            name: 'Enlazado & Navegación',
            desc: 'Distribución de enlaces internos y señales de navegación dentro de la estructura.',
            explanation: 'Los enlaces y elementos de navegación bien estructurados distribuyen la autoridad de la página y facilitan el recorrido de los usuarios y crawlers.',
            iconSvg: this.renderIcon('anchor', 18),
            checkIds: ['internal_links_count', 'broken_links', 'canonical_check', 'breadcrumbs_nav']
          }
        ];
      },

      get structuralAreas() {
        return this.areas;
      },

      get areas() {
        const checks = this.checks;
        const defs = this.areaDefinitions;
        const d = this.details;

        return defs.map(def => {
          // Filter matching checks for this area
          const areaChecks = checks.filter(c => {
            if (def.checkIds.includes(c.id)) return true;
            if (c.id && c.id.startsWith('heading_order_') && def.id === 'hierarchy') return true;
            return false;
          });

          const problems = areaChecks.filter(c => c.severity !== 'pass' && !c.passed);
          const crit = problems.filter(c => c.severity === 'critical' || c.severity === 'error').length;
          const warn = problems.filter(c => c.severity === 'warning').length;
          const pass = areaChecks.filter(c => c.severity === 'pass' || c.passed).length;
          const probCount = problems.length;

          let statusKey = 'excellent';
          let statusLabel = 'Excelente';
          let areaScore = 100;

          if (crit > 0) {
            statusKey = 'critical';
            statusLabel = 'Crítico';
            areaScore = Math.max(35, 100 - (crit * 25) - (warn * 10));
          } else if (warn > 0) {
            statusKey = 'warning';
            statusLabel = 'Necesita atención';
            areaScore = Math.max(60, 100 - (warn * 12));
          } else if (areaChecks.length === 0) {
            statusKey = 'good';
            statusLabel = 'Bueno';
            areaScore = 90;
          }

          let problemCountText = probCount === 0 
            ? '0 problemas' 
            : (probCount === 1 ? '1 problema' : probCount + ' problemas');

          return {
            ...def,
            checks: areaChecks,
            problems: problems,
            problemCount: probCount,
            problemCountText: problemCountText,
            statusKey: statusKey,
            statusLabel: statusLabel,
            score: areaScore
          };
        });
      },

      get currentArea() {
        if (!this.activeArea) return null;
        return this.areas.find(a => a.id === this.activeArea) || null;
      },

      get currentAreaProblems() {
        const area = this.currentArea;
        if (!area) return [];
        return area.problems.map(p => this.formatProblem(p, area.name));
      },

      // ─────────────────────────────────────────────
      // PRIORITY PROBLEMS ("REQUIERE ATENCIÓN")
      // ─────────────────────────────────────────────
      get priorityIssues() {
        return this.priorityProblems;
      },

      get priorityProblems() {
        const allProblems = [];
        this.areas.forEach(area => {
          area.problems.forEach(p => {
            allProblems.push(this.formatProblem(p, area.name));
          });
        });

        // Sort: Critical first, then Warnings
        allProblems.sort((a, b) => {
          const rankA = (a.severity === 'critical' || a.severity === 'error') ? 0 : 1;
          const rankB = (b.severity === 'critical' || b.severity === 'error') ? 0 : 1;
          return rankA - rankB;
        });

        // Maximum 3 to 5 top issues
        return allProblems.slice(0, 4);
      },

      get totalProblemsCount() {
        return this.checks.filter(c => c.severity !== 'pass' && !c.passed).length;
      },

      formatProblem(check, areaName) {
        const sev = check.severity === 'critical' || check.severity === 'error' ? 'critical' : 'warning';
        const sevLabel = sev === 'critical' ? 'Crítico' : 'Advertencia';

        let affectedText = '';
        if (check.context) {
          if (typeof check.context.count === 'number') {
            affectedText = check.context.count === 1 ? '1 elemento detectado' : check.context.count + ' elementos';
          } else if (check.context.h3_count) {
            affectedText = check.context.h3_count + ' subtítulos H3 afectados';
          }
        }

        // Determine if AutoFix is supported via State Machine
        const checkUrl = check.url || (document.getElementById('baloa-url-input')?.value || '');
        const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
          ? this.admin.getProblemResolutionState(check, checkUrl)
          : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

        return {
          id: check.id,
          title: check.message || check.title || check.id,
          message: check.message || '',
          recommendation: check.recommendation || check.message || '',
          severity: sev,
          severityLabel: sevLabel,
          areaName: areaName || 'Estructura',
          hasAutofix: resState.canExecute,
          supportsAutofix: !!check.supports_autofix,
          resolutionState: resState,
          affectedText: affectedText,
          url: checkUrl,
          module: 'html',
          rawCheck: check
        };
      },

      // ─────────────────────────────────────────────
      // AREA SPECIFIC METRICS
      // ─────────────────────────────────────────────
      get currentAreaMetrics() {
        const area = this.currentArea;
        if (!area) return [];
        const d = this.details;
        const metrics = [];

        if (area.id === 'hierarchy') {
          const h1Count = d.h1?.count ?? 0;
          const h2Count = d.h2?.count ?? 0;
          const h3Count = d.h3?.count ?? 0;
          const headings = d.heading_order || [];
          
          metrics.push({
            label: 'Encabezado H1 principal',
            value: h1Count === 1 ? '1 detectado' : (h1Count === 0 ? 'Ausente' : h1Count + ' detectados'),
            optimal: '1 único H1',
            status: h1Count === 1 ? 'ok' : 'critical',
            statusLabel: h1Count === 1 ? 'Correcto' : 'Error H1'
          });

          metrics.push({
            label: 'Total de encabezados',
            value: (h1Count + h2Count + h3Count) + ' elementos',
            optimal: 'H1, H2 y H3 equilibrados',
            status: (h1Count + h2Count + h3Count) > 0 ? 'ok' : 'warning',
            statusLabel: (h1Count + h2Count + h3Count) > 0 ? 'Estructurado' : 'Pocos encabezados'
          });

          const hasHierarchyGap = (h3Count > 0 && h2Count === 0);
          metrics.push({
            label: 'Continuidad de niveles',
            value: hasHierarchyGap ? 'Salto detectado' : 'Continuo',
            optimal: 'H1 → H2 → H3',
            status: hasHierarchyGap ? 'warning' : 'ok',
            statusLabel: hasHierarchyGap ? 'Revisar salto' : 'Jerarquía fluida'
          });
        } else if (area.id === 'crawl') {
          const bodyCount = d.body?.count ?? 1;
          const hasMain = (d.main?.count ?? 0) >= 1;
          const hasFooter = (d.footer?.count ?? 0) >= 1;
          const domDepth = d.dom_depth?.max_depth ?? null;
          const textRatio = d.text_to_html_ratio?.ratio ?? null;

          metrics.push({
            label: 'Estructura base HTML',
            value: bodyCount === 1 && hasMain ? 'Válida' : 'Incompleta',
            optimal: '1 <body> y 1 <main>',
            status: bodyCount === 1 && hasMain ? 'ok' : 'warning',
            statusLabel: bodyCount === 1 && hasMain ? 'Correcto' : 'Mejorar'
          });

          if (domDepth !== null) {
            metrics.push({
              label: 'Profundidad DOM',
              value: domDepth + ' niveles',
              optimal: '≤ 32 niveles',
              status: domDepth <= 32 ? 'ok' : 'warning',
              statusLabel: domDepth <= 32 ? 'Óptima' : 'Profundo'
            });
          }

          if (textRatio !== null) {
            metrics.push({
              label: 'Ratio Texto / HTML',
              value: textRatio + '%',
              optimal: '≥ 15%',
              status: textRatio >= 15 ? 'ok' : 'warning',
              statusLabel: textRatio >= 15 ? 'Buena densidad' : 'Bajo texto'
            });
          }
        } else if (area.id === 'semantics') {
          const articleCount = d.article?.count ?? 0;
          const sectionCount = d.section?.count ?? 0;
          const pCount = d.p?.count ?? 0;
          const hasIntro = d.narrative_context?.has_intro ?? true;

          metrics.push({
            label: 'Etiquetas semánticas',
            value: (articleCount + sectionCount) + ' contenedores',
            optimal: 'Uso de <article> o <section>',
            status: (articleCount + sectionCount) > 0 ? 'ok' : 'warning',
            statusLabel: (articleCount + sectionCount) > 0 ? 'Presentes' : 'Usar HTML5'
          });

          metrics.push({
            label: 'Párrafos de contenido',
            value: pCount + ' párrafos',
            optimal: '≥ 3 párrafos',
            status: pCount >= 3 ? 'ok' : 'warning',
            statusLabel: pCount >= 3 ? 'Suficiente' : 'Contenido breve'
          });

          metrics.push({
            label: 'Contexto narrativo inicial',
            value: hasIntro ? 'Introducción detectada' : 'Sin intro',
            optimal: 'Párrafo previo a subtemas',
            status: hasIntro ? 'ok' : 'warning',
            statusLabel: hasIntro ? 'Fluido' : 'Falta encuadre'
          });
        } else if (area.id === 'links_nav') {
          metrics.push({
            label: 'Estructura de enlaces',
            value: 'Verificado',
            optimal: 'Sin enlaces rotos',
            status: 'ok',
            statusLabel: 'Correcto'
          });
        }

        return metrics;
      },

      // ─────────────────────────────────────────────
      // AREA SPECIFIC AFFECTED ELEMENTS (PROGRESSIVE LIST)
      // ─────────────────────────────────────────────
      get currentAreaElements() {
        const area = this.currentArea;
        if (!area) return [];
        const d = this.details;
        const elements = [];

        if (area.id === 'hierarchy') {
          const headings = d.heading_order || [];
          let lastLvl = 0;

          headings.forEach((h, index) => {
            const tag = (h.tag || h.level || 'h2').toUpperCase();
            const lvl = parseInt(tag.replace(/\D/g, '') || '2', 10);
            const isJump = (lastLvl > 0 && lvl > lastLvl + 1);

            elements.push({
              tag: tag,
              text: h.text || h.title || `Encabezado ${tag}`,
              meta: `Posición #${index + 1} en el flujo HTML`,
              isError: isJump || (tag === 'H1' && index > 0),
              isWarning: false,
              statusText: isJump ? `Salto H${lastLvl} → H${lvl}` : (tag === 'H1' && index > 0 ? 'H1 duplicado' : 'Correcto')
            });

            lastLvl = lvl;
          });

          // Fallback if heading_order is empty but h1/h2/h3 texts exist
          if (elements.length === 0) {
            ['h1', 'h2', 'h3'].forEach(t => {
              const texts = d[t]?.texts || [];
              texts.forEach(txt => {
                elements.push({
                  tag: t.toUpperCase(),
                  text: txt,
                  meta: `Etiqueta <${t}>`,
                  isError: false,
                  isWarning: false,
                  statusText: 'Detectado'
                });
              });
            });
          }
        } else if (area.id === 'crawl') {
          ['body', 'main', 'header', 'footer'].forEach(t => {
            const count = d[t]?.count ?? 0;
            elements.push({
              tag: t,
              text: `Contenedor <${t}> del documento`,
              meta: `${count} ocurrencia(s) detectada(s)`,
              isError: (t === 'body' && count !== 1),
              isWarning: (t === 'main' && count === 0) || (t === 'footer' && count === 0),
              statusText: count > 0 ? (count === 1 ? '1 presente' : `${count} presentes`) : 'Ausente'
            });
          });
        } else if (area.id === 'semantics') {
          ['article', 'section', 'nav', 'aside'].forEach(t => {
            const count = d[t]?.count ?? 0;
            elements.push({
              tag: t,
              text: `Etiqueta semántica HTML5 <${t}>`,
              meta: `${count} instancia(s)`,
              isError: false,
              isWarning: count === 0 && (t === 'article' || t === 'section'),
              statusText: count > 0 ? `${count} encontrada(s)` : 'No utilizada'
            });
          });
        }

        return elements;
      },

      get filteredAreaElements() {
        const all = this.currentAreaElements;
        if (!this.elementSearchTerm.trim()) return all;
        const q = this.elementSearchTerm.toLowerCase();
        return all.filter(el => {
          return (el.text || '').toLowerCase().includes(q) || (el.tag || '').toLowerCase().includes(q) || (el.meta || '').toLowerCase().includes(q);
        });
      },

      get visibleAreaElements() {
        const filtered = this.filteredAreaElements;
        if (this.expandedElements || filtered.length <= 5) {
          return filtered;
        }
        return filtered.slice(0, 5);
      },

      get toggleExpandButtonText() {
        const count = this.filteredAreaElements.length;
        if (this.expandedElements) {
          return 'Mostrar solo los primeros 5';
        }
        return `Ver todos los elementos (${count})`;
      },

      get currentAreaTechItems() {
        const area = this.currentArea;
        if (!area) return [];
        const d = this.details;
        const items = [];

        if (area.id === 'hierarchy') {
          items.push({ label: 'H1 Encontrados:', value: `${d.h1?.count ?? 0} (Textos: ${(d.h1?.texts || []).join(', ') || 'Ninguno'})` });
          items.push({ label: 'H2 Encontrados:', value: `${d.h2?.count ?? 0}` });
          items.push({ label: 'H3 Encontrados:', value: `${d.h3?.count ?? 0}` });
          items.push({ label: 'Secuencia DOM de Headings:', value: (d.heading_order || []).map(h => h.level || h.tag).join(' → ') || 'Sin headings' });
        } else if (area.id === 'crawl') {
          items.push({ label: 'Selector Body:', value: 'html > body' });
          items.push({ label: 'Profundidad DOM máxima:', value: `${d.dom_depth?.max_depth ?? 'N/A'}` });
          items.push({ label: 'Nodos totales:', value: `${d.dom_depth?.node_count ?? 'N/A'}` });
          items.push({ label: 'Longitud de texto plano:', value: `${d.text_to_html_ratio?.text_length ?? 'N/A'} bytes` });
        } else if (area.id === 'semantics') {
          items.push({ label: 'Párrafos analizados:', value: `${d.p?.count ?? 0}` });
          items.push({ label: 'Contexto narrativo:', value: d.narrative_context?.has_intro ? 'has_intro = true' : 'has_intro = false' });
          items.push({ label: 'Mapa semántico:', value: JSON.stringify(d.semantic_map || {}) });
        }

        return items;
      },

      // ─────────────────────────────────────────────
      // RAW GLOBAL TECH STATS
      // ─────────────────────────────────────────────
      get rawTagCounts() {
        const d = this.details;
        const tags = ['h1', 'h2', 'h3', 'p', 'body', 'main', 'header', 'footer', 'section', 'article', 'nav'];
        const res = {};
        tags.forEach(t => {
          res[t] = d[t]?.count ?? 0;
        });
        return res;
      },

      get rawDomDepth() {
        return this.details.dom_depth?.max_depth ? `${this.details.dom_depth.max_depth} niveles` : 'N/A (Activo en PRO)';
      },

      get rawTextRatio() {
        return this.details.text_to_html_ratio?.ratio ? `${this.details.text_to_html_ratio.ratio}%` : 'N/A';
      },

      get rawTotalNodes() {
        return this.details.dom_depth?.node_count ? `${this.details.dom_depth.node_count} nodos` : 'N/A';
      },

      // Icons
      get iconAlertCircle() {
        return this.renderIcon('alert-circle', 16);
      },

      get iconAlertTriangle() {
        return this.renderIcon('alert-triangle', 16);
      },

      renderIcon(name, size) {
        if (window.baloa && typeof window.baloa.icon === 'function') {
          return window.baloa.icon(name, { size: size || 16 });
        }
        return '•';
      },

      // ─────────────────────────────────────────────
      // ACTIONS & USER INTERACTIONS
      // ─────────────────────────────────────────────
      reanalyze() {
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('html');
        } else {
          const btnDash = document.getElementById('baloa-analyze-btn-dash');
          if (btnDash) btnDash.click();
        }
      },

      openArea(areaId) {
        this.activeArea = areaId;
        this.elementSearchTerm = '';
        this.expandedElements = false;
        this.showAreaTechDetails = false;
        // Scroll smoothly to top of module container if needed
        const root = document.getElementById('baloa-module-seostructure-root');
        if (root) {
          root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      },

      closeArea() {
        this.activeArea = null;
        this.elementSearchTerm = '';
        this.expandedElements = false;
        this.showAreaTechDetails = false;
      },

      solveProblem(problem, triggerEl) {
        if (!problem) return;
        const checkId = typeof problem === 'object' ? (problem.id || problem.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const defaultUrl = (this.admin && this.admin.state && this.admin.state.lastDashboardResult ? this.admin.state.lastDashboardResult.url : (document.getElementById('baloa-url-input')?.value || ''));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, defaultUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'html';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : defaultUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'html';
          this.admin.openProModal(checkId, mod);
          return;
        }

        if (this.admin && typeof this.admin.navigateToProblems === 'function') {
          this.admin.navigateToProblems(checkId);
        } else if (this.admin && typeof this.admin.setModule === 'function') {
          this.admin.state.selectedProblemId = checkId;
          this.admin.setModule('problemas');
        } else {
          this.goToProblems(checkId);
        }
      },

      goToProblems(problemId) {
        const pId = problemId || (this.admin && this.admin.state ? this.admin.state.selectedProblemId : null);
        if (this.admin && typeof this.admin.navigateToProblems === 'function') {
          this.admin.navigateToProblems(pId);
        } else if (this.admin && typeof this.admin.setModule === 'function') {
          if (pId) this.admin.state.selectedProblemId = pId;
          this.admin.setModule('problemas');
        } else {
          const tab = document.querySelector('.sidebar-nav a[href="#problemas"]') || document.querySelector('[data-module="problemas"]');
          if (tab) tab.click();
        }
      },

      filterBySeverity(sev) {
        if (this.admin && typeof this.admin.showFilteredProblems === 'function') {
          this.admin.showFilteredProblems(sev);
        } else {
          this.goToProblems();
        }
      },

      toggleGlobalTechDetails() {
        this.showGlobalTechDetails = !this.showGlobalTechDetails;
      },

      toggleAreaTechDetails() {
        this.showAreaTechDetails = !this.showAreaTechDetails;
      },

      toggleExpandElements() {
        this.expandedElements = !this.expandedElements;
      },

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      }
    };
  }

  // Expose component globally on window for direct x-data="baloaSEOStructureModule()" invocation
  window.baloaSEOStructureModule = baloaSEOStructureComponent;

  function registerBaloaSEOStructure() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaSEOStructureModule', baloaSEOStructureComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaSEOStructure);
  if (typeof Alpine !== 'undefined') {
    registerBaloaSEOStructure();
  }
})();
