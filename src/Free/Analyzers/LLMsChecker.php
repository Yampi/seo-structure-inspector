<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\LLMsChecker
 *
 * Verifies presence and quality of llms.txt (GEO standard) and robots.txt.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\Http;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LLMsChecker extends BaseAnalyzer {

	/**
	 * Bots que, según su empresa, solo recogen contenido para entrenar modelos: bloquearlos no
	 * afecta a aparecer en sus búsquedas (OpenAI, Anthropic y Google lo documentan).
	 */
	const TRAINING_CRAWLERS = [ 'GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider' ];

	const AI_CRAWLERS = [
		'GPTBot'             => 'OpenAI / ChatGPT',
		'OAI-SearchBot'      => 'OpenAI / ChatGPT Search',
		'ChatGPT-User'       => 'OpenAI / ChatGPT User',
		'ClaudeBot'          => 'Anthropic / Claude',
		'Claude-SearchBot'   => 'Anthropic / Claude Search',
		'Claude-User'        => 'Anthropic / Claude User',
		'Google-Extended'    => 'Google Gemini / AI Overviews',
		'PerplexityBot'      => 'Perplexity AI',
		'Perplexity-User'    => 'Perplexity AI User',
		'Applebot-Extended'  => 'Apple Intelligence',
		'Applebot'           => 'Apple / Siri',
		'Amazonbot'          => 'Amazon / Alexa AI',
		'FacebookBot'        => 'Meta AI',
		'Meta-ExternalAgent' => 'Meta AI Search',
		'DuckAssistBot'      => 'DuckDuckGo AI Answers',
		'Bytespider'         => 'ByteDance / TikTok AI',
		'CCBot'              => 'Common Crawl (datasets IA)',
		'anthropic-ai'       => 'Anthropic crawler',
		'cohere-ai'          => 'Cohere AI',
	];

	public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
		return self::analyze_basic( $html, $url, $context_array );
	}

	public static function analyze_basic( string $html, string $url = '', array $context = [] ): AnalyzerResult {
		$page_url = ! empty( $url ) ? $url : $html;
		$base_url = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::get_base_url( $page_url );
		$checks  = [];
		$details = [];

		self::check_llms_files( $base_url, $checks, $details );
		$robots_body = self::check_robots_txt( $base_url, $checks, $details );
		self::check_sitemap( $base_url, $robots_body, $checks, $details );
		self::check_agent_link_headers( $base_url, $checks, $details );
		self::check_markdown_negotiation( $page_url, $checks, $details );
		self::check_agent_well_known( $base_url, $checks, $details );
		self::check_citation_readiness( $html, $checks, $details );
		self::check_token_density( $html, $checks, $details );
		self::check_entity_grounding( $html, $checks, $details );

		return ScoringEngine::build_result( $checks, $details );
	}

	private static function check_llms_files( string $base_url, array &$checks, array &$details ): void {
		$llms      = self::fetch_file( $base_url . '/llms.txt' );
		$llms_full = self::fetch_file( $base_url . '/llms-full.txt' );

		$details['llms_found']        = $llms['found'];
		$details['llms_full_found']   = $llms_full['found'];
		$details['llms_preview']      = $llms['found'] ? mb_substr( $llms['body'], 0, 400 ) : null;
		$details['has_physical_llms'] = defined( 'ABSPATH' ) && file_exists( ABSPATH . 'llms.txt' );

		self::evaluate_llms_main_check( $llms, $checks );
		self::evaluate_llms_full_check( $llms_full, $checks );
	}

	private static function evaluate_llms_main_check( array $llms, array &$checks ): void {
		if ( ! $llms['found'] ) {
			$checks[] = [ 'id' => 'llms_txt_present', 'severity' => 'error', 'category' => 'geo', 'evidence' => Evidence::missing( __( '/llms.txt', 'baloa-structure-auditor-seo' ) ), 'message' => '/llms.txt ausente', 'recommendation' => __( 'Create an /llms.txt file at the root of your site. It is the GEO standard for guiding LLMs (ChatGPT, Claude, Perplexity) through your site\'s content. See the spec at https://llmstxt.org', 'baloa-structure-auditor-seo' ) ];
			return;
		}
		$checks[] = [ 'id' => 'llms_txt_present', 'severity' => 'pass', 'category' => 'geo', 'message' => '/llms.txt encontrado' ];
		foreach ( self::validate_llms_structure( $llms['body'] ) as $c ) {
			$checks[] = $c;
		}
	}

	private static function evaluate_llms_full_check( array $llms_full, array &$checks ): void {
		if ( ! $llms_full['found'] ) {
			$checks[] = [ 'id' => 'llms_full_txt_present', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::missing( __( '/llms-full.txt', 'baloa-structure-auditor-seo' ) ), 'message' => '/llms-full.txt ausente (opcional pero recomendado)', 'recommendation' => __( 'Create /llms-full.txt with your site\'s full content in Markdown format. It lets LLMs access all your content in a single request, improving the chances of being cited.', 'baloa-structure-auditor-seo' ) ];
			return;
		}
		$checks[] = [ 'id' => 'llms_full_txt_present', 'severity' => 'pass', 'category' => 'geo', 'message' => '/llms-full.txt encontrado' ];
	}

	/**
	 * @return string Contenido de robots.txt ('' si no existe).
	 */
	private static function check_robots_txt( string $base_url, array &$checks, array &$details ): string {
		$robots = self::fetch_file( $base_url . '/robots.txt' );
		$details['robots_found']        = $robots['found'];
		$details['has_physical_robots'] = defined( 'ABSPATH' ) && file_exists( ABSPATH . 'robots.txt' );

		if ( ! $robots['found'] ) {
			$checks[] = [ 'id' => 'robots_txt_present', 'severity' => 'error', 'category' => 'seo', 'evidence' => Evidence::missing( __( '/robots.txt', 'baloa-structure-auditor-seo' ) ), 'message' => '/robots.txt ausente', 'recommendation' => __( 'Create a /robots.txt. It is essential for controlling which crawlers (including AI ones) can access your site.', 'baloa-structure-auditor-seo' ), 'supports_autofix' => false ];
			return '';
		}

		$checks[] = [ 'id' => 'robots_txt_present', 'severity' => 'pass', 'category' => 'seo', 'message' => '/robots.txt encontrado' ];
		$results  = self::check_ai_crawlers( $robots['body'] );
		$details['crawler_status'] = $results;

		self::process_crawler_rules( $results, $checks, self::baloa_managed_agents( $robots['body'] ) );
		self::check_content_signals_in_robots( $robots['body'], $checks, $details );
		return $robots['body'];
	}

	/**
	 * Sitemap XML: que exista y que robots.txt lo anuncie.
	 */
	private static function check_sitemap( string $base_url, string $robots_body, array &$checks, array &$details ): void {
		preg_match_all( '/^\s*sitemap\s*:\s*(\S+)/im', $robots_body, $m );
		$declared = array_values( array_unique( array_map( 'trim', $m[1] ) ) );
		$sitemap  = self::find_sitemap( $base_url, $declared );

		$details['sitemap_url']         = $sitemap;
		$details['robots_has_sitemap'] = ! empty( $declared );

		if ( '' === $sitemap ) {
			$checks[] = [
				'id'             => 'sitemap_present',
				'severity'       => 'warning',
				'category'       => 'seo',
				'evidence' => Evidence::missing( __( 'An XML sitemap', 'baloa-structure-auditor-seo' ) ),
				'message'        => 'Sitemap XML no encontrado',
				'recommendation' => __( 'No sitemap.xml, sitemap_index.xml or wp-sitemap.xml was found. WordPress generates its own unless it is turned off (or the site is set to discourage search engines); turn it on, or your SEO plugin\'s sitemap.', 'baloa-structure-auditor-seo' ),
			];
			return;
		}

		$checks[] = [ 'id' => 'sitemap_present', 'severity' => 'pass', 'category' => 'seo', 'message' => 'Sitemap XML encontrado', 'context' => [ 'url' => $sitemap ] ];
		if ( '' !== trim( $robots_body ) ) {
			self::evaluate_robots_sitemap_directive( $sitemap, ! empty( $declared ), $checks );
		}
	}

	private static function evaluate_robots_sitemap_directive( string $sitemap, bool $declared, array &$checks ): void {
		if ( $declared ) {
			$checks[] = [ 'id' => 'robots_sitemap_directive', 'severity' => 'pass', 'category' => 'seo', 'message' => __( 'robots.txt states where the sitemap is', 'baloa-structure-auditor-seo' ) ];
			return;
		}
		$checks[] = [
			'id'             => 'robots_sitemap_directive',
			'severity'       => 'warning',
			'category'       => 'seo',
			'evidence' => Evidence::missing( __( 'The Sitemap line in robots.txt', 'baloa-structure-auditor-seo' ) ) + [ 'suggested' => "Sitemap: {$sitemap}" ],
			'message'        => __( 'robots.txt does not state where the sitemap is', 'baloa-structure-auditor-seo' ),
			'recommendation' => sprintf( __( 'Add the line "Sitemap: %s" to robots.txt so search engines and AI agents can find all your pages.', 'baloa-structure-auditor-seo' ), $sitemap ),
			'context'        => [ 'url' => $sitemap ],
		];
	}

	/**
	 * Primera URL que responde con un sitemap XML real: las declaradas en robots.txt y luego las rutas habituales.
	 *
	 * @param string[] $declared URLs de las líneas Sitemap: de robots.txt.
	 */
	private static function find_sitemap( string $base_url, array $declared ): string {
		$candidates = array_merge( array_slice( $declared, 0, 3 ), [ $base_url . '/sitemap_index.xml', $base_url . '/sitemap.xml', $base_url . '/wp-sitemap.xml' ] );
		foreach ( array_unique( $candidates ) as $candidate ) {
			$file = self::fetch_file( $candidate );
			if ( $file['found'] && ( str_contains( $file['body'], '<urlset' ) || str_contains( $file['body'], '<sitemapindex' ) ) ) {
				return $candidate;
			}
		}
		return '';
	}

	/**
	 * User-agents que escribió el propio Baloa (sección «AI Crawlers Control» de robots.txt): su bloqueo
	 * es una decisión del dueño tomada desde el plugin, no un fallo.
	 *
	 * @return string[] Nombres en minúsculas.
	 */
	private static function baloa_managed_agents( string $robots ): array {
		$pos = strpos( $robots, 'Baloa Structure Auditor - AI Crawlers Control' );
		if ( false === $pos ) {
			return [];
		}
		$section = (string) substr( $robots, $pos );
		$next    = strpos( $section, "\n#", 1 );
		$section = false === $next ? $section : substr( $section, 0, $next );
		preg_match_all( '/^user-agent\s*:\s*(.+)$/im', $section, $m );
		return array_map( static fn( $a ) => mb_strtolower( trim( $a ) ), $m[1] );
	}

	private static function process_crawler_rules( array $results, array &$checks, array $managed = [] ): void {
		foreach ( $results['allowed'] as $bot ) {
			$checks[] = [ 'id' => 'crawler_allowed_' . self::slug( $bot ), 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'AI crawler is allowed: %s', 'baloa-structure-auditor-seo' ), $bot ) ];
		}
		foreach ( $results['explicit_blocked'] as $bot ) {
			$ua = mb_strtolower( trim( (string) strtok( $bot, '(' ) ) );
			if ( in_array( $ua, array_map( 'strtolower', self::TRAINING_CRAWLERS ), true ) ) {
				$checks[] = [
					'id'               => 'crawler_blocked_' . self::slug( $bot ),
					'severity'         => 'info',
					'category'         => 'geo',
					/* translators: %s: rastreador de IA */
					'message'          => sprintf( __( '%s is blocked. It is a training bot: blocking it only prevents training on your content and does not affect appearing in its searches.', 'baloa-structure-auditor-seo' ), $bot ),
					'recommendation'   => __( 'It is a valid decision if you do not want it to train on your content. What counts for appearing in its answers is its search bot (for example, OAI-SearchBot or Claude-SearchBot), not this one.', 'baloa-structure-auditor-seo' ),
					'context'          => [ 'bot' => $bot, 'purpose' => 'training', 'managed_by_baloa' => in_array( $ua, $managed, true ) ],
					'evidence'         => self::blocked_rows( trim( (string) strtok( $bot, '(' ) ) ),
					'supports_autofix' => false,
				];
				continue;
			}
			if ( in_array( $ua, $managed, true ) ) {
				$checks[] = [
					'id'               => 'crawler_blocked_' . self::slug( $bot ),
					'severity'         => 'info',
					'category'         => 'geo',
					/* translators: %s: rastreador de IA */
					'message'          => sprintf( __( '%s is blocked on purpose from Baloa\'s crawler control.', 'baloa-structure-auditor-seo' ), $bot ),
					'recommendation'   => __( 'It is your decision, not an error. If you want that AI to be able to read your site and cite you, allow it in AI Visibility > Crawlers.', 'baloa-structure-auditor-seo' ),
					'context'          => [ 'bot' => $bot, 'managed_by_baloa' => true ],
					'evidence'         => self::blocked_rows( trim( (string) strtok( $bot, '(' ) ) ),
					'supports_autofix' => false,
				];
				continue;
			}
			$checks[] = [ 'id' => 'crawler_blocked_' . self::slug( $bot ), 'severity' => 'warning', 'category' => 'geo', 'message' => sprintf( __( 'AI crawler explicitly blocked: %s', 'baloa-structure-auditor-seo' ), $bot ), 'recommendation' => sprintf( __( 'The %s crawler has an explicit Disallow rule in robots.txt. If it is not intentional, remove or adjust the rule for that User-agent.', 'baloa-structure-auditor-seo' ), $bot ), 'context' => [ 'bot' => $bot ], 'evidence' => self::blocked_rows( trim( (string) strtok( $bot, '(' ) ) ), 'supports_autofix' => false ];
		}
		if ( ! empty( $results['wildcard_blocked'] ) ) {
			$checks[] = self::build_consolidated_crawler_warning( $results['wildcard_blocked'] );
		}
		if ( ! empty( $results['unlisted'] ) ) {
			$checks[] = self::build_unlisted_crawlers_info( $results['unlisted'] );
		}
	}

	/**
	 * Un solo aviso para los rastreadores sin regla propia. Sin bloqueo general (*) pueden entrar,
	 * así que es información (no resta nota): una regla propia solo sirve para decidir uno por uno.
	 */
	private static function build_unlisted_crawlers_info( array $bots ): array {
		$count = count( $bots );
		return [
			'id'               => 'ai_crawlers_unlisted',
			'severity'         => 'info',
			'category'         => 'geo',
			/* translators: 1: número de rastreadores, 2: lista de rastreadores */
			'message'          => sprintf( _n( '%1$d AI crawler has no rule of its own in robots.txt, so it follows the general rule (*), which lets it in: %2$s.', '%1$d AI crawlers have no rule of their own in robots.txt, so they follow the general rule (*), which lets them in: %2$s.', $count, 'baloa-structure-auditor-seo' ), $count, implode( ', ', $bots ) ),
			'recommendation'   => __( 'Nothing needs to change. Add a rule for one of them only if you want to block or allow it differently from the rest.', 'baloa-structure-auditor-seo' ),
			'context'          => [ 'unlisted_bots' => $bots, 'unlisted_count' => $count ],
			'evidence'         => Evidence::rows( array_map( static fn( string $bot ): array => Evidence::text_row( $bot, __( 'no rule of its own', 'baloa-structure-auditor-seo' ) ), $bots ) ),
			'supports_autofix' => false,
		];
	}

	private static function validate_llms_structure( string $content ): array {
		$checks = [];
		self::check_llms_h1( $content, $checks );
		self::check_llms_desc( $content, $checks );
		self::check_llms_sections( $content, $checks );
		self::check_llms_links( $content, $checks );
		self::check_llms_length_metric( $content, $checks );
		return $checks;
	}

	private static function check_llms_h1( string $content, array &$checks ): void {
		$checks[] = preg_match( '/^#\s+.+/m', $content )
			? [ 'id' => 'llms_has_h1', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'llms.txt has an H1 title', 'baloa-structure-auditor-seo' ) ]
			: [ 'id' => 'llms_has_h1', 'severity' => 'error', 'category' => 'geo', 'evidence' => Evidence::missing( __( 'An H1 title in llms.txt', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'llms.txt without an H1 title (required by the specification)', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'The first line of llms.txt must be an H1 with the site\'s name: "# My Website"', 'baloa-structure-auditor-seo' ) ];
	}

	private static function check_llms_desc( string $content, array &$checks ): void {
		$checks[] = ( preg_match( '/^>\s*.+/m', $content ) || preg_match( '/^[^#>\n].{20,}/m', $content ) )
			? [ 'id' => 'llms_has_description', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'llms.txt has a site description', 'baloa-structure-auditor-seo' ) ]
			: [ 'id' => 'llms_has_description', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::missing( __( 'The site description in llms.txt', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'llms.txt without a site description', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add a description after the H1, preferably as a blockquote (>). Example: "> Technical blog about SEO and web development."', 'baloa-structure-auditor-seo' ) ];
	}

	private static function check_llms_sections( string $content, array &$checks ): void {
		$checks[] = preg_match( '/^##\s+.+/m', $content )
			? [ 'id' => 'llms_has_sections', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'llms.txt has H2 sections', 'baloa-structure-auditor-seo' ) ]
			: [ 'id' => 'llms_has_sections', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::missing( __( 'H2 sections in llms.txt', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'llms.txt without H2 sections', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Organize the content into sections with ## (H2). Example: "## Articles", "## Services", "## Documentation".', 'baloa-structure-auditor-seo' ) ];
	}

	private static function check_llms_links( string $content, array &$checks ): void {
		$checks[] = preg_match( '/\[.+\]\(https?:\/\/.+\)/m', $content )
			? [ 'id' => 'llms_has_links', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'llms.txt contains links to resources', 'baloa-structure-auditor-seo' ) ]
			: [ 'id' => 'llms_has_links', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::missing( __( 'Links in llms.txt', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'llms.txt without links — LLMs cannot navigate to your content', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add links in Markdown format: "[Article title](https://yourdomain.com/article)".', 'baloa-structure-auditor-seo' ) ];
	}

	private static function check_llms_length_metric( string $content, array &$checks ): void {
		$words = str_word_count( $content );
		$checks[] = ( $words >= 50 )
			? [ 'id' => 'llms_length', 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'llms.txt with enough content (%s words)', 'baloa-structure-auditor-seo' ), $words ), 'context' => [ 'words' => $words ] ]
			: [ 'id' => 'llms_length', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::metric( (float) $words, 50, null, __( ' words', 'baloa-structure-auditor-seo' ) ), 'message' => sprintf( __( 'llms.txt too short (%s words)', 'baloa-structure-auditor-seo' ), $words ), 'recommendation' => __( 'Expand the llms.txt with more context about your site, its main sections and the topics it covers. The more context, the better for LLMs.', 'baloa-structure-auditor-seo' ), 'context' => [ 'words' => $words ] ];
	}

	private static function check_ai_crawlers( string $robots_content ): array {
		$allowed = []; $explicit_blocked = []; $wildcard_blocked = []; $unlisted = [];

		// Parse robots.txt line by line into structured directives per user-agent block (RFC 9309 compliant)
		$lines = preg_split( "/\r\n|\n|\r/", $robots_content );
		$current_agents = [];
		$in_rules       = false;
		$agent_rules    = [];

		foreach ( (array) $lines as $line ) {
			$clean = trim( preg_replace( '/#.*$/', '', (string) $line ) );
			if ( '' === $clean ) {
				continue;
			}
			if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $clean, $m ) ) {
				$agent = mb_strtolower( trim( $m[1] ) );
				if ( $in_rules ) {
					$current_agents = [];
					$in_rules       = false;
				}
				if ( ! in_array( $agent, $current_agents, true ) ) {
					$current_agents[] = $agent;
				}
				if ( ! isset( $agent_rules[ $agent ] ) ) {
					$agent_rules[ $agent ] = [ 'disallow' => [], 'allow' => [] ];
				}
			} elseif ( preg_match( '/^disallow\s*:\s*(.*)$/i', $clean, $m ) ) {
				$in_rules = true;
				$path = trim( $m[1] );
				foreach ( $current_agents as $agent ) {
					$agent_rules[ $agent ]['disallow'][] = $path;
				}
			} elseif ( preg_match( '/^allow\s*:\s*(.*)$/i', $clean, $m ) ) {
				$in_rules = true;
				$path = trim( $m[1] );
				foreach ( $current_agents as $agent ) {
					$agent_rules[ $agent ]['allow'][] = $path;
				}
			}
		}

		// A wildcard block exists ONLY if '*' disallows root ('/' or '/*') without allowing it
		$wildcard_block = false;
		if ( isset( $agent_rules['*'] ) ) {
			$disallows   = $agent_rules['*']['disallow'];
			$allows      = $agent_rules['*']['allow'];
			$blocks_root = in_array( '/', $disallows, true ) || in_array( '/*', $disallows, true );
			$allows_root = in_array( '/', $allows, true ) || in_array( '/*', $allows, true );
			if ( $blocks_root && ! $allows_root ) {
				$wildcard_block = true;
			}
		}

		foreach ( self::AI_CRAWLERS as $bot => $label ) {
			$display   = "{$bot} ({$label})";
			$bot_lower = mb_strtolower( $bot );

			if ( isset( $agent_rules[ $bot_lower ] ) ) {
				$disallows   = $agent_rules[ $bot_lower ]['disallow'];
				$allows      = $agent_rules[ $bot_lower ]['allow'];
				$blocks_root = in_array( '/', $disallows, true ) || in_array( '/*', $disallows, true );
				$allows_root = in_array( '/', $allows, true ) || in_array( '/*', $allows, true );

				if ( $blocks_root && ! $allows_root ) {
					$explicit_blocked[] = $display;
				} else {
					$allowed[] = $display;
				}
			} else {
				if ( $wildcard_block ) {
					$wildcard_blocked[] = $display;
				} else {
					$unlisted[] = $display;
				}
			}
		}
		return compact( 'allowed', 'explicit_blocked', 'wildcard_blocked', 'unlisted' );
	}

	private static function build_consolidated_crawler_warning( array $bots ): array {
		$count = count( $bots );
		$allow_lines = [];
		foreach ( self::AI_CRAWLERS as $bot_ua => $label ) {
			$display = "{$bot_ua} ({$label})";
			if ( in_array( $display, $bots, true ) ) {
				$allow_lines[] = "User-agent: {$bot_ua}\nAllow: /\n";
			}
		}
		$allow_directives = implode( "\n", $allow_lines );
		$bot_names = implode( ', ', $bots );

		return [
			'id'             => 'ai_crawlers_wildcard_blocked',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => sprintf( __( '%s AI crawlers blocked by a wildcard rule (*) in robots.txt', 'baloa-structure-auditor-seo' ), $count ),
			'recommendation' => sprintf( __( 'Your robots.txt contains a "User-agent: * / Disallow: /" rule that indirectly blocks %1$s AI crawlers: %2$s. To give them access, add explicit Allow rules to your robots.txt file. IMPORTANT: For safety, this plugin does NOT change robots.txt automatically. Copy the directives shown below and paste them manually into your robots.txt file.', 'baloa-structure-auditor-seo' ), $count, $bot_names ),
			'context'        => [ 'blocked_bots' => $bots, 'blocked_count' => $count, 'allow_directives' => $allow_directives ],
			'evidence'       => self::blocked_rows( '*' ) + [ 'suggested' => $allow_directives ],
			'supports_autofix' => false,
		];
	}

	private static function fetch_file( string $url ): array {
		$response = wp_safe_remote_get( $url, Http::args( [
			'timeout' => 8,
			'headers' => [ 'User-Agent' => 'Baloa-Structure-Auditor-SEO/1.0' ],
		] ) );
		if ( is_wp_error( $response ) ) {
			\BaloaStructureAuditorSEO\Core\Logger::debug( "LLMsChecker: HTTP error fetching {$url}: " . $response->get_error_message() );
			return [ 'found' => false, 'body' => '' ];
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code !== 200 ) {
			\BaloaStructureAuditorSEO\Core\Logger::debug( "LLMsChecker: HTTP {$code} fetching {$url}" );
			return [ 'found' => false, 'body' => '' ];
		}
		$trimmed = ltrim( $body );
		if ( '' === $trimmed ) {
			return [ 'found' => false, 'body' => '' ];
		}
		// Reject HTML soft-404 / SPA fallback responses when fetching plain-text /llms.txt or /robots.txt
		$ct = strtolower( self::header( $response, 'content-type' ) );
		if ( str_contains( $ct, 'text/html' ) || preg_match( '/^(?:<!doctype\s+html|<html\b)/i', $trimmed ) ) {
			return [ 'found' => false, 'body' => '' ];
		}
		return [ 'found' => true, 'body' => $body ];
	}

	private static function check_citation_readiness( string $html, array &$checks, array &$details ): void {
		if ( empty( $html ) ) {
			return;
		}

		$dom = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
		$xpath = new \DOMXPath( $dom );

		// 1. Structured data points (lists, tables, definitions)
		$list_items = $xpath->query( '//ul/li | //ol/li' )->length;
		$tables     = $xpath->query( '//table' )->length;
		$quotes     = $xpath->query( '//blockquote' )->length;

		// 2. Clear factual definitions ("es un/una", "consiste en", "significa", "is a/an")
		$body_text  = strip_tags( preg_replace( '/<(script|style)\b[^>]*>(.*?)<\/\1>/is', '', $html ) );
		$def_count  = preg_match_all( '/\b([A-Z][a-zA-Z0-9\s]{2,30})\s+(es\s+(un|una|el|la)|se\s+define\s+como|consiste\s+en|is\s+(a|an|the)|refers\s+to)\b/iu', $body_text, $def_matches );
		$first_def  = ! empty( $def_matches[0] ) ? trim( $def_matches[0][0] ) : '';

		// 3. Factual metrics & figures (numbers, percentages, dates, currencies)
		$fact_count = preg_match_all( '/\b(\d+([.,]\d+)?\s*(%|€|\$|USD|EUR|km|kg|ms|s|días|horas|años|years))\b/iu', $body_text );

		// Calculate Citation Score (0-100)
		$score = 40; // Base baseline
		if ( $list_items >= 3 ) $score += 20;
		if ( $tables >= 1 ) $score += 15;
		if ( $def_count >= 1 ) $score += 15;
		if ( $fact_count >= 2 ) $score += 10;
		$score = min( 100, $score );

		$details['citation_score']   = $score;
		$details['citation_lists']   = $list_items;
		$details['citation_tables']  = $tables;
		$details['citation_defs']    = $def_count;
		$details['citation_facts']   = $fact_count;
		$details['sample_definition'] = $first_def;

		if ( $score >= 70 ) {
			$checks[] = [
				'id'       => 'geo_citation_readiness',
				'severity' => 'pass',
				'category' => 'geo',
				/* translators: %d: citation score computed by the plugin. */
				'message'  => sprintf( __( 'Plugin citability score: %d%% (lists, tables, definitions and figures).', 'baloa-structure-auditor-seo' ), $score ),
			];
		} else {
			$checks[] = [
				'id'             => 'geo_citation_readiness',
				'severity'       => 'info',
				'category'       => 'geo',
				'evidence' => Evidence::metric( (float) $score, 70, null, '%', sprintf( __( '%1$d list items, %2$d tables, %3$d definitions, %4$d data points', 'baloa-structure-auditor-seo' ), $list_items, $tables, $def_count, $fact_count ) ),
				/* translators: %d: citation score computed by the plugin. */
				'message'        => sprintf( __( 'Plugin citability score: %d%%. This is informational.', 'baloa-structure-auditor-seo' ), $score ),
				'recommendation' => __( 'Include direct definitions (e.g. "X is...") and bulleted lists. Add whatever verifiable data you have (prices, timeframes, measured results), with its source.', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function check_content_signals_in_robots( string $robots_content, array &$checks, array &$details ): void {
		$found = (bool) preg_match( '/^Content-Signal:\s*(.+)$/mi', $robots_content, $matches );
		$details['content_signals_found'] = $found;

		if ( $found ) {
			$raw = trim( $matches[1] );
			$details['content_signals_raw'] = $raw;
			$checks[] = [ 'id' => 'content_signals_present', 'severity' => 'pass', 'category' => 'geo', 'message' => "Content-Signals en robots.txt: {$raw}", 'context' => [ 'signals' => $raw ] ];
			return;
		}

		$checks[] = [
			'id'             => 'content_signals_present',
			'severity'       => 'info',
			'category'       => 'geo',
			'evidence' => Evidence::missing( __( 'The Content-Signal directive in robots.txt', 'baloa-structure-auditor-seo' ) ),
			'message'        => __( 'No Content-Signal line in robots.txt. This is informational.', 'baloa-structure-auditor-seo' ),
			'recommendation' => __( 'Optional: Content Signals is a Cloudflare proposal, not a standard. If you want to state your preferences, add for example "Content-Signal: search=yes, ai-input=yes, ai-train=no".', 'baloa-structure-auditor-seo' ),
			'supports_autofix' => false,
		];
	}

	private static function check_agent_link_headers( string $base_url, array &$checks, array &$details ): void {
		$response = \BaloaStructureAuditorSEO\Services\FetcherService::safe_remote_head(
			$base_url,
			Http::args( [ 'timeout' => 5, 'headers' => [ 'User-Agent' => 'Baloa-Structure-Auditor-SEO/1.0' ] ] )
		);
		if ( is_wp_error( $response ) ) {
			return;
		}

		$link_header = self::header( $response, 'link' );
		$has_links   = ! empty( $link_header ) && (
			str_contains( $link_header, 'rel="service-doc"' )
			|| str_contains( $link_header, 'rel="sitemap"' )
			|| str_contains( $link_header, 'rel="api-catalog"' )
		);
		$details['link_headers_found'] = $has_links;

		if ( $has_links ) {
			$checks[] = [ 'id' => 'agent_link_headers', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'HTTP Link headers (RFC 8288) found for AI agents', 'baloa-structure-auditor-seo' ), 'context' => [ 'link' => $link_header ] ];
			return;
		}

		$checks[] = [
			'id'             => 'agent_link_headers',
			'severity'       => 'info',
			'category'       => 'geo',
			'evidence' => Evidence::missing( __( 'HTTP Link header', 'baloa-structure-auditor-seo' ) ),
			'message'        => __( 'No HTTP Link header announcing llms.txt or the sitemap. This is informational.', 'baloa-structure-auditor-seo' ),
			'recommendation' => __( 'Optional: no AI company documents that its agents read this header. If you want to announce llms.txt or the sitemap, turn it on in the plugin settings.', 'baloa-structure-auditor-seo' ),
			'supports_autofix' => false,
		];
	}

	/**
	 * Cabecera HTTP como texto: si la respuesta trae la cabecera repetida (varias "Link:"),
	 * WordPress la devuelve como array y se une con ", ".
	 */
	private static function header( mixed $response, string $name ): string {
		return self::header_to_string( wp_remote_retrieve_header( $response, $name ) );
	}

	private static function header_to_string( mixed $value ): string {
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	private static function check_markdown_negotiation( string $url, array &$checks, array &$details ): void {
		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return;
		}

		$response = wp_safe_remote_get( $url, Http::args( [
			'timeout' => 5,
			'headers' => [ 'Accept' => 'text/markdown', 'User-Agent' => 'Baloa-Structure-Auditor-SEO/1.0' ],
		] ) );

		if ( is_wp_error( $response ) ) {
			return;
		}

		if ( 402 === (int) wp_remote_retrieve_response_code( $response ) ) {
			self::record_pay_per_crawl( $checks, $details );
			return;
		}

		$content_type = self::header( $response, 'content-type' );
		$tokens       = self::header( $response, 'x-markdown-tokens' );
		$is_markdown  = str_contains( strtolower( $content_type ), 'text/markdown' );

		$details['markdown_negotiation_active'] = $is_markdown;
		$details['markdown_tokens_header']       = $tokens;

		if ( $is_markdown ) {
			$checks[] = [ 'id' => 'markdown_negotiation', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'Markdown content negotiation active (Accept: text/markdown)', 'baloa-structure-auditor-seo' ), 'context' => [ 'content_type' => $content_type, 'tokens' => $tokens ] ];
			return;
		}

		$checks[] = [
			'id'             => 'markdown_negotiation',
			'severity'       => 'info',
			'category'       => 'geo',
			'evidence' => Evidence::missing( __( 'Response in text/markdown', 'baloa-structure-auditor-seo' ) ),
			'message'        => __( 'The site does not respond in Markdown when asked (Accept: text/markdown). This is informational.', 'baloa-structure-auditor-seo' ),
			'recommendation' => __( 'Optional: according to Cloudflare, some agents (such as Claude Code) request Markdown. If you want to serve it, turn on Markdown Negotiation in the plugin settings.', 'baloa-structure-auditor-seo' ),
			'supports_autofix' => false,
		];
	}

	private static function record_pay_per_crawl( array &$checks, array &$details ): void {
		$details['pay_per_crawl_detected'] = true;
		$checks[] = [
			'id'               => 'ai_pay_per_crawl_402',
			'severity'         => 'info',
			'category'         => 'geo',
			'message'          => __( 'HTTP 402 Payment Required detected (Pay Per Crawl policy active for AI agents).', 'baloa-structure-auditor-seo' ),
			'recommendation'   => __( 'This is informational: your edge or server requires payment from automated AI crawlers before serving content.', 'baloa-structure-auditor-seo' ),
			'supports_autofix' => false,
		];
	}

	private static function check_agent_well_known( string $base_url, array &$checks, array &$details ): void {
		if ( '' === $base_url || ! filter_var( $base_url, FILTER_VALIDATE_URL ) ) {
			return;
		}

		$endpoints = [
			'api_catalog' => '/.well-known/api-catalog',
			'search'      => '/.well-known/search',
			'mcp'         => '/.well-known/mcp.json',
		];
		$found  = [];
		$status = [];
		foreach ( $endpoints as $key => $path ) {
			$ok              = self::probe_well_known_endpoint( $base_url . $path, 'search' !== $key );
			$status[ $key ]  = $ok;
			if ( $ok ) {
				$found[] = $path;
			}
		}

		$details['agent_well_known'] = $status + [ 'found' => $found ];
		self::append_well_known_check( $found, array_values( array_diff( array_values( $endpoints ), $found ) ), $checks );
	}

	private static function probe_well_known_endpoint( string $url, bool $expect_json ): bool {
		$file = self::fetch_file( $url );
		if ( ! $file['found'] ) {
			return false;
		}
		if ( ! $expect_json ) {
			return true;
		}
		$decoded = json_decode( $file['body'], true );
		return is_array( $decoded );
	}

	private static function append_well_known_check( array $found, array $missing, array &$checks ): void {
		if ( [] !== $found ) {
			/* translators: %s: comma-separated list of active /.well-known/ paths */
			$msg      = sprintf( __( 'Agent discovery endpoints active: %s', 'baloa-structure-auditor-seo' ), implode( ', ', $found ) );
			$checks[] = [ 'id' => 'agent_well_known_endpoints', 'severity' => 'pass', 'category' => 'geo', 'message' => $msg, 'context' => [ 'found' => $found, 'missing' => $missing ] ];
			return;
		}
		$checks[] = [
			'id'               => 'agent_well_known_endpoints',
			'severity'         => 'info',
			'category'         => 'geo',
			'evidence'         => Evidence::missing( __( '/.well-known/api-catalog, /.well-known/search or /.well-known/mcp.json', 'baloa-structure-auditor-seo' ) ),
			'message'          => __( 'No /.well-known/ discovery endpoints for AI agents were found. This is informational.', 'baloa-structure-auditor-seo' ),
			'recommendation'   => __( 'Optional: enable /.well-known/api-catalog and /.well-known/search in the plugin settings so AI agents can discover your API and query your site in Markdown.', 'baloa-structure-auditor-seo' ),
			'context'          => [ 'found' => [], 'missing' => $missing ],
			'supports_autofix' => false,
		];
	}

	private static function check_token_density( string $html, array &$checks, array &$details ): void {
		if ( empty( $html ) || strlen( $html ) === 0 ) return;

		$clean = trim( strip_tags( preg_replace( '/<(script|style|svg|noscript|iframe)\b[^>]*>(.*?)<\/\1>/is', '', $html ) ) );
		$ratio = round( ( strlen( $clean ) / strlen( $html ) ) * 100, 1 );

		$details['token_bloat_ratio'] = $ratio;
		$checks[] = ( $ratio >= 15.0 )
			? [ 'id' => 'ai_token_efficiency', 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'Efficient content density for LLMs (%s%% useful text)', 'baloa-structure-auditor-seo' ), $ratio ), 'context' => [ 'ratio' => $ratio ] ]
			: [ 'id' => 'ai_token_efficiency', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::metric( (float) $ratio, 15, null, __( '% useful text', 'baloa-structure-auditor-seo' ) ), 'message' => sprintf( __( 'High level of token bloat for AI (%s%% useful text)', 'baloa-structure-auditor-seo' ), $ratio ), 'recommendation' => __( 'The surrounding HTML code makes up more than 85% of the page size. Turn on Markdown negotiation to save tokens for AI agents.', 'baloa-structure-auditor-seo' ), 'context' => [ 'ratio' => $ratio ], 'supports_autofix' => false ];
	}

	private static function check_entity_grounding( string $html, array &$checks, array &$details ): void {
		if ( empty( $html ) ) return;

		$has_sameas = (bool) preg_match( '/"sameAs"\s*:\s*(\[|"[^"]+")/i', $html );
		$has_id     = (bool) preg_match( '/"@id"\s*:\s*"/i', $html );
		$grounded   = $has_sameas || $has_id;

		$details['entity_grounded'] = $grounded;
		$checks[] = $grounded
			? [ 'id' => 'ai_entity_grounding', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'Entity disambiguated for the LLM Knowledge Graph (@id / sameAs found)', 'baloa-structure-auditor-seo' ) ]
			: [ 'id' => 'ai_entity_grounding', 'severity' => 'warning', 'category' => 'geo', 'evidence' => Evidence::missing( __( '@id or sameAs in the Schema', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No unique entity identifiers for AI (@id or sameAs missing)', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add @id or sameAs links to canonical profiles (Wikidata, Wikipedia, LinkedIn) in your JSON-LD Schema to avoid hallucinations in language models.', 'baloa-structure-auditor-seo' ), 'supports_autofix' => false ];
	}

	/** Las dos líneas de robots.txt que bloquean a un agente. */
	private static function blocked_rows( string $agent ): array {
		return Evidence::rows( [ Evidence::text_row( "User-agent: {$agent}" ), Evidence::text_row( 'Disallow: /', __( 'blocks everything', 'baloa-structure-auditor-seo' ) ) ] );
	}

	private static function slug( string $text ): string {
		// Sin guion bajo al final: «GPTBot (OpenAI / ChatGPT)» → gptbot_openai_chatgpt.
		return trim( strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '_', $text ) ), '_' );
	}

	public function id(): string {
		return 'llms';
	}
}
