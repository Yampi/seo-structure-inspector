<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class SnippetExtractor {

	public static function extract( string $check_id, string $html, array $details = [] ): ?string {
		$check_id = self::normalize_id( $check_id );

		if ( '' === trim( $html ) ) {
			// Without raw HTML only detail-driven checks can build an extract.
			return ( 'heading_order' === $check_id && ! empty( $details['heading_order'] ) )
				? self::extract_heading_order( $details, $html )
				: null;
		}

		return match ( $check_id ) {
			'single_h1'              => self::extract_h1_tags( $html ),
			'single_body'            => self::extract_body_tags( $html ),
			'heading_hierarchy'      => self::extract_heading_structure( $html ),
			'heading_order'          => self::extract_heading_order( $details, $html ),
			'has_main'               => self::extract_tag( $html, 'main' ),
			'has_footer'             => self::extract_tag( $html, 'footer' ),
			'semantic_tags'          => self::extract_semantic_tags( $html ),
			'has_paragraphs'         => self::extract_paragraph_sample( $html ),
			'article_in_section'     => self::extract_article_section( $html ),
			'meta_title'             => self::extract_meta_title( $html ),
			'meta_description'       => self::extract_meta_content( $html, 'description' ),
			'meta_canonical'         => self::extract_canonical( $html ),
			'meta_robots'            => self::extract_meta_content( $html, 'robots' ),
			'meta_viewport'          => self::extract_meta_content( $html, 'viewport' ),
			'schema_present'         => self::extract_schema_jsonld( $html ),
			'schema_json_ld_valid'   => self::extract_schema_jsonld( $html ),
			'og_incomplete'          => self::extract_og_tags( $html ),
			'twitter_card'           => self::extract_twitter_tags( $html ),
			'twitter_incomplete'     => self::extract_twitter_tags( $html ),
			'images_missing_alt'     => self::extract_images_without_attr( $html, 'alt' ),
			'images_empty_alt'       => self::extract_images_empty_alt( $html ),
			'images_missing_lazy_loading' => self::extract_images_without_attr( $html, 'loading' ),
			'images_generic_filename' => self::extract_generic_filenames( $html ),
			'images_webp_format'     => self::extract_traditional_formats( $html ),
			'aeo_question_headings'  => self::extract_heading_questions( $html ),
			'aeo_faq_schema'         => self::extract_schema_faq( $html ),
			'aeo_qa_pairs'           => self::extract_qa_pairs( $html ),
			default                  => self::extract_fallback( $html, $check_id ),
		};
	}

	/**
	 * Strips dynamic variants from a check ID (e.g. heading_order_0 -> heading_order).
	 */
	public static function normalize_id( string $check_id ): string {
		$normalized = preg_replace( '/_\d+$/', '', $check_id );
		return ( is_string( $normalized ) && $normalized !== '' ) ? $normalized : $check_id;
	}

	/**
	 * Renders the real heading sequence, flagging any skipped level.
	 */
	private static function extract_heading_order( array $details, string $html ): string {
		$headings = $details['heading_order'] ?? [];
		if ( ! is_array( $headings ) || empty( $headings ) ) {
			return self::extract_heading_structure( $html );
		}

		$level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
		$result    = '';
		$prev      = 0;

		foreach ( $headings as $heading ) {
			$tag   = strtolower( (string) ( $heading['tag'] ?? '' ) );
			$level = $level_map[ $tag ] ?? null;
			$mark  = ( $level !== null && $prev > 0 && $level > $prev + 1 )
				? '   <-- SALTO: se esperaba <h' . ( $prev + 1 ) . '>'
				: '';
			$result .= self::heading_line( $heading ) . $mark . "\n";
			if ( $level !== null ) {
				$prev = $level;
			}
		}

		return trim( $result );
	}

	private static function heading_line( array $heading ): string {
		$outer = trim( (string) ( $heading['outer_html'] ?? '' ) );
		if ( $outer !== '' ) {
			return $outer;
		}
		$tag  = strtolower( (string) ( $heading['tag'] ?? '' ) );
		$text = trim( (string) ( $heading['text'] ?? '' ) );
		return ( $tag !== '' ) ? "<{$tag}>{$text}</{$tag}>" : $text;
	}

	private static function extract_h1_tags( string $html ): string {
		preg_match_all( '/<h1[^>]*>(.*?)<\/h1>/is', $html, $matches );
		if ( empty( $matches[0] ) ) {
			return 'No se encontraron etiquetas &lt;h1&gt; en la página.';
		}
		$result = '';
		$max = min( 5, count( $matches[0] ) );
		for ( $i = 0; $i < $max; $i++ ) {
			$result .= esc_html( trim( $matches[0][ $i ] ) ) . "\n";
		}
		if ( count( $matches[0] ) > $max ) {
			$result .= '... y ' . ( count( $matches[0] ) - $max ) . ' más.';
		}
		return trim( $result );
	}

	private static function extract_body_tags( string $html ): string {
		preg_match_all( '/<body[^>]*>/i', $html, $matches );
		$count = count( $matches[0] );
		if ( $count === 0 ) {
			return 'No se encontró etiqueta &lt;body&gt;.';
		}
		if ( $count === 1 ) {
			return 'Se encontró exactamente 1 &lt;body&gt;.';
		}
		return "Se encontraron {$count} etiquetas &lt;body&gt; (debería haber solo 1).";
	}

	private static function extract_heading_structure( string $html ): string {
		$snippet = '';
		foreach ( [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ] as $tag ) {
			preg_match_all( "/<{$tag}[^>]*>(.*?)<\/{$tag}>/is", $html, $matches );
			$count = count( $matches[0] );
			if ( $count > 0 ) {
				$snippet .= strtoupper( $tag ) . ': ' . $count . "\n";
				$show = min( 3, $count );
				for ( $i = 0; $i < $show; $i++ ) {
					$snippet .= '  - ' . esc_html( trim( wp_strip_all_tags( $matches[1][ $i ] ) ) ) . "\n";
				}
			}
		}
		return $snippet ?: 'No se detectaron encabezados en la página.';
	}

	private static function extract_tag( string $html, string $tag ): string {
		if ( preg_match( "/<{$tag}[^>]*>/i", $html ) ) {
			return "La etiqueta &lt;{$tag}&gt; está presente en el documento.";
		}
		return "No se encontró la etiqueta &lt;{$tag}&gt; en la página.";
	}

	private static function extract_semantic_tags( string $html ): string {
		$found = [];
		if ( preg_match_all( '/<section[^>]*>/i', $html, $m ) ) {
			$found[] = '&lt;section&gt;: ' . count( $m[0] );
		}
		if ( preg_match_all( '/<article[^>]*>/i', $html, $m ) ) {
			$found[] = '&lt;article&gt;: ' . count( $m[0] );
		}
		return ! empty( $found ) ? implode( ', ', $found ) : 'No se encontraron etiquetas semánticas (&lt;section&gt;, &lt;article&gt;).';
	}

	private static function extract_paragraph_sample( string $html ): string {
		preg_match_all( '/<p[^>]*>(.{1,200})<\/p>/is', $html, $matches );
		$count = count( $matches[0] );
		if ( $count === 0 ) {
			return 'No se encontraron etiquetas &lt;p&gt; en el contenido.';
		}
		$result = "{$count} párrafos detectados. Muestra:\n";
		$show = min( 3, $count );
		for ( $i = 0; $i < $show; $i++ ) {
			$text = wp_strip_all_tags( $matches[1][ $i ] );
			if ( mb_strlen( $text ) > 120 ) {
				$text = mb_substr( $text, 0, 120 ) . '...';
			}
			$result .= '  - ' . esc_html( $text ) . "\n";
		}
		return $result;
	}

	private static function extract_article_section( string $html ): string {
		$sec_count = preg_match_all( '/<section[^>]*>/i', $html, $m ) ? count( $m[0] ) : 0;
		$art_count = preg_match_all( '/<article[^>]*>/i', $html, $m ) ? count( $m[0] ) : 0;
		return "&lt;section&gt;: {$sec_count}, &lt;article&gt;: {$art_count}";
	}

	private static function extract_meta_title( string $html ): string {
		if ( preg_match( '/<title[^>]*>(.*?)<\/title>/is', $html, $m ) ) {
			$title = trim( $m[1] );
			$len = mb_strlen( $title );
			return esc_html( $title ) . " ({$len} caracteres)";
		}
		return 'No se encontró la etiqueta &lt;title&gt; en la página.';
	}

	private static function extract_meta_content( string $html, string $name ): string {
		$pattern = '/<meta[^>]+name=[\'"]' . preg_quote( $name, '/' ) . '[\'"][^>]+content=[\'"]([^\'"]*)[\'"][^>]*>/i';
		if ( preg_match( $pattern, $html, $m ) ) {
			$content = $m[1];
			$len = mb_strlen( $content );
			return esc_html( $content ) . " ({$len} caracteres)";
		}
		$rev_pattern = '/<meta[^>]+content=[\'"]([^\'"]*)[\'"][^>]+name=[\'"]' . preg_quote( $name, '/' ) . '[\'"][^>]*>/i';
		if ( preg_match( $rev_pattern, $html, $m ) ) {
			$content = $m[1];
			$len = mb_strlen( $content );
			return esc_html( $content ) . " ({$len} caracteres)";
		}
		return "No se encontró la meta etiqueta &lt;meta name=\"{$name}\"&gt;.";
	}

	private static function extract_canonical( string $html ): string {
		if ( preg_match( '/<link[^>]+rel=[\'"]canonical[\'"][^>]+href=[\'"]([^\'"]*)[\'"][^>]*>/i', $html, $m ) ) {
			return esc_html( $m[1] );
		}
		if ( preg_match( '/<link[^>]+href=[\'"]([^\'"]*)[\'"][^>]+rel=[\'"]canonical[\'"][^>]*>/i', $html, $m ) ) {
			return esc_html( $m[1] );
		}
		return 'No se encontró canonical rel=&quot;canonical&quot; en la página.';
	}

	private static function extract_schema_jsonld( string $html ): string {
		preg_match_all( '/<script[^>]+type=[\'"]application\/ld\+json[\'"][^>]*>(.*?)<\/script>/is', $html, $matches );
		if ( empty( $matches[1] ) ) {
			return 'No se encontraron bloques JSON-LD de Schema en la página.';
		}
		$result = '';
		foreach ( array_slice( $matches[1], 0, 2 ) as $json ) {
			$trimmed = trim( $json );
			if ( mb_strlen( $trimmed ) > 400 ) {
				$trimmed = mb_substr( $trimmed, 0, 400 ) . "\n...";
			}
			$result .= esc_html( $trimmed ) . "\n\n";
		}
		return trim( $result );
	}

	private static function extract_og_tags( string $html ): string {
		preg_match_all( '/<meta[^>]+property=[\'"]og:([^\'"]*)[\'"][^>]+content=[\'"]([^\'"]*)[\'"][^>]*>/i', $html, $matches );
		if ( empty( $matches[0] ) ) {
			return 'No se encontraron meta etiquetas Open Graph (og:).';
		}
		$result = '';
		$max = min( 6, count( $matches[0] ) );
		for ( $i = 0; $i < $max; $i++ ) {
			$result .= 'og:' . esc_html( $matches[1][ $i ] ) . ' = ' . esc_html( $matches[2][ $i ] ) . "\n";
		}
		return trim( $result );
	}

	private static function extract_twitter_tags( string $html ): string {
		preg_match_all( '/<meta[^>]+name=[\'"]twitter:([^\'"]*)[\'"][^>]+content=[\'"]([^\'"]*)[\'"][^>]*>/i', $html, $matches );
		if ( empty( $matches[0] ) ) {
			return 'No se encontraron meta etiquetas Twitter Card.';
		}
		$result = '';
		$max = min( 5, count( $matches[0] ) );
		for ( $i = 0; $i < $max; $i++ ) {
			$result .= 'twitter:' . esc_html( $matches[1][ $i ] ) . ' = ' . esc_html( $matches[2][ $i ] ) . "\n";
		}
		return trim( $result );
	}

	private static function extract_images_without_attr( string $html, string $attr ): string {
		preg_match_all( '/<img[^>]+src=[\'"]([^\'"]*)[\'"][^>]*>/i', $html, $all );
		if ( empty( $all[0] ) ) {
			return 'No se encontraron etiquetas &lt;img&gt; en la página.';
		}
		$missing = [];
		foreach ( $all[0] as $i => $tag ) {
			if ( ! str_contains( $tag, $attr . '=' ) ) {
				$src = $all[1][ $i ];
				$missing[] = esc_html( basename( $src ) ?: $src );
			}
		}
		if ( empty( $missing ) ) {
			return 'Todas las imágenes tienen el atributo ' . esc_html( $attr ) . '.';
		}
		return count( $missing ) . ' imagen(es) sin ' . esc_html( $attr ) . ': ' . implode( ', ', array_slice( $missing, 0, 5 ) );
	}

	private static function extract_images_empty_alt( string $html ): string {
		preg_match_all( '/<img[^>]+alt=[\'"][\'"][^>]*>/i', $html, $matches );
		$count = count( $matches[0] );
		if ( $count === 0 ) {
			return 'No se encontraron imágenes con alt vacío.';
		}
		return "{$count} imagen(es) con alt vacío (alt=\"\").";
	}

	private static function extract_generic_filenames( string $html ): string {
		preg_match_all( '/<img[^>]+src=[\'"]([^\'"]*)[\'"][^>]*>/i', $html, $matches );
		$generic = [];
		$patterns = [ '/^dsc_?\d/i', '/^img_?\d/i', '/^image_?\d/i', '/^screenshot/i', '/^captura/i' ];
		foreach ( $matches[1] as $src ) {
			$name = basename( $src );
			foreach ( $patterns as $p ) {
				if ( preg_match( $p, $name ) ) {
					$generic[] = esc_html( $name );
					break;
				}
			}
		}
		return ! empty( $generic )
			? count( $generic ) . ' nombre(s) genérico(s): ' . implode( ', ', array_slice( $generic, 0, 5 ) )
			: 'No se detectaron nombres de archivo genéricos.';
	}

	private static function extract_traditional_formats( string $html ): string {
		preg_match_all( '/<img[^>]+src=[\'"]([^\'"]*\.(?:png|jpg|jpeg))[\'"][^>]*>/i', $html, $matches );
		$count = count( $matches[1] );
		if ( $count === 0 ) {
			return 'Todas las imágenes usan formatos modernos (WebP/AVIF) o no se detectaron.';
		}
		return "{$count} imagen(es) en formato tradicional (PNG/JPG): " . implode( ', ', array_slice( array_map( 'basename', $matches[1] ), 0, 5 ) );
	}

	private static function extract_heading_questions( string $html ): string {
		$questions = [];
		foreach ( [ 'h1', 'h2', 'h3' ] as $tag ) {
			preg_match_all( "/<{$tag}[^>]*>(.*?)<\/{$tag}>/is", $html, $matches );
			foreach ( $matches[1] as $text ) {
				$clean = trim( wp_strip_all_tags( $text ) );
				if ( preg_match( '/[¿?]/u', $clean ) && ! empty( $clean ) ) {
					$questions[] = esc_html( $clean );
				}
			}
		}
		return ! empty( $questions )
			? count( $questions ) . " heading(s) en formato pregunta:\n" . implode( "\n", array_slice( $questions, 0, 5 ) )
			: 'No se encontraron encabezados en formato de pregunta.';
	}

	private static function extract_schema_faq( string $html ): string {
		preg_match_all( '/<script[^>]+type=[\'"]application\/ld\+json[\'"][^>]*>(.*?)<\/script>/is', $html, $matches );
		foreach ( $matches[1] as $json ) {
			if ( str_contains( $json, 'FAQPage' ) || str_contains( $json, 'QAPage' ) ) {
				$trimmed = trim( $json );
				if ( mb_strlen( $trimmed ) > 500 ) {
					$trimmed = mb_substr( $trimmed, 0, 500 ) . "\n...";
				}
				return "Schema FAQPage/QAPage detectado:\n" . esc_html( $trimmed );
			}
		}
		return 'No se encontró Schema FAQPage ni QAPage en la página.';
	}

	private static function extract_qa_pairs( string $html ): string {
		$pairs = 0;
		foreach ( [ 'h2', 'h3' ] as $tag ) {
			preg_match_all( "/<{$tag}[^>]*>(.*?)<\/{$tag}>/is", $html, $matches );
			foreach ( $matches[1] as $i => $text ) {
				$clean = trim( wp_strip_all_tags( $text ) );
				if ( preg_match( '/[¿?]/u', $clean ) && ! empty( $clean ) ) {
					$pairs++;
				}
			}
		}
		$p_count = preg_match_all( '/<p[^>]*>/i', $html, $m ) ? count( $m[0] ) : 0;
		return "Se detectaron ~{$pairs} heading(s) con pregunta y {$p_count} párrafo(s).";
	}

	private static function extract_fallback( string $html, string $check_id ): ?string {
		preg_match_all( '/<body[^>]*>(.*)<\/body>/is', $html, $m );
		if ( ! empty( $m[1] ) ) {
			$body = is_array( $m[1] ) ? ( $m[1][0] ?? '' ) : (string) $m[1];
			if ( mb_strlen( $body ) > 400 ) {
				$body = mb_substr( $body, 0, 400 ) . "\n... (truncado)";
			}
			return "Código relevante para '{$check_id}':\n" . esc_html( $body );
		}
		return null;
	}
}
