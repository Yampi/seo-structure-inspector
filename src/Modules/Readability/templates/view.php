<?php
/**
 * View template for Readability module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Diagnostic, educational, and assisted improvement analyzer.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-readability" id="baloa-module-readability-root" x-data="typeof baloaReadabilityModule === 'function' ? baloaReadabilityModule() : { criticalCount: 0, warningCount: 0, correctPercentText: '100%', contentInfo: {} }">


    <!-- Barra de Contexto: Contenido Analizado -->
    <div class="readability-context-bar">
        <div class="readability-context-left">
            <span class="readability-context-label"><?php echo esc_html__( 'Contenido analizado:', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="readability-context-badge-wrap">
                <span class="readability-context-type" x-text="contentInfo.typeBadge">URL</span>
                <strong class="readability-context-title" x-text="contentInfo.title || '<?php echo esc_js( __( 'Página actual', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                <span class="readability-context-url" x-text="contentInfo.url" x-show="contentInfo.url"></span>
            </div>
        </div>
        <div class="readability-context-right">
            <button type="button" class="readability-btn-switch-content" @click="toggleContentSelector" aria-haspopup="dialog" :aria-expanded="showContentSelector">
                <span aria-hidden="true"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-text', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span><?php echo esc_html__( 'Cambiar contenido', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="dropdown-arrow" :class="{ 'is-open': showContentSelector }">▼</span>
            </button>

            <!-- Dropdown / Popover Selector de Contenido -->
            <div class="readability-content-popover" x-show="showContentSelector" @click.outside="showContentSelector = false" x-cloak style="display:none;">
                <div class="popover-header">
                    <h4 class="popover-title"><?php echo esc_html__( 'Seleccionar contenido a auditar', 'baloa-structure-auditor-seo' ); ?></h4>
                    <button type="button" class="popover-close-btn" @click="showContentSelector = false" aria-label="<?php echo esc_attr__( 'Cerrar', 'baloa-structure-auditor-seo' ); ?>">&times;</button>
                </div>

                <div class="popover-tabs">
                    <button type="button" class="popover-tab" :class="{ 'active': contentTab === 'current' }" @click="contentTab = 'current'">
                        <?php echo esc_html__( 'URL Actual', 'baloa-structure-auditor-seo' ); ?>
                    </button>
                    <button type="button" class="popover-tab" :class="{ 'active': contentTab === 'posts' }" @click="fetchContentItems('posts')">
                        <?php echo esc_html__( 'Entradas', 'baloa-structure-auditor-seo' ); ?>
                    </button>
                    <button type="button" class="popover-tab" :class="{ 'active': contentTab === 'pages' }" @click="fetchContentItems('pages')">
                        <?php echo esc_html__( 'Páginas', 'baloa-structure-auditor-seo' ); ?>
                    </button>
                </div>

                <div class="popover-search" x-show="contentTab !== 'current'">
                    <input type="text" x-model="contentSearchTerm" placeholder="<?php echo esc_attr__( 'Buscar por título...', 'baloa-structure-auditor-seo' ); ?>" />
                </div>

                <div class="popover-body">
                    <!-- Tab URL Actual -->
                    <div x-show="contentTab === 'current'" class="popover-current-view">
                        <p class="popover-desc"><?php echo esc_html__( 'Analiza la URL configurada en el panel principal.', 'baloa-structure-auditor-seo' ); ?></p>
                        <div class="popover-current-card">
                            <strong x-text="mainDashboardUrl || '<?php echo esc_js( __( 'URL principal', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                            <button type="button" class="btn btn-sm btn-primary" @click="selectCurrentUrl">
                                <?php echo esc_html__( 'Auditar esta URL', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Lista de Posts / Páginas -->
                    <div x-show="contentTab === 'posts' || contentTab === 'pages'" class="popover-items-list">
                        <div x-show="loadingContentItems" class="popover-loading">
                            <span><?php echo esc_html__( 'Cargando contenidos...', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                        <template x-for="item in filteredContentItems" :key="item.id">
                            <div class="popover-item-row" @click="selectContentItem(item)">
                                <div class="popover-item-info">
                                    <strong class="popover-item-title" x-text="item.title"></strong>
                                    <span class="popover-item-meta" x-text="item.date + ' • ' + item.url"></span>
                                </div>
                                <span class="popover-item-action"><?php echo esc_html__( 'Analizar →', 'baloa-structure-auditor-seo' ); ?></span>
                            </div>
                        </template>
                        <div x-show="!loadingContentItems && filteredContentItems.length === 0" class="popover-empty">
                            <span><?php echo esc_html__( 'No se encontraron elementos disponibles.', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="readability-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="readability-skeleton readability-skeleton-hero"></div>
        <div class="readability-skeleton-grid">
            <div class="readability-skeleton readability-skeleton-card"></div>
            <div class="readability-skeleton readability-skeleton-card"></div>
            <div class="readability-skeleton readability-skeleton-card"></div>
            <div class="readability-skeleton readability-skeleton-card"></div>
        </div>
        <div class="readability-skeleton readability-skeleton-improver"></div>
    </div>

    <!-- Error State -->
    <div class="readability-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="readability-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="readability-error-content">
            <h3 class="readability-error-title"><?php echo esc_html__( 'No pudimos analizar la legibilidad', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="readability-error-desc"><?php echo esc_html__( 'No se encontró contenido de texto suficiente en la página para calcular las métricas de legibilidad.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="readability-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar análisis', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="readability-error-tech" x-show="showErrorDetails" x-cloak>
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DASHBOARD DEL MÓDULO)
         ═══════════════════════════════════════════════════ -->
    <div class="readability-main-view" x-show="!loading && !hasError && !activeArea">

        <!-- A. HERO DE ESTADO PRINCIPAL -->
        <section class="bsa-hero" data-module="06_readability" aria-label="<?php echo esc_attr__( 'Resumen del módulo de legibilidad', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(520, 60)">
                    <line x1="0" y1="70" x2="520" y2="70" stroke="#E2E8F0" stroke-width="1.5" stroke-dasharray="4,4"/>
                    <path d="M 0 70 Q 35 15 70 70 T 140 70 T 210 25 T 280 70 T 350 115 T 420 70 T 490 35" stroke="#BFDBFE" stroke-width="2.5" fill="none"/>
                    <path d="M 0 70 Q 45 125 90 70 T 180 30 T 270 70 T 360 20 T 450 70 T 520 100" stroke="#2563EB" stroke-width="3.5" fill="none"/>
                </g>
                <g transform="translate(600, 160)">
                    <rect x="0" y="0" width="440" height="110" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 8px 20px rgba(0,0,0,0.04))"/>
                    <text x="24" y="28" fill="#0B1220" font-size="12" font-weight="900">ESCALA FLESCH-KINCAID</text>
                    <text x="310" y="28" fill="#22C55E" font-size="12" font-weight="900">72.4 (NIVEL FÁCIL)</text>
                    <g transform="translate(24, 42)">
                        <rect x="0" y="0" width="95" height="14" rx="4" fill="#EF4444" opacity="0.8"/>
                        <rect x="100" y="0" width="95" height="14" rx="4" fill="#F59E0B" opacity="0.8"/>
                        <rect x="200" y="0" width="95" height="14" rx="4" fill="#22C55E"/>
                        <rect x="300" y="0" width="90" height="14" rx="4" fill="#3B82F6" opacity="0.8"/>
                        <polygon points="270,22 264,32 276,32" fill="#2563EB"/>
                        <circle cx="270" cy="7" r="5" fill="#FFFFFF" stroke="#2563EB" stroke-width="2.5"/>
                    </g>
                    <text x="24" y="92" fill="#64748B" font-size="10" font-weight="600">Palabras/Frase: <tspan fill="#0B1220" font-weight="800">14.2 (Óptimo)</tspan></text>
                    <text x="180" y="92" fill="#64748B" font-size="10" font-weight="600">Voz Activa: <tspan fill="#22C55E" font-weight="800">88%</tspan></text>
                    <text x="300" y="92" fill="#64748B" font-size="10" font-weight="600">Párrafos Largos: <tspan fill="#22C55E" font-weight="800">0</tspan></text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'EXPERIENCIA DE LECTURA', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Legibilidad y Análisis de Contenido', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Índice Flesch-Kincaid, longitud de oraciones, densidad de párrafos, escaneabilidad y voz activa.', 'baloa-structure-auditor-seo' ); ?>
                    </p>
                    
                    <div class="bsa-hero__score">
                        <span class="bsa-hero__score-value" x-text="scoreText">—</span>
                        <span class="bsa-hero__score-total">/100</span>
                        <span class="bsa-hero__status" :class="tierClass" x-text="tierLabel"><?php echo esc_html__( 'Buen estado', 'baloa-structure-auditor-seo' ); ?></span>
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
                            <div class="metric-num" x-text="correctPercentText || '100%'">100%</div>
                            <div class="metric-label"><?php echo esc_html__( 'Fluidez y reglas', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <!-- B. ENLACE CONTEXTUAL AL AUDITOR CENTRAL DE PROBLEMAS -->
        <div class="readability-problems-strip" x-show="priorityProblems.length > 0" style="display:flex; justify-content:space-between; align-items:center; background: var(--bg-card); border: 1px solid var(--border); border-left: 3px solid var(--red); border-radius: var(--radius-sm); padding: 10px 16px; margin-top: 16px; margin-bottom: 20px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="color:var(--red); font-weight:700;">⚠</span>
                <span style="font-size:13px; color:var(--text-secondary);">
                    <?php echo esc_html__( 'Se detectaron factores que dificultan la comprensión del contenido.', 'baloa-structure-auditor-seo' ); ?>
                    <strong style="color:var(--text-primary);" x-text="totalProblemsCount + ' <?php echo esc_js( __( 'problemas detectados', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                </span>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" @click="goToProblems" style="font-size:12px;">
                <span><?php echo esc_html__( 'Resolver en Auditoría Central →', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
        </div>

        <!-- C. ÁREAS DE ANÁLISIS (GRID CENTRAL) -->
        <div class="readability-section">
            <div class="readability-section-header">
                <div>
                    <h2 class="readability-section-title"><?php echo esc_html__( 'Áreas de legibilidad y estilo', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="readability-section-desc"><?php echo esc_html__( 'Diagnóstico desglosado por complejidad cognitiva, ritmo de oraciones, tono y fluidez.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="readability-areas-grid">
                <template x-for="area in areas" :key="area.id">
                    <div class="readability-area-card" :class="'status-' + area.statusKey" @click="openArea(area.id)">
                        <div class="readability-area-top">
                            <div class="readability-area-icon-wrap" :class="'icon-' + area.statusKey">
                                <span class="readability-area-icon" x-html="area.iconSvg"></span>
                            </div>
                            <div class="readability-area-header-info">
                                <div class="readability-area-name-row">
                                    <h3 class="readability-area-name" x-text="area.name"></h3>
                                    <span class="readability-area-badge" :class="'badge-' + area.statusKey" x-text="area.statusLabel"></span>
                                </div>
                                <div class="readability-area-meta-row">
                                    <span class="readability-area-score-val" x-text="area.metricValue || '—'"></span>
                                    <span class="readability-area-dot">&bull;</span>
                                    <span class="readability-area-problems-count" :class="{ 'has-issues': area.problemCount > 0 }" x-text="area.problemCountText"></span>
                                </div>
                            </div>
                            <div class="readability-area-chevron" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        </div>
                        <div class="readability-area-bottom">
                            <p class="readability-area-desc" x-text="area.desc"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- D. OWL AI READABILITY IMPROVER: MEJORAR UN FRAGMENTO -->
        <div class="readability-section readability-improver-section">
            <div class="readability-section-header">
                <div>
                    <div class="readability-improver-title-row">
                        <span class="readability-improver-sparkle">✨</span>
                        <h2 class="readability-section-title"><?php echo esc_html__( 'Mejorar un fragmento', 'baloa-structure-auditor-seo' ); ?></h2>
                        <span class="readability-ai-badge">Owl AI Improver</span>
                    </div>
                    <p class="readability-section-desc"><?php echo esc_html__( 'Pega un párrafo difícil de leer o selecciona una muestra detectada para obtener una versión más clara y directa.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="readability-improver-card">
                <!-- Chips de Muestras Rápidas Detectadas -->
                <div class="readability-sample-chips-wrap" x-show="detectedSampleSnippets.length > 0">
                    <span class="sample-chips-label"><?php echo esc_html__( 'Muestras detectadas en tu texto:', 'baloa-structure-auditor-seo' ); ?></span>
                    <div class="sample-chips-list">
                        <template x-for="(sample, idx) in detectedSampleSnippets" :key="idx">
                            <button type="button" class="sample-chip-btn" @click="loadSampleSnippet(sample.text)" :title="sample.reason">
                                <span class="chip-tag" x-text="sample.type"></span>
                                <span class="chip-text" x-text="sample.preview"></span>
                                <span class="chip-action"><?php echo esc_html__( 'Cargar ↵', 'baloa-structure-auditor-seo' ); ?></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Input Box -->
                <div class="readability-input-box-wrap">
                    <label for="readability-improver-textarea" class="readability-input-label">
                        <?php echo esc_html__( 'Pega aquí el fragmento a optimizar:', 'baloa-structure-auditor-seo' ); ?>
                    </label>
                    <textarea id="readability-improver-textarea" 
                              class="readability-improver-textarea" 
                              x-model="improverInputText" 
                              rows="3" 
                              placeholder="<?php echo esc_attr__( 'Ejemplo: El presente artículo fue elaborado minuciosamente por nuestro equipo con la intención de poder facilitar una optimización...', 'baloa-structure-auditor-seo' ); ?>"></textarea>
                    
                    <div class="readability-improver-bar">
                        <div class="improver-stats-col">
                            <span class="improver-word-count" x-text="improverWordCount + ' ' + (improverWordCount === 1 ? '<?php echo esc_js( __( 'palabra', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'palabras', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                            <span class="improver-char-count" x-text="'(' + improverCharCount + ' caracteres)'"></span>
                        </div>
                        <div class="improver-actions-col">
                            <button type="button" class="btn btn-secondary btn-sm" @click="clearImprover" x-show="improverInputText" :disabled="improverState === 'loading'">
                                <?php echo esc_html__( 'Limpiar', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                            <button type="button" class="btn btn-primary readability-btn-optimize" @click="optimizeSnippet" :disabled="!improverInputText.trim() || improverState === 'loading'">
                                <span x-show="improverState === 'loading'" class="is-spinning">⏳</span>
                                <span x-show="improverState !== 'loading'">✨</span>
                                <span x-text="improverState === 'loading' ? '<?php echo esc_js( __( 'Procesando sugerencia...', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Optimizar con IA', 'baloa-structure-auditor-seo' ) ); ?>'"><?php echo esc_html__( 'Optimizar con IA', 'baloa-structure-auditor-seo' ); ?></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Estados del Improver -->
                <!-- 1. Idle -->
                <div class="readability-improver-state-idle" x-show="improverState === 'idle' && !improverInputText" x-cloak>
                    <span class="idle-icon">💡</span>
                    <p><?php echo esc_html__( 'Pega cualquier párrafo o fragmento denso arriba para generar una versión más fluida, activa y fácil de procesar.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>

                <!-- 2. Loading -->
                <div class="readability-improver-state-loading" x-show="improverState === 'loading'" x-cloak>
                    <div class="improver-loader-spinner"></div>
                    <p class="improver-loading-title"><?php echo esc_html__( 'Analizando y reestructurando fragmento...', 'baloa-structure-auditor-seo' ); ?></p>
                    <span class="improver-loading-sub"><?php echo esc_html__( 'Aplicando voz activa, simplificación sintáctica y reducción de fricción lectora.', 'baloa-structure-auditor-seo' ); ?></span>
                </div>

                <!-- 3. Error -->
                <div class="readability-improver-state-error" x-show="improverState === 'error'" x-cloak>
                    <div class="error-icon">⚠️</div>
                    <div class="error-msg-box">
                        <strong><?php echo esc_html__( 'No pudimos generar una sugerencia', 'baloa-structure-auditor-seo' ); ?></strong>
                        <p x-text="improverErrorMessage || '<?php echo esc_js( __( 'Ocurrió un error al procesar el fragmento. Por favor, intenta de nuevo.', 'baloa-structure-auditor-seo' ) ); ?>'"></p>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" @click="optimizeSnippet">
                        <?php echo esc_html__( 'Intentar nuevamente', 'baloa-structure-auditor-seo' ); ?>
                    </button>
                </div>

                <!-- 4. Success: Comparación ANTES vs DESPUÉS -->
                <div class="readability-improver-state-success" x-show="improverState === 'success'" x-cloak>
                    <div class="readability-diff-grid">
                        <!-- Columna Original -->
                        <div class="readability-diff-col col-original">
                            <div class="diff-col-header">
                                <span class="diff-tag original-tag"><?php echo esc_html__( 'ORIGINAL', 'baloa-structure-auditor-seo' ); ?></span>
                                <span class="diff-meta" x-text="improverResult.originalStats"></span>
                            </div>
                            <div class="diff-col-body">
                                <p class="diff-text original-text" x-text="improverResult.originalText"></p>
                            </div>
                        </div>

                        <!-- Columna Propuesta Optimizada -->
                        <div class="readability-diff-col col-proposal">
                            <div class="diff-col-header">
                                <span class="diff-tag proposal-tag"><?php echo esc_html__( 'PROPUESTA OPTIMIZADA', 'baloa-structure-auditor-seo' ); ?></span>
                                <span class="diff-meta" x-text="improverResult.proposalStats"></span>
                            </div>
                            <div class="diff-col-body">
                                <div class="diff-text proposal-text" x-html="improverResult.proposalHtml"></div>
                            </div>
                            <div class="diff-col-footer">
                                <button type="button" class="btn btn-sm btn-primary readability-btn-copy-proposal" @click="copyProposal">
                                    <span aria-hidden="true" x-text="copiedProposal ? '✓' : '📋'">📋</span>
                                    <span x-text="copiedProposal ? '<?php echo esc_js( __( '¡Copiado!', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Copiar propuesta', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                </button>
                                <span class="diff-tip-note"><?php echo esc_html__( 'Puedes pegarlo en el editor de WordPress para reemplazar el fragmento.', 'baloa-structure-auditor-seo' ); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- E. DETALLES TÉCNICOS GLOBALES (PROGRESSIVE DISCLOSURE) -->
        <div class="readability-tech-section">
            <button type="button" class="readability-tech-toggle-btn" @click="toggleGlobalTechDetails" :aria-expanded="showGlobalTechDetails">
                <span class="readability-tech-toggle-arrow" :class="{ 'is-open': showGlobalTechDetails }">▶</span>
                <span class="readability-tech-toggle-text"><?php echo esc_html__( 'Detalles técnicos del análisis y métricas del motor', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="readability-tech-tag"><?php echo esc_html__( 'Para redactores y desarrolladores', 'baloa-structure-auditor-seo' ); ?></span>
            </button>

            <div class="readability-tech-body" x-show="showGlobalTechDetails" x-cloak style="display:none;">
                <div class="readability-tech-grid">
                    <!-- Estadísticas de Conteo -->
                    <div class="readability-tech-card">
                        <h4 class="readability-tech-card-title"><?php echo esc_html__( 'Métricas Lingüísticas Base', 'baloa-structure-auditor-seo' ); ?></h4>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Palabras totales:', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong class="param-val" x-text="rawWordCount">0</strong>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Oraciones totales:', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong class="param-val" x-text="rawSentenceCount">0</strong>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Párrafos analizados:', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong class="param-val" x-text="rawParagraphCount">0</strong>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Longitud media de frase (ASL):', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong class="param-val" x-text="rawAsl + ' palabras/oración'"></strong>
                        </div>
                    </div>

                    <!-- Fórmulas y Algoritmos -->
                    <div class="readability-tech-card">
                        <h4 class="readability-tech-card-title"><?php echo esc_html__( 'Índices y Fórmulas Aplicadas', 'baloa-structure-auditor-seo' ); ?></h4>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Fórmula Fernández-Huerta (ES):', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-code">206.84 - (60.1×ASW) - (1.02×ASL)</code>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Índice Gunning Fog (PRO):', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-code" x-text="rawGunningFog">N/A (Activo en PRO)</code>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Estructuración RAG / Chunks (PRO):', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong class="param-val" x-text="rawChunksTotal">0</strong>
                        </div>
                        <div class="readability-tech-row">
                            <span class="param-label"><?php echo esc_html__( 'Módulo analizador:', 'baloa-structure-auditor-seo' ); ?></span>
                            <code class="param-code">ReadabilityAnalyzer (v0.3.0)</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div> <!-- /readability-main-view -->

    <!-- ═══════════════════════════════════════════════════
         4. DETALLE DE UN ÁREA (PROGRESSIVE DISCLOSURE CONTEXTUAL)
         ═══════════════════════════════════════════════════ -->
    <div class="readability-detail-view" x-show="!loading && !hasError && activeArea" x-cloak style="display:none;">

        <!-- Barra de Navegación Contextual -->
        <div class="readability-detail-nav">
            <button type="button" class="readability-btn-back" @click="closeArea">
                <span class="back-arrow" aria-hidden="true">←</span>
                <span><?php echo esc_html__( 'Volver al resumen de Legibilidad', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
        </div>

        <!-- Encabezado del Detalle de Área -->
        <div class="readability-detail-header" :class="'status-' + currentArea?.statusKey">
            <div class="readability-detail-header-left">
                <div class="readability-detail-icon-wrap" :class="'icon-' + currentArea?.statusKey">
                    <span x-html="currentArea?.iconSvg"></span>
                </div>
                <div class="readability-detail-title-info">
                    <div class="readability-detail-title-row">
                        <h2 class="readability-detail-title" x-text="currentArea?.name"></h2>
                        <span class="readability-area-badge" :class="'badge-' + currentArea?.statusKey" x-text="currentArea?.statusLabel"></span>
                    </div>
                    <p class="readability-detail-subtitle" x-text="currentArea?.desc"></p>
                </div>
            </div>
            <div class="readability-detail-header-right">
                <div class="readability-detail-score-box">
                    <span class="score-val" x-text="currentArea?.metricValue || '—'">—</span>
                    <span class="score-sub" x-text="currentArea?.metricSub || ''"></span>
                </div>
            </div>
        </div>

        <!-- 1. Estado y Diagnóstico del Área -->
        <div class="readability-detail-block">
            <h3 class="readability-block-title"><?php echo esc_html__( 'Diagnóstico del área', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="readability-block-desc" x-text="currentArea?.explanation"></p>
        </div>

        <!-- 2. Problemas Detectados en el Área -->
        <div class="readability-detail-block">
            <div class="readability-block-header-row">
                <h3 class="readability-block-title"><?php echo esc_html__( 'Problemas detectados', 'baloa-structure-auditor-seo' ); ?></h3>
                <span class="readability-badge-count" :class="{ 'is-zero': currentAreaProblems.length === 0 }" x-text="currentAreaProblems.length + ' ' + (currentAreaProblems.length === 1 ? '<?php echo esc_js( __( 'problema', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'problemas', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
            </div>

            <div class="readability-issues-list" x-show="currentAreaProblems.length > 0">
                <template x-for="p in currentAreaProblems" :key="p.id">
                    <div class="readability-issue-card" :class="'sev-' + p.severity">
                        <div class="readability-issue-icon" :class="'sev-' + p.severity" aria-hidden="true">
                            <span x-html="p.severity === 'critical' || p.severity === 'error' ? iconAlertCircle : iconAlertTriangle"></span>
                        </div>
                        <div class="readability-issue-content">
                            <div class="readability-issue-top">
                                <h4 class="readability-issue-title" x-text="p.title || p.message || p.id"></h4>
                                <span class="readability-issue-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                            </div>
                            <p class="readability-issue-desc" x-text="p.recommendation || p.message || ''"></p>
                            <div class="readability-issue-meta" x-show="p.affectedText">
                                <span class="readability-affected-badge" x-text="p.affectedText"></span>
                            </div>
                        </div>
                        <div class="readability-issue-actions">
                            <button type="button" class="btn btn-sm readability-btn-action" 
                                    :class="p.hasAutofix ? 'btn-primary readability-btn-autofix' : 'btn-secondary'" 
                                    @click="solveProblem(p)">
                                <span x-show="p.hasAutofix" aria-hidden="true">✨</span>
                                <span x-text="p.hasAutofix ? '<?php echo esc_js( __( 'Solucionar ahora', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Revisar →', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="readability-positive-card-mini" x-show="currentAreaProblems.length === 0">
                <span class="positive-check">✓</span>
                <span><?php echo esc_html__( 'No se detectaron problemas en esta área. El contenido cumple con las recomendaciones de fluidez.', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
        </div>

        <!-- 3. Muestras y Fragmentos Reales Detectados -->
        <div class="readability-detail-block" x-show="currentAreaSamples.length > 0">
            <div class="readability-block-header-row">
                <div>
                    <h3 class="readability-block-title"><?php echo esc_html__( 'Muestras detectadas en tu texto', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p class="readability-block-sub"><?php echo esc_html__( 'Fragmentos específicos extraídos de tu contenido que requieren simplificación.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="readability-samples-list">
                <template x-for="(sample, idx) in currentAreaSamples" :key="idx">
                    <div class="readability-sample-card">
                        <div class="sample-card-header">
                            <span class="sample-type-badge" x-text="sample.tag"></span>
                            <span class="sample-reason" x-text="sample.reason"></span>
                        </div>
                        <div class="sample-card-body">
                            <blockquote class="sample-quote" x-text="'«' + sample.text + '»'"></blockquote>
                        </div>
                        <div class="sample-card-footer">
                            <button type="button" class="btn btn-sm btn-secondary readability-btn-use-sample" @click="loadSampleIntoImprover(sample.text)">
                                <span>✨ <?php echo esc_html__( 'Mejorar este fragmento con IA →', 'baloa-structure-auditor-seo' ); ?></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- 4. Métricas Clave del Área -->
        <div class="readability-detail-block" x-show="currentAreaMetrics.length > 0">
            <h3 class="readability-block-title"><?php echo esc_html__( 'Indicadores del área', 'baloa-structure-auditor-seo' ); ?></h3>
            <div class="readability-metrics-grid">
                <template x-for="(m, idx) in currentAreaMetrics" :key="'cam-' + idx">
                    <div class="readability-metric-item" :class="'status-' + m.status">
                        <span class="metric-label" x-text="m.label"></span>
                        <div class="metric-val-row">
                            <strong class="metric-val" x-text="m.value"></strong>
                            <span class="metric-optimal" x-show="m.optimal" x-text="'Recomendado: ' + m.optimal"></span>
                        </div>
                        <span class="metric-status-badge" :class="'badge-' + m.status" x-text="m.statusLabel"></span>
                    </div>
                </template>
            </div>
        </div>

        <!-- 5. Detalles Técnicos Avanzados del Área -->
        <div class="readability-tech-section">
            <button type="button" class="readability-tech-toggle-btn" @click="toggleAreaTechDetails" :aria-expanded="showAreaTechDetails">
                <span class="readability-tech-toggle-arrow" :class="{ 'is-open': showAreaTechDetails }">▶</span>
                <span class="readability-tech-toggle-text"><?php echo esc_html__( 'Detalles técnicos de esta área (Cálculos y Parámetros)', 'baloa-structure-auditor-seo' ); ?></span>
            </button>

            <div class="readability-tech-body" x-show="showAreaTechDetails" x-cloak style="display:none;">
                <div class="readability-tech-fields">
                    <template x-for="(item, idx) in currentAreaTechItems" :key="'catech-' + idx">
                        <div class="readability-tech-field-item">
                            <strong class="tech-field-label" x-text="item.label"></strong>
                            <code class="tech-field-code" x-text="item.value"></code>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div> <!-- /readability-detail-view -->

</div>
