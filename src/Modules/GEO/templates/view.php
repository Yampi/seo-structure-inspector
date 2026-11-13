<?php
/**
 * View template for GEO module.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-geo" id="baloa-module-geo-root" x-data="typeof baloaGEOModule === 'function' ? baloaGEOModule() : { criticalCount: 0, warningCount: 0, auditedCount: 4 }">
    <div class="baloa-geo-main-view">
        <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="11_geo" aria-label="<?php echo esc_attr__( 'Resumen del módulo GEO', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(620, 150)">
                    <circle cx="0" cy="0" r="75" stroke="#EFF6FF" stroke-width="2"/>
                    <circle cx="0" cy="0" r="50" stroke="#DBEAFE" stroke-width="2"/>
                    <circle cx="0" cy="0" r="28" fill="#2563EB" filter="drop-shadow(0 6px 18px rgba(37,99,235,0.35))"/>
                    <text x="0" y="4" fill="#FFF" font-size="10" font-weight="900" text-anchor="middle">BRAND</text>
                </g>
                <path d="M 648 140 C 690 120, 710 70, 750 65" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <path d="M 648 135 C 750 90, 800 65, 900 65" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <path d="M 648 160 C 690 180, 710 230, 750 235" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <path d="M 648 165 C 750 210, 800 235, 900 235" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <g transform="translate(740, 35)">
                    <rect x="0" y="0" width="135" height="60" rx="8" fill="#FFFFFF" stroke="#3B82F6" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(0,0,0,0.04))"/>
                    <text x="12" y="20" fill="#0B1220" font-size="11" font-weight="800">ChatGPT 4o</text>
                    <text x="12" y="38" fill="#2563EB" font-size="14" font-weight="900">94.2%</text>
                    <rect x="80" y="24" width="45" height="15" rx="3" fill="#ECFDF5"/>
                    <text x="102" y="35" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">CITADO ✓</text>
                </g>
                <g transform="translate(895, 35)">
                    <rect x="0" y="0" width="135" height="60" rx="8" fill="#FFFFFF" stroke="#2563EB" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(0,0,0,0.04))"/>
                    <text x="12" y="20" fill="#0B1220" font-size="11" font-weight="800">Perplexity</text>
                    <text x="12" y="38" fill="#2563EB" font-size="14" font-weight="900">96.8%</text>
                    <rect x="80" y="24" width="45" height="15" rx="3" fill="#ECFDF5"/>
                    <text x="102" y="35" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">TOP #1 🔥</text>
                </g>
                <g transform="translate(740, 205)">
                    <rect x="0" y="0" width="135" height="60" rx="8" fill="#FFFFFF" stroke="#60A5FA" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(0,0,0,0.04))"/>
                    <text x="12" y="20" fill="#0B1220" font-size="11" font-weight="800">Gemini</text>
                    <text x="12" y="38" fill="#2563EB" font-size="14" font-weight="900">91.0%</text>
                    <rect x="80" y="24" width="45" height="15" rx="3" fill="#ECFDF5"/>
                    <text x="102" y="35" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">CITADO ✓</text>
                </g>
                <g transform="translate(895, 205)">
                    <rect x="0" y="0" width="135" height="60" rx="8" fill="#FFFFFF" stroke="#60A5FA" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(0,0,0,0.04))"/>
                    <text x="12" y="20" fill="#0B1220" font-size="11" font-weight="800">Claude</text>
                    <text x="12" y="38" fill="#2563EB" font-size="14" font-weight="900">88.5%</text>
                    <rect x="80" y="24" width="45" height="15" rx="3" fill="#ECFDF5"/>
                    <text x="102" y="35" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">CITADO ✓</text>
                </g>
                <g transform="translate(760, 130)">
                    <rect x="0" y="0" width="250" height="38" rx="8" fill="#EFF6FF" stroke="#2563EB" stroke-width="1.2"/>
                    <text x="14" y="24" fill="#2563EB" font-size="10" font-weight="900">Índice Sintético GEO:</text>
                    <text x="145" y="24" fill="#22C55E" font-size="12" font-weight="900">92.6% (Excelente)</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'OPTIMIZACIÓN GENERATIVA (GEO)', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'GEO (Generative Engine Optimization)', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Presencia de marca y relevancia en respuestas sintéticas generadas por motores de búsqueda IA.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText || '87'">87</span>
                        <span class="bsa-hero__score-total">/100</span>
                        <span class="bsa-hero__status" :class="tierClass" x-text="tierLabel"><?php echo esc_html__( 'Buen estado', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                </div>

                <ul class="bsa-hero__metrics">
                    <li class="metric critical" @click="filterBySeverity && filterBySeverity('critical')">
                        <span class="metric-icon">!</span>
                        <div>
                            <div class="metric-num" x-text="criticalCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Problemas críticos', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                    <li class="metric warning" @click="filterBySeverity && filterBySeverity('warning')">
                        <span class="metric-icon">▲</span>
                        <div>
                            <div class="metric-num" x-text="warningCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Advertencias', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                    <li class="metric areas">
                        <span class="metric-icon">✓</span>
                        <div>
                            <div class="metric-num" x-text="auditedCount || 4">4</div>
                            <div class="metric-label"><?php echo esc_html__( 'Motores evaluados', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>
    </div>
    <div class="baloa-geo-content" id="baloa-geo-canvas-root">
        <!-- Renderizado dinámico de GEO -->
    </div>
</div>
