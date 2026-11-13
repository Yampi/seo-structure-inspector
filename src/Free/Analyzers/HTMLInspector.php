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
                'message' => 'Falta introducción y encuadre inicial antes de las subsecciones',
                'recommendation' => 'Añade 1 o 2 párrafos introductorios al inicio para dar contexto a los motores de IA.',
            ];
        }
        return $checks;
    }

    private static function check_body( array $d ): array {
        if ( $d['body']['count'] === 1 ) {
            return [ [ 'id' => 'single_body', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => 1 ] ] ];
        }
        return [ [ 'id' => 'single_body', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => $d['body']['count'] ] ] ];
    }

    private static function check_h1( array $d ): array {
        $h1 = $d['h1']['count'];
        if ( $h1 === 1 ) {
            return [ [ 'id' => 'single_h1', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => 1, 'value' => ( $d['h1']['texts'][0] ?? '' ) ] ] ];
        }
        if ( $h1 === 0 ) {
            return [ [ 'id' => 'single_h1', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => 0 ] ] ];
        }
        return [ [ 'id' => 'single_h1', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => $h1, 'texts' => $d['h1']['texts'] ] ] ];
    }

    private static function check_heading_hierarchy( array $d ): array {
        if ( $d['h3']['count'] > 0 && $d['h2']['count'] === 0 ) {
            return [ [ 'id' => 'heading_hierarchy', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'h2_count' => 0, 'h3_count' => $d['h3']['count'] ] ] ];
        }
        if ( $d['h2']['count'] > 0 ) {
            return [ [ 'id' => 'heading_hierarchy', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'h2_count' => $d['h2']['count'] ] ] ];
        }
        return [];
    }

    private static function check_heading_order( array $d ): array {
        if ( count( $d['heading_order'] ) === 0 ) {
            return [ [ 'id' => 'heading_order', 'severity' => 'info', 'category' => 'seo', 'message' => 'Informativo/No aplica: Esta página no utiliza encabezados', 'supports_autofix' => false ] ];
        }

        $order_issues = self::detect_heading_order_issues( $d['heading_order'] );
        if ( empty( $order_issues ) ) {
            return [ [ 'id' => 'heading_order', 'severity' => 'pass', 'category' => 'seo', 'message' => 'Heading hierarchy has no skipped levels (h1 -> h2 -> h3)' ] ];
        }

        $checks = [];
        foreach ( $order_issues as $i => $oi ) {
            $checks[] = [ 'id' => 'heading_order_' . $i, 'severity' => 'error', 'category' => 'seo', 'message' => $oi, 'recommendation' => 'Fix heading order so levels are not skipped. Structure: h1 -> h2 -> h3.' ];
        }
        return $checks;
    }

    private static function check_footer( array $d ): array {
        if ( $d['footer']['count'] >= 1 ) {
            return [ [ 'id' => 'has_footer', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['footer']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_footer', 'severity' => 'warning', 'category' => 'seo' ] ];
    }

    private static function check_main( array $d ): array {
        if ( $d['main']['count'] >= 1 ) {
            return [ [ 'id' => 'has_main', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['main']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_main', 'severity' => 'warning', 'category' => 'seo' ] ];
    }

    private static function check_semantic_tags( array $d ): array {
        $has_semantic = $d['section']['count'] > 0 || $d['article']['count'] > 0;
        if ( $has_semantic ) {
            return [ [ 'id' => 'semantic_tags', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'section_count' => $d['section']['count'], 'article_count' => $d['article']['count'] ] ] ];
        }
        return [ [ 'id' => 'semantic_tags', 'severity' => 'warning', 'category' => 'seo' ] ];
    }

    private static function check_paragraphs( array $d ): array {
        if ( $d['p']['count'] > 0 ) {
            return [ [ 'id' => 'has_paragraphs', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'count' => $d['p']['count'] ] ] ];
        }
        return [ [ 'id' => 'has_paragraphs', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'count' => 0 ] ] ];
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
     * @return string[] Error messages.
     */
    private static function detect_heading_order_issues( array $headings ): array {
        $level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
        $errors    = [];
        $prev      = 0;

        foreach ( $headings as $h ) {
            $level = $level_map[ $h['tag'] ] ?? null;
            if ( $level === null ) continue;

            if ( $prev > 0 && $level > $prev + 1 ) {
                $errors[] = sprintf(
                    'Hierarchy skip: <%s> after <h%d> — "%s"',
                    $h['tag'], $prev, mb_substr( $h['text'], 0, 60 )
                );
            }
            $prev = $level;
        }

        return $errors;
    }

    public function id(): string {
        return 'html';
    }
}
