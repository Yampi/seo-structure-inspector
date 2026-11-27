<?php
/**
 * BaloaStructureAuditorSEO\Services\AgentDiscoveryService
 *
 * Serves virtual /.well-known/api-catalog (RFC 9727) and /.well-known/search (Search for Agents)
 * endpoints for AI agents and machine-readable site discovery.
 *
 * @package SEO_Structure_Inspector
 * @since   5.4.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Core\Utils\MarkdownConverter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AgentDiscoveryService {

	public const OPTION_API_CATALOG  = 'baloa_agent_api_catalog_enabled';
	public const OPTION_AGENT_SEARCH = 'baloa_agent_search_enabled';

	/**
	 * Registers front-end interception for virtual /.well-known/ endpoints.
	 */
	public static function register_hooks(): void {
		add_action( 'init', [ __CLASS__, 'maybe_serve_well_known' ], 1 );
	}

	/**
	 * Intercepts /.well-known/api-catalog and /.well-known/search requests.
	 */
	public static function maybe_serve_well_known(): void {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}

		$path = trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' );

		if ( '.well-known/api-catalog' === $path && self::is_api_catalog_enabled() ) {
			self::serve_api_catalog();
		} elseif ( '.well-known/search' === $path && self::is_agent_search_enabled() ) {
			self::serve_agent_search();
		}
	}

	/**
	 * Builds the RFC 9727 API Catalog linkset payload.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_api_catalog(): array {
		$site_url = untrailingslashit( home_url() );
		$rest_url = function_exists( 'rest_url' ) ? rest_url() : $site_url . '/wp-json/';

		$linkset = [
			[
				'anchor'       => esc_url_raw( $rest_url ),
				'service-desc' => [ [ 'href' => esc_url_raw( $rest_url ), 'type' => 'application/json' ] ],
				'service-doc'  => [ [ 'href' => esc_url_raw( $site_url . '/llms.txt' ), 'type' => 'text/markdown' ] ],
				'status'       => [ [ 'href' => esc_url_raw( rtrim( $rest_url, '/' ) . '/wp/v2/types' ), 'type' => 'application/json' ] ],
			],
		];

		if ( self::is_agent_search_enabled() ) {
			$linkset[] = [
				'anchor'       => esc_url_raw( $site_url . '/.well-known/search' ),
				'service-desc' => [ [ 'href' => esc_url_raw( $site_url . '/.well-known/search' ), 'type' => 'text/markdown' ] ],
			];
		}

		return [ 'linkset' => apply_filters( 'baloa_agent_api_catalog_linkset', $linkset ) ];
	}

	/**
	 * Executes a safe public search and renders Markdown for AI agents.
	 */
	public static function render_search_markdown( string $query, int $limit = 5 ): string {
		$clean_query = mb_substr( trim( sanitize_text_field( $query ) ), 0, 200 );
		$limit       = max( 1, min( 10, $limit ) );

		if ( '' === $clean_query ) {
			return self::build_search_descriptor();
		}

		$posts = self::query_public_posts( $clean_query, $limit );
		return self::format_search_results( $clean_query, $posts );
	}

	/**
	 * Checks whether /.well-known/api-catalog is enabled.
	 */
	public static function is_api_catalog_enabled(): bool {
		return self::read_bool_option( self::OPTION_API_CATALOG, false );
	}

	/**
	 * Checks whether /.well-known/search is enabled.
	 */
	public static function is_agent_search_enabled(): bool {
		return self::read_bool_option( self::OPTION_AGENT_SEARCH, false );
	}

	private static function read_bool_option( string $option, bool $default ): bool {
		$val = get_option( $option, $default );
		if ( is_bool( $val ) ) {
			return $val;
		}
		return ! in_array( strtolower( trim( (string) $val ) ), [ 'no', '0', 'false', 'off', '' ], true );
	}

	private static function serve_api_catalog(): void {
		$json = wp_json_encode( self::build_api_catalog(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		if ( ! headers_sent() ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 200 );
			}
			header( 'Content-Type: application/linkset+json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
			header( 'X-Robots-Tag: noindex', false );
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded JSON linkset response.
		echo (string) $json;
		exit;
	}

	private static function serve_agent_search(): void {
		[ $query, $limit ] = self::extract_search_params();
		$markdown          = self::render_search_markdown( $query, $limit );
		$tokens            = MarkdownConverter::estimate_tokens( $markdown );

		if ( ! headers_sent() ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 200 );
			}
			header( 'Content-Type: text/markdown; charset=utf-8' );
			header( 'Allow: GET, HEAD, QUERY, POST' );
			header( sprintf( 'x-markdown-tokens: %d', $tokens ) );
			header( 'Cache-Control: public, max-age=300' );
			header( 'X-Robots-Tag: noindex', false );
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text markdown response.
		echo $markdown;
		exit;
	}

	/**
	 * Extracts search query and limit from GET or QUERY/POST request body.
	 *
	 * @return array{0: string, 1: int}
	 */
	public static function extract_search_params( ?string $raw_body = null ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search endpoint for AI agents.
		$query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search endpoint for AI agents.
		$limit = isset( $_GET['limit'] ) ? abs( (int) sanitize_text_field( wp_unslash( $_GET['limit'] ) ) ) : 5;

		if ( '' === $query ) {
			[ $query, $body_limit ] = self::parse_request_body( $raw_body );
			if ( $body_limit > 0 ) {
				$limit = $body_limit;
			}
		}

		return [ $query, max( 1, min( 10, $limit ?: 5 ) ) ];
	}

	/**
	 * Parses JSON or plain-text search query from HTTP QUERY/POST body.
	 *
	 * @return array{0: string, 1: int}
	 */
	private static function parse_request_body( ?string $raw_body ): array {
		$method = isset( $_SERVER['REQUEST_METHOD'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
			: 'GET';
		if ( null === $raw_body && ! in_array( $method, [ 'QUERY', 'POST' ], true ) ) {
			return [ '', 0 ];
		}
		$body = trim( (string) ( $raw_body ?? file_get_contents( 'php://input' ) ) );
		if ( '' === $body ) {
			return [ '', 0 ];
		}
		$decoded = json_decode( $body, true );
		if ( is_array( $decoded ) ) {
			$q   = sanitize_text_field( (string) ( $decoded['query'] ?? $decoded['q'] ?? '' ) );
			$lim = isset( $decoded['limit'] ) ? abs( (int) $decoded['limit'] ) : 0;
			return [ $q, $lim ];
		}
		return [ sanitize_text_field( $body ), 0 ];
	}

	/**
	 * Queries published, non-password-protected public content.
	 *
	 * @return array<int, object>
	 */
	private static function query_public_posts( string $query, int $limit ): array {
		$post_types = apply_filters( 'baloa_agent_search_post_types', [ 'post', 'page' ] );
		$posts      = get_posts( [
			's'              => $query,
			'post_type'      => is_array( $post_types ) ? $post_types : [ 'post', 'page' ],
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'has_password'   => false,
		] );
		return is_array( $posts ) ? $posts : [];
	}

	private static function build_search_descriptor(): string {
		$site_name = (string) get_bloginfo( 'name' );
		$endpoint  = esc_url_raw( untrailingslashit( home_url() ) . '/.well-known/search' );
		$lines     = [
			'---',
			'endpoint: "' . $endpoint . '"',
			'methods: ["GET", "QUERY", "POST"]',
			'format: "text/markdown"',
			'---',
			'',
			'# Search for Agents — ' . $site_name,
			'',
			'Query this site using `GET ' . $endpoint . '?q=<terms>&limit=5` or `QUERY ' . $endpoint . '` with a JSON body `{"query":"<terms>","limit":5}`.',
			'',
		];
		return implode( "\n", $lines );
	}

	/**
	 * Formats matched posts as concise Markdown chunks for LLM consumption.
	 *
	 * @param array<int, object> $posts Matched WP_Post objects.
	 */
	private static function format_search_results( string $query, array $posts ): string {
		$escape = static fn( string $v ): string => str_replace( [ '\\', '"' ], [ '\\\\', '\"' ], $v );
		$lines  = [
			'---',
			'query: "' . $escape( $query ) . '"',
			'results: ' . count( $posts ),
			'format: "text/markdown"',
			'---',
			'',
			'# Search results for: ' . $query,
			'',
		];

		if ( empty( $posts ) ) {
			$lines[] = 'No matching published content found.';
			return implode( "\n", $lines ) . "\n";
		}

		foreach ( $posts as $post ) {
			$lines[] = self::format_single_result( $post );
		}

		return implode( "\n", $lines );
	}

	private static function format_single_result( object $post ): string {
		$id      = (int) ( $post->ID ?? 0 );
		$title   = (string) ( $post->post_title ?? ( $id > 0 ? get_the_title( $id ) : '' ) );
		$url     = $id > 0 ? (string) get_permalink( $id ) : home_url( '/' );
		$excerpt = self::extract_post_snippet( $post );

		$block = "## [{$title}]({$url})\n";
		if ( '' !== $excerpt ) {
			$block .= "\n{$excerpt}\n";
		}
		return $block . "\n";
	}

	private static function extract_post_snippet( object $post ): string {
		$raw = (string) ( $post->post_excerpt ?? '' );
		if ( '' === trim( $raw ) ) {
			$raw = (string) ( $post->post_content ?? '' );
		}
		$md = trim( MarkdownConverter::convert( $raw ) );
		if ( mb_strlen( $md ) > 400 ) {
			return rtrim( mb_substr( $md, 0, 397 ) ) . '…';
		}
		return $md;
	}
}
