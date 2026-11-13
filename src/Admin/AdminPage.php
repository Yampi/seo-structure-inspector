<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Admin\AdminPage
 * Admin page — analyze any URL or discover URLs from sitemap.
 */

namespace BaloaStructureAuditorSEO\Admin;

use BaloaStructureAuditorSEO\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) exit;

class AdminPage {

    public static function register_hooks(): void {
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_action( 'admin_menu', [ __CLASS__, 'add_dynamic_submenus' ], 20 );
        add_action( 'admin_menu', [ __CLASS__, 'add_readiness_page' ], 999 ); // Add hidden page
        add_action( 'admin_head', [ __CLASS__, 'hide_redundant_submenu' ] );
        add_action( 'after_plugin_row_baloa-structure-auditor-seo/baloa-structure-auditor-seo.php', [ __CLASS__, 'render_uninstall_warning' ], 10, 3 );
    }

    public static function hide_redundant_submenu(): void {
        echo '<style>#toplevel_page_baloa-structure-auditor-seo .wp-submenu li.wp-first-item { display: none !important; }</style>';
    }

    public static function add_menu(): void {
        add_menu_page(
            'Baloa Structure Auditor for SEO',
            'Baloa SEO',
            Capabilities::analyze(),
            'baloa-structure-auditor-seo',
            [ __CLASS__, 'render' ],
            'dashicons-search',
            30
        );

        add_submenu_page(
            'baloa-structure-auditor-seo',
            'Baloa Structure Auditor for SEO',
            __( 'SEO Auditor', 'baloa-structure-auditor-seo' ),
            Capabilities::analyze(),
            'baloa-structure-auditor-seo',
            [ __CLASS__, 'render' ]
        );
    }

    public static function add_dynamic_submenus(): void {
        $submenus = [
            'glossary' => [
                'parent_slug' => 'baloa-structure-auditor-seo',
                'page_title'  => __( 'Glosario SEO', 'baloa-structure-auditor-seo' ),
                'menu_title'  => __( 'Glosario', 'baloa-structure-auditor-seo' ),
                'capability'  => Capabilities::analyze(),
                'menu_slug'   => 'baloa-glossary',
                'callback'    => [ __CLASS__, 'render_glossary' ]
            ],
        ];

        if ( \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium() ) {
            $submenus['reversion'] = [
                'parent_slug' => 'baloa-structure-auditor-seo',
                'page_title'  => __( 'Control de Cambios', 'baloa-structure-auditor-seo' ),
                'menu_title'  => __( 'Control de Cambios', 'baloa-structure-auditor-seo' ),
                'capability'  => Capabilities::manage_settings(),
                'menu_slug'   => 'baloa-reversion',
                'callback'    => [ __CLASS__, 'render_reversion_page' ]
            ];
        }

        $submenus = apply_filters( 'baloa_structure_auditor_seo_admin_submenus', $submenus );

        foreach ( $submenus as $submenu ) {
            add_submenu_page(
                $submenu['parent_slug'],
                $submenu['page_title'],
                $submenu['menu_title'],
                $submenu['capability'],
                $submenu['menu_slug'],
                $submenu['callback']
            );
        }
    }

    public static function get_group_titles(): array {
        $groups = [
            'technical' => __( 'Auditoría Técnica', 'baloa-structure-auditor-seo' ),
            'content'   => __( 'Contenido & Semántica', 'baloa-structure-auditor-seo' ),
            'ai'        => __( 'IA & Respuesta', 'baloa-structure-auditor-seo' ),
            'authority' => __( 'Autoridad & Velocidad', 'baloa-structure-auditor-seo' ),
        ];

        return apply_filters( 'baloa_structure_auditor_seo_group_titles', $groups );
    }

    public static function get_primary_navigation(): array {
        $primary = [
            'resumen' => [
                'label' => __( 'Resumen', 'baloa-structure-auditor-seo' ),
                'icon'  => 'layout-dashboard',
            ],
            'problemas' => [
                'label' => __( 'Problemas', 'baloa-structure-auditor-seo' ),
                'icon'  => 'alert-triangle',
                'badge' => 'crit_count',
            ],
            'optimizar' => [
                'label' => __( 'Centro de Optimización', 'baloa-structure-auditor-seo' ),
                'icon'  => 'zap',
            ],
        ];

        return apply_filters( 'baloa_structure_auditor_seo_primary_navigation', $primary );
    }

    public static function get_core_modules(): array {
        return [
            'html' => [
                'id'          => 'html',
                'label'       => __( 'Estructura HTML', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Estructura HTML', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Jerarquía de encabezados, semántica y DOM', 'baloa-structure-auditor-seo' ),
                'group'       => 'technical',
                'icon'        => 'wrench',
            ],
            'metatags' => [
                'id'          => 'metatags',
                'label'       => __( 'Meta Tags & Social', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Meta Tags & Social', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Titles, descripciones y tarjetas de redes sociales', 'baloa-structure-auditor-seo' ),
                'group'       => 'technical',
                'icon'        => 'tag',
            ],
            'links' => [
                'id'          => 'links',
                'label'       => __( 'Enlaces', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Enlaces', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Conectividad interna, enlaces salientes y rotos', 'baloa-structure-auditor-seo' ),
                'group'       => 'technical',
                'icon'        => 'anchor',
            ],
            'images' => [
                'id'          => 'images',
                'label'       => __( 'Imágenes', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Imágenes', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Accesibilidad ALT, formatos modernos y estabilidad', 'baloa-structure-auditor-seo' ),
                'group'       => 'technical',
                'icon'        => 'image',
            ],
            'schema' => [
                'id'          => 'schema',
                'label'       => __( 'Schema & Entidades', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Schema & Entidades', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Marcado JSON-LD, tipos y grafo semántico', 'baloa-structure-auditor-seo' ),
                'group'       => 'content',
                'icon'        => 'link',
            ],
            'readability' => [
                'id'          => 'readability',
                'label'       => __( 'Legibilidad & UX', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Legibilidad & UX', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Claridad textual, longitud de frases y comprensión', 'baloa-structure-auditor-seo' ),
                'group'       => 'content',
                'icon'        => 'book-open',
            ],
            'aeo' => [
                'id'          => 'aeo',
                'label'       => __( 'Citabilidad & AEO', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Citabilidad & AEO', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Capacidad de respuesta para motores de IA y voz', 'baloa-structure-auditor-seo' ),
                'group'       => 'ai',
                'icon'        => 'file-text',
            ],
            'llms' => [
                'id'          => 'llms',
                'label'       => __( 'Visibilidad IA', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Visibilidad IA', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Protocolos llms.txt, robots de IA y presencia GEO', 'baloa-structure-auditor-seo' ),
                'group'       => 'ai',
                'icon'        => 'globe',
            ],
            'eeat' => [
                'id'          => 'eeat',
                'label'       => __( 'Confianza & E-E-A-T', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Confianza & E-E-A-T', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Autoría, transparencia y credibilidad editorial', 'baloa-structure-auditor-seo' ),
                'group'       => 'authority',
                'icon'        => 'shield-check',
            ],
            'cwv' => [
                'id'          => 'cwv',
                'label'       => __( 'Rendimiento & CWV', 'baloa-structure-auditor-seo' ),
                'name'        => __( 'Rendimiento & CWV', 'baloa-structure-auditor-seo' ),
                'description' => __( 'Core Web Vitals (LCP, CLS, INP) y velocidad de carga', 'baloa-structure-auditor-seo' ),
                'group'       => 'authority',
                'icon'        => 'zap',
            ],
        ];
    }

    public static function get_dashboard_navigation(): array {
        $core = self::get_core_modules();
        $nav_items = [
            'resumen' => [
                'label' => __( 'Resumen', 'baloa-structure-auditor-seo' ),
                'icon'  => 'layout-dashboard',
            ],
        ];

        foreach ( $core as $key => $mod ) {
            $nav_items[ $key ] = [
                'label'       => $mod['label'],
                'icon'        => $mod['icon'],
                'has_score'   => true,
                'description' => $mod['description'],
                'group'       => $mod['group'],
            ];
        }

        $nav_items['recommendations'] = [
            'label'         => __( 'Recomendaciones IA', 'baloa-structure-auditor-seo' ),
            'icon'          => 'sparkles',
            'has_score'     => true,
            'style'         => 'border-left: 2px dashed var(--accent-purple);',
            'badge_style'   => 'background: var(--accent-purple); color: #fff;',
            'badge_default' => '✨',
        ];

        return apply_filters( 'baloa_structure_auditor_seo_dashboard_navigation', $nav_items );
    }

    public static function render_glossary(): void {
        if ( ! Capabilities::user_can_analyze() ) {
            wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'baloa-structure-auditor-seo' ) );
        }

        \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'glossary-page' );
    }

    /**
     * Add hidden readiness checker page
     */
    public static function add_readiness_page(): void {
        add_submenu_page(
            null, // Hidden from menu
            'Baloa Structure Auditor for SEO Readiness',
            'Readiness',
            Capabilities::manage_settings(),
            'baloa-readiness',
            [ __CLASS__, 'render_readiness' ]
        );
    }

    public static function render(): void {
        if ( ! Capabilities::user_can_analyze() ) {
            wp_die(
                esc_html__( 'No tienes permisos para usar Baloa Structure Auditor for SEO. Se requiere poder editar entradas o administrar el sitio.', 'baloa-structure-auditor-seo' ),
                esc_html__( 'Permisos insuficientes', 'baloa-structure-auditor-seo' ),
                [ 'response' => 403 ]
            );
        }

        \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'admin-page' );
    }

    /**
     * Render readiness checker page
     */
    public static function render_readiness(): void {
        if ( ! Capabilities::user_can_manage_settings() ) {
            wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'baloa-structure-auditor-seo' ) );
        }

        $results = \BaloaStructureAuditorSEO\Core\ReadinessChecker::run();
        // Comprobaciones del entorno (no son checks de análisis): nombre visible en español.
        $readiness_labels = [
            'php_version'        => __( 'Versión de PHP', 'baloa-structure-auditor-seo' ),
            'wp_version'         => __( 'Versión de WordPress', 'baloa-structure-auditor-seo' ),
            'memory_limit'       => __( 'Límite de memoria', 'baloa-structure-auditor-seo' ),
            'max_execution_time' => __( 'Tiempo máximo de ejecución', 'baloa-structure-auditor-seo' ),
            'text_domain'        => __( 'Dominio de traducción', 'baloa-structure-auditor-seo' ),
            'translation_files'  => __( 'Archivos de traducción', 'baloa-structure-auditor-seo' ),
            'uninstall_exists'   => __( 'Archivo de desinstalación', 'baloa-structure-auditor-seo' ),
            'readme_exists'      => __( 'Archivo readme', 'baloa-structure-auditor-seo' ),
            'ssl_verify'         => __( 'Verificación SSL', 'baloa-structure-auditor-seo' ),
            'no_debug_outputs'   => __( 'Sin salidas de depuración', 'baloa-structure-auditor-seo' ),
            'ajax_nonce'         => __( 'Nonce en AJAX', 'baloa-structure-auditor-seo' ),
            'template_escaping'  => __( 'Escapado en plantillas', 'baloa-structure-auditor-seo' ),
            'cron_registered'    => __( 'Tarea programada (cron)', 'baloa-structure-auditor-seo' ),
        ];
        ?>
        <div class="wrap">
            <h1>Baloa Structure Auditor for SEO - Readiness Checker</h1>
            <p>System readiness check for plugin deployment.</p>

            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>Check Results</h2>
                <table class="widefat fixed" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Check</th>
                            <th>Status</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $results as $check => $result ) : ?>
                        <tr>
                            <td><?php echo esc_html( $readiness_labels[ $check ] ?? \BaloaStructureAuditorSEO\Core\CheckCatalog::display_name( (string) $check ) ); ?></td>
                            <td>
                                <?php
                                $icon = 'pass' === $result['status'] ? '✅' : ( 'warn' === $result['status'] ? '⚠️' : '❌' );
                                echo esc_html( $icon . ' ' . strtoupper( $result['status'] ) );
                                ?>
                            </td>
                            <td><?php echo esc_html( $result['message'] ); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p style="margin-top: 20px;">
                <em>Legend: ✅ Pass | ⚠️ Warning | ❌ Fail</em>
            </p>
        </div>
        <?php
    }



    public static function render_reversion_page(): void {
        if ( ! Capabilities::user_can_manage_settings() ) {
            wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'baloa-structure-auditor-seo' ) );
        }

        \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'reversion-page' );
    }

    /**
     * Renders a warning directly in the Plugins page list warning about data deletion upon uninstallation.
     */
    public static function render_uninstall_warning( string $plugin_file, array $plugin_data, string $status ): void {
        if ( ! Capabilities::user_can_manage_settings() ) {
            return;
        }
        ?>
        <tr class="active plugin-update-tr baloa-plugin-warning-tr" id="baloa-warning-row" data-slug="baloa-structure-auditor-seo">
            <td colspan="4" class="plugin-update colspanchange">
                <div class="notice inline notice-warning notice-alt" style="margin: 5px 20px 15px 20px; display: block; border-left-color: #f59e0b;">
                    <p style="font-size: 13px; font-weight: 500; margin: 0.5em 0;">
                        <span class="dashicons dashicons-warning" style="color: #f59e0b; vertical-align: text-bottom; margin-right: 5px; font-size: 18px; width: 18px; height: 18px;"></span>
                        <strong><?php esc_html_e( 'Atención:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'Si desinstalas y eliminas este plugin, todas las optimizaciones aplicadas (como meta descripciones, títulos alternativos, marcado JSON-LD y archivos llms.txt) se purgarán de forma permanente e irreversible de la base de datos.', 'baloa-structure-auditor-seo' ); ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-reversion' ) ); ?>"><?php esc_html_e( 'Gestionar correcciones y copias de seguridad', 'baloa-structure-auditor-seo' ); ?></a>
                    </p>
                </div>
            </td>
        </tr>
        <?php
    }
}