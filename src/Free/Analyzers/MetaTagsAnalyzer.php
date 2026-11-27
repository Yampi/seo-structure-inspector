<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\MetaTagsAnalyzer
 *
 * Checks presence and quality of meta tags:
 * standard SEO metas, Open Graph, Twitter Card, canonical, robots, viewport.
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

class MetaTagsAnalyzer extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param string $html Raw HTML string.
     * @param string $url  Optional URL.
     * @param array  $context Optional context.
     * @return array Standard module result via ScoringEngine::build_result().
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
        $dom   = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
        $xpath = new \DOMXPath( $dom );

        $details = self::extract_all( $xpath );
        $checks  = self::run_all_checks( $xpath, $details );

        $details['title']     = $details['title'] ?? '';
        $details['desc']      = $details['desc'] ?? '';
        $details['canonical'] = $details['canonical'] ?? '';

        $checks = CheckPresenter::apply_en( $checks );
        return ScoringEngine::build_result( $checks, $details );
    }

    private static function run_all_checks( \DOMXPath $xpath, array &$details ): array {
        return array_merge(
            self::check_title( $xpath, $details ),
            self::check_description( $xpath, $details ),
            self::check_canonical( $xpath, $details ),
            self::check_robots( $xpath ),
            self::check_viewport( $xpath ),
            self::check_open_graph( $xpath ),
            self::check_twitter_card( $xpath )
        );
    }

    private static function check_title( \DOMXPath $xpath, array &$details ): array {
        $title     = trim( $xpath->query( '//title' )->item(0)?->textContent ?? '' );
        $title_len = mb_strlen( $title );
        $details['title'] = $title;

        if ( ! $title ) {
            return [ [ 'id' => 'meta_title', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'length' => 0, 'value' => '' ], 'evidence' => Evidence::missing( __( '<title>', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        if ( $title_len < 30 || $title_len > 60 ) {
            $message = $title_len > 60
                /* translators: 1: longitud del title, 2: title */
                ? sprintf( __( 'The title has %1$d characters ("%2$s"): from about 60, Google usually cuts it off with an ellipsis.', 'baloa-structure-auditor-seo' ), $title_len, $title )
                /* translators: 1: longitud del title, 2: title */
                : sprintf( __( 'The title has only %1$d characters ("%2$s"): it leaves unused space to say what you offer.', 'baloa-structure-auditor-seo' ), $title_len, $title );
            return [ [ 'id' => 'meta_title', 'severity' => 'warning', 'category' => 'seo', 'message' => $message, 'context' => [ 'length' => $title_len, 'value' => $title ], 'evidence' => Evidence::tag( '<title>' . $title . '</title>', sprintf( __( '%d characters', 'baloa-structure-auditor-seo' ), $title_len ), $title_len > 60 ? mb_substr( $title, 60 ) : '' ) ] ];
        }
        return [ [ 'id' => 'meta_title', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'length' => $title_len, 'value' => $title ] ] ];
    }

    private static function check_description( \DOMXPath $xpath, array &$details ): array {
        $desc     = self::meta( $xpath, 'name', 'description' );
        $desc_len = mb_strlen( $desc );
        $details['desc'] = $desc;

        if ( ! $desc ) {
            return [ [ 'id' => 'meta_description', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'length' => 0, 'value' => '' ], 'evidence' => Evidence::missing( __( '<meta name="description">', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        if ( $desc_len < 70 || $desc_len > 155 ) {
            return [ [ 'id' => 'meta_description', 'severity' => 'warning', 'category' => 'seo', 'context' => [ 'length' => $desc_len, 'value' => $desc ], 'evidence' => Evidence::tag( '<meta name="description" content="' . $desc . '">', sprintf( __( '%d characters', 'baloa-structure-auditor-seo' ), $desc_len ), $desc_len > 155 ? mb_substr( $desc, 155 ) : '' ) ] ];
        }
        return [ [ 'id' => 'meta_description', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'length' => $desc_len, 'value' => $desc ] ] ];
    }

    private static function check_canonical( \DOMXPath $xpath, array &$details ): array {
        $canonical = $xpath->query( '//link[@rel="canonical"]/@href' )->item(0)?->nodeValue ?? '';
        $details['canonical'] = $canonical;

        if ( ! $canonical ) {
            return [ [ 'id' => 'meta_canonical', 'severity' => 'warning', 'category' => 'seo', 'context' => [ 'value' => '' ], 'evidence' => Evidence::missing( __( '<link rel="canonical">', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        return [ [ 'id' => 'meta_canonical', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'value' => $canonical ] ] ];
    }

    private static function check_robots( \DOMXPath $xpath ): array {
        $robots = self::meta( $xpath, 'name', 'robots' );

        if ( ! $robots ) {
            return [ [ 'id' => 'meta_robots', 'severity' => 'warning', 'category' => 'seo', 'context' => [ 'value' => '' ], 'evidence' => Evidence::missing( __( '<meta name="robots">', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        if ( str_contains( mb_strtolower( $robots ), 'noindex' ) ) {
            return [ [ 'id' => 'meta_robots', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'value' => $robots ], 'evidence' => Evidence::tag( '<meta name="robots" content="' . $robots . '">', __( 'prevents indexing', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        return [ [ 'id' => 'meta_robots', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'value' => $robots ] ] ];
    }

    private static function check_viewport( \DOMXPath $xpath ): array {
        $viewport = self::meta( $xpath, 'name', 'viewport' );

        if ( ! $viewport ) {
            return [ [ 'id' => 'meta_viewport', 'severity' => 'error', 'category' => 'seo', 'context' => [ 'value' => '' ], 'evidence' => Evidence::missing( __( '<meta name="viewport">', 'baloa-structure-auditor-seo' ) ) ] ];
        }
        return [ [ 'id' => 'meta_viewport', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'value' => $viewport ] ] ];
    }

    private static function check_open_graph( \DOMXPath $xpath ): array {
        $og_fields  = [
            'og:title'       => 'OG Title',
            'og:description' => 'OG Description',
            'og:image'       => 'OG Image',
            'og:type'        => 'OG Type',
            'og:url'         => 'OG URL',
        ];
        $og_missing = [];
        $checks = [];

        foreach ( $og_fields as $prop => $label ) {
            $val = self::meta( $xpath, 'property', $prop );
            if ( $val ) {
                $checks[] = [ 'id' => 'og_' . str_replace( ':', '_', $prop ), 'severity' => 'pass', 'category' => 'seo', 'message' => "{$label}: " . mb_substr( $val, 0, 80 ), 'context' => [ 'value' => $val ] ];
            } else {
                $og_missing[] = $prop;
            }
        }

        if ( ! empty( $og_missing ) ) {
            $checks[] = [ 'id' => 'og_incomplete', 'severity' => 'warning', 'category' => 'seo', 'context' => [ 'missing' => $og_missing ], 'evidence' => Evidence::missing( implode( ', ', $og_missing ) ) ];
        }

        return $checks;
    }

    private static function check_twitter_card( \DOMXPath $xpath ): array {
        $tw_card = self::meta( $xpath, 'name', 'twitter:card' );
        $checks = [];

        if ( ! $tw_card ) {
            $checks[] = [ 'id' => 'twitter_card', 'severity' => 'warning', 'category' => 'seo', 'context' => [ 'value' => '' ], 'evidence' => Evidence::missing( __( '<meta name="twitter:card">', 'baloa-structure-auditor-seo' ) ) ];
        } else {
            $checks[] = [ 'id' => 'twitter_card', 'severity' => 'pass', 'category' => 'seo', 'context' => [ 'value' => $tw_card ] ];
        }

        $tw_fields  = [ 'twitter:title', 'twitter:description', 'twitter:image' ];
        $tw_missing = [];

        foreach ( $tw_fields as $name ) {
            // X usa og:title, og:description y og:image cuando falta la etiqueta twitter: equivalente.
            $val = self::meta( $xpath, 'name', $name ) ?: self::meta( $xpath, 'property', str_replace( 'twitter:', 'og:', $name ) );
            if ( $val ) {
                $checks[] = [ 'id' => 'twitter_' . str_replace( 'twitter:', '', $name ), 'severity' => 'pass', 'category' => 'seo', 'message' => "{$name}: " . mb_substr( $val, 0, 80 ), 'context' => [ 'value' => $val ] ];
            } else {
                $tw_missing[] = $name;
            }
        }

        if ( ! empty( $tw_missing ) ) {
            $checks[] = [
                'id'       => 'twitter_incomplete',
                'severity' => 'warning',
                'category' => 'seo',
                /* translators: %s: etiquetas que faltan */
                'message'  => sprintf( __( 'The X (Twitter) preview is missing: %s.', 'baloa-structure-auditor-seo' ), implode( ', ', array_map( static fn( $t ) => $t . ' (ni ' . str_replace( 'twitter:', 'og:', $t ) . ')', $tw_missing ) ) ),
                'context'  => [ 'missing' => $tw_missing ],
                'evidence' => Evidence::missing( implode( ', ', $tw_missing ) ),
            ];
        }

        return $checks;
    }

    private static function meta( \DOMXPath $xpath, string $attr, string $value ): string {
        $node = $xpath->query( "//meta[@{$attr}='{$value}']/@content" )->item(0);
        return trim( $node?->nodeValue ?? '' );
    }

    private static function extract_all( \DOMXPath $xpath ): array {
        $nodes  = $xpath->query( '//meta[@name or @property]' );
        $result = [];
        foreach ( $nodes as $node ) {
            $key = $node->getAttribute( 'name' ) ?: $node->getAttribute( 'property' );
            $val = $node->getAttribute( 'content' );
            if ( $key ) $result[ $key ] = $val;
        }
        return $result;
    }

	public function id(): string {
		return 'metatags';
	}
}
