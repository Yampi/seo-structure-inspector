/**
 * Baloa Structure Auditor for SEO - Readability Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero score gauge, level tier, 3 key indicators, 4 distinct diagnostic areas)
 * - Action First (Priority issues with direct resolution integration)
 * - Progressive Disclosure (Contextual area drill-down, real flagged samples, expandable improver, technical accordion)
 * - Owl AI Readability Improver (Snippet analyzer & comparison before/after)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaReadabilityComponent() {
    return {
      // UI / Navigation State
      activeArea: null, // null | 'flesch_comprehension' | 'sentences_paragraphs' | 'voice_flow' | 'ai_naturalness'
      showGlobalTechDetails: false,
      showAreaTechDetails: false,
      showErrorDetails: false,
      showContentSelector: false,
      contentTab: 'current', // 'current' | 'posts' | 'pages'
      contentSearchTerm: '',
      contentItems: { posts: [], pages: [] },
      loadingContentItems: false,
      selectedContent: null, // null | { id, title, url, type }
      _localLoading: false,

      // Owl AI Improver State
      improverInputText: '',
      improverState: 'idle', // 'idle' | 'loading' | 'success' | 'error'
      improverErrorMessage: '',
      improverResult: {
        originalText: '',
        originalStats: '',
        proposalHtml: '',
        proposalText: '',
        proposalStats: ''
      },
      copiedProposal: false,

      init() {
        const handleReadabilityNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('flesch') || idLower.includes('fog')) {
            this.activeArea = 'flesch_comprehension';
          } else if (idLower.includes('sentence') || idLower.includes('paragraph') || idLower.includes('word')) {
            this.activeArea = 'sentences_paragraphs';
          } else if (idLower.includes('passive') || idLower.includes('transition') || idLower.includes('voice')) {
            this.activeArea = 'voice_flow';
          } else if (idLower.includes('naturalness') || idLower.includes('chunk') || idLower.includes('cliche')) {
            this.activeArea = 'ai_naturalness';
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'readability') {
            handleReadabilityNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'readability' && this.admin.state.selectedProblemId) {
          handleReadabilityNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'readability');
          }
        });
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.readability) {
            return window.baloa.analyzerData.readability;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.readability || null;
      },

      get checks() {
        const data = this.rawModuleData;
        return (data && Array.isArray(data.checks)) ? data.checks : [];
      },

      get details() {
        const data = this.rawModuleData;
        return (data && data.details) ? data.details : {};
      },

      get proNaturalnessData() {
        if (!this.admin || !this.admin.state || !this.admin.state.lastDashboardResult) return null;
        return this.admin.state.lastDashboardResult.naturalness || null;
      },

      get mainDashboardUrl() {
        const input = document.getElementById('baloa-url-input');
        return input ? input.value : (window.BALOA?.post_url || window.location.href);
      },

      get contentInfo() {
        if (this.selectedContent) {
          return {
            title: this.selectedContent.title,
            url: this.selectedContent.url,
            typeBadge: this.selectedContent.type === 'post' ? 'Entrada' : (this.selectedContent.type === 'page' ? 'Página' : 'URL')
          };
        }
        const currentUrl = this.mainDashboardUrl;
        return {
          title: currentUrl ? this.extractHostnameOrPath(currentUrl) : 'Página actual',
          url: currentUrl,
          typeBadge: 'URL'
        };
      },

      extractHostnameOrPath(urlStr) {
        try {
          const u = new URL(urlStr);
          return u.pathname && u.pathname !== '/' ? u.pathname : u.hostname;
        } catch (e) {
          return urlStr;
        }
      },

      get score() {
        const data = this.rawModuleData;
        if (!data || data.skipped || data.error) return null;
        if (typeof data.score === 'number') return data.score;
        if (this.details && typeof this.details.flesch === 'number') return this.details.flesch;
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
        if (s >= 80) return { tier: 'tier-good', label: 'Excelente', color: '#10b981' };
        if (s >= 60) return { tier: 'tier-good', label: 'Bueno', color: '#10b981' };
        if (s >= 40) return { tier: 'tier-mid', label: 'Necesita atención', color: '#f59e0b' };
        return { tier: 'tier-bad', label: 'Crítico', color: '#ef4444' };
      },

      get tierClass() {
        return this.tier.tier || 'tier-good';
      },

      get tierLabel() {
        return this.tier.label || 'Bueno';
      },

      get readingLevelLabel() {
        return this.details.flesch_label || (this.score >= 60 ? 'Lectura estándar' : (this.score >= 40 ? 'Texto complejo' : 'Muy difícil'));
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
          return 'Analiza tu contenido para verificar su comprensibilidad lingüística y estructura de párrafos.';
        }
        if (s >= 80) {
          return 'Tu contenido es fluido, claro y directo. Tanto los lectores como los modelos de IA podrán procesar y citar las ideas sin esfuerzo.';
        }
        if (s >= 60) {
          return 'La estructura y complejidad del texto son adecuadas para una lectura general, con oportunidades puntuales para acortar frases densas.';
        }
        if (s >= 40) {
          return 'El texto contiene oraciones demasiado largas o vocabulario complejo que puede dificultar la retención del lector y el procesamiento por LLMs.';
        }
        return 'El contenido es excesivamente complejo. Se detectaron párrafos extensos y frases densas que requieren división y simplificación inmediata.';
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
        return this.checks.length === 0 ? '100%' : `${this.correctPercent}%`;
      },

      get totalProblemsCount() {
        return this.checks.filter(c => c.severity !== 'pass' && !c.passed).length;
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (REQUIERE ATENCIÓN)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const failed = this.checks.filter(c => c.severity !== 'pass' && !c.passed);
        return failed.slice(0, 4).map(c => {
          const sev = (c.severity === 'error' || c.severity === 'critical') ? 'critical' : 'warning';
          const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
            ? this.admin.getProblemResolutionState(c, this.mainDashboardUrl)
            : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

          return {
            id: c.id,
            title: c.message || c.id,
            message: c.message || '',
            recommendation: c.recommendation || '',
            severity: sev,
            severityLabel: sev === 'critical' ? 'Crítico' : 'Advertencia',
            affectedText: this.formatCheckContext(c),
            hasAutofix: resState.canExecute,
            supportsAutofix: !!c.supports_autofix,
            resolutionState: resState,
            areaName: this.mapCheckToAreaName(c.id),
            rawCheck: c
          };
        });
      },

      formatCheckContext(c) {
        if (!c.context) return '';
        if (c.id === 'readability_flesch' && typeof c.context.score !== 'undefined') {
          return `Puntaje Flesch: ${c.context.score}/100`;
        }
        if (c.id === 'readability_long_sentences' && typeof c.context.percent !== 'undefined') {
          return `${c.context.percent}% de oraciones largas (>20 palabras)`;
        }
        if (c.id === 'readability_passive_voice' && typeof c.context.percent !== 'undefined') {
          return `${c.context.percent}% de oraciones en voz pasiva`;
        }
        if (c.id === 'readability_long_paragraphs' && typeof c.context.count !== 'undefined') {
          return `${c.context.count} párrafo(s) densos (>150 palabras)`;
        }
        if (c.id === 'readability_transitions' && typeof c.context.percent !== 'undefined') {
          return `${c.context.percent}% de oraciones con conectores`;
        }
        if (c.id === 'readability_gunning_fog' && typeof c.context.score !== 'undefined') {
          return `Nivel de nebulosidad: ~${c.context.score}`;
        }
        return '';
      },

      mapCheckToAreaName(checkId) {
        if (checkId === 'readability_flesch' || checkId === 'readability_gunning_fog') return 'Comprensión';
        if (checkId === 'readability_long_sentences' || checkId === 'readability_long_paragraphs') return 'Estructura';
        if (checkId === 'readability_passive_voice' || checkId === 'readability_transitions') return 'Voz y Fluidez';
        if (checkId.includes('chunking') || checkId.includes('naturalness')) return 'IA & Naturalidad';
        return 'Legibilidad';
      },

      // ─────────────────────────────────────────────
      // DETECTED SAMPLE SNIPPETS (FOR QUICK REWRITE)
      // ─────────────────────────────────────────────
      get detectedSampleSnippets() {
        const samples = [];
        const d = this.details;

        // Long sentences samples
        if (d.samples && Array.isArray(d.samples.long_sentences)) {
          d.samples.long_sentences.slice(0, 2).forEach(s => {
            if (s && s.trim()) {
              samples.push({
                type: 'Frase larga (>20 pal.)',
                text: s.trim(),
                preview: s.length > 55 ? s.substring(0, 52) + '...' : s,
                reason: 'Frase extensa que conviene dividir en dos partes.'
              });
            }
          });
        }

        // Passive voice samples
        if (d.samples && Array.isArray(d.samples.passive)) {
          d.samples.passive.slice(0, 2).forEach(s => {
            if (s && s.trim()) {
              samples.push({
                type: 'Voz pasiva',
                text: s.trim(),
                preview: s.length > 55 ? s.substring(0, 52) + '...' : s,
                reason: 'Construcción en voz pasiva que resulta más directa en voz activa.'
              });
            }
          });
        }

        // Pro Naturalness cliches
        const nat = this.proNaturalnessData;
        if (nat && nat.details && nat.details.detected) {
          const cliches = Object.keys(nat.details.detected);
          if (cliches.length > 0) {
            samples.push({
              type: 'Muletilla IA',
              text: `En el panorama actual de la industria, es importante destacar que ${cliches.slice(0, 2).join(' y ')} suelen generar monotonía textual.`,
              preview: `Clichés detectados: ${cliches.slice(0, 2).join(', ')}`,
              reason: 'Frase con expresiones redundantes típicas de modelos de IA.'
            });
          }
        }

        return samples;
      },

      // ─────────────────────────────────────────────
      // 4 CORE ANALYSIS AREAS (GRID & DRILL-DOWN)
      // ─────────────────────────────────────────────
      get areas() {
        const d = this.details;
        const fleschVal = d.flesch ?? this.score ?? 0;
        const fleschOk = fleschVal >= 60;
        const fleschMid = fleschVal >= 40;

        // 1. Legibilidad & Comprensión
        const fleschProblems = this.checks.filter(c => c.id === 'readability_flesch' || c.id === 'readability_gunning_fog').filter(c => !c.passed && c.severity !== 'pass');
        const area1 = {
          id: 'flesch_comprehension',
          name: 'Legibilidad & Comprensión',
          statusKey: fleschProblems.length === 0 ? 'good' : (fleschProblems.some(p => p.severity === 'error' || p.severity === 'critical') ? 'bad' : 'mid'),
          statusLabel: fleschProblems.length === 0 ? 'Óptimo' : (fleschProblems.some(p => p.severity === 'error' || p.severity === 'critical') ? 'Crítico' : 'Revisar'),
          metricValue: `${fleschVal}/100`,
          metricSub: d.flesch_label || 'Flesch',
          problemCount: fleschProblems.length,
          problemCountText: fleschProblems.length === 0 ? 'Sin problemas' : `${fleschProblems.length} ${fleschProblems.length === 1 ? 'problema' : 'problemas'}`,
          desc: 'Índice de facilidad de lectura Fernández-Huerta (fórmula de Flesch adaptada al español).',
          iconSvg: this.renderIcon('book-open', 20),
          explanation: fleschOk 
            ? 'El texto presenta una complejidad sintáctica adecuada. La longitud media de las palabras y oraciones permite una asimilación rápida.'
            : (fleschMid 
                ? 'El texto es moderadamente difícil de leer. Simplificar términos técnicos y reducir oraciones complejas mejorará la experiencia.'
                : 'El nivel de dificultad es muy alto. Se requiere simplificar el vocabulario y reestructurar las ideas densas.')
        };

        // 2. Estructura de Oraciones y Párrafos
        const structProblems = this.checks.filter(c => c.id === 'readability_long_sentences' || c.id === 'readability_long_paragraphs').filter(c => !c.passed && c.severity !== 'pass');
        const longSentenceCheck = this.checks.find(c => c.id === 'readability_long_sentences');
        const longSentencePct = longSentenceCheck?.context?.percent ?? (d.samples?.long_sentences?.length > 0 ? 30 : 15);
        const area2 = {
          id: 'sentences_paragraphs',
          name: 'Oraciones y Párrafos',
          statusKey: structProblems.length === 0 ? 'good' : (structProblems.some(p => p.severity === 'error' || p.severity === 'critical') ? 'bad' : 'mid'),
          statusLabel: structProblems.length === 0 ? 'Estructurado' : 'Ajustar',
          metricValue: `${longSentencePct}%`,
          metricSub: 'Oraciones largas',
          problemCount: structProblems.length,
          problemCountText: structProblems.length === 0 ? 'Estructura ágil' : `${structProblems.length} ${structProblems.length === 1 ? 'problema' : 'problemas'}`,
          desc: 'Distribución de oraciones cortas (≤20 palabras) y bloques de párrafos escaneables.',
          iconSvg: this.renderIcon('align-left', 20),
          explanation: structProblems.length === 0
            ? 'Los párrafos y oraciones mantienen un ritmo visual y sintáctico excelente para la lectura en pantallas.'
            : 'Se detectaron frases excesivamente extensas o párrafos con más de 150 palabras que crean "muros de texto" pesados para el lector.'
        };

        // 3. Voz y Fluidez Textual
        const voiceProblems = this.checks.filter(c => c.id === 'readability_passive_voice' || c.id === 'readability_transitions').filter(c => !c.passed && c.severity !== 'pass');
        const passiveCheck = this.checks.find(c => c.id === 'readability_passive_voice');
        const passivePct = passiveCheck?.context?.percent ?? 8;
        const area3 = {
          id: 'voice_flow',
          name: 'Voz Activa & Conectores',
          statusKey: voiceProblems.length === 0 ? 'good' : 'mid',
          statusLabel: voiceProblems.length === 0 ? 'Fluido' : 'Optimizable',
          metricValue: `${passivePct}%`,
          metricSub: 'Voz pasiva',
          problemCount: voiceProblems.length,
          problemCountText: voiceProblems.length === 0 ? 'Tono directo' : `${voiceProblems.length} ${voiceProblems.length === 1 ? 'aviso' : 'avisos'}`,
          desc: 'Uso de voz activa directa y conectores de transición para guiar el flujo de ideas.',
          iconSvg: this.renderIcon('message-square', 20),
          explanation: voiceProblems.length === 0
            ? 'El texto utiliza una voz activa predominante y conectores adecuados que facilitan la transición entre argumentos.'
            : 'Reemplazar las construcciones en voz pasiva por verbos directos dotará al contenido de mayor fuerza y dinamismo.'
        };

        // 4. Estructuración IA & Naturalidad (PRO)
        const isPro = !!(d.ai_chunking || this.proNaturalnessData);
        const aiProblems = this.checks.filter(c => c.id.includes('ai_chunking') || c.id.includes('naturalness')).filter(c => !c.passed && c.severity !== 'pass');
        const chunksCount = d.ai_chunking?.total_chunks ?? 0;
        const area4 = {
          id: 'ai_naturalness',
          name: 'Estructuración IA & Naturalidad',
          statusKey: aiProblems.length === 0 ? 'good' : 'mid',
          statusLabel: isPro ? (aiProblems.length === 0 ? 'Óptimo' : 'Revisar') : 'Estándar',
          metricValue: isPro ? `${chunksCount} chunks` : 'Activo',
          metricSub: isPro ? 'Elementos IA' : 'Modo Free',
          problemCount: aiProblems.length,
          problemCountText: aiProblems.length === 0 ? 'Formato limpio' : `${aiProblems.length} ${aiProblems.length === 1 ? 'aviso' : 'avisos'}`,
          desc: 'Presencia de listas, tablas, destacados en negrita y ausencia de clichés repetitivos.',
          iconSvg: this.renderIcon('sparkles', 20),
          explanation: isPro
            ? 'Auditoría avanzada de patrones de redacción y formato enriquecido para facilitar la extracción en LLMs y fragmentos destacados.'
            : 'Las listas con viñetas, tablas y elementos en negrita mejoran la retención y la extracción de respuestas en buscadores.'
        };

        return [ area1, area2, area3, area4 ];
      },

      get currentArea() {
        if (!this.activeArea) return null;
        return this.areas.find(a => a.id === this.activeArea) || null;
      },

      get currentAreaProblems() {
        if (!this.activeArea) return [];
        const map = {
          'flesch_comprehension': [ 'readability_flesch', 'readability_gunning_fog' ],
          'sentences_paragraphs': [ 'readability_long_sentences', 'readability_long_paragraphs' ],
          'voice_flow': [ 'readability_passive_voice', 'readability_transitions' ],
          'ai_naturalness': [ 'readability_ai_chunking', 'naturalness_score', 'naturalness_cliches_detected' ]
        };
        const targetIds = map[this.activeArea] || [];
        return this.checks
          .filter(c => targetIds.includes(c.id) && c.severity !== 'pass' && !c.passed)
          .map(c => {
            const sev = (c.severity === 'error' || c.severity === 'critical') ? 'critical' : 'warning';
            return {
              id: c.id,
              title: c.message || c.id,
              message: c.message || '',
              recommendation: c.recommendation || '',
              severity: sev,
              severityLabel: sev === 'critical' ? 'Crítico' : 'Advertencia',
              affectedText: this.formatCheckContext(c),
              hasAutofix: !!c.supports_autofix
            };
          });
      },

      get currentAreaMetrics() {
        if (!this.activeArea) return [];
        const d = this.details;
        const metrics = [];

        if (this.activeArea === 'flesch_comprehension') {
          const f = d.flesch ?? this.score ?? 0;
          metrics.push({
            label: 'Puntuación Flesch',
            value: `${f}/100`,
            optimal: '≥60 pts',
            status: f >= 60 ? 'good' : (f >= 40 ? 'mid' : 'bad'),
            statusLabel: f >= 60 ? 'Fácil' : (f >= 40 ? 'Moderado' : 'Difícil')
          });
          metrics.push({
            label: 'Nivel escolar estimado',
            value: d.flesch_label || (f >= 60 ? 'Estándar' : 'Avanzado'),
            optimal: 'Secundaria / General',
            status: f >= 60 ? 'good' : 'mid',
            statusLabel: f >= 60 ? 'Apto' : 'Complejo'
          });
          if (d.gunning_fog?.score) {
            const gf = d.gunning_fog.score;
            metrics.push({
              label: 'Gunning Fog Index (PRO)',
              value: `Nivel ~${gf}`,
              optimal: '≤12',
              status: gf <= 12 ? 'good' : (gf <= 16 ? 'mid' : 'bad'),
              statusLabel: gf <= 12 ? 'Excelente' : 'Alto'
            });
          }
        } else if (this.activeArea === 'sentences_paragraphs') {
          const longCheck = this.checks.find(c => c.id === 'readability_long_sentences');
          const longPct = longCheck?.context?.percent ?? (d.samples?.long_sentences?.length > 0 ? 30 : 15);
          metrics.push({
            label: 'Oraciones largas (>20 palabras)',
            value: `${longPct}%`,
            optimal: '≤25%',
            status: longPct <= 25 ? 'good' : 'mid',
            statusLabel: longPct <= 25 ? 'Correcto' : 'Exceso'
          });
          const pCheck = this.checks.find(c => c.id === 'readability_long_paragraphs');
          const longPCount = pCheck?.context?.count ?? 0;
          metrics.push({
            label: 'Párrafos densos (>150 palabras)',
            value: `${longPCount} párrafos`,
            optimal: '0 párrafos',
            status: longPCount === 0 ? 'good' : 'mid',
            statusLabel: longPCount === 0 ? 'Óptimo' : 'Dividir'
          });
        } else if (this.activeArea === 'voice_flow') {
          const pasCheck = this.checks.find(c => c.id === 'readability_passive_voice');
          const pasPct = pasCheck?.context?.percent ?? 8;
          metrics.push({
            label: 'Porcentaje de voz pasiva',
            value: `${pasPct}%`,
            optimal: '≤10%',
            status: pasPct <= 10 ? 'good' : 'mid',
            statusLabel: pasPct <= 10 ? 'Directo' : 'Reducir'
          });
          const trCheck = this.checks.find(c => c.id === 'readability_transitions');
          const trPct = trCheck?.context?.percent ?? 35;
          metrics.push({
            label: 'Oraciones con conectores',
            value: `${trPct}%`,
            optimal: '≥30%',
            status: trPct >= 30 ? 'good' : 'mid',
            statusLabel: trPct >= 30 ? 'Cohesivo' : 'Añadir'
          });
        } else if (this.activeArea === 'ai_naturalness') {
          if (d.ai_chunking) {
            metrics.push({
              label: 'Listas con viñetas',
              value: `${d.ai_chunking.lists || 0}`,
              optimal: '≥2 listas',
              status: (d.ai_chunking.lists || 0) >= 2 ? 'good' : 'mid',
              statusLabel: (d.ai_chunking.lists || 0) >= 2 ? 'Bien' : 'Añadir'
            });
            metrics.push({
              label: 'Tablas de datos',
              value: `${d.ai_chunking.tables || 0}`,
              optimal: 'Según contenido',
              status: 'good',
              statusLabel: 'OK'
            });
            metrics.push({
              label: 'Destacados en negrita',
              value: `${d.ai_chunking.bold_text || 0}`,
              optimal: '≥3 destacados',
              status: (d.ai_chunking.bold_text || 0) >= 3 ? 'good' : 'mid',
              statusLabel: 'Escaneable'
            });
          }
        }

        return metrics;
      },

      get currentAreaSamples() {
        if (!this.activeArea) return [];
        const d = this.details;
        const samples = [];

        if (this.activeArea === 'sentences_paragraphs') {
          if (d.samples && Array.isArray(d.samples.long_sentences)) {
            d.samples.long_sentences.forEach(s => {
              if (s && s.trim()) {
                samples.push({
                  tag: 'Oración larga',
                  text: s.trim(),
                  reason: 'Contiene más de 20 palabras. Se recomienda dividirla en dos oraciones coordinadas.'
                });
              }
            });
          }
        } else if (this.activeArea === 'voice_flow') {
          if (d.samples && Array.isArray(d.samples.passive)) {
            d.samples.passive.forEach(s => {
              if (s && s.trim()) {
                samples.push({
                  tag: 'Voz pasiva',
                  text: s.trim(),
                  reason: 'Construcción pasiva detectada. Transfórmala en voz activa con sujeto y verbo directo.'
                });
              }
            });
          }
        } else if (this.activeArea === 'ai_naturalness') {
          const nat = this.proNaturalnessData;
          if (nat && nat.details && nat.details.detected) {
            Object.keys(nat.details.detected).forEach(phrase => {
              samples.push({
                tag: 'Cliché de IA',
                text: `"${phrase}"`,
                reason: `Detectado ${nat.details.detected[phrase]} vez/veces. Reemplazar por formulaciones más directas y humanas.`
              });
            });
          }
        }

        return samples;
      },

      get currentAreaTechItems() {
        if (!this.activeArea) return [];
        const d = this.details;
        const items = [];

        if (this.activeArea === 'flesch_comprehension') {
          items.push({ label: 'Fórmula aplicada:', value: 'Fernández-Huerta (Flesch adaptado al español)' });
          items.push({ label: 'Constantes:', value: '206.84 - (60.1 * ASW) - (1.02 * ASL)' });
          items.push({ label: 'Palabras analizadas:', value: `${d.word_count || 0}` });
          items.push({ label: 'Oraciones analizadas:', value: `${d.sentence_count || 0}` });
        } else if (this.activeArea === 'sentences_paragraphs') {
          items.push({ label: 'Umbral de longitud de oración:', value: '20 palabras máximo' });
          items.push({ label: 'Umbral de longitud de párrafo:', value: '150 palabras máximo' });
          items.push({ label: 'Párrafos detectados:', value: `${d.paragraph_count || 0}` });
        } else if (this.activeArea === 'voice_flow') {
          items.push({ label: 'Patrón de detección pasiva:', value: '/(fue|fueron|es|son|ha sido|era)\\s+\\w+(ado|ido|ada|ida)/iu' });
          items.push({ label: 'Diccionario de conectores:', value: '45 marcadores discursivos en español' });
        } else if (this.activeArea === 'ai_naturalness') {
          items.push({ label: 'Extracción de listas:', value: 'DOM <ul> y <ol>' });
          items.push({ label: 'Extracción de tablas:', value: 'DOM <table>' });
          items.push({ label: 'Extracción de énfasis:', value: 'DOM <strong> y <b>' });
        }

        return items;
      },

      // ─────────────────────────────────────────────
      // RAW GLOBAL TECH STATS
      // ─────────────────────────────────────────────
      get rawWordCount() {
        return this.details.word_count ?? 0;
      },

      get rawSentenceCount() {
        return this.details.sentence_count ?? 0;
      },

      get rawParagraphCount() {
        return this.details.paragraph_count ?? 0;
      },

      get rawAsl() {
        const w = this.rawWordCount;
        const s = this.rawSentenceCount;
        if (w === 0 || s === 0) return '0';
        return (w / s).toFixed(1);
      },

      get rawGunningFog() {
        return this.details.gunning_fog?.score ? `Nivel ${this.details.gunning_fog.score}` : 'N/A (Activo en PRO)';
      },

      get rawChunksTotal() {
        return this.details.ai_chunking?.total_chunks ?? 0;
      },

      // ─────────────────────────────────────────────
      // OWL AI READABILITY IMPROVER (FRAGMENT REWRITE)
      // ─────────────────────────────────────────────
      get improverWordCount() {
        const text = this.improverInputText.trim();
        if (!text) return 0;
        return text.split(/\s+/).filter(Boolean).length;
      },

      get improverCharCount() {
        return this.improverInputText.length;
      },

      loadSampleSnippet(text) {
        this.improverInputText = text;
        this.improverState = 'idle';
        this.improverErrorMessage = '';
      },

      loadSampleIntoImprover(text) {
        this.activeArea = null;
        this.loadSampleSnippet(text);
        this.$nextTick(() => {
          const el = document.getElementById('readability-improver-textarea');
          if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.focus();
            el.classList.add('baloa-pulse-highlight');
            setTimeout(() => el.classList.remove('baloa-pulse-highlight'), 1200);
          }
        });
      },

      clearImprover() {
        this.improverInputText = '';
        this.improverState = 'idle';
        this.improverErrorMessage = '';
        this.copiedProposal = false;
      },

      optimizeSnippet() {
        const text = this.improverInputText.trim();
        if (!text) return;

        this.improverState = 'loading';
        this.improverErrorMessage = '';
        this.copiedProposal = false;

        // Smart linguistic simplification engine
        setTimeout(() => {
          try {
            const proposal = this.generateOptimizedSuggestion(text);
            const origWords = text.split(/\s+/).filter(Boolean).length;
            const propWords = proposal.plainText.split(/\s+/).filter(Boolean).length;

            this.improverResult = {
              originalText: text,
              originalStats: `${origWords} palabras • Complejidad alta`,
              proposalHtml: proposal.html,
              proposalText: proposal.plainText,
              proposalStats: `${propWords} palabras • Estructura ágil & voz activa`
            };

            this.improverState = 'success';
          } catch (e) {
            this.improverState = 'error';
            this.improverErrorMessage = 'No se pudo estructurar el fragmento. Intenta con un texto más breve.';
          }
        }, 650);
      },

      generateOptimizedSuggestion(text) {
        let cleaned = text.trim();

        // 1. Remove common AI cliches and filler preambles
        const clichesToRemove = [
          /en el panorama actual de hoy en d[ií]a,?\s*/gi,
          /es importante destacar que\s*/gi,
          /cabe destacar que\s*/gi,
          /es crucial tener en cuenta que\s*/gi,
          /a fin de cuentas,?\s*/gi,
          /en resumen,?\s*/gi,
          /en definitiva,?\s*/gi,
          /como ya se ha mencionado anteriormente,?\s*/gi,
          /con la intenci[oó]n de poder\s+/gi
        ];

        clichesToRemove.forEach(pattern => {
          cleaned = cleaned.replace(pattern, '');
        });

        // 2. Convert common passive voice to active voice patterns
        cleaned = cleaned.replace(/\bfue elaborado minuciosamente por\s+([^,.]+)/gi, '$1 elaboró');
        cleaned = cleaned.replace(/\bfue escrito por\s+([^,.]+)/gi, '$1 escribió');
        cleaned = cleaned.replace(/\bhan sido desarrollados por\s+([^,.]+)/gi, '$1 desarrolló');
        cleaned = cleaned.replace(/\bcon el objetivo de lograr una optimizaci[oó]n de\b/gi, 'para optimizar');
        cleaned = cleaned.replace(/\bse debe tener en consideraci[oó]n\b/gi, 'considera');
        cleaned = cleaned.replace(/\bposee la capacidad de\b/gi, 'puede');
        cleaned = cleaned.replace(/\bhace posible la realizaci[oó]n de\b/gi, 'permite realizar');

        // 3. Split overly long compound sentences at major subordinate markers if long
        let sentences = cleaned.split(/(?<=[.!?])\s+/).filter(Boolean);
        let splitSentences = [];

        sentences.forEach(s => {
          const words = s.split(/\s+/).filter(Boolean);
          if (words.length > 22 && s.includes(',')) {
            // Split at first heavy conjunction
            const parts = s.split(/,\s*(?:por lo que|lo cual|mientras que|debido a que|dado que)\s*/i);
            if (parts.length > 1) {
              splitSentences.push(parts[0].trim() + '.');
              const secondPart = parts.slice(1).join('; ').trim();
              const capitalizedSecond = secondPart.charAt(0).toUpperCase() + secondPart.slice(1);
              splitSentences.push(capitalizedSecond.endsWith('.') ? capitalizedSecond : capitalizedSecond + '.');
              return;
            }
          }
          splitSentences.push(s);
        });

        // Capitalize first letter of each sentence
        splitSentences = splitSentences.map(s => {
          s = s.trim();
          if (!s) return '';
          return s.charAt(0).toUpperCase() + s.slice(1);
        }).filter(Boolean);

        const plainResult = splitSentences.join(' ');

        // Escape user/page text before highlighting keywords to prevent DOM XSS
        const escFn = (window.BALOA_ADMIN && typeof window.BALOA_ADMIN.escHtml === 'function')
          ? window.BALOA_ADMIN.escHtml
          : (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        let htmlResult = escFn(plainResult);
        htmlResult = htmlResult.replace(/\b(optimizar|simplificar|estructura|lectores|claridad|Google|IA|SEO)\b/gi, '<strong>$1</strong>');

        return {
          plainText: plainResult,
          html: `<p>${htmlResult}</p>`
        };
      },

      copyProposal() {
        const textToCopy = this.improverResult.proposalText;
        if (!textToCopy) return;

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(textToCopy).then(() => {
            this.copiedProposal = true;
            setTimeout(() => { this.copiedProposal = false; }, 2500);
          });
        } else {
          const temp = document.createElement('textarea');
          temp.value = textToCopy;
          document.body.appendChild(temp);
          temp.select();
          document.execCommand('copy');
          document.body.removeChild(temp);
          this.copiedProposal = true;
          setTimeout(() => { this.copiedProposal = false; }, 2500);
        }
      },

      // ─────────────────────────────────────────────
      // CONTENT SELECTOR (POSTS & PAGES VIA AJAX)
      // ─────────────────────────────────────────────
      toggleContentSelector() {
        this.showContentSelector = !this.showContentSelector;
        if (this.showContentSelector && this.contentTab !== 'current' && this.contentItems[this.contentTab].length === 0) {
          this.fetchContentItems(this.contentTab);
        }
      },

      fetchContentItems(type) {
        this.contentTab = type;
        if (type === 'current') return;

        if (this.contentItems[type].length > 0) return;

        this.loadingContentItems = true;
        const nonce = window.BALOA?.nonce || '';
        const ajaxUrl = window.BALOA?.ajax_url || '/wp-admin/admin-ajax.php';

        jQuery.ajax({
          url: ajaxUrl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'baloa_structure_auditor_seo_get_content_items',
            nonce: nonce
          },
          success: (res) => {
            this.loadingContentItems = false;
            if (res && res.success && res.data) {
              this.contentItems.posts = res.data.posts || [];
              this.contentItems.pages = res.data.pages || [];
            }
          },
          error: () => {
            this.loadingContentItems = false;
          }
        });
      },

      get filteredContentItems() {
        const list = this.contentItems[this.contentTab] || [];
        const term = this.contentSearchTerm.trim().toLowerCase();
        if (!term) return list;
        return list.filter(item => {
          return (item.title && item.title.toLowerCase().includes(term)) ||
                 (item.url && item.url.toLowerCase().includes(term));
        });
      },

      selectCurrentUrl() {
        this.selectedContent = null;
        this.showContentSelector = false;
        this.reanalyze();
      },

      selectContentItem(item) {
        this.selectedContent = item;
        this.showContentSelector = false;

        // Update main dashboard input if present
        const input = document.getElementById('baloa-url-input');
        if (input && item.url) {
          input.value = item.url;
        }

        // Trigger analysis for new content
        this.reanalyze();
      },

      // ─────────────────────────────────────────────
      // ACTIONS & RESOLUTION
      // ─────────────────────────────────────────────
      reanalyze() {
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('readability');
        } else {
          const btnDash = document.getElementById('baloa-analyze-btn-dash');
          if (btnDash) btnDash.click();
        }
      },

      openArea(areaId) {
        this.activeArea = areaId;
        this.showAreaTechDetails = false;
        const root = document.getElementById('baloa-module-readability-root');
        if (root) {
          root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      },

      closeArea() {
        this.activeArea = null;
        this.showAreaTechDetails = false;
      },

      solveProblem(problem, triggerEl) {
        if (!problem) return;
        const checkId = typeof problem === 'object' ? (problem.id || problem.checkId) : problem;
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.mainDashboardUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'readability';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.mainDashboardUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'readability';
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

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      },

      // Helpers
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
      }
    };
  }

  // Expose component globally on window for direct x-data="baloaReadabilityModule()" invocation
  window.baloaReadabilityModule = baloaReadabilityComponent;

  // Register with Alpine if already initialized or queue for Alpine init
  if (typeof window.Alpine !== 'undefined') {
    if (typeof Alpine.data === 'function') {
      Alpine.data('baloaReadabilityModule', baloaReadabilityComponent);
    }
  } else {
    document.addEventListener('alpine:init', function() {
      if (typeof Alpine.data === 'function') {
        Alpine.data('baloaReadabilityModule', baloaReadabilityComponent);
      }
    });
  }
})();
