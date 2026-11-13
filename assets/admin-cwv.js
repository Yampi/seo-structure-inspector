/**
 * Baloa Structure Auditor for SEO - Performance & CWV Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, Tier level, 5 Core Web Vitals metric cards, Category scores)
 * - Action First (Priority issues with direct resolution integration)
 * - Progressive Disclosure (Lighthouse category pills, Opportunity savings, Tech accordion)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, Alpine */
(function() {
  'use strict';

  function baloaCWVComponent() {
    return {
      showTechDetails: false,
      _localLoading: false,

      init() {
        const handleCwvNav = (pId) => {
          if (!pId) return;
          this.showTechDetails = true;
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'cwv') {
            handleCwvNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'cwv' && this.admin.state.selectedProblemId) {
          handleCwvNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'performance');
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
        return !!(wrap && wrap.classList.contains('is-analyzing'));
      },

      get rawModuleData() {
        if (!this.admin || !this.admin.state || !this.admin.state.lastDashboardResult) {
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.cwv) {
            return window.baloa.analyzerData.cwv;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.cwv || null;
      },

      get hasError() {
        const raw = this.rawModuleData;
        return !!(raw && raw.error && !raw.checks?.length);
      },

      get errorMessage() {
        const raw = this.rawModuleData;
        return raw && raw.error ? String(raw.error) : '';
      },

      get isPending() {
        const raw = this.rawModuleData;
        if (!raw) return true;
        if (raw.skipped && !raw.checks?.length && !raw.error) return true;
        return false;
      },

      get checks() {
        const data = this.rawModuleData;
        return (data && Array.isArray(data.checks)) ? data.checks : [];
      },

      get details() {
        const data = this.rawModuleData;
        return (data && data.details) ? data.details : {};
      },

      get analyzedUrl() {
        const input = document.getElementById('baloa-url-input');
        return (input ? input.value : '') || (window.BALOA?.post_url || '');
      },

      get analyzedUrlTitle() {
        return window.BALOA?.post_title || '';
      },

      get strategyLabel() {
        const s = this.details.strategy || 'mobile';
        return s.charAt(0).toUpperCase() + s.slice(1);
      },

      // ─────────────────────────────────────────────
      // SCORE & HERO
      // ─────────────────────────────────────────────
      get cwvScore() {
        const raw = this.rawModuleData;
        if (raw && typeof raw.score === 'number') {
          return Math.round(raw.score);
        }
        if (this.details.category_scores && typeof this.details.category_scores.performance === 'number') {
          return Math.round(this.details.category_scores.performance);
        }
        return null;
      },

      get scoreText() {
        const score = this.cwvScore;
        return score === null ? '—' : String(score);
      },

      get gaugeProgressStyle() {
        const circumference = 426;
        const score = this.cwvScore ?? 0;
        const pct = Math.min(100, Math.max(0, score));
        const offset = circumference - (pct / 100) * circumference;
        let color = '#64748b';
        if (this.cwvScore !== null) {
          color = pct >= 90 ? '#10b981' : (pct >= 50 ? '#f59e0b' : '#ef4444');
        }
        return `stroke-dasharray: ${circumference}; stroke-dashoffset: ${offset}; stroke: ${color};`;
      },

      get tierLabel() {
        const score = this.cwvScore;
        if (score === null) return 'Sin datos';
        if (score >= 90) return 'Excelente';
        if (score >= 50) return 'Necesita mejorar';
        return 'Crítico';
      },

      get tierClass() {
        const score = this.cwvScore;
        if (score === null) return 'tier-pending';
        if (score >= 90) return 'tier-excellent';
        if (score >= 50) return 'tier-good';
        return 'tier-critical';
      },

      get heroSummaryText() {
        const score = this.cwvScore;
        if (score === null) {
          return 'Ejecuta un análisis para medir las métricas de rendimiento y estabilidad visual de tu página.';
        }
        if (score >= 90) {
          return 'Excelente rendimiento: la página cumple con los estándares Core Web Vitals de Google y ofrece una experiencia fluida.';
        }
        if (score >= 50) {
          return 'El rendimiento es aceptable pero existen oportunidades de mejora en el tiempo de carga o estabilidad visual.';
        }
        return 'Se detectaron problemas importantes de rendimiento que pueden afectar negativamente el posicionamiento y la retención.';
      },

      // ─────────────────────────────────────────────
      // KPIS DE PROBLEMAS
      // ─────────────────────────────────────────────
      get criticalCount() {
        return this.checks.filter(c => c.severity === 'error' || c.severity === 'critical').length;
      },

      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning').length;
      },

      get passedCount() {
        return this.checks.filter(c => c.severity === 'pass' || c.passed).length;
      },

      get auditedCount() {
        return this.checks.length || 0;
      },

      // ─────────────────────────────────────────────
      // CORE WEB VITALS METRICS DATA
      // ─────────────────────────────────────────────
      get metricsData() {
        const m = this.details.metrics || {};
        return {
          lcp: this.formatMetric(m.lcp, 'cwv_lcp', '2.5 s'),
          cls: this.formatMetric(m.cls, 'cwv_cls', '0.1'),
          inp: this.formatMetric(m.inp, 'cwv_inp', '200 ms'),
          fcp: this.formatMetric(m.fcp, 'cwv_fcp', '1.8 s'),
          ttfb: this.formatMetric(m.ttfb, 'cwv_ttfb', '800 ms')
        };
      },

      formatMetric(rawMetric, checkId, optimalFallback) {
        let display = '—';
        let rating = 'pending';
        let ratingLabel = 'Sin datos';
        let rawVal = null;

        if (rawMetric && rawMetric.display) {
          display = String(rawMetric.display);
          rating = rawMetric.rating || (rawMetric.score >= 0.9 ? 'good' : (rawMetric.score >= 0.5 ? 'needs-improvement' : 'poor'));
          if (typeof rawMetric.value === 'number') {
            rawVal = rawMetric.value;
          }
        } else {
          // Check fallback from checks array
          const chk = this.checks.find(c => c.id === checkId);
          if (chk && chk.context && chk.context.display) {
            display = String(chk.context.display);
            rating = chk.context.rating || (chk.severity === 'pass' ? 'good' : (chk.severity === 'warning' ? 'needs-improvement' : 'poor'));
            if (typeof chk.context.value === 'number') {
              rawVal = chk.context.value;
            }
          }
        }

        // Clean verbose prefixes
        if (display && display !== '—') {
          display = display.replace(/^(Root document took|Initial server response time was)\s+/i, '').trim();
        }

        if (rating === 'good') ratingLabel = 'Bueno';
        else if (rating === 'needs-improvement') ratingLabel = 'A mejorar';
        else if (rating === 'poor') ratingLabel = 'Pobre';

        let markerPercent = null;
        if (rating !== 'pending' && display !== '—') {
          if (rawVal !== null && !isNaN(rawVal)) {
            let goodMax = 2500, poorMin = 4000;
            if (checkId === 'cwv_cls') {
              goodMax = 0.1;
              poorMin = 0.25;
            } else if (checkId === 'cwv_inp') {
              goodMax = 200;
              poorMin = 500;
            } else if (checkId === 'cwv_fcp') {
              goodMax = 1800;
              poorMin = 3000;
            } else if (checkId === 'cwv_ttfb') {
              goodMax = 800;
              poorMin = 1800;
            }

            if (rawVal <= goodMax) {
              markerPercent = Math.max(6, Math.min(30, (rawVal / goodMax) * 28 + 4));
            } else if (rawVal <= poorMin) {
              const prog = (rawVal - goodMax) / (poorMin - goodMax);
              markerPercent = 33.3 + prog * 30;
            } else {
              const prog = Math.min(1, (rawVal - poorMin) / (poorMin || 1));
              markerPercent = Math.min(94, 66.6 + prog * 24);
            }
          } else {
            markerPercent = rating === 'good' ? 18 : (rating === 'needs-improvement' ? 50 : 82);
          }
        }

        const markerStyle = markerPercent !== null ? `left: ${markerPercent.toFixed(1)}%;` : 'display: none;';

        return { display, rating, ratingLabel, optimal: optimalFallback, markerStyle, markerPercent };
      },

      // ─────────────────────────────────────────────
      // LIGHTHOUSE CATEGORIES
      // ─────────────────────────────────────────────
      get hasCategoryScores() {
        return !!(this.details.category_scores && Object.keys(this.details.category_scores).length > 0);
      },

      get categoryScoresList() {
        const catMap = {
          'performance': 'Performance',
          'seo': 'SEO Lighthouse',
          'accessibility': 'Accesibilidad',
          'best-practices': 'Buenas Prácticas'
        };
        const scores = this.details.category_scores || {};
        return Object.keys(scores).map(k => {
          const s = Number(scores[k]) || 0;
          const tier = s >= 90 ? 'good' : (s >= 50 ? 'warn' : 'bad');
          const tierLabel = s >= 90 ? 'Excelente' : (s >= 50 ? 'Mejorable' : 'Crítico');
          return {
            key: k,
            name: catMap[k] || k,
            score: s,
            tier,
            tierLabel
          };
        });
      },

      // ─────────────────────────────────────────────
      // OPPORTUNITIES
      // ─────────────────────────────────────────────
      get opportunities() {
        const opps = this.details.opportunities;
        if (!Array.isArray(opps)) return [];
        return opps.map(o => ({
          id: o.id || 'opp',
          title: o.title || 'Optimización recomendada',
          desc: o.desc || '',
          savings: o.savings || null
        }));
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (REQUIERE ATENCIÓN)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const issues = this.checks.filter(c => c.severity === 'error' || c.severity === 'critical' || c.severity === 'warning');
        return issues.map(c => {
          const isCrit = c.severity === 'error' || c.severity === 'critical';
          const sevKey = isCrit ? 'critical' : 'warning';
          const sevLabel = isCrit ? 'Crítico' : 'Advertencia';

          let title = c.message || c.id;
          if (c.id === 'cwv_lcp') title = 'LCP (Largest Contentful Paint) elevado';
          else if (c.id === 'cwv_cls') title = 'CLS (Cumulative Layout Shift) inestable';
          else if (c.id === 'cwv_inp') title = 'INP (Interaction to Next Paint) lento';
          else if (c.id === 'cwv_fcp') title = 'FCP (First Contentful Paint) lento';
          else if (c.id === 'cwv_ttfb') title = 'TTFB (Time to First Byte) del servidor alto';
          else if (c.id === 'cwv_cat_performance') title = 'Puntuación global de Performance mejorable';
          else if (c.id === 'cwv_cat_accessibility') title = 'Problemas de accesibilidad detectados';
          else if (c.id === 'cwv_cat_seo') title = 'Fallos técnicos de SEO según Lighthouse';
          else if (c.id === 'cwv_cat_best_practices') title = 'Buenas prácticas web recomendadas';

          return {
            id: c.id,
            title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Optimiza este parámetro para acelerar la carga y mejorar la experiencia de usuario.'
          };
        });
      },

      get totalProblemsCount() {
        return this.criticalCount + this.warningCount;
      },

      // ─────────────────────────────────────────────
      // TECHNICAL METRICS
      // ─────────────────────────────────────────────
      get techMetrics() {
        const m = this.details.metrics || {};
        return {
          speed_index: m.speed_index ? (m.speed_index.display || m.speed_index.value + ' ms') : null,
          tbt: m.tbt ? (m.tbt.display || m.tbt.value + ' ms') : null
        };
      },

      // ─────────────────────────────────────────────
      // ACTIONS & NAVIGATION
      // ─────────────────────────────────────────────
      getSeverityIcon(severity) {
        if (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function') {
          return severity === 'critical' || severity === 'error'
            ? window.baloa.icon('alert-circle', { size: 18 })
            : window.baloa.icon('alert-triangle', { size: 18 });
        }
        return severity === 'critical' || severity === 'error' ? '⚠️' : '⚡';
      },

      solveProblem(problem, triggerEl) {
        const checkId = typeof problem === 'object' ? (problem?.id || problem?.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.analyzedUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'performance';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'performance';
          this.admin.openProModal(checkId, mod);
          return;
        }

        if (this.admin && typeof this.admin.navigateToProblems === 'function') {
          this.admin.navigateToProblems(checkId);
        } else if (this.admin && typeof this.admin.setModule === 'function') {
          if (checkId) this.admin.state.selectedProblemId = checkId;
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

      toggleTechDetails() {
        this.showTechDetails = !this.showTechDetails;
      },

      reanalyze() {
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('cwv');
          return;
        }
        const btn = document.getElementById('baloa-analyze-btn-dash');
        if (btn) {
          btn.click();
        }
      }
    };
  }

  // Register on window and Alpine
  window.baloaCWVModule = baloaCWVComponent;

  function registerBaloaCWV() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaCWVModule', baloaCWVComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaCWV);
  if (typeof Alpine !== 'undefined') {
    registerBaloaCWV();
  }
})();
