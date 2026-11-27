<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\HookRegistry
 *
 * Centralized hook registration for the entire plugin.
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Admin\Settings;
use BaloaStructureAuditorSEO\Admin\MetaBox;
use BaloaStructureAuditorSEO\Admin\AdminPage;
use BaloaStructureAuditorSEO\Ajax\Handlers;
use BaloaStructureAuditorSEO\Api\RestController;
use BaloaStructureAuditorSEO\Modules\ModuleRegistry;

if ( ! defined( 'ABSPATH' ) ) exit;

class HookRegistry {

    public static function boot(): void {
        if ( ! class_exists( Plugin::class ) ) {
            add_action( 'admin_notices', [ __CLASS__, 'render_missing_plugin_notice' ] );
            return;
        }

        // Initialize licensing provider, register dynamic analyzers and Pro hooks on plugins_loaded
        add_action( 'plugins_loaded', [ __CLASS__, 'init_premium_and_analyzers' ], 15 );

        self::register_plugin_bootstrap();
        self::register_admin_ui();
        self::register_ajax_handlers();
        self::register_rest_api();

        self::register_assets();
        self::register_i18n();
    }

    public static function init_premium_and_analyzers(): void {
        self::initialize_licensing_and_analyzers();

        // Boot self-contained vertical slice modules only in admin/AJAX/REST/CLI (avoid glob+Reflection on public frontend)
        $should_boot_modules = ( function_exists( 'is_admin' ) && is_admin() )
            || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
            || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
            || ( defined( 'WP_CLI' ) && WP_CLI );
        if ( $should_boot_modules && class_exists( ModuleRegistry::class ) ) {
            ModuleRegistry::boot();
        }

        // Register shared services (available in both Free and PRO)
        self::register_shared_services();
        
        if ( class_exists( '\BaloaStructureAuditorSEO\Core\BackgroundProcess' ) ) {
            \BaloaStructureAuditorSEO\Core\BackgroundProcess::boot();
        }
    }

    public static function render_missing_plugin_notice(): void {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__( 'Baloa Structure Auditor for SEO: clase Plugin no disponible.', 'baloa-structure-auditor-seo' );
        echo '</p></div>';
    }

    /**
     * Initializes the license provider and registers dynamic core/premium analyzers.
     */
    private static function initialize_licensing_and_analyzers(): void {
        // Lazy-init the license provider via Plugin singleton
        Plugin::get_instance()->get_license();

        // Register Free Analyzers
        if ( class_exists( \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::class ) ) {
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'html', \BaloaStructureAuditorSEO\Free\Analyzers\HTMLInspector::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'keyword', \BaloaStructureAuditorSEO\Free\Analyzers\KeywordAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'metatags', \BaloaStructureAuditorSEO\Free\Analyzers\MetaTagsAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'schema', \BaloaStructureAuditorSEO\Free\Analyzers\SchemaChecker::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'readability', \BaloaStructureAuditorSEO\Free\Analyzers\ReadabilityAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'links', \BaloaStructureAuditorSEO\Free\Analyzers\LinksAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'images', \BaloaStructureAuditorSEO\Free\Analyzers\ImageAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'aeo', \BaloaStructureAuditorSEO\Free\Analyzers\AEOAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'geo', \BaloaStructureAuditorSEO\Free\Analyzers\GEOAnalyzer::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'llms', \BaloaStructureAuditorSEO\Free\Analyzers\LLMsChecker::class );
            \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::register( 'eeat', \BaloaStructureAuditorSEO\Free\Analyzers\EEATAnalyzer::class );
            
            // Allow add-ons (like Pro version) to register their own analyzers
            do_action( 'baloa_register_analyzers' );
        }
    }

    private static function register_plugin_bootstrap(): void {
        add_action( 'plugins_loaded', function () {
            if ( ! class_exists( Plugin::class ) ) {
                return;
            }
            Plugin::get_instance()->init();
        } );
    }

    private static function register_admin_ui(): void {
        // Must register admin_menu BEFORE it fires. admin_menu runs earlier than admin_init.
        $register = static function (): void {
            if ( ! class_exists( Settings::class ) || ! class_exists( MetaBox::class ) || ! class_exists( AdminPage::class ) ) {
                return;
            }
            AdminPage::register_hooks();
            Settings::register_hooks();
            MetaBox::register_hooks();
        };

        if ( did_action( 'plugins_loaded' ) ) {
            $register();
        } else {
            add_action( 'plugins_loaded', $register, 20 );
        }
    }

    private static function register_ajax_handlers(): void {
        add_action( 'plugins_loaded', function () {
            if ( ! class_exists( Handlers::class ) ) {
                return;
            }
            Handlers::register_hooks();
        }, 20 );
    }

    private static function register_rest_api(): void {
        add_action( 'rest_api_init', function () {
            if ( class_exists( RestController::class ) ) {
                RestController::register_routes();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Api\TelemetryController::class ) && Plugin::get_instance()->get_license()->is_premium() ) {
                \BaloaStructureAuditorSEO\Api\TelemetryController::register_routes();
            }
        } );
    }

    private static function register_assets(): void {
        add_action( 'admin_enqueue_scripts', function ( string $hook ) {
            if ( ! class_exists( Plugin::class ) ) {
                return;
            }
            Plugin::get_instance()->enqueue_admin_assets( $hook );
            if ( class_exists( ModuleRegistry::class ) ) {
                ModuleRegistry::enqueue_all_assets( $hook );
            }
        } );
    }

    private static function register_i18n(): void {
        add_action( 'init', function () {
            if ( ! class_exists( Plugin::class ) ) {
                return;
            }
            Plugin::get_instance()->load_textdomain();
        } );
    }

    /**
     * Register services shared between Free and PRO.
     */
    private static function register_shared_services(): void {
        add_action( 'plugins_loaded', function () {
            if ( class_exists( \BaloaStructureAuditorSEO\Services\SchemaGeneratorService::class ) ) {
                \BaloaStructureAuditorSEO\Services\SchemaGeneratorService::register_hooks();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Services\AgentHeadersService::class ) ) {
                \BaloaStructureAuditorSEO\Services\AgentHeadersService::register_hooks();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Services\ContentSignalsService::class ) ) {
                \BaloaStructureAuditorSEO\Services\ContentSignalsService::register_hooks();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Services\MarkdownNegotiationService::class ) ) {
                \BaloaStructureAuditorSEO\Services\MarkdownNegotiationService::register_hooks();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Services\AgentDiscoveryService::class ) ) {
                \BaloaStructureAuditorSEO\Services\AgentDiscoveryService::register_hooks();
            }
            if ( class_exists( \BaloaStructureAuditorSEO\Admin\EditorSidebarService::class ) ) {
                \BaloaStructureAuditorSEO\Admin\EditorSidebarService::register_hooks();
            }
        }, 20 );
    }


}