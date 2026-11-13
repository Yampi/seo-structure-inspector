<?php
/**
 * View template for Schema module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Integrates both Inspector (Diagnostics, Types, Entity Graph, AEO) and Builder (Visual JSON-LD Editor & Persistence).
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-schema" id="baloa-module-schema-root" x-data="typeof baloaSchemaModule === 'function' ? baloaSchemaModule() : { criticalCount: 0, warningCount: 0, typesCount: 0 }">

    <!-- ═══════════════════════════════════════════════════
         1. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-schema-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-schema-skeleton baloa-schema-skeleton-hero"></div>
        <div class="baloa-schema-skeleton baloa-schema-skeleton-row"></div>
        <div class="baloa-schema-skeleton baloa-schema-skeleton-grid"></div>
    </div>

    <!-- Error State -->
    <div class="baloa-schema-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-schema-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-schema-error-content">
            <h3 class="baloa-schema-error-title"><?php echo esc_html__( 'No pudimos analizar el marcado Schema', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-schema-error-desc"><?php echo esc_html__( 'No pudimos procesar o validar los datos estructurados JSON-LD de esta URL.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-schema-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="baloa-schema-error-tech" x-show="showErrorDetails" x-cloak style="margin-top:12px;">
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         2. MODO INSPECTOR (VISTA DE DIAGNÓSTICO)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-schema-inspector-view" x-show="!loading && !hasError && mode === 'inspector'" style="display:flex; flex-direction:column; gap:24px;">

        <!-- A. EMPTY STATE (SI NO SE DETECTA SCHEMA) -->
        <div class="baloa-schema-empty-card" x-show="!hasSchema">
            <div class="baloa-schema-empty-icon-wrap" aria-hidden="true">
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'link', [ 'size' => 28 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <h2 class="baloa-schema-empty-title"><?php echo esc_html__( 'No se encontró Schema detectable', 'baloa-structure-auditor-seo' ); ?></h2>
            <p class="baloa-schema-empty-desc">
                <?php echo esc_html__( 'Esta página no contiene datos estructurados JSON-LD ni Microdata. Los esquemas semánticos ayudan a los buscadores y motores de IA a identificar de forma unívoca tu contenido, autoría y negocio.', 'baloa-structure-auditor-seo' ); ?>
            </p>
            <div class="baloa-schema-empty-action">
                <button type="button" class="btn btn-primary" @click="openBuilder">
                    <span aria-hidden="true">✨</span>
                    <span><?php echo esc_html__( 'Construir Schema con el Asistente', 'baloa-structure-auditor-seo' ); ?></span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </div>

        <!-- B. VISTA DE DATOS CUANDO SCHEMA ESTÁ PRESENTE -->
        <div x-show="hasSchema" style="display:flex; flex-direction:column; gap:24px;">

            <!-- 1. HERO DE ESTADO GENERAL -->
            <section class="bsa-hero" data-module="05_schema" aria-label="<?php echo esc_attr__( 'Resumen del módulo Schema', 'baloa-structure-auditor-seo' ); ?>">
                <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                    <g stroke="#DBEAFE" stroke-width="1.2" stroke-dasharray="5,5">
                        <line x1="680" y1="70" x2="840" y2="50"/>
                        <line x1="680" y1="70" x2="630" y2="180"/>
                        <line x1="680" y1="70" x2="800" y2="160"/>
                        <line x1="840" y1="50" x2="990" y2="80"/>
                        <line x1="800" y1="160" x2="940" y2="180"/>
                        <line x1="800" y1="160" x2="780" y2="260"/>
                        <line x1="630" y1="180" x2="780" y2="260"/>
                    </g>
                    <g transform="translate(625, 45)">
                        <rect x="0" y="0" width="115" height="42" rx="8" fill="#2563EB" filter="drop-shadow(0 6px 14px rgba(37,99,235,0.3))"/>
                        <text x="57" y="20" fill="#FFF" font-size="11" font-weight="900" text-anchor="middle">@type: Article</text>
                        <text x="57" y="32" fill="#BFDBFE" font-size="8" font-weight="700" text-anchor="middle">schema.org/Article</text>
                    </g>
                    <g transform="translate(810, 30)">
                        <rect x="0" y="0" width="125" height="38" rx="8" fill="#3B82F6" filter="drop-shadow(0 4px 10px rgba(59,130,246,0.25))"/>
                        <text x="62" y="18" fill="#FFF" font-size="10" font-weight="800" text-anchor="middle">@type: Organization</text>
                        <text x="62" y="30" fill="#DBEAFE" font-size="8" font-weight="600" text-anchor="middle">publisher &amp; logo ✓</text>
                    </g>
                    <g transform="translate(560, 160)">
                        <rect x="0" y="0" width="110" height="38" rx="8" fill="#3B82F6"/>
                        <text x="55" y="18" fill="#FFF" font-size="10" font-weight="800" text-anchor="middle">@type: Person</text>
                        <text x="55" y="30" fill="#DBEAFE" font-size="8" font-weight="600" text-anchor="middle">author sameAs ✓</text>
                    </g>
                    <g transform="translate(740, 140)">
                        <rect x="0" y="0" width="130" height="40" rx="8" fill="#60A5FA"/>
                        <text x="65" y="20" fill="#FFF" font-size="10" font-weight="800" text-anchor="middle">BreadcrumbList</text>
                        <text x="65" y="32" fill="#0B1220" font-size="8" font-weight="700" text-anchor="middle">itemListElement [3]</text>
                    </g>
                    <g transform="translate(720, 240)">
                        <rect x="0" y="0" width="115" height="36" rx="8" fill="#22C55E" filter="drop-shadow(0 4px 10px rgba(34,197,94,0.25))"/>
                        <text x="57" y="18" fill="#FFF" font-size="10" font-weight="800" text-anchor="middle">@type: FAQPage</text>
                        <text x="57" y="29" fill="#ECFDF5" font-size="7.5" font-weight="700" text-anchor="middle">4 Q&amp;A Pairs Validados</text>
                    </g>
                    <g transform="translate(900, 110)">
                        <rect x="0" y="0" width="145" height="145" rx="10" fill="#0B1220" filter="drop-shadow(0 10px 25px rgba(11,18,32,0.2))"/>
                        <circle cx="15" cy="15" r="4" fill="#EF4444"/>
                        <circle cx="27" cy="15" r="4" fill="#F59E0B"/>
                        <circle cx="39" cy="15" r="4" fill="#22C55E"/>
                        <text x="55" y="18" fill="#64748B" font-size="8" font-family="monospace">application/ld+json</text>
                        <text x="12" y="42" fill="#60A5FA" font-size="9" font-family="monospace">"{"</text>
                        <text x="20" y="58" fill="#93C5FD" font-size="8.5" font-family="monospace">"@context": "https://...",</text>
                        <text x="20" y="74" fill="#93C5FD" font-size="8.5" font-family="monospace">"@type": "Article",</text>
                        <text x="20" y="90" fill="#22C55E" font-size="8.5" font-family="monospace">"headline": "SEO 2026",</text>
                        <text x="20" y="106" fill="#F59E0B" font-size="8.5" font-family="monospace">"author": { ... },</text>
                        <text x="20" y="122" fill="#22C55E" font-size="8.5" font-family="monospace">"valid": true</text>
                        <text x="12" y="136" fill="#60A5FA" font-size="9" font-family="monospace">"}"</text>
                    </g>
                </svg>
                <div class="bsa-hero__overlay"></div>
                <div class="bsa-hero__content">
                    <div>
                        <span class="bsa-hero__badge"><?php echo esc_html__( 'DATOS ESTRUCTURADOS & ENTIDADES', 'baloa-structure-auditor-seo' ); ?></span>
                        <h1 class="bsa-hero__title"><?php echo esc_html__( 'Schema Markup y JSON-LD', 'baloa-structure-auditor-seo' ); ?></h1>
                        <p class="bsa-hero__description" x-text="heroSummaryText">
                            <?php echo esc_html__( 'Validación de tipos Schema.org (Article, Organization, FAQ, Product, BreadcrumbList) y entidades semánticas.', 'baloa-structure-auditor-seo' ); ?>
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
                                <div class="metric-num" x-text="typesCount || 0">0</div>
                                <div class="metric-label"><?php echo esc_html__( 'Schemas detectados', 'baloa-structure-auditor-seo' ); ?></div>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- 2. RESUMEN VISUAL DE COMPONENTES (4 TARJETAS) -->
            <div class="baloa-schema-components-row">
                <!-- 1. JSON-LD -->
                <div class="baloa-schema-component-card">
                    <div class="baloa-schema-component-left">
                        <span class="baloa-schema-component-name" x-text="componentStates.jsonLd.name">JSON-LD</span>
                        <span class="baloa-schema-component-sub" x-text="componentStates.jsonLd.sub">—</span>
                    </div>
                    <span class="baloa-schema-component-badge" :class="'status-' + componentStates.jsonLd.status" x-text="componentStates.jsonLd.label"></span>
                </div>

                <!-- 2. Microdata -->
                <div class="baloa-schema-component-card">
                    <div class="baloa-schema-component-left">
                        <span class="baloa-schema-component-name" x-text="componentStates.microdata.name">Microdata</span>
                        <span class="baloa-schema-component-sub" x-text="componentStates.microdata.sub">—</span>
                    </div>
                    <span class="baloa-schema-component-badge" :class="'status-' + componentStates.microdata.status" x-text="componentStates.microdata.label"></span>
                </div>

                <!-- 3. Estructura @graph -->
                <div class="baloa-schema-component-card">
                    <div class="baloa-schema-component-left">
                        <span class="baloa-schema-component-name" x-text="componentStates.graph.name">Estructura @graph</span>
                        <span class="baloa-schema-component-sub" x-text="componentStates.graph.sub">—</span>
                    </div>
                    <span class="baloa-schema-component-badge" :class="'status-' + componentStates.graph.status" x-text="componentStates.graph.label"></span>
                </div>

                <!-- 4. AEO / IA Readiness -->
                <div class="baloa-schema-component-card">
                    <div class="baloa-schema-component-left">
                        <span class="baloa-schema-component-name" x-text="componentStates.aeo.name">AEO / IA Readiness</span>
                        <span class="baloa-schema-component-sub" x-text="componentStates.aeo.sub">—</span>
                    </div>
                    <span class="baloa-schema-component-badge" :class="'status-' + componentStates.aeo.status" x-text="componentStates.aeo.label"></span>
                </div>
            </div>

            <!-- 3. REQUIERE ATENCIÓN (PROBLEMAS PRIORITARIOS) -->
            <div class="baloa-schema-section">
                <div class="baloa-schema-section-header">
                    <div>
                        <h2 class="baloa-schema-section-title"><?php echo esc_html__( 'Requiere atención', 'baloa-structure-auditor-seo' ); ?></h2>
                        <p class="baloa-schema-section-desc"><?php echo esc_html__( 'Oportunidades para completar propiedades recomendadas y validar la sintaxis de tus esquemas.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="baloa-schema-issues-list" x-show="priorityProblems.length > 0">
                    <template x-for="(p, idx) in priorityProblems" :key="'schema-prob-' + idx + '-' + (p.id || idx)">
                        <div class="baloa-schema-prob-row" :class="'sev-' + p.severity">
                            <div class="baloa-schema-prob-main" @click="solveProblem(p)">
                                <div class="baloa-schema-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="admin.getSeverityIcon(p.severity, 16)"></span>
                                </div>
                                <div class="baloa-schema-prob-info">
                                    <div class="baloa-schema-prob-title-row">
                                        <h3 class="baloa-schema-prob-title" x-text="p.title"></h3>
                                        <span class="baloa-schema-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                    </div>
                                    <span class="baloa-schema-prob-recom" x-text="p.recommendation"></span>
                                </div>
                                <div class="baloa-schema-prob-action" @click.stop>
                                    <button type="button" 
                                            :class="p.hasAutofix ? 'btn btn-primary' : 'btn btn-secondary'" 
                                            @click="solveProblem(p)">
                                        <span x-show="p.hasAutofix" aria-hidden="true">✨</span>
                                        <span x-text="p.hasAutofix ? '<?php echo esc_js( __( 'Editar en Builder', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Revisar', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                        <span aria-hidden="true">→</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Estado Positivo (Sin Problemas) -->
                <div class="baloa-schema-positive-card" x-show="priorityProblems.length === 0">
                    <div class="baloa-schema-positive-icon" aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 30 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                    <div class="baloa-schema-positive-text">
                        <h3><?php echo esc_html__( 'Tus datos estructurados están en óptimas condiciones', 'baloa-structure-auditor-seo' ); ?></h3>
                        <p><?php echo esc_html__( 'No encontramos errores de sintaxis ni propiedades esenciales faltantes en los esquemas auditados.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>
            </div>

            <!-- 4. TIPOS DETECTADOS (GRID DE TARJETAS) -->
            <div class="baloa-schema-section">
                <div class="baloa-schema-section-header">
                    <div>
                        <h2 class="baloa-schema-section-title"><?php echo esc_html__( 'Tipos de Schema detectados', 'baloa-structure-auditor-seo' ); ?></h2>
                        <p class="baloa-schema-section-desc"><?php echo esc_html__( 'Entidades y tipos reconocidos en el HTML con su estado de completitud.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="baloa-schema-types-grid">
                    <template x-for="(t, idx) in detectedTypes" :key="'schema-type-' + idx">
                        <div class="baloa-schema-type-card">
                            <div class="baloa-schema-type-header">
                                <div class="baloa-schema-type-left">
                                    <span class="baloa-schema-type-icon">🏷️</span>
                                    <h3 class="baloa-schema-type-name" x-text="t.type"></h3>
                                </div>
                                <span class="baloa-schema-type-badge" :class="'status-' + t.status" x-text="t.statusLabel"></span>
                            </div>

                            <div class="baloa-schema-type-meta">
                                <span class="baloa-schema-format-pill" x-text="t.format || 'JSON-LD'"></span>
                                <span x-text="(t.fields ? t.fields.length : 0) + ' <?php echo esc_js( __( 'propiedades', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </div>

                            <div class="baloa-schema-type-props" x-show="t.fields && t.fields.length > 0">
                                <div class="baloa-schema-chips-wrap">
                                    <template x-for="(f, fidx) in t.fields.slice(0, 4)" :key="'f-' + fidx + '-' + f">
                                        <span class="baloa-schema-chip" x-text="f"></span>
                                    </template>
                                    <span class="baloa-schema-chip" x-show="t.fields.length > 4" x-text="'+' + (t.fields.length - 4)"></span>
                                </div>
                            </div>

                            <div class="baloa-schema-type-props" x-show="t.missing && t.missing.length > 0">
                                <span class="baloa-schema-props-label" style="color:#f59e0b;"><?php echo esc_html__( 'Faltantes recomendadas:', 'baloa-structure-auditor-seo' ); ?></span>
                                <div class="baloa-schema-chips-wrap">
                                    <template x-for="(m, midx) in t.missing.slice(0, 3)" :key="'m-' + midx + '-' + m">
                                        <span class="baloa-schema-chip chip-missing" x-text="m"></span>
                                    </template>
                                    <span class="baloa-schema-chip chip-missing" x-show="t.missing.length > 3" x-text="'+' + (t.missing.length - 3)"></span>
                                </div>
                            </div>

                            <div class="baloa-schema-type-footer">
                                <button type="button" class="baloa-schema-btn-details" @click="openBuilder">
                                    <span><?php echo esc_html__( 'Editar en Builder', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span>→</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- 5. SCHEMA GRAPH (GRAFO DE ENTIDADES VISUAL) -->
            <div class="baloa-schema-section" x-show="graphNodes.length > 0">
                <div class="baloa-schema-section-header">
                    <div class="baloa-schema-section-title-row">
                        <h2 class="baloa-schema-section-title"><?php echo esc_html__( 'Grafo de Entidades Semánticas (@graph)', 'baloa-structure-auditor-seo' ); ?></h2>
                        <span class="baloa-schema-graph-badge-pro">PRO GRAPH</span>
                    </div>
                    <p class="baloa-schema-section-desc"><?php echo esc_html__( 'Representación jerárquica de cómo tus entidades Schema.org están interconectadas para buscadores e IA.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>

                <div class="baloa-schema-graph-container">
                    <div class="baloa-schema-graph-topbar">
                        <div class="baloa-schema-graph-meta">
                            <span><?php echo esc_html__( 'Entidades en el grafo:', 'baloa-structure-auditor-seo' ); ?></span>
                            <strong x-text="graphNodes.length">0</strong>
                            <span>&bull;</span>
                            <span><?php echo esc_html__( 'Selecciona un nodo para inspeccionar sus atributos', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                    </div>

                    <!-- Canvas del Grafo -->
                    <div class="baloa-schema-graph-canvas">
                        <div class="baloa-graph-tree">
                            <div class="baloa-graph-level">
                                <template x-for="(node, idx) in graphNodes" :key="'graph-node-' + idx">
                                    <div style="display:flex; flex-direction:column; align-items:center;">
                                        <div class="baloa-graph-node-box" 
                                             :class="{ 'is-selected': selectedGraphNodeIndex === idx }" 
                                             @click="selectedGraphNodeIndex = idx">
                                            <span class="baloa-graph-node-icon" x-text="node.icon"></span>
                                            <div class="baloa-graph-node-info">
                                                <span class="baloa-graph-node-type" x-text="node.type"></span>
                                                <span class="baloa-graph-node-id" x-text="node.id"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Ficha del Nodo Seleccionado -->
                    <div class="baloa-graph-node-inspect" x-show="selectedGraphNode">
                        <div class="baloa-graph-inspect-title">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span x-text="selectedGraphNode?.icon"></span>
                                <strong x-text="selectedGraphNode?.type"></strong>
                                <span style="font-size:11px; color:#94a3b8;" x-text="selectedGraphNode?.id"></span>
                            </div>
                            <span class="baloa-schema-type-badge" :class="'status-' + selectedGraphNode?.status" x-text="selectedGraphNode?.status === 'pass' ? '<?php echo esc_js( __( 'Completo', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Campos faltantes', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>

                        <div class="baloa-graph-inspect-props" x-show="selectedGraphNode?.fields && selectedGraphNode.fields.length > 0">
                            <template x-for="(f, fidx) in (selectedGraphNode?.fields || [])" :key="'sgf-' + fidx + '-' + f">
                                <div class="baloa-graph-prop-item">
                                    <span class="baloa-graph-prop-key" x-text="f"></span>
                                    <span class="baloa-graph-prop-val"><?php echo esc_html__( 'Configurado', 'baloa-structure-auditor-seo' ); ?></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. AEO SCHEMA — PRO (SEÑALES PARA MOTORES DE RESPUESTA) -->
            <template x-if="aeoDetails">
                <div class="baloa-schema-section">
                    <div class="baloa-schema-aeo-card">
                        <div class="baloa-schema-aeo-left">
                            <h3 class="baloa-schema-aeo-title">
                                <span>🤖</span>
                                <span><?php echo esc_html__( 'Preparación para Motores de Respuesta (AEO & IA)', 'baloa-structure-auditor-seo' ); ?></span>
                            </h3>
                            <p class="baloa-schema-aeo-desc">
                                <?php echo esc_html__( 'Se detectaron esquemas optimizados para extracción directa en Google AI Overviews, Perplexity y ChatGPT.', 'baloa-structure-auditor-seo' ); ?>
                            </p>
                        </div>
                        <div class="baloa-schema-aeo-types-wrap">
                            <template x-for="(type, tidx) in (aeoDetails?.types || [])" :key="'aeo-t-' + tidx + '-' + type">
                                <span class="baloa-schema-aeo-tag" x-text="'✓ ' + type"></span>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <!-- 7. DETALLES TÉCNICOS & JSON-LD RAW (PROGRESSIVE DISCLOSURE) -->
            <div class="baloa-schema-section">
                <div class="baloa-schema-drawer">
                    <button type="button" 
                            class="baloa-schema-drawer-btn" 
                            @click="toggleTechDetails" 
                            :aria-expanded="showTechDetails"
                            aria-controls="baloa-schema-tech-body">
                        <div class="baloa-schema-drawer-left">
                            <span aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <div>
                                <span class="baloa-schema-drawer-title"><?php echo esc_html__( 'Visor Técnico JSON-LD & Raw Schema', 'baloa-structure-auditor-seo' ); ?></span>
                                <p class="baloa-schema-drawer-sub"><?php echo esc_html__( 'Inspecciona el código JSON-LD completo que se inyecta en la cabecera de la página.', 'baloa-structure-auditor-seo' ); ?></p>
                            </div>
                        </div>
                        <div class="baloa-schema-drawer-right">
                            <span class="baloa-schema-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                        </div>
                    </button>

                    <div class="baloa-schema-drawer-body" 
                         id="baloa-schema-tech-body" 
                         x-show="showTechDetails" 
                         x-cloak 
                         style="display:none;">
                        <div class="baloa-schema-code-box">
                            <div class="baloa-schema-code-header">
                                <span>application/ld+json</span>
                                <button type="button" class="btn btn-sm btn-secondary" @click="copyRawJson">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'copy', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <span><?php echo esc_html__( 'Copiar JSON', 'baloa-structure-auditor-seo' ); ?></span>
                                </button>
                            </div>
                            <pre class="baloa-schema-code-pre"><code x-text="rawJsonLdFormatted"></code></pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 8. FOOTER: PÁGINA AUDITADA -->
            <div class="baloa-schema-page-bar">
                <div class="baloa-schema-page-left">
                    <span class="baloa-schema-page-label"><?php echo esc_html__( 'URL auditada:', 'baloa-structure-auditor-seo' ); ?></span>
                    <span class="baloa-schema-page-url" x-text="analyzedUrl"></span>
                </div>
                <button type="button" class="baloa-schema-page-btn" @click="openAnalyzedPage">
                    <span><?php echo esc_html__( 'Abrir página', 'baloa-structure-auditor-seo' ); ?></span>
                    <span aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </button>
            </div>

        </div> <!-- /hasSchema -->

    </div> <!-- /baloa-schema-inspector-view -->

    <!-- ═══════════════════════════════════════════════════
         4. MODO BUILDER (ASISTENTE SAAS PARA GENERAR JSON-LD)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-schema-builder-panel" x-show="!loading && !hasError && mode === 'builder'" x-cloak style="display:none;">
        
        <!-- Topbar del Builder -->
        <div class="baloa-builder-topbar">
            <div class="baloa-builder-topbar-left">
                <h2 class="baloa-builder-title"><?php echo esc_html__( 'Constructor de Schema JSON-LD', 'baloa-structure-auditor-seo' ); ?></h2>
                <div class="baloa-builder-tabs" role="tablist">
                    <button type="button" 
                            class="baloa-builder-tab-btn" 
                            :class="{ 'is-active': builderTab === 'visual' }" 
                            @click="builderTab = 'visual'">
                        <span>📋 <?php echo esc_html__( 'Editor Visual', 'baloa-structure-auditor-seo' ); ?></span>
                    </button>
                    <button type="button" 
                            class="baloa-builder-tab-btn" 
                            :class="{ 'is-active': builderTab === 'json' }" 
                            @click="builderTab = 'json'; syncToRawJson();">
                        <span>{ } <?php echo esc_html__( 'Vista Código JSON-LD', 'baloa-structure-auditor-seo' ); ?></span>
                    </button>
                </div>
            </div>

            <div class="baloa-builder-topbar-right">
                <button type="button" class="btn btn-secondary" @click="closeBuilder">
                    <span>← <?php echo esc_html__( 'Volver al Inspector', 'baloa-structure-auditor-seo' ); ?></span>
                </button>
                <button type="button" 
                        class="btn btn-primary" 
                        @click="saveSchema" 
                        :disabled="saveStatus === 'saving'">
                    <span x-show="saveStatus === 'saving'" class="btn-icon is-spinning">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'loader', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <span x-show="saveStatus !== 'saving'">💾</span>
                    <span x-text="saveStatus === 'saving' ? '<?php echo esc_js( __( 'Guardando...', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Guardar Schema', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
        </div>

        <!-- Área de Trabajo del Builder (Layout 2 Columnas) -->
        <div class="baloa-builder-workspace">
            
            <!-- Sidebar: Nodos del Grafo -->
            <div class="baloa-builder-sidebar">
                <div class="baloa-builder-nodes-header">
                    <span class="baloa-builder-nodes-title"><?php echo esc_html__( 'Nodos del Grafo (@graph)', 'baloa-structure-auditor-seo' ); ?></span>
                    <span class="baloa-schema-chip" x-text="builderNodes.length">0</span>
                </div>

                <div class="baloa-builder-nodes-list">
                    <template x-for="(node, idx) in builderNodes" :key="idx">
                        <div class="baloa-builder-node-item" 
                             :class="{ 'is-active': activeNodeIndex === idx }" 
                             @click="selectNode(idx)">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="font-size:12px;">🏷️</span>
                                <span class="baloa-builder-node-name" x-text="node['@type'] || 'Nodo'"></span>
                            </div>
                            <button type="button" 
                                    class="baloa-builder-node-remove" 
                                    @click.stop="removeNode(idx)" 
                                    title="<?php echo esc_attr__( 'Eliminar nodo', 'baloa-structure-auditor-seo' ); ?>">&times;</button>
                        </div>
                    </template>
                </div>

                <!-- Dropdown Añadir Nodo -->
                <div class="baloa-builder-add-dropdown">
                    <button type="button" class="baloa-builder-btn-add" @click="showAddTypeMenu = !showAddTypeMenu">
                        <span>+</span>
                        <span><?php echo esc_html__( 'Añadir Tipo / Nodo', 'baloa-structure-auditor-seo' ); ?></span>
                    </button>
                    <div class="baloa-builder-types-menu" x-show="showAddTypeMenu" @click.outside="showAddTypeMenu = false" x-cloak style="display:none;">
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('Article')">📄 Article</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('Organization')">🏢 Organization</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('LocalBusiness')">🏪 LocalBusiness</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('FAQPage')">❓ FAQPage (AEO)</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('BreadcrumbList')">🔗 BreadcrumbList</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('Person')">👤 Person</button>
                        <button type="button" class="baloa-builder-type-opt" @click="addNode('WebPage')">🌐 WebPage</button>
                    </div>
                </div>
            </div>

            <!-- Panel Principal del Builder -->
            <div class="baloa-builder-main">
                
                <!-- TAB 1: FORMULARIO VISUAL -->
                <div x-show="builderTab === 'visual'" style="display:flex; flex-direction:column; gap:20px;">
                    
                    <template x-if="activeNode">
                        <div style="display:flex; flex-direction:column; gap:16px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.06); padding-bottom:10px;">
                                <h3 style="margin:0; font-size:15px; color:var(--text-primary);" x-text="'Configuración de: ' + (activeNode['@type'] || 'Nodo')"></h3>
                                <span class="baloa-schema-chip" x-text="'Nodo #' + (activeNodeIndex + 1)"></span>
                            </div>

                            <div class="baloa-builder-form-grid">
                                <!-- Propiedades Comunes -->
                                <div class="baloa-form-group">
                                    <label class="baloa-form-label">
                                        <span>@type</span>
                                        <span class="baloa-form-label-tag"><?php echo esc_html__( 'Obligatorio', 'baloa-structure-auditor-seo' ); ?></span>
                                    </label>
                                    <input type="text" class="baloa-form-input" x-model="activeNode['@type']" @input="isDirty = true" />
                                </div>

                                <div class="baloa-form-group">
                                    <label class="baloa-form-label">
                                        <span>@id</span>
                                        <span class="baloa-form-label-tag"><?php echo esc_html__( 'Identificador URI', 'baloa-structure-auditor-seo' ); ?></span>
                                    </label>
                                    <input type="text" class="baloa-form-input" x-model="activeNode['@id']" @input="isDirty = true" />
                                </div>

                                <!-- Campos según el tipo Article -->
                                <template x-if="activeNode['@type'] === 'Article' || activeNode['@type'] === 'BlogPosting' || activeNode['@type'] === 'NewsArticle'">
                                    <div style="display:contents;">
                                        <div class="baloa-form-group col-full">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Titular (headline)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="text" class="baloa-form-input" x-model="activeNode.headline" @input="isDirty = true" />
                                        </div>
                                        <div class="baloa-form-group col-full">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Descripción (description)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <textarea class="baloa-form-textarea" x-model="activeNode.description" @input="isDirty = true"></textarea>
                                        </div>
                                        <div class="baloa-form-group">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Fecha Publicación (datePublished)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="date" class="baloa-form-input" x-model="activeNode.datePublished" @input="isDirty = true" />
                                        </div>
                                        <div class="baloa-form-group">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'URL Imagen Destacada (image)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="url" class="baloa-form-input" x-model="activeNode.image" @input="isDirty = true" />
                                        </div>
                                    </div>
                                </template>

                                <!-- Campos según el tipo LocalBusiness / Organization -->
                                <template x-if="activeNode['@type'] === 'LocalBusiness' || activeNode['@type'] === 'Organization'">
                                    <div style="display:contents;">
                                        <div class="baloa-form-group col-full">
                                            <label class="baloa-form-label">
                                                <span><?php echo esc_html__( 'Nombre Comercial (name)', 'baloa-structure-auditor-seo' ); ?></span>
                                                <span class="baloa-form-label-tag"><?php echo esc_html__( 'Obligatorio', 'baloa-structure-auditor-seo' ); ?></span>
                                            </label>
                                            <input type="text" class="baloa-form-input" x-model="activeNode.name" @input="isDirty = true" />
                                        </div>
                                        <div class="baloa-form-group">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Teléfono (telephone)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="tel" class="baloa-form-input" x-model="activeNode.telephone" @input="isDirty = true" />
                                        </div>
                                        <div class="baloa-form-group">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Sitio Web (url)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="url" class="baloa-form-input" x-model="activeNode.url" @input="isDirty = true" />
                                        </div>
                                    </div>
                                </template>

                                <!-- Campos para FAQPage -->
                                <template x-if="activeNode['@type'] === 'FAQPage'">
                                    <div class="baloa-form-group col-full">
                                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Preguntas y Respuestas Frecuentes (mainEntity)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <button type="button" class="btn btn-sm btn-secondary" @click="addFaqQuestion">
                                                <span>+ <?php echo esc_html__( 'Añadir Pregunta', 'baloa-structure-auditor-seo' ); ?></span>
                                            </button>
                                        </div>

                                        <div class="baloa-builder-qa-list">
                                            <template x-for="(qa, qidx) in (activeNode.mainEntity || [])" :key="qidx">
                                                <div class="baloa-builder-qa-item">
                                                    <div class="baloa-builder-qa-header">
                                                        <span class="baloa-builder-qa-title" x-text="'Pregunta #' + (qidx + 1)"></span>
                                                        <button type="button" class="baloa-builder-node-remove" @click="removeFaqQuestion(qidx)">&times;</button>
                                                    </div>
                                                    <input type="text" class="baloa-form-input" placeholder="<?php echo esc_attr__( 'Pregunta frecuente...', 'baloa-structure-auditor-seo' ); ?>" x-model="qa.name" @input="isDirty = true" />
                                                    <textarea class="baloa-form-textarea" placeholder="<?php echo esc_attr__( 'Respuesta directa...', 'baloa-structure-auditor-seo' ); ?>" x-model="qa.acceptedAnswer.text" @input="isDirty = true"></textarea>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <!-- Campos genéricos para otros tipos -->
                                <template x-if="!['Article', 'BlogPosting', 'NewsArticle', 'LocalBusiness', 'Organization', 'FAQPage'].includes(activeNode['@type'])">
                                    <div style="display:contents;">
                                        <div class="baloa-form-group col-full">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'Nombre (name)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="text" class="baloa-form-input" x-model="activeNode.name" @input="isDirty = true" />
                                        </div>
                                        <div class="baloa-form-group col-full">
                                            <label class="baloa-form-label"><?php echo esc_html__( 'URL / Recurso (url)', 'baloa-structure-auditor-seo' ); ?></label>
                                            <input type="url" class="baloa-form-input" x-model="activeNode.url" @input="isDirty = true" />
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="!activeNode">
                        <div style="text-align:center; padding:40px; color:var(--text-muted);">
                            <p><?php echo esc_html__( 'No hay ningún nodo seleccionado. Añade uno desde la barra lateral.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </template>
                </div>

                <!-- TAB 2: VISTA CÓDIGO JSON-LD DIRECTO -->
                <div x-show="builderTab === 'json'" style="display:flex; flex-direction:column; gap:12px;">
                    <div style="display:flex; align-items:center; justify-content:space-between;">
                        <span style="font-size:12px; color:var(--text-secondary);"><?php echo esc_html__( 'Edición directa de nodos JSON-LD:', 'baloa-structure-auditor-seo' ); ?></span>
                        <button type="button" class="btn btn-sm btn-secondary" @click="syncFromRawJson">
                            <span>🔄 <?php echo esc_html__( 'Sincronizar hacia Editor Visual', 'baloa-structure-auditor-seo' ); ?></span>
                        </button>
                    </div>
                    <textarea class="baloa-builder-code-editor" x-model="builderRawJson" @input="syncFromRawJson"></textarea>
                </div>
            </div>
        </div>

        <!-- Footer / Feedback Bar del Builder -->
        <div class="baloa-builder-footer">
            <div class="baloa-builder-feedback" :class="'is-' + saveStatus">
                <span x-text="saveMessage"></span>
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <button type="button" class="btn btn-secondary" @click="closeBuilder"><?php echo esc_html__( 'Volver al Inspector', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-primary" @click="saveSchema" :disabled="saveStatus === 'saving'">
                    <span>💾 <?php echo esc_html__( 'Guardar Schema', 'baloa-structure-auditor-seo' ); ?></span>
                </button>
            </div>
        </div>

    </div> <!-- /baloa-schema-builder-panel -->

</div>

