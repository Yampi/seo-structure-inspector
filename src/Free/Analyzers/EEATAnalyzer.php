<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\EEATAnalyzer
 *
 * E-E-A-T Analyzer — audita Experience, Expertise, Authoritativeness y Trustworthiness.
 * Inspecciona el DOM HTML para detectar senales de calidad segun las directrices
 * de Google Search Quality Rater Guidelines.
 *
 * Siempre corre sin requerir keyword manual.
 *
 * @package SEO_Structure_Inspector
 * @since   2.3.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;
use BaloaStructureAuditorSEO\Services\JsonLdExtractor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EEATAnalyzer extends BaseAnalyzer {

	public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
		return self::analyze_basic( $html, $url, $context_array );
	}

	public static function analyze_basic( string $html, string $url = '', array $context = [] ): AnalyzerResult {
		$dom   = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
		$xpath = new \DOMXPath( $dom );
		$checks  = [];
		$details = [];

		// ── EXPERIENCE ──────────────────────────────────────────────────
		self::check_author_visible( $xpath, $checks, $details, $dom );
		self::check_author_bio( $xpath, $checks, $details );
		self::check_first_hand_experience( $dom, $checks, $details );
		self::check_review_signals( $dom, $checks, $details );

		// ── EXPERTISE ───────────────────────────────────────────────────
		self::check_credentials( $dom, $checks, $details );
		self::check_trusted_citations( $dom, $url, $checks, $details );
		self::check_content_depth( $dom, $checks, $details );

		// ── AUTHORITATIVENESS ───────────────────────────────────────────
		self::check_about_linked( $dom, $checks, $details );
		self::check_author_schema( $dom, $checks, $details );
		self::check_sameas_links( $dom, $checks, $details );

		// ── TRUSTWORTHINESS ─────────────────────────────────────────────
		self::check_date_visible( $xpath, $checks, $details );
		self::check_content_decayed( $url, $checks );
		self::check_contact_linked( $dom, $checks, $details );
		self::check_privacy_linked( $dom, $checks, $details );
		self::check_https( $url, $checks, $details );

		$page_type = \BaloaStructureAuditorSEO\Services\PageTypeDetector::detect( $dom, $url );
		if ( \BaloaStructureAuditorSEO\Services\PageTypeDetector::ARTICLE !== $page_type ) {
			$checks = self::relax_for_non_article( $checks, $page_type );
		}

		return ScoringEngine::build_result( $checks, $details );
	}

	/**
	 * Solo un artículo se firma y se fecha: en la portada y en páginas como Contacto o Servicios,
	 * autor, biografía y fecha pasan a info (no restan nota) con la indicación de aplicarlo en el blog.
	 *
	 * @param array[] $checks
	 * @return array[]
	 */
	private static function relax_for_non_article( array $checks, string $page_type ): array {
		$ids = [ 'eeat_author_visible', 'eeat_author_bio', 'eeat_date_visible' ];
		foreach ( $checks as &$check ) {
			if ( 'warning' !== ( $check['severity'] ?? '' ) || ! in_array( $check['id'] ?? '', $ids, true ) ) {
				continue;
			}
			$check['severity']       = 'info';
			$check['recommendation'] = __( 'Opportunity: it is not required on this page; apply it to your blog articles. ', 'baloa-structure-auditor-seo' ) . ( $check['recommendation'] ?? '' );
			$check['context']        = array_merge( is_array( $check['context'] ?? null ) ? $check['context'] : [], [ 'page_type' => $page_type ] );
		}
		unset( $check );
		return $checks;
	}

	// ══════════════════════════════════════════════════════════════════
	// EXPERIENCE
	// ══════════════════════════════════════════════════════════════════

	private static function check_author_visible( \DOMXPath $xpath, array &$checks, array &$details, ?\DOMDocument $dom = null ): void {
		$found = self::has_author_visible( $xpath ) || ( null !== $dom && self::schema_author_is_visible( $dom, $xpath ) );
		$details['author_visible'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_author_visible',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'Author visibly identified in the content.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Author identified on the page', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_author_visible',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No identified author was found on the page.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Clearly identify the author of the post to back up the content\'s reliability (Experience).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	/**
	 * true si el nombre del autor que declara el Schema (author de un Article/WebPage o una Person)
	 * aparece en el texto visible: así se reconocen firmas de temas que no usan clases "author".
	 */
	private static function schema_author_is_visible( \DOMDocument $dom, \DOMXPath $xpath ): bool {
		$names = [];
		foreach ( JsonLdExtractor::extract_from_dom( $dom ) as $data ) {
			$entries = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : [ $data ];
			foreach ( $entries as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$authors = isset( $entry['author'] ) ? ( isset( $entry['author'][0] ) ? (array) $entry['author'] : [ $entry['author'] ] ) : [];
				foreach ( $authors as $a ) {
					if ( is_array( $a ) && is_string( $a['name'] ?? null ) ) {
						$names[] = $a['name'];
					} elseif ( is_string( $a ) ) {
						$names[] = $a;
					}
				}
				if ( in_array( 'Person', JsonLdExtractor::types( $entry['@type'] ?? '' ), true ) && is_string( $entry['name'] ?? null ) ) {
					$names[] = $entry['name'];
				}
			}
		}
		$names = array_filter( array_map( static fn( $n ) => trim( (string) $n ), $names ), static fn( $n ) => mb_strlen( $n ) >= 4 );
		if ( [] === $names ) {
			return false;
		}
		$parts = [];
		foreach ( $xpath->query( '//body//text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::noscript)]' ) ?: [] as $node ) {
			$parts[] = $node->nodeValue;
		}
		$text = mb_strtolower( (string) preg_replace( '/\s+/u', ' ', implode( ' ', $parts ) ) );
		foreach ( $names as $name ) {
			if ( str_contains( $text, mb_strtolower( $name ) ) ) {
				return true;
			}
		}
		return false;
	}

	private static function has_author_visible( \DOMXPath $xpath ): bool {
		$auth_nodes = $xpath->query( '//a[@rel="author"] | //a[contains(@href, "/author/") or contains(@href, "/autor/")]' );
		if ( $auth_nodes instanceof \DOMNodeList && $auth_nodes->length > 0 ) {
			return true;
		}
		foreach ( [ 'author', 'byline', 'vcard', 'author-name', 'post-author' ] as $cls ) {
			$expr  = '//*[contains(@class, "' . $cls . '") or contains(@itemprop, "' . $cls . '")]';
			$nodes = $xpath->query( $expr );
			if ( $nodes instanceof \DOMNodeList && $nodes->length > 0 ) {
				return true;
			}
		}
		return false;
	}

	private static function check_author_bio( \DOMXPath $xpath, array &$checks, array &$details ): void {
		$found = self::has_author_profile( $xpath );
		$details['author_bio'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_author_bio',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'Author profile block or authorship metadata found.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Author bio or author box', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_author_bio',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No author bio or explicit byline data was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a section about the author (author box, short bio) with links to social profiles to reinforce the Experience factor in E-E-A-T.', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function has_author_profile( \DOMXPath $xpath ): bool {
		$indicators = [
			'//*[@itemprop="author"]',
			'//*[contains(@class, "author-bio")]',
			'//*[contains(@class, "author-info")]',
			'//*[contains(@class, "author-profile")]',
			'//*[contains(@class, "about-author")]',
			'//*[contains(@id, "author-bio")]',
			'//*[contains(@id, "author-info")]',
			'//*[contains(@id, "author-profile")]',
			'//a[@rel="author"]',
			// Cajas de autor de temas habituales (Astra, GeneratePress, Genesis, Yoast.com…) y microdatos Person.
			'//*[contains(@class, "author-box") or contains(@class, "author__") or contains(@class, "author-container") or contains(@class, "single-author") or contains(@class, "author-description") or contains(@class, "post__author")]',
			'//*[contains(@itemtype, "schema.org/Person")]',
		];
		foreach ( $indicators as $query ) {
			$nodes = $xpath->query( $query );
			if ( $nodes instanceof \DOMNodeList && $nodes->length > 0 ) {
				return true;
			}
		}
		return false;
	}

	private static function check_first_hand_experience( \DOMDocument $dom, array &$checks, array &$details ): void {
		$found = self::has_first_hand_language( $dom );
		$details['first_hand_experience'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_first_hand',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'First-hand experience language found in the content.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'First-hand experience phrases', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_first_hand',
				'severity'       => 'info',
				'category'       => 'eeat',
				'message'        => __( 'No first-hand experience language was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Include phrases that show direct experience, such as "we have tested", "in our experience", "according to our tests". It reinforces the Experience pillar of E-E-A-T.', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function has_first_hand_language( \DOMDocument $dom ): bool {
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return false;
		}
		$text = mb_strtolower( \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::visible_text( $dom ) );
		$patterns = [
			'hemos probado', 'hemos comprobado', 'nuestra experiencia',
			'hemos testeado', 'hemos utilizado', 'hemos usado',
			'nosotros probamos', 'nosotros hemos', 'en mi experiencia',
			'yo he probado', 'yo he usado', 'personalmente he',
			'we tested', 'we tried', 'in our experience',
			'we have tested', 'we have used', 'we found that',
			'first-hand', 'first hand', 'hands-on experience',
			'our testing showed', 'our tests', 'we experimented',
			'i have tested', 'i personally', 'from my experience',
		];
		foreach ( $patterns as $pattern ) {
			if ( str_contains( $text, $pattern ) ) {
				return true;
			}
		}
		return false;
	}

	private static function check_review_signals( \DOMDocument $dom, array &$checks, array &$details ): void {
		$signals = self::find_review_signals( $dom );
		$details['review_signals'] = $signals;

		if ( $signals['has_review_schema'] || $signals['has_star_ratings'] || $signals['has_testimonials'] ) {
			$parts = [];
			if ( $signals['has_review_schema'] ) {
				$parts[] = 'Review Schema';
			}
			if ( $signals['has_star_ratings'] ) {
				$parts[] = 'valoraciones con estrellas';
			}
			if ( $signals['has_testimonials'] ) {
				$parts[] = 'testimonios';
			}
			$checks[] = [
				'id'       => 'eeat_review_signals',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %s: lista de señales de review detectadas */
				'message'  => sprintf( __( 'Review/testimonial signals found: %s.', 'baloa-structure-auditor-seo' ), implode( ', ', $parts ) ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Reviews, ratings or testimonials', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_review_signals',
				'severity'       => 'info',
				'category'       => 'eeat',
				'message'        => __( 'No review, rating or testimonial signals were found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add customer testimonials, star ratings or Review schema to show real experience with users.', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function find_review_signals( \DOMDocument $dom ): array {
		$result = [
			'has_review_schema' => false,
			'has_star_ratings'  => false,
			'has_testimonials'  => false,
		];

		$items = JsonLdExtractor::extract_from_dom( $dom );
		foreach ( $items as $data ) {
			$entries = $data['@graph'] ?? [ $data ];
			foreach ( $entries as $entry ) {
				$type = JsonLdExtractor::normalize_type( $entry['@type'] ?? '' );
				if ( in_array( $type, [ 'Review', 'AggregateRating', 'Product' ], true ) ) {
					$result['has_review_schema'] = true;
					break 2;
				}
			}
		}

		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( $body ) {
			$text = mb_strtolower( \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::visible_text( $dom ) );
			$star_patterns = [ '★', '⭐', 'star-rating', 'star rating', 'estrellas', '/ 5', 'rating' ];
			foreach ( $star_patterns as $sp ) {
				if ( str_contains( $text, $sp ) ) {
					$result['has_star_ratings'] = true;
					break;
				}
			}
			$testimonial_patterns = [ 'testimonio', 'testimonial', 'cliente dice', 'lo que dicen', 'what our clients say', 'what people say', 'opiniones', 'resenas', 'reseñas' ];
			foreach ( $testimonial_patterns as $tp ) {
				if ( str_contains( $text, $tp ) ) {
					$result['has_testimonials'] = true;
					break;
				}
			}
		}

		foreach ( [ 'testimonial', 'testimonios', 'testimonials', 'review', 'reseña', 'resena' ] as $cls ) {
			$nodes = $dom->getElementsByTagName( '*' );
			foreach ( $nodes as $node ) {
				$class = strtolower( $node->getAttribute( 'class' ) );
				if ( str_contains( $class, $cls ) ) {
					$result['has_testimonials'] = true;
					break 2;
				}
			}
		}

		return $result;
	}

	// ══════════════════════════════════════════════════════════════════
	// EXPERTISE
	// ══════════════════════════════════════════════════════════════════

	private static function check_credentials( \DOMDocument $dom, array &$checks, array &$details ): void {
		$credential = self::find_credential_mentioned( $dom );
		$found      = '' !== $credential;
		$details['credentials_mentioned'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_credentials_mentioned',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %s: credencial o certificación detectada en el texto */
				'message'  => sprintf( __( 'Mentions of trusted credentials or certifications found: "%s".', 'baloa-structure-auditor-seo' ), $credential ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Degrees, certifications or credentials', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_credentials_mentioned',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No explicit mentions of credentials or certifications were found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Mention your degrees, certifications or professional experience to back up your authority on the subject (Expertise).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	/**
	 * Devuelve la primera credencial encontrada en el texto del body, o ''.
	 * Primero credenciales regulatorias (frases específicas), luego el diccionario genérico.
	 */
	private static function find_credential_mentioned( \DOMDocument $dom ): string {
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return '';
		}
		$text = mb_strtolower( \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::visible_text( $dom ) );

		// Credenciales regulatorias / registros profesionales (frases, no palabras sueltas).
		$regulatory = [
			'/superintendencia(?: de(?: la)?)?(?: [\p{L}]+){0,3}/u',
			'/autorizad[oa] por (?:la|el) (?:comisi[oó]n|ministerio|banco central|colegio|consejo|instituto)(?: [\p{L}]+){0,4}/u',
			'/inscrit[oa] en el registro(?: [\p{L}]+){0,4}/u',
			'/n[uú]mero de (?:registro|licencia|colegiad[oa]|matr[ií]cula)/u',
			'/licencia (?:n[°º.]|n[uú]m\.|n[uú]mero|profesional)/u',
			'/matr[ií]cula (?:profesional|n[°º.]|n[uú]m\.|n[uú]mero)/u',
			'/corredor(?:a)? (?:de seguros )?autorizad[oa]/u',
			'/corredor(?:a)? de la actividad aseguradora/u',
		];
		foreach ( $regulatory as $regex ) {
			if ( 1 === preg_match( $regex, $text, $m ) ) {
				return trim( $m[0] );
			}
		}

		$patterns = [
			'phd', 'doctor', 'dr.', 'dra.', 'licenciado', 'lic.',
			'ingeniero', 'ing.', 'experto', 'certificado', 'certificacion',
			'especialista', 'master', 'master', 'colegiado', 'acreditado',
			'acreditacion', 'titulado', 'graduado', 'posgrado', 'catedratico',
			'profesor', 'investigador', 'autora de', 'autor de',
			'board certified', 'board-certified', 'registered', 'licensed',
		];
		foreach ( $patterns as $pattern ) {
			if ( str_contains( $text, $pattern ) ) {
				return $pattern;
			}
		}
		return '';
	}

	/**
	 * Único aviso de citas del informe (ContentQuality ya no emite el suyo). En la portada es info.
	 */
	private static function check_trusted_citations( \DOMDocument $dom, string $url, array &$checks, array &$details ): void {
		list( $outbound_count, $found_trusted, $domains, $social_count ) = self::get_outbound_links_info( $dom, $url );
		$count     = count( $found_trusted );
		$page_type = \BaloaStructureAuditorSEO\Services\PageTypeDetector::detect( $dom, $url );
		$details['trusted_citations'] = [
			'outbound_count'  => $outbound_count,
			'found_citations' => $found_trusted,
			'domains'         => $domains,
			'social_count'    => $social_count,
			'page_type'       => $page_type,
		];
		$context = [ 'outbound_count' => $outbound_count, 'domains' => $domains, 'social_count' => $social_count, 'page_type' => $page_type ];

		if ( $count > 0 ) {
			$checks[] = [
				'id'       => 'eeat_trusted_citations',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %d: número de citas externas a fuentes de confianza */
				'message'  => sprintf( __( '%d external citations to recognized reference sources were found.', 'baloa-structure-auditor-seo' ), $count ),
				'context'  => $context,
			];
			return;
		}

		$shown = array_slice( $domains, 0, 5 );
		$no_links = $social_count > 0
			/* translators: %d: number of social, messaging or map links */
			? sprintf( _n( 'The page has no links to external sources: its only outbound link goes to social networks, messaging or maps, and those do not count as a source.', 'The page has no links to external sources: its %d outbound links go to social networks, messaging or maps, and those do not count as a source.', $social_count, 'baloa-structure-auditor-seo' ), $social_count )
			: __( 'The page has no outbound links to other websites, so it cites no external source.', 'baloa-structure-auditor-seo' );
		$summary = 0 === $outbound_count
			? $no_links
			/* translators: 1: outbound links count, 2: domain list */
			: sprintf( _n( 'The page has %1$d outbound link (%2$s) and it does not point to an official or reference source in your industry.', 'The page has %1$d outbound links (%2$s) and none of them points to an official or reference source in your industry.', $outbound_count, 'baloa-structure-auditor-seo' ), $outbound_count, implode( ', ', $shown ) . ( count( $domains ) > 5 ? '…' : '' ) );
		$is_home = \BaloaStructureAuditorSEO\Services\PageTypeDetector::is_home( $page_type );

		$checks[] = [
			'evidence' => [] !== $domains ? Evidence::rows( array_map( static fn( string $domain ): array => Evidence::text_row( $domain, __( 'not a reference source', 'baloa-structure-auditor-seo' ) ), $domains ) ) : Evidence::missing( __( 'Links to external sources', 'baloa-structure-auditor-seo' ) ),
			'id'             => 'eeat_trusted_citations',
			'severity'       => $is_home ? 'info' : 'warning',
			'category'       => 'eeat',
			'message'        => $summary,
			'recommendation' => ( $is_home ? __( 'It is not required on a home page. ', 'baloa-structure-auditor-seo' ) : '' )
				. __( 'Wherever you make claims (data, requirements, timeframes or rules), link to the official source in your industry and country: the regulator, professional associations, the applicable regulations or the companies and brands you work with.', 'baloa-structure-auditor-seo' ),
			'context'        => $context,
		];
	}

	/**
	 * @return array{0:int,1:string[],2:string[],3:int} Enlaces salientes candidatos a cita, citas reconocidas,
	 *         sus dominios y enlaces a redes sociales/mensajería/mapas (excluidos).
	 */
	private static function get_outbound_links_info( \DOMDocument $dom, string $url = '' ): array {
		$links = $dom->getElementsByTagName( 'a' );
		$trusted_domains = [
			'.edu', '.gov', '.gob.', '.ac.', 'wikipedia.org', 'w3.org',
			'scholar.google.com', 'ncbi.nlm.nih.gov', 'nature.com',
			'science.org', 'arxiv.org', 'doi.org', 'boe.es', 'europa.eu',
			'aepd.es', 'who.int', 'iso.org', 'ietf.org', 'developers.google.com',
		];
		$found_trusted = [];
		$outbound_count = 0;
		$domains = [];
		$social_count = 0;
		$page_host = preg_replace( '/^www\./', '', strtolower( (string) ( wp_parse_url( $url, PHP_URL_HOST ) ?? '' ) ) );
		foreach ( $links as $link ) {
			$host = self::get_outbound_host( trim( $link->getAttribute( 'href' ) ) );
			$bare = preg_replace( '/^www\./', '', $host );
			if ( empty( $host ) || ( '' !== $page_host && ( $bare === $page_host || str_ends_with( $bare, '.' . $page_host ) ) ) ) {
				continue;
			}
			if ( self::is_social_or_utility_link( $bare, trim( $link->getAttribute( 'href' ) ) ) ) {
				$social_count++;
				continue;
			}
			$outbound_count++;
			$domains[ $bare ] = true;
			foreach ( $trusted_domains as $td ) {
				if ( str_contains( $host, $td ) ) {
					$found_trusted[] = trim( $link->getAttribute( 'href' ) );
					break;
				}
			}
		}
		return [ $outbound_count, $found_trusted, array_keys( $domains ), $social_count ];
	}

	/** Redes sociales, mensajería y mapas: enlaces salientes que nunca son una fuente de referencia. */
	private static function is_social_or_utility_link( string $host, string $href ): bool {
		$hosts = [
			'facebook.com', 'twitter.com', 'x.com', 'linkedin.com', 'instagram.com', 'youtube.com', 'tiktok.com',
			'pinterest.com', 'wa.me', 'api.whatsapp.com', 't.me', 'g.page', 'maps.app.goo.gl',
		];
		foreach ( $hosts as $h ) {
			if ( $host === $h || str_ends_with( $host, '.' . $h ) ) {
				return true;
			}
		}
		$path = (string) ( wp_parse_url( $href, PHP_URL_PATH ) ?? '' );
		if ( 'search.google.com' === $host && str_starts_with( $path, '/local/' ) ) {
			return true; // Ficha de Google Business (reseñas), como g.page.
		}
		return ('google.com' === $host || str_starts_with( $host, 'google.' ) || 'maps.google.com' === $host )
			&& ( 'maps.google.com' === $host || str_starts_with( $path, '/maps' ) );
	}

	private static function get_outbound_host( string $href ): string {
		if ( empty( $href ) || str_starts_with( $href, '#' ) || str_starts_with( $href, '/' ) ) {
			return '';
		}
		$host = strtolower( wp_parse_url( $href, PHP_URL_HOST ) ?? '' );
		if ( empty( $host ) ) {
			return '';
		}
		$home_host = strtolower( wp_parse_url( home_url(), PHP_URL_HOST ) ?? '' );
		if ( $host === $home_host || str_ends_with( $host, '.' . $home_host ) ) {
			return '';
		}
		return $host;
	}

	private static function check_content_depth( \DOMDocument $dom, array &$checks, array &$details ): void {
		$text = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::visible_text( $dom );
		$word_count = count( preg_split( '/\s+/u', $text ) ?: [] );
		$headings_count = 0;
		foreach ( [ 'h2', 'h3', 'h4' ] as $h ) {
			$headings_count += $dom->getElementsByTagName( $h )->length;
		}
		$details['content_depth'] = [
			'word_count'     => $word_count,
			'headings_count' => $headings_count,
		];

		if ( $word_count >= 300 ) {
			$checks[] = [
				'id'       => 'eeat_content_depth',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: 1: número de palabras, 2: número de subencabezados */
				'message'  => sprintf( __( 'Content with adequate depth (%1$d words, %2$d subheadings).', 'baloa-structure-auditor-seo' ), $word_count, $headings_count ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::metric( (float) $word_count, 300, null, __( ' words', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_content_depth',
				'severity'       => 'warning',
				'category'       => 'eeat',
				/* translators: %d: número de palabras */
				'message'        => sprintf( __( 'Thin content (%d words); it may indicate a lack of topical depth.', 'baloa-structure-auditor-seo' ), $word_count ),
				'recommendation' => __( 'Develop the content with at least 300 words and several subheadings to show topical expertise (Expertise).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	// ══════════════════════════════════════════════════════════════════
	// AUTHORITATIVENESS
	// ══════════════════════════════════════════════════════════════════

	private static function check_about_linked( \DOMDocument $dom, array &$checks, array &$details ): void {
		$link  = self::find_about_link( $dom );
		$found = '' !== $link;
		$details['about_linked'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_about_linked',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %s: URL del enlace a la página "Sobre nosotros / Acerca de" */
				'message'  => sprintf( __( 'Link to an About Us / About Me page found: %s', 'baloa-structure-auditor-seo' ), $link ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Link to About us or About me', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_about_linked',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No link to an About Us or About Me page was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a visible link to your "About us" or "Who we are" page to boost transparency (Authoritativeness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	/**
	 * Devuelve el href del primer enlace a una página "Sobre nosotros / Acerca de" o '' si no hay.
	 * Mira el href (patrones de slug) y el texto visible del enlace (frases exactas).
	 */
	private static function find_about_link( \DOMDocument $dom ): string {
		$patterns = [ 'about', 'nosotros', 'quienes-somos', 'sobre-mi', 'sobre-nosotros', 'about-us', 'about-me', 'biografia', 'biography', 'equipo', 'team' ];
		// Slugs en español que solo cuentan al inicio de un segmento de ruta (evita "/blog/hablemos-acerca-de-x" o "/acercamiento").
		$segment_regex = '#/(acerca|conocenos|conozcanos)(-|/|$)#';
		// Textos de enlace que identifican la página, comparados de forma exacta.
		$text_patterns = [
			'acerca de', 'acerca de mí', 'acerca de mi', 'acerca de nosotros',
			'sobre nosotros', 'sobre mí', 'sobre mi', 'quiénes somos', 'quienes somos',
			'nosotros', 'conócenos', 'conocenos', 'nuestra historia',
			'about', 'about us', 'about me',
		];
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$raw_href = trim( $a->getAttribute( 'href' ) );
			$href     = strtolower( $raw_href );
			foreach ( $patterns as $pattern ) {
				if ( str_contains( $href, $pattern ) ) {
					return $raw_href;
				}
			}
			$path = strtolower( (string) ( wp_parse_url( $raw_href, PHP_URL_PATH ) ?? '' ) );
			if ( 1 === preg_match( $segment_regex, '/' . ltrim( $path, '/' ) ) ) {
				return $raw_href;
			}
			$text = mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $a->textContent ) ) );
			$text = trim( (string) preg_replace( '/[\s.:»›>]+$/u', '', $text ) );
			if ( '' !== $text && in_array( $text, $text_patterns, true ) ) {
				return '' !== $raw_href ? $raw_href : $text;
			}
		}
		return '';
	}

	private static function check_author_schema( \DOMDocument $dom, array &$checks, array &$details ): void {
		$type  = self::find_author_or_org_type( $dom );
		$found = '' !== $type;
		$details['author_schema'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_author_schema',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %s: @type de Schema detectado (Person, Organization o subtipo) */
				'message'  => sprintf( __( 'Person or Organization Schema found in JSON-LD (@type %s).', 'baloa-structure-auditor-seo' ), $type ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Person or Organization Schema', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_author_schema',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No Person or Organization Schema was found in the JSON-LD markup.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add Schema @type Person or Organization with the author\'s or entity\'s details to reinforce authority with search engines and LLMs (Authoritativeness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	/**
	 * Devuelve el primer @type Person/Organization (o subtipo) encontrado en el JSON-LD, o ''.
	 * Considera todos los valores de @type cuando es una lista.
	 */
	private static function find_author_or_org_type( \DOMDocument $dom ): string {
		$items = JsonLdExtractor::extract_from_dom( $dom );
		foreach ( $items as $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}
			$entries = $data['@graph'] ?? [ $data ];
			if ( ! is_array( $entries ) ) {
				continue;
			}
			foreach ( $entries as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				foreach ( JsonLdExtractor::types( $entry['@type'] ?? '' ) as $type ) {
					if ( in_array( $type, [ 'Person', 'Patient' ], true ) || JsonLdExtractor::is_organization( $type ) ) {
						return $type;
					}
				}
			}
		}
		return '';
	}

	private static function check_sameas_links( \DOMDocument $dom, array &$checks, array &$details ): void {
		$sameas = self::find_sameas_links( $dom );
		$details['sameas_links'] = $sameas;
		$count = count( $sameas );

		if ( $count > 0 ) {
			$checks[] = [
				'id'       => 'eeat_sameas_links',
				'severity' => 'pass',
				'category' => 'eeat',
				/* translators: %d: número de enlaces sameAs detectados */
				'message'  => sprintf( __( '%d sameAs link(s) found in the Schema (social networks/official profiles).', 'baloa-structure-auditor-seo' ), $count ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'sameAs links in the Schema', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_sameas_links',
				'severity'       => 'info',
				'category'       => 'eeat',
				'message'        => __( 'No sameAs links were found in the Schema markup.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add sameAs to your Organization/Person Schema pointing to official profiles (LinkedIn, Twitter, Wikipedia, etc.) to consolidate your digital identity (Authoritativeness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function find_sameas_links( \DOMDocument $dom ): array {
		$items = JsonLdExtractor::extract_from_dom( $dom );
		$sameas = [];
		foreach ( $items as $data ) {
			$entries = $data['@graph'] ?? [ $data ];
			foreach ( $entries as $entry ) {
				if ( isset( $entry['sameAs'] ) ) {
					$links = is_array( $entry['sameAs'] ) ? $entry['sameAs'] : [ $entry['sameAs'] ];
					$sameas = array_merge( $sameas, $links );
				}
			}
		}
		return array_unique( $sameas );
	}

	// ══════════════════════════════════════════════════════════════════
	// TRUSTWORTHINESS
	// ══════════════════════════════════════════════════════════════════

	private static function check_date_visible( \DOMXPath $xpath, array &$checks, array &$details ): void {
		$found = self::has_date_visible( $xpath );
		$details['date_visible'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_date_visible',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'Visible publication/update date found.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Publication or update date', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_date_visible',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No visible publication/update date was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Show the publication or update date visibly in the article to show freshness (Trustworthiness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function has_date_visible( \DOMXPath $xpath ): bool {
		$time_nodes = $xpath->query( '//time' );
		if ( $time_nodes instanceof \DOMNodeList && $time_nodes->length > 0 ) {
			return true;
		}
		foreach ( [ 'date', 'time', 'published', 'modified', 'updated', 'post-date', 'entry-date' ] as $cls ) {
			$expr  = '//*[contains(@class, "' . $cls . '") or contains(@itemprop, "' . $cls . '")]';
			$nodes = $xpath->query( $expr );
			if ( $nodes instanceof \DOMNodeList && $nodes->length > 0 ) {
				return true;
			}
		}
		return false;
	}

	private static function check_content_decayed( string $url, array &$checks ): void {
		if ( ! function_exists( 'url_to_postid' ) ) {
			return;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id <= 0 ) {
			return;
		}
		$post = get_post( $post_id );
		$time_diff = $post ? ( time() - strtotime( $post->post_modified_gmt ) ) : 0;
		$is_decayed = ( get_post_meta( $post_id, '_baloa_content_decayed', true ) === '1' ) || ( $time_diff > 180 * DAY_IN_SECONDS );

		if ( $is_decayed ) {
			$checks[] = [
				'evidence' => Evidence::metric( round( $time_diff / DAY_IN_SECONDS ), null, 180, __( ' days without updates', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_content_decayed',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'Content obsolescence detected (more than 180 days without updates).', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Review and update the content of this article to keep it fresh (Trustworthiness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function check_contact_linked( \DOMDocument $dom, array &$checks, array &$details ): void {
		$found = self::has_contact_linked( $dom );
		$details['contact_linked'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_contact_linked',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'Link to a contact page found.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Link to contact page', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_contact_linked',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No link to a contact page was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a visible link to your contact page so users and Google can verify there is a real entity behind the site (Trustworthiness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function has_contact_linked( \DOMDocument $dom ): bool {
		$patterns = [ 'contact', 'contacto', 'contact-us', 'contactanos', 'contactame' ];
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = strtolower( trim( $a->getAttribute( 'href' ) ) );
			foreach ( $patterns as $pattern ) {
				if ( str_contains( $href, $pattern ) ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function check_privacy_linked( \DOMDocument $dom, array &$checks, array &$details ): void {
		$found = self::has_privacy_linked( $dom );
		$details['privacy_linked'] = $found;

		if ( $found ) {
			$checks[] = [
				'id'       => 'eeat_privacy_linked',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'Link to a privacy / legal notice page found.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::missing( __( 'Link to privacy or legal notice', 'baloa-structure-auditor-seo' ) ),
				'id'             => 'eeat_privacy_linked',
				'severity'       => 'warning',
				'category'       => 'eeat',
				'message'        => __( 'No link to a privacy or legal notice page was found.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a link to your privacy policy and/or legal notice. It is a basic signal of transparency and trust (Trustworthiness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	private static function has_privacy_linked( \DOMDocument $dom ): bool {
		$patterns = [ 'privacy', 'privacidad', 'legal', 'aviso-legal', 'terminos', 'terms', 'politica-de-privacidad', 'data-protection', 'gdpr', 'cookies' ];
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = strtolower( trim( $a->getAttribute( 'href' ) ) );
			foreach ( $patterns as $pattern ) {
				if ( str_contains( $href, $pattern ) ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function check_https( string $url, array &$checks, array &$details ): void {
		$is_https = str_starts_with( strtolower( $url ), 'https://' );
		$details['is_https'] = $is_https;

		if ( $is_https ) {
			$checks[] = [
				'id'       => 'eeat_https',
				'severity' => 'pass',
				'category' => 'eeat',
				'message'  => __( 'The site uses HTTPS.', 'baloa-structure-auditor-seo' ),
			];
		} else {
			$checks[] = [
				'evidence' => Evidence::rows( [ Evidence::text_row( $url, __( 'no HTTPS', 'baloa-structure-auditor-seo' ) ) ] ),
				'id'             => 'eeat_https',
				'severity'       => 'error',
				'category'       => 'eeat',
				'message'        => __( 'The site does not use HTTPS.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Move your site to HTTPS. It is a fundamental security and trust requirement for users and search engines (Trustworthiness).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	public function id(): string {
		return 'eeat';
	}
}
