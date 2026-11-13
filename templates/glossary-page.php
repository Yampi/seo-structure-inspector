<?php
/**
 * Template: Glossary Page - Premium Dark Serif Theme
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$baloa_structure_auditor_seo_categories = \BaloaStructureAuditorSEO\Core\Bookman::get_categories();
$baloa_structure_auditor_seo_terms      = \BaloaStructureAuditorSEO\Core\Bookman::get_terms();
$baloa_structure_auditor_seo_theme = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'ui_theme', 'dark' );
?>

<div class="seoi-dashboard-root baloa-glossary-root" data-theme="<?php echo esc_attr( $baloa_structure_auditor_seo_theme ); ?>">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo' ) ); ?>" class="logo" style="text-decoration: none; color: inherit;">
            <div class="logo-icon" aria-hidden="true">
                <?php \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/mascot', [ 'size' => 36, 'class' => 'logo-mascot' ] ); ?>
            </div>
            <div class="logo-text">
                <strong>BALOA</strong>
                <span><?php echo esc_html__( 'Structure Auditor', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
        </a>

        <a class="nav-item active" href="#" data-glossary-cat="all">
            <span class="nav-left"><span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'book-open', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span> <?php echo esc_html__( 'Todos los campos', 'baloa-structure-auditor-seo' ); ?></span>
        </a>
        
        <div class="nav-divider"></div>

        <?php foreach ( $baloa_structure_auditor_seo_categories as $baloa_structure_auditor_seo_slug => $cat ) : ?>
            <a class="nav-item" href="#" data-glossary-cat="<?php echo esc_attr( $baloa_structure_auditor_seo_slug ); ?>">
                <span class="nav-left"><span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( $cat['icon'], [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span> <?php echo esc_html( $cat['name'] ); ?></span>
                <span class="score-badge" style="background: rgba(255,255,255,0.06); font-family: monospace; font-size: 11px;">
                    <?php 
                    $baloa_structure_auditor_seo_count = count( array_filter( $baloa_structure_auditor_seo_terms, function($t) use ($baloa_structure_auditor_seo_slug) { return $t['category'] === $baloa_structure_auditor_seo_slug; } ) );
                    echo esc_html( $baloa_structure_auditor_seo_count );
                    ?>
                </span>
            </a>
        <?php endforeach; ?>

        <div class="nav-divider"></div>

        <a class="nav-item" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo' ) ); ?>">
            <span class="nav-left"><span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'layout-dashboard', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span> <?php echo esc_html__( 'Resumen', 'baloa-structure-auditor-seo' ); ?></span>
        </a>
        <?php if ( \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium() ) : ?>
        <a class="nav-item" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-reversion' ) ); ?>">
            <span class="nav-left"><span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'rotate-ccw', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span> <?php echo esc_html__( 'Control de Cambios', 'baloa-structure-auditor-seo' ); ?></span>
        </a>
        <?php endif; ?>
        <a class="nav-item" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-settings' ) ); ?>">
            <span class="nav-left"><span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'gear', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span> <?php echo esc_html__( 'Configuración', 'baloa-structure-auditor-seo' ); ?></span>
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main">
        <!-- TOPBAR SEARCH -->
        <header class="topbar baloa-glossary-topbar">
            <div class="url-input-wrap baloa-glossary-search-wrap">
                <input id="baloa-glossary-search" class="url-input baloa-glossary-search-input" type="text" placeholder="<?php echo esc_attr__( '🔍 Buscar término, palabra clave o fuente (ej. alt, canonical, H1...)', 'baloa-structure-auditor-seo' ); ?>" />
            </div>
            <div class="topbar-meta baloa-glossary-topbar-meta">
                <?php echo esc_html( count( $baloa_structure_auditor_seo_terms ) ); ?> <?php echo esc_html__( 'campos auditados', 'baloa-structure-auditor-seo' ); ?>
            </div>
        </header>

        <div class="content baloa-glossary-content">
            <!-- HEADER HERO -->
            <div class="glossary-hero baloa-glossary-hero">
                <h1 class="baloa-glossary-hero-title"><?php echo esc_html__( 'Glosario Técnico de Inspección', 'baloa-structure-auditor-seo' ); ?></h1>
                <p class="baloa-glossary-hero-desc">
                    <?php echo esc_html__( 'Explora el significado riguroso de cada métrica y prueba que ejecuta nuestro analizador web. Consulta fuentes oficiales del sector y revisa ejemplos de maquetación correctos para mejorar tu visibilidad en buscadores y sistemas de IA.', 'baloa-structure-auditor-seo' ); ?>
                </p>
            </div>

            <!-- TERMS GRID -->
            <div class="glossary-grid baloa-glossary-grid" id="baloa-glossary-grid">
                <?php foreach ( $baloa_structure_auditor_seo_terms as $id => $term ) : ?>
                    <div class="glossary-card baloa-glossary-card" 
                         id="term-<?php echo esc_attr( $id ); ?>" 
                         data-id="<?php echo esc_attr( $id ); ?>"
                         data-category="<?php echo esc_attr( $term['category'] ); ?>"
                         data-search-content="<?php echo esc_attr( strtolower( $term['name'] . ' ' . $term['short_definition'] . ' ' . $term['full_definition'] . ' ' . $term['source_name'] . ' ' . $id ) ); ?>">
                        
                        <!-- CARD HEADER -->
                        <div class="card-head baloa-glossary-card-head">
                            <div class="baloa-glossary-card-head-left">
                                <span class="baloa-glossary-card-icon">
                                    <?php echo esc_html( $baloa_structure_auditor_seo_categories[$term['category']]['icon'] ?? '⚙️' ); ?>
                                </span>
                                <div>
                                    <h2 class="baloa-glossary-card-title"><?php echo esc_html( $term['name'] ); ?></h2>
                                    <span class="baloa-glossary-card-id"><?php echo esc_html__( 'ID:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $id ); ?></span>
                                </div>
                            </div>
                            
                            <div class="baloa-glossary-card-head-right">
                                <span class="baloa-glossary-cat-badge">
                                    <?php echo esc_html( $baloa_structure_auditor_seo_categories[$term['category']]['name'] ); ?>
                                </span>
                                <?php if ( ! empty( $term['source_name'] ) ) : ?>
                                    <a href="<?php echo esc_url( $term['source_url'] ); ?>" target="_blank" class="source-badge baloa-glossary-source-badge">
                                        <?php echo esc_html__( 'Fuente:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $term['source_name'] ); ?> ↗
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- CARD BODY -->
                        <div class="card-body-wrap baloa-glossary-card-body">
                            <!-- DEFINITIONS -->
                            <div class="definition-block">
                                <h4 class="baloa-glossary-section-label"><?php echo esc_html__( 'Definición y Concepto', 'baloa-structure-auditor-seo' ); ?></h4>
                                <div class="seosi-bookman-text">
                                    <strong><?php echo esc_html( $term['short_definition'] ); ?></strong>
                                    <p class="baloa-glossary-def-p"><?php echo esc_html( $term['full_definition'] ); ?></p>
                                </div>
                            </div>

                            <div class="why-block baloa-glossary-why-block">
                                <h4 class="baloa-glossary-why-label"><?php echo esc_html__( '¿Por qué es vital para SEO / IA?', 'baloa-structure-auditor-seo' ); ?></h4>
                                <p class="baloa-glossary-why-text">
                                    <?php echo esc_html( $term['why_it_matters'] ); ?>
                                </p>
                            </div>

                            <!-- VISUAL EXAMPLES (COLLAPSIBLE) -->
                            <div class="examples-collapsible baloa-glossary-examples-wrap">
                                <button type="button" class="btn-toggle-examples baloa-glossary-toggle-btn">
                                    <span>👁️ <?php echo esc_html__( 'Ver Ejemplos Código (Paso vs Fallo)', 'baloa-structure-auditor-seo' ); ?></span>
                                </button>

                                <div class="examples-panel baloa-glossary-examples-panel">
                                    <!-- BAD EXAMPLE -->
                                    <div class="baloa-glossary-example-bad-wrap">
                                        <div class="baloa-glossary-example-bad-label">
                                            ❌ <?php echo esc_html__( 'CÓDIGO INCORRECTO / MEJORABLE', 'baloa-structure-auditor-seo' ); ?>
                                        </div>
                                        <pre class="baloa-glossary-code-bad"><?php echo esc_html( $term['example_bad'] ); ?></pre>
                                    </div>

                                    <!-- GOOD EXAMPLE -->
                                    <div class="baloa-glossary-example-good-wrap">
                                        <div class="baloa-glossary-example-good-label">
                                            ✅ <?php echo esc_html__( 'ESTRUCTURA CORRECTA / OPTIMIZADA', 'baloa-structure-auditor-seo' ); ?>
                                        </div>
                                        <pre class="baloa-glossary-code-good"><?php echo esc_html( $term['example_good'] ); ?></pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- NO RESULTS STATE -->
            <div id="glossary-no-results" class="baloa-glossary-no-results">
                <span class="baloa-glossary-no-results-icon">🔍</span>
                <h3 class="baloa-glossary-no-results-title"><?php echo esc_html__( 'No se encontraron términos', 'baloa-structure-auditor-seo' ); ?></h3>
                <p class="baloa-glossary-no-results-desc"><?php echo esc_html__( 'Prueba con otra palabra clave o selecciona otra categoría en el menú lateral.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>
        </div>
    </div>
</div>
