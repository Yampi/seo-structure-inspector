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
		$site_url = untrailingslashit( home_url() );
		$links    = [
			sprintf( '<%s/llms.txt>; rel="service-doc"', $site_url ),
		];

		$sitemap = self::resolve_sitemap_url();
		if ( '' !== $sitemap ) {
			$links[] = sprintf( '<%s>; rel="sitemap"', $sitemap );
		}

		if ( class_exists( AgentDiscoveryService::class ) && AgentDiscoveryService::is_api_catalog_enabled() ) {
			$links[] = sprintf( '<%s/.well-known/api-catalog>; rel="api-catalog"', $site_url );
		}

		return $links;
	}

	/**
	 * Resolves the active XML sitemap URL without HTTP requests.
	 */
	public static function resolve_sitemap_url(): string {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( '\RankMath' ) ) {
			return home_url( '/sitemap_index.xml' );
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return home_url( '/sitemap.xml' );
		}
		if ( function_exists( 'get_sitemap_url' ) ) {
			$server = function_exists( 'wp_sitemaps_get_server' ) ? wp_sitemaps_get_server() : null;
			if ( $server && ! $server->sitemaps_enabled() ) {
				return '';
			}
			$core = get_sitemap_url( 'index' );
			return is_string( $core ) ? $core : '';
		}
		return untrailingslashit( home_url() ) . '/sitemap.xml';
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
