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

use BaloaStructureAuditorSEO\Core\Http;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LLMsChecker extends BaseAnalyzer {

	const AI_CRAWLERS = [
		'GPTBot'             => 'OpenAI / ChatGPT',
		'ClaudeBot'          => 'Anthropic / Claude',
		'Google-Extended'    => 'Google Gemini / AI Overviews',
		'PerplexityBot'      => 'Perplexity AI',
		'Applebot-Extended'  => 'Apple Intelligence',
		'Applebot'           => 'Apple / Siri',
		'Amazonbot'          => 'Amazon / Alexa AI',
		'FacebookBot'        => 'Meta AI',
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
			$checks[] = [ 'id' => 'llms_txt_present', 'severity' => 'error', 'category' => 'geo', 'message' => '/llms.txt ausente', 'recommendation' => 'Crea un archivo /llms.txt en la raiz de tu sitio. Es el estandar GEO para guiar a los LLMs (ChatGPT, Claude, Perplexity) sobre el contenido de tu sitio. Ver spec en https://llmstxt.org' ];
			return;
		}
		$checks[] = [ 'id' => 'llms_txt_present', 'severity' => 'pass', 'category' => 'geo', 'message' => '/llms.txt encontrado' ];
		foreach ( self::validate_llms_structure( $llms['body'] ) as $c ) {
			$checks[] = $c;
		}
	}

	private static function evaluate_llms_full_check( array $llms_full, array &$checks ): void {
		if ( ! $llms_full['found'] ) {
			$checks[] = [ 'id' => 'llms_full_txt_present', 'severity' => 'warning', 'category' => 'geo', 'message' => '/llms-full.txt ausente (opcional pero recomendado)', 'recommendation' => 'Crea /llms-full.txt con el contenido completo de tu sitio en formato markdown. Permite a los LLMs acceder a todo tu contenido en una sola peticion, mejorando la probabilidad de ser citado.' ];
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
			$checks[] = [ 'id' => 'robots_txt_present', 'severity' => 'error', 'category' => 'seo', 'message' => '/robots.txt ausente', 'recommendation' => 'Crea un /robots.txt. Es fundamental para controlar que crawlers (incluyendo los de IA) pueden acceder a tu sitio.', 'supports_autofix' => false ];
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
				'message'        => 'Sitemap XML no encontrado',
				'recommendation' => 'No se encontró sitemap.xml, sitemap_index.xml ni wp-sitemap.xml. WordPress genera uno propio salvo que esté desactivado (o el sitio esté marcado para que no lo indexen los buscadores); actívalo o el de tu plugin SEO.',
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
			$checks[] = [ 'id' => 'robots_sitemap_directive', 'severity' => 'pass', 'category' => 'seo', 'message' => 'robots.txt indica dónde está el sitemap' ];
			return;
		}
		$checks[] = [
			'id'             => 'robots_sitemap_directive',
			'severity'       => 'warning',
			'category'       => 'seo',
			'message'        => 'robots.txt no indica dónde está el sitemap',
			'recommendation' => "Añade a robots.txt la línea «Sitemap: {$sitemap}» para que buscadores y agentes de IA encuentren todas tus páginas.",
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
			$checks[] = [ 'id' => 'crawler_allowed_' . self::slug( $bot ), 'severity' => 'pass', 'category' => 'geo', 'message' => "AI crawler permitido: {$bot}" ];
		}
		foreach ( $results['explicit_blocked'] as $bot ) {
			$ua = mb_strtolower( trim( (string) strtok( $bot, '(' ) ) );
			if ( in_array( $ua, $managed, true ) ) {
				$checks[] = [
					'id'               => 'crawler_blocked_' . self::slug( $bot ),
					'severity'         => 'info',
					'category'         => 'geo',
					/* translators: %s: rastreador de IA */
					'message'          => sprintf( __( '%s está bloqueado a propósito desde el control de rastreadores de Baloa.', 'baloa-structure-auditor-seo' ), $bot ),
					'recommendation'   => __( 'Es una decisión tuya, no un fallo. Si quieres que esa IA pueda leer tu web y citarte, permítelo en Visibilidad IA > Rastreadores.', 'baloa-structure-auditor-seo' ),
					'context'          => [ 'bot' => $bot, 'managed_by_baloa' => true ],
					'supports_autofix' => false,
				];
				continue;
			}
			$checks[] = [ 'id' => 'crawler_blocked_' . self::slug( $bot ), 'severity' => 'warning', 'category' => 'geo', 'message' => "AI crawler bloqueado explícitamente: {$bot}", 'recommendation' => "El crawler {$bot} tiene una regla Disallow explícita en robots.txt. Si no es intencional, elimina o ajusta la regla para ese User-agent.", 'context' => [ 'bot' => $bot ], 'supports_autofix' => false ];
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
			'message'          => sprintf( _n( '%1$d rastreador de IA no tiene regla propia en robots.txt, así que sigue la regla general (*), que le deja entrar: %2$s.', '%1$d rastreadores de IA no tienen regla propia en robots.txt, así que siguen la regla general (*), que les deja entrar: %2$s.', $count, 'baloa-structure-auditor-seo' ), $count, implode( ', ', $bots ) ),
			'recommendation'   => __( 'No hace falta cambiar nada. Añade una regla para alguno solo si quieres bloquearlo o permitirlo de forma distinta al resto.', 'baloa-structure-auditor-seo' ),
			'context'          => [ 'unlisted_bots' => $bots, 'unlisted_count' => $count ],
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
			? [ 'id' => 'llms_has_h1', 'severity' => 'pass', 'category' => 'geo', 'message' => 'llms.txt tiene titulo H1' ]
			: [ 'id' => 'llms_has_h1', 'severity' => 'error', 'category' => 'geo', 'message' => 'llms.txt sin titulo H1 (requerido por especificacion)', 'recommendation' => 'La primera linea de llms.txt debe ser un H1 con el nombre del sitio: "# Mi Sitio Web"' ];
	}

	private static function check_llms_desc( string $content, array &$checks ): void {
		$checks[] = ( preg_match( '/^>\s*.+/m', $content ) || preg_match( '/^[^#>\n].{20,}/m', $content ) )
			? [ 'id' => 'llms_has_description', 'severity' => 'pass', 'category' => 'geo', 'message' => 'llms.txt tiene descripcion del sitio' ]
			: [ 'id' => 'llms_has_description', 'severity' => 'warning', 'category' => 'geo', 'message' => 'llms.txt sin descripcion del sitio', 'recommendation' => 'Agrega una descripcion despues del H1, preferiblemente como blockquote (>). Ejemplo: "> Blog tecnico sobre SEO y desarrollo web."' ];
	}

	private static function check_llms_sections( string $content, array &$checks ): void {
		$checks[] = preg_match( '/^##\s+.+/m', $content )
			? [ 'id' => 'llms_has_sections', 'severity' => 'pass', 'category' => 'geo', 'message' => 'llms.txt tiene secciones H2' ]
			: [ 'id' => 'llms_has_sections', 'severity' => 'warning', 'category' => 'geo', 'message' => 'llms.txt sin secciones H2', 'recommendation' => 'Organiza el contenido en secciones con ## (H2). Ejemplo: "## Articulos", "## Servicios", "## Documentacion".' ];
	}

	private static function check_llms_links( string $content, array &$checks ): void {
		$checks[] = preg_match( '/\[.+\]\(https?:\/\/.+\)/m', $content )
			? [ 'id' => 'llms_has_links', 'severity' => 'pass', 'category' => 'geo', 'message' => 'llms.txt contiene links a recursos' ]
			: [ 'id' => 'llms_has_links', 'severity' => 'warning', 'category' => 'geo', 'message' => 'llms.txt sin links — los LLMs no pueden navegar a tu contenido', 'recommendation' => 'Agrega links en formato markdown: "[Titulo del articulo](https://tudominio.com/articulo)".' ];
	}

	private static function check_llms_length_metric( string $content, array &$checks ): void {
		$words = str_word_count( $content );
		$checks[] = ( $words >= 50 )
			? [ 'id' => 'llms_length', 'severity' => 'pass', 'category' => 'geo', 'message' => "llms.txt con contenido suficiente ({$words} palabras)", 'context' => [ 'words' => $words ] ]
			: [ 'id' => 'llms_length', 'severity' => 'warning', 'category' => 'geo', 'message' => "llms.txt muy corto ({$words} palabras)", 'recommendation' => 'Expande el llms.txt con mas contexto sobre tu sitio, sus secciones principales y los temas que cubre. Cuanto mas contexto, mejor para los LLMs.', 'context' => [ 'words' => $words ] ];
	}

	private static function check_ai_crawlers( string $robots_content ): array {
		$allowed = []; $explicit_blocked = []; $wildcard_blocked = []; $unlisted = [];

		// Parse robots.txt line by line into structured directives per user-agent block (RFC 9309 compliant)
		$lines = preg_split( "/\r\n|\n|\r/", $robots_content );
		$current_agents = [];
		$agent_rules = [];

		foreach ( (array) $lines as $line ) {
			$clean = trim( preg_replace( '/#.*$/', '', (string) $line ) );
			if ( '' === $clean ) {
				continue;
			}
			if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $clean, $m ) ) {
				$agent = mb_strtolower( trim( $m[1] ) );
				$current_agents = [ $agent ];
				if ( ! isset( $agent_rules[ $agent ] ) ) {
					$agent_rules[ $agent ] = [ 'disallow' => [], 'allow' => [] ];
				}
			} elseif ( preg_match( '/^disallow\s*:\s*(.*)$/i', $clean, $m ) ) {
				$path = trim( $m[1] );
				foreach ( $current_agents as $agent ) {
					$agent_rules[ $agent ]['disallow'][] = $path;
				}
			} elseif ( preg_match( '/^allow\s*:\s*(.*)$/i', $clean, $m ) ) {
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
			'message'        => "{$count} crawlers de IA bloqueados por regla wildcard (*) en robots.txt",
			'recommendation' => "Tu robots.txt contiene una regla \"User-agent: * / Disallow: /\" que bloquea a {$count} crawlers de IA de forma indirecta: {$bot_names}. Para permitirles el acceso, agrega reglas Allow explícitas en tu archivo robots.txt. IMPORTANTE: Este plugin NO modifica el robots.txt automáticamente por seguridad. Copia las directivas mostradas a continuación y pégalas manualmente en tu archivo robots.txt.",
			'context'        => [ 'blocked_bots' => $bots, 'blocked_count' => $count, 'allow_directives' => $allow_directives ],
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
		return [ 'found' => ! empty( trim( $body ) ), 'body' => $body ];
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
				'message'  => "Alta citabilidad para modelos de IA ({$score}%) — Contenido con estructura clara y datos concisos",
			];
		} else {
			$checks[] = [
				'id'             => 'geo_citation_readiness',
				'severity'       => 'warning',
				'category'       => 'geo',
				'message'        => "Potencial de citabilidad IA moderado ({$score}%)",
				'recommendation' => 'Incluye definiciones directas (ej: "X es...") y listas con viñetas. Añade los datos verificables que tengas (precios, plazos, resultados medidos), con su fuente.',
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
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => 'Sin directivas Content-Signal en robots.txt',
			'recommendation' => 'Declara preferencias de IA en robots.txt con Content-Signal (ej: "Content-Signal: ai-train=no, search=yes, ai-input=yes"). Protege el entrenamiento mientras permites citabilidad.',
			'supports_autofix' => false,
		];
	}

	private static function check_agent_link_headers( string $base_url, array &$checks, array &$details ): void {
		$response = wp_remote_head( $base_url, Http::args( [ 'timeout' => 5, 'headers' => [ 'User-Agent' => 'Baloa-Structure-Auditor-SEO/1.0' ] ] ) );
		if ( is_wp_error( $response ) ) {
			return;
		}

		$link_header = self::header( $response, 'link' );
		$has_links   = ! empty( $link_header ) && ( str_contains( $link_header, 'rel="service-doc"' ) || str_contains( $link_header, 'rel="sitemap"' ) );
		$details['link_headers_found'] = $has_links;

		if ( $has_links ) {
			$checks[] = [ 'id' => 'agent_link_headers', 'severity' => 'pass', 'category' => 'geo', 'message' => 'Cabeceras HTTP Link (RFC 8288) detectadas para agentes de IA', 'context' => [ 'link' => $link_header ] ];
			return;
		}

		$checks[] = [
			'id'             => 'agent_link_headers',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => 'Sin cabeceras HTTP Link (RFC 8288) para agentes de IA',
			'recommendation' => 'Anuncia recursos como /llms.txt y sitemap.xml mediante cabeceras HTTP Link para descubrimiento agéntico automático.',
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

		$content_type = self::header( $response, 'content-type' );
		$tokens       = self::header( $response, 'x-markdown-tokens' );
		$is_markdown  = str_contains( strtolower( $content_type ), 'text/markdown' );

		$details['markdown_negotiation_active'] = $is_markdown;
		$details['markdown_tokens_header']       = $tokens;

		if ( $is_markdown ) {
			$checks[] = [ 'id' => 'markdown_negotiation', 'severity' => 'pass', 'category' => 'geo', 'message' => 'Negociación de contenido Markdown activa (Accept: text/markdown)', 'context' => [ 'content_type' => $content_type, 'tokens' => $tokens ] ];
			return;
		}

		$checks[] = [
			'id'             => 'markdown_negotiation',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => 'Sin soporte de Negociación Markdown para agentes de IA',
			'recommendation' => 'Habilita la Negociación de Contenido Markdown en el plugin para que agentes como Cursor, Perplexity o Claude reciban el contenido limpio, sin HTML.',
			'supports_autofix' => false,
		];
	}

	private static function check_token_density( string $html, array &$checks, array &$details ): void {
		if ( empty( $html ) || strlen( $html ) === 0 ) return;

		$clean = trim( strip_tags( preg_replace( '/<(script|style|svg|noscript|iframe)\b[^>]*>(.*?)<\/\1>/is', '', $html ) ) );
		$ratio = round( ( strlen( $clean ) / strlen( $html ) ) * 100, 1 );

		$details['token_bloat_ratio'] = $ratio;
		$checks[] = ( $ratio >= 15.0 )
			? [ 'id' => 'ai_token_efficiency', 'severity' => 'pass', 'category' => 'geo', 'message' => "Densidad de contenido eficiente para LLMs ({$ratio}% de texto útil)", 'context' => [ 'ratio' => $ratio ] ]
			: [ 'id' => 'ai_token_efficiency', 'severity' => 'warning', 'category' => 'geo', 'message' => "Alto nivel de Token Bloat para IA ({$ratio}% de texto útil)", 'recommendation' => 'El código HTML circundante supera el 85% del tamaño de la página. Activa la negociación Markdown para ahorrar tokens en agentes IA.', 'context' => [ 'ratio' => $ratio ], 'supports_autofix' => false ];
	}

	private static function check_entity_grounding( string $html, array &$checks, array &$details ): void {
		if ( empty( $html ) ) return;

		$has_sameas = (bool) preg_match( '/"sameAs"\s*:\s*(\[|"[^"]+")/i', $html );
		$has_id     = (bool) preg_match( '/"@id"\s*:\s*"/i', $html );
		$grounded   = $has_sameas || $has_id;

		$details['entity_grounded'] = $grounded;
		$checks[] = $grounded
			? [ 'id' => 'ai_entity_grounding', 'severity' => 'pass', 'category' => 'geo', 'message' => 'Entidad desambiguada para Knowledge Graph de LLMs (@id / sameAs detectado)' ]
			: [ 'id' => 'ai_entity_grounding', 'severity' => 'warning', 'category' => 'geo', 'message' => 'Sin identificadores unívocos de entidad para IA (@id o sameAs ausente)', 'recommendation' => 'Añade enlaces @id o sameAs hacia perfiles canónicos (Wikidata, Wikipedia, LinkedIn) en tu Schema JSON-LD para evitar alucinaciones en modelos de lenguaje.', 'supports_autofix' => false ];
	}

	private static function slug( string $text ): string {
		// Sin guion bajo al final: «GPTBot (OpenAI / ChatGPT)» → gptbot_openai_chatgpt.
		return trim( strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '_', $text ) ), '_' );
	}

	public function id(): string {
		return 'llms';
	}
}
