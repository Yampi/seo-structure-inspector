<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\KeywordAnalyzer
 *
 * Keyword-level SEO analysis: presence, position, density and prominence
 * of the target keyword across title, H1, meta description, first paragraph,
 * URL slug, image alt attributes and overall content.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KeywordAnalyzer extends BaseAnalyzer {

	public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
		return self::analyze_basic( $html, $url, $context_array );
	}

	public static function analyze_basic( string $html, string $url = '', array $context = [] ): AnalyzerResult {
		$keyword = isset( $context['keyword'] ) ? trim( (string) $context['keyword'] ) : '';

		if ( $keyword === '' ) {
			return AnalyzerResult::skipped();
		}

		$dom      = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
		$checks   = [];
		$details  = [ 'keyword' => $keyword ];

		$title       = self::extract_title( $dom );
		$h1          = self::extract_h1( $dom );
		$meta_desc   = self::extract_meta_description( $dom );
		$first_p     = self::extract_first_paragraph( $dom );
		$body_text   = self::extract_body_text( $dom );
		$total_words = $body_text !== '' ? str_word_count( $body_text ) : 0;

		self::check_kw_in_title( $keyword, $title, $checks, $details );
		self::check_kw_in_h1( $keyword, $h1, $checks, $details );
		self::check_kw_in_meta_description( $keyword, $meta_desc, $checks, $details );
		self::check_kw_in_first_paragraph( $keyword, $first_p, $checks, $details );
		self::check_kw_in_url( $keyword, $url, $checks, $details );
		self::check_kw_density( $keyword, $body_text, $total_words, $checks, $details );
		self::check_kw_in_alt( $keyword, $dom, $checks, $details );
		self::check_kw_prominence( $keyword, $title, $checks, $details );

		return ScoringEngine::build_result( $checks, $details );
	}

	private static function check_kw_in_title( string $kw, string $title, array &$checks, array &$details ): void {
		$found = $title !== '' && self::contains_keyword( $title, $kw );
		$details['title_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_title', 'category' => 'keyword' ];

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the title tag', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => '' !== $title ? Evidence::tag( '<title>' . $title . '</title>', sprintf( __( 'without "%s"', 'baloa-structure-auditor-seo' ), $kw ) ) : Evidence::missing( __( '<title>', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'The keyword does not appear in the title tag', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Include your target keyword naturally in the title tag, preferably near the start.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_h1( string $kw, string $h1, array &$checks, array &$details ): void {
		$details['h1_value'] = $h1;
		$check = [ 'id' => 'kw_in_h1', 'category' => 'keyword' ];

		if ( $h1 === '' ) {
			$checks[] = array_merge( $check, [
				'severity'     => 'error',
				'evidence' => Evidence::missing( __( '<h1>', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'There is no H1 on the page, so the keyword cannot be checked', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a single H1 that contains your target keyword.', 'baloa-structure-auditor-seo' ),
			] );
			return;
		}

		if ( self::contains_keyword( $h1, $kw ) ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the H1', 'baloa-structure-auditor-seo' ), 'context' => [ 'value' => $h1 ] ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => Evidence::tag( '<h1>' . $h1 . '</h1>', sprintf( __( 'without "%s"', 'baloa-structure-auditor-seo' ), $kw ) ),
				'message'      => __( 'The keyword does not appear in the H1', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Use your keyword naturally in the H1 to reinforce topical relevance.', 'baloa-structure-auditor-seo' ),
				'context'      => [ 'value' => $h1 ],
			] );
		}
	}

	private static function check_kw_in_meta_description( string $kw, string $desc, array &$checks, array &$details ): void {
		$found = $desc !== '' && self::contains_keyword( $desc, $kw );
		$details['meta_description_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_meta_description', 'category' => 'keyword' ];

		if ( $desc === '' ) {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => Evidence::missing( __( '<meta name="description">', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'There is no meta description, so the keyword cannot be checked', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add a meta description that includes your target keyword.', 'baloa-structure-auditor-seo' ),
			] );
			return;
		}

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the meta description', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => Evidence::tag( '<meta name="description" content="' . $desc . '">', sprintf( __( 'without "%s"', 'baloa-structure-auditor-seo' ), $kw ) ),
				'message'      => __( 'The keyword does not appear in the meta description', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Include your keyword in the meta description to improve relevance and CTR.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_first_paragraph( string $kw, string $first_p, array &$checks, array &$details ): void {
		$found = $first_p !== '' && self::contains_keyword( $first_p, $kw );
		$details['first_paragraph_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_first_paragraph', 'category' => 'keyword' ];

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the first paragraph', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => '' !== $first_p ? Evidence::tag( '<p>' . mb_substr( $first_p, 0, 400 ) . '</p>', sprintf( __( 'without "%s"', 'baloa-structure-auditor-seo' ), $kw ) ) : Evidence::missing( __( 'A <p> paragraph', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'The keyword does not appear in the first paragraph', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Mention your keyword within the first 100 words of the content to reinforce early topical relevance.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_url( string $kw, string $url, array &$checks, array &$details ): void {
		$slug = self::extract_slug( $url );
		if ( '' === $slug ) {
			$details['url_has_keyword'] = true;
			$checks[] = [
				'id'       => 'kw_in_url',
				'category' => 'keyword',
				'severity' => 'info',
				'message'  => __( 'Homepage URL has no slug to evaluate keyword presence', 'baloa-structure-auditor-seo' ),
				'context'  => [ 'slug' => '' ],
			];
			return;
		}
		$found = self::contains_keyword( $slug, $kw );
		$details['url_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_url', 'category' => 'keyword' ];

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the URL', 'baloa-structure-auditor-seo' ), 'context' => [ 'slug' => $slug ] ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => Evidence::tag( '/' . $slug . '/', sprintf( __( 'without "%s"', 'baloa-structure-auditor-seo' ), $kw ) ),
				'message'      => __( 'The keyword does not appear in the URL', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Include your keyword in the URL slug (separated by hyphens) to reinforce relevance.', 'baloa-structure-auditor-seo' ),
				'context'      => [ 'slug' => $slug ],
			] );
		}
	}

	private static function check_kw_density( string $kw, string $body_text, int $total_words, array &$checks, array &$details ): void {
		$check = [ 'id' => 'kw_density', 'category' => 'keyword' ];

		if ( $total_words < 50 || $body_text === '' ) {
			$details['density'] = 0.0;
			$checks[] = array_merge( $check, [
				'severity' => 'info',
				'message'  => __( 'Not enough content to calculate the keyword density (minimum 50 words)', 'baloa-structure-auditor-seo' ),
				'context'  => [ 'total_words' => $total_words ],
			] );
			return;
		}

		$occurrences = self::count_keyword_occurrences( $body_text, $kw );
		$kw_words    = max( 1, self::count_unicode_words( $kw ) );
		$density     = round( ( ( $occurrences * $kw_words ) / $total_words ) * 100, 2 );
		$details['density'] = $density;
		$details['occurrences'] = $occurrences;
		$details['total_words'] = $total_words;

		if ( $density >= 0.5 && $density <= 2.5 ) {
			/* translators: %.2f%%: densidad de palabra clave calculada. */
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( 'Optimal keyword density: %.2f%%', 'baloa-structure-auditor-seo' ), $density ), 'context' => [ 'density' => $density, 'occurrences' => $occurrences ] ] );
		} elseif ( $density > 2.5 ) {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				/* translators: %.2f%%: densidad de palabra clave calculada. */
				'message'      => sprintf( __( 'Excessive keyword density: %.2f%% (risk of keyword stuffing)', 'baloa-structure-auditor-seo' ), $density ),
				'evidence'     => Evidence::metric( (float) $density, 0.5, 2.5, '%', sprintf( __( '%1$d occurrences in %2$d words', 'baloa-structure-auditor-seo' ), $occurrences, $total_words ) ),
				'recommendation' => __( 'Reduce the keyword repetition. Use synonyms and variations so the text does not look forced.', 'baloa-structure-auditor-seo' ),
				'context'      => [ 'density' => $density, 'occurrences' => $occurrences ],
			] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				/* translators: %.2f%%: densidad de palabra clave calculada. */
				'message'      => sprintf( __( 'Low keyword density: %.2f%% (recommended 0.5%%-2.5%%)', 'baloa-structure-auditor-seo' ), $density ),
				'evidence'     => Evidence::metric( (float) $density, 0.5, 2.5, '%', sprintf( __( '%1$d occurrences in %2$d words', 'baloa-structure-auditor-seo' ), $occurrences, $total_words ) ),
				'recommendation' => __( 'Slightly increase the natural use of the keyword in the content to improve topical relevance.', 'baloa-structure-auditor-seo' ),
				'context'      => [ 'density' => $density, 'occurrences' => $occurrences ],
			] );
		}
	}

	private static function check_kw_in_alt( string $kw, \DOMDocument $dom, array &$checks, array &$details ): void {
		$alts = self::collect_image_alts( $dom );
		$found = false;
		foreach ( $alts as $alt ) {
			if ( self::contains_keyword( $alt, $kw ) ) {
				$found = true;
				break;
			}
		}
		$details['alt_has_keyword'] = $found;
		$details['image_count'] = count( $alts );
		$check = [ 'id' => 'kw_in_alt', 'category' => 'keyword' ];

		if ( count( $alts ) === 0 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'info', 'message' => __( 'There are no images with alt on the page', 'baloa-structure-auditor-seo' ) ] );
		} elseif ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the alt of at least one image', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'info',
				'evidence' => Evidence::missing( __( 'An alternative text with the keyword', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'The keyword does not appear in any image alt', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Use your keyword in the alt of a relevant image to reinforce topical relevance in image search.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_prominence( string $kw, string $title, array &$checks, array &$details ): void {
		$check = [ 'id' => 'kw_prominence', 'category' => 'keyword' ];

		if ( $title === '' ) {
			$details['prominence'] = false;
			$checks[] = array_merge( $check, [ 'evidence' => Evidence::missing( __( '<title>', 'baloa-structure-auditor-seo' ) ), 'severity' => 'warning', 'message' => __( 'There is no title tag to evaluate prominence', 'baloa-structure-auditor-seo' ) ] );
			return;
		}

		$prominent = self::is_keyword_prominent( $title, $kw );
		$details['prominence'] = $prominent;

		if ( $prominent ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'The keyword appears in the first 3 words of the title', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'evidence' => Evidence::tag( '<title>' . $title . '</title>', __( 'not at the start', 'baloa-structure-auditor-seo' ) ),
				'message'      => __( 'The keyword is not prominent in the title (ideal: first 3 words)', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Move your keyword as far to the left as possible in the title tag to maximize relevance.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function extract_title( \DOMDocument $dom ): string {
		$list = $dom->getElementsByTagName( 'title' );
		return $list->length > 0 ? trim( $list->item( 0 )->textContent ) : '';
	}

	private static function extract_h1( \DOMDocument $dom ): string {
		$list = $dom->getElementsByTagName( 'h1' );
		return $list->length > 0 ? trim( $list->item( 0 )->textContent ) : '';
	}

	private static function extract_meta_description( \DOMDocument $dom ): string {
		foreach ( $dom->getElementsByTagName( 'meta' ) as $meta ) {
			if ( strtolower( (string) $meta->getAttribute( 'name' ) ) === 'description' ) {
				return trim( $meta->getAttribute( 'content' ) );
			}
		}
		return '';
	}

	private static function extract_first_paragraph( \DOMDocument $dom ): string {
		foreach ( $dom->getElementsByTagName( 'p' ) as $p ) {
			$text = trim( $p->textContent );
			if ( $text !== '' ) {
				return $text;
			}
		}
		return '';
	}

	protected static function extract_body_text( \DOMDocument $dom ): string {
		$body = $dom->getElementsByTagName( 'body' );
		if ( $body->length === 0 ) {
			return '';
		}
		$clone = $body->item( 0 )->cloneNode( true );
		if ( ! $clone instanceof \DOMElement ) {
			return '';
		}
		// Copy live DOMNodeLists to arrays before removing so every script/style node is stripped.
		foreach ( [ 'script', 'style', 'noscript' ] as $tag ) {
			$nodes = [];
			foreach ( $clone->getElementsByTagName( $tag ) as $el ) {
				$nodes[] = $el;
			}
			foreach ( $nodes as $el ) {
				$el->parentNode?->removeChild( $el );
			}
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', (string) $clone->textContent ) );
	}

	protected static function count_unicode_words( string $text ): int {
		return (int) preg_match_all( '/[\p{L}\p{N}]+/u', $text );
	}

	private static function extract_slug( string $url ): string {
		$path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ) ) );
		return ! empty( $segments ) ? (string) end( $segments ) : '';
	}

	private static function collect_image_alts( \DOMDocument $dom ): array {
		$alts = [];
		foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
			$alt = trim( $img->getAttribute( 'alt' ) );
			if ( $alt !== '' ) {
				$alts[] = $alt;
			}
		}
		return $alts;
	}

	protected static function contains_keyword( string $haystack, string $kw ): bool {
		if ( $haystack === '' || $kw === '' ) {
			return false;
		}
		$pattern = '/\b' . preg_quote( self::normalize_kw( $kw ), '/' ) . '\b/iu';
		return preg_match( $pattern, self::normalize_kw( $haystack ) ) === 1;
	}

	private static function count_keyword_occurrences( string $text, string $kw ): int {
		if ( $text === '' || $kw === '' ) {
			return 0;
		}
		$pattern = '/\b' . preg_quote( self::normalize_kw( $kw ), '/' ) . '\b/iu';
		return (int) preg_match_all( $pattern, self::normalize_kw( $text ) );
	}

	private static function is_keyword_prominent( string $title, string $kw ): bool {
		$kw_len = max( 1, self::count_unicode_words( $kw ) );
		$words  = preg_split( '/\s+/u', trim( $title ) ) ?: [];
		$window = implode( ' ', array_slice( $words, 0, max( 3, $kw_len + 1 ) ) );
		return self::contains_keyword( $window, $kw );
	}

	protected static function normalize_kw( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( [ '-', '_' ], ' ', $text );
		$text = mb_strtolower( $text, 'UTF-8' );
		return strtr( $text, [
			'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
			'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
			'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
			'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
			'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
			'ñ' => 'n', 'ç' => 'c',
		] );
	}

	public function id(): string {
		return 'keyword';
	}
}
