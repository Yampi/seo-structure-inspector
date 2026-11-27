<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\Plugin
 * Main bootstrap class for Baloa Structure Auditor for SEO.
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Core\Contracts\LicenseProviderInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

class Plugin {

    private static $instance = null;
    private ?LicenseProviderInterface $license_provider = null;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Set the license provider implementation.
     *
     * @param LicenseProviderInterface $provider The licensing provider.
     */
    public function set_license_provider( LicenseProviderInterface $provider ): void {
        $this->license_provider = $provider;
    }

    /**
     * Get the active license provider.
     *
     * The PRO add-on overrides the default FreeLicenseProvider via
     * the `baloa_structure_auditor_seo_license_provider` filter on plugins_loaded.
     *
     * @return LicenseProviderInterface The licensing provider instance.
     */
    public function get_license(): LicenseProviderInterface {
        if ( null === $this->license_provider ) {
            $default = new \BaloaStructureAuditorSEO\Infrastructure\Licensing\FreeLicenseProvider();
            $this->license_provider = apply_filters( 'baloa_structure_auditor_seo_license_provider', $default );
        }
        return $this->license_provider;
    }

    public function init(): void {
        // Reserved for future lightweight init if needed.
    }

    public function enqueue_admin_assets( string $hook ): void {
        if ( ! Capabilities::user_can_analyze() ) {
            return;
        }

        $context = self::resolve_asset_context( $hook );
        if ( null === $context ) {
            return;
        }

        self::enqueue_context_styles( $context );
        self::enqueue_alpine_and_admin_scripts();
        self::enqueue_context_scripts( $context );

        wp_localize_script( 'baloa-structure-auditor-seo-admin', 'BALOA', self::build_localized_data( $context ) );
    }

    private static function resolve_asset_context( string $hook ): ?array {
        $is_dashboard = ( 'toplevel_page_baloa-structure-auditor-seo' === $hook );
        $is_glossary  = str_contains( $hook, 'baloa-glossary' );
        $is_settings  = str_contains( $hook, 'baloa-settings' );
        $is_reversion = str_contains( $hook, 'baloa-reversion' );
        $is_editor    = in_array( $hook, [ 'post.php', 'post-new.php' ], true );

        if ( ! $is_dashboard && ! $is_editor && ! $is_glossary && ! $is_settings && ! $is_reversion ) {
            return null;
        }

        return compact( 'is_dashboard', 'is_glossary', 'is_settings', 'is_reversion', 'is_editor' );
    }

    private static function enqueue_context_styles( array $ctx ): void {
        if ( $ctx['is_editor'] ) {
            wp_enqueue_style( 'baloa-structure-auditor-seo-admin', BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin.css', [], BALOA_STRUCTURE_AUDITOR_SEO_VERSION );
        }
        if ( $ctx['is_dashboard'] || $ctx['is_glossary'] || $ctx['is_settings'] || $ctx['is_reversion'] ) {
            $dash_url = BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin-dashboard/';
            $dash_dir = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/admin-dashboard/';
            wp_enqueue_style( 'baloa-dashboard-layout', $dash_url . 'layout.css', [], filemtime( $dash_dir . 'layout.css' ) );
            wp_enqueue_style( 'baloa-dashboard-components', $dash_url . 'components.css', [ 'baloa-dashboard-layout' ], filemtime( $dash_dir . 'components.css' ) );
            wp_enqueue_style( 'baloa-dashboard-pages', $dash_url . 'pages.css', [ 'baloa-dashboard-components' ], filemtime( $dash_dir . 'pages.css' ) );
        }
    }

    private static function enqueue_alpine_and_admin_scripts(): void {
        wp_enqueue_script( 'alpinejs', BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/js/alpine.min.js', [], '3.14.1', false );
        add_filter( 'script_loader_tag', static function ( $tag, $handle ) {
            if ( 'alpinejs' === $handle && ! str_contains( $tag, 'defer' ) ) {
                return str_replace( ' src=', ' defer src=', $tag );
            }
            return $tag;
        }, 10, 2 );

        $admin_js_dir = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/admin.js';
        $icons_js_dir = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/admin-icons.js';
        $admin_ver    = file_exists( $admin_js_dir ) ? (string) filemtime( $admin_js_dir ) : BALOA_STRUCTURE_AUDITOR_SEO_VERSION;
        $icons_ver    = file_exists( $icons_js_dir ) ? (string) filemtime( $icons_js_dir ) : BALOA_STRUCTURE_AUDITOR_SEO_VERSION;

        wp_enqueue_script( 'baloa-structure-auditor-seo-admin', BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin.js', [ 'alpinejs' ], $admin_ver, true );
        wp_enqueue_script( 'baloa-admin-icons', BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin-icons.js', [ 'baloa-structure-auditor-seo-admin' ], $icons_ver, true );
    }

    private static function enqueue_context_scripts( array $ctx ): void {
        $is_premium = self::get_instance()->get_license()->is_premium();

        if ( $is_premium && ( $ctx['is_dashboard'] || $ctx['is_editor'] ) ) {
            self::enqueue_script( 'baloa-admin-autofix', 'admin-autofix.js', [ 'baloa-structure-auditor-seo-admin' ] );
        }

        if ( $ctx['is_dashboard'] ) {
            self::enqueue_dashboard_scripts( $is_premium );
        }

        self::enqueue_page_specific_scripts( $ctx );
    }

    private static function enqueue_dashboard_scripts( bool $is_premium ): void {
        $deps = [ 'baloa-structure-auditor-seo-admin', 'baloa-admin-icons' ];
        self::enqueue_script( 'baloa-admin-hero-visual', 'admin-hero-visual.js', $deps );
        $deps[] = 'baloa-admin-hero-visual';

        foreach ( [ 'baloa-admin-dashboard', 'baloa-admin-problems', 'baloa-admin-module', 'baloa-admin-optimizer', 'baloa-admin-sitemap', 'baloa-admin-social', 'baloa-admin-seostructure', 'baloa-admin-metatags', 'baloa-admin-schema', 'baloa-admin-readability', 'baloa-admin-links', 'baloa-admin-images', 'baloa-admin-aeo', 'baloa-admin-eeat', 'baloa-admin-llms', 'baloa-admin-cwv' ] as $handle ) {
            $file = str_replace( 'baloa-', '', $handle );
            self::enqueue_script( $handle, $file . '.js', $deps );
        }

        self::enqueue_script( 'baloa-admin-ai', 'admin-ai.js', $deps );

        if ( $is_premium ) {
            self::enqueue_script( 'baloa-admin-entities', 'admin-entities.js', $deps );
            self::enqueue_script( 'baloa-admin-competitors', 'admin-competitors.js', $deps );
        }
    }

    private static function enqueue_page_specific_scripts( array $ctx ): void {
        if ( $ctx['is_settings'] ) {
            self::enqueue_script( 'baloa-admin-settings', 'admin-settings.js', [ 'alpinejs' ] );
        }
        if ( $ctx['is_glossary'] ) {
            self::enqueue_script( 'baloa-admin-glossary', 'admin-glossary.js', [ 'alpinejs' ] );
        }
        if ( $ctx['is_reversion'] ) {
            self::enqueue_script( 'baloa-admin-reversion', 'admin-reversion.js', [ 'alpinejs' ] );
        }
    }

    private static function enqueue_script( string $handle, string $file, array $deps ): void {
        $file_path = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/' . $file;
        $version   = file_exists( $file_path ) ? (string) filemtime( $file_path ) : BALOA_STRUCTURE_AUDITOR_SEO_VERSION;
        wp_enqueue_script( $handle, BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/' . $file, $deps, $version, true );
    }

    private static function build_localized_data( array $ctx ): array {
        $post_id = get_the_ID();

        return [
            'ajax_url'             => admin_url( 'admin-ajax.php' ),
            'nonce'                => wp_create_nonce( 'baloa_structure_auditor_seo_nonce' ),
            'schema_builder_nonce' => wp_create_nonce( 'baloa_structure_auditor_seo_schema_builder_nonce' ),
            'post_url'             => $post_id ? get_permalink( $post_id ) : '',
            'post_id'              => $post_id ?: 0,
            'home_url'             => untrailingslashit( home_url() ),
            'is_premium'           => self::get_instance()->get_license()->is_premium(),
            'user_can_autofix'     => current_user_can( Capabilities::manage_settings() ),
            'ui_theme'             => \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'ui_theme', 'dark' ),
            'reversion'            => $ctx['is_reversion'] ? self::get_reversion_strings() : [],
            'modules'              => \BaloaStructureAuditorSEO\Admin\AdminPage::get_core_modules(),
            'groups'               => \BaloaStructureAuditorSEO\Admin\AdminPage::get_group_titles(),
        ];
    }

    private static function get_reversion_strings(): array {
        return [
            'scanning_fixes'        => __( 'Escaneando cambios activos...', 'baloa-structure-auditor-seo' ),
            'structural_active'     => __( 'Activo (Frontend)', 'baloa-structure-auditor-seo' ),
            'structural_inactive'   => __( 'Inactivo', 'baloa-structure-auditor-seo' ),
            'no_fixes'              => __( 'No hay correcciones o anulaciones activas en la base de datos.', 'baloa-structure-auditor-seo' ),
            'url_override'          => __( 'URL Override', 'baloa-structure-auditor-seo' ),
            'post_meta'             => __( 'Post Meta', 'baloa-structure-auditor-seo' ),
            'undo'                  => __( 'Deshacer', 'baloa-structure-auditor-seo' ),
            'communication_error'   => __( 'Error de comunicación con el servidor.', 'baloa-structure-auditor-seo' ),
            'confirm_single_revert' => __( '¿Estás seguro de que deseas eliminar permanentemente todas las mejoras de SEO inyectadas en "', 'baloa-structure-auditor-seo' ),
            'deleting'              => __( 'Eliminando...', 'baloa-structure-auditor-seo' ),
            'connection_error'      => __( 'Error de conexión.', 'baloa-structure-auditor-seo' ),
            'confirm_bulk_purge'    => __( '¡ADVERTENCIA CRÍTICA!\n\nEstás a punto de eliminar de forma masiva y definitiva ABSOLUTAMENTE TODAS las correcciones de SEO aplicadas en este sitio.\n\nEsta acción no se puede deshacer y devolverá la base de datos a su estado original predeterminado. ¿Deseas continuar?', 'baloa-structure-auditor-seo' ),
            'purging_db'            => __( 'Purgando base de datos...', 'baloa-structure-auditor-seo' ),
            'purge_all_btn'         => __( 'Purgar Todas las Correcciones', 'baloa-structure-auditor-seo' ),
        ];
    }

    /**
     * Load the plugin textdomain for custom and local translations.
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'baloa-structure-auditor-seo',
            false,
            dirname( plugin_basename( BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'baloa-structure-auditor-seo.php' ) ) . '/languages'
        );

        // El texto base es inglés y el plugin solo trae es_ES: las demás variantes de español
        // (es_MX, es_AR, es_CO…) sin archivo propio usan es_ES en vez de caer al inglés.
        $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        if ( str_starts_with( (string) $locale, 'es_' ) && 'es_ES' !== $locale && ! is_textdomain_loaded( 'baloa-structure-auditor-seo' ) ) {
            load_textdomain( 'baloa-structure-auditor-seo', BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'languages/baloa-structure-auditor-seo-es_ES.mo' );
        }
    }

    public static function activate(): void {
        if ( version_compare( PHP_VERSION, BALOA_STRUCTURE_AUDITOR_SEO_MIN_PHP, '<' ) ) {
            deactivate_plugins( plugin_basename( BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'baloa-structure-auditor-seo.php' ) );
            wp_die( esc_html( sprintf( 'Baloa Structure Auditor for SEO requiere PHP %s o superior. Tu versión actual es %s.', BALOA_STRUCTURE_AUDITOR_SEO_MIN_PHP, PHP_VERSION ) ) );
        }

        if ( version_compare( get_bloginfo( 'version' ), BALOA_STRUCTURE_AUDITOR_SEO_MIN_WP, '<' ) ) {
            deactivate_plugins( plugin_basename( BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'baloa-structure-auditor-seo.php' ) );
            wp_die( esc_html( sprintf( 'Baloa Structure Auditor for SEO requiere WordPress %s o superior. Tu versión actual es %s.', BALOA_STRUCTURE_AUDITOR_SEO_MIN_WP, get_bloginfo( 'version' ) ) ) );
        }

        if ( ! wp_next_scheduled( BALOA_STRUCTURE_AUDITOR_SEO_CRON_HOOK ) ) {
            wp_schedule_event( time(), 'hourly', BALOA_STRUCTURE_AUDITOR_SEO_CRON_HOOK );
        }
    }

    public static function deactivate(): void {
        wp_clear_scheduled_hook( BALOA_STRUCTURE_AUDITOR_SEO_CRON_HOOK );
        // Crons del módulo Search Console (Pro). Se vuelven a programar solas al cargar el plugin.
        wp_clear_scheduled_hook( 'baloa_gsc_daily_cleanup' );
        wp_clear_scheduled_hook( 'baloa_gsc_indexnow_flush' );
    }

    public function get_version(): string {
        return BALOA_STRUCTURE_AUDITOR_SEO_VERSION;
    }
}