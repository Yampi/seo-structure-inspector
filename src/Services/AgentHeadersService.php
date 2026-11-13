<?php
/**
 * BaloaStructureAuditorSEO\Services\AgentHeadersService
 *
 * Emits HTTP Link response headers (RFC 8288) for AI agents to discover llms.txt and sitemaps.
 *
 * @package SEO_Structure_Inspector
 * @since   2.6.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AgentHeadersService {

	const OPTION_ENABLED = 'baloa_agent_link_headers_enabled';

	/**
	 * Register hooks for header emission.
	 */
	public static function register_hooks(): void {
		add_filter( 'wp_headers', [ __CLASS__, 'filter_headers' ], 10, 1 );
	}

	/**
	 * Injects RFC 8288 Link headers into the response.
	 *
	 * @param array<string, string> $headers Existing HTTP headers.
	 * @return array<string, string> Modified headers.
	 */
	public static function filter_headers( array $headers ): array {
		if ( ! self::is_enabled() ) {
			return $headers;
		}

		$links_str = self::get_link_header_value();
		if ( empty( $links_str ) ) {
			return $headers;
		}

		if ( ! empty( $headers['Link'] ) ) {
			$headers['Link'] .= ', ' . $links_str;
		} else {
			$headers['Link'] = $links_str;
		}

		return $headers;
	}

	/**
	 * Assembles the RFC 8288 link header string.
	 */
	public static function get_link_header_value(): string {
		$links = self::build_default_links();
		$filtered_links = apply_filters( 'baloa_agent_link_headers', $links );

		if ( ! is_array( $filtered_links ) || empty( $filtered_links ) ) {
			return '';
		}

		return implode( ', ', array_unique( $filtered_links ) );
	}

	/**
	 * Builds default discovery relations.
	 *
	 * @return array<int, string>
	 */
	private static function build_default_links(): array {
		$site_url = home_url();
		$links    = [];

		$links[] = sprintf( '<%s/llms.txt>; rel="service-doc"', untrailingslashit( $site_url ) );
		$links[] = sprintf( '<%s/sitemap.xml>; rel="sitemap"', untrailingslashit( $site_url ) );

		return $links;
	}

	/**
	 * Checks if link header emission is enabled.
	 */
	public static function is_enabled(): bool {
		$val = get_option( self::OPTION_ENABLED, true );
		if ( is_bool( $val ) ) {
			return $val;
		}
		return ! in_array( strtolower( (string) $val ), [ 'no', '0', 'false', 'off' ], true );
	}
}
