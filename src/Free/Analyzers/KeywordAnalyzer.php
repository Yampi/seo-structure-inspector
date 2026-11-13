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
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en el title tag', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no aparece en el title tag', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Incluye tu palabra clave objetivo de forma natural en el title tag, preferiblemente al inicio.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_h1( string $kw, string $h1, array &$checks, array &$details ): void {
		$details['h1_value'] = $h1;
		$check = [ 'id' => 'kw_in_h1', 'category' => 'keyword' ];

		if ( $h1 === '' ) {
			$checks[] = array_merge( $check, [
				'severity'     => 'error',
				'message'      => __( 'No hay H1 en la página, no se puede verificar la palabra clave', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Añade un único H1 que contenga tu palabra clave objetivo.', 'baloa-structure-auditor-seo' ),
			] );
			return;
		}

		if ( self::contains_keyword( $h1, $kw ) ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en el H1', 'baloa-structure-auditor-seo' ), 'context' => [ 'value' => $h1 ] ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no aparece en el H1', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Incluye tu palabra clave en el H1 de forma natural para reforzar la relevancia tematica.', 'baloa-structure-auditor-seo' ),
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
				'message'      => __( 'No hay meta description, no se puede verificar la palabra clave', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Añade una meta description que incluya tu palabra clave objetivo.', 'baloa-structure-auditor-seo' ),
			] );
			return;
		}

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en la meta description', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no aparece en la meta description', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Incluye tu palabra clave en la meta description para mejorar la relevancia y el CTR.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_first_paragraph( string $kw, string $first_p, array &$checks, array &$details ): void {
		$found = $first_p !== '' && self::contains_keyword( $first_p, $kw );
		$details['first_paragraph_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_first_paragraph', 'category' => 'keyword' ];

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en el primer parrafo', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no aparece en el primer parrafo', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Menciona tu palabra clave en las primeras 100 palabras del contenido para reforzar la relevancia tematica temprana.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_in_url( string $kw, string $url, array &$checks, array &$details ): void {
		$slug = self::extract_slug( $url );
		$found = $slug !== '' && self::contains_keyword( $slug, $kw );
		$details['url_has_keyword'] = $found;
		$check = [ 'id' => 'kw_in_url', 'category' => 'keyword' ];

		if ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en la URL', 'baloa-structure-auditor-seo' ), 'context' => [ 'slug' => $slug ] ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no aparece en la URL', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Incluye tu palabra clave en el slug de la URL (separada por guiones) para reforzar la relevancia.', 'baloa-structure-auditor-seo' ),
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
				'message'  => __( 'Contenido insuficiente para calcular la densidad de la palabra clave (mínimo 50 palabras)', 'baloa-structure-auditor-seo' ),
				'context'  => [ 'total_words' => $total_words ],
			] );
			return;
		}

		$occurrences = self::count_keyword_occurrences( $body_text, $kw );
		$kw_words    = str_word_count( $kw );
		$density     = round( ( ( $occurrences * $kw_words ) / $total_words ) * 100, 2 );
		$details['density'] = $density;
		$details['occurrences'] = $occurrences;
		$details['total_words'] = $total_words;

		if ( $density >= 0.5 && $density <= 2.5 ) {
			/* translators: %.2f%%: densidad de palabra clave calculada. */
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( 'Densidad de palabra clave optima: %.2f%%', 'baloa-structure-auditor-seo' ), $density ), 'context' => [ 'density' => $density, 'occurrences' => $occurrences ] ] );
		} elseif ( $density > 3.0 ) {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				/* translators: %.2f%%: densidad de palabra clave calculada. */
				'message'      => sprintf( __( 'Densidad de palabra clave excesiva: %.2f%% (riesgo de keyword stuffing)', 'baloa-structure-auditor-seo' ), $density ),
				'recommendation' => __( 'Reduce la repetición de la palabra clave. Usa sinónimos y variaciones para que el texto no parezca forzado.', 'baloa-structure-auditor-seo' ),
				'context'      => [ 'density' => $density, 'occurrences' => $occurrences ],
			] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				/* translators: %.2f%%: densidad de palabra clave calculada. */
				'message'      => sprintf( __( 'Densidad de palabra clave baja: %.2f%% (recomendado 0.5%%-2.5%%)', 'baloa-structure-auditor-seo' ), $density ),
				'recommendation' => __( 'Aumenta ligeramente el uso natural de la palabra clave en el contenido para mejorar la relevancia tematica.', 'baloa-structure-auditor-seo' ),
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
			$checks[] = array_merge( $check, [ 'severity' => 'info', 'message' => __( 'No hay imágenes con alt en la página', 'baloa-structure-auditor-seo' ) ] );
		} elseif ( $found ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en el alt de al menos una imagen', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'info',
				'message'      => __( 'La palabra clave no aparece en ningun alt de imagen', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Incluye tu palabra clave en el alt de una imagen relevante para reforzar la relevancia tematica en busqueda de imagenes.', 'baloa-structure-auditor-seo' ),
			] );
		}
	}

	private static function check_kw_prominence( string $kw, string $title, array &$checks, array &$details ): void {
		$check = [ 'id' => 'kw_prominence', 'category' => 'keyword' ];

		if ( $title === '' ) {
			$details['prominence'] = false;
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => __( 'No hay title tag para evaluar prominencia', 'baloa-structure-auditor-seo' ) ] );
			return;
		}

		$prominent = self::is_keyword_prominent( $title, $kw );
		$details['prominence'] = $prominent;

		if ( $prominent ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => __( 'La palabra clave aparece en las primeras 3 palabras del title', 'baloa-structure-auditor-seo' ) ] );
		} else {
			$checks[] = array_merge( $check, [
				'severity'     => 'warning',
				'message'      => __( 'La palabra clave no es prominente en el title (ideal: primeras 3 palabras)', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Mueve tu palabra clave lo mas a la izquierda posible dentro del title tag para maximizar la relevancia.', 'baloa-structure-auditor-seo' ),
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
		$node = $body->item( 0 );
		$clone = clone $node;
		foreach ( $clone->getElementsByTagName( 'script' ) as $script ) {
			$script->parentNode?->removeChild( $script );
		}
		foreach ( $clone->getElementsByTagName( 'style' ) as $style ) {
			$style->parentNode?->removeChild( $style );
		}
		return trim( $clone->textContent );
	}

	private static function extract_slug( string $url ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$segments = explode( '/', trim( $path, '/' ) );
		return end( $segments ) ?: '';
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
		$words   = explode( ' ', trim( $title ) );
		$first3  = implode( ' ', array_slice( $words, 0, 3 ) );
		return self::contains_keyword( $first3, $kw );
	}

	protected static function normalize_kw( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( [ '-', '_' ], ' ', $text );
		return mb_strtolower( $text, 'UTF-8' );
	}

	public function id(): string {
		return 'keyword';
	}
}
