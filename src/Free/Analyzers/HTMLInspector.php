<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\HTMLInspector
 *
 * Analyzes the structural hierarchy of HTML tags:
 * body, header, footer, main, section, article, h1-h3, p
 *
 * Migrated to BaloaStructureAuditorSEO\Core\ScoringEngine in v0.3.0.
 *
 * @package SEO_Structure_Inspector
 * @since   0.1.0
 */

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\CheckPresenter;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;

if ( ! defined( 'ABSPATH' ) ) exit;

class HTMLInspector extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context
     * @return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        $html = $context->html;
        $url = $context->url;
        $context_array = $context->extra;
        $dom     = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
        $xpath   = new \DOMXPath( $dom );
        $details = self::build_details( $dom, $xpath );
        $checks  = CheckPresenter::apply_en( self::run_checks( $details ) );

        return ScoringEngine::build_result( $checks, $details );
    }

    private static function build_details( \DOMDocument $dom, \DOMXPath $xpath ): array {
        $tags    = [ 'body', 'header', 'main', 'footer', 'section', 'article', 'h1', 'h2', 'h3', 'p' ];
        $details = [];

        foreach ( $tags as $tag ) {
            $count = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::count_tag( $dom, $tag );
            $details[ $tag ] = [
                'count' => $count,
                'texts' => in_array( $tag, [ 'h1', 'h2', 'h3' ], true )
                    ? array_values( \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::get_texts( $dom, $tag ) )
                    : [],
            ];
        }

        $details['heading_order'] = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::get_headings( $dom );
        $details['narrative_context'] = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::get_narrative_context( $dom );

        return $details;
    }

    /**
     * Returns array of standard checks.
     * All checks follow ScoringEngine format.
     *
     * @param array $d Details array from build_details().
     * @return array[]
     */
    private static function run_checks( array $d ): array {
        return array_merge(
            self::check_body( $d ),
            self::check_h1( $d ),
            self::check_heading_hierarchy( $d ),
            self::check_heading_order( $d ),
            self::check_narrative_context( $d ),
            self::check_footer( $d ),
            self::check_main( $d ),
            self::check_semantic_tags( $d ),
            self::check_paragraphs( $d ),
            self::check_article_in_section( $d )
        );
    }

    private static function check_narrative_context( array $d ): array {
        $nc = $d['narrative_context'] ?? [];
        $checks = [];
        if ( ! empty( $nc ) && ! ( $nc['has_intro'] ?? false ) ) {
            $checks[] = [
                'id' => 'narrative_intro_missing',
                'severity' => 'warning',
                'category' => 'seo',
                'message' => __( 'Missing introduction and initial framing before the subsections', 'baloa-structure-auditor-seo' ),
                'recommendation' => __( 'Add 1 or 2 introductory paragraphs at the start to give AI engines context.', 'baloa-structure-auditor-seo' ),
                'evidence' => Evidence::missing( __( 'Introduction before the subsections', 'baloa-structure-auditor-seo' ) ),
            ];
        }
        return $checks;
    }

    private static function check_body( array $d ): array {
        if ( $d['body']['count'] === 1 ) {
            return [ [ 'id' => 'single_body', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => 1 ] ] ];
        }
        return [ [ 'id' => 'single_body', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => $d['body']['count'] ], 'evidence' => 0 === $d['body']['count'] ? Evidence::missing( __( '<body>', 'baloa-structure-auditor-seo' ) ) : Evidence::metric( (float) $d['body']['count'], 1, 1, __( ' tags', 'baloa-structure-auditor-seo' ) ) ] ];
    }

    private static function check_h1( array $d ): array {
        $h1 = $d['h1']['count'];
        if ( $h1 === 1 ) {
            return [ [ 'id' => 'single_h1', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => 1, 'value' => ( $d['h1']['texts'][0] ?? '' ) ] ] ];
        }
        if ( $h1 === 0 ) {
            return [ [ 'id' => 'single_h1', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => 0 ], 'evidence' => Evidence::missing( __( '<h1>', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        return [ [ 'id' => 'single_h1', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => $h1, 'texts' => $d['h1']['texts'] ], 'evidence' => Evidence::rows( self::heading_rows( $d, 'h1', __( 'there should be only one', 'baloa-structure-auditor-seo' ) ) ) ] ];
    }

    /** Filas con el HTML real de los encabezados de un nivel. */
    private static function heading_rows( array $d, string $tag, string $note ): array {
        $rows = [];
        foreach ( $d['heading_order'] as $heading ) {
            if ( $tag === $heading['tag'] ) {
                $rows[] = [ 'html' => $heading['outer_html'], 'note' => $note ];
            }
        }
        return $rows;
    }

    private static function check_heading_hierarchy( array $d ): array {
        if ( $d['h3']['count'] > 0 && $d['h2']['count'] === 0 ) {
            return [ [ 'id' => 'heading_hierarchy', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'h2_count' => 0, 'h3_count' => $d['h3']['count'] ], 'evidence' => Evidence::rows( self::heading_rows( $d, 'h3', __( 'no H2 before', 'baloa-structure-auditor-seo' ) ) ) ] ];
        }
        if ( $d['h2']['count'] > 0 ) {
            return [ [ 'id' => 'heading_hierarchy', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'h2_count' => $d['h2']['count'] ] ] ];
        }
        return [];
    }

    private static function check_heading_order( array $d ): array {
        if ( count( $d['heading_order'] ) === 0 ) {
            return [ [ 'id' => 'heading_order', 'severity' => 'info', 'category' => 'seo', 'message' => __( 'Informational/Not applicable: This page does not use headings', 'baloa-structure-auditor-seo' ), 'supports_autofix' => false, 'evidence' => Evidence::missing( __( '<h1>, <h2> or <h3> headings', 'baloa-structure-auditor-seo' ) ) ] ];
        }

        $order_issues = self::detect_heading_order_issues( $d['heading_order'] );
        if ( empty( $order_issues ) ) {
            return [ [ 'id' => 'heading_order', 'severity' => 'pass', 'category' => 'seo', 'message' => 'Heading hierarchy has no skipped levels (h1 -> h2 -> h3)' ] ];
        }

        $checks = [];
        foreach ( $order_issues as $i => $oi ) {
            $checks[] = [ 'id' => 'heading_order_' . $i, 'severity' => 'error', 'category' => 'seo', 'message' => $oi['message'], 'recommendation' => 'Fix heading order so levels are not skipped. Structure: h1 -> h2 -> h3.', 'evidence' => Evidence::rows( $oi['rows'] ) ];
        }
        return $checks;
    }

    private static function check_footer( array $d ): array {
        if ( $d['footer']['count'] >= 1 ) {
            return [ [ 'id' => 'has_footer', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['footer']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_footer', 'severity' => 'warning', 'category' => 'seo', 'evidence' => Evidence::missing( __( '<footer>', 'baloa-structure-auditor-seo' ) ) ] ];
    }

    private static function check_main( array $d ): array {
        if ( $d['main']['count'] >= 1 ) {
            return [ [ 'id' => 'has_main', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['main']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_main', 'severity' => 'warning', 'category' => 'seo', 'evidence' => Evidence::missing( __( '<main>', 'baloa-structure-auditor-seo' ) ) ] ];
    }

    private static function check_semantic_tags( array $d ): array {
        $has_semantic = $d['section']['count'] > 0 || $d['article']['count'] > 0;
        if ( $has_semantic ) {
            return [ [ 'id' => 'semantic_tags', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'section_count' => $d['section']['count'], 'article_count' => $d['article']['count'] ] ] ];
        }
        return [ [ 'id' => 'semantic_tags', 'severity' => 'warning', 'category' => 'seo', 'evidence' => Evidence::missing( __( '<section> or <article>', 'baloa-structure-auditor-seo' ) ) ] ];
    }

    private static function check_paragraphs( array $d ): array {
        if ( $d['p']['count'] > 0 ) {
            return [ [ 'id' => 'has_paragraphs', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['p']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_paragraphs', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => 0 ], 'evidence' => Evidence::missing( __( '<p>', 'baloa-structure-auditor-seo' ) ) ] ];
    }

    private static function check_article_in_section( array $d ): array {
        if ( $d['section']['count'] > 0 && $d['article']['count'] > 0 ) {
            return [ [ 'id' => 'article_in_section', 'severity' => 'pass', 'category' => 'geo', 'context' => [ 'section_count' => $d['section']['count'], 'article_count' => $d['article']['count'] ] ] ];
        }
        return [];
    }

    /**
     * Checks that headings don't skip levels (e.g. h1 -> h3 without h2).
     *
     * @param array $headings Flat list from get_heading_order().
     * @return array<int, array{message: string, rows: array}> Un fallo por salto, con los dos encabezados implicados.
     */
    private static function detect_heading_order_issues( array $headings ): array {
        $level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
        $errors    = [];
        $prev      = 0;
        $previous  = [];

        foreach ( $headings as $h ) {
            $level = $level_map[ $h['tag'] ] ?? null;
            if ( $level === null ) continue;

            if ( $prev > 0 && $level > $prev + 1 ) {
                $errors[] = [
                    'message' => sprintf(
                        'Hierarchy skip: <%s> after <h%d> — "%s"',
                        $h['tag'], $prev, mb_substr( $h['text'], 0, 60 )
                    ),
                    'rows'    => [
                        [ 'html' => $previous['outer_html'], 'note' => __( 'previous', 'baloa-structure-auditor-seo' ), 'muted' => true ],
                        /* translators: %d: nivel de encabezado esperado */
                        [ 'html' => $h['outer_html'], 'note' => sprintf( __( 'h%d expected', 'baloa-structure-auditor-seo' ), $prev + 1 ) ],
                    ],
                ];
            }
            $prev     = $level;
            $previous = $h;
        }

        return $errors;
    }

    public function id(): string {
        return 'html';
    }
}
