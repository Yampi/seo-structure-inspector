<?php
/**
 * View template for Resumen module.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-resumen" id="baloa-module-resumen-root" x-data="typeof baloaResumenModule === 'function' ? baloaResumenModule() : { criticalCount: 0, warningCount: 0, auditedCount: 384, totalAuditedCount: 384 }">
    <div class="baloa-resumen-main-view">
        <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="12_resumen" aria-label="<?php echo esc_attr__( 'Resumen global del sitio', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(930, 130)">
                    <circle cx="0" cy="0" r="75" fill="none" stroke="#EFF6FF" stroke-width="12"/>
                    <circle cx="0" cy="0" r="75" fill="none" stroke="#2563EB" stroke-width="12" stroke-linecap="round" stroke-dasharray="360 471" transform="rotate(-90 0 0)"/>
                    <circle cx="0" cy="0" r="54" fill="none" stroke="#EFF6FF" stroke-width="10"/>
                    <circle cx="0" cy="0" r="54" fill="none" stroke="#60A5FA" stroke-width="10" stroke-linecap="round" stroke-dasharray="270 339" transform="rotate(-90 0 0)"/>
                    <circle cx="0" cy="0" r="36" fill="none" stroke="#EFF6FF" stroke-width="8"/>
                    <circle cx="0" cy="0" r="36" fill="none" stroke="#22C55E" stroke-width="8" stroke-linecap="round" stroke-dasharray="195 226" transform="rotate(-90 0 0)"/>
                    <text x="0" y="2" fill="#0B1220" font-size="20" font-weight="900" text-anchor="middle">88%</text>
                    <text x="0" y="14" fill="#64748B" font-size="7.5" font-weight="800" text-anchor="middle">SALUD GLOBAL</text>
                </g>
                <g transform="translate(540, 45)">
                    <text x="0" y="14" fill="#0B1220" font-size="10" font-weight="800">Estructura &amp; HTML</text>
                    <rect x="130" y="4" width="130" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="130" y="4" width="120" height="12" rx="3" fill="#2563EB"/>
                    <text x="270" y="14" fill="#2563EB" font-size="10" font-weight="900">92%</text>
                    <text x="0" y="42" fill="#0B1220" font-size="10" font-weight="800">Meta Tags &amp; Social</text>
                    <rect x="130" y="32" width="130" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="130" y="32" width="110" height="12" rx="3" fill="#3B82F6"/>
                    <text x="270" y="42" fill="#3B82F6" font-size="10" font-weight="900">84%</text>
                    <text x="0" y="70" fill="#0B1220" font-size="10" font-weight="800">AEO &amp; Visibilidad IA</text>
                    <rect x="130" y="60" width="130" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="130" y="60" width="118" height="12" rx="3" fill="#60A5FA"/>
                    <text x="270" y="70" fill="#60A5FA" font-size="10" font-weight="900">90%</text>
                    <text x="0" y="98" fill="#0B1220" font-size="10" font-weight="800">Core Web Vitals</text>
                    <rect x="130" y="88" width="130" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="130" y="88" width="122" height="12" rx="3" fill="#22C55E"/>
                    <text x="270" y="98" fill="#22C55E" font-size="10" font-weight="900">94%</text>
                    <text x="0" y="126" fill="#0B1220" font-size="10" font-weight="800">Enlaces &amp; Redirec.</text>
                    <rect x="130" y="116" width="130" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="130" y="116" width="100" height="12" rx="3" fill="#F59E0B"/>
                    <text x="270" y="126" fill="#F59E0B" font-size="10" font-weight="900">78%</text>
                </g>
                <g transform="translate(540, 220)">
                    <rect x="0" y="0" width="490" height="42" rx="8" fill="#FFFFFF" stroke="#BFDBFE" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(37,99,235,0.06))"/>
                    <circle cx="24" cy="21" r="10" fill="#22C55E"/>
                    <path d="M 19 21 L 23 25 L 29 17" stroke="#FFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                    <text x="44" y="25" fill="#0B1220" font-size="11" font-weight="800">343 / 384 Auditorías Aprobadas con Éxito (89.3%)</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'RESUMEN EJECUTIVO GLOBAL', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Auditoría y Salud SEO Integral', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Puntuación global ponderada del sitio, balance de auditorías aprobadas y hoja de ruta de corrección.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText || '88'">88</span>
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
                            <div class="metric-num" x-text="totalAuditedCount || auditedCount || 384">384</div>
                            <div class="metric-label"><?php echo esc_html__( 'Auditorías totales', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>
    </div>
    <div class="baloa-resumen-content" id="baloa-resumen-canvas-root">
        <!-- Renderizado dinámico de KPIs y Gráficas -->
    </div>
</div>
