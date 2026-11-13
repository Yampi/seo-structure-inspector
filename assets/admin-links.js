/**
 * Baloa Structure Auditor for SEO - Links Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, 4-metric KPI summary, proportional distribution)
 * - Action First (Priority issues with direct Review / AutoFix actions)
 * - Progressive Disclosure (Sample lists -> Expand all -> Link Detail Card -> Collapsible technical table)
 * - Pure diagnostic & connectivity analyzer (Never a multi-page crawler)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaLinksComponent() {
    return {
      // UI / Interaction State
      showAllInternal: false,
      showAllExternal: false,
      showTechDetails: false,
      showProDetails: true,
      showErrorDetails: false,
      selectedLinkDetail: null,
      techFilter: 'all', // 'all' | 'internal' | 'external' | 'broken' | 'redirect'
      linksSearchTerm: '',
      linksActiveTab: 'all', // 'all' | 'internal' | 'external' | 'empty_anchor' | 'problematic'
      _localLoading: false,

      init() {
        const handleLinksNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('broken')) {
            this.showTechDetails = true;
            this.techFilter = 'broken';
          } else if (idLower.includes('internal')) {
            this.showAllInternal = true;
            this.techFilter = 'internal';
          } else if (idLower.includes('external')) {
            this.showAllExternal = true;
            this.techFilter = 'external';
          } else if (idLower.includes('redirect')) {
            this.showTechDetails = true;
            this.techFilter = 'redirect';
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'links') {
            handleLinksNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'links' && this.admin.state.selectedProblemId) {
          handleLinksNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'links');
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.links) {
            return window.baloa.analyzerData.links;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.links || null;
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
        const broken = this.brokenCount;
        const crits = this.criticalCount;
        const warns = this.warningCount;

        if (s === null) {
          return 'Ejecuta un análisis para auditar la conectividad, enlaces internos, salientes y canonical de tu página.';
        }
        if (broken > 0) {
          return `Se detectaron ${broken} enlace(s) roto(s) que dañan la experiencia de usuario y el rastreo de los motores de búsqueda.`;
        }
        if (crits > 0) {
          return `Se detectaron ${crits} problema(s) crítico(s) en la estructura y enlazado de esta página.`;
        }
        if (warns > 0) {
          return `La estructura de enlaces es funcional, pero existen ${warns} oportunidad(es) de optimización en textos ancla o distribución.`;
        }
        return 'Tu página cuenta con una arquitectura de enlaces saludable, textos ancla descriptivos y canonical correctamente configurado.';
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

      // ─────────────────────────────────────────────
      // LINKS DATA & QUANTITIES
      // ─────────────────────────────────────────────
      get linksData() {
        return this.details.links || {};
      },

      get internalCount() {
        return typeof this.linksData.internal_count === 'number' ? this.linksData.internal_count : 0;
      },

      get externalCount() {
        return typeof this.linksData.external_count === 'number' ? this.linksData.external_count : 0;
      },

      get notextCount() {
        return typeof this.linksData.notext_count === 'number' ? this.linksData.notext_count : 0;
      },

      get nofollowCount() {
        return typeof this.linksData.nofollow_count === 'number' ? this.linksData.nofollow_count : 0;
      },

      get internalSamples() {
        return Array.isArray(this.linksData.internal_sample) ? this.linksData.internal_sample : [];
      },

      get externalSamples() {
        return Array.isArray(this.linksData.external_sample) ? this.linksData.external_sample : [];
      },

      get notextSamples() {
        return Array.isArray(this.linksData.notext_sample) ? this.linksData.notext_sample : [];
      },

      get totalLinksCount() {
        return this.internalCount + this.externalCount;
      },

      get inventoryLinks() {
        const list = [];
        const seen = new Set();

        const addLink = (item, defaultType) => {
          if (!item) return;
          const href = item.href || item.url || '';
          const text = item.text !== undefined ? String(item.text).trim() : '';
          const key = href + ':::' + text;
          if (seen.has(key)) return;
          seen.add(key);

          const isInternal = item.type === 'internal' || defaultType === 'internal';
          const isEmptyAnchor = !text;
          const brokenInfo = this.brokenResults.find(b => b.url === href);

          list.push({
            href: href,
            text: text,
            type: isInternal ? 'internal' : 'external',
            isEmptyAnchor: isEmptyAnchor,
            isBroken: brokenInfo ? brokenInfo.isBroken : false,
            isRedirect: brokenInfo ? brokenInfo.isRedirect : false,
            statusCode: brokenInfo ? brokenInfo.statusCode : null,
            badgeClass: brokenInfo ? brokenInfo.badgeClass : (isInternal ? 'status-good' : 'status-pass'),
            rel: item.rel || (item.isNofollow ? 'nofollow' : 'dofollow')
          });
        };

        this.internalSamples.forEach(item => addLink(item, 'internal'));
        this.externalSamples.forEach(item => addLink(item, 'external'));
        this.notextSamples.forEach(item => addLink(item, 'internal'));
        this.problematicLinksList.forEach(item => addLink({ href: item.url, text: item.label, type: 'external' }, 'external'));

        return list;
      },

      get filteredInventoryLinks() {
        const search = (this.linksSearchTerm || '').toLowerCase().trim();
        const tab = this.linksActiveTab;

        return this.inventoryLinks.filter(item => {
          if (tab === 'internal' && item.type !== 'internal') return false;
          if (tab === 'external' && item.type !== 'external') return false;
          if (tab === 'empty_anchor' && !item.isEmptyAnchor) return false;
          if (tab === 'problematic' && !item.isBroken && !item.isRedirect) return false;

          if (search) {
            const matchesHref = item.href.toLowerCase().includes(search);
            const matchesText = item.text.toLowerCase().includes(search);
            return matchesHref || matchesText;
          }
          return true;
        });
      },

      // ─────────────────────────────────────────────
      // CANONICAL STATE
      // ─────────────────────────────────────────────
      get canonicalUrl() {
        return typeof this.details.canonical === 'string' ? this.details.canonical.trim() : '';
      },

      get canonicalState() {
        const canonical = this.canonicalUrl;
        const pageUrl = this.analyzedUrl;

        if (!canonical) {
          return {
            status: 'bad',
            label: '✕ Ausente',
            badgeClass: 'status-bad',
            desc: 'No se detectó ninguna etiqueta <link rel="canonical"> en el HTML de la página.',
            isSelf: false,
            hasCanonical: false
          };
        }

        const cleanCanonical = canonical.replace(/\/+$/, '').toLowerCase();
        const cleanPage = pageUrl.replace(/\/+$/, '').toLowerCase();
        const isSelf = cleanCanonical === cleanPage;

        if (isSelf) {
          return {
            status: 'good',
            label: '✓ Correcto (Auto-referencial)',
            badgeClass: 'status-good',
            desc: 'La URL canónica coincide perfectamente con la dirección de esta página.',
            isSelf: true,
            hasCanonical: true
          };
        }

        return {
          status: 'warn',
          label: '⚠ Apunta a URL diferente',
          badgeClass: 'status-warn',
          desc: 'La URL canónica declara otra dirección como la versión preferida para indexación.',
          isSelf: false,
          hasCanonical: true
        };
      },

      // ─────────────────────────────────────────────
      // BROKEN LINKS & REDIRECTIONS (REAL DATA)
      // ─────────────────────────────────────────────
      get brokenData() {
        return this.details.broken_links || null;
      },

      get brokenResults() {
        const raw = this.brokenData && Array.isArray(this.brokenData.results) ? this.brokenData.results : [];
        return raw.map(r => {
          const status = typeof r.status_code === 'number' ? r.status_code : null;
          const type = r.type || (status && status >= 300 && status < 400 ? 'redirect' : (status && status >= 400 ? 'broken' : 'ok'));
          
          let badgeText = status ? String(status) : 'Timeout';
          let badgeClass = 'status-pass';
          let label = 'Correcto';

          if (type === 'broken') {
            badgeClass = 'status-bad';
            label = status === 404 ? '404 No encontrada' : (status ? `${status} Error HTTP` : 'Error de conexión');
          } else if (type === 'redirect') {
            badgeClass = 'status-warn';
            label = status ? `${status} Redirección` : 'Redirección';
          } else if (type === 'timeout') {
            badgeClass = 'status-warn';
            label = 'Timeout (Sin respuesta)';
          }

          return {
            url: r.url || '',
            statusCode: status,
            type: type,
            error: r.error || '',
            badgeText: badgeText,
            badgeClass: badgeClass,
            label: label,
            isBroken: type === 'broken',
            isRedirect: type === 'redirect',
            isTimeout: type === 'timeout',
            isOk: type === 'ok'
          };
        });
      },

      get brokenCount() {
        const brokenInResults = this.brokenResults.filter(r => r.isBroken).length;
        if (brokenInResults > 0) return brokenInResults;
        const check = this.checks.find(c => c.id === 'links_broken_check' && (c.severity === 'error' || c.severity === 'critical'));
        return check && check.context && typeof check.context.broken_count === 'number' ? check.context.broken_count : 0;
      },

      get redirectCount() {
        const redirInResults = this.brokenResults.filter(r => r.isRedirect).length;
        if (redirInResults > 0) return redirInResults;
        const check = this.checks.find(c => c.id === 'links_redirect_check');
        return check && check.context && typeof check.context.redirect_count === 'number' ? check.context.redirect_count : 0;
      },

      get timeoutCount() {
        const timeoutInResults = this.brokenResults.filter(r => r.isTimeout).length;
        if (timeoutInResults > 0) return timeoutInResults;
        const check = this.checks.find(c => c.id === 'links_timeout_check');
        return check && check.context && typeof check.context.timeout_count === 'number' ? check.context.timeout_count : 0;
      },

      get hasBrokenSection() {
        return this.brokenCount > 0 || this.redirectCount > 0 || this.timeoutCount > 0 || (this.brokenResults && this.brokenResults.length > 0);
      },

      get problematicLinksList() {
        return this.brokenResults.filter(r => r.isBroken || r.isRedirect || r.isTimeout);
      },

      // ─────────────────────────────────────────────
      // PROPORTIONAL DISTRIBUTION
      // ─────────────────────────────────────────────
      get distributionBars() {
        const total = this.totalLinksCount;
        if (total === 0) {
          return { internalPercent: 50, externalPercent: 50 };
        }
        const intPct = Math.round((this.internalCount / total) * 100);
        const extPct = 100 - intPct;
        return { internalPercent: intPct, externalPercent: extPct };
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (REQUIERE ATENCIÓN)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const issues = this.checks.filter(c => c.severity === 'error' || c.severity === 'critical' || c.severity === 'warning');

        // Sort priority: 1. Broken links / timeouts, 2. Canonical, 3. No anchor / Nofollow / Internal count, 4. External / Pro
        const orderMap = {
          'links_broken_check': 1,
          'links_canonical': 2,
          'links_no_anchor_text': 3,
          'links_internal_nofollow': 4,
          'links_internal_count': 5,
          'links_timeout_check': 6,
          'links_redirect_check': 7,
          'links_external_count': 8,
          'links_equity_loss': 9,
          'links_anchor_diversity': 10
        };

        const sorted = [...issues].sort((a, b) => {
          const rankA = orderMap[a.id] || 50;
          const rankB = orderMap[b.id] || 50;
          return rankA - rankB;
        });

        return sorted.slice(0, 5).map(c => {
          const isCrit = c.severity === 'error' || c.severity === 'critical';
          const sevKey = isCrit ? 'critical' : 'warning';
          const sevLabel = isCrit ? 'Crítico' : 'Advertencia';

          let title = c.message || c.id;
          if (c.id === 'links_broken_check') title = `Enlaces rotos detectados (${c.context?.broken_count || 'Varios'})`;
          else if (c.id === 'links_canonical') title = 'Problema en la configuración de la URL Canónica';
          else if (c.id === 'links_no_anchor_text') title = `Enlaces sin texto ancla (${c.context?.count || 'Detectados'})`;
          else if (c.id === 'links_internal_nofollow') title = `Enlaces internos con atributo nofollow (${c.context?.count || 'Detectados'})`;
          else if (c.id === 'links_internal_count') title = 'Cantidad insuficiente de enlaces internos';
          else if (c.id === 'links_external_count') title = 'Ausencia de enlaces externos a fuentes de referencia';
          else if (c.id === 'links_redirect_check') title = `Redirecciones intermedias detectadas (${c.context?.redirect_count || 'Varios'})`;
          else if (c.id === 'links_timeout_check') title = 'Enlaces con tiempo de respuesta excedido (Timeout)';
          else if (c.id === 'links_equity_loss') title = 'Fuga de autoridad por enlaces dofollow salientes';
          else if (c.id === 'links_anchor_diversity') title = 'Sobre-optimización repetitiva de textos ancla';

          const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
            ? this.admin.getProblemResolutionState(c, this.analyzedUrl)
            : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

          return {
            id: c.id,
            title: title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Revisa la configuración de este enlace para optimizar la estructura.',
            hasAutofix: resState.canExecute,
            supportsAutofix: !!c.supports_autofix,
            resolutionState: resState,
            context: c.context || {},
            module: 'links',
            url: this.analyzedUrl
          };
        });
      },

      get totalProblemsCount() {
        return this.criticalCount + this.warningCount;
      },

      // ─────────────────────────────────────────────
      // PRO INSIGHTS (IF AVAILABLE)
      // ─────────────────────────────────────────────
      get proDetails() {
        const d = this.details;
        if (!d.equity_stats && !d.anchor_texts) return null;

        const equity = d.equity_stats || {};
        const anchors = d.anchor_texts || {};
        const anchorList = Object.entries(anchors)
          .map(([text, count]) => ({ text, count }))
          .sort((a, b) => b.count - a.count)
          .slice(0, 8);

        return {
          internalDofollow: equity.internal_dofollow || 0,
          externalDofollow: equity.external_dofollow || 0,
          totalEquity: equity.total || 0,
          topAnchors: anchorList,
          hasOveroptimization: anchorList.some(a => a.count > 10 && a.text.split(' ').length > 2)
        };
      },

      // ─────────────────────────────────────────────
      // ALL TECHNICAL LINKS TABLE (DISCOVERY)
      // ─────────────────────────────────────────────
      get allTechnicalLinks() {
        const list = [];
        const seenUrls = new Set();

        // 1. Broken / tested URLs
        this.brokenResults.forEach(r => {
          if (r.url && !seenUrls.has(r.url)) {
            seenUrls.add(r.url);
            list.push({
              url: r.url,
              text: '—',
              type: r.isBroken ? 'broken' : (r.isRedirect ? 'redirect' : 'external'),
              typeLabel: r.isBroken ? 'Roto' : (r.isRedirect ? 'Redirección' : 'Comprobado'),
              statusCode: r.statusCode,
              statusBadge: r.label,
              statusClass: r.badgeClass
            });
          }
        });

        // 2. Internal samples
        this.internalSamples.forEach(l => {
          if (l.href && !seenUrls.has(l.href)) {
            seenUrls.add(l.href);
            list.push({
              url: l.href,
              text: l.text || 'Sin texto',
              type: 'internal',
              typeLabel: 'Interno',
              statusCode: 200,
              statusBadge: 'OK',
              statusClass: 'status-pass'
            });
          }
        });

        // 3. External samples
        this.externalSamples.forEach(l => {
          if (l.href && !seenUrls.has(l.href)) {
            seenUrls.add(l.href);
            list.push({
              url: l.href,
              text: l.text || 'Sin texto',
              type: 'external',
              typeLabel: 'Externo',
              statusCode: null,
              statusBadge: 'Saliente',
              statusClass: 'status-default'
            });
          }
        });

        // 4. Notext samples
        this.notextSamples.forEach(l => {
          if (l.href && !seenUrls.has(l.href)) {
            seenUrls.add(l.href);
            list.push({
              url: l.href,
              text: 'Sin texto ancla',
              type: l.type || 'internal',
              typeLabel: l.type === 'external' ? 'Externo' : 'Interno',
              statusCode: null,
              statusBadge: '⚠ Sin texto',
              statusClass: 'status-warn'
            });
          }
        });

        return list;
      },

      get filteredTechnicalLinks() {
        const filter = this.techFilter;
        if (filter === 'all') return this.allTechnicalLinks;
        if (filter === 'internal') return this.allTechnicalLinks.filter(l => l.type === 'internal');
        if (filter === 'external') return this.allTechnicalLinks.filter(l => l.type === 'external');
        if (filter === 'broken') return this.allTechnicalLinks.filter(l => l.type === 'broken');
        if (filter === 'redirect') return this.allTechnicalLinks.filter(l => l.type === 'redirect');
        return this.allTechnicalLinks;
      },

      // ─────────────────────────────────────────────
      // HELPER: EXTRACT DOMAIN
      // ─────────────────────────────────────────────
      extractDomain(url) {
        try {
          const u = new URL(url);
          return u.hostname;
        } catch (e) {
          return url.replace(/^https?:\/\//i, '').split('/')[0] || url;
        }
      },

      // ─────────────────────────────────────────────
      // ACTIONS & INTERACTIONS
      // ─────────────────────────────────────────────
      reanalyze() {
        if (this.loading) return;
        this._localLoading = true;
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('links');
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
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'links';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'links';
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
      },

      openLinkDetail(link) {
        this.selectedLinkDetail = {
          text: link.text || 'Sin texto descriptivo',
          href: link.href || link.url || '',
          type: link.type || (link.href && link.href.includes(this.parsedDomain) ? 'internal' : 'external'),
          domain: this.extractDomain(link.href || link.url || ''),
          rel: link.rel || (link.isNofollow ? 'nofollow' : 'dofollow'),
          statusCode: link.statusCode || null,
          statusLabel: link.label || (link.statusCode ? String(link.statusCode) : 'Detectado en página')
        };
      },

      closeLinkDetail() {
        this.selectedLinkDetail = null;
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

      toggleAllInternal() {
        this.showAllInternal = !this.showAllInternal;
      },

      toggleAllExternal() {
        this.showAllExternal = !this.showAllExternal;
      }
    };
  }

  // Register on window and Alpine
  window.baloaLinksModule = baloaLinksComponent;

  function registerBaloaLinks() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaLinksModule', baloaLinksComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaLinks);
  if (typeof Alpine !== 'undefined') {
    registerBaloaLinks();
  }
})();
