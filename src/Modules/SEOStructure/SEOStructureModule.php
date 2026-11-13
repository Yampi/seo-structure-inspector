<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\SEOStructure;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class SEOStructureModule
 *
 * Self-contained module for HTML structural audit and narrative index workflow.
 */
class SEOStructureModule extends BaseModule {

    public function get_id(): string {
        return 'html';
    }

    public function get_label(): string {
        return esc_html__( 'Estructura HTML', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Jerarquía de encabezados, semántica y DOM', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 10;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\HTMLInspector' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\HTMLInspector';
        }

        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\HTMLInspector' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\HTMLInspector';
        }

        return null;
    }

    public function boot(): void {
        // Module specific hooks and actions can be registered here
    }

    public function enqueue_assets(): void {
        parent::enqueue_assets();

        // Compatibility fallback for historical seostructure asset filenames
        $css_file = $this->module_dir . 'assets/seostructure.css';
        if ( file_exists( $css_file ) && ! wp_style_is( 'baloa-module-seostructure', 'enqueued' ) ) {
            wp_enqueue_style(
                'baloa-module-seostructure',
                $this->module_url . 'assets/seostructure.css',
                [],
                (string) filemtime( $css_file )
            );
        }

        $js_file = $this->module_dir . 'assets/seostructure.js';
        if ( file_exists( $js_file ) && ! wp_script_is( 'baloa-module-seostructure', 'enqueued' ) ) {
            wp_enqueue_script(
                'baloa-module-seostructure',
                $this->module_url . 'assets/seostructure.js',
                [ 'jquery' ],
                (string) filemtime( $js_file ),
                true
            );
        }
    }
}
