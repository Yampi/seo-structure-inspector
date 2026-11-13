<?php
/**
 * View template for EEAT (Experience, Expertise, Authoritativeness, Trustworthiness) module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Diagnostic and quality evaluation based on Google Search Quality Rater Guidelines.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-eeat" id="baloa-module-eeat-root" x-data="typeof baloaEEATModule === 'function' ? baloaEEATModule() : { criticalCount: 0, warningCount: 0, auditedCount: 0 }">


    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-eeat-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-eeat-skeleton baloa-eeat-skeleton-hero"></div>
        <div class="baloa-eeat-skeleton-grid">
            <div class="baloa-eeat-skeleton baloa-eeat-skeleton-card"></div>
            <div class="baloa-eeat-skeleton baloa-eeat-skeleton-card"></div>
            <div class="baloa-eeat-skeleton baloa-eeat-skeleton-card"></div>
            <div class="baloa-eeat-skeleton baloa-eeat-skeleton-card"></div>
        </div>
    </div>

    <!-- Error State -->
    <div class="baloa-eeat-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-eeat-error-icon" aria-hidden="true">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-eeat-error-content">
            <h3 class="baloa-eeat-error-title"><?php echo esc_html__( 'No pudimos analizar las señales E-E-A-T', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-eeat-error-desc"><?php echo esc_html__( 'Ocurrió un inconveniente al auditar los factores de autoría, experiencia y confianza en el contenido.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-eeat-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar análisis', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="baloa-eeat-error-tech" x-show="showErrorDetails" x-cloak style="margin-top:12px;">
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-eeat-main-view" x-show="!loading && !hasError">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="09_eeat" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(580, 50)">
                    <path d="M 60 10 L 115 28 C 115 90, 60 135, 60 135 C 60 135, 5 90, 5 28 Z" fill="#EFF6FF" stroke="#2563EB" stroke-width="3" filter="drop-shadow(0 10px 25px rgba(37,99,235,0.15))"/>
                    <path d="M 60 25 L 100 38 C 100 82, 60 118, 60 118 C 60 118, 20 82, 20 38 Z" fill="#FFFFFF"/>
                    <circle cx="60" cy="70" r="22" fill="#22C55E"/>
                    <path d="M 50 70 L 57 77 L 72 62" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                </g>
                <g transform="translate(770, 60)">
                    <rect x="0" y="0" width="270" height="200" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 8px 20px rgba(0,0,0,0.03))"/>
                    <polygon points="135,25 240,100 135,175 30,100" fill="none" stroke="#EFF6FF" stroke-width="2"/>
                    <polygon points="135,45 210,100 135,155 60,100" fill="none" stroke="#DBEAFE" stroke-width="1.5"/>
                    <polygon points="135,35 225,100 135,160 50,100" fill="#2563EB" fill-opacity="0.15" stroke="#2563EB" stroke-width="2.5"/>
                    <circle cx="135" cy="35" r="7" fill="#2563EB"/>
                    <rect x="90" y="5" width="90" height="18" rx="4" fill="#2563EB"/>
                    <text x="135" y="17" fill="#FFF" font-size="8.5" font-weight="900" text-anchor="middle">EXPERIENCE 88%</text>
                    <circle cx="225" cy="100" r="7" fill="#3B82F6"/>
                    <rect x="185" y="90" width="80" height="18" rx="4" fill="#3B82F6"/>
                    <text x="225" y="102" fill="#FFF" font-size="8" font-weight="900" text-anchor="middle">EXPERTISE 92%</text>
                    <circle cx="135" cy="160" r="7" fill="#22C55E"/>
                    <rect x="95" y="178" width="80" height="18" rx="4" fill="#22C55E"/>
                    <text x="135" y="190" fill="#FFF" font-size="8.5" font-weight="900" text-anchor="middle">TRUST 95%</text>
                    <circle cx="50" cy="100" r="7" fill="#60A5FA"/>
                    <rect x="5" y="90" width="85" height="18" rx="4" fill="#60A5FA"/>
                    <text x="47" y="102" fill="#FFF" font-size="8" font-weight="900" text-anchor="middle">AUTHORITY 84%</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'AUTORIDAD & CONFIANZA', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'E-E-A-T (Experiencia, Autoridad, Confianza)', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Señales de autoría verificada, políticas editoriales, certificados de transparencia y fuentes citadas.', 'baloa-structure-auditor-seo' ); ?>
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
                            <div class="metric-label"><?php echo esc_html__( 'Señales auditadas', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. LOS CUATRO PILARES (GRID SINTÉTICO) -->
        <div class="baloa-eeat-pillars-grid">
            <template x-for="pillar in pillars" :key="pillar.id">
                <div class="baloa-eeat-pillar-card" :class="pillar.statusInfo.cardClass" @click="openPillar(pillar.key)">
                    <div class="baloa-eeat-pillar-card-top">
                        <div class="baloa-eeat-pillar-letter-wrap">
                            <span class="baloa-eeat-pillar-letter" x-text="pillar.letter">E</span>
                            <span class="baloa-eeat-pillar-name" x-text="pillar.name"></span>
                        </div>
                        <span class="baloa-eeat-badge" :class="pillar.statusInfo.badgeClass" x-text="pillar.statusInfo.label"></span>
                    </div>

                    <div class="baloa-eeat-pillar-card-middle">
                        <span class="baloa-eeat-pillar-summary" x-text="pillar.statusInfo.summary"></span>
                        <p class="baloa-eeat-pillar-desc" x-text="pillar.desc"></p>
                    </div>

                    <div class="baloa-eeat-pillar-card-bottom">
                        <span class="baloa-eeat-pillar-count" x-text="pillar.checks.length + ' ' + (pillar.checks.length === 1 ? '<?php echo esc_js( __( 'factor auditado', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'factores auditados', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                        <span class="baloa-eeat-pillar-action-link">
                            <span><?php echo esc_html__( 'Ver detalle', 'baloa-structure-auditor-seo' ); ?></span>
                            <span aria-hidden="true">→</span>
                        </span>
                    </div>
                </div>
            </template>
        </div>

        <!-- C. PROBLEMAS PRIORITARIOS (ACTION FIRST) -->
        <div class="baloa-eeat-section">
            <div class="baloa-eeat-section-header">
                <div class="baloa-eeat-section-title-row">
                    <h2 class="baloa-eeat-section-title"><?php echo esc_html__( 'Aspectos que requieren atención', 'baloa-structure-auditor-seo' ); ?></h2>
                    <span class="baloa-eeat-count-badge" x-show="totalProblemsCount > 0" x-text="totalProblemsCount">0</span>
                </div>
                <p class="baloa-eeat-section-desc"><?php echo esc_html__( 'Debilidades de E-E-A-T que limitan la confiabilidad y respaldo de tu contenido.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>

            <!-- Lista de Problemas -->
            <div class="baloa-eeat-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="(p, idx) in priorityProblems" :key="'eeat-prob-' + idx + '-' + (p.id || idx)">
                    <div class="baloa-prob-row" :class="'sev-' + p.severity">
                        <div class="baloa-prob-main" @click="handleProblemClick(p)">
                            <div class="baloa-prob-icon-col">
                                <div class="baloa-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="admin ? admin.getSeverityIcon(p.severity, 18) : '⚠️'"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-info-col">
                                <div class="baloa-prob-title-row">
                                    <h3 class="baloa-prob-title" x-text="p.message"></h3>
                                    <span class="baloa-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                    <span class="baloa-prob-pillar-tag" x-text="p.pillarName"></span>
                                </div>
                                <div class="baloa-prob-meta-row">
                                    <span class="baloa-prob-summary-text" x-text="p.recommendation"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-action-col" @click.stop>
                                <button type="button" class="baloa-btn-action-dominant" @click="handleProblemClick(p)">
                                    <span><?php echo esc_html__( 'Revisar en pilar', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Estado Positivo (Sin Problemas) -->
            <div class="baloa-eeat-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-eeat-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-eeat-positive-text">
                    <h3><?php echo esc_html__( 'Señales E-E-A-T sólidas', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'Tu contenido demuestra excelentes estándares de autoría, pericia, autoridad y confianza.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- D. DETALLES POR PILAR (PROGRESSIVE DISCLOSURE - ACORDEONES) -->
        <div class="baloa-eeat-section">
            <div class="baloa-eeat-section-header">
                <div>
                    <h2 class="baloa-eeat-section-title"><?php echo esc_html__( 'Diagnóstico detallado por pilar', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-eeat-section-desc"><?php echo esc_html__( 'Explora cada factor de calidad evaluado según las directrices de Search Quality Raters de Google.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-eeat-accordions-group">
                <template x-for="pillar in pillars" :key="'acc-' + pillar.id">
                    <div class="baloa-eeat-accordion-card" :id="'baloa-eeat-accordion-' + pillar.key" :class="{ 'is-open': expandedPillars[pillar.key] }">
                        <button type="button" 
                                class="baloa-eeat-accordion-trigger" 
                                @click="togglePillar(pillar.key)"
                                :aria-expanded="expandedPillars[pillar.key]">
                            <div class="baloa-eeat-accordion-header-left">
                                <div class="baloa-eeat-accordion-icon-wrap" aria-hidden="true">
                                    <span class="baloa-eeat-pillar-letter" x-text="pillar.letter">E</span>
                                </div>
                                <div class="baloa-eeat-accordion-title-info">
                                    <div class="baloa-eeat-accordion-title-row">
                                        <h3 class="baloa-eeat-accordion-title" x-text="pillar.fullName"></h3>
                                        <span class="baloa-eeat-badge" :class="pillar.statusInfo.badgeClass" x-text="pillar.statusInfo.label"></span>
                                    </div>
                                    <p class="baloa-eeat-accordion-desc" x-text="pillar.desc"></p>
                                </div>
                            </div>
                            <div class="baloa-eeat-accordion-header-right">
                                <span class="baloa-eeat-accordion-count" x-text="pillar.checks.length + ' ' + (pillar.checks.length === 1 ? '<?php echo esc_js( __( 'check', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'checks', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                                <span class="baloa-eeat-accordion-arrow" :class="{ 'is-open': expandedPillars[pillar.key] }" aria-hidden="true">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                            </div>
                        </button>

                        <div class="baloa-eeat-accordion-body" x-show="expandedPillars[pillar.key]" x-cloak>
                            <template x-for="c in pillar.checks" :key="c.id">
                                <div class="baloa-eeat-check-item" :class="'sev-' + c.severity">
                                    <div class="baloa-eeat-check-icon" :class="'sev-' + c.severity" aria-hidden="true">
                                        <span x-show="c.severity === 'pass'"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                        <span x-show="c.severity === 'warning'"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-triangle', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                        <span x-show="c.severity === 'error' || c.severity === 'critical'"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                        <span x-show="c.severity === 'info'"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'star', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    </div>
                                    <div class="baloa-eeat-check-content">
                                        <div class="baloa-eeat-check-top">
                                            <span class="baloa-eeat-check-msg" x-text="c.message"></span>
                                            <span class="baloa-eeat-check-badge" :class="'sev-' + c.severity" x-text="c.severity === 'pass' ? '<?php echo esc_js( __( 'Correcto', 'baloa-structure-auditor-seo' ) ); ?>' : (c.severity === 'warning' ? '<?php echo esc_js( __( 'Advertencia', 'baloa-structure-auditor-seo' ) ); ?>' : (c.severity === 'info' ? '<?php echo esc_js( __( 'Informativo', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Crítico', 'baloa-structure-auditor-seo' ) ); ?>'))"></span>
                                        </div>

                                        <!-- Recomendación oficial del Analyzer -->
                                        <div class="baloa-eeat-check-rec" x-show="c.recommendation">
                                            <strong><?php echo esc_html__( 'Recomendación:', 'baloa-structure-auditor-seo' ); ?></strong>
                                            <span x-text="c.recommendation"></span>
                                        </div>

                                        <!-- Contexto / Metadata enriquecida -->
                                        <template x-if="getCheckContextDetails(c.id)">
                                            <div class="baloa-eeat-context-chip-row">
                                                <!-- Profundidad de contenido -->
                                                <template x-if="getCheckContextDetails(c.id).type === 'depth'">
                                                    <div style="display:flex; gap:6px;">
                                                        <span class="baloa-eeat-chip chip-active" x-text="getCheckContextDetails(c.id).words + ' <?php echo esc_js( __( 'palabras', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                                        <span class="baloa-eeat-chip" x-text="getCheckContextDetails(c.id).headings + ' <?php echo esc_js( __( 'subencabezados (H2-H4)', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                                    </div>
                                                </template>

                                                <!-- Citas externas de autoridad -->
                                                <template x-if="getCheckContextDetails(c.id).type === 'citations'">
                                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                                        <span class="baloa-eeat-chip chip-active" x-text="getCheckContextDetails(c.id).citations.length + ' <?php echo esc_js( __( 'fuente(s) de confianza citadas', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                                        <template x-for="(cit, cidx) in getCheckContextDetails(c.id).citations.slice(0, 3)" :key="'cit-' + cidx">
                                                            <span class="baloa-eeat-chip" x-text="cit"></span>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Enlaces SameAs -->
                                                <template x-if="getCheckContextDetails(c.id).type === 'sameas'">
                                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                                        <span class="baloa-eeat-chip chip-active" x-text="getCheckContextDetails(c.id).links.length + ' <?php echo esc_js( __( 'perfil(es) SameAs oficiales', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                                        <template x-for="(link, lidx) in getCheckContextDetails(c.id).links.slice(0, 3)" :key="'same-' + lidx">
                                                            <span class="baloa-eeat-chip" x-text="link"></span>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Señales de reviews -->
                                                <template x-if="getCheckContextDetails(c.id).type === 'reviews'">
                                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                                        <span class="baloa-eeat-chip" :class="getCheckContextDetails(c.id).schema ? 'chip-active' : 'chip-inactive'">
                                                            <span x-text="getCheckContextDetails(c.id).schema ? '✓ Review Schema' : '✕ Sin Review Schema'"></span>
                                                        </span>
                                                        <span class="baloa-eeat-chip" :class="getCheckContextDetails(c.id).stars ? 'chip-active' : 'chip-inactive'">
                                                            <span x-text="getCheckContextDetails(c.id).stars ? '✓ Valoraciones con estrellas' : '✕ Sin estrellas'"></span>
                                                        </span>
                                                        <span class="baloa-eeat-chip" :class="getCheckContextDetails(c.id).testimonials ? 'chip-active' : 'chip-inactive'">
                                                            <span x-text="getCheckContextDetails(c.id).testimonials ? '✓ Testimonios detectados' : '✕ Sin testimonios'"></span>
                                                        </span>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- E. PÁGINA ANALIZADA (FOOTER DISCRETO) -->
        <div class="baloa-eeat-page-bar">
            <div class="baloa-eeat-page-left">
                <span class="baloa-eeat-page-label"><?php echo esc_html__( 'URL:', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="baloa-eeat-page-url" x-text="analyzedUrl">https://...</span>
            </div>
            <button type="button" class="baloa-eeat-page-btn" @click="openAnalyzedPage">
                <span><?php echo esc_html__( 'Abrir página', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            </button>
        </div>

    </div> <!-- /baloa-eeat-main-view -->

</div>
