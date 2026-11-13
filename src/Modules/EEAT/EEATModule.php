<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\EEAT;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class EEATModule
 *
 * Module 10: E-E-A-T Signals & Trust Factor.
 */
class EEATModule extends BaseModule {

    public function get_id(): string {
        return 'eeat';
    }

    public function get_label(): string {
        return esc_html__( 'Confianza & E-E-A-T', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Autoría, transparencia y credibilidad editorial', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 90;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\EEATAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\EEATAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\EEATAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\EEATAnalyzer';
        }
        return null;
    }
}
