<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\BaseAnalyzer
 * 
 * Abstract base class for all analyzers.
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Core\Contracts\AnalyzerInterface;

if ( ! defined( 'ABSPATH' ) ) exit;

abstract class BaseAnalyzer implements AnalyzerInterface {
}