<?php
/**
 * BaloaStructureAuditorSEO\Services\MarkdownNegotiationService
 *
 * Intercepts requests with Accept: text/markdown and returns semantic, clean Markdown for AI agents.
 *
 * @package SEO_Structure_Inspector
 * @since   2.6.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Core\Utils\MarkdownConverter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MarkdownNegotiationService {

	const OPTION_ENABLED = 'baloa_markdown_negotiation_enabled';

	/**
	 * Register negotiation hook.
	 */
	public static function register_hooks(): void {
		add_action( 'template_redirect', [ __CLASS__, 'handle_negotiation' ], 5 );
	}

	/**
	 * Handles content negotiation when Markdown is requested.
	 */
	public static function handle_negotiation(): void {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return;
		}

		if ( ! self::is_enabled() || ! self::is_markdown_requested() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) ) {
			if ( is_front_page() || is_home() ) {
				self::render_front_page_markdown();
			}
			return;
		}

		// Never expose unpublished or password-protected content.
		if ( 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return;
		}

		self::render_markdown( $post );
	}

	/**
	 * Checks if client explicitly requested markdown via Accept header or query parameters.
	 */
	public static function is_markdown_requested(): bool {
		// 1. Check HTTP Accept header.
		if ( isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			$accept = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) );
			if ( str_contains( strtolower( $accept ), 'text/markdown' ) ) {
				return true;
			}
		}

		// 2. Check query parameter 'format' (?format=markdown or ?format=md).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public GET parameter for AI content negotiation.
		if ( isset( $_GET['format'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public GET parameter for AI content negotiation.
			$format = strtolower( sanitize_text_field( wp_unslash( $_GET['format'] ) ) );
			if ( in_array( $format, [ 'markdown', 'md' ], true ) ) {
				return true;
			}
		}

		// 3. Check query parameter 'ai' (?ai=1, ?ai=true, ?ai=markdown).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public GET parameter for AI content negotiation.
		if ( isset( $_GET['ai'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public GET parameter for AI content negotiation.
			$ai = strtolower( sanitize_text_field( wp_unslash( $_GET['ai'] ) ) );
			if ( in_array( $ai, [ '1', 'true', 'markdown', 'md' ], true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Generates complete markdown document with frontmatter for a post.
	 */
	public static function generate_markdown_for_post( \WP_Post $post ): string {
		$raw_html = apply_filters( 'the_content', $post->post_content );
		$body_md  = MarkdownConverter::convert( (string) $raw_html );
		$tokens   = MarkdownConverter::estimate_tokens( $body_md );
		$yaml     = self::build_frontmatter( $post, $tokens );

		return $yaml . "\n\n" . $body_md;
	}

	/**
	 * Renders and sends Markdown response directly to the client.
	 */
	private static function render_markdown( \WP_Post $post ): void {
		$response = self::generate_markdown_for_post( $post );
		$tokens   = MarkdownConverter::estimate_tokens( $response );

		self::send_headers( $tokens );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text markdown response
		echo $response;
		exit;
	}

	/**
	 * Sends HTTP headers for the Markdown response.
	 */
	private static function send_headers( int $tokens ): void {
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Vary: Accept' );
		header( sprintf( 'x-markdown-tokens: %d', $tokens ) );
		header( 'Cache-Control: public, max-age=3600, stale-while-revalidate=86400' );
	}

	/**
	 * Builds structured YAML frontmatter for LLM/RAG context.
	 */
	private static function build_frontmatter( \WP_Post $post, int $tokens ): string {
		$author = get_the_author_meta( 'display_name', (int) $post->post_author );
		$url    = (string) get_permalink( $post );
		$date   = get_the_date( 'c', $post );

		$escape_yaml = static fn( string $v ): string => str_replace( [ "\\", '"' ], [ "\\\\", '\"' ], $v );

		$lines = [
			'---',
			sprintf( 'title: "%s"', $escape_yaml( $post->post_title ) ),
			sprintf( 'url: "%s"', esc_url( $url ) ),
			sprintf( 'author: "%s"', $escape_yaml( (string) $author ) ),
			sprintf( 'published_at: "%s"', $escape_yaml( (string) $date ) ),
			sprintf( 'estimated_tokens: %d', $tokens ),
			'generator: "Baloa Structure Auditor - Agent Readiness Platform"',
			'---',
		];

		return implode( "\n", $lines );
	}

	/**
	 * Serves a clean markdown representation for the site front page.
	 */
	private static function render_front_page_markdown(): void {
		$site_name   = get_bloginfo( 'name' );
		$site_desc   = get_bloginfo( 'description' );
		$home_url    = home_url( '/' );
		$escape_yaml = static fn( string $v ): string => str_replace( [ "\\", '"' ], [ "\\\\", '\"' ], $v );

		$lines = [
			'---',
			sprintf( 'title: "%s"', $escape_yaml( (string) $site_name ) ),
			sprintf( 'url: "%s"', esc_url( $home_url ) ),
			sprintf( 'description: "%s"', $escape_yaml( (string) $site_desc ) ),
			'generator: "Baloa Structure Auditor - Agent Readiness Platform"',
			'---',
			'',
			'# ' . $site_name,
			'',
			'> ' . $site_desc,
			'',
			'## ' . __( 'Contenido Destacado', 'baloa-structure-auditor-seo' ),
			'',
		];

		$recent_posts = get_posts( [
			'numberposts' => 10,
			'post_status' => 'publish',
		] );

		foreach ( (array) $recent_posts as $p ) {
			$lines[] = sprintf( '- [%s](%s)', get_the_title( $p ), get_permalink( $p ) );
		}

		$response = implode( "\n", $lines ) . "\n";
		$tokens   = MarkdownConverter::estimate_tokens( $response );

		self::send_headers( $tokens );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $response;
		exit;
	}

	/**
	 * Checks if Markdown negotiation is enabled.
	 */
	public static function is_enabled(): bool {
		$val = get_option( 'baloa_enable_markdown_negotiation', null );
		if ( null === $val ) {
			$val = get_option( self::OPTION_ENABLED, false );
		}
		if ( is_bool( $val ) ) {
			return $val;
		}
		return ! in_array( strtolower( (string) $val ), [ 'no', '0', 'false', 'off', '' ], true );
	}
}
