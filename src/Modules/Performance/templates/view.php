<?php
/**
 * View template for Performance & Core Web Vitals module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Diagnostic view for Core Web Vitals (LCP, CLS, INP, FCP, TTFB) and PageSpeed audits.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-cwv" id="baloa-module-cwv-root" x-data="typeof baloaCWVModule === 'function' ? baloaCWVModule() : { criticalCount: 0, warningCount: 0, auditedCount: 0 }">

    <!-- ═══════════════════════════════════════════════════
         1. BARRA DE CONTEXTO: URL ANALIZADA
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-cwv-context-bar">
        <div class="baloa-cwv-context-left">
            <span class="baloa-cwv-context-label"><?php echo esc_html__( 'Página analizada:', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-cwv-context-badge-wrap">
                <span class="baloa-cwv-context-type">URL</span>
                <strong class="baloa-cwv-context-title" x-text="analyzedUrlTitle || '<?php echo esc_js( __( 'Página actual', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                <span class="baloa-cwv-context-url" x-text="analyzedUrl" x-show="analyzedUrl"></span>
            </div>
        </div>
        <div class="baloa-cwv-context-right">
            <span class="baloa-cwv-strategy-pill" x-text="strategyLabel">Mobile</span>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR / SIN DATOS
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-cwv-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-cwv-skeleton baloa-cwv-skeleton-hero"></div>
        <div class="baloa-cwv-skeleton baloa-cwv-skeleton-metrics"></div>
        <div class="baloa-cwv-skeleton baloa-cwv-skeleton-issues"></div>
    </div>

    <!-- Error State -->
    <div class="baloa-cwv-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-cwv-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-cwv-error-content">
            <h3 class="baloa-cwv-error-title"><?php echo esc_html__( 'No pudimos obtener las métricas de rendimiento', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-cwv-error-desc" x-text="errorMessage || '<?php echo esc_js( __( 'Ocurrió un problema al conectar con el servicio de auditoría de rendimiento. Revisa la conectividad o intenta de nuevo.', 'baloa-structure-auditor-seo' ) ); ?>'"></p>
            <div class="baloa-cwv-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar análisis', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </div>
    </div>

    <!-- Empty State (Sin análisis previo) -->
    <div class="baloa-cwv-empty-card" x-show="!loading && !hasError && isPending" x-cloak style="display:none;">
        <div class="baloa-cwv-empty-icon-wrap" aria-hidden="true">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <h2 class="baloa-cwv-empty-title"><?php echo esc_html__( 'Auditoría de Rendimiento & CWV', 'baloa-structure-auditor-seo' ); ?></h2>
        <p class="baloa-cwv-empty-desc">
            <?php echo esc_html__( 'Mide la velocidad de carga, estabilidad visual y tiempo de respuesta de tu página bajo los estándares oficiales de Google (LCP, CLS, INP, FCP, TTFB).', 'baloa-structure-auditor-seo' ); ?>
        </p>
        <div class="baloa-cwv-empty-action">
            <button type="button" class="btn btn-primary" @click="reanalyze">
                <span><?php echo esc_html__( 'Analizar rendimiento ahora', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">→</span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DATOS DISPONIBLES)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-cwv-main-view" x-show="!loading && !hasError && !isPending">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="10_cwv" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(560, 45)">
                    <rect x="0" y="0" width="145" height="155" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 8px 20px rgba(0,0,0,0.04))"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#EFF6FF" stroke-width="10"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#22C55E" stroke-width="10" stroke-linecap="round" stroke-dasharray="210 300" transform="rotate(135 72 72)"/>
                    <text x="72" y="66" fill="#0B1220" font-size="20" font-weight="900" text-anchor="middle">1.2s</text>
                    <text x="72" y="82" fill="#22C55E" font-size="9" font-weight="800" text-anchor="middle">BUENO (&lt; 2.5s)</text>
                    <rect x="14" y="122" width="117" height="22" rx="4" fill="#ECFDF5"/>
                    <text x="72" y="136" fill="#22C55E" font-size="10" font-weight="900" text-anchor="middle">LCP ÓPTIMO ✓</text>
                </g>
                <g transform="translate(720, 45)">
                    <rect x="0" y="0" width="145" height="155" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 8px 20px rgba(0,0,0,0.04))"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#EFF6FF" stroke-width="10"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#22C55E" stroke-width="10" stroke-linecap="round" stroke-dasharray="230 300" transform="rotate(135 72 72)"/>
                    <text x="72" y="66" fill="#0B1220" font-size="20" font-weight="900" text-anchor="middle">48ms</text>
                    <text x="72" y="82" fill="#22C55E" font-size="9" font-weight="800" text-anchor="middle">BUENO (&lt; 200ms)</text>
                    <rect x="14" y="122" width="117" height="22" rx="4" fill="#ECFDF5"/>
                    <text x="72" y="136" fill="#22C55E" font-size="10" font-weight="900" text-anchor="middle">INP ÓPTIMO ✓</text>
                </g>
                <g transform="translate(880, 45)">
                    <rect x="0" y="0" width="145" height="155" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 8px 20px rgba(0,0,0,0.04))"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#EFF6FF" stroke-width="10"/>
                    <circle cx="72" cy="72" r="48" fill="none" stroke="#22C55E" stroke-width="10" stroke-linecap="round" stroke-dasharray="250 300" transform="rotate(135 72 72)"/>
                    <text x="72" y="66" fill="#0B1220" font-size="20" font-weight="900" text-anchor="middle">0.01</text>
                    <text x="72" y="82" fill="#22C55E" font-size="9" font-weight="800" text-anchor="middle">BUENO (&lt; 0.1)</text>
                    <rect x="14" y="122" width="117" height="22" rx="4" fill="#ECFDF5"/>
                    <text x="72" y="136" fill="#22C55E" font-size="10" font-weight="900" text-anchor="middle">CLS ESTABLE ✓</text>
                </g>
                <g transform="translate(560, 215)">
                    <rect x="0" y="0" width="465" height="50" rx="8" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>
                    <text x="14" y="28" fill="#0B1220" font-size="10" font-weight="800">Timeline de Carga:</text>
                    <rect x="120" y="10" width="55" height="30" rx="4" fill="#FFFFFF" stroke="#BFDBFE" stroke-width="1"/>
                    <text x="147" y="28" fill="#64748B" font-size="8" font-weight="700" text-anchor="middle">FCP 0.4s</text>
                    <rect x="185" y="10" width="55" height="30" rx="4" fill="#FFFFFF" stroke="#93C5FD" stroke-width="1"/>
                    <text x="212" y="28" fill="#3B82F6" font-size="8" font-weight="800" text-anchor="middle">DCL 0.8s</text>
                    <rect x="250" y="10" width="65" height="30" rx="4" fill="#ECFDF5" stroke="#22C55E" stroke-width="1.5"/>
                    <text x="282" y="28" fill="#22C55E" font-size="8.5" font-weight="900" text-anchor="middle">LCP 1.2s ✓</text>
                    <rect x="325" y="10" width="125" height="30" rx="4" fill="#EFF6FF" stroke="#2563EB" stroke-width="1"/>
                    <text x="387" y="28" fill="#2563EB" font-size="8.5" font-weight="900" text-anchor="middle">TTFB: 180ms (Rápido)</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'RENDIMIENTO & EXPERIENCIA WEB', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Core Web Vitals & Rendimiento', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Métricas críticas de velocidad: LCP (Largest Contentful Paint), INP (Interaction to Next Paint) y CLS.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText">—</span>
                        <span class="bsa-hero__score-total">/100</span>
                        <span class="bsa-hero__status" :class="tierClass" x-text="tierLabel"><?php echo esc_html__( 'Excelente', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                </div>

                <ul class="bsa-hero__metrics">
                    <li class="metric critical" @click="filterBySeverity('critical')">
                        <span class="metric-icon">!</span>
                        <div>
                            <div class="metric-num" x-text="criticalCount">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Problemas críticos', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                    <li class="metric warning" @click="filterBySeverity('warning')">
                        <span class="metric-icon">▲</span>
                        <div>
                            <div class="metric-num" x-text="warningCount">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Advertencias', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                    <li class="metric areas">
                        <span class="metric-icon">✓</span>
                        <div>
                            <div class="metric-num" x-text="auditedCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Métricas auditadas', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. GRID DE MÉTRICAS CORE WEB VITALS -->
        <div class="baloa-cwv-section">
            <div class="baloa-cwv-section-header">
                <div>
                    <h2 class="baloa-cwv-section-title"><?php echo esc_html__( 'Métricas Core Web Vitals', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-cwv-section-desc"><?php echo esc_html__( 'Señales web esenciales medidas por Google para ranking y satisfacción de usuario.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-cwv-metrics-grid">
                <!-- 1. LCP -->
                <div class="baloa-cwv-metric-card" :class="'status-' + metricsData.lcp.rating">
                    <div class="baloa-cwv-card-top">
                        <div class="baloa-cwv-badge-code">LCP</div>
                        <span class="baloa-cwv-status-badge" :class="'badge-' + metricsData.lcp.rating">
                            <span class="status-dot"></span>
                            <span x-text="metricsData.lcp.ratingLabel"></span>
                        </span>
                    </div>

                    <div class="baloa-cwv-metric-val-wrap">
                        <span class="baloa-cwv-metric-num" :class="'color-' + metricsData.lcp.rating" x-text="metricsData.lcp.display || '—'">—</span>
                    </div>

                    <!-- Micro-Gauge de 3 Zonas -->
                    <div class="baloa-cwv-gauge" aria-hidden="true">
                        <div class="baloa-cwv-gauge-track">
                            <div class="gauge-seg seg-good" title="<?php echo esc_attr__( 'Bueno', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-moderate" title="<?php echo esc_attr__( 'A mejorar', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-poor" title="<?php echo esc_attr__( 'Pobre', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-needle" :style="metricsData.lcp.markerStyle"></div>
                        </div>
                    </div>

                    <div class="baloa-cwv-metric-info">
                        <h3 class="baloa-cwv-metric-title"><?php echo esc_html__( 'Largest Contentful Paint', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="baloa-cwv-metric-desc"><?php echo esc_html__( 'Tiempo en renderizar el bloque de contenido principal visible.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>

                    <div class="baloa-cwv-metric-footer">
                        <span class="baloa-cwv-target-label"><?php echo esc_html__( 'Objetivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="baloa-cwv-target-val">&le; 2.5 s</strong>
                    </div>
                </div>

                <!-- 2. CLS -->
                <div class="baloa-cwv-metric-card" :class="'status-' + metricsData.cls.rating">
                    <div class="baloa-cwv-card-top">
                        <div class="baloa-cwv-badge-code">CLS</div>
                        <span class="baloa-cwv-status-badge" :class="'badge-' + metricsData.cls.rating">
                            <span class="status-dot"></span>
                            <span x-text="metricsData.cls.ratingLabel"></span>
                        </span>
                    </div>

                    <div class="baloa-cwv-metric-val-wrap">
                        <span class="baloa-cwv-metric-num" :class="'color-' + metricsData.cls.rating" x-text="metricsData.cls.display || '—'">—</span>
                    </div>

                    <!-- Micro-Gauge de 3 Zonas -->
                    <div class="baloa-cwv-gauge" aria-hidden="true">
                        <div class="baloa-cwv-gauge-track">
                            <div class="gauge-seg seg-good" title="<?php echo esc_attr__( 'Bueno', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-moderate" title="<?php echo esc_attr__( 'A mejorar', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-poor" title="<?php echo esc_attr__( 'Pobre', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-needle" :style="metricsData.cls.markerStyle"></div>
                        </div>
                    </div>

                    <div class="baloa-cwv-metric-info">
                        <h3 class="baloa-cwv-metric-title"><?php echo esc_html__( 'Cumulative Layout Shift', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="baloa-cwv-metric-desc"><?php echo esc_html__( 'Estabilidad visual y desplazamientos inesperados durante la carga.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>

                    <div class="baloa-cwv-metric-footer">
                        <span class="baloa-cwv-target-label"><?php echo esc_html__( 'Objetivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="baloa-cwv-target-val">&le; 0.1</strong>
                    </div>
                </div>

                <!-- 3. INP -->
                <div class="baloa-cwv-metric-card" :class="'status-' + metricsData.inp.rating">
                    <div class="baloa-cwv-card-top">
                        <div class="baloa-cwv-badge-code">INP</div>
                        <span class="baloa-cwv-status-badge" :class="'badge-' + metricsData.inp.rating">
                            <span class="status-dot"></span>
                            <span x-text="metricsData.inp.ratingLabel"></span>
                        </span>
                    </div>

                    <div class="baloa-cwv-metric-val-wrap">
                        <span class="baloa-cwv-metric-num" :class="'color-' + metricsData.inp.rating" x-text="metricsData.inp.display || '—'">—</span>
                    </div>

                    <!-- Micro-Gauge de 3 Zonas -->
                    <div class="baloa-cwv-gauge" aria-hidden="true">
                        <div class="baloa-cwv-gauge-track">
                            <div class="gauge-seg seg-good" title="<?php echo esc_attr__( 'Bueno', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-moderate" title="<?php echo esc_attr__( 'A mejorar', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-poor" title="<?php echo esc_attr__( 'Pobre', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-needle" :style="metricsData.inp.markerStyle"></div>
                        </div>
                    </div>

                    <div class="baloa-cwv-metric-info">
                        <h3 class="baloa-cwv-metric-title"><?php echo esc_html__( 'Interaction to Next Paint', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="baloa-cwv-metric-desc"><?php echo esc_html__( 'Capacidad de respuesta ante clics, toques o pulsaciones de teclado.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>

                    <div class="baloa-cwv-metric-footer">
                        <span class="baloa-cwv-target-label"><?php echo esc_html__( 'Objetivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="baloa-cwv-target-val">&le; 200 ms</strong>
                    </div>
                </div>

                <!-- 4. FCP -->
                <div class="baloa-cwv-metric-card" :class="'status-' + metricsData.fcp.rating">
                    <div class="baloa-cwv-card-top">
                        <div class="baloa-cwv-badge-code">FCP</div>
                        <span class="baloa-cwv-status-badge" :class="'badge-' + metricsData.fcp.rating">
                            <span class="status-dot"></span>
                            <span x-text="metricsData.fcp.ratingLabel"></span>
                        </span>
                    </div>

                    <div class="baloa-cwv-metric-val-wrap">
                        <span class="baloa-cwv-metric-num" :class="'color-' + metricsData.fcp.rating" x-text="metricsData.fcp.display || '—'">—</span>
                    </div>

                    <!-- Micro-Gauge de 3 Zonas -->
                    <div class="baloa-cwv-gauge" aria-hidden="true">
                        <div class="baloa-cwv-gauge-track">
                            <div class="gauge-seg seg-good" title="<?php echo esc_attr__( 'Bueno', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-moderate" title="<?php echo esc_attr__( 'A mejorar', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-poor" title="<?php echo esc_attr__( 'Pobre', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-needle" :style="metricsData.fcp.markerStyle"></div>
                        </div>
                    </div>

                    <div class="baloa-cwv-metric-info">
                        <h3 class="baloa-cwv-metric-title"><?php echo esc_html__( 'First Contentful Paint', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="baloa-cwv-metric-desc"><?php echo esc_html__( 'Momento en que el navegador muestra el primer texto o imagen.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>

                    <div class="baloa-cwv-metric-footer">
                        <span class="baloa-cwv-target-label"><?php echo esc_html__( 'Objetivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="baloa-cwv-target-val">&le; 1.8 s</strong>
                    </div>
                </div>

                <!-- 5. TTFB -->
                <div class="baloa-cwv-metric-card" :class="'status-' + metricsData.ttfb.rating">
                    <div class="baloa-cwv-card-top">
                        <div class="baloa-cwv-badge-code">TTFB</div>
                        <span class="baloa-cwv-status-badge" :class="'badge-' + metricsData.ttfb.rating">
                            <span class="status-dot"></span>
                            <span x-text="metricsData.ttfb.ratingLabel"></span>
                        </span>
                    </div>

                    <div class="baloa-cwv-metric-val-wrap">
                        <span class="baloa-cwv-metric-num" :class="'color-' + metricsData.ttfb.rating" x-text="metricsData.ttfb.display || '—'">—</span>
                    </div>

                    <!-- Micro-Gauge de 3 Zonas -->
                    <div class="baloa-cwv-gauge" aria-hidden="true">
                        <div class="baloa-cwv-gauge-track">
                            <div class="gauge-seg seg-good" title="<?php echo esc_attr__( 'Bueno', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-moderate" title="<?php echo esc_attr__( 'A mejorar', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-seg seg-poor" title="<?php echo esc_attr__( 'Pobre', 'baloa-structure-auditor-seo' ); ?>"></div>
                            <div class="gauge-needle" :style="metricsData.ttfb.markerStyle"></div>
                        </div>
                    </div>

                    <div class="baloa-cwv-metric-info">
                        <h3 class="baloa-cwv-metric-title"><?php echo esc_html__( 'Time to First Byte', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="baloa-cwv-metric-desc"><?php echo esc_html__( 'Velocidad de respuesta del servidor web ante la solicitud.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>

                    <div class="baloa-cwv-metric-footer">
                        <span class="baloa-cwv-target-label"><?php echo esc_html__( 'Objetivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="baloa-cwv-target-val">&le; 800 ms</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- C. AUDITORÍA LIGHTHOUSE (PUNTUACIONES POR CATEGORÍA) -->
        <template x-if="hasCategoryScores">
            <div class="baloa-cwv-section">
                <div class="baloa-cwv-section-header">
                    <div>
                        <h2 class="baloa-cwv-section-title"><?php echo esc_html__( 'Auditoría Lighthouse Consolidada', 'baloa-structure-auditor-seo' ); ?></h2>
                        <p class="baloa-cwv-section-desc"><?php echo esc_html__( 'Diagnóstico global por áreas de calidad y buenas prácticas de Google.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="baloa-cwv-categories-row">
                    <template x-for="cat in categoryScoresList" :key="cat.key">
                        <div class="baloa-cwv-cat-card">
                            <div class="baloa-cwv-cat-left">
                                <span class="baloa-cwv-cat-name" x-text="cat.name"></span>
                                <span class="baloa-cwv-cat-status" :class="'status-' + cat.tier" x-text="cat.tierLabel"></span>
                            </div>
                            <div class="baloa-cwv-cat-score">
                                <span class="cat-num" :class="'color-' + cat.tier" x-text="cat.score"></span>
                                <span class="cat-max">/100</span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <!-- D. OPORTUNIDADES DE OPTIMIZACIÓN (SI EXISTEN) -->
        <template x-if="opportunities.length > 0">
            <div class="baloa-cwv-section">
                <div class="baloa-cwv-section-header">
                    <div>
                        <h2 class="baloa-cwv-section-title"><?php echo esc_html__( 'Oportunidades de Optimización', 'baloa-structure-auditor-seo' ); ?></h2>
                        <p class="baloa-cwv-section-desc"><?php echo esc_html__( 'Sugerencias concretas para acelerar la carga y reducir el tiempo de bloqueo.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="baloa-cwv-opportunities-list">
                    <template x-for="opp in opportunities" :key="opp.id">
                        <div class="baloa-cwv-opp-card">
                            <div class="baloa-cwv-opp-icon" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'sparkles', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                            <div class="baloa-cwv-opp-info">
                                <div class="baloa-cwv-opp-top">
                                    <h4 class="baloa-cwv-opp-title" x-text="opp.title"></h4>
                                    <span class="baloa-cwv-opp-savings" x-show="opp.savings" x-text="'Ahorro: ~' + opp.savings"></span>
                                </div>
                                <p class="baloa-cwv-opp-desc" x-text="opp.desc"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <!-- E. REQUIERE ATENCIÓN (PROBLEMAS Y AUDITORÍA) -->
        <div class="baloa-cwv-section">
            <div class="baloa-cwv-section-header">
                <div>
                    <h2 class="baloa-cwv-section-title"><?php echo esc_html__( 'Requiere atención', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-cwv-section-desc"><?php echo esc_html__( 'Puntos críticos y advertencias detectadas en la auditoría de rendimiento.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Lista de Problemas -->
            <div class="baloa-cwv-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="(p, idx) in priorityProblems" :key="'cwv-prob-' + idx + '-' + (p.id || idx)">
                    <div class="baloa-prob-row" :class="'sev-' + p.severity">
                        <div class="baloa-prob-main" @click="solveProblem(p)">
                            <div class="baloa-prob-icon-col">
                                <div class="baloa-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="getSeverityIcon(p.severity)"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-info-col">
                                <div class="baloa-prob-title-row">
                                    <h3 class="baloa-prob-title" x-text="p.title"></h3>
                                    <span class="baloa-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                </div>
                                <div class="baloa-prob-meta-row">
                                    <span class="baloa-prob-summary-text" x-text="p.recommendation"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-action-col" @click.stop>
                                <button type="button" class="baloa-btn-action-secondary" @click="solveProblem(p)">
                                    <span><?php echo esc_html__( 'Revisar', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="baloa-cwv-issues-footer" x-show="totalProblemsCount > priorityProblems.length">
                    <button type="button" class="btn btn-secondary" @click="goToProblems">
                        <span><?php echo esc_html__( 'Ver todos los problemas', 'baloa-structure-auditor-seo' ); ?></span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>

            <!-- Estado Positivo (Sin Problemas) -->
            <div class="baloa-cwv-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-cwv-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-cwv-positive-text">
                    <h3><?php echo esc_html__( 'El rendimiento de tu página es óptimo', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'No se detectaron problemas críticos ni cuellos de botella en las métricas analizadas.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- F. DETALLES TÉCNICOS (PROGRESSIVE DISCLOSURE) -->
        <div class="baloa-cwv-section">
            <div class="baloa-cwv-drawer">
                <button type="button" 
                        class="baloa-cwv-drawer-btn" 
                        @click="toggleTechDetails" 
                        :aria-expanded="showTechDetails"
                        aria-controls="baloa-cwv-tech-body">
                    <div class="baloa-cwv-drawer-title-row">
                        <span class="baloa-cwv-drawer-icon" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <div>
                            <span class="baloa-cwv-drawer-title"><?php echo esc_html__( 'Diagnóstico técnico y datos de laboratorio', 'baloa-structure-auditor-seo' ); ?></span>
                            <p class="baloa-cwv-drawer-sub"><?php echo esc_html__( 'Métricas complementarias (Speed Index, TBT) y configuración del motor de análisis.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <span class="baloa-cwv-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </button>

                <div class="baloa-cwv-drawer-body" 
                     id="baloa-cwv-tech-body" 
                     x-show="showTechDetails" 
                     x-cloak 
                     style="display:none;">
                    
                    <div class="baloa-cwv-tech-grid">
                        <div class="baloa-cwv-tech-card">
                            <h4 class="baloa-cwv-tech-card-title"><?php echo esc_html__( 'Métricas Complementarias', 'baloa-structure-auditor-seo' ); ?></h4>
                            <div class="baloa-cwv-tech-row">
                                <span class="tech-lbl">Speed Index:</span>
                                <code class="tech-val" x-text="techMetrics.speed_index || 'N/A'"></code>
                            </div>
                            <div class="baloa-cwv-tech-row">
                                <span class="tech-lbl">Total Blocking Time (TBT):</span>
                                <code class="tech-val" x-text="techMetrics.tbt || 'N/A'"></code>
                            </div>
                        </div>

                        <div class="baloa-cwv-tech-card">
                            <h4 class="baloa-cwv-tech-card-title"><?php echo esc_html__( 'Parámetros de Ejecución', 'baloa-structure-auditor-seo' ); ?></h4>
                            <div class="baloa-cwv-tech-row">
                                <span class="tech-lbl"><?php echo esc_html__( 'Estrategia:', 'baloa-structure-auditor-seo' ); ?></span>
                                <code class="tech-val" x-text="strategyLabel">Mobile</code>
                            </div>
                            <div class="baloa-cwv-tech-row">
                                <span class="tech-lbl"><?php echo esc_html__( 'Motor:', 'baloa-structure-auditor-seo' ); ?></span>
                                <code class="tech-val">Google PageSpeed / Lighthouse</code>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div> <!-- /baloa-cwv-main-view -->

</div>
