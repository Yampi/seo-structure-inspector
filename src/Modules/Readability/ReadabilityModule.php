<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\Readability;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class ReadabilityModule
 *
 * Module 9: Readability & Gunning Fog Index.
 */
class ReadabilityModule extends BaseModule {

    public function get_id(): string {
        return 'readability';
    }

    public function get_label(): string {
        return esc_html__( 'Legibilidad & UX', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Claridad textual, longitud de frases y comprensión', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 60;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\ReadabilityAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\ReadabilityAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\ReadabilityAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\ReadabilityAnalyzer';
        }
        return null;
    }
}
