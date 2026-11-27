<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\Links\ExternalLinksCheck
 *
 * Checks external links count and links without anchor text.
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

class ExternalLinksCheck {

	public static function build_count_check( int $count ): array {
		if ( $count === 0 ) {
			return [
				'id'             => 'links_external_count',
				'severity'       => 'warning',
				'category'       => 'seo',
				'message'        => __( 'No external links', 'baloa-structure-auditor-seo' ),
				'evidence'       => Evidence::missing( __( 'Links to external sources', 'baloa-structure-auditor-seo' ) ),
				'recommendation' => __( 'Add links to authoritative external sources (studies, official documentation, reference sites). Outbound links to relevant sources are a quality signal for Google and improve the content\'s credibility for LLMs.', 'baloa-structure-auditor-seo' ),
			];
		}
		return [
			'id'       => 'links_external_count',
			'severity' => 'pass',
			'category' => 'seo',
			'message'  => sprintf( __( '%s external link(s) found', 'baloa-structure-auditor-seo' ), $count ),
			'context'  => [ 'count' => $count ],
		];
	}

	public static function build_no_anchor_check( int $count, array $samples = [], array $rows = [] ): array {
		if ( $count <= 0 ) {
			return [
				'id'       => 'links_no_anchor_text',
				'severity' => 'pass',
				'category' => 'seo',
				'message'  => __( 'All links have anchor text', 'baloa-structure-auditor-seo' ),
			];
		}
		$items = array_slice( $samples, 0, 15 );
		$hrefs = array_slice( array_unique( array_column( $items, 'href' ) ), 0, 3 );
		return [
			'id'             => 'links_no_anchor_text',
			'severity'       => 'warning',
			'category'       => 'seo',
			'message'        => sprintf( __( '%s link(s) without anchor text or an accessible name (aria-label, alt or title): ', 'baloa-structure-auditor-seo' ), $count ) . implode( ', ', $hrefs ),
			'recommendation' => __( 'Add descriptive text to all links. Anchor text is a relevance signal for Google and essential for accessibility. Avoid empty or generic texts.', 'baloa-structure-auditor-seo' ),
			'context'        => [ 'count' => $count, 'samples' => $items, 'items' => $items ],
			'evidence'       => Evidence::rows( $rows ),
		];
	}
}
