<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\AEO;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class AEOModule
 *
 * Module 5: Answer Engine Optimization & Direct Answer Readiness.
 */
class AEOModule extends BaseModule {

    public function get_id(): string {
        return 'aeo';
    }

    public function get_label(): string {
        return esc_html__( 'Citabilidad & AEO', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Capacidad de respuesta para motores de IA y voz', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 70;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\AEOAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\AEOAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\AEOAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\AEOAnalyzer';
        }
        return null;
    }
}
