<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\Image;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class ImageModule
 *
 * Module 8: Image Optimization, ALT Attributes & CLS impact.
 */
class ImageModule extends BaseModule {

    public function get_id(): string {
        return 'images';
    }

    public function get_label(): string {
        return esc_html__( 'Imágenes', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Accesibilidad ALT, formatos modernos y estabilidad', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 40;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\ImageAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\ImageAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\ImageAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\ImageAnalyzer';
        }
        return null;
    }
}
