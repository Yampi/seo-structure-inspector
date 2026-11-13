<?php
/**
 * View template for MetaTags module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Pure diagnostic & preview analyzer (never an editor).
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-metatags" id="baloa-module-metatags-root" x-data="typeof baloaMetaTagsModule === 'function' ? baloaMetaTagsModule() : { criticalCount: 0, warningCount: 0, correctCount: 0 }">


    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-metatags-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-metatags-skeleton baloa-metatags-skeleton-hero"></div>
        <div class="baloa-metatags-skeleton baloa-metatags-skeleton-row"></div>
        <div class="baloa-metatags-skeleton baloa-metatags-skeleton-preview"></div>
    </div>

    <!-- Error State -->
    <div class="baloa-metatags-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-metatags-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-metatags-error-content">
            <h3 class="baloa-metatags-error-title"><?php echo esc_html__( 'No pudimos analizar los meta tags', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-metatags-error-desc"><?php echo esc_html__( 'No pudimos obtener la información necesaria para auditar los metadatos de esta URL.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-metatags-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="baloa-metatags-error-tech" x-show="showErrorDetails" x-cloak style="margin-top:12px;">
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DIAGNÓSTICO Y PREVIEW)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-metatags-main-view" x-show="!loading && !hasError">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="02_metatags" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <defs>
                    <linearGradient id="scanBeam" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#2563EB" stop-opacity="0.12"/>
                        <stop offset="100%" stop-color="#2563EB" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <polygon points="500,20 1080,80 1080,320 600,320" fill="url(#scanBeam)"/>
                <g transform="translate(620, 45)">
                    <rect x="0" y="0" width="230" height="115" rx="10" fill="#FFFFFF" stroke="#BFDBFE" stroke-width="1.5" filter="drop-shadow(0 10px 25px rgba(37,99,235,0.08))"/>
                    <circle cx="18" cy="18" r="6" fill="#2563EB"/>
                    <text x="30" y="21" fill="#475569" font-size="9" font-weight="600">https://tusitio.com/articulo-seo</text>
                    <text x="12" y="42" fill="#1D4ED8" font-size="13" font-weight="800">Guía Definitiva de SEO On-Page 2026</text>
                    <rect x="12" y="55" width="205" height="5" rx="2.5" fill="#93C5FD"/>
                    <rect x="12" y="66" width="185" height="5" rx="2.5" fill="#DBEAFE"/>
                    <rect x="12" y="77" width="140" height="5" rx="2.5" fill="#E2E8F0"/>
                    <rect x="12" y="90" width="75" height="16" rx="4" fill="#ECFDF5"/>
                    <text x="49" y="101" fill="#22C55E" font-size="8.5" font-weight="800" text-anchor="middle">INDEX, FOLLOW ✓</text>
                </g>
                <g transform="translate(750, 150)">
                    <rect x="0" y="0" width="240" height="120" rx="10" fill="#FFFFFF" stroke="#93C5FD" stroke-width="1.5" filter="drop-shadow(0 12px 28px rgba(37,99,235,0.12))"/>
                    <rect x="8" y="8" width="85" height="104" rx="6" fill="#EFF6FF" stroke="#DBEAFE" stroke-width="1"/>
                    <circle cx="50" cy="50" r="14" fill="#BFDBFE"/>
                    <text x="50" y="78" fill="#2563EB" font-size="8" font-weight="800" text-anchor="middle">1200×630</text>
                    <text x="102" y="26" fill="#0B1220" font-size="11" font-weight="800">og:title validado</text>
                    <rect x="102" y="34" width="125" height="4" rx="2" fill="#93C5FD"/>
                    <rect x="102" y="42" width="95" height="4" rx="2" fill="#DBEAFE"/>
                    <rect x="102" y="58" width="65" height="18" rx="4" fill="#EFF6FF" stroke="#60A5FA" stroke-width="1"/>
                    <text x="134" y="70" fill="#2563EB" font-size="8" font-weight="700" text-anchor="middle">og:type: article</text>
                    <rect x="102" y="82" width="75" height="18" rx="4" fill="#ECFDF5" stroke="#22C55E" stroke-width="1"/>
                    <text x="139" y="94" fill="#22C55E" font-size="8" font-weight="700" text-anchor="middle">twitter:card ✓</text>
                </g>
                <g transform="translate(560, 20)">
                    <circle cx="30" cy="60" r="6" fill="#2563EB"/>
                    <line x1="30" y1="60" x2="60" y2="35" stroke="#2563EB" stroke-width="2"/>
                    <circle cx="60" cy="35" r="7" fill="#60A5FA"/>
                    <line x1="60" y1="35" x2="100" y2="35" stroke="#60A5FA" stroke-width="2"/>
                    <circle cx="100" cy="35" r="8" fill="#22C55E"/>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'META INFORMACIÓN & OPEN GRAPH', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Meta Tags y Etiquetas Sociales', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Validación de títulos, meta descripciones, canonical tags, indexación y tarjetas Open Graph/Twitter.', 'baloa-structure-auditor-seo' ); ?>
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
                            <div class="metric-num" x-text="correctCount">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Correctos', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. RESUMEN VISUAL DE COMPONENTES (FILA COMPACTA) -->
        <div class="baloa-metatags-components-row">
            <!-- 1. Title -->
            <div class="baloa-metatags-component-card">
                <div class="baloa-metatags-component-left">
                    <span class="baloa-metatags-component-name" x-text="componentStates.title.name">Title</span>
                    <span class="baloa-metatags-component-sub" x-text="componentStates.title.sub">—</span>
                </div>
                <span class="baloa-metatags-component-badge" :class="'status-' + componentStates.title.status" x-text="componentStates.title.label"></span>
            </div>

            <!-- 2. Description -->
            <div class="baloa-metatags-component-card">
                <div class="baloa-metatags-component-left">
                    <span class="baloa-metatags-component-name" x-text="componentStates.desc.name">Description</span>
                    <span class="baloa-metatags-component-sub" x-text="componentStates.desc.sub">—</span>
                </div>
                <span class="baloa-metatags-component-badge" :class="'status-' + componentStates.desc.status" x-text="componentStates.desc.label"></span>
            </div>

            <!-- 3. Open Graph -->
            <div class="baloa-metatags-component-card">
                <div class="baloa-metatags-component-left">
                    <span class="baloa-metatags-component-name" x-text="componentStates.og.name">Open Graph</span>
                    <span class="baloa-metatags-component-sub" x-text="componentStates.og.sub">—</span>
                </div>
                <span class="baloa-metatags-component-badge" :class="'status-' + componentStates.og.status" x-text="componentStates.og.label"></span>
            </div>

            <!-- 4. Twitter Card -->
            <div class="baloa-metatags-component-card">
                <div class="baloa-metatags-component-left">
                    <span class="baloa-metatags-component-name" x-text="componentStates.twitter.name">Twitter Card</span>
                    <span class="baloa-metatags-component-sub" x-text="componentStates.twitter.sub">—</span>
                </div>
                <span class="baloa-metatags-component-badge" :class="'status-' + componentStates.twitter.status" x-text="componentStates.twitter.label"></span>
            </div>
        </div>

        <!-- C. PROBLEMAS PRIORITARIOS (REQUIERE ATENCIÓN) -->
        <div class="baloa-metatags-section">
            <div class="baloa-metatags-section-header">
                <div>
                    <h2 class="baloa-metatags-section-title"><?php echo esc_html__( 'Requiere atención', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-metatags-section-desc"><?php echo esc_html__( 'Problemas detectados en los metadatos y su impacto directo en buscadores o redes sociales.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Lista de Problemas (Máximo 3-5) -->
            <div class="baloa-metatags-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="(p, idx) in priorityProblems" :key="'meta-prob-' + idx + '-' + (p.id || idx)">
                    <div class="baloa-prob-row" :class="'sev-' + p.severity">
                        <div class="baloa-prob-main" @click="solveProblem(p)">
                            <div class="baloa-prob-icon-col">
                                <div class="baloa-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="admin.getSeverityIcon(p.severity, 18)"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-info-col">
                                <div class="baloa-prob-title-row">
                                    <h3 class="baloa-prob-title" x-text="p.title"></h3>
                                    <span class="baloa-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                    <span class="baloa-prob-scope-tag"><?php echo esc_html__( '1 página', 'baloa-structure-auditor-seo' ); ?></span>
                                </div>
                                <div class="baloa-prob-meta-row">
                                    <span class="baloa-prob-summary-text" x-text="p.recommendation"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-action-col" @click.stop>
                                <button type="button" 
                                        :class="p.hasAutofix ? 'baloa-btn-action-dominant' : 'baloa-btn-action-secondary'" 
                                        @click="solveProblem(p)">
                                    <span x-show="p.hasAutofix" aria-hidden="true">✨</span>
                                    <span x-text="p.hasAutofix ? '<?php echo esc_js( __( 'Solucionar ahora', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Revisar', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="baloa-metatags-issues-footer" x-show="totalProblemsCount > priorityProblems.length">
                    <button type="button" class="btn btn-secondary" @click="goToProblems">
                        <span><?php echo esc_html__( 'Ver todos los problemas', 'baloa-structure-auditor-seo' ); ?></span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>

            <!-- Estado Positivo (Sin Problemas) -->
            <div class="baloa-metatags-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-metatags-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-metatags-positive-text">
                    <h3><?php echo esc_html__( 'Tus meta tags están en buenas condiciones', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'No encontramos problemas importantes en los metadatos auditados.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- D. PREVIEW PRINCIPAL UNIFICADA (GOOGLE / OG / TWITTER) -->
        <div class="baloa-metatags-section">
            <div class="baloa-metatags-section-header">
                <div>
                    <h2 class="baloa-metatags-section-title"><?php echo esc_html__( 'Vista previa', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-metatags-section-desc"><?php echo esc_html__( 'Representación conceptual de cómo tu página aparece en buscadores y redes sociales.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-metatags-preview-container">
                <!-- Topbar con Pestañas -->
                <div class="baloa-metatags-preview-topbar">
                    <div class="baloa-metatags-preview-tabs" role="tablist" aria-label="<?php echo esc_attr__( 'Selector de vista previa', 'baloa-structure-auditor-seo' ); ?>">
                        <button type="button" 
                                class="baloa-metatags-tab-btn" 
                                :class="{ 'is-active': activeTab === 'google' }" 
                                @click="setTab('google')" 
                                role="tab" 
                                :aria-selected="activeTab === 'google'"
                                id="baloa-tab-google"
                                aria-controls="baloa-panel-google">
                            <span class="tab-icon" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'search', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php echo esc_html__( 'Google', 'baloa-structure-auditor-seo' ); ?></span>
                        </button>
                        <button type="button" 
                                class="baloa-metatags-tab-btn" 
                                :class="{ 'is-active': activeTab === 'og' }" 
                                @click="setTab('og')" 
                                role="tab" 
                                :aria-selected="activeTab === 'og'"
                                id="baloa-tab-og"
                                aria-controls="baloa-panel-og">
                            <span class="tab-icon" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'globe', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php echo esc_html__( 'Open Graph', 'baloa-structure-auditor-seo' ); ?></span>
                        </button>
                        <button type="button" 
                                class="baloa-metatags-tab-btn" 
                                :class="{ 'is-active': activeTab === 'twitter' }" 
                                @click="setTab('twitter')" 
                                role="tab" 
                                :aria-selected="activeTab === 'twitter'"
                                id="baloa-tab-twitter"
                                aria-controls="baloa-panel-twitter">
                            <span class="tab-icon" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'message-square', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php echo esc_html__( 'Twitter', 'baloa-structure-auditor-seo' ); ?></span>
                        </button>
                    </div>

                    <div class="baloa-metatags-preview-status" :class="currentPreviewStatus.class">
                        <span x-text="currentPreviewStatus.label"></span>
                    </div>
                </div>

                <!-- Cuerpo de Previsualizaciones -->
                <div class="baloa-metatags-preview-body">
                    
                    <!-- TAB 1: GOOGLE SERP -->
                    <div class="baloa-serp-preview-card" 
                         x-show="activeTab === 'google'" 
                         id="baloa-panel-google" 
                         role="tabpanel" 
                         aria-labelledby="baloa-tab-google">
                        <div class="baloa-serp-top">
                            <div class="baloa-serp-favicon" aria-hidden="true">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'globe', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                            <div class="baloa-serp-site-info">
                                <span class="baloa-serp-site-name" x-text="parsedDomain">ejemplo.com</span>
                                <span class="baloa-serp-url-breadcrumb" x-text="urlBreadcrumb">ejemplo.com › guia</span>
                            </div>
                        </div>
                        <h3 class="baloa-serp-title" x-text="googlePreview.title">Título de la Página</h3>
                        <p class="baloa-serp-desc" x-text="googlePreview.desc">Meta description...</p>
                        
                        <div class="baloa-serp-metrics-bar">
                            <div class="baloa-serp-metric-item" :class="googlePreview.titleClass">
                                <span>Title:</span>
                                <strong x-text="googlePreview.titleLen + ' car.'">0 car.</strong>
                                <span x-show="googlePreview.titleLen >= 30 && googlePreview.titleLen <= 60">(Óptimo 30-60)</span>
                                <span x-show="googlePreview.titleLen > 60">(Largo)</span>
                                <span x-show="googlePreview.titleLen < 30 && googlePreview.titleLen > 0">(Corto)</span>
                            </div>
                            <div class="baloa-serp-metric-item" :class="googlePreview.descClass">
                                <span>Description:</span>
                                <strong x-text="googlePreview.descLen + ' car.'">0 car.</strong>
                                <span x-show="googlePreview.descLen >= 70 && googlePreview.descLen <= 155">(Óptimo 70-155)</span>
                                <span x-show="googlePreview.descLen > 155">(Larga)</span>
                                <span x-show="googlePreview.descLen < 70 && googlePreview.descLen > 0">(Corta)</span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: FACEBOOK / OPEN GRAPH -->
                    <div class="baloa-social-preview-card" 
                         x-show="activeTab === 'og'" 
                         id="baloa-panel-og" 
                         role="tabpanel" 
                         aria-labelledby="baloa-tab-og">
                        <div class="baloa-social-img-wrap">
                            <img :src="ogPreview.image" alt="<?php echo esc_attr__( 'Previsualización Open Graph', 'baloa-structure-auditor-seo' ); ?>" class="baloa-social-img" x-show="ogPreview.hasImage" />
                            <div class="baloa-social-img-placeholder" x-show="!ogPreview.hasImage">
                                <span class="ph-icon" aria-hidden="true">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'image', [ 'size' => 28 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="ph-title"><?php echo esc_html__( 'Sin imagen social', 'baloa-structure-auditor-seo' ); ?></span>
                                <span class="ph-sub"><?php echo esc_html__( 'Las redes sociales podrían mostrar una imagen alternativa o dejar el espacio en blanco.', 'baloa-structure-auditor-seo' ); ?></span>
                            </div>
                        </div>
                        <div class="baloa-social-content">
                            <span class="baloa-social-domain" x-text="ogPreview.domain">TUDOMINIO.COM</span>
                            <h4 class="baloa-social-title" x-text="ogPreview.title">Título Open Graph</h4>
                            <p class="baloa-social-desc" x-text="ogPreview.desc">Descripción Open Graph...</p>
                        </div>
                    </div>

                    <!-- TAB 3: TWITTER / X -->
                    <div class="baloa-twitter-preview-card" 
                         x-show="activeTab === 'twitter'" 
                         id="baloa-panel-twitter" 
                         role="tabpanel" 
                         aria-labelledby="baloa-tab-twitter">
                        <div class="baloa-twitter-img-wrap">
                            <img :src="twitterPreview.image" alt="<?php echo esc_attr__( 'Previsualización Twitter Card', 'baloa-structure-auditor-seo' ); ?>" class="baloa-twitter-img" x-show="twitterPreview.hasImage" />
                            <div class="baloa-twitter-img-placeholder" x-show="!twitterPreview.hasImage">
                                <span class="ph-icon" aria-hidden="true">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'image', [ 'size' => 28 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="ph-title"><?php echo esc_html__( 'Sin imagen para Twitter', 'baloa-structure-auditor-seo' ); ?></span>
                                <span class="ph-sub"><?php echo esc_html__( 'Añade twitter:image u og:image para generar una vista previa con tarjeta completa.', 'baloa-structure-auditor-seo' ); ?></span>
                            </div>
                        </div>
                        <div class="baloa-twitter-content">
                            <span class="baloa-twitter-domain" x-text="twitterPreview.domain">tudominio.com</span>
                            <h4 class="baloa-twitter-title" x-text="twitterPreview.title">Título Twitter</h4>
                            <p class="baloa-twitter-desc" x-text="twitterPreview.desc">Descripción Twitter...</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- E. INFORMACIÓN PRO (OPORTUNIDADES DE OPTIMIZACIÓN) -->
        <template x-if="proDetails">
            <div class="baloa-metatags-section">
                <div class="baloa-metatags-section-header">
                    <div>
                        <div class="baloa-metatags-section-title-row">
                            <h2 class="baloa-metatags-section-title"><?php echo esc_html__( 'Oportunidades de optimización', 'baloa-structure-auditor-seo' ); ?></h2>
                            <span class="baloa-pro-pill">PRO</span>
                        </div>
                        <p class="baloa-metatags-section-desc"><?php echo esc_html__( 'Insights avanzados para maximizar el CTR orgánico y la alineación de intención semántica.', 'baloa-structure-auditor-seo' ); ?></p>
                    </div>
                </div>

                <div class="baloa-metatags-pro-grid">
                    <!-- 1. Alineación Title / H1 -->
                    <div class="baloa-metatags-pro-card">
                        <div class="baloa-metatags-pro-card-top">
                            <span class="baloa-metatags-pro-label"><?php echo esc_html__( 'Alineación Title / H1', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-metatags-component-badge" :class="proDetails.intentClass" x-text="proDetails.intentStatus"></span>
                        </div>
                        <div class="baloa-metatags-pro-sim-row">
                            <strong class="baloa-metatags-pro-val" x-text="proDetails.intentSyncSimilarity + '%'">0%</strong>
                            <span class="baloa-metatags-pro-sim-desc"><?php echo esc_html__( 'similitud de intención', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                        <div class="baloa-metatags-progress-track">
                            <div class="baloa-metatags-progress-fill" 
                                 :style="'width: ' + proDetails.intentSyncSimilarity + '%; background: ' + (proDetails.intentSyncSimilarity > 40 && proDetails.intentSyncSimilarity < 95 ? 'var(--green, #10b981)' : 'var(--orange, #f59e0b)')"></div>
                        </div>
                    </div>

                    <!-- 2. Power Words -->
                    <div class="baloa-metatags-pro-card">
                        <div class="baloa-metatags-pro-card-top">
                            <span class="baloa-metatags-pro-label"><?php echo esc_html__( 'Palabras de impacto (Power words)', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-metatags-component-badge" :class="proDetails.powerWords.length > 0 || proDetails.hasBrackets ? 'status-good' : 'status-warn'" 
                                  x-text="proDetails.powerWords.length > 0 ? '<?php echo esc_js( __( 'Detectadas', 'baloa-structure-auditor-seo' ) ); ?>' : (proDetails.hasBrackets ? '<?php echo esc_js( __( 'Corchetes', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Sin impacto', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                        </div>
                        <div class="baloa-metatags-tags-cloud">
                            <template x-for="(word, idx) in (proDetails.powerWords || [])" :key="'pw-' + idx + '-' + word">
                                <span class="baloa-chip-tag" x-text="word"></span>
                            </template>
                            <span class="baloa-chip-tag" x-show="proDetails.hasBrackets"><?php echo esc_html__( '[ Corchetes / Paréntesis ]', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-metatags-empty-note" x-show="proDetails.powerWords.length === 0 && !proDetails.hasBrackets"><?php echo esc_html__( 'No se detectaron términos potenciadores de CTR en el Title.', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                    </div>

                    <!-- 3. Llamadas a la acción (CTA) -->
                    <div class="baloa-metatags-pro-card">
                        <div class="baloa-metatags-pro-card-top">
                            <span class="baloa-metatags-pro-label"><?php echo esc_html__( 'Llamadas a la acción (CTA)', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-metatags-component-badge" :class="proDetails.ctas.length > 0 ? 'status-good' : 'status-warn'" 
                                  x-text="proDetails.ctas.length > 0 ? '<?php echo esc_js( __( 'Detectadas', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Sin CTA', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>
                        <div class="baloa-metatags-tags-cloud">
                            <template x-for="(cta, idx) in (proDetails.ctas || [])" :key="'cta-' + idx + '-' + cta">
                                <span class="baloa-chip-tag" x-text="cta"></span>
                            </template>
                            <span class="baloa-metatags-empty-note" x-show="proDetails.ctas.length === 0"><?php echo esc_html__( 'No se detectaron verbos o llamadas a la acción directas en la Meta Description.', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- F. DETALLES TÉCNICOS (PROGRESSIVE DISCLOSURE) -->
        <div class="baloa-metatags-section">
            <div class="baloa-metatags-drawer">
                <button type="button" 
                        class="baloa-metatags-drawer-btn" 
                        @click="toggleTechDetails" 
                        :aria-expanded="showTechDetails"
                        aria-controls="baloa-tech-details-body">
                    <div class="baloa-metatags-drawer-title-row">
                        <span class="baloa-metatags-drawer-icon" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <div>
                            <span class="baloa-metatags-drawer-title"><?php echo esc_html__( 'Detalles técnicos y meta tags completos', 'baloa-structure-auditor-seo' ); ?></span>
                            <p class="baloa-metatags-drawer-sub"><?php echo esc_html__( 'Registro exhaustivo de directivas de indexación, Open Graph, Twitter Cards y etiquetas detectadas en el HTML.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <div class="baloa-metatags-drawer-right">
                        <span class="baloa-metatags-count-pill" x-text="allTechnicalMetas.length + ' <?php echo esc_js( __( 'metas', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        <span class="baloa-metatags-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                    </div>
                </button>

                <div class="baloa-metatags-drawer-body" 
                     id="baloa-tech-details-body" 
                     x-show="showTechDetails" 
                     x-cloak 
                     style="display:none;">
                    
                    <!-- Filtros Rápidos de la Tabla Técnica -->
                    <div class="baloa-metatags-filter-pills" role="tablist">
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'all' }" @click="setTechFilter('all')"><?php echo esc_html__( 'Todos', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'seo' }" @click="setTechFilter('seo')"><?php echo esc_html__( 'SEO Básico', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'og' }" @click="setTechFilter('og')"><?php echo esc_html__( 'Open Graph', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'twitter' }" @click="setTechFilter('twitter')"><?php echo esc_html__( 'Twitter / X', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="baloa-filter-pill" :class="{ 'active': techFilter === 'other' }" @click="setTechFilter('other')"><?php echo esc_html__( 'Adicionales', 'baloa-structure-auditor-seo' ); ?></button>
                    </div>

                    <!-- Tabla Técnica Desktop / Tablet -->
                    <div class="baloa-metatags-table-wrap">
                        <table class="baloa-metatags-table">
                            <thead>
                                <tr>
                                    <th style="width: 220px;"><?php echo esc_html__( 'Meta / Propiedad', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th><?php echo esc_html__( 'Valor Extraído', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 140px; text-align: right;"><?php echo esc_html__( 'Estado', 'baloa-structure-auditor-seo' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, idx) in filteredTechnicalMetas" :key="'tech-meta-' + idx">
                                    <tr>
                                        <td>
                                            <div class="baloa-metatags-prop-cell">
                                                <code class="baloa-metatags-prop-name" x-text="item.name"></code>
                                                <span class="baloa-metatags-cat-badge" x-text="item.categoryLabel"></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="baloa-metatags-val-cell" :class="{ 'is-empty': !item.value }" x-text="item.value || '<?php echo esc_js( __( 'No detectado en el HTML', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <span class="baloa-metatags-status-badge" :class="item.statusClass" x-text="item.status"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista de Tarjetas Apiladas para Mobile -->
                    <div class="baloa-metatags-mobile-cards">
                        <template x-for="(item, idx) in filteredTechnicalMetas" :key="'mob-meta-' + idx">
                            <div class="baloa-metatags-mob-item">
                                <div class="baloa-metatags-mob-header">
                                    <code class="baloa-metatags-prop-name" x-text="item.name"></code>
                                    <span class="baloa-metatags-status-badge" :class="item.statusClass" x-text="item.status"></span>
                                </div>
                                <div class="baloa-metatags-mob-val" :class="{ 'is-empty': !item.value }" x-text="item.value || '<?php echo esc_js( __( 'No detectado', 'baloa-structure-auditor-seo' ) ); ?>'"></div>
                            </div>
                        </template>
                    </div>

                </div>
            </div>
        </div>

        <!-- G. PÁGINA ANALIZADA (FOOTER DISCRETO) -->
        <div class="baloa-metatags-page-bar">
            <div class="baloa-metatags-page-left">
                <span class="baloa-metatags-page-label"><?php echo esc_html__( 'URL:', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="baloa-metatags-page-url" x-text="analyzedUrl">https://...</span>
            </div>
            <button type="button" class="baloa-metatags-page-btn" @click="openAnalyzedPage">
                <span><?php echo esc_html__( 'Abrir página', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            </button>
        </div>

    </div> <!-- /baloa-metatags-main-view -->

</div>
