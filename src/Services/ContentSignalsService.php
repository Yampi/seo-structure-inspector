<?php
/**
 * BaloaStructureAuditorSEO\Services\ContentSignalsService
 *
 * Injects Content-Signals (IETF draft-romm-aipref-contentsignals) into robots.txt for AI governance.
 *
 * @package SEO_Structure_Inspector
 * @since   2.6.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ContentSignalsService {

	const OPTION_ENABLED = 'baloa_content_signals_enabled';
	const OPTION_CONFIG  = 'baloa_content_signals_config';

	/**
	 * Register hooks for robots.txt injection.
	 */
	public static function register_hooks(): void {
		add_filter( 'robots_txt', [ __CLASS__, 'filter_robots_txt' ], 15, 2 );
	}

	/**
	 * Injects Content-Signal directives into robots.txt.
	 *
	 * @param string $output Existing robots.txt content.
	 * @param bool   $public Whether the site is public.
	 * @return string Modified robots.txt.
	 */
	public static function filter_robots_txt( string $output, bool $public ): string {
		if ( ! $public || ! self::is_enabled() ) {
			return $output;
		}

		$directive = self::get_signals_directive();
		if ( empty( $directive ) ) {
			return $output;
		}

		$snippet = "\n# Content Signals (AI Governance - contentsignals.org)\nUser-agent: *\n" . $directive . "\n";
		return $output . $snippet;
	}

	/**
	 * Formats the Content-Signal directive line.
	 */
	public static function get_signals_directive(): string {
		$config = self::get_config();
		$parts  = [];

		foreach ( [ 'ai-train', 'search', 'ai-input' ] as $key ) {
			if ( isset( $config[ $key ] ) && in_array( $config[ $key ], [ 'yes', 'no' ], true ) ) {
				$parts[] = sprintf( '%s=%s', $key, $config[ $key ] );
			}
		}

		if ( empty( $parts ) ) {
			return '';
		}

		return 'Content-Signal: ' . implode( ', ', $parts );
	}

	/**
	 * Retrieves current configuration with safe defaults.
	 *
	 * @return array<string, string>
	 */
	public static function get_config(): array {
		$defaults = [
			'ai-train' => 'no',
			'search'   => 'yes',
			'ai-input' => 'yes',
		];

		$saved = get_option( self::OPTION_CONFIG, [] );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Checks if Content-Signals injection is enabled.
	 */
	public static function is_enabled(): bool {
		$val = get_option( self::OPTION_ENABLED, true );
		if ( is_bool( $val ) ) {
			return $val;
		}
		return ! in_array( strtolower( (string) $val ), [ 'no', '0', 'false', 'off' ], true );
	}
}
