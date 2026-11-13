<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface
 * 
 * Common contract for all analyzer modules.
 */

namespace BaloaStructureAuditorSEO\Core\Contracts;

use BaloaStructureAuditorSEO\Core\DTO\AnalysisContext;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) exit;

interface AnalyzerInterface {

    /**
     * Unique identifier for this analyzer.
     * 
     * @return string
     */
    public function id(): string;

    /**
     * Run the analysis.
     *
     * @param AnalysisContext $context The context containing HTML, URL and extra parameters.
     * @return AnalyzerResult
     */
    public function analyze( AnalysisContext $context ): AnalyzerResult;
}