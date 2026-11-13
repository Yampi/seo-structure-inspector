<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\Performance;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class PerformanceModule
 *
 * Self-contained module for Core Web Vitals and performance auditing.
 */
class PerformanceModule extends BaseModule {

    public function get_id(): string {
        return 'cwv';
    }

    public function get_label(): string {
        return esc_html__( 'Rendimiento & CWV', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Core Web Vitals (LCP, CLS, INP) y velocidad de carga', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 100;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        return null;
    }

    public function boot(): void {
        // Module hooks and actions can be registered here if needed
    }
}
