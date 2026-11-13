<?php
/**
 * View template for AEO (Answer Engine Optimization) module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Answerability & Evidence Engine: Claim Extraction, Primary Sourcing, and Evidence Verification.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-aeo" id="baloa-module-aeo-root" x-data="typeof baloaAEOModule === 'function' ? baloaAEOModule() : { criticalCount: 0, warningCount: 0, auditedCount: 0, contentInfo: {} }">


    <!-- Barra de Contexto: Contenido Analizado -->
    <div class="baloa-aeo-context-bar">
        <div class="baloa-aeo-context-left">
            <span class="baloa-aeo-context-label"><?php echo esc_html__( 'Contenido analizado:', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-aeo-context-badge-wrap">
                <span class="baloa-aeo-context-type" x-text="contentInfo.typeBadge">URL</span>
                <strong class="baloa-aeo-context-title" x-text="contentInfo.title || '<?php echo esc_js( __( 'Página actual', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                <span class="baloa-aeo-context-url" x-text="contentInfo.url" x-show="contentInfo.url"></span>
            </div>
        </div>
        <div class="baloa-aeo-context-right">
            <button type="button" class="baloa-aeo-btn-switch-content" @click="toggleContentSelector" aria-haspopup="dialog" :aria-expanded="showContentSelector">
                <span aria-hidden="true"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-text', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span><?php echo esc_html__( 'Cambiar contenido', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="dropdown-arrow" :class="{ 'is-open': showContentSelector }">▼</span>
            </button>

            <!-- Popover Selector de Contenido -->
            <div class="baloa-aeo-content-popover" x-show="showContentSelector" @click.outside="showContentSelector = false" x-cloak style="display:none;">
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
                    <div x-show="contentTab === 'current'" class="popover-current-view">
                        <p class="popover-desc"><?php echo esc_html__( 'Analiza la URL configurada en el panel principal.', 'baloa-structure-auditor-seo' ); ?></p>
                        <div class="popover-current-card">
                            <strong x-text="mainDashboardUrl || '<?php echo esc_js( __( 'URL principal', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                            <button type="button" class="btn btn-sm btn-primary" @click="selectCurrentUrl">
                                <?php echo esc_html__( 'Auditar esta URL', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                        </div>
                    </div>

                    <div x-show="contentTab === 'posts' || contentTab === 'pages'" class="popover-items-list">
                        <div x-show="loadingContentItems" class="popover-loading">
                            <span><?php echo esc_html__( 'Cargando contenidos...', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                        <template x-for="item in filteredContentItems" :key="item.id">
                            <div class="popover-item" @click="selectContentItem(item)">
                                <div class="popover-item-title" x-text="item.title"></div>
                                <div class="popover-item-meta" x-text="item.url"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-aeo-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-aeo-skeleton baloa-aeo-skeleton-hero"></div>
        <div class="baloa-aeo-skeleton-grid">
            <div class="baloa-aeo-skeleton baloa-aeo-skeleton-card"></div>
            <div class="baloa-aeo-skeleton baloa-aeo-skeleton-card"></div>
        </div>
    </div>

    <div class="baloa-aeo-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-aeo-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-aeo-error-content">
            <h3 class="baloa-aeo-error-title"><?php echo esc_html__( 'No pudimos analizar la citabilidad AEO', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-aeo-error-desc"><?php echo esc_html__( 'Ocurrió un inconveniente al evaluar la evidencia y estructura de respuesta.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-aeo-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-aeo-main-view" x-show="!loading && !hasError">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="07_aeo" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(580, 160)">
                    <circle cx="0" cy="0" r="110" stroke="#EFF6FF" stroke-width="2"/>
                    <circle cx="0" cy="0" r="75" stroke="#DBEAFE" stroke-width="2"/>
                    <circle cx="0" cy="0" r="40" stroke="#93C5FD" stroke-width="2"/>
                    <circle cx="0" cy="0" r="18" fill="#2563EB"/>
                    <rect x="-4" y="-8" width="8" height="12" rx="4" fill="#FFF"/>
                    <path d="M -7 -1 C -7 5, 7 5, 7 -1" stroke="#FFF" stroke-width="1.5" fill="none"/>
                    <line x1="0" y1="5" x2="0" y2="8" stroke="#FFF" stroke-width="1.5"/>
                </g>
                <g transform="translate(680, 40)">
                    <rect x="0" y="0" width="360" height="135" rx="12" fill="#FFFFFF" stroke="#2563EB" stroke-width="2" filter="drop-shadow(0 14px 30px rgba(37,99,235,0.12))"/>
                    <g transform="translate(16, 14)">
                        <rect x="0" y="0" width="115" height="24" rx="6" fill="#2563EB"/>
                        <text x="57" y="16" fill="#FFF" font-size="10" font-weight="900" text-anchor="middle">👑 POSICIÓN #0</text>
                    </g>
                    <text x="140" y="30" fill="#22C55E" font-size="10" font-weight="800">FEATURED SNIPPET EXTRAÍDO</text>
                    <text x="16" y="58" fill="#0B1220" font-size="11" font-weight="800">"El SEO semántico organiza entidades para responder directamente..."</text>
                    <rect x="16" y="70" width="320" height="6" rx="3" fill="#93C5FD"/>
                    <rect x="16" y="82" width="280" height="6" rx="3" fill="#DBEAFE"/>
                    <g transform="translate(16, 100)">
                        <rect x="0" y="0" width="150" height="20" rx="4" fill="#ECFDF5"/>
                        <text x="75" y="14" fill="#22C55E" font-size="8.5" font-weight="800" text-anchor="middle">PAA (People Also Ask) ✓</text>
                        <rect x="160" y="0" width="160" height="20" rx="4" fill="#EFF6FF"/>
                        <text x="240" y="14" fill="#2563EB" font-size="8.5" font-weight="800" text-anchor="middle">Conversational Query Match ✓</text>
                    </g>
                </g>
                <g transform="translate(680, 195)">
                    <rect x="0" y="0" width="170" height="85" rx="8" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.2"/>
                    <circle cx="16" cy="18" r="7" fill="#3B82F6"/>
                    <text x="16" y="21" fill="#FFF" font-size="8" font-weight="800" text-anchor="middle">Q</text>
                    <text x="30" y="22" fill="#0B1220" font-size="9" font-weight="700">¿Qué es AEO?</text>
                    <rect x="14" y="36" width="140" height="4" rx="2" fill="#DBEAFE"/>
                    <rect x="14" y="46" width="115" height="4" rx="2" fill="#EFF6FF"/>
                    <rect x="14" y="60" width="70" height="14" rx="3" fill="#ECFDF5"/>
                    <text x="49" y="70" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">Score: 96%</text>
                </g>
                <g transform="translate(870, 195)">
                    <rect x="0" y="0" width="170" height="85" rx="8" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.2"/>
                    <circle cx="16" cy="18" r="7" fill="#60A5FA"/>
                    <text x="16" y="21" fill="#FFF" font-size="8" font-weight="800" text-anchor="middle">Q</text>
                    <text x="30" y="22" fill="#0B1220" font-size="9" font-weight="700">¿Cómo indexar?</text>
                    <rect x="14" y="36" width="140" height="4" rx="2" fill="#DBEAFE"/>
                    <rect x="14" y="46" width="115" height="4" rx="2" fill="#EFF6FF"/>
                    <rect x="14" y="60" width="70" height="14" rx="3" fill="#ECFDF5"/>
                    <text x="49" y="70" fill="#22C55E" font-size="7.5" font-weight="800" text-anchor="middle">Score: 92%</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'OPTIMIZACIÓN PARA MOTORES DE RESPUESTA', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'AEO (Answer Engine Optimization)', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Optimización para Featured Snippets, respuestas directas en Google, consultas en lenguaje natural y PAA.', 'baloa-structure-auditor-seo' ); ?>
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
                            <div class="metric-num" x-text="auditedCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Puntos evaluados', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. PROBLEMAS PRIORITARIOS (ACTION-FIRST) -->
        <div class="baloa-aeo-section">
            <div class="baloa-aeo-section-header">
                <div>
                    <h2 class="baloa-aeo-section-title"><?php echo esc_html__( 'Puntos Críticos de Respuesta Directa', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-aeo-section-desc"><?php echo esc_html__( 'Corrige estas debilidades de citabilidad para maximizar la aparición en AI Overviews y Perplexity.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-aeo-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="p in priorityProblems" :key="p.id">
                    <div class="baloa-prob-row" :class="'sev-' + p.severity">
                        <div class="baloa-prob-main" @click="handleProblemClick(p)">
                            <div class="baloa-prob-icon-col">
                                <div class="baloa-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="admin.getSeverityIcon(p.severity, 18)"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-info-col">
                                <div class="baloa-prob-title-row">
                                    <h3 class="baloa-prob-title" x-text="p.message"></h3>
                                    <span class="baloa-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                </div>
                                <div class="baloa-prob-meta-row">
                                    <span class="baloa-prob-summary-text" x-text="p.recommendation"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-action-col" @click.stop>
                                <button type="button" class="baloa-btn-action-dominant" @click="handleProblemClick(p)">
                                    <span><?php echo esc_html__( 'Revisar en Matriz', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="baloa-aeo-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-aeo-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-aeo-positive-text">
                    <h3><?php echo esc_html__( 'Excelente respaldo y citabilidad', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'Tu contenido tiene alta chunkability y afirmaciones debidamente respaldadas por fuentes primarias.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- C. NAVEGACIÓN POR PESTAÑAS ESPECIALIZADAS -->
        <div class="baloa-aeo-tabs-bar">
            <button type="button" class="baloa-aeo-tab-btn" :class="{ 'active': activeTab === 'claims' }" @click="activeTab = 'claims'">
                <span aria-hidden="true">🎯</span>
                <span><?php echo esc_html__( 'Matriz de Afirmaciones & Evidencia', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="tab-badge" x-text="claimsList.length">0</span>
            </button>
            <button type="button" class="baloa-aeo-tab-btn" :class="{ 'active': activeTab === 'simulator' }" @click="activeTab = 'simulator'">
                <span aria-hidden="true">🔮</span>
                <span><?php echo esc_html__( 'Simulador RAG / AI Overview', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
            <button type="button" class="baloa-aeo-tab-btn" :class="{ 'active': activeTab === 'chunking' }" @click="activeTab = 'chunking'">
                <span aria-hidden="true">🧩</span>
                <span><?php echo esc_html__( 'Pirámide Invertida & Chunking', 'baloa-structure-auditor-seo' ); ?></span>
            </button>
            <button type="button" class="baloa-aeo-tab-btn" :class="{ 'active': activeTab === 'glossary' }" @click="activeTab = 'glossary'">
                <span aria-hidden="true">📖</span>
                <span><?php echo esc_html__( 'Glosario & Enlaces Temáticos', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="tab-badge" x-text="glossaryList.length">0</span>
            </button>
        </div>

        <!-- TAB 1: MATRIZ DE AFIRMACIONES & EVIDENCIA -->
        <div class="baloa-aeo-tab-pane" x-show="activeTab === 'claims'">
            <div class="baloa-matrix-toolbar">
                <div class="matrix-filter-group">
                    <button type="button" class="matrix-filter-pill" :class="{ 'active': claimFilter === 'all' }" @click="claimFilter = 'all'">
                        <?php echo esc_html__( 'Todas', 'baloa-structure-auditor-seo' ); ?> (<span x-text="claimsList.length"></span>)
                    </button>
                    <button type="button" class="matrix-filter-pill pill-unbacked" :class="{ 'active': claimFilter === 'unbacked' }" @click="claimFilter = 'unbacked'">
                        <?php echo esc_html__( 'Sin Respaldo', 'baloa-structure-auditor-seo' ); ?> (<span x-text="unbackedCount"></span>)
                    </button>
                    <button type="button" class="matrix-filter-pill pill-partial" :class="{ 'active': claimFilter === 'partial' }" @click="claimFilter = 'partial'">
                        <?php echo esc_html__( 'Fuente Sugerida', 'baloa-structure-auditor-seo' ); ?> (<span x-text="partialCount"></span>)
                    </button>
                    <button type="button" class="matrix-filter-pill pill-backed" :class="{ 'active': claimFilter === 'backed' }" @click="claimFilter = 'backed'">
                        <?php echo esc_html__( 'Respaldadas', 'baloa-structure-auditor-seo' ); ?> (<span x-text="backedCount"></span>)
                    </button>
                </div>
                <div class="matrix-search-box">
                    <input type="text" x-model="claimSearchTerm" placeholder="<?php echo esc_attr__( 'Filtrar afirmaciones por texto...', 'baloa-structure-auditor-seo' ); ?>" />
                </div>
            </div>

            <!-- Lista de Afirmaciones -->
            <div class="baloa-claims-grid">
                <template x-for="claim in filteredClaims" :key="claim.id">
                    <div class="baloa-claim-card" :class="'status-' + (claim.verification_status || 'unbacked')">
                        <div class="claim-card-header">
                            <div class="claim-type-row">
                                <span class="claim-type-badge" :class="'type-' + (claim.type || 'general')" x-text="claim.type_label || 'Afirmación Factual'"></span>
                                <span class="claim-priority-badge" :class="'prio-' + (claim.need_priority || 'media')" x-text="'Prioridad: ' + (claim.need_priority || 'Media')"></span>
                            </div>
                            <span class="claim-status-tag" :class="'tag-' + (claim.verification_status || 'unbacked')" x-text="claim.verification_label || 'Sin Fuente'"></span>
                        </div>

                        <div class="claim-phrase-box">
                            <p class="claim-phrase-text">
                                <span class="quote-mark">“</span>
                                <span x-text="claim.text"></span>
                                <span class="quote-mark">”</span>
                            </p>
                        </div>

                        <!-- Sección de Fuente Propuesta / Evidencia -->
                        <div class="claim-evidence-section" x-show="claim.sources && claim.sources.length > 0">
                            <template x-for="(src, sidx) in (claim.sources || [])" :key="'src-' + sidx + '-' + (src.source_url || sidx)">
                                <div class="evidence-box">
                                    <div class="evidence-header">
                                        <div class="evidence-source-name">
                                            <span class="source-tier-icon">🏛️</span>
                                            <strong x-text="src.source_name"></strong>
                                            <span class="source-tier-pill" x-text="src.tier_label"></span>
                                        </div>
                                        <a :href="src.source_url" target="_blank" rel="noopener noreferrer" class="evidence-external-link">
                                            <span><?php echo esc_html__( 'Visitar', 'baloa-structure-auditor-seo' ); ?></span>
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    </div>
                                    <p class="evidence-snippet-text" x-show="src.evidence_snippet">
                                        <strong><?php echo esc_html__( 'Evidencia de respaldo:', 'baloa-structure-auditor-seo' ); ?></strong>
                                        <span x-text="src.evidence_snippet"></span>
                                    </p>
                                    <div class="evidence-actions-row">
                                        <button type="button" class="btn-copy-citation" @click="copyCitation(claim, src)">
                                            <span>📋 <?php echo esc_html__( 'Copiar cita con referencia [1]', 'baloa-structure-auditor-seo' ); ?></span>
                                        </button>
                                        <button type="button" class="btn-copy-anchor" @click="copyAnchorLink(src)">
                                            <span>🔗 <?php echo esc_html__( 'Copiar HTML de enlace', 'baloa-structure-auditor-seo' ); ?></span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="claim-unbacked-notice" x-show="!claim.sources || claim.sources.length === 0">
                            <span class="notice-icon">⚠️</span>
                            <span><?php echo esc_html__( 'Afirmación factual sin fuente oficial asignada. Considera añadir una referencia documental o científica en este párrafo.', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                    </div>
                </template>

                <div class="claims-empty-state" x-show="filteredClaims.length === 0">
                    <p><?php echo esc_html__( 'No hay afirmaciones que coincidan con los filtros seleccionados.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- TAB 2: SIMULADOR DE AI OVERVIEW & PERPLEXITY -->
        <div class="baloa-aeo-tab-pane" x-show="activeTab === 'simulator'">
            <div class="baloa-simulator-card">
                <div class="simulator-card-header">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span class="sim-icon">🔮</span>
                        <div>
                            <h3 class="sim-title"><?php echo esc_html__( 'Simulador RAG: AI Overview & Perplexity', 'baloa-structure-auditor-seo' ); ?></h3>
                            <p class="sim-desc"><?php echo esc_html__( 'Previsualiza cómo los motores generativos sintetizan y citan tu post al responder consultas.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <span class="sim-badge">Inferencia RAG 2026</span>
                </div>

                <div class="simulator-card-body">
                    <div class="sim-chat-box">
                        <div class="sim-chat-sparkle">✨ <?php echo esc_html__( 'Resumen generado por IA:', 'baloa-structure-auditor-seo' ); ?></div>
                        <div class="sim-generated-text" x-text="simulatedAiAnswer"></div>

                        <div class="sim-citations-footer">
                            <span class="sim-citations-label"><?php echo esc_html__( 'Fuentes primarias citadas por la IA:', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="sim-pills-wrap">
                                <div class="sim-pill pill-site">
                                    <span class="num">1</span>
                                    <span x-text="currentDomain">tudominio.com</span>
                                </div>
                                <template x-for="(src, idx) in primarySourcesList.slice(0, 3)" :key="'psrc-' + idx">
                                    <div class="sim-pill pill-authority">
                                        <span class="num" x-text="idx + 2">2</span>
                                        <span x-text="src.source_name">Fuente Oficial</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: CHUNKING & PIRÁMIDE INVERTIDA -->
        <div class="baloa-aeo-tab-pane" x-show="activeTab === 'chunking'">
            <div class="baloa-chunking-card">
                <div class="chunking-header">
                    <div>
                        <h3 class="chunking-title">🧩 <?php echo esc_html__( 'Auditoría de Subencabezados y Pirámide Invertida', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="chunking-desc"><?php echo esc_html__( 'Cada sección temática debe comenzar con un párrafo autónomo de entre 35 y 95 palabras que responda la duda antes de profundizar.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                    <span class="chunking-score-badge" x-text="'Chunkability: ' + chunkabilityRatio + '%'"></span>
                </div>

                <div class="chunking-info-bar">
                    <span><?php echo esc_html__( 'Subencabezados analizados:', 'baloa-structure-auditor-seo' ); ?> <strong x-text="totalHeadings">0</strong></span>
                    <span><?php echo esc_html__( 'Bien estructurados:', 'baloa-structure-auditor-seo' ); ?> <strong x-text="wellChunkedHeadings">0</strong></span>
                </div>
            </div>
        </div>

        <!-- TAB 4: GLOSARIO INTERNO & ENLACES TEMÁTICOS -->
        <div class="baloa-aeo-tab-pane" x-show="activeTab === 'glossary'">
            <div class="baloa-glossary-card">
                <div class="glossary-card-header">
                    <div>
                        <h3 class="glossary-card-title">📖 <?php echo esc_html__( 'Oportunidades de Enlazado a Glosario', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p class="glossary-card-desc"><?php echo esc_html__( 'Vincular términos técnicos a páginas de definición interna consolida la Autoridad Temática (Topic Authority).', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="glossary-items-list">
                    <template x-for="(item, idx) in (glossaryList || [])" :key="'gloss-' + idx + '-' + (item.term || idx)">
                        <div class="glossary-item-row">
                            <div class="glossary-item-info">
                                <strong x-text="item.term"></strong>
                                <p x-text="item.phrase"></p>
                            </div>
                            <div class="glossary-item-actions">
                                <a :href="item.target_url" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary">
                                    <span><?php echo esc_html__( 'Ver Definición', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span aria-hidden="true">↗</span>
                                </a>
                            </div>
                        </div>
                    </template>

                    <div class="glossary-empty" x-show="glossaryList.length === 0">
                        <p><?php echo esc_html__( 'No se detectaron términos específicos con páginas de glosario local registradas.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- D. ACORDEÓN TÉCNICO -->
        <div class="baloa-aeo-tech-accordion">
            <button type="button" class="tech-accordion-trigger" @click="showTechDetails = !showTechDetails">
                <span>🔧 <?php echo esc_html__( 'Detalles Técnicos y Diagnóstico DOM', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="accordion-arrow" :class="{ 'is-open': showTechDetails }">▼</span>
            </button>
            <div class="tech-accordion-content" x-show="showTechDetails" x-cloak style="display:none;">
                <div class="tech-grid">
                    <div class="tech-card">
                        <h4><?php echo esc_html__( 'Esquema Speakable y FAQ', 'baloa-structure-auditor-seo' ); ?></h4>
                        <p x-text="hasSpeakable ? '✓ SpeakableSpecification presente' : '✕ Sin marcado Speakable'"></p>
                        <p x-text="qaCount > 0 ? ('✓ ' + qaCount + ' pares Q&A detectados') : '✕ Sin pares Q&A contiguos'"></p>
                    </div>
                    <div class="tech-card">
                        <h4><?php echo esc_html__( 'Tablas Factuales', 'baloa-structure-auditor-seo' ); ?></h4>
                        <p x-text="factTablesCount > 0 ? ('✓ ' + factTablesCount + ' tabla(s) HTML encontrada(s)') : '✕ Sin tablas comparativas'"></p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Toast Notification -->
    <div id="baloa-aeo-toast" class="baloa-aeo-toast" x-show="toastMessage" x-text="toastMessage" x-cloak style="display:none;"></div>
</div>
