<?php
/**
 * View template for LLMs & AI Visibility module.
 *
 * Follows the SaaS UI design system (Visual & Progress, Action First, Progressive Disclosure).
 * Evaluates technical readiness for AI discovery, llms.txt protocol, crawler access, and citation readiness.
 *
 * @package BaloaStructureAuditorSEO
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="baloa-module-llms" id="baloa-module-llms-root" x-data="typeof baloaLLMsModule === 'function' ? baloaLLMsModule() : { criticalCount: 0, warningCount: 0, auditedCount: 0 }">

    <!-- ═══════════════════════════════════════════════════
         1. BARRA DE CONTEXTO: PÁGINA ANALIZADA
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-llms-context-bar">
        <div class="baloa-llms-context-left">
            <span class="baloa-llms-context-label"><?php echo esc_html__( 'Página analizada:', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-llms-context-badge-wrap">
                <span class="baloa-llms-context-type">URL</span>
                <strong class="baloa-llms-context-title" x-text="analyzedUrlTitle || '<?php echo esc_js( __( 'Página actual', 'baloa-structure-auditor-seo' ) ); ?>'"></strong>
                <span class="baloa-llms-context-url" x-text="analyzedUrl" x-show="analyzedUrl"></span>
            </div>
        </div>
        <div class="baloa-llms-context-right">
            <span class="baloa-llms-tag-pill">
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'globe', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span x-text="currentDomain">tudominio.com</span>
            </span>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         2. ESTADOS DE CARGA Y ERROR / SIN DATOS
         ═══════════════════════════════════════════════════ -->
    <!-- Skeleton State -->
    <div class="baloa-llms-skeleton-wrap" x-show="loading" x-cloak style="display:none;">
        <div class="baloa-llms-skeleton baloa-llms-skeleton-hero"></div>
        <div class="baloa-llms-skeleton baloa-llms-skeleton-grid"></div>
        <div class="baloa-llms-skeleton baloa-llms-skeleton-issues"></div>
    </div>

    <!-- Error State -->
    <div class="baloa-llms-error-card" x-show="!loading && hasError" x-cloak style="display:none;">
        <div class="baloa-llms-error-icon">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <div class="baloa-llms-error-content">
            <h3 class="baloa-llms-error-title"><?php echo esc_html__( 'No pudimos analizar la visibilidad para IA', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="baloa-llms-error-desc" x-text="errorMessage || '<?php echo esc_js( __( 'Ocurrió un problema al inspeccionar los archivos de protocolo de IA. Revisa la conectividad del sitio.', 'baloa-structure-auditor-seo' ) ); ?>'"></p>
            <div class="baloa-llms-error-actions">
                <button type="button" class="btn btn-primary" @click="reanalyze"><?php echo esc_html__( 'Reintentar análisis', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </div>
    </div>

    <!-- Empty State (Sin análisis previo) -->
    <div class="baloa-llms-empty-card" x-show="!loading && !hasError && isPending" x-cloak style="display:none;">
        <div class="baloa-llms-empty-icon-wrap" aria-hidden="true">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'globe', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <h2 class="baloa-llms-empty-title"><?php echo esc_html__( 'Auditoría de Visibilidad IA', 'baloa-structure-auditor-seo' ); ?></h2>
        <p class="baloa-llms-empty-desc">
            <?php echo esc_html__( 'Descubre cómo está preparada tu web para ser encontrada, leída y citada por ChatGPT, Perplexity, Claude y Gemini.', 'baloa-structure-auditor-seo' ); ?>
        </p>
        <div class="baloa-llms-empty-action">
            <button type="button" class="btn btn-primary" @click="reanalyze">
                <span><?php echo esc_html__( 'Auditar visibilidad IA ahora', 'baloa-structure-auditor-seo' ); ?></span>
                <span aria-hidden="true">→</span>
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         3. VISTA PRINCIPAL (DATOS DISPONIBLES)
         ═══════════════════════════════════════════════════ -->
    <div class="baloa-llms-main-view" x-show="!loading && !hasError && !isPending">

                <!-- A. HERO DE ESTADO GENERAL -->
        <section class="bsa-hero" data-module="08_llms" aria-label="<?php echo esc_attr__( 'Resumen del módulo', 'baloa-structure-auditor-seo' ); ?>">
            <svg class="bsa-hero__canvas" viewBox="0 0 1080 320" fill="none" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <g opacity="0.5" stroke="#93C5FD" stroke-width="1">
                    <line x1="520" y1="160" x2="720" y2="260"/>
                    <line x1="720" y1="260" x2="1040" y2="160"/>
                    <line x1="720" y1="260" x2="720" y2="40"/>
                    <line x1="520" y1="160" x2="520" y2="40"/>
                    <line x1="1040" y1="160" x2="1040" y2="40"/>
                    <line x1="520" y1="40" x2="720" y2="40"/>
                    <line x1="720" y1="40" x2="1040" y2="40"/>
                </g>
                <g stroke="#60A5FA" stroke-width="1.5" opacity="0.8">
                    <line x1="620" y1="90" x2="720" y2="70"/>
                    <line x1="620" y1="90" x2="720" y2="130"/>
                    <line x1="620" y1="150" x2="720" y2="130"/>
                    <line x1="620" y1="150" x2="720" y2="190"/>
                    <line x1="620" y1="210" x2="720" y2="190"/>
                    <line x1="720" y1="70" x2="820" y2="100"/>
                    <line x1="720" y1="130" x2="820" y2="100"/>
                    <line x1="720" y1="130" x2="820" y2="160"/>
                    <line x1="720" y1="190" x2="820" y2="160"/>
                </g>
                <circle cx="620" cy="90" r="10" fill="#BFDBFE"/>
                <circle cx="620" cy="150" r="10" fill="#BFDBFE"/>
                <circle cx="620" cy="210" r="10" fill="#BFDBFE"/>
                <circle cx="720" cy="70" r="14" fill="#3B82F6" filter="drop-shadow(0 4px 10px rgba(59,130,246,0.3))"/>
                <circle cx="720" cy="130" r="16" fill="#2563EB" filter="drop-shadow(0 6px 14px rgba(37,99,235,0.4))"/>
                <circle cx="720" cy="190" r="14" fill="#3B82F6"/>
                <circle cx="820" cy="100" r="12" fill="#60A5FA"/>
                <circle cx="820" cy="160" r="12" fill="#60A5FA"/>
                <g transform="translate(880, 50)">
                    <rect x="0" y="0" width="160" height="210" rx="10" fill="#FFFFFF" stroke="#2563EB" stroke-width="1.8" filter="drop-shadow(0 10px 25px rgba(37,99,235,0.1))"/>
                    <rect x="0" y="0" width="160" height="34" rx="10" fill="#EFF6FF"/>
                    <rect x="12" y="8" width="80" height="18" rx="4" fill="#2563EB"/>
                    <text x="52" y="20" fill="#FFF" font-size="9" font-weight="900" text-anchor="middle">/llms.txt</text>
                    <circle cx="140" cy="17" r="5" fill="#22C55E"/>
                    <text x="14" y="54" fill="#2563EB" font-size="9.5" font-weight="800"># Title: Documentación</text>
                    <text x="14" y="70" fill="#64748B" font-size="8.5" font-weight="600">&gt; Resumen para IA</text>
                    <rect x="14" y="84" width="130" height="4" rx="2" fill="#E2E8F0"/>
                    <rect x="14" y="94" width="115" height="4" rx="2" fill="#E2E8F0"/>
                    <rect x="14" y="104" width="95" height="4" rx="2" fill="#E2E8F0"/>
                    <text x="14" y="126" fill="#0B1220" font-size="9" font-weight="800">## Secciones Clave</text>
                    <text x="14" y="142" fill="#3B82F6" font-size="8.5">- /docs/api.md</text>
                    <text x="14" y="156" fill="#3B82F6" font-size="8.5">- /docs/guia.md</text>
                    <g transform="translate(14, 172)">
                        <rect x="0" y="0" width="132" height="24" rx="5" fill="#ECFDF5"/>
                        <text x="66" y="15" fill="#22C55E" font-size="8.5" font-weight="900" text-anchor="middle">LLM-READY: 100% ✓</text>
                    </g>
                </g>
            </svg>
            <div class="bsa-hero__overlay"></div>
            <div class="bsa-hero__content">
                <div>
                    <span class="bsa-hero__badge"><?php echo esc_html__( 'VISIBILIDAD PARA MODELOS DE IA', 'baloa-structure-auditor-seo' ); ?></span>
                    <h1 class="bsa-hero__title"><?php echo esc_html__( 'Preparación para LLMs & llms.txt', 'baloa-structure-auditor-seo' ); ?></h1>
                    <p class="bsa-hero__description" x-text="heroSummaryText">
                        <?php echo esc_html__( 'Estructuración de contenido para ingesta por ChatGPT, Gemini, Claude, Perplexity y archivo llms.txt.', 'baloa-structure-auditor-seo' ); ?>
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
                            <div class="metric-num" x-text="auditedCount || 0">0</div>
                            <div class="metric-label"><?php echo esc_html__( 'Puntos evaluados', 'baloa-structure-auditor-seo' ); ?></div>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        

        <!-- B. ARCHIVOS DE PROTOCOLO IA (llms.txt y llms-full.txt) -->
        <div class="baloa-llms-section">
            <div class="baloa-llms-section-header">
                <div>
                    <h2 class="baloa-llms-section-title"><?php echo esc_html__( 'Archivos de Protocolo IA', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-llms-section-desc"><?php echo esc_html__( 'Estándar abierto para alimentar de forma estructurada a agentes y motores generativos.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-llms-files-grid">
                <!-- 1. Tarjeta llms.txt -->
                <div class="baloa-llms-file-card" :class="(llmsFound || llmsPublishedVirtually) ? 'status-pass' : 'status-warn'">
                    <div class="baloa-llms-file-header">
                        <div class="baloa-llms-file-icon">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-text', [ 'size' => 20 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <div class="baloa-llms-file-meta">
                            <h3 class="baloa-llms-file-name">/llms.txt</h3>
                            <span class="baloa-llms-file-status-badge" :class="(llmsFound || llmsPublishedVirtually) ? 'badge-pass' : 'badge-warn'" x-text="(llmsFound || llmsPublishedVirtually) ? '<?php echo esc_js( __( 'Detectado / Activo', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Ausente', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>
                    </div>

                    <p class="baloa-llms-file-desc">
                        <?php echo esc_html__( 'Documento resumen en Markdown ubicado en la raíz que orienta a los modelos de lenguaje sobre el propósito y contenidos clave de tu web.', 'baloa-structure-auditor-seo' ); ?>
                    </p>

                    <!-- Advertencia si existe archivo físico en disco -->
                    <div class="baloa-llms-physical-warning" x-show="hasPhysicalLlms" x-cloak>
                        <span class="warning-icon">⚠️</span>
                        <div class="warning-text">
                            <strong><?php echo esc_html__( 'Archivo físico detectado en la raíz', 'baloa-structure-auditor-seo' ); ?></strong>
                            <p><?php echo esc_html__( 'Existe un llms.txt estático en el servidor. Tu hosting lo servirá antes de la versión virtual de WordPress.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>

                    <!-- Toolbar de Acciones Tool-First -->
                    <div class="baloa-llms-file-actions">
                        <template x-if="!llmsFound && !llmsPublishedVirtually">
                            <button type="button" class="btn btn-sm btn-primary" @click="publishVirtualLlms('llms')" :disabled="publishingLlms">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span x-text="publishingLlms ? '<?php echo esc_js( __( 'Generando...', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Generar y Publicar Virtual', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </template>

                        <template x-if="llmsFound || llmsPublishedVirtually">
                            <div class="baloa-llms-live-toolbar">
                                <a :href="'/' + 'llms.txt'" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary">
                                    <span><?php echo esc_html__( 'Ver en vivo', 'baloa-structure-auditor-seo' ); ?></span>
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </a>
                                <button type="button" class="btn btn-sm btn-secondary" @click="editingLlms = !editingLlms">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'wrench', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <span x-text="editingLlms ? '<?php echo esc_js( __( 'Cerrar editor', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Editar contenido', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline" @click="publishVirtualLlms('llms')" :disabled="publishingLlms" :title="'<?php echo esc_attr__( 'Regenerar con datos actuales del sitio', 'baloa-structure-auditor-seo' ); ?>'">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'refresh-cw', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <span x-text="publishingLlms ? '...' : '<?php echo esc_js( __( 'Regenerar', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <!-- Editor en vivo expandible -->
                    <div class="baloa-llms-editor-box" x-show="editingLlms" x-cloak>
                        <div class="baloa-llms-editor-top">
                            <span class="editor-label"><?php echo esc_html__( 'Editor de /llms.txt en vivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                        <textarea class="baloa-llms-editor-textarea" x-model="customLlmsContent" rows="7" placeholder="# Site Name..."></textarea>
                        <div class="baloa-llms-editor-actions">
                            <button type="button" class="btn btn-sm btn-primary" @click="saveVirtualFile('llms')">
                                <?php echo esc_html__( 'Guardar cambios en vivo', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" @click="editingLlms = false">
                                <?php echo esc_html__( 'Cancelar', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Lista de Checks Estructurales (Si existe o publicado) -->
                    <div class="baloa-llms-structure-checks" x-show="llmsFound || llmsPublishedVirtually">
                        <template x-for="(chk, idx) in llmsStructureChecks" :key="'llms-chk-' + idx">
                            <div class="baloa-llms-chk-item" :class="chk.passed ? 'is-pass' : 'is-warn'">
                                <span class="chk-icon" x-text="chk.passed ? '✓' : '⚠️'"></span>
                                <span class="chk-label" x-text="chk.label"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Generador / Copiador de Plantilla (Si falta y no publicado) -->
                    <div class="baloa-llms-template-box" x-show="!llmsFound && !llmsPublishedVirtually">
                        <div class="baloa-llms-template-top">
                            <span class="template-label"><?php echo esc_html__( 'Plantilla sugerida para tu sitio:', 'baloa-structure-auditor-seo' ); ?></span>
                            <button type="button" class="btn btn-sm btn-secondary" @click="copyLlmsTemplate">
                                <span x-text="copiedTemplate ? '<?php echo esc_js( __( '¡Copiado!', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Copiar plantilla', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </div>
                        <textarea class="baloa-llms-template-textarea" readonly x-text="suggestedLlmsContent" @click="$event.target.select()"></textarea>
                        <span class="baloa-llms-template-help"><?php echo esc_html__( 'Haz clic en "Generar y Publicar Virtual" arriba para servirlo sin crear archivos.', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                </div>

                <!-- 2. Tarjeta llms-full.txt -->
                <div class="baloa-llms-file-card" :class="(llmsFullFound || llmsPublishedVirtually) ? 'status-pass' : 'status-info'">
                    <div class="baloa-llms-file-header">
                        <div class="baloa-llms-file-icon">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 20 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <div class="baloa-llms-file-meta">
                            <h3 class="baloa-llms-file-name">/llms-full.txt</h3>
                            <span class="baloa-llms-file-status-badge" :class="(llmsFullFound || llmsPublishedVirtually) ? 'badge-pass' : 'badge-info'" x-text="(llmsFullFound || llmsPublishedVirtually) ? '<?php echo esc_js( __( 'Detectado / Activo', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Opcional / No detectado', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                        </div>
                    </div>

                    <p class="baloa-llms-file-desc">
                        <?php echo esc_html__( 'Versión extendida con todo el contenido y documentación en Markdown completo. Permite a los LLMs procesar el sitio en una sola llamada.', 'baloa-structure-auditor-seo' ); ?>
                    </p>

                    <!-- Toolbar de Acciones llms-full.txt -->
                    <div class="baloa-llms-file-actions">
                        <template x-if="!llmsFullFound && !llmsPublishedVirtually">
                            <button type="button" class="btn btn-sm btn-primary" @click="publishVirtualLlms('llms-full')" :disabled="publishingLlmsFull">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span x-text="publishingLlmsFull ? '<?php echo esc_js( __( 'Generando...', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Generar y Publicar /llms-full.txt', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </template>

                        <template x-if="llmsFullFound || llmsPublishedVirtually">
                            <div class="baloa-llms-live-toolbar">
                                <a :href="'/' + 'llms-full.txt'" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary">
                                    <span><?php echo esc_html__( 'Ver en vivo', 'baloa-structure-auditor-seo' ); ?></span>
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </a>
                                <button type="button" class="btn btn-sm btn-secondary" @click="editingLlmsFull = !editingLlmsFull">
                                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'wrench', [ 'size' => 13 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <span x-text="editingLlmsFull ? '<?php echo esc_js( __( 'Cerrar editor', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Editar contenido', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <!-- Editor llms-full en vivo expandible -->
                    <div class="baloa-llms-editor-box" x-show="editingLlmsFull" x-cloak>
                        <div class="baloa-llms-editor-top">
                            <span class="editor-label"><?php echo esc_html__( 'Editor de /llms-full.txt en vivo:', 'baloa-structure-auditor-seo' ); ?></span>
                        </div>
                        <textarea class="baloa-llms-editor-textarea" x-model="customLlmsFullContent" rows="7" placeholder="# Site Full Documentation..."></textarea>
                        <div class="baloa-llms-editor-actions">
                            <button type="button" class="btn btn-sm btn-primary" @click="saveVirtualFile('llms-full')">
                                <?php echo esc_html__( 'Guardar cambios en vivo', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" @click="editingLlmsFull = false">
                                <?php echo esc_html__( 'Cancelar', 'baloa-structure-auditor-seo' ); ?>
                            </button>
                        </div>
                    </div>

                    <div class="baloa-llms-file-tip">
                        <span class="tip-icon">💡</span>
                        <span class="tip-text"><?php echo esc_html__( 'Recomendado para sitios de documentación, bases de conocimiento o blogs técnicos que buscan máxima citabilidad.', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- C. CRAWLERS DE IA (ROBOTS.TXT) -->
        <div class="baloa-llms-section">
            <div class="baloa-llms-section-header">
                <div>
                    <h2 class="baloa-llms-section-title"><?php echo esc_html__( 'Rastreadores y Crawlers de IA', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-llms-section-desc"><?php echo esc_html__( 'Permisos de acceso de los bots generativos más utilizados según tu robots.txt.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-llms-crawlers-card">
                <!-- Toolbar interactiva Tool-First -->
                <div class="baloa-llms-crawlers-toolbar">
                    <span class="baloa-llms-crawlers-hint"><?php echo esc_html__( 'Control directo sobre robots.txt virtual sin editar archivos del servidor.', 'baloa-structure-auditor-seo' ); ?></span>
                    <div class="baloa-llms-crawlers-actions">
                        <button type="button" class="btn btn-sm btn-primary" @click="allowAllAiCrawlers">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <span><?php echo esc_html__( 'Permitir Todos los Bots de IA', 'baloa-structure-auditor-seo' ); ?></span>
                        </button>
                        <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary">
                            <span><?php echo esc_html__( 'Ver robots.txt', 'baloa-structure-auditor-seo' ); ?></span>
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'external-link', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </div>

                <div class="baloa-llms-crawlers-grid">
                    <template x-for="bot in crawlersList" :key="bot.id">
                        <div class="baloa-llms-bot-pill" :class="'bot-' + bot.status">
                            <div class="bot-info">
                                <strong class="bot-name" x-text="bot.name"></strong>
                                <span class="bot-engine" x-text="bot.engine"></span>
                            </div>
                            <div class="bot-actions">
                                <span class="bot-status-tag" :class="'tag-' + bot.status" x-text="bot.statusLabel"></span>
                                <button type="button" 
                                        class="baloa-btn-crawler-toggle" 
                                        :class="bot.status === 'allowed' ? 'btn-toggle-block' : 'btn-toggle-allow'" 
                                        @click="toggleCrawler(bot.id, bot.status === 'allowed' ? 'Disallow' : 'Allow')" 
                                        :disabled="togglingCrawler === bot.id"
                                        :title="bot.status === 'allowed' ? '<?php echo esc_attr__( 'Bloquear este bot en robots.txt', 'baloa-structure-auditor-seo' ); ?>' : '<?php echo esc_attr__( 'Permitir este bot en robots.txt', 'baloa-structure-auditor-seo' ); ?>'">
                                    <span x-text="togglingCrawler === bot.id ? '...' : (bot.status === 'allowed' ? '<?php echo esc_js( __( 'Bloquear', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Permitir', 'baloa-structure-auditor-seo' ) ); ?>')"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Directivas robots sugeridas (si hay bots bloqueados) -->
                <div class="baloa-llms-robots-alert" x-show="hasBlockedCrawlers">
                    <div class="baloa-llms-robots-alert-header">
                        <span class="alert-icon">⚠️</span>
                        <div class="alert-info">
                            <strong><?php echo esc_html__( 'Directivas robots.txt sugeridas para habilitar IA:', 'baloa-structure-auditor-seo' ); ?></strong>
                            <p><?php echo esc_html__( 'Copia estas reglas o pulsa "Permitir Todos los Bots de IA" arriba para aplicarlas automáticamente.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="btn btn-sm btn-primary" @click="allowAllAiCrawlers">
                                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span><?php echo esc_html__( 'Aplicar en 1-Clic', 'baloa-structure-auditor-seo' ); ?></span>
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" @click="copyRobotsDirectives">
                                <span x-text="copiedDirectives ? '<?php echo esc_js( __( '¡Copiado!', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Copiar reglas', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            </button>
                        </div>
                    </div>
                    <textarea class="baloa-llms-directives-textarea" readonly x-text="suggestedRobotsDirectives" @click="$event.target.select()"></textarea>
                </div>
            </div>
        </div>

        <!-- D. CITATION READINESS (PREPARACIÓN PARA CITACIÓN EN IA) -->
        <div class="baloa-llms-section">
            <div class="baloa-llms-section-header">
                <div>
                    <h2 class="baloa-llms-section-title"><?php echo esc_html__( 'Preparación para Citación (Citation Readiness)', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-llms-section-desc"><?php echo esc_html__( 'Densidad de hechos, tablas y definiciones que facilitan que los LLMs extraigan respuestas directas.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <div class="baloa-llms-citation-card">
                <!-- Barra de progreso de citabilidad -->
                <div class="baloa-llms-citation-top">
                    <div class="citation-header-left">
                        <span class="citation-title"><?php echo esc_html__( 'Índice de Citabilidad Factual:', 'baloa-structure-auditor-seo' ); ?></span>
                        <strong class="citation-num" :class="citationScore >= 70 ? 'color-good' : 'color-warn'" x-text="citationScore + '%'">0%</strong>
                    </div>
                    <span class="citation-status-badge" :class="citationScore >= 70 ? 'badge-pass' : 'badge-warn'" x-text="citationScore >= 70 ? '<?php echo esc_js( __( 'Alta Citabilidad', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Margen de Mejora', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                </div>
                <div class="baloa-llms-progress-track">
                    <div class="baloa-llms-progress-fill" :style="'width: ' + citationScore + '%; background: ' + (citationScore >= 70 ? 'var(--green)' : 'var(--orange)')"></div>
                </div>

                <!-- Grid de Métricas de Densidad Informativa -->
                <div class="baloa-llms-density-grid">
                    <div class="baloa-llms-density-item">
                        <strong class="density-val" x-text="citationFacts">0</strong>
                        <span class="density-label"><?php echo esc_html__( 'Datos numéricos / Cifras', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                    <div class="baloa-llms-density-item">
                        <strong class="density-val" x-text="citationLists">0</strong>
                        <span class="density-label"><?php echo esc_html__( 'Listas estructuradas', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                    <div class="baloa-llms-density-item">
                        <strong class="density-val" x-text="citationTables">0</strong>
                        <span class="density-label"><?php echo esc_html__( 'Tablas de datos', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                    <div class="baloa-llms-density-item">
                        <strong class="density-val" x-text="citationDefs">0</strong>
                        <span class="density-label"><?php echo esc_html__( 'Definiciones directas', 'baloa-structure-auditor-seo' ); ?></span>
                    </div>
                </div>

                <!-- Extracto Factual de Muestra -->
                <div class="baloa-llms-sample-box" x-show="sampleDefinition">
                    <div class="sample-box-title">
                        <span>💬</span> <?php echo esc_html__( 'Extracto Factual Detectado para Citación:', 'baloa-structure-auditor-seo' ); ?>
                    </div>
                    <p class="sample-box-text" x-text="'&ldquo;' + sampleDefinition + '&rdquo;'"></p>
                </div>
            </div>
        </div>

        <!-- E. REQUIERE ATENCIÓN (PROBLEMAS DETECTADOS) -->
        <div class="baloa-llms-section">
            <div class="baloa-llms-section-header">
                <div>
                    <h2 class="baloa-llms-section-title"><?php echo esc_html__( 'Requiere atención', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="baloa-llms-section-desc"><?php echo esc_html__( 'Oportunidades de mejora para optimizar la visibilidad ante modelos de IA.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>

            <!-- Lista de Problemas -->
            <div class="baloa-llms-issues-list" x-show="priorityProblems.length > 0">
                <template x-for="(p, idx) in priorityProblems" :key="'llms-prob-' + idx + '-' + (p.id || idx)">
                    <div class="baloa-prob-row" :class="'sev-' + p.severity">
                        <div class="baloa-prob-main" @click="solveProblem(p)">
                            <div class="baloa-prob-icon-col">
                                <div class="baloa-prob-icon" :class="'sev-' + p.severity" aria-hidden="true">
                                    <span x-html="getSeverityIcon(p.severity)"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-info-col">
                                <div class="baloa-prob-title-row">
                                    <h3 class="baloa-prob-title" x-text="p.title"></h3>
                                    <span class="baloa-prob-badge" :class="'sev-' + p.severity" x-text="p.severityLabel"></span>
                                </div>
                                <div class="baloa-prob-meta-row">
                                    <span class="baloa-prob-summary-text" x-text="p.recommendation"></span>
                                </div>
                            </div>
                            <div class="baloa-prob-action-col" @click.stop>
                                <button type="button" class="baloa-btn-action-secondary" @click="solveProblem(p)">
                                    <span><?php echo esc_html__( 'Revisar', 'baloa-structure-auditor-seo' ); ?></span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="baloa-llms-issues-footer" x-show="totalProblemsCount > priorityProblems.length">
                    <button type="button" class="btn btn-secondary" @click="goToProblems">
                        <span><?php echo esc_html__( 'Ver todos los problemas', 'baloa-structure-auditor-seo' ); ?></span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>

            <!-- Estado Positivo (Sin Problemas) -->
            <div class="baloa-llms-positive-card" x-show="priorityProblems.length === 0">
                <div class="baloa-llms-positive-icon" aria-hidden="true">
                    <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-llms-positive-text">
                    <h3><?php echo esc_html__( 'Tu web está preparada para motores de IA', 'baloa-structure-auditor-seo' ); ?></h3>
                    <p><?php echo esc_html__( 'Los archivos de protocolo y permisos de rastreadores están correctamente configurados.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </div>
        </div>

        <!-- F. DETALLES TÉCNICOS (PROGRESSIVE DISCLOSURE) -->
        <div class="baloa-llms-section">
            <div class="baloa-llms-drawer">
                <button type="button" 
                        class="baloa-llms-drawer-btn" 
                        @click="toggleTechDetails" 
                        :aria-expanded="showTechDetails"
                        aria-controls="baloa-llms-tech-body">
                    <div class="baloa-llms-drawer-title-row">
                        <span class="baloa-llms-drawer-icon" aria-hidden="true">
                            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'file-code', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <div>
                            <span class="baloa-llms-drawer-title"><?php echo esc_html__( 'Detalles técnicos y registro de endpoints', 'baloa-structure-auditor-seo' ); ?></span>
                            <p class="baloa-llms-drawer-sub"><?php echo esc_html__( 'Consulta las respuestas HTTP directas de /llms.txt y /robots.txt.', 'baloa-structure-auditor-seo' ); ?></p>
                        </div>
                    </div>
                    <span class="baloa-llms-drawer-arrow" :class="{ 'is-open': showTechDetails }" aria-hidden="true">
                        <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </button>

                <div class="baloa-llms-drawer-body" 
                     id="baloa-llms-tech-body" 
                     x-show="showTechDetails" 
                     x-cloak 
                     style="display:none;">
                    
                    <div class="baloa-llms-tech-grid">
                        <div class="baloa-llms-tech-card">
                            <h4 class="baloa-llms-tech-card-title"><?php echo esc_html__( 'Endpoints Auditados', 'baloa-structure-auditor-seo' ); ?></h4>
                            <div class="baloa-llms-tech-row">
                                <span class="tech-lbl">/llms.txt:</span>
                                <code class="tech-val" x-text="llmsFound ? 'HTTP 200 OK' : 'HTTP 404 No encontrado'"></code>
                            </div>
                            <div class="baloa-llms-tech-row">
                                <span class="tech-lbl">/llms-full.txt:</span>
                                <code class="tech-val" x-text="llmsFullFound ? 'HTTP 200 OK' : 'HTTP 404 No encontrado'"></code>
                            </div>
                            <div class="baloa-llms-tech-row">
                                <span class="tech-lbl">/robots.txt:</span>
                                <code class="tech-val" x-text="robotsFound ? 'HTTP 200 OK' : 'HTTP 404 No encontrado'"></code>
                            </div>
                        </div>

                        <div class="baloa-llms-tech-card" x-show="llmsPreview">
                            <h4 class="baloa-llms-tech-card-title"><?php echo esc_html__( 'Vista Previa de llms.txt', 'baloa-structure-auditor-seo' ); ?></h4>
                            <pre class="baloa-llms-tech-pre" x-text="llmsPreview"></pre>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div> <!-- /baloa-llms-main-view -->

</div>
