<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\GEO;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class GEOModule
 *
 * Module 6: Generative Engine Optimization & Citations.
 */
class GEOModule extends BaseModule {

    public function get_id(): string {
        return 'geo';
    }

    public function get_label(): string {
        return esc_html__( 'Visibilidad GEO', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Optimización para motores de búsqueda generativos (ChatGPT, Gemini, Perplexity).', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 60;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\GEOAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\GEOAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\GEOAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\GEOAnalyzer';
        }
        return null;
    }
}
