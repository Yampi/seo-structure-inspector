<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\DTO\AnalysisContext
 * 
 * Context object passed to analyzers. Contains HTML, URL, and additional environment data.
 */

namespace BaloaStructureAuditorSEO\Core\DTO;

if ( ! defined( 'ABSPATH' ) ) exit;

class AnalysisContext {

    public string $html;
    public string $url;
    public array $extra;

    private ?\DOMDocument $dom = null;
    private ?\DOMXPath $xpath = null;

    /**
     * @param string $html  HTML content to analyze.
     * @param string $url   URL of the content being analyzed.
     * @param array  $extra Extra contextual parameters.
     */
    public function __construct(
        string $html,
        string $url = '',
        array $extra = []
    ) {
        $this->html  = $html;
        $this->url   = $url;
        $this->extra = $extra;
    }

    /**
     * Get or lazy-load shared DOMDocument instance.
     */
    public function get_dom(): \DOMDocument {
        if ( $this->dom === null ) {
            $this->dom = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $this->html );
        }
        return $this->dom;
    }

    /**
     * Get or lazy-load shared DOMXPath instance.
     */
    public function get_xpath(): \DOMXPath {
        if ( $this->xpath === null ) {
            $this->xpath = new \DOMXPath( $this->get_dom() );
        }
        return $this->xpath;
    }
}
