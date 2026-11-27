<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules;

use BaloaStructureAuditorSEO\Core\AnalyzerRegistry;
use BaloaStructureAuditorSEO\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class ModuleRegistry
 *
 * Central registry and bootstrapper for self-contained modules.
 */
class ModuleRegistry {

    /**
     * Registered module instances indexed by module ID.
     *
     * @var array<string, ModuleInterface>
     */
    private static array $modules = [];

    /**
     * Boot status flag.
     */
    private static bool $bootstrapped = false;

    /**
     * Register a module instance or class name.
     *
     * @param ModuleInterface|string $module Module instance or FQCN.
     */
    public static function register( ModuleInterface|string $module ): void {
        if ( is_string( $module ) ) {
            if ( ! class_exists( $module ) ) {
                return;
            }
            if ( is_subclass_of( $module, ModuleInterface::class ) ) {
                $instance = new $module();
                self::$modules[ $instance->get_id() ] = $instance;
            } else {
                Logger::error( sprintf( 'Class %s must implement ModuleInterface to be registered.', $module ) );
            }
        } elseif ( $module instanceof ModuleInterface ) {
            self::$modules[ $module->get_id() ] = $module;
        }
    }

    /**
     * Scan src/Modules directory and auto-register discovered module classes.
     */
    public static function auto_discover(): void {
        $modules_dir = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'src/Modules';
        if ( ! is_dir( $modules_dir ) ) {
            return;
        }

        $dirs = glob( $modules_dir . '/*', GLOB_ONLYDIR );
        if ( ! $dirs ) {
            return;
        }

        foreach ( $dirs as $dir ) {
            $folder_name  = basename( $dir );
            $module_class = '\\BaloaStructureAuditorSEO\\Modules\\' . $folder_name . '\\' . $folder_name . 'Module';

            if ( class_exists( $module_class ) && is_subclass_of( $module_class, ModuleInterface::class ) ) {
                self::register( $module_class );
            }
        }
    }

    /**
     * Initialize all registered modules, hook their assets and auto-register analyzers.
     */
    public static function boot(): void {
        if ( self::$bootstrapped ) {
            return;
        }

        self::auto_discover();

        // Sort modules by display order
        uasort( self::$modules, function ( ModuleInterface $a, ModuleInterface $b ) {
            return $a->get_order() <=> $b->get_order();
        } );

        foreach ( self::$modules as $module ) {
            if ( ! $module->is_enabled() ) {
                continue;
            }

            $module->boot();

            $analyzer = $module->get_analyzer();
            if ( $analyzer !== null && ! AnalyzerRegistry::has( $module->get_id() ) ) {
                $is_pro_analyzer = str_starts_with( ltrim( $analyzer, '\\' ), 'BaloaStructureAuditorSEO\\Pro\\' );
                $is_premium      = ! $is_pro_analyzer || \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium();
                if ( $is_premium ) {
                    AnalyzerRegistry::register( $module->get_id(), $analyzer );
                }
            }
        }

        self::$bootstrapped = true;
    }

    /**
     * Enqueue assets for all active modules strictly on the plugin dashboard screen.
     */
    public static function enqueue_all_assets( string $hook = '' ): void {
        if ( '' !== $hook && 'toplevel_page_baloa-structure-auditor-seo' !== $hook ) {
            return;
        }
        foreach ( self::$modules as $module ) {
            if ( $module->is_enabled() ) {
                $module->enqueue_assets();
            }
        }
    }

    /**
     * Get module instance by ID.
     *
     * @param string $id
     * @return ModuleInterface|null
     */
    public static function get( string $id ): ?ModuleInterface {
        return self::$modules[ $id ] ?? null;
    }

    /**
     * Retrieve all active registered modules.
     *
     * @return array<string, ModuleInterface>
     */
    public static function get_all(): array {
        return array_filter( self::$modules, fn( ModuleInterface $m ) => $m->is_enabled() );
    }
}
