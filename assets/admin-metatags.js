/**
 * Baloa Structure Auditor for SEO - Meta Tags Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, 4-component status row)
 * - Action First (Priority issues with direct Review / AutoFix actions)
 * - Progressive Disclosure (Tabs for previews, collapsible technical table)
 * - Pure diagnostic & preview analyzer (Never an editor)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaMetaTagsComponent() {
    return {
      // UI / Interaction State
      activeTab: 'google', // 'google' | 'og' | 'twitter'
      showTechDetails: false,
      showProDetails: true,
      showErrorDetails: false,
      techFilter: 'all', // 'all' | 'seo' | 'og' | 'twitter' | 'other'
      _localLoading: false,

      init() {
        const handleMetaNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('og') || idLower.startsWith('og_')) {
            this.activeTab = 'og';
          } else if (idLower.includes('twitter') || idLower.startsWith('twitter_')) {
            this.activeTab = 'twitter';
          } else {
            this.activeTab = 'google';
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'metatags') {
            handleMetaNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'metatags' && this.admin.state.selectedProblemId) {
          handleMetaNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'metatags');
          }
        });
      },

      // ─────────────────────────────────────────────
      // CORE GETTERS & DATA ADAPTATION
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.metatags) {
            return window.baloa.analyzerData.metatags;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.metatags || null;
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
        if (s >= 60) return { tier: 'tier-mid', label: 'Necesita atención', color: '#f59e0b' };
        return { tier: 'tier-bad', label: 'Crítico', color: '#ef4444' };
      },

      get tierClass() {
        return this.tier.tier;
      },

      get tierLabel() {
        return this.tier.label;
      },

      get heroSummaryText() {
        const s = this.score;
        const crits = this.criticalCount;
        const warns = this.warningCount;
        if (s === null) {
          return 'Ejecuta un análisis para auditar las meta etiquetas, Open Graph y Twitter Cards de tu página.';
        }
        if (crits === 0 && warns === 0) {
          return 'Tus meta etiquetas, directivas de indexación y previsualizaciones sociales están perfectamente optimizadas.';
        }
        if (crits > 0) {
          return `Se detectaron ${crits} problema(s) crítico(s) que afectan la indexación y visualización en buscadores.`;
        }
        return `La mayoría de tus metadatos están correctos, pero existen ${warns} advertencia(s) para maximizar el CTR.`;
      },

      get criticalCount() {
        return this.checks.filter(c => c.severity === 'critical' || c.severity === 'error').length;
      },

      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning').length;
      },

      get correctCount() {
        return this.checks.filter(c => c.severity === 'pass' || c.severity === 'info').length;
      },

      get gaugeProgressStyle() {
        const s = this.score !== null ? Math.min(Math.max(this.score, 0), 100) : 0;
        const circumference = 426;
        const offset = circumference - (s / 100) * circumference;
        return `stroke-dasharray: 426; stroke-dashoffset: ${offset}; stroke: ${this.tier.color};`;
      },

      // ─────────────────────────────────────────────
      // URL & DOMAIN PARSING
      // ─────────────────────────────────────────────
      get analyzedUrl() {
        if (this.admin && this.admin.state && this.admin.state.lastDashboardResult && this.admin.state.lastDashboardResult.url) {
          return this.admin.state.lastDashboardResult.url;
        }
        const urlInput = document.getElementById('baloa-url-input');
        if (urlInput && urlInput.value) {
          return urlInput.value;
        }
        if (typeof BALOA !== 'undefined' && BALOA.post_url) {
          return BALOA.post_url;
        }
        return window.location.href;
      },

      get parsedDomain() {
        try {
          const u = new URL(this.analyzedUrl);
          return u.hostname;
        } catch (e) {
          return 'ejemplo.com';
        }
      },

      get urlBreadcrumb() {
        try {
          const u = new URL(this.analyzedUrl);
          const parts = u.pathname.split('/').filter(Boolean);
          if (parts.length === 0) return u.hostname;
          return u.hostname + ' › ' + parts.join(' › ');
        } catch (e) {
          return 'ejemplo.com › guia';
        }
      },

      // ─────────────────────────────────────────────
      // 4-COMPONENT STATUS INDICATORS
      // ─────────────────────────────────────────────
      get componentStates() {
        const d = this.details;
        const checks = this.checks;

        // 1. Title
        const titleCheck = checks.find(c => c.id === 'meta_title');
        let titleStatus = 'good';
        let titleLabel = '✓ Correcto';
        if (!d.title) {
          titleStatus = 'bad';
          titleLabel = '✕ Ausente';
        } else if (titleCheck && titleCheck.severity === 'warning') {
          titleStatus = 'warn';
          titleLabel = '⚠ Longitud';
        } else if (titleCheck && (titleCheck.severity === 'error' || titleCheck.severity === 'critical')) {
          titleStatus = 'bad';
          titleLabel = '✕ Problema';
        }

        // 2. Description
        const descCheck = checks.find(c => c.id === 'meta_description');
        let descStatus = 'good';
        let descLabel = '✓ Correcto';
        if (!d.desc) {
          descStatus = 'bad';
          descLabel = '✕ Ausente';
        } else if (descCheck && descCheck.severity === 'warning') {
          descStatus = 'warn';
          descLabel = '⚠ Longitud';
        } else if (descCheck && (descCheck.severity === 'error' || descCheck.severity === 'critical')) {
          descStatus = 'bad';
          descLabel = '✕ Problema';
        }

        // 3. Open Graph
        const ogIncCheck = checks.find(c => c.id === 'og_incomplete');
        const hasOg = !!(d['og:title'] || d['og:description'] || d['og:image'] || d['og:url']);
        let ogStatus = 'good';
        let ogLabel = '✓ Correcto';
        if (!hasOg) {
          ogStatus = 'empty';
          ogLabel = '— Sin datos';
        } else if (ogIncCheck || !d['og:image']) {
          ogStatus = 'warn';
          ogLabel = '⚠ Incompleto';
        }

        // 4. Twitter Card
        const twIncCheck = checks.find(c => c.id === 'twitter_incomplete' || c.id === 'twitter_card');
        const hasTw = !!(d['twitter:card'] || d['twitter:title'] || d['twitter:image']);
        let twStatus = 'good';
        let twLabel = '✓ Correcto';
        if (!hasTw) {
          twStatus = 'empty';
          twLabel = '— Sin datos';
        } else if (twIncCheck && twIncCheck.severity === 'warning') {
          twStatus = 'warn';
          twLabel = '⚠ Incompleto';
        }

        return {
          title: { name: 'Title', sub: d.title ? `${d.title.length} caracteres` : 'No configurado', status: titleStatus, label: titleLabel },
          desc: { name: 'Description', sub: d.desc ? `${d.desc.length} caracteres` : 'No configurada', status: descStatus, label: descLabel },
          og: { name: 'Open Graph', sub: hasOg ? (d['og:image'] ? 'Con imagen social' : 'Sin imagen social') : 'Sin etiquetas OG', status: ogStatus, label: ogLabel },
          twitter: { name: 'Twitter Card', sub: hasTw ? (d['twitter:card'] || 'summary_large_image') : 'Sin etiquetas X', status: twStatus, label: twLabel }
        };
      },

      // ─────────────────────────────────────────────
      // PREVIEWS DATA (GOOGLE, OG, TWITTER)
      // ─────────────────────────────────────────────
      get googlePreview() {
        const d = this.details;
        const title = d.title || 'Título no configurado';
        const desc = d.desc || 'No se ha encontrado ninguna meta description en el HTML analizado.';
        const titleLen = d.title ? d.title.length : 0;
        const descLen = d.desc ? d.desc.length : 0;

        let titleClass = 'val-good';
        if (titleLen === 0) titleClass = 'val-bad';
        else if (titleLen < 30 || titleLen > 60) titleClass = 'val-warn';

        let descClass = 'val-good';
        if (descLen === 0) descClass = 'val-bad';
        else if (descLen < 70 || descLen > 155) descClass = 'val-warn';

        return {
          title,
          desc,
          titleLen,
          descLen,
          titleClass,
          descClass
        };
      },

      get ogPreview() {
        const d = this.details;
        const title = d['og:title'] || d.title || 'Sin título Open Graph';
        const desc = d['og:description'] || d.desc || 'Sin descripción Open Graph';
        const image = d['og:image'] || '';
        const hasImage = !!image;

        return {
          title,
          desc,
          image,
          hasImage,
          domain: this.parsedDomain.toUpperCase()
        };
      },

      get twitterPreview() {
        const d = this.details;
        const title = d['twitter:title'] || d['og:title'] || d.title || 'Sin título para Twitter';
        const desc = d['twitter:description'] || d['og:description'] || d.desc || 'Sin descripción para Twitter';
        const image = d['twitter:image'] || d['og:image'] || '';
        const hasImage = !!image;

        return {
          title,
          desc,
          image,
          hasImage,
          domain: this.parsedDomain.toLowerCase()
        };
      },

      get currentPreviewStatus() {
        if (this.activeTab === 'google') {
          const g = this.googlePreview;
          if (g.titleLen >= 30 && g.titleLen <= 60 && g.descLen >= 70 && g.descLen <= 155) {
            return { class: 'status-good', label: '✓ Configuración óptima' };
          }
          if (g.titleLen === 0 || g.descLen === 0) {
            return { class: 'status-bad', label: '✕ Falta información esencial' };
          }
          return { class: 'status-warn', label: '⚠ Revisar longitud recomendada' };
        }

        if (this.activeTab === 'og') {
          const og = this.ogPreview;
          if (og.hasImage && og.title !== 'Sin título Open Graph' && og.desc !== 'Sin descripción Open Graph') {
            return { class: 'status-good', label: '✓ Open Graph completo' };
          }
          if (!og.hasImage) {
            return { class: 'status-warn', label: '⚠ Sin imagen social' };
          }
          return { class: 'status-warn', label: '⚠ Etiquetas incompletas' };
        }

        if (this.activeTab === 'twitter') {
          const tw = this.twitterPreview;
          if (tw.hasImage && tw.title !== 'Sin título para Twitter') {
            return { class: 'status-good', label: '✓ Twitter Card lista' };
          }
          if (!tw.hasImage) {
            return { class: 'status-warn', label: '⚠ Sin imagen para tarjeta' };
          }
          return { class: 'status-warn', label: '⚠ Parcialmente configurado' };
        }

        return { class: 'status-good', label: '✓ Listo' };
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (REQUIERE ATENCIÓN)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const issues = this.checks.filter(c => c.severity === 'error' || c.severity === 'critical' || c.severity === 'warning');
        return issues.slice(0, 5).map(c => {
          const isCrit = c.severity === 'error' || c.severity === 'critical';
          const sevKey = isCrit ? 'critical' : 'warning';
          const sevLabel = isCrit ? 'Crítico' : 'Advertencia';

          let title = c.message || c.id;
          if (c.id === 'meta_title') title = 'Meta Title ausente o fuera del rango recomendado';
          else if (c.id === 'meta_description') title = 'Meta Description ausente o longitud fuera de rango';
          else if (c.id === 'meta_canonical') title = 'Etiqueta Canonical ausente';
          else if (c.id === 'meta_robots') title = 'Directiva Robots restrictiva o ausente';
          else if (c.id === 'meta_viewport') title = 'Etiqueta Viewport para móviles ausente';
          else if (c.id === 'og_incomplete') title = 'Etiquetas Open Graph incompletas';
          else if (c.id === 'twitter_incomplete') title = 'Etiquetas Twitter Card incompletas';
          else if (c.id === 'meta_ctr_power_words') title = 'Sin palabras clave de impacto (Power Words) en Title';
          else if (c.id === 'meta_ctr_cta') title = 'Sin llamada a la acción (CTA) en Meta Description';
          else if (c.id === 'meta_intent_sync') title = 'Alineación de intención semántica Title vs H1 baja';

          const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
            ? this.admin.getProblemResolutionState(c, this.analyzedUrl)
            : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

          return {
            id: c.id,
            title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Optimiza esta etiqueta para mejorar el rendimiento On-Page.',
            hasAutofix: resState.canExecute,
            supportsAutofix: !!c.supports_autofix,
            resolutionState: resState,
            module: 'metatags',
            url: this.analyzedUrl
          };
        });
      },

      get totalProblemsCount() {
        return this.criticalCount + this.warningCount;
      },

      // ─────────────────────────────────────────────
      // PRO INSIGHTS (OPORTUNIDADES DE OPTIMIZACIÓN)
      // ─────────────────────────────────────────────
      get proDetails() {
        const d = this.details;
        if (!d.ctr_analysis && !d.intent_sync) return null;

        const powerWords = d.ctr_analysis?.power_words || [];
        const hasBrackets = !!d.ctr_analysis?.has_brackets;
        const ctas = d.ctr_analysis?.ctas || [];
        const similarity = d.intent_sync?.similarity || 0;
        const isIdentical = !!d.intent_sync?.is_identical;

        let intentStatus = 'Buena alineación';
        let intentClass = 'status-good';
        if (isIdentical) {
          intentStatus = 'Idéntico (Considerar variación natural)';
          intentClass = 'status-warn';
        } else if (similarity < 40) {
          intentStatus = 'Baja similitud semántica';
          intentClass = 'status-warn';
        } else if (similarity >= 95) {
          intentStatus = 'Casi idéntico';
          intentClass = 'status-warn';
        }

        return {
          powerWords,
          hasBrackets,
          ctas,
          intentSyncSimilarity: similarity,
          intentSyncIdentical: isIdentical,
          intentStatus,
          intentClass
        };
      },

      // ─────────────────────────────────────────────
      // TECHNICAL METADATA LIST (COMPLETE & DISCOVERED)
      // ─────────────────────────────────────────────
      get allTechnicalMetas() {
        const d = this.details || {};
        const list = [];
        const seen = new Set();

        const addMeta = (item) => {
          if (!item || !item.name) return;
          const key = String(item.name).toLowerCase();
          if (!seen.has(key)) {
            seen.add(key);
            item.id = 'meta-' + list.length + '-' + key;
            list.push(item);
          }
        };

        // 1. Standard Core Metas
        addMeta({
          name: 'title',
          value: d.title || '',
          category: 'seo',
          categoryLabel: 'SEO',
          status: d.title ? 'Detectado' : 'Ausente',
          statusClass: d.title ? 'tag-present' : 'tag-missing'
        });

        addMeta({
          name: 'description',
          value: d.desc || '',
          category: 'seo',
          categoryLabel: 'SEO',
          status: d.desc ? 'Detectado' : 'Ausente',
          statusClass: d.desc ? 'tag-present' : 'tag-missing'
        });

        addMeta({
          name: 'canonical',
          value: d.canonical || '',
          category: 'seo',
          categoryLabel: 'SEO',
          status: d.canonical ? 'Detectado' : 'No definida',
          statusClass: d.canonical ? 'tag-present' : 'tag-missing'
        });

        addMeta({
          name: 'robots',
          value: d.robots || '',
          category: 'seo',
          categoryLabel: 'SEO',
          status: d.robots ? 'Detectado' : 'Predeterminado (index, follow)',
          statusClass: d.robots ? 'tag-present' : 'tag-default'
        });

        addMeta({
          name: 'viewport',
          value: d.viewport || '',
          category: 'seo',
          categoryLabel: 'SEO',
          status: d.viewport ? 'Detectado' : 'Ausente',
          statusClass: d.viewport ? 'tag-present' : 'tag-missing'
        });

        // 2. Open Graph Tags
        const ogKeys = ['og:title', 'og:description', 'og:image', 'og:type', 'og:url', 'og:site_name', 'og:locale'];
        ogKeys.forEach(k => {
          const val = d[k] || '';
          addMeta({
            name: k,
            value: val,
            category: 'og',
            categoryLabel: 'Open Graph',
            status: val ? 'Detectado' : 'No definido',
            statusClass: val ? 'tag-present' : 'tag-missing'
          });
        });

        // 3. Twitter Tags
        const twKeys = ['twitter:card', 'twitter:title', 'twitter:description', 'twitter:image', 'twitter:site', 'twitter:creator'];
        twKeys.forEach(k => {
          const val = d[k] || '';
          addMeta({
            name: k,
            value: val,
            category: 'twitter',
            categoryLabel: 'Twitter / X',
            status: val ? 'Detectado' : 'No definido',
            statusClass: val ? 'tag-present' : 'tag-missing'
          });
        });

        // 4. Other Arbitrary Tags discovered in extract_all()
        const knownKeys = new Set([
          'title', 'desc', 'canonical', 'robots', 'viewport', 'ctr_analysis', 'intent_sync',
          ...ogKeys, ...twKeys
        ]);

        Object.keys(d).forEach(k => {
          if (!knownKeys.has(k) && typeof d[k] === 'string' && d[k].trim() !== '') {
            addMeta({
              name: k,
              value: d[k],
              category: 'other',
              categoryLabel: 'Adicional',
              status: 'Detectado',
              statusClass: 'tag-present'
            });
          }
        });

        return list;
      },

      get filteredTechnicalMetas() {
        const filter = this.techFilter;
        if (filter === 'all') return this.allTechnicalMetas;
        return this.allTechnicalMetas.filter(m => m.category === filter);
      },

      // ─────────────────────────────────────────────
      // ACTIONS & NAVIGATION
      // ─────────────────────────────────────────────
      setTab(tab) {
        this.activeTab = tab;
      },

      setTechFilter(f) {
        this.techFilter = f;
      },

      toggleTechDetails() {
        this.showTechDetails = !this.showTechDetails;
      },

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      },

      reanalyze() {
        if (this.loading) return;
        this._localLoading = true;
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('metatags');
        } else {
          const scanBtn = document.getElementById('baloa-run-scan-btn') || document.querySelector('.btn-scan-trigger');
          if (scanBtn) scanBtn.click();
        }
        setTimeout(() => {
          this._localLoading = false;
        }, 1200);
      },

      solveProblem(problem, triggerEl) {
        if (!problem) return;
        const checkId = typeof problem === 'object' ? (problem.id || problem.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.analyzedUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'metatags';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'metatags';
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
        }
      },

      openAnalyzedPage() {
        if (this.analyzedUrl) {
          window.open(this.analyzedUrl, '_blank', 'noopener,noreferrer');
        }
      }
    };
  }

  // Register on window and Alpine
  window.baloaMetaTagsModule = baloaMetaTagsComponent;

  function registerBaloaMetaTags() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaMetaTagsModule', baloaMetaTagsComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaMetaTags);
  if (typeof Alpine !== 'undefined') {
    registerBaloaMetaTags();
  }
})();