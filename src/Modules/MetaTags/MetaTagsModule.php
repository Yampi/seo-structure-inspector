<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\MetaTags;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class MetaTagsModule
 *
 * Module 4: Meta Tags & Social Media Preview.
 */
class MetaTagsModule extends BaseModule {

    public function get_id(): string {
        return 'metatags';
    }

    public function get_label(): string {
        return esc_html__( 'Meta Tags & Social', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Titles, descripciones y tarjetas de redes sociales', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 20;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\MetaTagsAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\MetaTagsAnalyzer';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\MetaTagsAnalyzer' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\MetaTagsAnalyzer';
        }
        return null;
    }
}
