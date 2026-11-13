<?php
/**
 * View template for Image module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Diagnostic image audit: ALT text, lazy loading, modern formats, CLS stability.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-images" id="baloa-module-images-root" x-data="typeof baloaImagesModule === 'function' ? baloaImagesModule() : { criticalCount: 0, warningCount: 0, auditedCount: 0, totalImages: 0 }">


    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA, ERROR Y VACÍO
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-images-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-images-skeleton baloa-images-skeleton-hero"></div>
        <div class="baloa-images-skeleton-grid">
            <div class="baloa-images-skeleton baloa-images-skeleton-card"></div>
            <div class="baloa-images-skeleton baloa-images-skeleton-card"></div>
            <div class="baloa-images-skeleton baloa-images-skeleton-card"></div>
            <div class="baloa-images-skeleton baloa-images-skeleton-card"></div>
        </div>
    </div>

    <!-- Error State -->
    <div class="baloa-images-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-images-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-images-error-content">
            <h3 class="baloa-images-error-title"><?php echo esc_html__( 'No pudimos analizar las imágenes', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-images-error-desc"><?php echo esc_html__( 'Ocurrió un problema al obtener los recursos gráficos de la URL analizada.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="baloa-images-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="toggleErrorDetails" x-show="errorMessage">
                    <span x-text="showErrorDetails ? '<?php echo esc_js( __( 'Ocultar detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver detalles técnicos', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </button>
            </div>
            <div class="baloa-images-error-tech" x-show="showErrorDetails" x-cloak style="margin-top:12px;">
                <code x-text="errorMessage"></code>
            </div>
        </div>
    </div>

    <!-- Empty State (No se encontraron imágenes) -->
    <div class="baloa-images-empty-card" x-show="!loading && !hasError && isEmpty" x-cloak style="display:none;">
        <div class="baloa-images-empty-icon" aria-hidden="true">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'image', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <h2 class="baloa-images-empty-title"><?php echo esc_html__( 'No se encontraron imágenes', 'baloa-structure-auditor-seo' ); ?></h2>
        <p class="baloa-images-empty-desc">
            <?php echo esc_html__( 'Esta página no contiene etiquetas <img> en su estructura HTML. No hay recursos que requieran auditoría de accesibilidad o carga diferida.', 'baloa-structure-auditor-seo' ); ?>
        </p>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (AUDITORÍA VISUAL)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-images-main-view" x-show="!loading && !hasError && !isEmpty">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="04_image" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g transform="translate(630, 40)">
                    <rect x="0" y="0" width="220" height="155" rx="12" fill="#FFFFFF" stroke="#2563EB" stroke-width="2" filter="drop-shadow(0 12px 28px rgba(37,99,235,0.08))"/>
                    <line x1="73" y1="0" x2="73" y2="155" stroke="#EFF6FF" stroke-width="1.5"/>
                    <line x1="146" y1="0" x2="146" y2="155" stroke="#EFF6FF" stroke-width="1.5"/>
                    <line x1="0" y1="51" x2="220" y2="51" stroke="#EFF6FF" stroke-width="1.5"/>
                    <line x1="0" y1="102" x2="220" y2="102" stroke="#EFF6FF" stroke-width="1.5"/>
                    <path d="M 12 24 L 12 12 L 24 12" stroke="#2563EB" stroke-width="3" fill="none"/>
                    <path d="M 196 12 L 208 12 L 208 24" stroke="#2563EB" stroke-width="3" fill="none"/>
                    <path d="M 12 131 L 12 143 L 24 143" stroke="#2563EB" stroke-width="3" fill="none"/>
                    <path d="M 196 143 L 208 143 L 208 131" stroke="#2563EB" stroke-width="3" fill="none"/>
                    <circle cx="150" cy="45" r="16" fill="#F59E0B" opacity="0.9"/>
                    <polygon points="30,125 85,60 135,110 165,80 200,125" fill="#BFDBFE"/>
                    <polygon points="75,125 125,70 165,110 190,85 210,125" fill="#60A5FA" opacity="0.95"/>
                    <g transform="translate(14, 120)">
                        <rect x="0" y="0" width="85" height="22" rx="4" fill="#ECFDF5" stroke="#22C55E" stroke-width="1"/>
                        <text x="42" y="14" fill="#22C55E" font-size="9" font-weight="800" text-anchor="middle">ALT TEXT: OK ✓</text>
                    </g>
                </g>
                <g transform="translate(875, 45)">
                    <rect x="0" y="0" width="165" height="150" rx="10" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5" filter="drop-shadow(0 6px 16px rgba(0,0,0,0.03))"/>
                    <text x="16" y="24" fill="#64748B" font-size="10" font-weight="700">FORMATO NEXT-GEN</text>
                    <text x="16" y="48" fill="#0B1220" font-size="10" font-weight="800">JPG (Original)</text>
                    <rect x="16" y="54" width="133" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="16" y="54" width="133" height="12" rx="3" fill="#EF4444" opacity="0.8"/>
                    <text x="120" y="63" fill="#FFF" font-size="8" font-weight="900">2.4 MB</text>
                    <text x="16" y="88" fill="#0B1220" font-size="10" font-weight="800">WebP (Optimizado)</text>
                    <rect x="16" y="94" width="133" height="12" rx="3" fill="#E2E8F0"/>
                    <rect x="16" y="94" width="38" height="12" rx="3" fill="#22C55E"/>
                    <text x="40" y="103" fill="#FFF" font-size="8" font-weight="900">320 KB</text>
                    <rect x="16" y="118" width="133" height="22" rx="5" fill="#EFF6FF" stroke="#2563EB" stroke-width="1"/>
                    <text x="82" y="132" fill="#2563EB" font-size="10" font-weight="900" text-anchor="middle">AHORRO: -86.6% 🔥</text>
                </g>
                <g transform="translate(630, 215)">
                    <rect x="0" y="0" width="410" height="40" rx="8" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1"/>
                    <text x="16" y="24" fill="#2563EB" font-size="11" font-weight="800">⚡ Lazy Loading Nativo</text>
                    <rect x="160" y="12" width="90" height="18" rx="4" fill="#ECFDF5"/>
                    <text x="205" y="24" fill="#22C55E" font-size="9" font-weight="800" text-anchor="middle">loading="lazy" ✓</text>
                    <rect x="260" y="12" width="135" height="18" rx="4" fill="#EFF6FF"/>
                    <text x="327" y="24" fill="#2563EB" font-size="9" font-weight="800" text-anchor="middle">Dimensiones width/height ✓</text>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'OPTIMIZACIÓN VISUAL & MEDIA', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Imágenes y Atributos Alt', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Auditoría de textos alternativos, compresión WebP/AVIF, dimensiones explícitas y carga diferida (lazy loading).', 'baloa-structure-auditor-seo' ); ?>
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
                            <div class="metric-num" x-text="totalImages || auditedCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Imágenes auditadas', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. PROBLEMAS PRIORITARIOS (REQUIERE ATENCIÓN) -->
        <div class="baloa-images-section">
            <div class="baloa-images-section-header">
                <div>
                    <h2 class="baloa-images-section-title"><?php echo esc_html__( 'Requiere atención', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-images-section-desc"><?php echo esc_html__( 'Incidencias detectadas en imágenes que afectan la accesibilidad, el rastreo o la velocidad.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Lista de Problemas (Máximo 3-5) -->
            <div class="baloa-images-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="p in priorityProblems" :key="p.id">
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
                                    <span class="baloa-prob-scope-tag" x-text="p.affectedScope"></span>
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

                <div class="baloa-images-issues-footer" x-show="totalProblemsCount > priorityProblems.length">
                    <button type="button" class="btn btn-secondary" @click="goToProblems">
                        <span><?php echo esc_html__( 'Ver todos los problemas', 'baloa-structure-auditor-seo' ); ?></span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>

            <!-- Estado Positivo (Sin Problemas) -->
            <div class="baloa-images-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-images-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-images-positive-text">
                    <h3><?php echo esc_html__( 'Todas las imágenes cumplen las comprobaciones actuales', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'No se encontraron problemas de texto alternativo ni incidencias críticas en los recursos visuales de esta página.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- C. GALERÍA / INVENTARIO VISUAL (IMAGEN PROTAGONISTA) -->
        <div class="baloa-images-section">
            <div class="baloa-images-section-header">
                <div>
                    <h2 class="baloa-images-section-title"><?php echo esc_html__( 'Imágenes de esta página', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-images-section-desc"><?php echo esc_html__( 'Inventario visual de recursos gráficos con su diagnóstico de optimización.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Barra de Filtros & Búsqueda -->
            <div class="baloa-images-toolbar">
                <div class="baloa-images-filter-pills" role="tablist">
                    <button type="button" class="baloa-filter-pill" :class="{ 'active': galleryFilter === 'all' }" @click="setGalleryFilter('all')">
                        <?php echo esc_html__( 'Todas', 'baloa-structure-auditor-seo' ); ?> (<span x-text="allImagesList.length">0</span>)
                    </button>
                    <button type="button" class="baloa-filter-pill" :class="{ 'active': galleryFilter === 'ok' }" @click="setGalleryFilter('ok')">
                        <?php echo esc_html__( 'Correctas', 'baloa-structure-auditor-seo' ); ?> (<span x-text="allImagesList.filter(i => !i.hasIssues).length">0</span>)
                    </button>
                    <button type="button" class="baloa-filter-pill" :class="{ 'active': galleryFilter === 'issues' }" @click="setGalleryFilter('issues')">
                        <?php echo esc_html__( 'Requieren atención', 'baloa-structure-auditor-seo' ); ?> (<span x-text="allImagesList.filter(i => i.hasIssues).length">0</span>)
                    </button>
                </div>

                <div class="baloa-images-search-wrap" x-show="allImagesList.length > 3">
                    <span class="search-icon" aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'search', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <input type="text" class="baloa-images-search-input" 
                           x-model="searchQuery" 
                           placeholder="<?php echo esc_attr__( 'Buscar imagen por nombre...', 'baloa-structure-auditor-seo' ); ?>" 
                           aria-label="<?php echo esc_attr__( 'Buscar imagen', 'baloa-structure-auditor-seo' ); ?>" />
                </div>
            </div>

            <!-- Cuadrícula de Tarjetas de Imagen -->
            <div class="baloa-images-grid" x-show="visibleImagesList.length > 0">
                <template x-for="(img, idx) in visibleImagesList" :key="'img-' + idx">
                    <div class="baloa-img-card" 
                         :class="{ 'has-critical': img.hasCritical, 'has-warning': img.hasIssues && !img.hasCritical }"
                         @click="openImageDetail(img)"
                         tabindex="0"
                         role="button"
                         :aria-label="'Ver detalle de ' + img.filename">
                        
                        <!-- Thumbnail Preview -->
                        <div class="baloa-img-thumb-wrap">
                            <img :src="img.src" 
                                 :alt="'Vista previa de ' + img.filename" 
                                 loading="lazy" 
                                 class="baloa-img-thumb"
                                 @error="$el.style.opacity = '0.35'" />
                            <span class="baloa-img-format-tag" x-text="img.extension"></span>
                            <span class="baloa-img-status-tag" :class="img.statusClass" x-text="img.statusBadge"></span>
                        </div>

                        <!-- Card Body -->
                        <div class="baloa-img-body">
                            <span class="baloa-img-name" :title="img.filename" x-text="img.filename"></span>
                            
                            <!-- Status Chips -->
                            <div class="baloa-img-chips-row">
                                <!-- ALT Chip -->
                                <span class="baloa-img-chip" :class="img.hasAltOk ? 'is-pass' : (img.isMissingAlt ? 'is-crit' : 'is-warn')" x-text="img.hasAltOk ? '✓ ALT' : (img.isMissingAlt ? '✕ Sin ALT' : '⚠ ALT vacío')"></span>
                                
                                <!-- Lazy Chip -->
                                <span class="baloa-img-chip" :class="img.isLazyOk ? 'is-pass' : 'is-warn'" x-text="img.isLazyOk ? '✓ Lazy' : '⚠ Sin lazy'"></span>
                                
                                <!-- Modern Format Chip -->
                                <span class="baloa-img-chip" :class="img.isModernFormat ? 'is-pass' : 'is-warn'" x-text="img.isModernFormat ? '✓ Moderno' : img.extension"></span>
                            </div>
                        </div>

                    </div>
                </template>
            </div>

            <!-- Búsqueda sin resultados -->
            <div class="baloa-images-empty-search" x-show="visibleImagesList.length === 0 && searchQuery">
                <p><?php echo esc_html__( 'No se encontraron imágenes que coincidan con la búsqueda.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>

            <!-- Footer Paginación Progresiva -->
            <div class="baloa-images-gallery-footer" x-show="filteredImagesList.length > 8">
                <button type="button" class="btn btn-secondary" @click="toggleShowAllImages">
                    <span x-text="showAllImages ? '<?php echo esc_js( __( 'Mostrar menos', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ver todas las imágenes', 'baloa-structure-auditor-seo' ) ); ?> (' + filteredImagesList.length + ')'"></span>
                </button>
            </div>
        </div>

        <!-- D. INFORMACIÓN PRO (OPORTUNIDADES DE OPTIMIZACIÓN) -->
        <template x-if="proDetails">
            <div class="baloa-images-section">
                <div class="baloa-images-section-header">
                    <div class="baloa-images-section-title-row">
                        <h2 class="baloa-images-section-title"><?php echo esc_html__( 'Oportunidades de optimización avanzadas', 'baloa-structure-auditor-seo' ); ?></h2>
                        <span class="baloa-pro-pill">PRO</span>
                    </div>
                    <p class="baloa-images-section-desc"><?php echo esc_html__( 'Métricas de estabilidad visual (CLS) y semántica de atributos ALT.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>

                <div class="baloa-images-pro-grid">
                    <!-- 1. Prevención CLS -->
                    <div class="baloa-images-pro-card">
                        <div class="baloa-images-pro-top">
                            <span class="baloa-images-pro-label"><?php echo esc_html__( 'Estabilidad Visual (Prevención CLS)', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-link-pill" :class="proDetails.isClsSafe ? 'status-pass' : 'status-warn'" x-text="proDetails.withDimensions + '/' + proDetails.total + ' con dimensiones'"></span>
                        </div>
                        <p class="baloa-images-pro-desc">
                            <?php echo esc_html__( 'Declarar width y height en cada <img> reserva el espacio adecuado antes de descargar la imagen, evitando saltos visuales durante la carga.', 'baloa-structure-auditor-seo' ); ?>
                        </p>
                        <div class="baloa-images-bar-track">
                            <div class="baloa-images-bar-fill" :class="proDetails.isClsSafe ? 'bar-cls' : 'bar-warn'" :style="'width: ' + proDetails.dimsPercent + '%'"></div>
                        </div>
                    </div>

                    <!-- 2. Semántica ALT -->
                    <div class="baloa-images-pro-card">
                        <div class="baloa-images-pro-top">
                            <span class="baloa-images-pro-label"><?php echo esc_html__( 'Calidad Semántica de Textos ALT', 'baloa-structure-auditor-seo' ); ?></span>
                            <span class="baloa-link-pill" :class="proDetails.stuffedAlts === 0 ? 'status-pass' : 'status-warn'" x-text="proDetails.stuffedAlts === 0 ? '<?php echo esc_js( __( 'Natural', 'baloa-structure-auditor-seo' ) ); ?>' : proDetails.stuffedAlts + ' <?php echo esc_js( __( 'sobreoptimizados', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>
                        <p class="baloa-images-pro-desc">
                            <?php echo esc_html__( 'Los textos alternativos deben describir el contenido gráfico de forma concisa y natural, evitando acumulación artificial de palabras clave.', 'baloa-structure-auditor-seo' ); ?>
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <!-- E. DETALLES TÉCNICOS (COLLAPSIBLE DRAWER) -->
        <div class="baloa-images-section">
            <div class="baloa-images-drawer">
                <button type="button" 
                        class="baloa-images-drawer-btn" 
                        @click="toggleTechDetails" 
                        :aria-expanded="showTechDetails"
                        aria-controls="baloa-images-tech-body">
                    <div class="baloa-images-drawer-title-row">
                        <span class="baloa-images-drawer-icon" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <div>
                            <span class="baloa-images-drawer-title"><?php echo esc_html__( 'Detalles técnicos y registro de imágenes', 'baloa-structure-auditor-seo' ); ?></span>
                            <p class="baloa-images-drawer-sub"><?php echo esc_html__( 'Registro exhaustivo de URLs extraídas, atributos detectados y formato.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <div class="baloa-images-drawer-right">
                        <span class="baloa-images-count-pill" x-text="allTechnicalImages.length + ' <?php echo esc_js( __( 'imágenes', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        <span class="baloa-images-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                    </div>
                </button>

                <div class="baloa-images-drawer-body" 
                     id="baloa-images-tech-body" 
                     x-show="showTechDetails" 
                     x-cloak 
                     style="display:none;">
                    
                    <div class="baloa-images-table-wrap">
                        <table class="baloa-images-table">
                            <thead>
                                <tr>
                                    <th style="width: 220px;"><?php echo esc_html__( 'Nombre de Archivo', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th><?php echo esc_html__( 'URL de Origen (src)', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 80px;"><?php echo esc_html__( 'Formato', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 100px;"><?php echo esc_html__( 'ALT', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 100px;"><?php echo esc_html__( 'Lazy Loading', 'baloa-structure-auditor-seo' ); ?></th>
                                    <th style="width: 110px; text-align: right;"><?php echo esc_html__( 'Estado', 'baloa-structure-auditor-seo' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, idx) in allTechnicalImages" :key="'tech-' + idx">
                                    <tr @click="openImageDetail(item)" style="cursor: pointer;">
                                        <td>
                                            <strong x-text="item.filename"></strong>
                                        </td>
                                        <td>
                                            <code style="font-size: 11px; overflow-wrap: anywhere; word-break: break-all;" x-text="item.src"></code>
                                        </td>
                                        <td>
                                            <span class="baloa-img-format-tag" style="position:static;" x-text="item.extension"></span>
                                        </td>
                                        <td>
                                            <span class="baloa-img-chip" :class="item.hasAltOk ? 'is-pass' : 'is-crit'" x-text="item.hasAltOk ? 'Presente' : 'Ausente'"></span>
                                        </td>
                                        <td>
                                            <span class="baloa-img-chip" :class="item.isLazyOk ? 'is-pass' : 'is-warn'" x-text="item.isLazyOk ? 'Lazy' : 'Eager'"></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <span class="baloa-broken-status-badge" :class="item.statusClass" x-text="item.statusBadge"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>

        <!-- F. PÁGINA ANALIZADA (FOOTER DISCRETO) -->
        <div class="baloa-images-page-bar">
            <div class="baloa-images-page-left">
                <span class="baloa-images-page-label"><?php echo esc_html__( 'URL:', 'baloa-structure-auditor-seo' ); ?></span>
                <span class="baloa-images-page-url" x-text="analyzedUrl">https://...</span>
            </div>
            <button type="button" class="baloa-images-page-btn" @click="openAnalyzedPage">
                <span><?php echo esc_html__( 'Abrir página', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            </button>
        </div>

    </div> <!-- /baloa-images-main-view -->

    <!-- ═══════════════════════════════════════════════════
         4. FICHA DE DETALLE DE IMAGEN (MODAL / INSPECTOR)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-images-detail-modal-backdrop" 
         x-show="selectedImage" 
         x-cloak 
         @click.self="closeImageDetail"
         @keydown.escape.window="closeImageDetail"
         style="display:none;">
        <div class="baloa-images-detail-card" role="dialog" aria-modal="true" aria-labelledby="baloa-img-detail-title">
            <div class="baloa-images-detail-head">
                <h3 class="baloa-images-detail-title" id="baloa-img-detail-title">
                    <span aria-hidden="true">🖼️</span>
                    <?php echo esc_html__( 'Detalle de la imagen', 'baloa-structure-auditor-seo' ); ?>
                </h3>
                <button type="button" class="baloa-images-detail-close-btn" @click="closeImageDetail" aria-label="<?php echo esc_attr__( 'Cerrar detalle', 'baloa-structure-auditor-seo' ); ?>">&times;</button>
            </div>
            <template x-if="selectedImage">
                <div class="baloa-images-detail-body">
                    <!-- Preview -->
                    <div class="baloa-detail-preview-box">
                        <img :src="selectedImage.src" :alt="'Detalle de ' + selectedImage.filename" class="baloa-detail-preview-img" />
                    </div>

                    <!-- Fields -->
                    <div class="baloa-detail-fields-grid">
                        <div class="baloa-detail-field is-full">
                            <span class="baloa-detail-label"><?php echo esc_html__( 'Nombre de Archivo & URL', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="baloa-detail-val-row">
                                <div class="baloa-detail-val is-mono" x-text="selectedImage.src"></div>
                                <button type="button" class="btn btn-secondary btn-sm" @click="copyImageUrl(selectedImage.src)">
                                    <span x-text="copiedFeedback ? '<?php echo esc_js( __( '¡Copiado!', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Copiar', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                </button>
                            </div>
                        </div>

                        <div class="baloa-detail-field">
                            <span class="baloa-detail-label"><?php echo esc_html__( 'Texto Alternativo (ALT)', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="baloa-detail-val" :class="{ 'text-red': selectedImage.isMissingAlt, 'text-orange': selectedImage.isEmptyAlt }" x-text="selectedImage.hasAltOk ? '✓ Presente' : (selectedImage.isMissingAlt ? '✕ Atributo ALT ausente' : '⚠ ALT vacío')"></div>
                        </div>

                        <div class="baloa-detail-field">
                            <span class="baloa-detail-label"><?php echo esc_html__( 'Carga Diferida (Lazy Loading)', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="baloa-detail-val" :class="{ 'text-orange': selectedImage.isNoLazy }" x-text="selectedImage.isLazyOk ? '✓ loading=\"lazy\"' : '⚠ Carga inmediata (Eager)'"></div>
                        </div>

                        <div class="baloa-detail-field">
                            <span class="baloa-detail-label"><?php echo esc_html__( 'Formato de Imagen', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="baloa-detail-val" x-text="selectedImage.extension + (selectedImage.isModernFormat ? ' (Moderno)' : ' (Formato tradicional)')"></div>
                        </div>

                        <div class="baloa-detail-field">
                            <span class="baloa-detail-label"><?php echo esc_html__( 'Nombre de Archivo', 'baloa-structure-auditor-seo' ); ?></span>
                            <div class="baloa-detail-val" :class="{ 'text-orange': selectedImage.isGenericName }" x-text="selectedImage.isGenericName ? '⚠ Nombre genérico detectado' : '✓ Nombre descriptivo'"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

</div>
