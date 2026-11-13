<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\Utils\DOMUtils
 *
 * Centralized utility class for common DOM and HTML parsing operations.
 * Prevents code duplication across analyzers.
 */

namespace BaloaStructureAuditorSEO\Core\Utils;

if ( ! defined( 'ABSPATH' ) ) exit;

class DOMUtils {

    /**
     * Load HTML into DOMDocument with error handling.
     *
     * @param string $html Raw HTML string.
     * @return \DOMDocument Loaded DOM document.
     */
    public static function load_dom( string $html ): \DOMDocument {
        $dom = new \DOMDocument();
        if ( empty( trim( $html ) ) ) {
            return $dom;
        }

        libxml_use_internal_errors( true );
        // Prefix with XML encoding to properly handle UTF-8 characters without multibyte issues
        $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
        libxml_clear_errors();
        return $dom;
    }

    /**
     * Extract base URL (scheme + host) from a full URL.
     *
     * @param string $url Full URL.
     * @return string Base URL (scheme://host).
     */
    public static function get_base_url( string $url ): string {
        $p = wp_parse_url( $url );
        return ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' );
    }

    /**
     * Extract normalized clean plain text from a DOM node.
     *
     * @param \DOMNode $node The node to extract text from.
     * @return string Clean plain text with normalized spaces.
     */
    public static function get_clean_text( \DOMNode $node ): string {
        $text = $node->textContent ?? '';
        return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
    }

    /**
     * Texto que ve el usuario en el body: sin script, style, noscript ni template, y con un espacio
     * entre nodos (textContent pega bloques vecinos: «TecniCoelhoEscríbenos», «beneficiariosLeer más»).
     */
    public static function visible_text( \DOMDocument $dom ): string {
        $root  = $dom->getElementsByTagName( 'body' )->item( 0 ) ?? $dom;
        $nodes = ( new \DOMXPath( $dom ) )->query( './/text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::noscript) and not(ancestor::template)]', $root );
        $parts = [];
        foreach ( $nodes ?: [] as $node ) {
            $parts[] = $node->nodeValue;
        }
        return trim( (string) preg_replace( '/\s+/u', ' ', implode( ' ', $parts ) ) );
    }

    /**
     * Count occurrences of a specific tag in a DOMDocument.
     *
     * @param \DOMDocument $dom The DOM document.
     * @param string       $tag The HTML tag name.
     * @return int
     */
    public static function count_tag( \DOMDocument $dom, string $tag ): int {
        return $dom->getElementsByTagName( $tag )->length;
    }

    /**
     * Get an array of text contents for all occurrences of a specific tag.
     *
     * @param \DOMDocument $dom The DOM document.
     * @param string       $tag The HTML tag name.
     * @return string[]
     */
    public static function get_texts( \DOMDocument $dom, string $tag ): array {
        $nodes = $dom->getElementsByTagName( $tag );
        $texts = [];
        foreach ( $nodes as $node ) {
            $text = trim( $node->textContent );
            if ( $text !== '' ) {
                $texts[] = $text;
            }
        }
        return $texts;
    }

    /**
     * Extract an ordered list of headings from the document.
     *
     * @param \DOMDocument $dom
     * @param string[] $allowed_tags Array of heading tags to extract (default: h1, h2, h3).
     * @return array[] List of associative arrays with 'tag' and 'text'.
     */
    public static function get_headings( \DOMDocument $dom, array $allowed_tags = ['h1', 'h2', 'h3'] ): array {
        $xpath = new \DOMXPath( $dom );
        
        $conditions = array_map( fn($t) => "self::$t", $allowed_tags );
        $query = '//*[' . implode( ' or ', $conditions ) . ']';
        
        $nodes = $xpath->query( $query );
        $headings = [];
        if ( $nodes !== false ) {
            foreach ( $nodes as $node ) {
                $breadcrumbs = self::get_node_breadcrumbs( $node );
                $css_selector = implode( ' > ', $breadcrumbs );
                $outer_html = $dom->saveHTML( $node );

                $headings[] = [
                    'tag'          => strtolower( $node->nodeName ),
                    'text'         => trim( $node->textContent ),
                    'line'         => $node->getLineNo() > 0 ? $node->getLineNo() : 1,
                    'path'         => $node->getNodePath(),
                    'parent'       => $node->parentNode ? strtolower( $node->parentNode->nodeName ) : 'body',
                    'breadcrumbs'  => $breadcrumbs,
                    'css_selector' => $css_selector,
                    'outer_html'   => is_string( $outer_html ) ? trim( $outer_html ) : '',
                ];
            }
        }
        return $headings;
    }

    /**
     * Build breadcrumbs array for a DOM node.
     *
     * @param \DOMNode $node
     * @return array<string>
     */
    public static function get_node_breadcrumbs( \DOMNode $node ): array {
        $breadcrumbs = [];
        $curr = $node;
        while ( $curr !== null && $curr->nodeName !== '#document' ) {
            if ( $curr->nodeType === XML_ELEMENT_NODE ) {
                $name = strtolower( $curr->nodeName );
                if ( $curr instanceof \DOMElement && $curr->hasAttribute( 'class' ) ) {
                    $class = trim( (string) $curr->getAttribute( 'class' ) );
                    if ( $class !== '' ) {
                        $first_class = explode( ' ', $class )[0];
                        $name .= '.' . $first_class;
                    }
                }
                array_unshift( $breadcrumbs, $name );
            }
            $curr = $curr->parentNode;
        }
        return $breadcrumbs;
    }

    /**
     * Extract narrative book structure details (Intro, Domain Context, Core Answer).
     *
     * @param \DOMDocument $dom
     * @return array
     */
    public static function get_narrative_context( \DOMDocument $dom ): array {
        $xpath = new \DOMXPath( $dom );
        $body = $dom->getElementsByTagName( 'body' )->item(0);
        if ( ! $body ) {
            return [
                'has_intro' => false,
                'has_domain_context' => false,
                'core_answer_found' => false,
                'p_count' => 0,
            ];
        }

        $paragraphs = $dom->getElementsByTagName( 'p' );
        $p_count = $paragraphs->length;
        $headings = self::get_headings( $dom, [ 'h1', 'h2', 'h3' ] );

        // Check if there are intro paragraphs before the first H2
        $has_intro = false;
        $first_h2 = $xpath->query( '//h2' )->item(0);
        if ( $first_h2 ) {
            $prev_ps = $xpath->query( '//p[following-sibling::h2 or ancestor::section[following-sibling::section]]' );
            $has_intro = $prev_ps->length > 0 || $p_count > 0;
        } else {
            $has_intro = $p_count > 0;
        }

        // Domain context check (at least 2 paragraphs providing explanation before deep H3s)
        $has_domain_context = $p_count >= 2;

        // Core answer block (direct paragraph under H1 or question H2)
        $core_answer_found = false;
        foreach ( $headings as $h ) {
            if ( str_contains( $h['text'], '?' ) || str_contains( $h['text'], '¿' ) || $h['tag'] === 'h1' ) {
                $core_answer_found = true;
                break;
            }
        }

        return [
            'has_intro' => $has_intro,
            'has_domain_context' => $has_domain_context,
            'core_answer_found' => $core_answer_found,
            'p_count' => $p_count,
        ];
    }
}

