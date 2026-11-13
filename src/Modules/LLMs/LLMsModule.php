<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\LLMs;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class LLMsModule
 *
 * Self-contained module for AI visibility, llms.txt standard, and AI crawlers auditing.
 */
class LLMsModule extends BaseModule {

    public function get_id(): string {
        return 'llms';
    }

    public function get_label(): string {
        return esc_html__( 'Visibilidad IA', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Protocolos llms.txt, robots de IA y presencia GEO', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 80;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\LLMsChecker' ) ) {
            return '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\LLMsChecker';
        }
        if ( class_exists( '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\LLMsChecker' ) ) {
            return '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\LLMsChecker';
        }
        return null;
    }

    public function boot(): void {
        // Module specific hooks and actions can be registered here if needed
    }
}
