/**
 * Baloa Structure Auditor for SEO - Hero Visual Responsive Hybrid Engine
 *
 * Provides shared responsive Canvas & SVG thematic visual system for module heroes.
 * Supports:
 * - 5 Breakpoints: Desktop (>=1280px), Tablet-Lg (1024-1279px), Tablet (768-1023px), Mobile (480-767px), Mobile-XS (<480px)
 * - 30 FPS throttled RAF loop with sub-millisecond precision
 * - IntersectionObserver pausing when off-screen or tab hidden
 * - ResizeObserver with DPR-capped buffer scaling (Math.min(DPR, 2))
 * - Immediate auto-recovery when unhidden via Alpine x-show
 * - prefers-reduced-motion compliance (instant static frame)
 * - Dark & Light mode color palette adaptation
 * - 11 Distinct, Conceptually Unique Renderers
 *
 * @package BaloaStructureAuditorSEO
 */
/* global BALOA */
(function() {
  'use strict';

  /**
   * Color palettes for Light and Dark UI themes according to specifications.
   */
  const THEME_PALETTES = {
    light: {
      blue: '#3B82F6',
      blueLight: '#93C5FD',
      blueVeryLight: '#DBEAFE',
      blueArea: 'rgba(59, 130, 246, 0.08)',
      green: '#10B981',
      greenLight: '#34D399',
      orange: '#F59E0B',
      orangeLight: '#FCD34D',
      yellow: '#FACC15',
      red: '#EF4444',
      purple: '#8B5CF6',
      purpleLight: '#C084FC',
      teal: '#14B8A6',
      tealLight: '#5EEAD4',
      cyan: '#06B6D4',
      cyanLight: '#67E8F9',
      rose: '#F43F5E',
      roseLight: '#FDA4AF',
      pink: '#EC4899',
      pinkLight: '#F472B6',
      lime: '#84CC16',
      limeLight: '#BEF264',
      textPrimary: '#111827',
      textSecondary: '#4B5563',
      textTertiary: '#6B7280',
      bgHero: '#FFFFFF',
      bgAmbientStart: '#EFF6FF',
      bgAmbientEnd: '#DBEAFE',
      border: '#E5E7EB',
      decoIcon: 'rgba(147, 197, 253, 0.55)',
      nodeActiveShadow: 'rgba(59, 130, 246, 0.15)',
      nodeBg: '#FFFFFF',
      gridLine: 'rgba(229, 231, 235, 0.6)'
    },
    dark: {
      blue: '#60A5FA',
      blueLight: '#93C5FD',
      blueVeryLight: 'rgba(96, 165, 250, 0.12)',
      blueArea: 'rgba(96, 165, 250, 0.09)',
      green: '#34D399',
      greenLight: '#6EE7B7',
      orange: '#FBBF24',
      orangeLight: '#FDE68A',
      yellow: '#FDE047',
      red: '#F87171',
      purple: '#A78BFA',
      purpleLight: '#DDD6FE',
      teal: '#2DD4BF',
      tealLight: '#99F6E4',
      cyan: '#22D3EE',
      cyanLight: '#A5F3FC',
      rose: '#FB7185',
      roseLight: '#FECDD3',
      pink: '#F472B6',
      pinkLight: '#FBCFE8',
      lime: '#A3E635',
      limeLight: '#D9F99D',
      textPrimary: '#F9FAFB',
      textSecondary: '#9CA3AF',
      textTertiary: '#6B7280',
      bgHero: '#111827',
      bgAmbientStart: 'rgba(30, 58, 138, 0.25)',
      bgAmbientEnd: 'rgba(17, 24, 39, 0.4)',
      border: 'rgba(255, 255, 255, 0.08)',
      decoIcon: 'rgba(147, 197, 253, 0.25)',
      nodeActiveShadow: 'rgba(96, 165, 250, 0.25)',
      nodeBg: '#1E293B',
      gridLine: 'rgba(255, 255, 255, 0.05)'
    }
  };

  /**
   * Base Engine managing Canvas sizing, observers, RAF loop and lifecycle.
   */
  class BaloaHeroVisualEngine {
    constructor(containerEl, rendererFactory) {
      if (!containerEl) return;
      this.container = containerEl;
      this.canvas = containerEl.querySelector('canvas') || this.createCanvas();
      this.ctx = this.canvas.getContext('2d');
      
      this.width = 0;
      this.height = 0;
      this.dpr = Math.min(window.devicePixelRatio || 1, 2);
      this.rafId = null;
      this.lastFrameTime = 0;
      this.fpsThrottle = 1000 / 30; // 30 FPS target
      this.startTime = performance.now();
      
      this.isVisible = false;
      this.isTabActive = true;
      this.breakpoint = 'desktop';
      this.complexity = 1.0;
      
      // Reduced motion media query
      this.reducedMotionMQ = window.matchMedia('(prefers-reduced-motion: reduce)');
      this.isReducedMotion = this.reducedMotionMQ.matches;
      this.onReducedMotionChange = (e) => {
        this.isReducedMotion = e.matches;
        if (this.isReducedMotion) {
          this.stopLoop();
          this.drawStatic();
        } else if (this.isVisible && this.isTabActive) {
          this.startLoop();
        }
      };
      if (this.reducedMotionMQ.addEventListener) {
        this.reducedMotionMQ.addEventListener('change', this.onReducedMotionChange);
      }

      this.renderer = typeof rendererFactory === 'function' ? rendererFactory(this) : null;
      
      this.initObservers();
      this.updateSize();
    }

    createCanvas() {
      const c = document.createElement('canvas');
      c.className = 'bsa-hero__canvas';
      this.container.appendChild(c);
      return c;
    }

    getTheme() {
      const htmlTheme = document.documentElement.getAttribute('data-theme');
      const bodyTheme = document.body.getAttribute('data-theme');
      return (htmlTheme === 'dark' || bodyTheme === 'dark') ? 'dark' : 'light';
    }

    getPalette() {
      return THEME_PALETTES[this.getTheme()] || THEME_PALETTES.light;
    }

    updateSize() {
      if (!this.container || !this.canvas) return false;
      const rect = this.container.getBoundingClientRect();
      const w = Math.round(rect.width);
      const h = Math.round(rect.height);

      if (w <= 0 || h <= 0) return false;

      this.width = w;
      this.height = h;

      // Classify breakpoint
      const screenW = window.innerWidth || document.documentElement.clientWidth || 1280;
      if (screenW >= 1280) {
        this.breakpoint = 'desktop';
        this.complexity = 1.0;
      } else if (screenW >= 1024) {
        this.breakpoint = 'tablet-lg';
        this.complexity = 0.85;
      } else if (screenW >= 768) {
        this.breakpoint = 'tablet';
        this.complexity = 0.65;
      } else if (screenW >= 480) {
        this.breakpoint = 'mobile';
        this.complexity = 0.45;
      } else {
        this.breakpoint = 'mobile-sm';
        this.complexity = 0.30;
      }

      this.dpr = Math.min(window.devicePixelRatio || 1, 2);
      this.canvas.width = Math.round(w * this.dpr);
      this.canvas.height = Math.round(h * this.dpr);
      this.canvas.style.width = `${w}px`;
      this.canvas.style.height = `${h}px`;

      this.ctx.setTransform(1, 0, 0, 1, 0, 0);
      this.ctx.scale(this.dpr, this.dpr);

      if (this.isReducedMotion) {
        this.drawStatic();
      }
      return true;
    }

    initObservers() {
      this.intersectionObserver = new IntersectionObserver((entries) => {
        const entry = entries[0];
        this.isVisible = entry && entry.isIntersecting;
        if (this.isVisible && this.isTabActive && !this.isReducedMotion) {
          const resized = this.updateSize();
          if (resized || this.width > 0) {
            this.startLoop();
          }
        } else {
          this.stopLoop();
        }
      }, { threshold: 0.05 });
      this.intersectionObserver.observe(this.container);

      this.resizeObserver = new ResizeObserver((entries) => {
        const entry = entries[0];
        if (entry && entry.contentRect) {
          const w = Math.round(entry.contentRect.width);
          const h = Math.round(entry.contentRect.height);
          if (w > 0 && h > 0) {
            const sizeChanged = (w !== this.width || h !== this.height);
            if (sizeChanged) {
              this.updateSize();
            }
            if (!this.rafId && !this.isReducedMotion && this.isTabActive && this.isVisible) {
              this.startLoop();
            } else if (this.isReducedMotion) {
              this.drawStatic();
            }
          }
        }
      });
      this.resizeObserver.observe(this.container);
    }

    setTabActive(active) {
      this.isTabActive = !!active;
      if (this.isTabActive && this.isVisible && !this.isReducedMotion) {
        this.updateSize();
        this.startLoop();
      } else {
        this.stopLoop();
      }
    }

    startLoop() {
      if (this.rafId !== null || this.isReducedMotion) return;
      this.lastFrameTime = performance.now();
      const loop = (time) => {
        this.rafId = requestAnimationFrame(loop);
        const delta = time - this.lastFrameTime;
        if (delta >= this.fpsThrottle) {
          this.lastFrameTime = time - (delta % this.fpsThrottle);
          this.renderFrame(time);
        }
      };
      this.rafId = requestAnimationFrame(loop);
    }

    stopLoop() {
      if (this.rafId !== null) {
        cancelAnimationFrame(this.rafId);
        this.rafId = null;
      }
    }

    drawStatic() {
      this.renderFrame(this.startTime + 2500, true);
    }

    renderFrame(time, isStatic = false) {
      if (!this.ctx || this.width <= 0 || this.height <= 0) {
        this.updateSize();
        if (this.width <= 0 || this.height <= 0) return;
      }
      this.ctx.clearRect(0, 0, this.width, this.height);

      if (this.renderer && typeof this.renderer.draw === 'function') {
        const elapsed = (time - this.startTime) / 1000;
        const palette = this.getPalette();
        this.renderer.draw(this.ctx, {
          width: this.width,
          height: this.height,
          breakpoint: this.breakpoint,
          complexity: this.complexity,
          palette: palette,
          elapsed: isStatic ? 2.5 : elapsed,
          isStatic: isStatic
        });
      }
    }

    destroy() {
      this.stopLoop();
      if (this.intersectionObserver) this.intersectionObserver.disconnect();
      if (this.resizeObserver) this.resizeObserver.disconnect();
      if (this.reducedMotionMQ && this.reducedMotionMQ.removeEventListener) {
        this.reducedMotionMQ.removeEventListener('change', this.onReducedMotionChange);
      }
    }
  }

  /**
   * Helper drawing Atmospheric Ambient Glow & Floating Geometric Symbols
   */
  function drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, primaryColor, secondaryColor) {
    ctx.save();
    const grad = ctx.createRadialGradient(
      width * 0.55, height * 0.50, 10,
      width * 0.55, height * 0.50, width * 0.65
    );
    grad.addColorStop(0, palette.blueArea);
    grad.addColorStop(0.70, 'rgba(255,255,255,0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, height);

    const time = isStatic ? 1.5 : elapsed;
    const icons = [
      { type: 'plus', x: 0.12, y: 0.20, size: 6, speed: 0.8, phase: 0.0 },
      { type: 'circle', x: 0.40, y: 0.16, size: 3.5, speed: 0.6, phase: 1.2 },
      { type: 'diamond', x: 0.60, y: 0.22, size: 7, speed: 0.7, phase: 2.4 },
      { type: 'sparkle', x: 0.25, y: 0.85, size: 5.5, speed: 0.9, phase: 3.6 }
    ];

    ctx.strokeStyle = palette.decoIcon;
    ctx.fillStyle = palette.decoIcon;
    ctx.lineWidth = 1.6;

    icons.forEach(ic => {
      const floatY = (Math.sin(time * ic.speed + ic.phase) * 3);
      const px = ic.x * width;
      const py = ic.y * height + floatY;

      ctx.save();
      ctx.translate(px, py);

      if (ic.type === 'plus') {
        const s = ic.size / 2;
        ctx.beginPath();
        ctx.moveTo(-s, 0); ctx.lineTo(s, 0);
        ctx.moveTo(0, -s); ctx.lineTo(0, s);
        ctx.stroke();
      } else if (ic.type === 'circle') {
        ctx.beginPath();
        ctx.arc(0, 0, ic.size, 0, Math.PI * 2);
        ctx.stroke();
      } else if (ic.type === 'diamond') {
        const s = ic.size / 2;
        ctx.beginPath();
        ctx.moveTo(0, -s); ctx.lineTo(s, 0); ctx.lineTo(0, s); ctx.lineTo(-s, 0);
        ctx.closePath();
        ctx.stroke();
      } else if (ic.type === 'sparkle') {
        const s = ic.size / 2;
        ctx.beginPath();
        ctx.moveTo(0, -s); ctx.lineTo(s, 0); ctx.lineTo(0, s); ctx.lineTo(-s, 0);
        ctx.closePath();
        ctx.fill();
      }
      ctx.restore();
    });

    ctx.restore();
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 1. HTML STRUCTURE HERO RENDERER (Heading Hierarchy Tree + DOM Nesting)
  // ─────────────────────────────────────────────────────────────────────────
  class HTMLStructureHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.blue, palette.cyan);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        const time = isStatic ? 1.0 : elapsed;
        
        // Heading Tree Nodes: H1 (Root) -> H2 (2 nodes) -> H3 (3 nodes)
        const root = { x: width * 0.10, y: height * 0.46, label: 'H1', color: palette.blue };
        const h2Nodes = [
          { x: width * 0.24, y: height * 0.28, label: 'H2', color: palette.cyan },
          { x: width * 0.24, y: height * 0.64, label: 'H2', color: palette.cyan }
        ];
        const h3Nodes = [
          { x: width * 0.38, y: height * 0.18, label: 'H3', parentIdx: 0, color: palette.teal },
          { x: width * 0.38, y: height * 0.38, label: 'H3', parentIdx: 0, color: palette.teal },
          { x: width * 0.38, y: height * 0.72, label: 'H3', parentIdx: 1, color: palette.teal }
        ];

        ctx.save();
        // Draw Connecting Hierarchy Branches
        ctx.lineWidth = 2;
        h2Nodes.forEach(h2 => {
          ctx.strokeStyle = palette.blueLight;
          ctx.beginPath();
          ctx.moveTo(root.x + 12, root.y);
          ctx.bezierCurveTo(
            (root.x + h2.x) / 2, root.y,
            (root.x + h2.x) / 2, h2.y,
            h2.x - 10, h2.y
          );
          ctx.stroke();
        });

        h3Nodes.forEach(h3 => {
          const parent = h2Nodes[h3.parentIdx];
          ctx.strokeStyle = palette.tealLight;
          ctx.beginPath();
          ctx.moveTo(parent.x + 10, parent.y);
          ctx.bezierCurveTo(
            (parent.x + h3.x) / 2, parent.y,
            (parent.x + h3.x) / 2, h3.y,
            h3.x - 8, h3.y
          );
          ctx.stroke();
        });

        // Animated Signal Pulse traversing tree
        const pulseT = (time * 0.8) % 1.0;
        const pulseH2 = h2Nodes[0];
        const px = root.x + (pulseH2.x - root.x) * pulseT;
        const py = root.y + (pulseH2.y - root.y) * pulseT;
        ctx.fillStyle = palette.green;
        ctx.beginPath();
        ctx.arc(px, py, 3.5, 0, Math.PI * 2);
        ctx.fill();

        // Draw Root H1 Node
        ctx.fillStyle = palette.nodeActiveShadow;
        ctx.beginPath();
        ctx.arc(root.x, root.y, 18, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = palette.blue;
        ctx.beginPath();
        ctx.arc(root.x, root.y, 12, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 9px system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(root.label, root.x, root.y);

        // Draw H2 Nodes
        h2Nodes.forEach(n => {
          ctx.fillStyle = palette.nodeBg;
          ctx.strokeStyle = n.color;
          ctx.lineWidth = 2;
          ctx.beginPath();
          ctx.arc(n.x, n.y, 10, 0, Math.PI * 2);
          ctx.fill();
          ctx.stroke();
          ctx.fillStyle = n.color;
          ctx.font = 'bold 8px system-ui, sans-serif';
          ctx.fillText(n.label, n.x, n.y);
        });

        // Draw H3 Nodes
        h3Nodes.forEach(n => {
          ctx.fillStyle = palette.nodeBg;
          ctx.strokeStyle = n.color;
          ctx.lineWidth = 1.5;
          ctx.beginPath();
          ctx.arc(n.x, n.y, 8, 0, Math.PI * 2);
          ctx.fill();
          ctx.stroke();
          ctx.fillStyle = n.color;
          ctx.font = 'bold 7px system-ui, sans-serif';
          ctx.fillText(n.label, n.x, n.y);
        });

        // Semantic DOM Nesting Bars at Bottom
        const domTags = [
          { label: '<header>', x: width * 0.08, w: 46, color: palette.blue },
          { label: '<main>', x: width * 0.20, w: 58, color: palette.green },
          { label: '<footer>', x: width * 0.35, w: 44, color: palette.purple }
        ];
        const barY = height * 0.88;
        domTags.forEach(tag => {
          ctx.fillStyle = palette.blueArea;
          ctx.strokeStyle = tag.color;
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.roundRect(tag.x, barY - 14, tag.w, 16, 4);
          ctx.fill();
          ctx.stroke();
          ctx.fillStyle = tag.color;
          ctx.font = '8px monospace';
          ctx.textAlign = 'center';
          ctx.fillText(tag.label, tag.x + tag.w / 2, barY - 6);
        });

        ctx.restore();
      } else {
        // Mobile / Tablet simplified Heading Hierarchy
        ctx.save();
        ctx.strokeStyle = palette.blue;
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.arc(width * 0.18, height * 0.50, 10, 0, Math.PI * 2);
        ctx.stroke();
        ctx.fillStyle = palette.blue;
        ctx.font = 'bold 8px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText('H1', width * 0.18, height * 0.50 + 3);
        ctx.restore();
      }
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 2. SCHEMA HERO RENDERER (Semantic Knowledge Graph & Entity Triples)
  // ─────────────────────────────────────────────────────────────────────────
  class SchemaHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.teal, palette.purple);

      const time = isStatic ? 1.5 : elapsed;
      const cx = width * 0.25;
      const cy = height * 0.50;

      ctx.save();
      // Orbiting Concentric Discovery Rings
      ctx.strokeStyle = palette.gridLine;
      ctx.lineWidth = 1;
      ctx.setLineDash([3, 3]);
      ctx.beginPath();
      ctx.ellipse(cx, cy, width * 0.16, height * 0.38, 0, 0, Math.PI * 2);
      ctx.stroke();
      ctx.setLineDash([]);

      // Entity Nodes
      const entities = [
        { label: 'Person', type: 'author', angle: 0.8 + time * 0.15, dist: 0.15, color: palette.blue, r: 9 },
        { label: 'Org', type: 'publisher', angle: 2.3 + time * 0.15, dist: 0.14, color: palette.purple, r: 8.5 },
        { label: 'Rating', type: 'aggregateRating', angle: 3.9 + time * 0.15, dist: 0.16, color: palette.orange, r: 8 },
        { label: 'Breadcrumb', type: 'itemList', angle: 5.2 + time * 0.15, dist: 0.13, color: palette.green, r: 8 }
      ];

      // Draw Connections to Satellite Entities
      entities.forEach((ent, i) => {
        const ex = cx + Math.cos(ent.angle) * (width * ent.dist);
        const ey = cy + Math.sin(ent.angle) * (height * 0.35);

        ctx.strokeStyle = ent.color;
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.lineTo(ex, ey);
        ctx.stroke();

        // Flowing Triples Particle along link
        const ptT = ((time * 0.6 + i * 0.25) % 1.0);
        const px = cx + (ex - cx) * ptT;
        const py = cy + (ey - cy) * ptT;
        ctx.fillStyle = ent.color;
        ctx.beginPath();
        ctx.arc(px, py, 2.5, 0, Math.PI * 2);
        ctx.fill();

        // Satellite Entity Node
        ctx.fillStyle = palette.nodeBg;
        ctx.strokeStyle = ent.color;
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        ctx.arc(ex, ey, ent.r, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = ent.color;
        ctx.font = 'bold 7px system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(ent.label, ex, ey);
      });

      // Central Hub Entity Node (@type: WebSite / Article)
      const pulseSize = 18 + Math.sin(time * 2) * 3;
      ctx.fillStyle = palette.nodeActiveShadow;
      ctx.beginPath();
      ctx.arc(cx, cy, pulseSize, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = palette.teal;
      ctx.beginPath();
      ctx.arc(cx, cy, 14, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#FFFFFF';
      ctx.font = 'bold 8px system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('{ @ }', cx, cy);

      // JSON-LD Triple Badge
      ctx.fillStyle = palette.tealLight;
      ctx.font = 'bold 8px monospace';
      ctx.textAlign = 'left';
      ctx.fillText('schema:Article', cx - 28, cy - 24);

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 3. META TAGS HERO RENDERER (Dual Circular SERP Limit Gauges & OG 1200x630)
  // ─────────────────────────────────────────────────────────────────────────
  class MetaTagsHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.blue, palette.green);

      const time = isStatic ? 1.0 : elapsed;
      const cx = width * 0.22;
      const cy = height * 0.50;

      ctx.save();
      // Outer Arc: Title Length Gauge (54/60 chars = 90%)
      const outerR = Math.min(height * 0.36, 42);
      const titlePct = 0.90;
      ctx.lineWidth = 6;
      ctx.strokeStyle = palette.gridLine;
      ctx.beginPath();
      ctx.arc(cx, cy, outerR, -Math.PI * 0.75, Math.PI * 0.75);
      ctx.stroke();

      ctx.strokeStyle = palette.green;
      ctx.beginPath();
      ctx.arc(cx, cy, outerR, -Math.PI * 0.75, -Math.PI * 0.75 + (Math.PI * 1.5 * titlePct));
      ctx.stroke();

      // Inner Arc: Meta Description Gauge (145/160 chars = 90%)
      const innerR = outerR - 10;
      const descPct = 0.88;
      ctx.lineWidth = 5;
      ctx.strokeStyle = palette.gridLine;
      ctx.beginPath();
      ctx.arc(cx, cy, innerR, -Math.PI * 0.75, Math.PI * 0.75);
      ctx.stroke();

      ctx.strokeStyle = palette.blue;
      ctx.beginPath();
      ctx.arc(cx, cy, innerR, -Math.PI * 0.75, -Math.PI * 0.75 + (Math.PI * 1.5 * descPct));
      ctx.stroke();

      // Central Gauge Label
      ctx.fillStyle = palette.textPrimary;
      ctx.font = 'bold 10px system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('54/60c', cx, cy - 3);
      ctx.fillStyle = palette.textSecondary;
      ctx.font = '7px system-ui, sans-serif';
      ctx.fillText('145/160c', cx, cy + 8);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // Open Graph Social Frame 1200x630 Guide Box
        const ogX = width * 0.38;
        const ogY = height * 0.25;
        const ogW = width * 0.18;
        const ogH = ogW * (630 / 1200);

        ctx.strokeStyle = palette.purple;
        ctx.lineWidth = 1.2;
        ctx.setLineDash([3, 3]);
        ctx.strokeRect(ogX, ogY, ogW, ogH);
        ctx.setLineDash([]);

        // Viewfinder Corner Brackets
        const bk = 5;
        ctx.strokeStyle = palette.purple;
        ctx.lineWidth = 1.8;
        // Top-left
        ctx.beginPath(); ctx.moveTo(ogX, ogY + bk); ctx.lineTo(ogX, ogY); ctx.lineTo(ogX + bk, ogY); ctx.stroke();
        // Top-right
        ctx.beginPath(); ctx.moveTo(ogX + ogW - bk, ogY); ctx.lineTo(ogX + ogW, ogY); ctx.lineTo(ogX + ogW, ogY + bk); ctx.stroke();
        // Bottom-left
        ctx.beginPath(); ctx.moveTo(ogX, ogY + ogH - bk); ctx.lineTo(ogX, ogY + ogH); ctx.lineTo(ogX + bk, ogY + ogH); ctx.stroke();
        // Bottom-right
        ctx.beginPath(); ctx.moveTo(ogX + ogW - bk, ogY + ogH); ctx.lineTo(ogX + ogW, ogY + ogH); ctx.lineTo(ogX + ogW, ogY + ogH - bk); ctx.stroke();

        ctx.fillStyle = palette.purple;
        ctx.font = '7px system-ui, sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('OG : 1200×630', ogX, ogY - 4);

        // Crawler Status Pill
        const pillX = width * 0.38;
        const pillY = height * 0.78;
        ctx.fillStyle = palette.blueArea;
        ctx.strokeStyle = palette.green;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(pillX, pillY, 82, 16, 4);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = palette.green;
        ctx.font = 'bold 7.5px system-ui, sans-serif';
        ctx.fillText('✓ Index, Follow', pillX + 6, pillY + 11);
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 4. IMAGE HERO RENDERER (Optimizer Studio, Viewfinder 16:9 & Savings Flow)
  // ─────────────────────────────────────────────────────────────────────────
  class ImageHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.pink, palette.green);

      const time = isStatic ? 1.0 : elapsed;
      ctx.save();

      // Camera Viewfinder Box (16:9 ratio)
      const vfX = width * 0.08;
      const vfY = height * 0.22;
      const vfW = Math.min(width * 0.22, 100);
      const vfH = vfW * (9 / 16);

      ctx.strokeStyle = palette.gridLine;
      ctx.lineWidth = 1;
      ctx.strokeRect(vfX, vfY, vfW, vfH);

      // Rule of thirds grid lines
      ctx.beginPath();
      ctx.moveTo(vfX + vfW / 3, vfY); ctx.lineTo(vfX + vfW / 3, vfY + vfH);
      ctx.moveTo(vfX + (vfW * 2) / 3, vfY); ctx.lineTo(vfX + (vfW * 2) / 3, vfY + vfH);
      ctx.moveTo(vfX, vfY + vfH / 3); ctx.lineTo(vfX + vfW, vfY + vfH / 3);
      ctx.moveTo(vfX, vfY + (vfH * 2) / 3); ctx.lineTo(vfX + vfW, vfY + (vfH * 2) / 3);
      ctx.stroke();

      // Center crosshair
      const chX = vfX + vfW / 2;
      const chY = vfY + vfH / 2;
      ctx.strokeStyle = palette.pink;
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.moveTo(chX - 4, chY); ctx.lineTo(chX + 4, chY);
      ctx.moveTo(chX, chY - 4); ctx.lineTo(chX, chY + 4);
      ctx.stroke();

      // 16:9 Aspect Ratio Tag
      ctx.fillStyle = palette.pink;
      ctx.font = 'bold 7px system-ui';
      ctx.fillText('16:9 Frame', vfX, vfY - 4);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // Compression Arrow & Savings Flow (450KB JPG -> 98KB WebP)
        const flowX = width * 0.34;
        const flowY = height * 0.35;

        ctx.fillStyle = palette.textSecondary;
        ctx.font = '8px system-ui';
        ctx.fillText('JPG 450 KB', flowX, flowY);

        // Animated Downward Compression Arrow
        const arrY = flowY + 6;
        const pulseArr = Math.sin(time * 3) * 2;
        ctx.strokeStyle = palette.green;
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(flowX + 16, arrY);
        ctx.lineTo(flowX + 16, arrY + 14 + pulseArr);
        ctx.lineTo(flowX + 12, arrY + 10 + pulseArr);
        ctx.moveTo(flowX + 16, arrY + 14 + pulseArr);
        ctx.lineTo(flowX + 20, arrY + 10 + pulseArr);
        ctx.stroke();

        ctx.fillStyle = palette.green;
        ctx.font = 'bold 8.5px system-ui';
        ctx.fillText('WebP 98 KB', flowX, arrY + 28);

        // Savings Badge Pill: -78%
        ctx.fillStyle = palette.green;
        ctx.beginPath();
        ctx.roundRect(flowX + 54, flowY + 8, 38, 16, 4);
        ctx.fill();
        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 8px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText('-78%', flowX + 73, flowY + 19);

        // Alt Text Pass Badge
        const altY = height * 0.85;
        ctx.fillStyle = palette.blueArea;
        ctx.strokeStyle = palette.green;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(vfX, altY - 14, 80, 16, 4);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = palette.green;
        ctx.font = 'bold 7.5px monospace';
        ctx.textAlign = 'left';
        ctx.fillText('alt="SEO" ✓', vfX + 8, altY - 3);
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 5. LINKS HERO RENDERER (PageRank Silo Mesh Topology & Particle Flow)
  // ─────────────────────────────────────────────────────────────────────────
  class LinksHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.blue, palette.purple);

      const time = isStatic ? 1.0 : elapsed;
      const hubX = width * 0.22;
      const hubY = height * 0.50;

      ctx.save();
      // Silo Target Nodes
      const nodes = [
        { x: width * 0.08, y: height * 0.24, label: 'Page A', color: palette.blue },
        { x: width * 0.08, y: height * 0.76, label: 'Page B', color: palette.blue },
        { x: width * 0.38, y: height * 0.22, label: 'Page C', color: palette.cyan },
        { x: width * 0.38, y: height * 0.78, label: 'Page D', color: palette.cyan }
      ];

      // Directed Vector Mesh & Animated PageRank Flow
      nodes.forEach((n, i) => {
        ctx.strokeStyle = palette.blueLight;
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(hubX, hubY);
        ctx.lineTo(n.x, n.y);
        ctx.stroke();

        // Particles travelling along equity vectors
        const flowT = (time * 0.7 + i * 0.25) % 1.0;
        const px = hubX + (n.x - hubX) * flowT;
        const py = hubY + (n.y - hubY) * flowT;
        ctx.fillStyle = palette.green;
        ctx.beginPath();
        ctx.arc(px, py, 3, 0, Math.PI * 2);
        ctx.fill();

        // Node Circle
        ctx.fillStyle = palette.nodeBg;
        ctx.strokeStyle = n.color;
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        ctx.arc(n.x, n.y, 8, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = n.color;
        ctx.font = 'bold 6.5px system-ui';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(n.label.slice(5), n.x, n.y);
      });

      // Central PageRank Hub with radiating equity waves
      const waveR = 18 + (time * 10) % 16;
      const waveAlpha = Math.max(0, 1 - waveR / 34);
      ctx.strokeStyle = `rgba(59, 130, 246, ${waveAlpha})`;
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.arc(hubX, hubY, waveR, 0, Math.PI * 2);
      ctx.stroke();

      ctx.fillStyle = palette.blue;
      ctx.beginPath();
      ctx.arc(hubX, hubY, 14, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#FFFFFF';
      ctx.font = 'bold 7.5px system-ui';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('HUB', hubX, hubY);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // HTTP Status Code Matrix Stack
        const stX = width * 0.44;
        const stY = height * 0.35;
        const statuses = [
          { code: '200 OK', count: '94%', color: palette.green },
          { code: '301 Redir', count: '6%', color: palette.blue },
          { code: '404 Broken', count: '0', color: palette.red }
        ];

        statuses.forEach((st, idx) => {
          const sy = stY + idx * 16;
          ctx.fillStyle = st.color;
          ctx.beginPath();
          ctx.arc(stX, sy, 3, 0, Math.PI * 2);
          ctx.fill();

          ctx.fillStyle = palette.textPrimary;
          ctx.font = 'bold 7.5px monospace';
          ctx.textAlign = 'left';
          ctx.fillText(`${st.code}: ${st.count}`, stX + 7, sy + 2.5);
        });
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 6. AEO HERO RENDERER (Neural AI Knowledge Scanner & Direct Answer)
  // ─────────────────────────────────────────────────────────────────────────
  class AEOHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.purple, palette.teal);

      const time = isStatic ? 1.0 : elapsed;
      ctx.save();

      // Neural Frequency Wave
      const waveStartX = width * 0.06;
      const waveEndX = width * 0.36;
      const waveMidY = height * 0.45;
      const freq = 0.05;
      const amp = height * 0.18;

      ctx.strokeStyle = palette.purple;
      ctx.lineWidth = 2.2;
      ctx.beginPath();
      for (let x = waveStartX; x <= waveEndX; x += 3) {
        const y = waveMidY + Math.sin((x - waveStartX) * freq + time * 3) * amp;
        if (x === waveStartX) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
      }
      ctx.stroke();

      // Synaptic Neural Points
      for (let i = 0; i < 4; i++) {
        const nx = waveStartX + (waveEndX - waveStartX) * (i / 3);
        const ny = waveMidY + Math.sin((nx - waveStartX) * freq + time * 3) * amp;

        ctx.fillStyle = palette.nodeActiveShadow;
        ctx.beginPath();
        ctx.arc(nx, ny, 8, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = palette.teal;
        ctx.beginPath();
        ctx.arc(nx, ny, 3.5, 0, Math.PI * 2);
        ctx.fill();
      }

      // AI Citability Match Semicircular Meter (94% Match)
      const dialX = width * 0.44;
      const dialY = height * 0.52;
      const dialR = Math.min(height * 0.32, 34);

      ctx.lineWidth = 5;
      ctx.strokeStyle = palette.gridLine;
      ctx.beginPath();
      ctx.arc(dialX, dialY, dialR, Math.PI * 0.8, Math.PI * 2.2);
      ctx.stroke();

      ctx.strokeStyle = palette.purple;
      ctx.beginPath();
      ctx.arc(dialX, dialY, dialR, Math.PI * 0.8, Math.PI * 0.8 + (Math.PI * 1.4 * 0.94));
      ctx.stroke();

      ctx.fillStyle = palette.purple;
      ctx.font = 'bold 9px system-ui';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('94%', dialX, dialY - 2);
      ctx.fillStyle = palette.textSecondary;
      ctx.font = '6.5px system-ui';
      ctx.fillText('AI Match', dialX, dialY + 8);

      // Factual Grounding Citation Badges
      const citY = height * 0.86;
      ctx.fillStyle = palette.teal;
      ctx.font = 'bold 7px system-ui';
      ctx.textAlign = 'left';
      ctx.fillText('[1] Fuente Oficial Verificada ✓', waveStartX, citY);

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 7. LLMS HERO RENDERER (Multi-Agent Bot Security Gateway & Token Spectrum)
  // ─────────────────────────────────────────────────────────────────────────
  class LLMsHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.teal, palette.blue);

      const time = isStatic ? 1.0 : elapsed;
      const gwX = width * 0.22;
      const gwY = height * 0.50;

      ctx.save();
      // AI Crawlers Gateway Spoke Network
      const bots = [
        { name: 'GPTBot', angle: -Math.PI * 0.75, dist: 0.14, color: palette.green },
        { name: 'Claude', angle: -Math.PI * 0.25, dist: 0.14, color: palette.green },
        { name: 'Perplexity', angle: Math.PI * 0.35, dist: 0.14, color: palette.green },
        { name: 'Gemini', angle: Math.PI * 0.85, dist: 0.14, color: palette.green }
      ];

      bots.forEach((b, idx) => {
        const bx = gwX + Math.cos(b.angle) * (width * b.dist);
        const by = gwY + Math.sin(b.angle) * (height * 0.34);

        ctx.strokeStyle = palette.tealLight;
        ctx.lineWidth = 1.4;
        ctx.beginPath();
        ctx.moveTo(gwX, gwY);
        ctx.lineTo(bx, by);
        ctx.stroke();

        // Bot Node
        ctx.fillStyle = palette.nodeBg;
        ctx.strokeStyle = b.color;
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        ctx.arc(bx, by, 7.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = b.color;
        ctx.font = 'bold 6.5px system-ui';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('✓', bx, by);

        // Bot Label
        ctx.fillStyle = palette.textSecondary;
        ctx.font = '7px system-ui';
        ctx.fillText(b.name, bx, by + 12);
      });

      // Central Shield Radar Gateway
      ctx.fillStyle = palette.teal;
      ctx.beginPath();
      ctx.arc(gwX, gwY, 13, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#FFFFFF';
      ctx.font = 'bold 7px monospace';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('LLM', gwX, gwY);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // Markdown Protocol Density Bars
        const spX = width * 0.40;
        const spY = height * 0.30;
        const barConfigs = [
          { label: '# Title', w: 42, color: palette.blue },
          { label: '> Summary', w: 60, color: palette.teal },
          { label: '- [Link 1]', w: 50, color: palette.green },
          { label: '- [Link 2]', w: 45, color: palette.green }
        ];

        barConfigs.forEach((bc, i) => {
          const by = spY + i * 14;
          ctx.fillStyle = palette.blueArea;
          ctx.strokeStyle = bc.color;
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.roundRect(spX, by, bc.w, 10, 2);
          ctx.fill();
          ctx.stroke();

          ctx.fillStyle = bc.color;
          ctx.font = '6.5px monospace';
          ctx.textAlign = 'left';
          ctx.fillText(bc.label, spX + 4, by + 7.5);
        });
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 8. EEAT HERO RENDERER (4-Pillars Diamond Radar Shield & Trust Signals)
  // ─────────────────────────────────────────────────────────────────────────
  class EEATHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.green, palette.blue);

      const time = isStatic ? 1.0 : elapsed;
      const cx = width * 0.22;
      const cy = height * 0.50;
      const maxR = Math.min(height * 0.38, 44);

      ctx.save();
      // 4 Axes: Top=Experience, Right=Expertise, Bottom=Authority, Left=Trust
      const axes = [
        { label: 'E', name: 'Experiencia', angle: -Math.PI / 2, score: 0.90, color: palette.blue },
        { label: 'E', name: 'Pericia', angle: 0, score: 0.88, color: palette.teal },
        { label: 'A', name: 'Autoridad', angle: Math.PI / 2, score: 0.85, color: palette.purple },
        { label: 'T', name: 'Confianza', angle: Math.PI, score: 0.95, color: palette.green }
      ];

      // Axis Grid Diamonds (25%, 50%, 75%, 100%)
      [0.35, 0.70, 1.0].forEach(lvl => {
        ctx.strokeStyle = palette.gridLine;
        ctx.lineWidth = 1;
        ctx.beginPath();
        axes.forEach((ax, idx) => {
          const axX = cx + Math.cos(ax.angle) * (maxR * lvl);
          const axY = cy + Math.sin(ax.angle) * (maxR * lvl);
          if (idx === 0) ctx.moveTo(axX, axY);
          else ctx.lineTo(axX, axY);
        });
        ctx.closePath();
        ctx.stroke();
      });

      // Filled Polygon of Scores
      ctx.fillStyle = palette.blueArea;
      ctx.strokeStyle = palette.green;
      ctx.lineWidth = 2;
      ctx.beginPath();
      axes.forEach((ax, idx) => {
        const axX = cx + Math.cos(ax.angle) * (maxR * ax.score);
        const axY = cy + Math.sin(ax.angle) * (maxR * ax.score);
        if (idx === 0) ctx.moveTo(axX, axY);
        else ctx.lineTo(axX, axY);
      });
      ctx.closePath();
      ctx.fill();
      ctx.stroke();

      // Axis Nodes with Pillar Letters
      axes.forEach(ax => {
        const axX = cx + Math.cos(ax.angle) * (maxR * ax.score);
        const axY = cy + Math.sin(ax.angle) * (maxR * ax.score);

        ctx.fillStyle = ax.color;
        ctx.beginPath();
        ctx.arc(axX, axY, 4, 0, Math.PI * 2);
        ctx.fill();

        // Outer label
        const lblX = cx + Math.cos(ax.angle) * (maxR + 10);
        const lblY = cy + Math.sin(ax.angle) * (maxR + 8);
        ctx.fillStyle = ax.color;
        ctx.font = 'bold 8px system-ui';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(ax.label, lblX, lblY);
      });

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // Trust Signals Verification Checklist
        const tkX = width * 0.40;
        const tkY = height * 0.32;
        const trustSignals = [
          '✓ Autor Verificado',
          '✓ Política Editorial',
          '✓ Conexión HTTPS SSL'
        ];

        trustSignals.forEach((sig, i) => {
          ctx.fillStyle = palette.green;
          ctx.font = 'bold 8px system-ui';
          ctx.textAlign = 'left';
          ctx.fillText(sig, tkX, tkY + i * 18);
        });
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 9. READABILITY HERO RENDERER (Analog Flesch Speedometer & Cadence Wave)
  // ─────────────────────────────────────────────────────────────────────────
  class ReadabilityHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.green, palette.blue);

      const time = isStatic ? 1.0 : elapsed;
      const dialX = width * 0.22;
      const dialY = height * 0.54;
      const dialR = Math.min(height * 0.38, 42);

      ctx.save();
      // Speedometer Color Zones: Red (0-30), Orange (30-60), Green (60-100)
      const startAngle = Math.PI * 0.85;
      const totalAngle = Math.PI * 1.30;

      // Track Segments
      const segments = [
        { ratio: 0.30, color: palette.red },
        { ratio: 0.30, color: palette.orange },
        { ratio: 0.40, color: palette.green }
      ];

      let curA = startAngle;
      ctx.lineWidth = 6;
      segments.forEach(seg => {
        const segA = totalAngle * seg.ratio;
        ctx.strokeStyle = seg.color;
        ctx.beginPath();
        ctx.arc(dialX, dialY, dialR, curA, curA + segA);
        ctx.stroke();
        curA += segA;
      });

      // Speedometer Needle pointing at 72%
      const targetScore = 0.72;
      const needleAngle = startAngle + totalAngle * targetScore;
      const needleLen = dialR * 0.78;
      const nx = dialX + Math.cos(needleAngle) * needleLen;
      const ny = dialY + Math.sin(needleAngle) * needleLen;

      ctx.strokeStyle = palette.textPrimary;
      ctx.lineWidth = 2.2;
      ctx.beginPath();
      ctx.moveTo(dialX, dialY);
      ctx.lineTo(nx, ny);
      ctx.stroke();

      // Needle Pivot Circle
      ctx.fillStyle = palette.textPrimary;
      ctx.beginPath();
      ctx.arc(dialX, dialY, 4, 0, Math.PI * 2);
      ctx.fill();

      // Flesch Score Label
      ctx.fillStyle = palette.green;
      ctx.font = 'bold 9px system-ui';
      ctx.textAlign = 'center';
      ctx.fillText('72 / 100', dialX, dialY + 16);

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // Sentence Cadence Waveform (showing rhythm variation)
        const waveX = width * 0.38;
        const waveW = width * 0.20;
        const waveY = height * 0.45;

        ctx.strokeStyle = palette.blue;
        ctx.lineWidth = 1.8;
        ctx.beginPath();
        for (let x = 0; x <= waveW; x += 4) {
          const y = waveY + Math.sin(x * 0.08 + time * 2) * 8;
          if (x === 0) ctx.moveTo(waveX + x, y);
          else ctx.lineTo(waveX + x, y);
        }
        ctx.stroke();

        ctx.fillStyle = palette.textSecondary;
        ctx.font = '7px system-ui';
        ctx.textAlign = 'left';
        ctx.fillText('Cadencia Oracional Óptima', waveX, waveY + 22);
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 10. PERFORMANCE HERO RENDERER (Waterfall Timeline & CLS Stability Box)
  // ─────────────────────────────────────────────────────────────────────────
  class PerformanceHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.green, palette.orange);

      const time = isStatic ? 1.0 : elapsed;
      ctx.save();

      // Waterfall Milestone Tracks (TTFB -> FCP -> LCP -> INP)
      const startX = width * 0.08;
      const startY = height * 0.22;
      const milestones = [
        { label: 'TTFB', val: '120ms', w: 34, color: palette.blue },
        { label: 'FCP', val: '0.8s', w: 56, color: palette.teal },
        { label: 'LCP', val: '1.8s', w: 82, color: palette.green },
        { label: 'INP', val: '45ms', w: 28, color: palette.green }
      ];

      milestones.forEach((m, idx) => {
        const my = startY + idx * 17;
        
        ctx.fillStyle = palette.blueArea;
        ctx.strokeStyle = m.color;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(startX, my, m.w, 12, 3);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = m.color;
        ctx.font = 'bold 7px system-ui';
        ctx.textAlign = 'left';
        ctx.fillText(`${m.label} ${m.val}`, startX + 4, my + 8.5);
      });

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // CLS Visual Stability Box
        const clsX = width * 0.38;
        const clsY = height * 0.35;

        ctx.fillStyle = palette.blueArea;
        ctx.strokeStyle = palette.green;
        ctx.lineWidth = 1.2;
        ctx.beginPath();
        ctx.roundRect(clsX, clsY, 78, 38, 4);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = palette.green;
        ctx.font = 'bold 8.5px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText('CLS : 0.02', clsX + 39, clsY + 16);
        ctx.fillStyle = palette.textSecondary;
        ctx.font = '7px system-ui';
        ctx.fillText('Estable ✓', clsX + 39, clsY + 28);
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // 11. GEO HERO RENDERER (Geospatial Concentric Radar & Map Pin)
  // ─────────────────────────────────────────────────────────────────────────
  class GEOHeroRenderer {
    constructor(engine) { this.engine = engine; }
    draw(ctx, state) {
      const { width, height, breakpoint, palette, elapsed, isStatic } = state;
      drawBaseAtmosphere(ctx, width, height, palette, elapsed, isStatic, palette.rose, palette.blue);

      const time = isStatic ? 1.0 : elapsed;
      const pinX = width * 0.22;
      const pinY = height * 0.50;

      ctx.save();
      // Concentric Radar Sweep Waves
      for (let i = 0; i < 3; i++) {
        const sweepR = ((time * 18 + i * 14) % 44);
        const alpha = Math.max(0, 1 - sweepR / 44);
        ctx.strokeStyle = `rgba(244, 63, 94, ${alpha})`;
        ctx.lineWidth = 1.2;
        ctx.beginPath();
        ctx.arc(pinX, pinY, sweepR, 0, Math.PI * 2);
        ctx.stroke();
      }

      // Geolocation Map Pin Marker
      ctx.fillStyle = palette.rose;
      ctx.beginPath();
      ctx.arc(pinX, pinY - 6, 8, 0, Math.PI * 2);
      ctx.fill();
      ctx.beginPath();
      ctx.moveTo(pinX - 6, pinY - 4);
      ctx.lineTo(pinX + 6, pinY - 4);
      ctx.lineTo(pinX, pinY + 6);
      ctx.closePath();
      ctx.fill();

      // Pin Inner Dot
      ctx.fillStyle = '#FFFFFF';
      ctx.beginPath();
      ctx.arc(pinX, pinY - 6, 3, 0, Math.PI * 2);
      ctx.fill();

      if (breakpoint === 'desktop' || breakpoint === 'tablet-lg') {
        // NAP Consistency Badge
        const napX = width * 0.38;
        const napY = height * 0.35;

        ctx.fillStyle = palette.blueArea;
        ctx.strokeStyle = palette.green;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(napX, napY, 82, 36, 4);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = palette.green;
        ctx.font = 'bold 8.5px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText('NAP : 100%', napX + 41, napY + 15);
        ctx.fillStyle = palette.textSecondary;
        ctx.font = '7px system-ui';
        ctx.fillText('Consistente ✓', napX + 41, napY + 27);
      }

      ctx.restore();
    }
  }

  // ─────────────────────────────────────────────────────────────────────────
  // Master Renderer Registry
  // ─────────────────────────────────────────────────────────────────────────
  const RENDERER_REGISTRY = {
    html: HTMLStructureHeroRenderer,
    seostructure: HTMLStructureHeroRenderer,
    schema: SchemaHeroRenderer,
    metatags: MetaTagsHeroRenderer,
    images: ImageHeroRenderer,
    image: ImageHeroRenderer,
    links: LinksHeroRenderer,
    aeo: AEOHeroRenderer,
    llms: LLMsHeroRenderer,
    eeat: EEATHeroRenderer,
    readability: ReadabilityHeroRenderer,
    performance: PerformanceHeroRenderer,
    geo: GEOHeroRenderer
  };

  // Expose to window namespace
  window.BaloaHeroVisualSystem = {
    Engine: BaloaHeroVisualEngine,
    Renderers: RENDERER_REGISTRY,
    HTMLStructureRenderer: HTMLStructureHeroRenderer,
    SchemaRenderer: SchemaHeroRenderer,
    MetaTagsRenderer: MetaTagsHeroRenderer,
    ImageRenderer: ImageHeroRenderer,
    LinksRenderer: LinksHeroRenderer,
    AEORenderer: AEOHeroRenderer,
    LLMsRenderer: LLMsHeroRenderer,
    EEATRenderer: EEATHeroRenderer,
    ReadabilityRenderer: ReadabilityHeroRenderer,
    PerformanceRenderer: PerformanceHeroRenderer,
    GEORenderer: GEOHeroRenderer,
    mountHero(containerEl, type = 'html') {
      if (!containerEl) return null;
      const detectedType = type || containerEl.closest('.bsa-hero-card')?.dataset.heroType || 'html';
      const RendererClass = RENDERER_REGISTRY[detectedType.toLowerCase()] || HTMLStructureHeroRenderer;
      return new BaloaHeroVisualEngine(containerEl, (engine) => {
        return new RendererClass(engine);
      });
    },
    mountAll() {
      const heroes = document.querySelectorAll('.bsa-hero__graphics');
      heroes.forEach(el => {
        if (!el._heroEngine) {
          const type = el.closest('.bsa-hero-card')?.dataset.heroType || 'html';
          el._heroEngine = window.BaloaHeroVisualSystem.mountHero(el, type);
        }
      });
    }
  };

  // Auto-mount on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.BaloaHeroVisualSystem.mountAll());
  } else {
    window.BaloaHeroVisualSystem.mountAll();
  }
})();
