<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\Schema;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class SchemaModule
 *
 * Module 3: JSON-LD Schema Inspector & Entity Graph.
 */
class SchemaModule extends BaseModule {

    public function get_id(): string {
        return 'schema';
    }

    public function get_label(): string {
        return esc_html__( 'Schema & Entidades', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Marcado JSON-LD, tipos y grafo semántico', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 50;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\SchemaChecker' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\SchemaChecker';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\SchemaChecker' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\SchemaChecker';
        }
        return null;
    }
}
