<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\Links\CanonicalCheck
 *
 * Checks canonical URL presence and correctness.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers\Links;

use BaloaStructureAuditorSEO\Core\Evidence;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CanonicalCheck {

	public static function build_check( \DOMXPath $xpath, string $page_url ): array {
		$canonical = trim( $xpath->query( '//link[translate(@rel,"CANONICAL","canonical")="canonical"]/@href' )->item(0)?->nodeValue ?? '' );
		if ( ! $canonical ) {
			return [
				'id'             => 'links_canonical',
				'severity'       => 'warning',
				'category'       => 'seo',
				'message'        => __( 'Canonical URL missing', 'baloa-structure-auditor-seo' ),
				'evidence'       => Evidence::missing( __( '<link rel="canonical">', 'baloa-structure-auditor-seo' ) ),
				'recommendation' => __( 'Add a canonical to avoid duplicate content problems. Without it, Google may index incorrect versions of the URL (with/without a trailing slash, with parameters, etc.).', 'baloa-structure-auditor-seo' ),
				'context'        => [ 'value' => $canonical ],
			];
		}
		return self::check_canonical_url( $canonical, $page_url );
	}

	private static function normalize_url_for_compare( string $url ): string {
		$p = wp_parse_url( trim( $url ) );
		if ( ! is_array( $p ) || empty( $p['host'] ) ) {
			return rtrim( strtolower( rawurldecode( trim( $url ) ) ), '/' );
		}
		$scheme = strtolower( (string) ( $p['scheme'] ?? 'https' ) );
		$host   = strtolower( (string) $p['host'] );
		$path   = rtrim( rawurldecode( (string) ( $p['path'] ?? '' ) ), '/' );
		$query  = '';
		if ( ! empty( $p['query'] ) ) {
			parse_str( (string) $p['query'], $params );
			foreach ( array_keys( $params ) as $k ) {
				$kl = strtolower( (string) $k );
				if ( str_starts_with( $kl, 'utm_' ) || in_array( $kl, [ 'fbclid', 'gclid', 'ref' ], true ) ) {
					unset( $params[ $k ] );
				}
			}
			if ( ! empty( $params ) ) {
				ksort( $params );
				$query = '?' . http_build_query( $params );
			}
		}
		return $scheme . '://' . $host . $path . $query;
	}

	private static function check_canonical_url( string $canonical, string $page_url ): array {
		$self_ref = self::normalize_url_for_compare( $canonical ) === self::normalize_url_for_compare( $page_url );
		$check = [ 'id' => 'links_canonical', 'category' => 'seo' ];
		if ( $self_ref ) {
			return array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( 'Canonical is correct and self-referencing: %s', 'baloa-structure-auditor-seo' ), $canonical ), 'context' => [ 'value' => $canonical ] ] );
		}
		return array_merge( $check, [ 'severity' => 'warning', 'message' => sprintf( __( 'Canonical points to a different URL: %s', 'baloa-structure-auditor-seo' ), $canonical ), 'recommendation' => __( 'The canonical points to a URL different from the analyzed page. Check whether it is intentional. If it is not, fix it to point to the current URL.', 'baloa-structure-auditor-seo' ), 'context' => [ 'canonical' => $canonical, 'page' => $page_url ], 'evidence' => Evidence::compare( [ [ 'source' => __( 'This page', 'baloa-structure-auditor-seo' ), 'value' => $page_url ], [ 'source' => 'Canonical', 'value' => $canonical ] ], __( 'The canonical points to another URL', 'baloa-structure-auditor-seo' ) ) ] );
	}
}
