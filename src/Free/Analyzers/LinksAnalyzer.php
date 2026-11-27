<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\LinksAnalyzer
 *
 * Orchestrator for links analysis.
 * Delegates to specialized sub-checks for internal/external links, images, and canonical.
 *
 * Migrated to BaloaStructureAuditorSEO\Core\ScoringEngine in v0.3.0.
 *
 * @package SEO_Structure_Inspector
 * @since   0.1.0
 */

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Free\Analyzers\Links\InternalLinksCheck;
use BaloaStructureAuditorSEO\Free\Analyzers\Links\ExternalLinksCheck;
use BaloaStructureAuditorSEO\Free\Analyzers\Links\CanonicalCheck;
use BaloaStructureAuditorSEO\Free\Analyzers\Links\BrokenLinksCheck;

if ( ! defined( 'ABSPATH' ) ) exit;

class LinksAnalyzer extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param string $html Raw HTML string.
     * @param string $url  Optional page URL.
     * @param array  $context Optional context.
     * @return array Standard module result via ScoringEngine::build_result().
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
        $dom   = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
        $xpath = new \DOMXPath( $dom );
        $base  = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::get_base_url( $url );

        $checks  = [];
        $details = [];

        // â”€â”€ Links classification â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $links    = self::classify_links( $dom, $base );
        $internal = $links['internal'];
        $external = $links['external'];
        $notext   = $links['notext'];
        $nofollow = $links['nofollow_internal'];

        $details['links'] = [
            'internal_count'  => count( $internal ),
            'external_count'  => count( $external ),
            'notext_count'    => count( $notext ),
            'nofollow_count'  => count( $nofollow ),
            'internal_sample' => array_slice( $internal, 0, 5 ),
            'external_sample' => array_slice( $external, 0, 5 ),
            'notext_sample'   => array_slice( $notext,   0, 3 ),
        ];

        // â”€â”€ Internal links checks â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $checks[] = InternalLinksCheck::build_count_check( count( $internal ) );
        self::append_check( $checks, InternalLinksCheck::build_nofollow_check( count( $nofollow ), $links['nofollow_rows'] ) );

        // ——————————————————————————————————————————————————————————————————————————————
        $checks[] = ExternalLinksCheck::build_count_check( count( $external ) );
        $checks[] = ExternalLinksCheck::build_no_anchor_check( count( $notext ), $notext, $links['notext_rows'] );

        // ——————————————————————————————————————————————————————————————————————————————

        // ——————————————————————————————————————————————————————————————————————————————
        $details['canonical'] = trim( $xpath->query( '//link[@rel="canonical"]/@href' )->item(0)?->nodeValue ?? '' );
        $checks[] = CanonicalCheck::build_check( $xpath, $url );

        // ——————————————————————————————————————————————————————————————————————————————
        $enable_broken_links_check = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'enable_broken_links_check' );
        if ( $enable_broken_links_check ) {
            // URLs únicas: el mismo enlace en cabecera y pie se comprueba una sola vez.
            $internal_urls = array_values( array_unique( array_column( $internal, 'href' ) ) );
            $external_urls = array_values( array_unique( array_column( $external, 'href' ) ) );
            $total_links   = count( $internal_urls ) + count( $external_urls );

            if ( $total_links > 0 ) {
                // If total links <= 20, check all
                // If total links > 20, sample first 10 internal and first 10 external
                $urls_to_check = [];

                if ( $total_links <= 20 ) {
                    $urls_to_check = array_merge( $internal_urls, $external_urls );
                } else {
                    // Sample first 10 internal and first 10 external
                    $urls_to_check = array_merge(
                        array_slice( $internal_urls, 0, 10 ),
                        array_slice( $external_urls, 0, 10 )
                    );
                }
                
                // Check links with timeout of 5 seconds
                $broken_results = BrokenLinksCheck::check_links( $urls_to_check, 5 );
                $broken_checks = BrokenLinksCheck::generate_checks( $broken_results );
                
                // Add broken links checks to the checks array
                if ( $total_links > count( $urls_to_check ) ) {
                    foreach ( $broken_checks as &$broken_check ) {
                        if ( isset( $broken_check['evidence'] ) ) {
                            /* translators: 1: enlaces comprobados, 2: enlaces de la página */
                            $broken_check['evidence']['note'] = sprintf( __( '%1$d of %2$d links were checked', 'baloa-structure-auditor-seo' ), count( $urls_to_check ), $total_links );
                        }
                    }
                    unset( $broken_check );
                }
                $checks = array_merge( $checks, $broken_checks );
                
                // Add broken links details
                $details['broken_links'] = [
                    'checked'  => count( $urls_to_check ),
                    'results'  => $broken_results,
                ];
            }
        }

        return ScoringEngine::build_result( $checks, $details );
    }

    /**
     * @param array<int, array<string, mixed>> $checks
     */
    private static function append_check( array &$checks, ?array $check ): void {
        if ( is_array( $check ) && $check !== [] ) {
            $checks[] = $check;
        }
    }

    // â”€â”€ Link classifier â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    private static function classify_links( \DOMDocument $dom, string $base ): array {
        $internal          = [];
        $external          = [];
        $notext            = [];
        $nofollow_internal = [];
        $nofollow_rows     = [];
        $notext_rows       = [];
        $host              = strtolower( (string) preg_replace( '/^www\./', '', (string) ( wp_parse_url( $base, PHP_URL_HOST ) ?? '' ) ) );

        foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
            $href = trim( $a->getAttribute( 'href' ) );
            $text = trim( $a->textContent );
            $rel  = strtolower( $a->getAttribute( 'rel' ) );

            if ( ! $href || str_starts_with( $href, '#' ) || preg_match( '/^(mailto|tel|sms|javascript|data|blob):/i', $href ) ) {
                continue;
            }

            // Resolve protocol-relative and relative URLs
            if ( str_starts_with( $href, '//' ) ) {
                $scheme = (string) ( wp_parse_url( $base, PHP_URL_SCHEME ) ?? 'https' );
                $href   = $scheme . ':' . $href;
            } elseif ( ! preg_match( '/^https?:\/\//i', $href ) ) {
                $href = rtrim( $base, '/' ) . '/' . ltrim( $href, '/' );
            }

            $link_host   = strtolower( (string) preg_replace( '/^www\./', '', (string) ( wp_parse_url( $href, PHP_URL_HOST ) ?? '' ) ) );
            $is_internal = ( '' !== $host && $link_host === $host );
            $type        = $is_internal ? 'internal' : 'external';
            $link        = [ 'href' => $href, 'text' => $text, 'type' => $type ];

            if ( '' === $text && ! self::is_hidden_link( $a ) && '' === self::accessible_name( $a, $dom ) ) {
                $notext[] = $link;
                $notext_rows[] = Evidence::node_row( $a, __( 'no text', 'baloa-structure-auditor-seo' ) );
            }

            if ( $is_internal ) {
                $internal[] = $link;
                $is_utility_nofollow = (bool) preg_match( '/(\?add-to-cart=|&add-to-cart=|wp-login\.php|\?replytocom=|&replytocom=|\/cart\/?\?remove_item=)/i', $href );
                if ( ! $is_utility_nofollow && preg_match( '/\bnofollow\b/i', $rel ) ) {
                    $nofollow_internal[] = $link;
                    $nofollow_rows[] = Evidence::node_row( $a, __( 'internal nofollow', 'baloa-structure-auditor-seo' ) );
                }
            } else {
                $external[] = $link;
            }
        }

        return compact( 'internal', 'external', 'notext', 'nofollow_internal', 'nofollow_rows', 'notext_rows' );
    }

    /**
     * Enlace oculto a lectores y teclado (aria-hidden="true"): decorativo, no necesita nombre.
     */
    private static function is_hidden_link( \DOMElement $a ): bool {
        return 'true' === strtolower( trim( $a->getAttribute( 'aria-hidden' ) ) );
    }

    /**
     * Nombre accesible del enlace sin texto propio (simplificación de accname):
     * aria-labelledby, aria-label, alt de una imagen hija y, como último recurso, title.
     * Google también usa el alt de la imagen enlazada como texto ancla.
     */
    private static function accessible_name( \DOMElement $a, \DOMDocument $dom ): string {
        $labelledby = trim( $a->getAttribute( 'aria-labelledby' ) );
        if ( '' !== $labelledby ) {
            $parts = [];
            foreach ( preg_split( '/\s+/', $labelledby ) ?: [] as $ref ) {
                $node = $dom->getElementById( $ref );
                if ( $node ) {
                    $parts[] = trim( $node->textContent );
                }
            }
            $name = trim( implode( ' ', $parts ) );
            if ( '' !== $name ) {
                return $name;
            }
        }
        $label = trim( $a->getAttribute( 'aria-label' ) );
        if ( '' !== $label ) {
            return $label;
        }
        foreach ( $a->getElementsByTagName( 'img' ) as $img ) {
            $alt = trim( $img->getAttribute( 'alt' ) );
            if ( '' !== $alt ) {
                return $alt;
            }
        }
        return trim( $a->getAttribute( 'title' ) );
    }

	public function id(): string {
		return 'links';
	}
}
