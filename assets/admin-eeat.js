/**
 * Baloa Structure Auditor for SEO - EEAT Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, 4-pillar status summary)
 * - Action First (Priority issues with direct recommendations and action triggers)
 * - Progressive Disclosure (Expandable pillar disclosure panels with granular check diagnostics)
 * - Zero recalculation: Uses authoritative score from ScoringEngine
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaEEATComponent() {
    return {
      // ─────────────────────────────────────────────
      // UI / INTERACTION STATE
      // ─────────────────────────────────────────────
      expandedPillars: {
        experience: true,
        expertise: true,
        authority: false,
        trust: false
      },
      showTechDetails: false,
      showErrorDetails: false,
      _localLoading: false,

      init() {
        const handleEeatNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (['eeat_author_visible', 'eeat_author_bio', 'eeat_first_hand', 'eeat_review_signals'].some(k => idLower.includes(k))) {
            this.openPillar('experience');
          } else if (['eeat_expert_sources', 'eeat_content_depth', 'eeat_citations'].some(k => idLower.includes(k))) {
            this.openPillar('expertise');
          } else if (['eeat_sameas_profiles', 'eeat_org_schema', 'eeat_publisher_info'].some(k => idLower.includes(k))) {
            this.openPillar('authority');
          } else if (['eeat_https_secure', 'eeat_contact_page', 'eeat_privacy_policy', 'eeat_freshness'].some(k => idLower.includes(k))) {
            this.openPillar('trust');
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'eeat') {
            handleEeatNav(e.detail.problemId);
            this.mountOrRefreshHero();
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'eeat' && this.admin.state.selectedProblemId) {
          handleEeatNav(this.admin.state.selectedProblemId);
        }
        this.mountOrRefreshHero();
      },

      mountOrRefreshHero() {
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'eeat');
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.eeat) {
            return window.baloa.analyzerData.eeat;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.eeat || null;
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
          return 'Analiza una URL para diagnosticar las señales de Experiencia, Pericia, Autoridad y Confianza (E-E-A-T) según las directrices de calidad de búsqueda.';
        }
        if (crits === 0 && warns === 0) {
          return 'Tu contenido demuestra señales de calidad E-E-A-T excepcionales: autoría identificada, citas de respaldo y transparencia institucional completa.';
        }
        if (crits > 0) {
          return `Se detectaron ${crits} problema(s) crítico(s) de confianza o seguridad que requieren resolución inmediata para proteger tu credibilidad ante Google y usuarios.`;
        }
        return `El contenido cuenta con una base aceptable, pero existen ${warns} aspecto(s) a reforzar para consolidar la autoridad temática y la transparencia del autor.`;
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

      get auditedCount() {
        return this.checks.length || 0;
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

      // ─────────────────────────────────────────────
      // THE FOUR PILLARS DEFINITION & STATUS
      // ─────────────────────────────────────────────
      get pillarCheckMap() {
        return {
          experience: ['eeat_author_visible', 'eeat_author_bio', 'eeat_first_hand', 'eeat_review_signals'],
          expertise: ['eeat_credentials_mentioned', 'eeat_trusted_citations', 'eeat_content_depth'],
          authority: ['eeat_about_linked', 'eeat_author_schema', 'eeat_sameas_links'],
          trust: ['eeat_date_visible', 'eeat_content_decayed', 'eeat_contact_linked', 'eeat_privacy_linked', 'eeat_https']
        };
      },

      getPillarChecks(pillarKey) {
        const checkIds = this.pillarCheckMap[pillarKey] || [];
        const checks = this.checks;
        if (!checks || checks.length === 0) return [];
        return checks.filter(c => checkIds.includes(c.id));
      },

      getPillarStatus(pillarKey) {
        const pillarChecks = this.getPillarChecks(pillarKey);
        if (pillarChecks.length === 0) {
          return {
            status: 'empty',
            label: '— Sin datos',
            badgeClass: 'badge-empty',
            cardClass: 'status-empty',
            summary: 'Sin datos disponibles'
          };
        }

        const hasCrit = pillarChecks.some(c => c.severity === 'error' || c.severity === 'critical');
        if (hasCrit) {
          return {
            status: 'crit',
            label: '✕ Crítico',
            badgeClass: 'badge-crit',
            cardClass: 'status-crit',
            summary: 'Presenta problemas críticos'
          };
        }

        const hasWarn = pillarChecks.some(c => c.severity === 'warning');
        if (hasWarn) {
          const warnCount = pillarChecks.filter(c => c.severity === 'warning').length;
          return {
            status: 'warn',
            label: '⚠ Requiere atención',
            badgeClass: 'badge-warn',
            cardClass: 'status-warn',
            summary: `${warnCount} aspecto(s) por mejorar`
          };
        }

        return {
          status: 'good',
          label: '✓ Confiable',
          badgeClass: 'badge-good',
          cardClass: 'status-good',
          summary: 'Señales verificadas'
        };
      },

      get pillars() {
        return [
          {
            id: 'experience',
            key: 'experience',
            letter: 'E',
            name: 'Experiencia',
            fullName: 'Experiencia de primera mano (Experience)',
            desc: 'Demuestra vivencia real, autor identificado y pruebas directas de uso o prueba del producto/tema.',
            icon: 'users',
            statusInfo: this.getPillarStatus('experience'),
            checks: this.getPillarChecks('experience')
          },
          {
            id: 'expertise',
            key: 'expertise',
            letter: 'E',
            name: 'Pericia',
            fullName: 'Pericia y conocimiento temático (Expertise)',
            desc: 'Acredita cualificación profesional, profundidad de contenido y respaldo mediante fuentes de autoridad.',
            icon: 'book-open',
            statusInfo: this.getPillarStatus('expertise'),
            checks: this.getPillarChecks('expertise')
          },
          {
            id: 'authority',
            key: 'authority',
            letter: 'A',
            name: 'Autoridad',
            fullName: 'Autoridad y reputación (Authoritativeness)',
            desc: 'Transparencia institucional, perfiles oficiales (SameAs) y marcado Schema estructurado de entidad.',
            icon: 'shield-check',
            statusInfo: this.getPillarStatus('authority'),
            checks: this.getPillarChecks('authority')
          },
          {
            id: 'trust',
            key: 'trust',
            letter: 'T',
            name: 'Confianza',
            fullName: 'Transparencia y fiabilidad (Trustworthiness)',
            desc: 'Seguridad web (HTTPS), páginas de contacto y privacidad, además de actualización y frescura del contenido.',
            icon: 'shield-check',
            statusInfo: this.getPillarStatus('trust'),
            checks: this.getPillarChecks('trust')
          }
        ];
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (ACTION FIRST)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const issues = this.checks.filter(c => c.severity === 'error' || c.severity === 'critical' || c.severity === 'warning');
        return issues.map(c => {
          const isCrit = c.severity === 'error' || c.severity === 'critical';
          const sevKey = isCrit ? 'critical' : 'warning';
          const sevLabel = isCrit ? 'Crítico' : 'Advertencia';

          let pillarName = 'General';
          let pillarKey = 'experience';
          if (['eeat_author_visible', 'eeat_author_bio', 'eeat_first_hand', 'eeat_review_signals'].includes(c.id)) {
            pillarName = 'Experience';
            pillarKey = 'experience';
          } else if (['eeat_credentials_mentioned', 'eeat_trusted_citations', 'eeat_content_depth'].includes(c.id)) {
            pillarName = 'Expertise';
            pillarKey = 'expertise';
          } else if (['eeat_about_linked', 'eeat_author_schema', 'eeat_sameas_links'].includes(c.id)) {
            pillarName = 'Authoritativeness';
            pillarKey = 'authority';
          } else if (['eeat_date_visible', 'eeat_content_decayed', 'eeat_contact_linked', 'eeat_privacy_linked', 'eeat_https'].includes(c.id)) {
            pillarName = 'Trustworthiness';
            pillarKey = 'trust';
          }

          return {
            id: c.id,
            message: c.message,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || 'Revisa este aspecto para fortalecer la evaluación de calidad de la página.',
            pillarName,
            pillarKey
          };
        });
      },

      get totalProblemsCount() {
        return this.priorityProblems.length;
      },

      // ─────────────────────────────────────────────
      // CONTEXTUAL CHECK DETAILS / METADATA HELPERS
      // ─────────────────────────────────────────────
      getCheckContextDetails(checkId) {
        const d = this.details;
        if (!d) return null;

        if (checkId === 'eeat_content_depth' && d.content_depth) {
          return {
            type: 'depth',
            words: d.content_depth.word_count || 0,
            headings: d.content_depth.headings_count || 0
          };
        }

        if (checkId === 'eeat_trusted_citations' && d.trusted_citations) {
          return {
            type: 'citations',
            outboundCount: d.trusted_citations.outbound_count || 0,
            citations: d.trusted_citations.found_citations || []
          };
        }

        if (checkId === 'eeat_sameas_links' && Array.isArray(d.sameas_links)) {
          return {
            type: 'sameas',
            links: d.sameas_links
          };
        }

        if (checkId === 'eeat_review_signals' && d.review_signals) {
          return {
            type: 'reviews',
            schema: !!d.review_signals.has_review_schema,
            stars: !!d.review_signals.has_star_ratings,
            testimonials: !!d.review_signals.has_testimonials
          };
        }

        return null;
      },

      // ─────────────────────────────────────────────
      // ACTIONS & NAVIGATION
      // ─────────────────────────────────────────────
      togglePillar(key) {
        this.expandedPillars[key] = !this.expandedPillars[key];
      },

      openPillar(key) {
        this.expandedPillars[key] = true;
        const el = document.getElementById('baloa-eeat-accordion-' + key);
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      },

      handleProblemClick(problem) {
        if (problem && problem.pillarKey) {
          this.openPillar(problem.pillarKey);
        }
      },

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      },

      reanalyze() {
        if (this.loading) return;
        this._localLoading = true;
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('eeat');
        } else if (this.admin && typeof this.admin.runScan === 'function') {
          this.admin.runScan();
        } else {
          const scanBtn = document.getElementById('baloa-run-scan-btn') || document.querySelector('.btn-scan-trigger') || document.getElementById('baloa-analyze-btn-dash');
          if (scanBtn) scanBtn.click();
        }
        setTimeout(() => {
          this._localLoading = false;
        }, 1500);
      },

      openAnalyzedPage() {
        if (this.analyzedUrl) {
          window.open(this.analyzedUrl, '_blank', 'noopener,noreferrer');
        }
      },

      solveProblem(problem, triggerEl) {
        const checkId = typeof problem === 'object' ? (problem?.id || problem?.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.analyzedUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'eeat';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'eeat';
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
      }
    };
  }

  // Register globally and with Alpine
  window.baloaEEATModule = baloaEEATComponent;

  function registerBaloaEEAT() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaEEATModule', baloaEEATComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaEEAT);
  if (typeof Alpine !== 'undefined') {
    registerBaloaEEAT();
  }
})();
