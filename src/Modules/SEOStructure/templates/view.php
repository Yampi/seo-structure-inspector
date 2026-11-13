<?php
/**
 * View template for SEO Structure module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-seostructure" id="baloa-module-seostructure-root" x-data="typeof baloaSEOStructureModule === 'function' ? baloaSEOStructureModule() : { criticalCount: 0, warningCount: 0, areas: [] }">
    

    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="seostruct-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="seostruct-skeleton seostruct-skeleton-hero"></div>
        <div class="seostruct-skeleton-grid">
            <div class="seostruct-skeleton seostruct-skeleton-card"></div>
            <div class="seostruct-skeleton seostruct-skeleton-card"></div>
            <div class="seostruct-skeleton seostruct-skeleton-card"></div>
            <div class="seostruct-skeleton seostruct-skeleton-card"></div>
        </div>
        <div class="seostruct-skeleton seostruct-skeleton-issues"></div>
    </div>

    <!-- Error State -->
    <div class="seostruct-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="seostruct-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="seostruct-error-content">
            <h3 class="seostruct-error-title"><?php echo esc_html__( 'No pudimos analizar la estructura', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="seostruct-error-desc"><?php echo esc_html__( 'No pudimos obtener los datos necesarios para auditar la estructura técnica.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="seostruct-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="seostruct-error-tech" x-show="showErrorDetails" x-cloak>
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DASHBOARD DEL MÓDULO)
         ═══════════════════════════════════════════════════ -->
    <div class="seostruct-main-view" x-show="!loading && !hasError && !activeArea">
        
        <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="01_seostructure" aria-label="<?php echo esc_attr__( 'Resumen del módulo de estructura SEO', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g stroke="#E2E8F0" stroke-width="0.8" opacity="0.6">
                    <line x1="500" y1="40" x2="1040" y2="40" stroke-dasharray="4,4"/>
                    <line x1="500" y1="100" x2="1040" y2="100" stroke-dasharray="4,4"/>
                    <line x1="500" y1="160" x2="1040" y2="160" stroke-dasharray="4,4"/>
                    <line x1="500" y1="220" x2="1040" y2="220" stroke-dasharray="4,4"/>
                    <line x1="500" y1="280" x2="1040" y2="280" stroke-dasharray="4,4"/>
                    <line x1="600" y1="20" x2="600" y2="300" stroke-dasharray="4,4"/>
                    <line x1="750" y1="20" x2="750" y2="300" stroke-dasharray="4,4"/>
                    <line x1="900" y1="20" x2="900" y2="300" stroke-dasharray="4,4"/>
                </g>
                <path d="M 450 320 C 600 260, 800 240, 1080 270 L 1080 320 Z" fill="#EFF6FF" opacity="0.8"/>
                <path d="M 650 320 C 780 270, 920 260, 1080 290 L 1080 320 Z" fill="#DBEAFE" opacity="0.6"/>
                <path d="M 520 260 C 580 260, 600 80, 670 70" stroke="#BFDBFE" stroke-width="2" stroke-linecap="round" fill="none"/>
                <path d="M 670 70 C 720 70, 720 130, 770 130" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <path d="M 670 70 C 720 70, 720 200, 770 200" stroke="#93C5FD" stroke-width="2" fill="none"/>
                <path d="M 770 130 C 820 130, 830 100, 880 100" stroke="#60A5FA" stroke-width="2" fill="none"/>
                <path d="M 770 130 C 820 130, 830 155, 880 155" stroke="#60A5FA" stroke-width="2" fill="none"/>
                <path d="M 770 200 C 820 200, 830 185, 880 185" stroke="#60A5FA" stroke-width="2" fill="none"/>
                <path d="M 770 200 C 820 200, 830 235, 880 235" stroke="#60A5FA" stroke-width="2" fill="none"/>
                <path d="M 880 100 C 930 100, 960 60, 1020 50" stroke="#2563EB" stroke-width="3" stroke-linecap="round" fill="none"/>
                <g transform="translate(635, 50)">
                    <rect x="0" y="0" width="70" height="38" rx="8" fill="#2563EB" filter="drop-shadow(0 4px 10px rgba(37,99,235,0.25))"/>
                    <text x="35" y="24" fill="#FFFFFF" font-size="14" font-weight="900" text-anchor="middle">&lt;H1&gt;</text>
                </g>
                <g transform="translate(740, 112)">
                    <rect x="0" y="0" width="60" height="34" rx="7" fill="#3B82F6" filter="drop-shadow(0 3px 8px rgba(59,130,246,0.2))"/>
                    <text x="30" y="22" fill="#FFFFFF" font-size="12" font-weight="800" text-anchor="middle">&lt;H2&gt;</text>
                </g>
                <g transform="translate(740, 182)">
                    <rect x="0" y="0" width="60" height="34" rx="7" fill="#3B82F6" filter="drop-shadow(0 3px 8px rgba(59,130,246,0.2))"/>
                    <text x="30" y="22" fill="#FFFFFF" font-size="12" font-weight="800" text-anchor="middle">&lt;H2&gt;</text>
                </g>
                <g transform="translate(855, 86)">
                    <rect x="0" y="0" width="50" height="28" rx="6" fill="#60A5FA"/>
                    <text x="25" y="18" fill="#FFFFFF" font-size="11" font-weight="700" text-anchor="middle">H3</text>
                </g>
                <g transform="translate(855, 141)">
                    <rect x="0" y="0" width="50" height="28" rx="6" fill="#60A5FA"/>
                    <text x="25" y="18" fill="#FFFFFF" font-size="11" font-weight="700" text-anchor="middle">H3</text>
                </g>
                <g transform="translate(855, 171)">
                    <rect x="0" y="0" width="50" height="28" rx="6" fill="#93C5FD"/>
                    <text x="25" y="18" fill="#0B1220" font-size="11" font-weight="700" text-anchor="middle">H3</text>
                </g>
                <g transform="translate(855, 221)">
                    <rect x="0" y="0" width="50" height="28" rx="6" fill="#93C5FD"/>
                    <text x="25" y="18" fill="#0B1220" font-size="11" font-weight="700" text-anchor="middle">H3</text>
                </g>
                <circle cx="1020" cy="50" r="14" fill="#22C55E" filter="drop-shadow(0 2px 8px rgba(34,197,94,0.3))"/>
                <path d="M 1014 50 L 1018 54 L 1026 46" stroke="#FFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                <g transform="translate(940, 160)">
                    <rect x="0" y="0" width="95" height="75" rx="8" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 4px 12px rgba(0,0,0,0.03))"/>
                    <text x="12" y="22" fill="#2563EB" font-size="10" font-weight="800" font-family="monospace">&lt;main&gt;</text>
                    <text x="22" y="40" fill="#3B82F6" font-size="10" font-weight="700" font-family="monospace">└ &lt;article&gt;</text>
                    <text x="32" y="58" fill="#22C55E" font-size="10" font-weight="700" font-family="monospace">  └ &lt;section&gt;</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'ESTRUCTURA DE ENCABEZADOS', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Estructura SEO y Jerarquía HTML', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Auditoría de niveles H1-H6, anidamiento semántico y orden de etiquetado en el documento.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText">—</span>
                        <span class="bsa-hero__score-total">/100</span>
                        <span class="bsa-hero__status" :class="tierClass" x-text="tierLabel"><?php echo esc_html__( 'Bueno', 'baloa-structure-auditor-seo' ); ?></span>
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
                            <div class="metric-num" x-text="areas ? areas.length : 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Áreas auditadas', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <!-- B. ÁREAS PRINCIPALES (GRID CENTRAL) -->
        <div class="seostruct-section">
            <div class="seostruct-section-header">
                <div>
                    <h2 class="seostruct-section-title"><?php echo esc_html__( 'Áreas de estructura', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="seostruct-section-desc"><?php echo esc_html__( 'Diagnóstico segmentado por conceptos clave para buscadores e IA.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="seostruct-areas-grid">
                <template x-for="area in areas" :key="area.id">
                    <div class="seostruct-area-card" :class="'status-' + area.statusKey" @click="openArea(area.id)">
                        <div class="seostruct-area-top">
                            <div class="seostruct-area-icon-wrap" :class="'icon-' + area.statusKey">
                                <span class="seostruct-area-icon" x-html="area.iconSvg"></span>
                            </div>
                            <div class="seostruct-area-header-info">
                                <div class="seostruct-area-name-row">
                                    <h3 class="seostruct-area-name" x-text="area.name"></h3>
                                    <span class="seostruct-area-badge" :class="'badge-' + area.statusKey" x-text="area.statusLabel"></span>
                                </div>
                                <div class="seostruct-area-meta-row">
                                    <span class="seostruct-area-score-val" x-text="area.score !== null ? area.score + '/100' : '—'"></span>
                                    <span class="seostruct-area-dot">&bull;</span>
                                    <span class="seostruct-area-problems-count" :class="{ 'has-issues': area.problemCount > 0 }" x-text="area.problemCountText"></span>
                                </div>
                            </div>
                            <div class="seostruct-area-chevron" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        </div>
                        <div class="seostruct-area-bottom">
                            <p class="seostruct-area-desc" x-text="area.desc"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- C. ENLACE CONTEXTUAL AL AUDITOR CENTRAL DE PROBLEMAS -->
        <div class="seostruct-problems-strip" x-show="priorityProblems.length > 0" style="display:flex; justify-content:space-between; align-items:center; background: var(--bg-card); border: 1px solid var(--border); border-left: 3px solid var(--red); border-radius: var(--radius-sm); padding: 10px 16px; margin-top: 16px; margin-bottom: 20px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="color:var(--red); font-weight:700;">⚠</span>
                <span style="font-size:13px; color:var(--text-secondary);">
                    <?php echo esc_html__( 'Se detectaron inconsistencias en la jerarquía HTML.', 'baloa-structure-auditor-seo' ); ?>
                    <strong style="color:var(--text-primary);" x-text="totalProblemsCount + ' <?php echo esc_js( __( 'problemas detectados', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                </span>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" @click="goToProblems" style="font-size:12px;">
                <span><?php echo esc_html__( 'Resolver en Auditoría Central →', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
        </div>

        <!-- D. INFORMACIÓN AVANZADA / DETALLES TÉCNICOS GLOBALES -->
        <div class="seostruct-tech-section">
            <button type="button" class="seostruct-tech-toggle-btn" @click="toggleGlobalTechDetails">
                <span class="seostruct-tech-toggle-arrow" :class="{ 'is-open': showGlobalTechDetails }">▶</span>
                <span class="seostruct-tech-toggle-text"><?php echo esc_html__( 'Detalles técnicos y diagnóstico avanzado', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="seostruct-tech-tag"><?php echo esc_html__( 'Para desarrolladores', 'baloa-structure-auditor-seo' ); ?></span>
            </button>

            <div class="seostruct-tech-body" x-show="showGlobalTechDetails" x-cloak style="display:none;">
                <div class="seostruct-tech-grid">
                    <!-- Conteo de Etiquetas DOM -->
                    <div class="seostruct-tech-card">
                        <h4 class="seostruct-tech-card-title"><?php echo esc_html__( 'Conteo de Elementos DOM', 'baloa-structure-auditor-seo' ); ?></h4>
                        <div class="seostruct-tag-pills">
                            <template x-for="(count, tag) in rawTagCounts" :key="tag">
                                <div class="seostruct-tag-pill">
                                    <code class="tag-name" x-text="'<' + tag + '>'"></code>
                                    <strong class="tag-count" x-text="count"></strong>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Parámetros de Análisis -->
                    <div class="seostruct-tech-card">
                        <h4 class="seostruct-tech-card-title"><?php echo esc_html__( 'Métricas Estructurales de Motor', 'baloa-structure-auditor-seo' ); ?></h4>
                        <div class="seostruct-tech-param-row">
                            <span class="param-label"><?php echo esc_html__( 'Profundidad DOM máxima:', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-val" x-text="rawDomDepth">N/A</code>
                        </div>
                        <div class="seostruct-tech-param-row">
                            <span class="param-label"><?php echo esc_html__( 'Ratio Texto/HTML:', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-val" x-text="rawTextRatio">N/A</code>
                        </div>
                        <div class="seostruct-tech-param-row">
                            <span class="param-label"><?php echo esc_html__( 'Total de nodos analizados:', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-val" x-text="rawTotalNodes">N/A</code>
                        </div>
                        <div class="seostruct-tech-param-row">
                            <span class="param-label"><?php echo esc_html__( 'Módulo analizador:', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-val">HTMLInspector (v0.3.0)</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div> <!-- /seostruct-main-view -->

    <!-- ═══════════════════════════════════════════════════
         4. DETALLE DE UN ÁREA (PROGRESSIVE DISCLOSURE CONTEXTUAL)
         ═══════════════════════════════════════════════════ -->
    <div class="seostruct-detail-view" x-show="!loading && !hasError && activeArea" x-cloak style="display:none;">
        
        <!-- Barra de Navegación Contextual -->
        <div class="seostruct-detail-nav">
            <button type="button" class="seostruct-btn-back" @click="closeArea">
                <span class="back-arrow" aria-hidden="true">←</span>
                <span><?php echo esc_html__( 'Estructura HTML', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
        </div>

        <!-- Encabezado del Detalle de Área -->
        <div class="seostruct-detail-header" :class="'status-' + currentArea?.statusKey">
            <div class="seostruct-detail-header-left">
                <div class="seostruct-detail-icon-wrap" :class="'icon-' + currentArea?.statusKey">
                    <span x-html="currentArea?.iconSvg"></span>
                </div>
                <div class="seostruct-detail-title-info">
                    <div class="seostruct-detail-title-row">
                        <h2 class="seostruct-detail-title" x-text="currentArea?.name"></h2>
                        <span class="seostruct-area-badge" :class="'badge-' + currentArea?.statusKey" x-text="currentArea?.statusLabel"></span>
                    </div>
                    <p class="seostruct-detail-subtitle" x-text="currentArea?.desc"></p>
                </div>
            </div>
            <div class="seostruct-detail-header-right">
                <div class="seostruct-detail-score-box">
                    <span class="score-val" x-text="currentArea?.score !== null ? currentArea?.score : '—'">—</span>
                    <span class="score-max">/100</span>
                </div>
            </div>
        </div>

        <!-- 1. Estado del Área -->
        <div class="seostruct-detail-block">
            <h3 class="seostruct-block-title"><?php echo esc_html__( 'Estado del área', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="seostruct-block-desc" x-text="currentArea?.explanation"></p>
        </div>

        <!-- 2. Problemas del Área -->
        <div class="seostruct-detail-block">
            <div class="seostruct-block-header-row">
                <h3 class="seostruct-block-title"><?php echo esc_html__( 'Problemas detectados', 'baloa-structure-auditor-seo' ); ?></h3>
                <span class="seostruct-badge-count" :class="{ 'is-zero': currentAreaProblems.length === 0 }" x-text="currentAreaProblems.length + ' ' + (currentAreaProblems.length === 1 ? '<?php echo esc_js( __( 'problema', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'problemas', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
            </div>

            <div class="seostruct-issues-list" x-show="currentAreaProblems.length > 0">
                <template x-for="p in currentAreaProblems" :key="p.id">
                    <div class="seostruct-issue-card" :class="'sev-' + p.severity">
                        <div class="seostruct-issue-icon" :class="'sev-' + p.severity" aria-hidden="true">
                            <span x-html="p.severity === 'critical' || p.severity === 'error' ? iconAlertCircle : iconAlertTriangle"></span>
                        </div>
                        <div class="seostruct-issue-content">
                            <div class="seostruct-issue-top">
                                <h4 class="seostruct-issue-title" x-text="p.title || p.message || p.id"></h4>
                                <span class="seostruct-issue-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                            </div>
                            <p class="seostruct-issue-desc" x-text="p.recommendation || p.message || ''"></p>
                            <div class="seostruct-issue-meta" x-show="p.affectedText">
                                <span class="seostruct-affected-badge" x-text="p.affectedText"></span>
                            </div>
                        </div>
                        <div class="seostruct-issue-actions">
                            <button type="button" class="btn btn-sm seostruct-btn-action" 
                                    :class="p.hasAutofix ? 'btn-primary seostruct-btn-autofix' : 'btn-secondary'" 
                                    @click="solveProblem(p)">
                                <span x-show="p.hasAutofix" aria-hidden="true">✨</span>
                                <span x-text="p.hasAutofix ? '<?php echo esc_js( __( 'Solucionar ahora', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Revisar →', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="seostruct-positive-card-mini" x-show="currentAreaProblems.length === 0">
                <span class="positive-check">✓</span>
                <span><?php echo esc_html__( 'No hay problemas detectados en esta área. Todo está correctamente configurado.', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
        </div>

        <!-- 3. Métricas Relevantes del Área -->
        <div class="seostruct-detail-block" x-show="currentAreaMetrics.length > 0">
            <h3 class="seostruct-block-title"><?php echo esc_html__( 'Métricas estructurales', 'baloa-structure-auditor-seo' ); ?></h3>
            <div class="seostruct-metrics-grid">
                <template x-for="(m, idx) in currentAreaMetrics" :key="'seos-m-' + idx">
                    <div class="seostruct-metric-item" :class="'status-' + m.status">
                        <span class="metric-label" x-text="m.label"></span>
                        <div class="metric-val-row">
                            <strong class="metric-val" x-text="m.value"></strong>
                            <span class="metric-optimal" x-show="m.optimal" x-text="'Óptimo: ' + m.optimal"></span>
                        </div>
                        <span class="metric-status-badge" :class="'badge-' + m.status" x-text="m.statusLabel"></span>
                    </div>
                </template>
            </div>
        </div>

        <!-- 4. Elementos o Páginas Afectadas -->
        <div class="seostruct-detail-block" x-show="currentAreaElements.length > 0">
            <div class="seostruct-block-header-row">
                <div>
                    <h3 class="seostruct-block-title"><?php echo esc_html__( 'Elementos analizados', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p class="seostruct-block-sub" x-text="currentAreaElements.length + ' ' + (currentAreaElements.length === 1 ? '<?php echo esc_js( __( 'elemento encontrado', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'elementos encontrados en el DOM', 'baloa-structure-auditor-seo' ) ); ?>')"></p>
                </div>
                
                <!-- Buscador Discreto -->
                <div class="seostruct-element-search-wrap" x-show="currentAreaElements.length > 3">
                    <span class="search-icon" aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'search', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <input type="text" class="seostruct-element-search-input" 
                           x-model="elementSearchTerm" 
                           placeholder="<?php echo esc_attr__( 'Buscar elemento...', 'baloa-structure-auditor-seo' ); ?>" 
                           aria-label="<?php echo esc_attr__( 'Buscar elemento', 'baloa-structure-auditor-seo' ); ?>" />
                    <button type="button" class="search-clear-btn" x-show="elementSearchTerm" @click="elementSearchTerm = ''" title="<?php echo esc_attr__( 'Limpiar búsqueda', 'baloa-structure-auditor-seo' ); ?>">&times;</button>
                </div>
            </div>

            <!-- Lista Progresiva (3-5 primeros, luego expandible) -->
            <div class="seostruct-elements-list">
                <template x-for="(el, idx) in visibleAreaElements" :key="idx">
                    <div class="seostruct-element-row" :class="{ 'is-error': el.isError, 'is-warning': el.isWarning }">
                        <span class="element-tag-badge" :class="'tag-' + el.tag.toLowerCase()" x-text="el.tag"></span>
                        <div class="element-content-col">
                            <span class="element-text" x-text="el.text || '<?php echo esc_js( __( 'Sin texto visible', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            <div class="element-meta" x-show="el.meta">
                                <span class="element-meta-item" x-text="el.meta"></span>
                            </div>
                        </div>
                        <div class="element-status-col">
                            <span class="element-status-pill" :class="el.isError ? 'pill-error' : (el.isWarning ? 'pill-warning' : 'pill-ok')" x-text="el.statusText"></span>
                        </div>
                    </div>
                </template>

                <div class="seostruct-empty-filter" x-show="visibleAreaElements.length === 0 && elementSearchTerm">
                    <p><?php echo esc_html__( 'No se encontraron elementos que coincidan con la búsqueda.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Botón Ver Todos -->
            <div class="seostruct-elements-footer" x-show="filteredAreaElements.length > 5">
                <button type="button" class="btn btn-secondary seostruct-btn-expand" @click="toggleExpandElements">
                    <span x-text="toggleExpandButtonText"></span>
                    <span aria-hidden="true" x-text="expandedElements ? '▲' : '▼'"></span>
                </button>
            </div>
        </div>

        <!-- 5. Detalles Técnicos Avanzados del Área -->
        <div class="seostruct-tech-section">
            <button type="button" class="seostruct-tech-toggle-btn" @click="toggleAreaTechDetails">
                <span class="seostruct-tech-toggle-arrow" :class="{ 'is-open': showAreaTechDetails }">▶</span>
                <span class="seostruct-tech-toggle-text"><?php echo esc_html__( 'Detalles técnicos de esta área (XPath, Selectores, Diagnóstico)', 'baloa-structure-auditor-seo' ); ?></span>
            </button>

            <div class="seostruct-tech-body" x-show="showAreaTechDetails" x-cloak style="display:none;">
                <div class="seostruct-tech-fields">
                    <template x-for="(item, idx) in currentAreaTechItems" :key="'seos-tech-' + idx">
                        <div class="seostruct-tech-field-item">
                            <strong class="tech-field-label" x-text="item.label"></strong>
                            <code class="tech-field-code" x-text="item.value"></code>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div> <!-- /seostruct-detail-view -->

</div>