<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Modules\Resumen;

use BaloaStructureAuditorSEO\Modules\BaseModule;
use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class ResumenModule
 *
 * Module 1: Global Summary, Donut Chart, Pillar Radar & KPIs.
 */
class ResumenModule extends BaseModule {

    public function get_id(): string {
        return 'resumen';
    }

    public function get_label(): string {
        return esc_html__( 'Visión Global', 'baloa-structure-auditor-seo' );
    }

    public function get_description(): string {
        return esc_html__( 'Resumen general, gráfica de donut, radar de pilares y métricas principales.', 'baloa-structure-auditor-seo' );
    }

    public function get_order(): int {
        return 10;
    }

    public function get_analyzer(): AnalyzerInterface|string|null {
        return null;
    }
}
