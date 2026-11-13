/**
 * Baloa Structure Auditor for SEO - AEO Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, Tier level, 4-metric KPI summary, Evidence Coverage Ratio)
 * - Action First (Priority issues with direct resolution integration)
 * - Progressive Disclosure (Claims & Evidence Matrix, RAG AI Simulator, Chunking audit, Tech accordion)
 * - Answerability & Evidence Engine (Claims extraction, Primary source grounding, and Safe citation copy)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaAEOComponent() {
    return {
      // UI / Interaction State
      activeTab: 'claims', // 'claims' | 'simulator' | 'chunking' | 'glossary'
      claimFilter: 'all',  // 'all' | 'unbacked' | 'partial' | 'backed'
      claimSearchTerm: '',
      showTechDetails: false,
      showContentSelector: false,
      contentTab: 'current', // 'current' | 'posts' | 'pages'
      contentSearchTerm: '',
      contentItems: { posts: [], pages: [] },
      loadingContentItems: false,
      selectedContent: null,
      toastMessage: '',
      _localLoading: false,
      sourcingData: {
        total_claims: 0,
        backed_count: 0,
        partial_count: 0,
        unbacked_count: 0,
        coverage_ratio: 100,
        claims: [],
        sources: [],
        glossary_matches: [],
        market_detected: 'Global',
        summary: ''
      },

      init() {
        this.syncSourcingData();
        const handleAeoNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('chunk')) {
            this.activeTab = 'chunking';
          } else if (idLower.includes('glossary') || idLower.includes('term')) {
            this.activeTab = 'glossary';
          } else if (idLower.includes('simulator') || idLower.includes('snippet') || idLower.includes('answer')) {
            this.activeTab = 'simulator';
          } else {
            this.activeTab = 'claims';
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'aeo') {
            handleAeoNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'aeo' && this.admin.state.selectedProblemId) {
          handleAeoNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'aeo');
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
        return !!(raw && raw.error && !raw.checks);
      },

      get errorMessage() {
        const raw = this.rawModuleData;
        return raw && raw.error ? String(raw.error) : '';
      },

      get rawModuleData() {
        if (!this.admin || !this.admin.state || !this.admin.state.lastDashboardResult) {
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.aeo) {
            return window.baloa.analyzerData.aeo;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.aeo || null;
      },

      get checks() {
        const data = this.rawModuleData;
        return (data && Array.isArray(data.checks)) ? data.checks : [];
      },

      get details() {
        const data = this.rawModuleData;
        return (data && data.details) ? data.details : {};
      },

      get mainDashboardUrl() {
        const input = document.getElementById('baloa-url-input');
        return input ? input.value : (window.BALOA?.post_url || window.location.href);
      },

      get currentDomain() {
        try {
          const u = new URL(this.contentInfo.url || this.mainDashboardUrl || 'https://tudominio.com');
          return u.hostname;
        } catch (e) {
          return 'tudominio.com';
        }
      },

      get contentInfo() {
        if (this.selectedContent) {
          return {
            title: this.selectedContent.title,
            url: this.selectedContent.url,
            typeBadge: this.selectedContent.type === 'page' ? 'Página' : 'Entrada'
          };
        }
        return {
          title: window.BALOA?.post_title || 'Página actual',
          url: this.mainDashboardUrl,
          typeBadge: 'URL'
        };
      },

      // ─────────────────────────────────────────────
      // SCORES & METRICS
      // ─────────────────────────────────────────────
      get aeoScore() {
        const raw = this.rawModuleData;
        if (raw && typeof raw.score === 'number') {
          return Math.round(raw.score);
        }
        const coverage = this.coverageRatio;
        const chunking = this.chunkabilityRatio;
        const qaBonus = this.qaCount > 0 ? 10 : 0;
        const speakableBonus = this.hasSpeakable ? 10 : 0;
        const calculated = Math.round((coverage * 0.45) + (chunking * 0.35) + qaBonus + speakableBonus);
        return Math.min(100, Math.max(0, calculated));
      },

      get scoreText() {
        return String(this.aeoScore);
      },

      get gaugeProgressStyle() {
        const circumference = 426;
        const pct = Math.min(100, Math.max(0, this.aeoScore));
        const offset = circumference - (pct / 100) * circumference;
        const color = pct >= 85 ? '#10b981' : (pct >= 65 ? '#3b82f6' : (pct >= 40 ? '#f59e0b' : '#ef4444'));
        return `stroke-dasharray: ${circumference}; stroke-dashoffset: ${offset}; stroke: ${color};`;
      },

      get tierLabel() {
        const score = this.aeoScore;
        if (score >= 85) return 'Excelente';
        if (score >= 65) return 'Bueno';
        if (score >= 40) return 'Mejorable';
        return 'Crítico';
      },

      get tierClass() {
        const score = this.aeoScore;
        if (score >= 85) return 'tier-excellent';
        if (score >= 65) return 'tier-good';
        if (score >= 40) return 'tier-average';
        return 'tier-critical';
      },

      get heroSummaryText() {
        if (this.unbackedCount > 0) {
          return `Detectamos ${this.unbackedCount} afirmación(es) factuales sin respaldo que podrían reducir tu citabilidad en Google AI Overviews y Perplexity.`;
        }
        return 'Excelente estructura factual: las afirmaciones clave cuentan con respaldo y respuestas directas para motores de IA.';
      },

      // ─────────────────────────────────────────────
      // KPIS
      // ─────────────────────────────────────────────
      get criticalCount() {
        return this.checks.filter(c => c.severity === 'error' || c.severity === 'critical').length;
      },

      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning').length;
      },

      get auditedCount() {
        return this.checks.length || this.claimsCount || 0;
      },

      get coverageRatio() {
        return this.sourcingData.coverage_ratio !== undefined ? this.sourcingData.coverage_ratio : 100;
      },

      get claimsCount() {
        return this.sourcingData.total_claims || (this.claimsList ? this.claimsList.length : 0);
      },

      get unbackedCount() {
        return this.sourcingData.unbacked_count || 0;
      },

      get partialCount() {
        return this.sourcingData.partial_count || 0;
      },

      get backedCount() {
        return this.sourcingData.backed_count || 0;
      },

      get chunkabilityRatio() {
        const rag = this.details.rag_chunkability;
        return rag && typeof rag.ratio === 'number' ? rag.ratio : 0;
      },

      get totalHeadings() {
        const rag = this.details.rag_chunkability;
        return rag && typeof rag.total_headings === 'number' ? rag.total_headings : 0;
      },

      get wellChunkedHeadings() {
        const rag = this.details.rag_chunkability;
        return rag && typeof rag.well_chunked === 'number' ? rag.well_chunked : 0;
      },

      get sourcesCount() {
        return (this.sourcingData.sources || []).length;
      },

      get hasSpeakable() {
        return !!this.details.has_speakable_schema;
      },

      get qaCount() {
        const qa = this.details.qa_pairs;
        return Array.isArray(qa) ? qa.length : 0;
      },

      get factTablesCount() {
        return this.details.tables_count || 0;
      },

      // ─────────────────────────────────────────────
      // LISTS & FILTERING
      // ─────────────────────────────────────────────
      get claimsList() {
        return this.sourcingData.claims || [];
      },

      get primarySourcesList() {
        return this.sourcingData.sources || [];
      },

      get glossaryList() {
        return this.sourcingData.glossary_matches || [];
      },

      get filteredClaims() {
        let list = this.claimsList;
        if (this.claimFilter === 'unbacked') {
          list = list.filter(c => c.verification_status === 'unbacked');
        } else if (this.claimFilter === 'partial') {
          list = list.filter(c => c.verification_status === 'partially_backed');
        } else if (this.claimFilter === 'backed') {
          list = list.filter(c => c.verification_status === 'backed');
        }

        if (this.claimSearchTerm.trim()) {
          const q = this.claimSearchTerm.toLowerCase();
          list = list.filter(c => (c.text || '').toLowerCase().includes(q) || (c.type_label || '').toLowerCase().includes(q));
        }

        return list;
      },

      get priorityProblems() {
        return this.checks.filter(c => c.severity === 'error' || c.severity === 'warning').map(c => ({
          id: c.id,
          severity: c.severity,
          severityLabel: c.severity === 'error' ? 'Crítico' : 'Advertencia',
          message: c.message,
          recommendation: c.recommendation || ''
        }));
      },

      get simulatedAiAnswer() {
        if (this.claimsList.length > 0) {
          const firstClaim = this.claimsList[0].text;
          return `De acuerdo con la información analizada, ${firstClaim.toLowerCase().replace(/[.]$/, '')} [1]. Asimismo, las fuentes normativas y científicas del sector confirman estos parámetros [2].`;
        }
        return 'Los motores de IA sintetizarán el resumen ejecutivo (TL;DR) colocado en las primeras 50 palabras tras el encabezado principal [1].';
      },

      get filteredContentItems() {
        const items = this.contentTab === 'posts' ? (this.contentItems.posts || []) : (this.contentItems.pages || []);
        if (!this.contentSearchTerm.trim()) return items;
        const q = this.contentSearchTerm.toLowerCase();
        return items.filter(it => it.title.toLowerCase().includes(q) || it.url.toLowerCase().includes(q));
      },

      // ─────────────────────────────────────────────
      // ACTIONS & SOURCING SYNC
      // ─────────────────────────────────────────────
      syncSourcingData() {
        if (this.details.smart_sourcing && Array.isArray(this.details.smart_sourcing.claims)) {
          this.sourcingData = this.details.smart_sourcing;
        } else {
          this.fetchSmartSourcing();
        }
      },

      fetchSmartSourcing() {
        const url = this.contentInfo.url || this.mainDashboardUrl;
        if (!url) return;

        const nonce = window.BALOA?.nonce || (window.baloaSettings && window.baloaSettings.nonce ? window.baloaSettings.nonce : '');
        const ajaxUrl = window.BALOA?.ajax_url || window.ajaxurl || '/wp-admin/admin-ajax.php';

        jQuery.ajax({
          url: ajaxUrl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'baloa_structure_auditor_seo_get_smart_sourcing',
            nonce: nonce,
            url: url
          },
          success: (res) => {
            if (res && res.success && res.data) {
              this.sourcingData = res.data;
            }
          }
        });
      },

      handleProblemClick(problem) {
        if (problem.id.includes('claim') || problem.id.includes('sourcing')) {
          this.activeTab = 'claims';
          this.claimFilter = 'unbacked';
        } else if (problem.id.includes('chunk')) {
          this.activeTab = 'chunking';
        } else {
          this.activeTab = 'claims';
        }
      },

      copyCitation(claim, source) {
        const phrase = (claim.text || '').replace(/[.]$/, '');
        const citation = `${phrase} [${source.source_name || '1'}] (${source.source_url}).`;
        this.copyToClipboard(citation, 'Cita con referencia');
      },

      copyAnchorLink(source) {
        const html = `<a href="${source.source_url}" target="_blank" rel="noopener noreferrer">${source.suggested_anchor || source.source_name}</a>`;
        this.copyToClipboard(html, 'Enlace HTML');
      },

      copyToClipboard(text, label) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(() => {
            this.showToast(`✓ ${label} copiado al portapapeles`);
          });
        } else {
          const ta = document.createElement('textarea');
          ta.value = text;
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          document.body.removeChild(ta);
          this.showToast(`✓ ${label} copiado al portapapeles`);
        }
      },

      showToast(msg) {
        this.toastMessage = msg;
        setTimeout(() => {
          this.toastMessage = '';
        }, 2600);
      },

      // ─────────────────────────────────────────────
      // CONTENT SWITCHER & RE-ANALYZE
      // ─────────────────────────────────────────────
      toggleContentSelector() {
        this.showContentSelector = !this.showContentSelector;
      },

      selectCurrentUrl() {
        this.selectedContent = null;
        this.showContentSelector = false;
        this.reanalyze();
      },

      selectContentItem(item) {
        this.selectedContent = item;
        this.showContentSelector = false;

        const input = document.getElementById('baloa-url-input');
        if (input && item.url) {
          input.value = item.url;
        }

        this.reanalyze();
      },

      fetchContentItems(type) {
        this.contentTab = type;
        if (this.contentItems[type] && this.contentItems[type].length > 0) return;

        this.loadingContentItems = true;
        const nonce = window.BALOA?.nonce || '';
        const ajaxUrl = window.BALOA?.ajax_url || window.ajaxurl || '/wp-admin/admin-ajax.php';

        jQuery.ajax({
          url: ajaxUrl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'baloa_structure_auditor_seo_get_content_items',
            nonce: nonce,
            post_type: type === 'pages' ? 'page' : 'post'
          },
          success: (res) => {
            this.loadingContentItems = false;
            if (res && res.success && Array.isArray(res.data)) {
              this.contentItems[type] = res.data;
            }
          },
          error: () => {
            this.loadingContentItems = false;
          }
        });
      },

      reanalyze() {
        const btnDash = document.getElementById('baloa-analyze-btn-dash');
        if (btnDash) {
          btnDash.click();
        } else if (this.admin && typeof this.admin.triggerAnalysis === 'function') {
          this.admin.triggerAnalysis();
        } else {
          this.fetchSmartSourcing();
        }
      },

      solveProblem(problem, triggerEl) {
        if (!problem) return;
        const checkId = typeof problem === 'object' ? (problem.id || problem.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const url = (typeof problem === 'object' && problem.url) ? problem.url : (this.contentInfo?.url || this.mainDashboardUrl);
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, url) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'aeo';
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'aeo';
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
      }
    };
  }

  window.baloaAEOModule = baloaAEOComponent;

  if (window.Alpine) {
    window.Alpine.data('baloaAEOModule', baloaAEOComponent);
  } else {
    document.addEventListener('alpine:init', function() {
      window.Alpine.data('baloaAEOModule', baloaAEOComponent);
    });
  }
})();
