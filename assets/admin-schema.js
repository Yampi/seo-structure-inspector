/**
 * Baloa Structure Auditor for SEO - Schema Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero gauge, 4-component status row, types grid)
 * - Action First (Priority problems, Review / AutoFix actions, Interactive Schema Builder)
 * - Progressive Disclosure (Inspector ↔ Builder modes, node property tabs, collapsible code)
 * - Seamless integration with JsonLdGraph and backend AJAX save
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaSchemaComponent() {
    return {
      // ─────────────────────────────────────────────
      // UI / INTERACTION STATE
      // ─────────────────────────────────────────────
      activeSubTab: 'schema', // 'schema' | 'entities'
      mode: 'inspector', // 'inspector' | 'builder'
      activeInspectorTab: 'overview', // 'overview' | 'types' | 'graph' | 'aeo'
      showTechDetails: false,
      showErrorDetails: false,
      selectedTypeDetail: null,
      selectedGraphNodeIndex: 0,
      _localLoading: false,

      // Builder State
      builderTab: 'visual', // 'visual' | 'json'
      builderNodes: [],
      activeNodeIndex: 0,
      builderRawJson: '[]',
      showAddTypeMenu: false,
      saveStatus: 'idle', // 'idle' | 'saving' | 'success' | 'error'
      saveMessage: '',
      isDirty: false,

      init() {
        this.initBuilderFromContext();
        window.baloaSchemaSetSubTab = (tab) => {
          this.setSubTab(tab);
        };
        window.addEventListener('baloa:schema-switch-tab', (e) => {
          if (e.detail && e.detail.tab) {
            this.setSubTab(e.detail.tab);
          }
        });
        const handleSchemaNav = (pId) => {
          if (!pId) return;
          const idLower = String(pId).toLowerCase();
          if (idLower.includes('graph')) {
            this.activeSubTab = 'schema';
            this.mode = 'inspector';
            this.activeInspectorTab = 'graph';
          } else if (idLower.includes('aeo') || idLower.includes('speakable') || idLower.includes('faq')) {
            this.activeSubTab = 'schema';
            this.mode = 'inspector';
            this.activeInspectorTab = 'aeo';
          } else {
            this.activeSubTab = 'schema';
            this.mode = 'inspector';
            this.activeInspectorTab = 'types';
          }
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && (e.detail.module === 'schema' || e.detail.module === 'entities')) {
            handleSchemaNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && (this.admin.state.activeModule === 'schema' || this.admin.state.activeModule === 'entities') && this.admin.state.selectedProblemId) {
          handleSchemaNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'schema');
          }
        });
      },

      setSubTab(tab) {
        this.activeSubTab = 'schema';
        this.$nextTick(() => {
          if (this._heroEngine) {
            this._heroEngine.updateSize();
            this._heroEngine.startLoop();
          } else {
            const graphicsEl = this.$refs && this.$refs.heroGraphics;
            if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
              this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'schema');
            }
          }
        });
      },

      initBuilderFromContext() {
        // Pre-load builder nodes if localized or present in post meta
        if (typeof window.baloaSchemaBuilder !== 'undefined' && Array.isArray(window.baloaSchemaBuilder.schema) && window.baloaSchemaBuilder.schema.length > 0) {
          this.builderNodes = JSON.parse(JSON.stringify(window.baloaSchemaBuilder.schema));
          this.syncToRawJson();
        } else if (typeof window.bsaSchemaBuilder !== 'undefined' && Array.isArray(window.bsaSchemaBuilder.schema) && window.bsaSchemaBuilder.schema.length > 0) {
          this.builderNodes = JSON.parse(JSON.stringify(window.bsaSchemaBuilder.schema));
          this.syncToRawJson();
        }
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.schema) {
            return window.baloa.analyzerData.schema;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.schema || null;
      },

      get checks() {
        const data = this.rawModuleData;
        return (data && Array.isArray(data.checks)) ? data.checks : [];
      },

      get details() {
        const data = this.rawModuleData;
        return (data && data.details) ? data.details : {};
      },

      get hasSchema() {
        const d = this.details;
        if (d && typeof d.has_schema === 'boolean') {
          return d.has_schema;
        }
        const presentCheck = this.checks.find(c => c.id === 'schema_present');
        if (presentCheck) {
          return presentCheck.severity === 'pass';
        }
        if (d && Array.isArray(d.schemas) && d.schemas.length > 0) {
          return true;
        }
        return false;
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
        if (!this.hasSchema) {
          return 'No se detectó marcado Schema en el código HTML de esta página. Te recomendamos construir un esquema JSON-LD para habilitar rich snippets.';
        }
        const crits = this.criticalCount;
        const warns = this.warningCount;
        const count = this.typesCount;
        if (crits === 0 && warns === 0) {
          return `Se detectaron ${count} tipo(s) de Schema.org perfectamente estructurados con todas las propiedades recomendadas.`;
        }
        if (crits > 0) {
          return `Schema detectado con ${crits} problema(s) crítico(s) en la sintaxis o estructura JSON-LD.`;
        }
        return `Schema detectado con ${count} tipo(s). Existen ${warns} campo(s) recomendados faltantes para alcanzar la máxima citabilidad.`;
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
      // DETECTED TYPES & METRICS
      // ─────────────────────────────────────────────
      get detectedTypes() {
        const d = this.details || {};
        const list = [];
        const seen = new Set();

        if (d && Array.isArray(d.schemas)) {
          d.schemas.forEach((s, idx) => {
            if (!s || !s.type) return;
            const typeKey = String(s.type);
            seen.add(typeKey);

            const missing = Array.isArray(s.missing) ? s.missing : [];
            const fields = Array.isArray(s.fields) ? s.fields : [];
            const isAeo = ['FAQPage', 'QAPage', 'HowTo', 'SpeakableSpecification'].includes(typeKey);

            list.push({
              id: 'jsonld-' + idx + '-' + typeKey,
              type: typeKey,
              format: 'JSON-LD',
              status: missing.length === 0 ? 'pass' : 'warn',
              statusLabel: missing.length === 0 ? '✓ Completo' : `⚠ ${missing.length} campo(s) faltante(s)`,
              missing,
              fields,
              isAeo
            });
          });
        }

        if (d && d.microdata && Array.isArray(d.microdata.types)) {
          d.microdata.types.forEach((t, idx) => {
            const cleanType = String(t).split('/').pop() || String(t);
            if (!seen.has(cleanType)) {
              seen.add(cleanType);
              list.push({
                id: 'microdata-' + idx + '-' + cleanType,
                type: cleanType,
                format: 'Microdata',
                status: 'pass',
                statusLabel: '✓ Detectado',
                missing: [],
                fields: [],
                isAeo: false
              });
            }
          });
        }

        return list;
      },

      get typesCount() {
        return this.detectedTypes.length;
      },

      get connectedEntitiesCount() {
        const d = this.details;
        if (typeof d.connected_entities === 'number' && d.connected_entities > 0) {
          return d.connected_entities;
        }
        if (d.has_graph && Array.isArray(d.schemas)) {
          return d.schemas.length;
        }
        return this.typesCount;
      },

      get completenessPercentText() {
        const types = this.detectedTypes;
        if (types.length === 0) return '0%';
        let totalFields = 0;
        let presentFields = 0;
        types.forEach(t => {
          const m = t.missing.length;
          const f = t.fields.length;
          const req = f + m;
          totalFields += req > 0 ? req : 4;
          presentFields += f > 0 ? f : Math.max(0, 4 - m);
        });
        if (totalFields === 0) return '100%';
        const pct = Math.round((presentFields / totalFields) * 100);
        return Math.min(Math.max(pct, 10), 100) + '%';
      },

      // ─────────────────────────────────────────────
      // ENTITIES & TOPICAL AUTHORITY GETTERS
      // ─────────────────────────────────────────────
      get entitiesData() {
        const res = (this.admin && this.admin.state && this.admin.state.lastDashboardResult)
          ? this.admin.state.lastDashboardResult
          : (window.baloa && window.baloa.analyzerData ? window.baloa.analyzerData : {});

        const schemaDetails = (res.schema && res.schema.details) ? res.schema.details : {};
        if (schemaDetails.entities && schemaDetails.entities.niche) {
          return schemaDetails.entities;
        }

        const eeat = res.eeat || {};
        const eeatDetails = eeat.details || {};
        if (eeatDetails.entities && eeatDetails.entities.niche) {
          return eeatDetails.entities;
        }

        const entitiesDetails = (res.entities && res.entities.details) ? res.entities.details : (res.entities || {});
        if (entitiesDetails && entitiesDetails.niche) {
          return entitiesDetails;
        }

        return {
          niche: '',
          niche_name: '',
          present: [],
          missing: [],
          coverage: 0
        };
      },

      get hasEntitiesData() {
        return !!(this.entitiesData && this.entitiesData.niche);
      },

      get entityNicheName() {
        return this.entitiesData.niche_name || 'Nicho Desconocido';
      },

      get entityCoveragePct() {
        return Math.round((this.entitiesData.coverage || 0) * 100);
      },

      get entityPresentCount() {
        return (this.entitiesData.present || []).length;
      },

      get entityMissingCount() {
        return (this.entitiesData.missing || []).length;
      },

      // ─────────────────────────────────────────────
      // 4-COMPONENT STATUS INDICATORS
      // ─────────────────────────────────────────────
      get componentStates() {
        const d = this.details;
        const jsonCount = d.json_ld_count || (Array.isArray(d.schemas) ? d.schemas.length : 0);
        const hasMicrodata = !!(d.microdata && d.microdata.found);
        const hasGraph = !!(d.has_graph || (d.connected_entities && d.connected_entities > 1));
        const hasAeo = !!(d.has_aeo_schemas || (d.aeo_types && d.aeo_types.length > 0));

        return {
          jsonLd: {
            name: 'JSON-LD',
            sub: jsonCount > 0 ? `${jsonCount} bloque(s) detectado(s)` : 'No detectado',
            status: jsonCount > 0 ? 'good' : 'empty',
            label: jsonCount > 0 ? `✓ ${jsonCount} bloque(s)` : '— Ausente'
          },
          microdata: {
            name: 'Microdata',
            sub: hasMicrodata ? `${d.microdata.types.length} tipo(s) HTML` : 'No detectado',
            status: hasMicrodata ? 'good' : 'empty',
            label: hasMicrodata ? '✓ Detectado' : '— No utilizado'
          },
          graph: {
            name: 'Estructura @graph',
            sub: hasGraph ? `${this.connectedEntitiesCount} entidades conectadas` : 'Bloques aislados',
            status: hasGraph ? 'good' : (jsonCount > 0 ? 'warn' : 'empty'),
            label: hasGraph ? '✓ Conectado' : (jsonCount > 0 ? '⚠ Aislado' : '— Sin grafo')
          },
          aeo: {
            name: 'AEO / IA Readiness',
            sub: hasAeo ? `${d.aeo_types.join(', ')}` : 'Sin marcado FAQ o QA',
            status: hasAeo ? 'good' : 'empty',
            label: hasAeo ? '✨ Apto AEO' : '— Básico'
          }
        };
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
          if (c.id === 'schema_present') {
            title = 'No se encontró ningún marcado Schema.org';
          } else if (c.id === 'schema_json_ld_valid') {
            title = 'JSON-LD con sintaxis inválida en el código';
          } else if (c.id === 'schema_entity_graph') {
            title = 'Entidades no conectadas mediante @graph';
          } else if (c.id.startsWith('schema_field_')) {
            const ctx = c.context || {};
            const type = ctx.type || 'Esquema';
            const field = ctx.field || 'campo';
            title = `${type} incompleto: falta propiedad recomendada '${field}'`;
          }

          const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
            ? this.admin.getProblemResolutionState(c, this.analyzedUrl)
            : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

          return {
            id: c.id,
            title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Optimiza los datos estructurados para maximizar la citabilidad.',
            hasAutofix: (c.id === 'schema_present' || c.id.startsWith('schema_field_')) || resState.canExecute,
            supportsAutofix: !!c.supports_autofix,
            resolutionState: resState,
            module: 'schema',
            url: this.analyzedUrl
          };
        });
      },

      get totalProblemsCount() {
        return this.criticalCount + this.warningCount;
      },

      // ─────────────────────────────────────────────
      // SCHEMA GRAPH VISUALIZATION DATA
      // ─────────────────────────────────────────────
      get graphNodes() {
        const types = this.detectedTypes;
        if (types.length === 0) return [];

        return types.map((t, idx) => {
          let icon = '🏷️';
          if (t.type === 'Article' || t.type === 'BlogPosting' || t.type === 'NewsArticle') icon = '📄';
          else if (t.type === 'Organization' || t.type === 'LocalBusiness') icon = '🏢';
          else if (t.type === 'WebPage' || t.type === 'WebSite') icon = '🌐';
          else if (t.type === 'BreadcrumbList') icon = '🔗';
          else if (t.type === 'FAQPage' || t.type === 'QAPage') icon = '❓';
          else if (t.type === 'Person') icon = '👤';
          else if (t.type === 'Product') icon = '🛍️';

          return {
            index: idx,
            type: t.type,
            icon,
            id: `#node-${t.type.toLowerCase()}-${idx + 1}`,
            status: t.status,
            fields: t.fields,
            missing: t.missing
          };
        });
      },

      get selectedGraphNode() {
        const nodes = this.graphNodes;
        if (nodes.length === 0) return null;
        return nodes[this.selectedGraphNodeIndex] || nodes[0];
      },

      // ─────────────────────────────────────────────
      // AEO SCHEMA (PRO)
      // ─────────────────────────────────────────────
      get aeoDetails() {
        const d = this.details;
        if (!d.has_aeo_schemas && (!d.aeo_types || d.aeo_types.length === 0)) {
          return null;
        }
        return {
          types: d.aeo_types || ['FAQPage'],
          hasAeo: true
        };
      },

      // ─────────────────────────────────────────────
      // RAW JSON-LD PRESENTATION
      // ─────────────────────────────────────────────
      get rawJsonLdFormatted() {
        if (this.builderNodes && this.builderNodes.length > 0) {
          const graphObj = {
            '@context': 'https://schema.org',
            '@graph': this.builderNodes
          };
          return JSON.stringify(graphObj, null, 2);
        }
        if (this.detectedTypes.length > 0) {
          const sample = {
            '@context': 'https://schema.org',
            '@graph': this.detectedTypes.map(t => ({
              '@type': t.type,
              '@id': `${this.analyzedUrl}#${t.type.toLowerCase()}`,
              ...(t.fields.reduce((acc, f) => { acc[f] = `...`; return acc; }, {}))
            }))
          };
          return JSON.stringify(sample, null, 2);
        }
        return '// No se detectaron bloques JSON-LD en el análisis.';
      },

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

      // ─────────────────────────────────────────────
      // BUILDER METHODS
      // ─────────────────────────────────────────────
      openBuilder() {
        this.mode = 'builder';
        this.saveStatus = 'idle';
        this.saveMessage = '';

        if (this.builderNodes.length === 0) {
          // Pre-populate with standard intelligent defaults based on detected types or page
          if (this.detectedTypes.length > 0) {
            this.builderNodes = this.detectedTypes.map(t => this.createDefaultNodeForType(t.type));
          } else {
            this.builderNodes = [
              this.createDefaultNodeForType('WebPage'),
              this.createDefaultNodeForType('Article')
            ];
          }
          this.activeNodeIndex = 0;
          this.syncToRawJson();
        }
      },

      closeBuilder() {
        this.mode = 'inspector';
        this.saveStatus = 'idle';
      },

      createDefaultNodeForType(type) {
        const baseId = `${this.analyzedUrl}#${type.toLowerCase()}`;
        if (type === 'Article' || type === 'BlogPosting') {
          return {
            '@type': type,
            '@id': baseId,
            'headline': document.title || 'Título del Artículo',
            'description': 'Descripción concisa del artículo para motores de búsqueda.',
            'author': { '@type': 'Person', 'name': 'Autor' },
            'publisher': { '@type': 'Organization', 'name': 'Sitio Web' },
            'datePublished': new Date().toISOString().split('T')[0]
          };
        }
        if (type === 'LocalBusiness' || type === 'Organization') {
          return {
            '@type': type,
            '@id': baseId,
            'name': 'Mi Negocio / Organización',
            'url': this.analyzedUrl,
            'telephone': '+34 900 000 000',
            'address': {
              '@type': 'PostalAddress',
              'streetAddress': 'Calle Principal 123',
              'addressLocality': 'Madrid',
              'addressCountry': 'ES'
            }
          };
        }
        if (type === 'FAQPage') {
          return {
            '@type': 'FAQPage',
            '@id': baseId,
            'mainEntity': [
              {
                '@type': 'Question',
                'name': '¿Cuál es el beneficio de este servicio?',
                'acceptedAnswer': {
                  '@type': 'Answer',
                  'text': 'Proporciona una solución rápida y optimizada para tus usuarios.'
                }
              }
            ]
          };
        }
        if (type === 'BreadcrumbList') {
          return {
            '@type': 'BreadcrumbList',
            '@id': baseId,
            'itemListElement': [
              { '@type': 'ListItem', 'position': 1, 'name': 'Inicio', 'item': this.analyzedUrl }
            ]
          };
        }
        if (type === 'Person') {
          return {
            '@type': 'Person',
            '@id': baseId,
            'name': 'Nombre del Autor',
            'url': this.analyzedUrl
          };
        }
        return {
          '@type': type,
          '@id': baseId,
          'name': type,
          'url': this.analyzedUrl
        };
      },

      selectNode(idx) {
        if (idx >= 0 && idx < this.builderNodes.length) {
          this.activeNodeIndex = idx;
        }
      },

      get activeNode() {
        if (this.builderNodes.length === 0) return null;
        return this.builderNodes[this.activeNodeIndex] || this.builderNodes[0];
      },

      addNode(type) {
        const newNode = this.createDefaultNodeForType(type);
        this.builderNodes.push(newNode);
        this.activeNodeIndex = this.builderNodes.length - 1;
        this.showAddTypeMenu = false;
        this.isDirty = true;
        this.syncToRawJson();
      },

      removeNode(idx) {
        if (this.builderNodes.length <= 1) {
          this.builderNodes = [];
          this.activeNodeIndex = 0;
        } else {
          this.builderNodes.splice(idx, 1);
          if (this.activeNodeIndex >= this.builderNodes.length) {
            this.activeNodeIndex = this.builderNodes.length - 1;
          }
        }
        this.isDirty = true;
        this.syncToRawJson();
      },

      // FAQ Helpers
      addFaqQuestion() {
        const node = this.activeNode;
        if (!node || node['@type'] !== 'FAQPage') return;
        if (!Array.isArray(node.mainEntity)) node.mainEntity = [];
        node.mainEntity.push({
          '@type': 'Question',
          'name': 'Nueva pregunta frecuente',
          'acceptedAnswer': {
            '@type': 'Answer',
            'text': 'Respuesta explicativa concisa para la pregunta.'
          }
        });
        this.isDirty = true;
        this.syncToRawJson();
      },

      removeFaqQuestion(idx) {
        const node = this.activeNode;
        if (!node || !Array.isArray(node.mainEntity)) return;
        node.mainEntity.splice(idx, 1);
        this.isDirty = true;
        this.syncToRawJson();
      },

      // Sync between visual form and raw JSON
      syncToRawJson() {
        this.builderRawJson = JSON.stringify(this.builderNodes, null, 2);
      },

      syncFromRawJson() {
        try {
          const parsed = JSON.parse(this.builderRawJson);
          if (Array.isArray(parsed)) {
            this.builderNodes = parsed;
          } else if (typeof parsed === 'object' && parsed !== null) {
            if (Array.isArray(parsed['@graph'])) {
              this.builderNodes = parsed['@graph'];
            } else {
              this.builderNodes = [parsed];
            }
          }
          this.isDirty = true;
          this.saveMessage = '';
          this.saveStatus = 'idle';
        } catch (e) {
          this.saveStatus = 'error';
          this.saveMessage = 'JSON con error de sintaxis: ' + e.message;
        }
      },

      validateBuilderBeforeSave() {
        if (!Array.isArray(this.builderNodes) || this.builderNodes.length === 0) {
          return 'Debes incluir al menos un nodo en el esquema.';
        }
        for (let i = 0; i < this.builderNodes.length; i++) {
          const n = this.builderNodes[i];
          if (!n['@type']) {
            return `El nodo #${i + 1} no tiene la propiedad obligatoria '@type'.`;
          }
          if (n['@type'] === 'FAQPage') {
            if (!Array.isArray(n.mainEntity) || n.mainEntity.length === 0) {
              return "FAQPage debe contener al menos una pregunta en 'mainEntity'.";
            }
          }
          if (n['@type'] === 'LocalBusiness' && (!n.name || String(n.name).trim() === '')) {
            return "LocalBusiness requiere una propiedad 'name' válida.";
          }
        }
        return null;
      },

      saveSchema() {
        if (this.builderTab === 'json') {
          this.syncFromRawJson();
        }

        const validationErr = this.validateBuilderBeforeSave();
        if (validationErr) {
          this.saveStatus = 'error';
          this.saveMessage = '✗ ' + validationErr;
          return;
        }

        this.saveStatus = 'saving';
        this.saveMessage = 'Validando y guardando esquema en la base de datos...';

        const postId = (typeof window.baloaSchemaBuilder !== 'undefined' && window.baloaSchemaBuilder.post_id)
          || (typeof window.BALOA !== 'undefined' && window.BALOA.post_id)
          || (typeof window.bsaSchemaBuilder !== 'undefined' && window.bsaSchemaBuilder.post_id)
          || 0;

        const nonce = (typeof window.baloaSchemaBuilder !== 'undefined' && window.baloaSchemaBuilder.nonce)
          || (typeof window.BALOA !== 'undefined' && window.BALOA.schema_builder_nonce)
          || (typeof window.bsaSchemaBuilder !== 'undefined' && window.bsaSchemaBuilder.nonce)
          || (typeof window.BALOA !== 'undefined' && window.BALOA.nonce)
          || '';

        const ajaxUrl = (typeof window.ajaxurl !== 'undefined' ? window.ajaxurl : (typeof window.BALOA !== 'undefined' ? window.BALOA.ajax_url : '/wp-admin/admin-ajax.php'));

        const self = this;
        jQuery.ajax({
          url: ajaxUrl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'baloa_structure_auditor_seo_save_schema',
            nonce: nonce,
            post_id: postId,
            schema_nodes: JSON.stringify(self.builderNodes)
          }
        }).done(function(res) {
          if (res.success) {
            self.saveStatus = 'success';
            self.saveMessage = '✓ ' + (res.data && res.data.message ? res.data.message : 'Esquema guardado y validado correctamente.');
            self.isDirty = false;
            if (typeof window.baloaSchemaBuilder !== 'undefined') {
              window.baloaSchemaBuilder.schema = JSON.parse(JSON.stringify(self.builderNodes));
            }
          } else {
            self.saveStatus = 'error';
            self.saveMessage = '✗ ' + (res.data && res.data.message ? res.data.message : 'Error al guardar el esquema.');
          }
        }).fail(function(xhr) {
          const errObj = xhr.responseJSON;
          const msg = errObj && errObj.data && errObj.data.message ? errObj.data.message : 'Error de comunicación con el servidor.';
          self.saveStatus = 'error';
          self.saveMessage = '✗ ' + msg;
        });
      },

      // ─────────────────────────────────────────────
      // ACTIONS & NAVIGATION
      // ─────────────────────────────────────────────
      toggleTechDetails() {
        this.showTechDetails = !this.showTechDetails;
      },

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      },

      copyRawJson() {
        const text = this.rawJsonLdFormatted;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(() => {
            alert('✓ JSON-LD copiado al portapapeles');
          });
        }
      },

      reanalyze() {
        if (this.loading) return;
        this._localLoading = true;
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('schema');
        } else {
          const scanBtn = document.getElementById('baloa-analyze-btn-dash') || document.querySelector('.btn-scan-trigger');
          if (scanBtn) scanBtn.click();
        }
        setTimeout(() => {
          this._localLoading = false;
        }, 1200);
      },

      solveProblem(problem, triggerEl) {
        if (!problem) return;
        const checkId = typeof problem === 'object' ? (problem.id || problem.checkId) : problem;
        if (checkId === 'schema_present' || String(checkId).startsWith('schema_field_')) {
          this.openBuilder();
          return;
        }
        const el = (triggerEl instanceof HTMLElement) ? triggerEl : (triggerEl && triggerEl.target instanceof HTMLElement ? triggerEl.target : (typeof window !== 'undefined' && window.event && window.event.target instanceof HTMLElement ? window.event.target : null));
        const resState = (typeof problem === 'object' && problem.resolutionState)
          ? problem.resolutionState
          : (this.admin && typeof this.admin.getProblemResolutionState === 'function' ? this.admin.getProblemResolutionState(problem, this.analyzedUrl) : null);

        if (resState && resState.state === 'A' && this.admin && typeof this.admin.openResolutionModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'schema';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'schema';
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
  window.baloaSchemaModule = baloaSchemaComponent;

  function registerBaloaSchema() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaSchemaModule', baloaSchemaComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaSchema);
  if (typeof Alpine !== 'undefined') {
    registerBaloaSchema();
  }
})();
