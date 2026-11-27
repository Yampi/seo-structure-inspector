/**
 * Baloa Structure Auditor for SEO - LLMs & AI Visibility Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero AI score gauge, llms.txt status, Crawler matrix, Citation score)
 * - Action First (Priority issues with direct resolution integration)
 * - Progressive Disclosure (Crawlers list, Template generator, Citation density breakdown, Tech accordion)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, Alpine */
(function() {
  'use strict';

  function baloaLLMsComponent() {
    return {
      showTechDetails: false,
      copiedTemplate: false,
      copiedDirectives: false,
      _localLoading: false,
      publishingLlms: false,
      publishingLlmsFull: false,
      togglingCrawler: null,
      editingLlms: false,
      editingLlmsFull: false,
      customLlmsContent: '',
      customLlmsFullContent: '',
      llmsPublishedVirtually: false,
      hasPhysicalLlms: false,
      feedbackMessage: '',
      feedbackType: 'success',

      init() {
        const handleLlmsNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('robot') || idLower.includes('crawler') || idLower.includes('directive')) {
            this.showTechDetails = true;
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && (e.detail.module === 'llms' || e.detail.module === 'geo')) {
            handleLlmsNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && (this.admin.state.activeModule === 'llms' || this.admin.state.activeModule === 'geo') && this.admin.state.selectedProblemId) {
          handleLlmsNav(this.admin.state.selectedProblemId);
        }
        this.customLlmsContent = this.details.llms_preview || this.suggestedLlmsContent;
        if (this.details && this.details.has_physical_llms !== undefined) {
          this.hasPhysicalLlms = !!this.details.has_physical_llms;
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'llms');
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.llms) {
            return window.baloa.analyzerData.llms;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.llms || null;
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

      get currentDomain() {
        try {
          const u = new URL(this.analyzedUrl || window.location.href);
          return u.hostname;
        } catch (e) {
          return 'tudominio.com';
        }
      },

      // ─────────────────────────────────────────────
      // SCORE & HERO
      // ─────────────────────────────────────────────
      get aiScore() {
        if (this.admin && typeof this.admin.calculateCombinedAiScore === 'function' && this.admin.state?.lastDashboardResult) {
          const combined = this.admin.calculateCombinedAiScore(this.admin.state.lastDashboardResult);
          if (combined !== null) return combined;
        }
        const raw = this.rawModuleData;
        if (raw && typeof raw.score === 'number') {
          return Math.round(raw.score);
        }
        return null;
      },

      get scoreText() {
        const score = this.aiScore;
        return score === null ? '—' : String(score);
      },

      get gaugeProgressStyle() {
        const circumference = 426;
        const score = this.aiScore ?? 0;
        const pct = Math.min(100, Math.max(0, score));
        const offset = circumference - (pct / 100) * circumference;
        let color = '#64748b';
        if (this.aiScore !== null) {
          color = pct >= 80 ? '#10b981' : (pct >= 50 ? '#f59e0b' : '#ef4444');
        }
        return `stroke-dasharray: ${circumference}; stroke-dashoffset: ${offset}; stroke: ${color};`;
      },

      get tierLabel() {
        const score = this.aiScore;
        if (score === null) return 'Sin datos';
        if (score >= 80) return 'Excelente';
        if (score >= 50) return 'Bueno';
        return 'Mejorable';
      },

      get tierClass() {
        const score = this.aiScore;
        if (score === null) return 'tier-pending';
        if (score >= 80) return 'tier-excellent';
        if (score >= 50) return 'tier-good';
        return 'tier-critical';
      },

      get heroSummaryText() {
        const score = this.aiScore;
        if (score === null) {
          return 'Ejecuta un análisis para auditar la visibilidad de tu sitio ante ChatGPT, Perplexity, Claude y Gemini.';
        }
        if (score >= 80) {
          return 'Excelente visibilidad para IA: los agentes y crawlers tienen acceso sin fricción y tu contenido cuenta con alta densidad de citación.';
        }
        if (score >= 50) {
          return 'Tu web cuenta con visibilidad básica para IA, pero optimizar llms.txt o desbloquear bots aumentará significativamente tus menciones.';
        }
        return 'Visibilidad IA reducida: faltan archivos de protocolo o existen bloqueos en robots.txt que impiden que los modelos de lenguaje citen tu contenido.';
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
        return this.checks.length || 0;
      },

      // ─────────────────────────────────────────────
      // AI PROTOCOL FILES (llms.txt / llms-full.txt)
      // ─────────────────────────────────────────────
      get llmsFound() {
        return !!this.details.llms_found;
      },

      get llmsFullFound() {
        return !!this.details.llms_full_found;
      },

      get llmsPreview() {
        return this.details.llms_preview || '';
      },

      get robotsFound() {
        return !!this.details.robots_found;
      },

      get llmsStructureChecks() {
        const chks = [
          { id: 'llms_has_h1', label: 'Título H1 con nombre del sitio' },
          { id: 'llms_has_description', label: 'Descripción general del contenido' },
          { id: 'llms_has_sections', label: 'Secciones temáticas H2' },
          { id: 'llms_has_links', label: 'Enlaces en formato Markdown' },
          { id: 'llms_length', label: 'Longitud y contexto suficientes' }
        ];
        return chks.map(item => {
          const found = this.checks.find(c => c.id === item.id);
          const passed = found ? (found.severity === 'pass' || found.passed) : false;
          return { label: item.label, passed };
        });
      },

      get suggestedLlmsContent() {
        const siteName = window.BALOA?.post_title || this.currentDomain;
        const origin = window.location.origin || 'https://' + this.currentDomain;
        return `# ${siteName}\n> Descripción concisa de la actividad, servicios o temática de este sitio web.\n\n## Secciones Principales\n- [Inicio](${origin})\n- [Blog / Artículos](${origin}/blog)\n- [Contacto](${origin}/contacto)`;
      },

      // ─────────────────────────────────────────────
      // CRAWLERS MATRIX
      // ─────────────────────────────────────────────
      get crawlersList() {
        const knownBots = [
          { id: 'GPTBot', name: 'GPTBot', engine: 'OpenAI / ChatGPT (Training)' },
          { id: 'OAI-SearchBot', name: 'OAI-SearchBot', engine: 'OpenAI / ChatGPT Search' },
          { id: 'ChatGPT-User', name: 'ChatGPT-User', engine: 'OpenAI / ChatGPT User' },
          { id: 'ClaudeBot', name: 'ClaudeBot', engine: 'Anthropic / Claude (Training)' },
          { id: 'Claude-SearchBot', name: 'Claude-SearchBot', engine: 'Anthropic / Claude Search' },
          { id: 'Claude-User', name: 'Claude-User', engine: 'Anthropic / Claude User' },
          { id: 'Google-Extended', name: 'Google-Extended', engine: 'Gemini / AI Training' },
          { id: 'PerplexityBot', name: 'PerplexityBot', engine: 'Perplexity AI Search' },
          { id: 'Perplexity-User', name: 'Perplexity-User', engine: 'Perplexity AI User' },
          { id: 'Applebot', name: 'Applebot', engine: 'Apple Intelligence / Siri' },
          { id: 'FacebookBot', name: 'FacebookBot', engine: 'Meta AI' },
          { id: 'Meta-ExternalAgent', name: 'Meta-ExternalAgent', engine: 'Meta AI Search' },
          { id: 'DuckAssistBot', name: 'DuckAssistBot', engine: 'DuckDuckGo AI Answers' },
          { id: 'Bytespider', name: 'Bytespider', engine: 'ByteDance AI' },
          { id: 'CCBot', name: 'CCBot', engine: 'Common Crawl (AI Datasets)' }
        ];

        const statusData = this.details.crawler_status || {};
        const allowed = statusData.allowed || [];
        const explicitBlocked = statusData.explicit_blocked || [];
        const wildcardBlocked = statusData.wildcard_blocked || [];

        return knownBots.map(bot => {
          let status = 'allowed';
          let statusLabel = 'Permitido';

          const matchStr = (arr) => arr.some(item => typeof item === 'string' && item.toLowerCase().includes(bot.id.toLowerCase()));

          if (matchStr(explicitBlocked) || matchStr(wildcardBlocked)) {
            status = 'blocked';
            statusLabel = 'Bloqueado';
          } else if (matchStr(allowed)) {
            status = 'allowed';
            statusLabel = 'Permitido';
          } else {
            status = 'unlisted';
            statusLabel = 'Sin regla explícita';
          }

          return {
            id: bot.id,
            name: bot.name,
            engine: bot.engine,
            status,
            statusLabel
          };
        });
      },

      get allowedCrawlersCount() {
        return this.crawlersList.filter(b => b.status === 'allowed' || b.status === 'unlisted').length;
      },

      get blockedCrawlersCount() {
        return this.crawlersList.filter(b => b.status === 'blocked').length;
      },

      get hasBlockedCrawlers() {
        return this.blockedCrawlersCount > 0;
      },

      get allowedCrawlersRatio() {
        const allowed = this.crawlersList.filter(b => b.status === 'allowed').length;
        return `${allowed}/${this.crawlersList.length}`;
      },

      get suggestedRobotsDirectives() {
        const chk = this.checks.find(c => c.id === 'ai_crawlers_wildcard_blocked');
        if (chk && chk.context && chk.context.allow_directives) {
          return chk.context.allow_directives;
        }
        return "User-agent: OAI-SearchBot\nAllow: /\n\nUser-agent: ChatGPT-User\nAllow: /\n\nUser-agent: Claude-SearchBot\nAllow: /\n\nUser-agent: PerplexityBot\nAllow: /\n\nUser-agent: GPTBot\nAllow: /\n\nUser-agent: ClaudeBot\nAllow: /\n";
      },

      // ─────────────────────────────────────────────
      // CITATION READINESS
      // ─────────────────────────────────────────────
      get citationScore() {
        if (typeof this.details.citation_score === 'number') {
          return this.details.citation_score;
        }
        return this.llmsFound ? 80 : 45;
      },

      get citationFacts() {
        return this.details.citation_facts || 0;
      },

      get citationLists() {
        return this.details.citation_lists || 0;
      },

      get citationTables() {
        return this.details.citation_tables || 0;
      },

      get citationDefs() {
        return this.details.citation_defs || 0;
      },

      get sampleDefinition() {
        return this.details.sample_definition || '';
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
          if (c.id === 'llms_txt_present') title = 'Archivo /llms.txt ausente en la raíz';
          else if (c.id === 'llms_full_txt_present') title = 'Archivo /llms-full.txt ausente';
          else if (c.id === 'llms_has_h1') title = 'El archivo llms.txt no contiene título H1';
          else if (c.id === 'llms_has_description') title = 'El archivo llms.txt no tiene descripción del sitio';
          else if (c.id === 'llms_has_sections') title = 'El archivo llms.txt no contiene secciones H2';
          else if (c.id === 'llms_has_links') title = 'El archivo llms.txt no contiene enlaces a recursos';
          else if (c.id === 'llms_length') title = 'El archivo llms.txt es demasiado breve';
          else if (c.id === 'robots_txt_present') title = 'Archivo /robots.txt ausente';
          else if (c.id === 'sitemap_present') title = 'Sitemap XML no encontrado';
          else if (c.id === 'robots_sitemap_directive') title = 'robots.txt no indica dónde está el sitemap';
          else if (c.id === 'ai_crawlers_wildcard_blocked') title = 'Crawlers de IA bloqueados por regla wildcard (*)';
          else if (c.id === 'geo_citation_readiness') title = 'Potencial de citabilidad generativa moderado';

          return {
            id: c.id,
            title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Optimiza esta señal para mejorar la visibilidad ante modelos de IA.'
          };
        });
      },

      get totalProblemsCount() {
        return this.priorityProblems.length;
      },

      // ─────────────────────────────────────────────
      // ACTIONS
      // ─────────────────────────────────────────────
      getSeverityIcon(severity) {
        if (typeof window.baloa !== 'undefined' && typeof window.baloa.icon === 'function') {
          return severity === 'critical' || severity === 'error'
            ? window.baloa.icon('alert-circle', { size: 18 })
            : window.baloa.icon('alert-triangle', { size: 18 });
        }
        return severity === 'critical' || severity === 'error' ? '⚠️' : '⚡';
      },

      copyLlmsTemplate() {
        navigator.clipboard.writeText(this.suggestedLlmsContent).then(() => {
          this.copiedTemplate = true;
          setTimeout(() => { this.copiedTemplate = false; }, 2000);
        });
      },

      copyRobotsDirectives() {
        navigator.clipboard.writeText(this.suggestedRobotsDirectives).then(() => {
          this.copiedDirectives = true;
          setTimeout(() => { this.copiedDirectives = false; }, 2000);
        });
      },

      get homeUrl() {
        return window.location.origin || (window.BALOA && window.BALOA.site_url) || '';
      },

      get isLlmsLive() {
        return this.llmsFound || this.llmsPublishedVirtually;
      },

      publishVirtualLlms() {
        if (this.publishingLlms) return;
        this.publishingLlms = true;
        this.feedbackMessage = '';

        const formData = new FormData();
        formData.append('action', 'baloa_structure_auditor_seo_publish_virtual_llms');
        formData.append('nonce', window.BALOA?.nonce || '');
        if (this.customLlmsContent) {
          formData.append('content', this.customLlmsContent);
        }

        fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
          method: 'POST',
          body: formData
        })
          .then(r => r.json())
          .then(res => {
            this.publishingLlms = false;
            if (res.success) {
              this.llmsPublishedVirtually = true;
              this.hasPhysicalLlms = !!res.data?.has_physical;
              if (this.details) {
                this.details.llms_found = true;
                this.details.llms_preview = res.data?.content || this.details.llms_preview;
              }
              this.feedbackMessage = res.data?.message || '¡/llms.txt publicado y servido en vivo vía WordPress!';
              this.feedbackType = 'success';
              if (this.admin && typeof this.admin.showToast === 'function') {
                this.admin.showToast(this.feedbackMessage, 'success');
              }
              setTimeout(() => { this.feedbackMessage = ''; }, 4000);
            } else {
              this.feedbackMessage = res.data?.message || 'Error al publicar /llms.txt';
              this.feedbackType = 'error';
            }
          })
          .catch(() => {
            this.publishingLlms = false;
            this.feedbackMessage = 'Error de conexión al publicar.';
            this.feedbackType = 'error';
          });
      },

      toggleCrawler(botId, targetDirective) {
        if (this.togglingCrawler) return;
        this.togglingCrawler = botId;

        const formData = new FormData();
        formData.append('action', 'baloa_structure_auditor_seo_toggle_crawler');
        formData.append('nonce', window.BALOA?.nonce || '');
        formData.append('bot', botId);
        formData.append('directive', targetDirective);

        fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
          method: 'POST',
          body: formData
        })
          .then(r => r.json())
          .then(res => {
            this.togglingCrawler = null;
            if (res.success) {
              if (!this.details.crawler_status) {
                this.details.crawler_status = { allowed: [], explicit_blocked: [], wildcard_blocked: [] };
              }
              const cs = this.details.crawler_status;
              cs.allowed = (cs.allowed || []).filter(n => typeof n === 'string' && !n.includes(botId));
              cs.explicit_blocked = (cs.explicit_blocked || []).filter(n => typeof n === 'string' && !n.includes(botId));
              if (targetDirective === 'Allow') {
                cs.allowed.push(botId);
              } else {
                cs.explicit_blocked.push(botId);
              }
              if (this.admin && typeof this.admin.showToast === 'function') {
                this.admin.showToast(res.data?.message || 'Crawler actualizado', 'success');
              }
            }
          })
          .catch(() => {
            this.togglingCrawler = null;
          });
      },

      allowAllAiCrawlers() {
        const formData = new FormData();
        formData.append('action', 'baloa_structure_auditor_seo_execute_autofix');
        formData.append('nonce', window.BALOA?.nonce || '');
        formData.append('check_id', 'ai_crawlers_wildcard_blocked');
        formData.append('module', 'llms');
        formData.append('url', this.analyzedUrl || window.location.href);

        fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
          method: 'POST',
          body: formData
        })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              if (this.details.crawler_status) {
                this.details.crawler_status.wildcard_blocked = [];
                this.details.crawler_status.explicit_blocked = [];
                this.crawlersList.forEach(b => {
                  this.details.crawler_status.allowed.push(b.id);
                });
              }
              if (this.admin && typeof this.admin.showToast === 'function') {
                this.admin.showToast('Acceso para todos los crawlers de IA habilitado en robots.txt', 'success');
              }
            }
          });
      },

      saveVirtualFile(fileType) {
        const content = fileType === 'llms' ? this.customLlmsContent : this.customLlmsFullContent;
        const formData = new FormData();
        formData.append('action', 'baloa_structure_auditor_seo_save_virtual_file');
        formData.append('nonce', window.BALOA?.nonce || '');
        formData.append('file_type', fileType);
        formData.append('content', content);

        fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
          method: 'POST',
          body: formData
        })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              if (fileType === 'llms') {
                this.editingLlms = false;
                if (this.details) this.details.llms_preview = content;
              } else {
                this.editingLlmsFull = false;
              }
              if (this.admin && typeof this.admin.showToast === 'function') {
                this.admin.showToast(res.data?.message || 'Guardado en vivo', 'success');
              }
            }
          });
      },

      solveProblem(problem, triggerEl) {
        const checkId = typeof problem === 'object' ? (problem?.id || problem?.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.analyzedUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'llms';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'llms';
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
          this.admin.reanalyzeModule('llms');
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
  window.baloaLLMsModule = baloaLLMsComponent;

  function registerBaloaLLMs() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaLLMsModule', baloaLLMsComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaLLMs);
  if (typeof Alpine !== 'undefined') {
    registerBaloaLLMs();
  }
})();
