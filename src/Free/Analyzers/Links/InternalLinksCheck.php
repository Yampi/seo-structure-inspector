<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\Links\InternalLinksCheck
 *
 * Checks internal links count and nofollow attributes.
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

class InternalLinksCheck {

	public static function build_count_check( int $count ): array {
		$check = [ 'id' => 'links_internal_count', 'category' => 'seo' ];
		if ( $count === 0 ) {
			return array_merge( $check, [ 'severity' => 'error', 'evidence' => Evidence::missing( __( 'Internal links', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No internal links', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add internal links to other relevant pages on your site. They help distribute authority, help search engines discover content and help users navigate.', 'baloa-structure-auditor-seo' ) ] );
		}
		if ( $count < 3 ) {
			return array_merge( $check, [ 'severity' => 'warning', 'message' => ( 1 === $count ? __( 'Only 1 internal link', 'baloa-structure-auditor-seo' ) : sprintf( __( 'Only %s internal links', 'baloa-structure-auditor-seo' ), $count ) ) . __( ' (at least 3 are recommended)', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add more internal links. Between 3 and 5 per page help distribute authority and help search engines discover your content.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count ], 'evidence' => Evidence::metric( (float) $count, 3, null, __( ' links', 'baloa-structure-auditor-seo' ) ) ] );
		}
		return array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s internal links found', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count ] ] );
	}

	public static function build_nofollow_check( int $count, array $rows = [] ): ?array {
		if ( $count <= 0 ) {
			return null;
		}

		return [
			'id'             => 'links_internal_nofollow',
			'severity'       => 'warning',
			'category'       => 'seo',
			'message'        => sprintf( __( '%s internal link(s) with rel="nofollow"', 'baloa-structure-auditor-seo' ), $count ),
			'recommendation' => __( 'Internal links with nofollow block the transfer of PageRank between your own pages. Remove nofollow from internal links unless you have a specific technical reason.', 'baloa-structure-auditor-seo' ),
			'context'        => [ 'count' => $count ],
			'evidence'       => Evidence::rows( $rows ),
		];
	}
}
