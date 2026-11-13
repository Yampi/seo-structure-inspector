<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules;

use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class BaseModule
 *
 * Abstract base class providing common helper functionality for self-contained modules.
 */
abstract class BaseModule implements ModuleInterface {

    /**
     * Module directory path.
     */
    protected string $module_dir = '';

    /**
     * Module directory URL.
     */
    protected string $module_url = '';

    public function __construct() {
        $reflector = new \ReflectionClass( static::class );
        $filename  = $reflector->getFileName();
        if ( $filename ) {
            $this->module_dir = rtrim( plugin_dir_path( $filename ), '/\\' ) . '/';
            $this->module_url = rtrim( plugin_dir_url( $filename ), '/\\' ) . '/';
        }
    }

    public function get_order(): int {
        return 10;
    }

    public function is_enabled(): bool {
        return true;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        return null;
    }

    public function boot(): void {
        // Default implementation - modules override to register WP hooks
    }

    /**
     * Helper to render a template within the module's templates/ directory.
     *
     * @param string $template_name Relative filename within templates/, e.g., 'view.php'
     * @param array<string, mixed> $data Context parameters passed to template
     */
    public function render_template( string $template_name, array $data = [] ): void {
        $file = $this->module_dir . 'templates/' . ltrim( $template_name, '/\\' );
        if ( file_exists( $file ) ) {
            extract( $data, EXTR_SKIP );
            include $file;
        }
    }

    public function render_view( array $data = [] ): void {
        $this->render_template( 'view.php', $data );
    }

    public function enqueue_assets(): void {
        $id = $this->get_id();

        // Enqueue module-specific JS if present
        $js_file = $this->module_dir . 'assets/' . $id . '.js';
        if ( file_exists( $js_file ) ) {
            if ( ! wp_script_is( 'baloa-admin-' . $id, 'enqueued' ) && ! wp_script_is( 'baloa-module-' . $id, 'enqueued' ) ) {
                $js_ver = (string) filemtime( $js_file );
                wp_enqueue_script(
                    'baloa-module-' . $id,
                    $this->module_url . 'assets/' . $id . '.js',
                    [ 'baloa-structure-auditor-seo-admin', 'alpinejs' ],
                    $js_ver,
                    true
                );
            }
        }

        // Enqueue module-specific CSS if present
        $css_file = $this->module_dir . 'assets/' . $id . '.css';
        if ( file_exists( $css_file ) && ! wp_style_is( 'baloa-module-' . $id, 'enqueued' ) ) {
            $css_ver = (string) filemtime( $css_file );
            wp_enqueue_style(
                'baloa-module-' . $id,
                $this->module_url . 'assets/' . $id . '.css',
                [],
                $css_ver
            );
        }
    }
}
