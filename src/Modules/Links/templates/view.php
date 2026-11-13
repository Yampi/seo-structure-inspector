<?php
/**
 * View template for Links module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Pure diagnostic & connectivity analyzer (never a multi-page crawler).
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-links" id="baloa-module-links-root" x-data="typeof baloaLinksModule === 'function' ? baloaLinksModule() : { criticalCount: 0, warningCount: 0, internalCount: 0, externalCount: 0 }">


    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-links-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-links-skeleton baloa-links-skeleton-hero"></div>
        <div class="baloa-links-skeleton-grid">
            <div class="baloa-links-skeleton baloa-links-skeleton-card"></div>
            <div class="baloa-links-skeleton baloa-links-skeleton-card"></div>
        </div>
    </div>

    <!-- Error State -->
    <div class="baloa-links-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-links-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-links-error-content">
            <h3 class="baloa-links-error-title"><?php echo esc_html__( 'No pudimos analizar los enlaces', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-links-error-desc"><?php echo esc_html__( 'No pudimos obtener la información necesaria para auditar la estructura de enlaces de esta URL.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-links-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="baloa-links-error-tech" x-show="showErrorDetails" x-cloak style="margin-top:12px;">
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DIAGNÓSTICO Y CONECTIVIDAD)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-links-main-view" x-show="!loading && !hasError">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="03_links" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <circle cx="780" cy="160" r="130" stroke="#EFF6FF" stroke-width="1.5" stroke-dasharray="6,6"/>
                <circle cx="780" cy="160" r="80" stroke="#DBEAFE" stroke-width="1.5" stroke-dasharray="4,4"/>
                <g stroke="#93C5FD" stroke-width="2" opacity="0.8">
                    <line x1="560" y1="230" x2="660" y2="160"/>
                    <line x1="660" y1="160" x2="780" y2="160" stroke="#2563EB" stroke-width="3"/>
                    <line x1="780" y1="160" x2="880" y2="90" stroke="#2563EB" stroke-width="2.5"/>
                    <line x1="780" y1="160" x2="910" y2="210" stroke="#2563EB" stroke-width="2.5"/>
                    <line x1="780" y1="160" x2="740" y2="60"/>
                    <line x1="780" y1="160" x2="700" y2="250"/>
                    <line x1="880" y1="90" x2="980" y2="60"/>
                    <line x1="880" y1="90" x2="960" y2="130"/>
                    <line x1="910" y1="210" x2="1020" y2="220"/>
                    <line x1="910" y1="210" x2="960" y2="270" stroke="#EF4444" stroke-width="2" stroke-dasharray="4,4"/>
                </g>
                <circle cx="560" cy="230" r="10" fill="#BFDBFE"/>
                <circle cx="660" cy="160" r="18" fill="#3B82F6" filter="drop-shadow(0 4px 12px rgba(59,130,246,0.3))"/>
                <text x="660" y="164" fill="#FFF" font-size="9" font-weight="800" text-anchor="middle">PAGE</text>
                <circle cx="780" cy="160" r="28" fill="#2563EB" filter="drop-shadow(0 6px 18px rgba(37,99,235,0.4))"/>
                <circle cx="780" cy="160" r="34" stroke="#BFDBFE" stroke-width="2" stroke-dasharray="6,6"/>
                <text x="780" y="157" fill="#FFF" font-size="11" font-weight="900" text-anchor="middle">HOME</text>
                <text x="780" y="169" fill="#BFDBFE" font-size="8" font-weight="700" text-anchor="middle">HUB #1</text>
                <circle cx="740" cy="60" r="12" fill="#60A5FA"/>
                <circle cx="700" cy="250" r="12" fill="#60A5FA"/>
                <circle cx="880" cy="90" r="18" fill="#3B82F6"/>
                <text x="880" y="94" fill="#FFF" font-size="8.5" font-weight="800" text-anchor="middle">BLOG</text>
                <circle cx="910" cy="210" r="18" fill="#3B82F6"/>
                <text x="910" y="214" fill="#FFF" font-size="8.5" font-weight="800" text-anchor="middle">SHOP</text>
                <circle cx="980" cy="60" r="10" fill="#93C5FD"/>
                <circle cx="960" cy="130" r="10" fill="#93C5FD"/>
                <circle cx="1020" cy="220" r="10" fill="#22C55E"/>
                <g transform="translate(960, 270)">
                    <circle cx="0" cy="0" r="16" fill="#EF4444" filter="drop-shadow(0 4px 10px rgba(239,68,68,0.35))"/>
                    <text x="0" y="4" fill="#FFF" font-size="9.5" font-weight="900" text-anchor="middle">404</text>
                    <rect x="22" y="-10" width="70" height="20" rx="4" fill="#FEF2F2" stroke="#EF4444" stroke-width="1"/>
                    <text x="57" y="3" fill="#EF4444" font-size="8" font-weight="800" text-anchor="middle">ROTO (x3)</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'ARQUITECTURA DE ENLACES', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Enlaces Internos y Redirecciones', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Distribución de link equity, detección de enlaces rotos (404), atributos nofollow y enlaces salientes.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText">—</span>
                        <span class="bsa-hero__score-total">/100</span>
                        <span class="bsa-hero__status" :class="tierClass" x-text="tierLabel"><?php echo esc_html__( 'Atención', 'baloa-structure-auditor-seo' ); ?></span>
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
                            <div class="metric-num" x-text="internalCount + externalCount">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Enlaces totales', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. ENLACE CONTEXTUAL AL AUDITOR CENTRAL DE PROBLEMAS -->
        <div class="baloa-links-problems-strip" x-show="priorityProblems.length > 0" style="display:flex; justify-content:space-between; align-items:center; background: var(--bg-card); border: 1px solid var(--border); border-left: 3px solid var(--red); border-radius: var(--radius-sm); padding: 10px 16px; margin-top: 16px; margin-bottom: 20px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="color:var(--red); font-weight:700;">⚠</span>
                <span style="font-size:13px; color:var(--text-secondary);">
                    <?php echo esc_html__( 'Se detectaron incidencias de enlaces, canonical o rastreo.', 'baloa-structure-auditor-seo' ); ?>
                    <strong style="color:var(--text-primary);" x-text="totalProblemsCount + ' <?php echo esc_js( __( 'problemas detectados', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                </span>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" @click="goToProblems" style="font-size:12px;">
                <span><?php echo esc_html__( 'Resolver en Auditoría Central →', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
        </div>

        <!-- C. ENLACES ROTOS Y REDIRECCIONES (PROTAGONISTA CUANDO EXISTAN) -->
        <template x-if="hasBrokenSection && problematicLinksList.length > 0">
            <div class="baloa-links-section">
                <div class="baloa-links-broken-card" :class="{ 'is-redirect-only': brokenCount === 0 && redirectCount > 0 }">
                    <div class="baloa-links-broken-header">
                        <div class="baloa-links-broken-title-row">
                            <span aria-hidden="true" :class="brokenCount > 0 ? 'text-red' : 'text-orange'">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-triangle', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <h3 class="baloa-links-broken-title" x-text="brokenCount > 0 ? '<?php echo esc_js( __( 'Enlaces rotos y con problemas', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Redirecciones detectadas', 'baloa-structure-auditor-seo' ) ); ?>'"></h3>
                        </div>
                        <span class="baloa-links-broken-badge" :class="brokenCount > 0 ? 'badge-crit' : 'badge-warn'" x-text="problematicLinksList.length + ' ' + (problematicLinksList.length === 1 ? '<?php echo esc_js( __( 'detectado', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'detectados', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                    </div>

                    <div class="baloa-links-broken-list">
                        <template x-for="(item, idx) in problematicLinksList" :key="idx">
                            <div class="baloa-broken-item">
                                <div class="baloa-broken-left">
                                    <span class="baloa-broken-status-badge" :class="item.badgeClass" x-text="item.badgeText"></span>
                                    <div class="baloa-broken-url-col">
                                        <span class="baloa-broken-url" x-text="item.url"></span>
                                        <span class="baloa-broken-sub" x-text="item.label + (item.error ? ' — ' + item.error : '')"></span>
                                    </div>
                                </div>
                                <div class="baloa-broken-right">
                                    <button type="button" class="btn btn-secondary btn-sm" @click="openLinkDetail(item)">
                                        <span><?php echo esc_html__( 'Ver detalle', 'baloa-structure-auditor-seo' ); ?></span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- D. RESUMEN DE ESTRUCTURA (BARRAS PROPORCIONALES REALES) -->
        <div class="baloa-links-section">
            <div class="baloa-links-section-header">
                <div>
                    <h2 class="baloa-links-section-title"><?php echo esc_html__( 'Estructura de enlaces', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-links-section-desc"><?php echo esc_html__( 'Distribución proporcional entre enlaces internos y externos encontrados en la página.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-links-dist-card">
                <div class="baloa-links-dist-grid">
                    <!-- Internos -->
                    <div class="baloa-links-dist-item">
                        <div class="baloa-links-dist-top">
                            <span class="baloa-links-dist-label"><?php echo esc_html__( 'Enlaces Internos', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-links-dist-count" x-text="internalCount">0</span>
                        </div>
                        <div class="baloa-links-bar-track">
                            <div class="baloa-links-bar-fill bar-internal" :style="'width: ' + distributionBars.internalPercent + '%'"></div>
                        </div>
                    </div>

                    <!-- Externos -->
                    <div class="baloa-links-dist-item">
                        <div class="baloa-links-dist-top">
                            <span class="baloa-links-dist-label"><?php echo esc_html__( 'Enlaces Externos', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-links-dist-count" x-text="externalCount">0</span>
                        </div>
                        <div class="baloa-links-bar-track">
                            <div class="baloa-links-bar-fill bar-external" :style="'width: ' + distributionBars.externalPercent + '%'"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- E. DATA-TABLE DE ENLACES: EXPLORACIÓN, ANCHORS & CANIBALIZACIÓN -->
        <div class="baloa-links-section baloa-links-datatable-section">
            <div class="baloa-links-section-header" style="margin-bottom: 16px;">
                <div>
                    <h2 class="baloa-links-section-title"><?php echo esc_html__( 'Inventario y Auditoría de Enlaces', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-links-section-desc"><?php echo esc_html__( 'Inspección exhaustiva de textos ancla, enlaces internos, salientes y códigos de estado.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-links-table-card" style="background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-sm); overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <!-- Controles: Tabs y Buscador en vivo -->
                <div class="baloa-links-table-toolbar" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border); background: var(--bg-subtle, #f8fafc);">
                    <!-- Filter Tabs -->
                    <div class="baloa-links-filter-tabs" style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-sm" :class="linksActiveTab === 'all' ? 'btn-primary' : 'btn-secondary'" @click="linksActiveTab = 'all'" style="font-size: 12px;">
                            <?php echo esc_html__( 'Todos', 'baloa-structure-auditor-seo' ); ?> (<span x-text="inventoryLinks.length"></span>)
                        </button>
                        <button type="button" class="btn btn-sm" :class="linksActiveTab === 'internal' ? 'btn-primary' : 'btn-secondary'" @click="linksActiveTab = 'internal'" style="font-size: 12px;">
                            <?php echo esc_html__( 'Internos', 'baloa-structure-auditor-seo' ); ?> (<span x-text="internalCount"></span>)
                        </button>
                        <button type="button" class="btn btn-sm" :class="linksActiveTab === 'external' ? 'btn-primary' : 'btn-secondary'" @click="linksActiveTab = 'external'" style="font-size: 12px;">
                            <?php echo esc_html__( 'Salientes', 'baloa-structure-auditor-seo' ); ?> (<span x-text="externalCount"></span>)
                        </button>
                        <button type="button" class="btn btn-sm" :class="linksActiveTab === 'empty_anchor' ? 'btn-primary' : 'btn-secondary'" @click="linksActiveTab = 'empty_anchor'" style="font-size: 12px;">
                            ⚠ <?php echo esc_html__( 'Sin Anchor', 'baloa-structure-auditor-seo' ); ?> (<span x-text="notextCount"></span>)
                        </button>
                        <button type="button" class="btn btn-sm" :class="linksActiveTab === 'problematic' ? 'btn-primary' : 'btn-secondary'" @click="linksActiveTab = 'problematic'" style="font-size: 12px;" x-show="brokenCount > 0 || (details.broken_links && details.broken_links.results && details.broken_links.results.length > 0)">
                            ❌ <?php echo esc_html__( 'Rotos / Error', 'baloa-structure-auditor-seo' ); ?> (<span x-text="brokenCount"></span>)
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div class="baloa-links-search-box" style="position: relative; min-width: 240px; flex: 1; max-width: 340px;">
                        <input type="text" x-model="linksSearchTerm" placeholder="<?php echo esc_attr__( 'Buscar enlace o anchor...', 'baloa-structure-auditor-seo' ); ?>" class="baloa-input" style="width: 100%; padding: 6px 12px; font-size: 12.5px; border-radius: 4px;" />
                    </div>
                </div>

                <!-- Tabla de Datos (DLG-EXEC: Alta densidad, Sticky Header, Scroll Contenido) -->
                <div class="baloa-links-table-container" style="max-height: 400px; overflow-y: auto; overflow-x: auto;">
                    <table class="baloa-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                        <thead style="position: sticky; top: 0; background: var(--bg-card); z-index: 2; border-bottom: 2px solid var(--border); box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            <tr>
                                <th style="padding: 10px 14px; font-weight: 700; color: var(--text-secondary); width: 28%;"><?php echo esc_html__( 'Texto Ancla (Anchor)', 'baloa-structure-auditor-seo' ); ?></th>
                                <th style="padding: 10px 14px; font-weight: 700; color: var(--text-secondary); width: 44%;"><?php echo esc_html__( 'URL de Destino', 'baloa-structure-auditor-seo' ); ?></th>
                                <th style="padding: 10px 14px; font-weight: 700; color: var(--text-secondary); width: 12%;"><?php echo esc_html__( 'Tipo', 'baloa-structure-auditor-seo' ); ?></th>
                                <th style="padding: 10px 14px; font-weight: 700; color: var(--text-secondary); width: 16%; text-align: right;"><?php echo esc_html__( 'Acción', 'baloa-structure-auditor-seo' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(link, idx) in filteredInventoryLinks" :key="'inv-' + idx">
                                <tr style="border-bottom: 1px solid var(--border); transition: background 0.1s ease;" class="baloa-link-tr-hover">
                                    <td style="padding: 9px 14px; vertical-align: middle;">
                                        <div style="display: flex; align-items: center; gap: 6px;">
                                            <span x-show="link.isEmptyAnchor" class="baloa-badge-warn-pill" style="background: rgba(239,68,68,0.1); color: var(--red); font-size: 11px; padding: 2px 6px; border-radius: 3px; font-weight: 600;">
                                                ⚠ <?php echo esc_html__( 'Sin anchor', 'baloa-structure-auditor-seo' ); ?>
                                            </span>
                                            <span x-show="!link.isEmptyAnchor" style="font-weight: 600; color: var(--text-primary);" x-text="link.text"></span>
                                        </div>
                                    </td>
                                    <td style="padding: 9px 14px; vertical-align: middle;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="color: var(--accent-bright); font-family: monospace; font-size: 12px; word-break: break-all;" x-text="link.href"></span>
                                            <a :href="link.href" target="_blank" rel="noopener" style="color: var(--text-muted); opacity: 0.7;" title="<?php echo esc_attr__( 'Abrir enlace en pestaña nueva', 'baloa-structure-auditor-seo' ); ?>">
                                                ↗
                                            </a>
                                        </div>
                                    </td>
                                    <td style="padding: 9px 14px; vertical-align: middle;">
                                        <span class="baloa-link-pill" :class="link.type === 'internal' ? 'status-pass' : 'status-info'" x-text="link.type === 'internal' ? '<?php echo esc_js( __( 'Interno', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Saliente', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                    </td>
                                    <td style="padding: 9px 14px; vertical-align: middle; text-align: right;">
                                        <button type="button" class="btn btn-sm btn-secondary" @click="openLinkDetail(link)" style="font-size: 11px; padding: 3px 8px;">
                                            <span><?php echo esc_html__( 'Detalles', 'baloa-structure-auditor-seo' ); ?></span>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="filteredInventoryLinks.length === 0">
                                <td colspan="4" style="text-align: center; padding: 28px; color: var(--text-muted); font-size: 13px;">
                                    <?php echo esc_html__( 'No se encontraron enlaces con los criterios seleccionados.', 'baloa-structure-auditor-seo' ); ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- F. SECCIÓN CANONICAL -->
        <div class="baloa-links-section">
            <div class="baloa-links-canonical-card">
                <div class="baloa-links-canonical-top">
                    <div class="baloa-links-canonical-label-row">
                        <span aria-hidden="true" style="color: var(--accent-blue);">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'shield-check', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="baloa-links-canonical-label"><?php echo esc_html__( 'URL Canónica (Canonical)', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                    <span class="baloa-canonical-status-badge" :class="canonicalState.badgeClass" x-text="canonicalState.label"></span>
                </div>

                <div class="baloa-links-canonical-url-box" :class="{ 'is-missing': !canonicalState.hasCanonical }" x-text="canonicalUrl || '<?php echo esc_js( __( 'No detectada en el HTML (<link rel=\"canonical\" href=\"...\"> ausente)', 'baloa-structure-auditor-seo' ) ); ?>'"></div>

                <p class="baloa-links-canonical-desc" x-text="canonicalState.desc"></p>
            </div>
        </div>

        <!-- G. INFORMACIÓN PRO (OPORTUNIDADES DE OPTIMIZACIÓN) -->
        <template x-if="proDetails">
            <div class="baloa-links-section">
                <div class="baloa-links-section-header">
                    <div class="baloa-links-section-title-row">
                        <h2 class="baloa-links-section-title"><?php echo esc_html__( 'Oportunidades de optimización', 'baloa-structure-auditor-seo' ); ?></h2>
                        <span class="baloa-pro-pill">PRO</span>
                    </div>
                    <p class="baloa-links-section-desc"><?php echo esc_html__( 'Métricas avanzadas de Link Equity y análisis de sobre-optimización de textos ancla.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>

                <div class="baloa-links-pro-grid">
                    <!-- 1. Link Equity Balance -->
                    <div class="baloa-links-pro-card">
                        <div class="baloa-links-pro-card-top">
                            <span class="baloa-links-pro-label"><?php echo esc_html__( 'Balance de Link Equity (Dofollow)', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-link-pill" x-text="proDetails.internalDofollow + ' Int. / ' + proDetails.externalDofollow + ' Ext.'"></span>
                        </div>
                        <div class="baloa-links-dist-top" style="margin-top: 4px;">
                            <span style="font-size: 12px; color: var(--text-muted);"><?php echo esc_html__( 'Flujo de autoridad transmitida:', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong style="font-size: 14px; color: var(--text-primary);" x-text="proDetails.internalDofollow >= proDetails.externalDofollow ? '<?php echo esc_js( __( 'Saludable', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Fuga de autoridad', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                        </div>
                        <div class="baloa-links-bar-track">
                            <div class="baloa-links-bar-fill bar-internal" :style="'width: ' + (proDetails.totalEquity > 0 ? Math.round((proDetails.internalDofollow / proDetails.totalEquity) * 100) : 50) + '%'"></div>
                        </div>
                    </div>

                    <!-- 2. Diversidad de Anchor Texts -->
                    <div class="baloa-links-pro-card">
                        <div class="baloa-links-pro-card-top">
                            <span class="baloa-links-pro-label"><?php echo esc_html__( 'Diversidad de Textos Ancla', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-link-pill" :class="proDetails.hasOveroptimization ? 'status-warn' : 'status-pass'" x-text="proDetails.hasOveroptimization ? '<?php echo esc_js( __( 'Sobre-optimizado', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Natural', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>
                        <div class="baloa-links-chips-cloud">
                            <template x-for="(item, idx) in (proDetails.topAnchors || [])" :key="'top-anc-' + idx">
                                <span class="baloa-links-chip-tag">
                                    <span x-text="item.text"></span>
                                    <span class="baloa-links-chip-count" x-text="'(' + item.count + ')'"></span>
                                </span>
                            </template>
                            <span class="baloa-links-empty-note" x-show="proDetails.topAnchors.length === 0" style="font-size: 11px; color: var(--text-muted);">
                                <?php echo esc_html__( 'Sin textos ancla repetitivos.', 'baloa-structure-auditor-seo' ); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- H. DETALLES TÉCNICOS (COLLAPSIBLE DRAWER) -->
        <div class="baloa-links-section">
            <div class="baloa-links-drawer">
                <button type="button" 
                        class="baloa-links-drawer-btn" 
                        @click="toggleTechDetails" 
                        :aria-expanded="showTechDetails"
                        aria-controls="baloa-links-tech-body">
                    <div class="baloa-links-drawer-title-row">
                        <span class="baloa-links-drawer-icon" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <div>
                            <span class="baloa-links-drawer-title"><?php echo esc_html__( 'Detalles técnicos y registro de enlaces', 'baloa-structure-auditor-seo' ); ?></span>
                            <p class="baloa-links-drawer-sub"><?php echo esc_html__( 'Registro exhaustivo de URLs extraídas, códigos de respuesta HTTP y tipos de destino.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <div class="baloa-links-drawer-right">
                        <span class="baloa-links-count-pill" x-text="allTechnicalLinks.length + ' <?php echo esc_js( __( 'enlaces', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        <span class="baloa-links-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                    </div>
                </button>

                <div class="baloa-links-drawer-body" 
                     id="baloa-links-tech-body" 
                     x-show="showTechDetails" 
                     x-cloak 
                     style="display:none;">
                    
                    <!-- Filtros Rápidos de la Tabla Técnica -->
                    <div class="baloa-links-filter-pills" role="tablist">
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'all' }" @click="setTechFilter('all')"><?php echo esc_html__( 'Todos', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'internal' }" @click="setTechFilter('internal')"><?php echo esc_html__( 'Internos', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'external' }" @click="setTechFilter('external')"><?php echo esc_html__( 'Externos', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'broken' }" @click="setTechFilter('broken')" x-show="brokenCount > 0"><?php echo esc_html__( 'Rotos', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'redirect' }" @click="setTechFilter('redirect')" x-show="redirectCount > 0"><?php echo esc_html__( 'Redirecciones', 'baloa-structure-auditor-seo' ); ?></button>
                    </div>

                    <!-- Tabla Técnica Desktop / Tablet -->
                    <div class="baloa-links-table-wrap">
                        <table class="baloa-links-table">
                            <thead>
                                <tr>
                                    <th style="width: 260px;"><?php echo esc_html__( 'Texto Ancla', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th><?php echo esc_html__( 'URL de Destino', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 110px;"><?php echo esc_html__( 'Tipo', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 140px; text-align: right;"><?php echo esc_html__( 'Estado HTTP', 'baloa-structure-auditor-seo' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, idx) in filteredTechnicalLinks" :key="'tech-' + idx">
                                    <tr @click="openLinkDetail(item)" style="cursor: pointer;">
                                        <td>
                                            <strong x-text="item.text || '<?php echo esc_js( __( 'Sin texto ancla', 'baloa-structure-auditor-seo' ) ); ?>'" :class="{ 'text-orange': !item.text }"></strong>
                                        </td>
                                        <td>
                                            <code style="font-size: 11px; overflow-wrap: anywhere; word-break: break-all;" x-text="item.url"></code>
                                        </td>
                                        <td>
                                            <span class="baloa-link-pill" x-text="item.typeLabel"></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <span class="baloa-broken-status-badge" :class="item.statusClass" x-text="item.statusBadge"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista de Tarjetas Apiladas para Mobile -->
                    <div class="baloa-links-mobile-cards">
                        <template x-for="(item, idx) in filteredTechnicalLinks" :key="'mob-tech-' + idx">
                            <div class="baloa-links-mob-item" @click="openLinkDetail(item)">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="font-size: 13px;" x-text="item.text || '<?php echo esc_js( __( 'Sin texto ancla', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                                    <span class="baloa-broken-status-badge" :class="item.statusClass" x-text="item.statusBadge"></span>
                                </div>
                                <code style="font-size: 11px; overflow-wrap: anywhere; word-break: break-all;" x-text="item.url"></code>
                            </div>
                        </template>
                    </div>

                </div>
            </div>
        </div>

        <!-- I. PÁGINA ANALIZADA (FOOTER DISCRETO) -->
        <div class="baloa-links-page-bar">
            <div class="baloa-links-page-left">
                <span class="baloa-links-page-label"><?php echo esc_html__( 'URL:', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="baloa-links-page-url" x-text="analyzedUrl">https://...</span>
            </div>
            <button type="button" class="baloa-links-page-btn" @click="openAnalyzedPage">
                <span><?php echo esc_html__( 'Abrir página', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            </button>
        </div>

    </div> <!-- /baloa-links-main-view -->

    <!-- ═══════════════════════════════════════════════════
         4. FICHA DE DETALLE DE ENLACE (MODAL / INSPECTOR)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-links-detail-modal-backdrop" 
         x-show="selectedLinkDetail" 
         x-cloak 
         @click.self="closeLinkDetail"
         @keydown.escape.window="closeLinkDetail"
         style="display:none;">
        <div class="baloa-links-detail-card" role="dialog" aria-modal="true" aria-labelledby="baloa-link-detail-title">
            <div class="baloa-links-detail-head">
                <h3 class="baloa-links-detail-title" id="baloa-link-detail-title">
                    <span aria-hidden="true">🔗</span>
                    <?php echo esc_html__( 'Detalle del enlace', 'baloa-structure-auditor-seo' ); ?>
                </h3>
                <button type="button" class="baloa-links-detail-close-btn" @click="closeLinkDetail" aria-label="<?php echo esc_attr__( 'Cerrar detalle', 'baloa-structure-auditor-seo' ); ?>">&times;</button>
            </div>
            <template x-if="selectedLinkDetail">
                <div class="baloa-links-detail-body">
                    <div class="baloa-detail-field">
                        <span class="baloa-detail-label"><?php echo esc_html__( 'Texto Ancla (Anchor text)', 'baloa-structure-auditor-seo' ); ?></span>
                        <div class="baloa-detail-val" x-text="selectedLinkDetail.text || '<?php echo esc_js( __( 'Sin texto visible (Enlace vacío o elemento multimedia)', 'baloa-structure-auditor-seo' ) ); ?>'"></div>
                    </div>
                    <div class="baloa-detail-field">
                        <span class="baloa-detail-label"><?php echo esc_html__( 'Destino (href)', 'baloa-structure-auditor-seo' ); ?></span>
                        <div class="baloa-detail-val is-mono" x-text="selectedLinkDetail.href"></div>
                    </div>
                    <div class="baloa-detail-field">
                        <span class="baloa-detail-label"><?php echo esc_html__( 'Dominio', 'baloa-structure-auditor-seo' ); ?></span>
                        <div class="baloa-detail-val" x-text="selectedLinkDetail.domain"></div>
                    </div>
                    <div class="baloa-detail-field">
                        <span class="baloa-detail-label"><?php echo esc_html__( 'Tipo de enlace', 'baloa-structure-auditor-seo' ); ?></span>
                        <div class="baloa-detail-val" x-text="selectedLinkDetail.type === 'internal' ? '<?php echo esc_js( __( 'Interno (Mismo dominio)', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Externo (Saliente)', 'baloa-structure-auditor-seo' ) ); ?>'"></div>
                    </div>
                    <div class="baloa-detail-field">
                        <span class="baloa-detail-label"><?php echo esc_html__( 'Estado HTTP / Comprobación', 'baloa-structure-auditor-seo' ); ?></span>
                        <div class="baloa-detail-val" x-text="selectedLinkDetail.statusLabel"></div>
                    </div>
                </div>
            </template>
        </div>
    </div>

</div>
