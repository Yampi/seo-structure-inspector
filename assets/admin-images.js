/**
 * Baloa Structure Auditor for SEO - Images Module Alpine.js Component
 *
 * Implements the SaaS UI design system:
 * - Visual & Progress (Hero gauge score, 5-metric KPI summary, healthy state confirmation)
 * - Action First (Priority issues with direct Solucionar ahora AutoFix / Review actions)
 * - Progressive Disclosure (Visual Gallery -> Filter / Search -> Image Detail Card -> Technical Table Drawer)
 * - Image as Protagonist (Visual thumbnails with direct status chips)
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA, jQuery, Alpine */
(function() {
  'use strict';

  function baloaImagesComponent() {
    return {
      // UI / Interaction State
      showAllImages: false,
      galleryFilter: 'all', // 'all' | 'ok' | 'issues'
      searchQuery: '',
      selectedImage: null,
      showTechDetails: false,
      showErrorDetails: false,
      copiedFeedback: false,
      _localLoading: false,

      init() {
        const handleImagesNav = (pId) => {
          if (!pId) return;
          this.galleryFilter = 'issues';
          this.showAllImages = true;
        };
        window.addEventListener('baloa:module-navigate', (e) => {
          if (e.detail && e.detail.module === 'images') {
            handleImagesNav(e.detail.problemId);
          }
        });
        if (this.admin && this.admin.state && this.admin.state.activeModule === 'images' && this.admin.state.selectedProblemId) {
          handleImagesNav(this.admin.state.selectedProblemId);
        }
        this.$nextTick(() => {
          const graphicsEl = this.$refs && this.$refs.heroGraphics;
          if (graphicsEl && window.BaloaHeroVisualSystem && typeof window.BaloaHeroVisualSystem.mountHero === 'function') {
            this._heroEngine = window.BaloaHeroVisualSystem.mountHero(graphicsEl, 'images');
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
          if (window.baloa && window.baloa.analyzerData && window.baloa.analyzerData.images) {
            return window.baloa.analyzerData.images;
          }
          return null;
        }
        return this.admin.state.lastDashboardResult.images || null;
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

      get gaugeProgressStyle() {
        const s = this.score !== null ? Math.min(Math.max(this.score, 0), 100) : 0;
        const circumference = 426;
        const offset = circumference - (s / 100) * circumference;
        return `stroke-dasharray: 426; stroke-dashoffset: ${offset}; stroke: ${this.tier.color};`;
      },

      get totalCount() {
        return typeof this.details.total === 'number' ? this.details.total : 0;
      },

      get isEmpty() {
        return this.totalCount === 0 || this.checks.some(c => c.id === 'images_present' && c.severity !== 'pass');
      },

      get noAltCount() {
        return typeof this.details.noalt_count === 'number' ? this.details.noalt_count : 0;
      },

      get emptyAltCount() {
        return typeof this.details.emptyalt_count === 'number' ? this.details.emptyalt_count : 0;
      },

      get totalAltIssuesCount() {
        return this.noAltCount + this.emptyAltCount;
      },

      get okAltCount() {
        const ok = this.totalCount - this.totalAltIssuesCount;
        return Math.max(0, ok);
      },

      get okAltPercent() {
        if (this.totalCount === 0) return 100;
        return Math.round((this.okAltCount / this.totalCount) * 100);
      },

      get genericCount() {
        return typeof this.details.generic_count === 'number' ? this.details.generic_count : 0;
      },

      // Con el fix de lazy aplicado, el punto está solucionado: esta pestaña no lo vuelve a señalar.
      get lazyFixApplied() {
        const check = this.checks.find(c => c.id === 'images_missing_lazy_loading');
        return !!check && (check.is_resolved === true || check.severity === 'pass');
      },

      get noLazyCount() {
        if (this.lazyFixApplied) return 0;
        return typeof this.details.nolazy_count === 'number' ? this.details.nolazy_count : 0;
      },

      get okLazyCount() {
        const ok = this.totalCount - this.noLazyCount;
        return Math.max(0, ok);
      },

      get nonWebpCount() {
        return typeof this.details.nonwebp_count === 'number' ? this.details.nonwebp_count : 0;
      },

      get modernFormatCount() {
        const ok = this.totalCount - this.nonWebpCount;
        return Math.max(0, ok);
      },

      get criticalCount() {
        return this.checks.filter(c => c.severity === 'error' || c.severity === 'critical').length;
      },

      get warningCount() {
        return this.checks.filter(c => c.severity === 'warning').length;
      },

      get totalProblemsCount() {
        return this.criticalCount + this.warningCount;
      },

      get totalImages() {
        return this.totalCount;
      },

      get auditedCount() {
        return this.totalCount;
      },

      get heroSummaryText() {
        const s = this.score;
        const total = this.totalCount;
        const noAlt = this.totalAltIssuesCount;
        const noLazy = this.noLazyCount;
        const crits = this.criticalCount;

        if (this.isEmpty) {
          return 'No se encontraron imágenes en el código HTML de esta página.';
        }
        if (s === null) {
          return 'Ejecuta una auditoría para inspeccionar el texto alternativo, carga diferida, formatos y estabilidad visual de tus imágenes.';
        }
        if (noAlt > 0 && crits > 0) {
          return `Se detectaron ${noAlt} imagen(es) con problemas de texto alternativo (ALT) que afectan directamente la accesibilidad y el posicionamiento visual.`;
        }
        if (crits > 0) {
          return `Se encontraron ${crits} problema(s) prioritario(s) en la configuración y renderizado de las imágenes de esta página.`;
        }
        if (noLazy > 0 || this.nonWebpCount > 0) {
          const pendientes = [];
          if (noLazy > 0) pendientes.push('carga diferida (lazy loading)');
          if (this.nonWebpCount > 0) pendientes.push('formatos modernos');
          return `Tus imágenes son accesibles, pero existen oportunidades de optimización en ${pendientes.join(' y ')}.`;
        }
        return 'Todas las imágenes analizadas cuentan con textos alternativos descriptivos, formatos optimizados y carga eficiente.';
      },

      // ─────────────────────────────────────────────
      // PRIORITY ISSUES (REQUIERE ATENCIÓN)
      // ─────────────────────────────────────────────
      get priorityProblems() {
        const issues = this.checks.filter(c => c.severity === 'error' || c.severity === 'critical' || c.severity === 'warning');

        // Order priority: 1. Missing Alt, 2. Empty Alt, 3. CLS Prevention, 4. Lazy loading, 5. Modern format, 6. Generic name, 7. Stuffed alt
        const orderMap = {
          'images_missing_alt': 1,
          'images_empty_alt': 2,
          'image_cls_prevention': 3,
          'images_missing_lazy_loading': 4,
          'images_webp_format': 5,
          'images_generic_filename': 6,
          'image_semantic_alt': 7,
          'images_present': 8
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
          let affectedScope = '1 página';

          if (c.id === 'images_missing_alt') {
            const count = c.context?.count || this.noAltCount || 1;
            title = count === 1 ? '1 imagen sin atributo ALT' : `${count} imágenes sin atributo ALT`;
            affectedScope = count === 1 ? '1 imagen' : `${count} imágenes`;
          } else if (c.id === 'images_empty_alt') {
            const count = c.context?.count || this.emptyAltCount || 1;
            title = count === 1 ? '1 imagen con texto ALT vacío' : `${count} imágenes con texto ALT vacío`;
            affectedScope = count === 1 ? '1 imagen' : `${count} imágenes`;
          } else if (c.id === 'images_missing_lazy_loading') {
            const count = c.context?.count || this.noLazyCount || 1;
            title = count === 1 ? '1 imagen sin carga diferida (lazy loading)' : `${count} imágenes sin carga diferida (lazy loading)`;
            affectedScope = count === 1 ? '1 imagen' : `${count} imágenes`;
          } else if (c.id === 'images_webp_format') {
            const count = c.context?.count || this.nonWebpCount || 1;
            title = count === 1 ? '1 imagen en formato tradicional (JPG/PNG)' : `${count} imágenes en formato tradicional (JPG/PNG)`;
            affectedScope = count === 1 ? '1 imagen' : `${count} imágenes`;
          } else if (c.id === 'images_generic_filename') {
            const count = c.context?.count || this.genericCount || 1;
            title = count === 1 ? '1 imagen con nombre de archivo genérico' : `${count} imágenes con nombres de archivo genéricos`;
            affectedScope = count === 1 ? '1 imagen' : `${count} imágenes`;
          } else if (c.id === 'image_cls_prevention') {
            const missing = c.context?.missing || 1;
            title = missing === 1 ? '1 imagen sin dimensiones explícitas (Riesgo CLS)' : `${missing} imágenes sin dimensiones explícitas (Riesgo CLS)`;
            affectedScope = missing === 1 ? '1 imagen' : `${missing} imágenes`;
          } else if (c.id === 'image_semantic_alt') {
            const stuffed = c.context?.stuffed || 1;
            title = stuffed === 1 ? '1 imagen con posible sobre-optimización en ALT' : `${stuffed} imágenes con posible sobre-optimización en ALT`;
            affectedScope = stuffed === 1 ? '1 imagen' : `${stuffed} imágenes`;
          }

          const resState = (this.admin && typeof this.admin.getProblemResolutionState === 'function')
            ? this.admin.getProblemResolutionState(c, this.analyzedUrl)
            : { state: 'D', key: 'no_autofix', canExecute: false, primaryCtaText: 'Revisar' };

          return {
            id: c.id,
            title: title,
            severity: sevKey,
            severityLabel: sevLabel,
            recommendation: c.recommendation || c.message || 'Optimiza esta propiedad para mejorar accesibilidad y velocidad.',
            hasAutofix: resState.canExecute,
            supportsAutofix: !!c.supports_autofix,
            resolutionState: resState,
            affectedScope: affectedScope,
            context: c.context || {},
            module: 'images',
            url: this.analyzedUrl
          };
        });
      },

      // ─────────────────────────────────────────────
      // PRO DETAILS (IF AVAILABLE)
      // ─────────────────────────────────────────────
      get proDetails() {
        const d = this.details;
        if (!d.cls_stats && !d.alt_semantics) return null;

        const cls = d.cls_stats || {};
        const altSem = d.alt_semantics || {};
        const total = cls.total || this.totalCount;
        const missingDims = cls.missing_dimensions || 0;
        const stuffed = altSem.stuffed_alts || 0;
        const withDims = Math.max(0, total - missingDims);
        const dimsPercent = total > 0 ? Math.round((withDims / total) * 100) : 100;

        return {
          total: total,
          missingDimensions: missingDims,
          withDimensions: withDims,
          dimsPercent: dimsPercent,
          stuffedAlts: stuffed,
          isClsSafe: missingDims === 0
        };
      },

      // ─────────────────────────────────────────────
      // ALL IMAGES INVENTORY & MODELING
      // ─────────────────────────────────────────────
      get allImagesList() {
        const list = [];
        const seenUrls = new Set();

        // 1. Gather all samples from checks context
        const noAltSamples = new Set();
        const emptyAltSamples = new Set();
        const genericSamples = new Set();
        const noLazySamples = new Set();
        const nonWebpSamples = new Set();

        this.checks.forEach(c => {
          const samples = Array.isArray(c.context?.samples) ? c.context.samples : [];
          if (c.id === 'images_missing_alt') {
            samples.forEach(s => noAltSamples.add(s));
          } else if (c.id === 'images_empty_alt') {
            samples.forEach(s => emptyAltSamples.add(s));
          } else if (c.id === 'images_generic_filename') {
            samples.forEach(s => genericSamples.add(s));
          } else if (c.id === 'images_missing_lazy_loading') {
            if (!this.lazyFixApplied) samples.forEach(s => noLazySamples.add(s));
          } else if (c.id === 'images_webp_format') {
            samples.forEach(s => nonWebpSamples.add(s));
          }
        });

        // 2. Base list of all candidate URLs
        const allUrls = [];
        if (Array.isArray(this.details.samples)) {
          this.details.samples.forEach(u => allUrls.push(u));
        }
        if (Array.isArray(this.details.all)) {
          this.details.all.forEach(u => allUrls.push(u));
        }
        [...noAltSamples, ...emptyAltSamples, ...genericSamples, ...noLazySamples, ...nonWebpSamples].forEach(u => {
          allUrls.push(u);
        });

        // 3. Build comprehensive item models
        allUrls.forEach(url => {
          if (!url || seenUrls.has(url)) return;
          seenUrls.add(url);

          const filename = this.extractFilename(url);
          const ext = this.extractExtension(url).toUpperCase();
          const isModern = ['WEBP', 'AVIF', 'SVG'].includes(ext);

          const isMissingAlt = noAltSamples.has(url);
          const isEmptyAlt = emptyAltSamples.has(url);
          const isGenericName = genericSamples.has(url) || this.testGenericName(filename);
          const isNoLazy = noLazySamples.has(url);
          const isNonWebp = nonWebpSamples.has(url) || (!isModern && ['JPG', 'JPEG', 'PNG', 'GIF'].includes(ext));

          // Calculate issues specific to this image
          const issues = [];
          if (isMissingAlt) issues.push({ label: 'Sin atributo ALT', severity: 'critical' });
          if (isEmptyAlt) issues.push({ label: 'ALT vacío', severity: 'warning' });
          if (isNoLazy) issues.push({ label: 'Sin lazy loading', severity: 'warning' });
          if (isNonWebp) issues.push({ label: 'Formato tradicional (no WebP)', severity: 'warning' });
          if (isGenericName) issues.push({ label: 'Nombre genérico', severity: 'warning' });

          const hasCritical = isMissingAlt;
          const hasIssues = issues.length > 0;

          list.push({
            src: url,
            filename: filename,
            extension: ext || 'IMG',
            isModernFormat: isModern,
            isMissingAlt: isMissingAlt,
            isEmptyAlt: isEmptyAlt,
            hasAltOk: !isMissingAlt && !isEmptyAlt,
            isNoLazy: isNoLazy,
            isLazyOk: !isNoLazy,
            isGenericName: isGenericName,
            isNonWebp: isNonWebp,
            hasIssues: hasIssues,
            hasCritical: hasCritical,
            issues: issues,
            statusBadge: hasCritical ? 'Crítico' : (hasIssues ? 'Atención' : 'Correcto'),
            statusClass: hasCritical ? 'status-bad' : (hasIssues ? 'status-warn' : 'status-pass')
          });
        });

        return list;
      },

      get filteredImagesList() {
        let list = this.allImagesList;

        // Filter by tab status
        if (this.galleryFilter === 'ok') {
          list = list.filter(img => !img.hasIssues);
        } else if (this.galleryFilter === 'issues') {
          list = list.filter(img => img.hasIssues);
        }

        // Filter by search term
        if (this.searchQuery.trim()) {
          const q = this.searchQuery.trim().toLowerCase();
          list = list.filter(img => img.filename.toLowerCase().includes(q) || img.src.toLowerCase().includes(q));
        }

        return list;
      },

      get visibleImagesList() {
        const list = this.filteredImagesList;
        if (this.showAllImages) {
          return list;
        }
        return list.slice(0, 8);
      },

      get allTechnicalImages() {
        return this.allImagesList;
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

      // ─────────────────────────────────────────────
      // HELPER FUNCTIONS
      // ─────────────────────────────────────────────
      extractFilename(url) {
        try {
          const clean = url.split('?')[0].split('#')[0];
          const parts = clean.split('/');
          const last = parts[parts.length - 1];
          return last || 'imagen.jpg';
        } catch (e) {
          return 'imagen.jpg';
        }
      },

      extractExtension(url) {
        try {
          const filename = this.extractFilename(url);
          const parts = filename.split('.');
          if (parts.length > 1) {
            return parts[parts.length - 1].toLowerCase();
          }
          return '';
        } catch (e) {
          return '';
        }
      },

      testGenericName(filename) {
        const name = filename.replace(/\.[^/.]+$/, '');
        return /^(image|img|pic|photo|dsc|screenshot|capture|pantalla)[-_]?\d+$/i.test(name);
      },

      // ─────────────────────────────────────────────
      // ACTIONS & INTERACTIONS
      // ─────────────────────────────────────────────
      reanalyze() {
        if (this.loading) return;
        this._localLoading = true;
        if (this.admin && typeof this.admin.reanalyzeModule === 'function') {
          this.admin.reanalyzeModule('images');
        } else {
          const scanBtn = document.getElementById('baloa-run-scan-btn') || document.querySelector('.btn-scan-trigger') || document.getElementById('baloa-analyze-btn-dash');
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
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'images';
          const url = (typeof problem === 'object' && problem.url) ? problem.url : this.analyzedUrl;
          this.admin.openResolutionModal(checkId, mod, url, el);
          return;
        }

        if (resState && resState.state === 'B' && this.admin && typeof this.admin.openProModal === 'function') {
          const mod = (typeof problem === 'object' && problem.module) ? problem.module : 'images';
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

      openImageDetail(img) {
        this.selectedImage = img;
      },

      closeImageDetail() {
        this.selectedImage = null;
      },

      setGalleryFilter(f) {
        this.galleryFilter = f;
      },

      toggleShowAllImages() {
        this.showAllImages = !this.showAllImages;
      },

      toggleTechDetails() {
        this.showTechDetails = !this.showTechDetails;
      },

      toggleErrorDetails() {
        this.showErrorDetails = !this.showErrorDetails;
      },

      openAnalyzedPage() {
        if (this.analyzedUrl) {
          window.open(this.analyzedUrl, '_blank', 'noopener,noreferrer');
        }
      },

      copyImageUrl(url) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(url).then(() => {
          this.copiedFeedback = true;
          setTimeout(() => {
            this.copiedFeedback = false;
          }, 2000);
        });
      }
    };
  }

  // Register on window and Alpine
  window.baloaImagesModule = baloaImagesComponent;

  function registerBaloaImages() {
    if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
      Alpine.data('baloaImagesModule', baloaImagesComponent);
    }
  }

  document.addEventListener('alpine:init', registerBaloaImages);
  if (typeof Alpine !== 'undefined') {
    registerBaloaImages();
  }
})();
