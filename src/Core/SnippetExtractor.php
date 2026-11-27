<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class SnippetExtractor {

	/** Filas visibles cuando la lista se resume porque un Auto-Fix la corrige entera. */
	private const SUMMARY_ROWS = 5;

	/**
	 * @param array $evidence Lo que encontró la prueba (Core\Evidence). Si viene, manda sobre la búsqueda en el HTML.
	 */
	public static function extract( string $check_id, string $html, array $details = [], array $evidence = [] ): ?string {
		$from_evidence = self::render_evidence( $evidence );
		if ( null !== $from_evidence ) {
			return $from_evidence;
		}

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
			// Sin evidencia ni extractor propio no hay fragmento: el <body> no tiene que ver con el problema.
			default                  => null,
		};
	}

	/**
	 * Texto de lo que encontró la prueba, sin escapar: lo escapa quien lo muestra.
	 */
	private static function render_evidence( array $evidence ): ?string {
		$note = (string) ( $evidence['note'] ?? '' );

		return match ( $evidence['type'] ?? '' ) {
			Evidence::ROWS    => self::with_scope( self::render_rows( (array) ( $evidence['rows'] ?? [] ) ), $note ),
			Evidence::TAG     => self::with_note( (string) ( $evidence['html'] ?? '' ), $note ),
			Evidence::COMPARE => self::render_compare( (array) ( $evidence['values'] ?? [] ), $note ),
			Evidence::JSON    => self::with_note( (string) ( $evidence['json'] ?? '' ), $note ),
			Evidence::MISSING => self::render_missing( (string) ( $evidence['what'] ?? '' ) ),
			Evidence::METRIC  => self::render_metric( $evidence ),
			default           => null,
		};
	}

	/**
	 * HTML de la evidencia para la tarjeta de solución, o '' si la forma no es conocida.
	 */
	public static function evidence_html( array $evidence ): string {
		$note = (string) ( $evidence['note'] ?? '' );

		return match ( $evidence['type'] ?? '' ) {
			Evidence::ROWS    => self::rows_html( $evidence ),
			Evidence::TAG     => '<div class="baloa-evidence-rows">' . self::row_markup( self::marked_code( $evidence ), $note ) . '</div>',
			Evidence::COMPARE => self::compare_html( (array) ( $evidence['values'] ?? [] ), $note ),
			Evidence::JSON    => self::json_html( (string) ( $evidence['json'] ?? '' ), $note ),
			Evidence::MISSING => '<p class="baloa-evidence-missing">' . esc_html( self::render_missing( (string) ( $evidence['what'] ?? '' ) ) ) . '</p>',
			Evidence::METRIC  => self::metric_html( $evidence ),
			default           => '',
		};
	}

	/** Etiqueta escapada, con el trozo indicado resaltado. */
	private static function marked_code( array $evidence ): string {
		$html = (string) ( $evidence['html'] ?? '' );
		$mark = (string) ( $evidence['mark'] ?? '' );
		$at   = '' !== $mark ? mb_strrpos( $html, $mark ) : false;
		if ( false === $at ) {
			return '<code>' . esc_html( $html ) . '</code>';
		}
		return '<code>' . esc_html( mb_substr( $html, 0, $at ) )
			. '<span class="baloa-evidence-mark">' . esc_html( $mark ) . '</span>'
			. esc_html( mb_substr( $html, $at + mb_strlen( $mark ) ) ) . '</code>';
	}

	/** $muted: fila de contexto (el encabezado anterior a un salto), no un fallo. */
	private static function row_markup( string $content, string $note, bool $muted = false ): string {
		$class = $muted ? 'baloa-evidence-note is-muted' : 'baloa-evidence-note';
		return '<div class="baloa-evidence-row">' . $content
			. ( '' !== $note ? '<span class="' . $class . '">' . esc_html( $note ) . '</span>' : '' )
			. '</div>';
	}

	private static function compare_html( array $values, string $note ): string {
		$html = '<div class="baloa-evidence-rows">';
		foreach ( $values as $item ) {
			$html .= '<div class="baloa-evidence-row baloa-evidence-compare"><span class="baloa-evidence-source">' . esc_html( (string) ( $item['source'] ?? '' ) ) . '</span>'
				. '<code>' . esc_html( (string) ( $item['value'] ?? '' ) ) . '</code></div>';
		}
		$html .= '</div>';
		return $html . ( '' !== $note ? '<p class="baloa-evidence-alert">' . esc_html( $note ) . '</p>' : '' );
	}

	private static function json_html( string $json, string $note ): string {
		return ( '' !== $note ? '<p class="baloa-evidence-alert">' . esc_html( $note ) . '</p>' : '' )
			. '<div class="baloa-code-block-wrap"><pre class="baloa-solution-code"><code>' . esc_html( $json ) . '</code></pre></div>';
	}

	/** Número grande y barra con la zona correcta. Solo usa width: es lo que deja pasar wp_kses_post. */
	private static function metric_html( array $evidence ): string {
		$value = (float) ( $evidence['value'] ?? 0 );
		$min   = isset( $evidence['min'] ) ? (float) $evidence['min'] : null;
		$max   = isset( $evidence['max'] ) ? (float) $evidence['max'] : null;
		$top   = max( 1.0, $value, $max ?? 0.0, $min ?? 0.0 ) * 1.25;
		$from  = null === $max || null !== $min ? ( $min ?? 0.0 ) : 0.0;
		$to    = $max ?? $top;
		$basis = (string) ( $evidence['basis'] ?? '' );

		return '<p class="baloa-evidence-number">' . esc_html( self::number_text( $value, (string) ( $evidence['unit'] ?? '' ) ) ) . '</p>'
			. '<div class="baloa-evidence-track">'
			. '<div class="baloa-evidence-zone"><span style="width:' . esc_attr( self::percent( $from, $top ) ) . '"></span><span class="is-goal" style="width:' . esc_attr( self::percent( $to - $from, $top ) ) . '"></span></div>'
			. '<div class="baloa-evidence-bar" style="width:' . esc_attr( self::percent( $value, $top ) ) . '"></div>'
			. '</div>'
			. '<p class="baloa-evidence-goal">' . esc_html( self::target_text( $evidence ) ) . '</p>'
			. ( '' !== $basis ? '<p class="baloa-evidence-more">' . esc_html( $basis ) . '</p>' : '' );
	}

	private static function percent( float $part, float $top ): string {
		return round( max( 0.0, min( 100.0, $part / $top * 100 ) ), 1 ) . '%';
	}

	/**
	 * Filas de la tarjeta de solución. Con Auto-Fix se resumen; si la corrección es manual
	 * se muestran todas (con scroll en pantalla; en papel, la lista completa).
	 */
	public static function rows_html( array $evidence ): string {
		$rows  = array_values( (array) ( $evidence['rows'] ?? [] ) );
		$total = (int) ( $evidence['total'] ?? count( $rows ) );
		$shown = ! empty( $evidence['autofix'] ) ? array_slice( $rows, 0, self::SUMMARY_ROWS ) : $rows;
		$class = count( $shown ) === count( $rows ) ? 'baloa-evidence-rows is-complete' : 'baloa-evidence-rows';

		/* translators: %d: número de elementos encontrados */
		$html  = '<p class="baloa-evidence-total">' . esc_html( sprintf( _n( '%d encontrado', '%d encontrados', $total, 'baloa-structure-auditor-seo' ), $total ) ) . '</p>';
		$html .= '<div class="' . esc_attr( $class ) . '">' . implode( '', array_map( [ self::class, 'row_html' ], $shown ) ) . '</div>';

		if ( $total > count( $shown ) ) {
			/* translators: %d: número de elementos que no se muestran */
			$html .= '<p class="baloa-evidence-more">' . esc_html( sprintf( __( 'y %d más', 'baloa-structure-auditor-seo' ), $total - count( $shown ) ) ) . '</p>';
		}
		if ( '' !== (string) ( $evidence['note'] ?? '' ) ) {
			$html .= '<p class="baloa-evidence-more">' . esc_html( (string) $evidence['note'] ) . '</p>';
		}
		return $html;
	}

	private static function row_html( array $row ): string {
		$content = isset( $row['html'] )
			? '<code>' . esc_html( (string) $row['html'] ) . '</code>'
			: '<span>' . esc_html( (string) ( $row['text'] ?? '' ) ) . '</span>';

		return self::row_markup( $content, (string) ( $row['note'] ?? '' ), ! empty( $row['muted'] ) );
	}

	private static function with_scope( string $text, string $scope ): string {
		return '' !== $scope ? "{$text}\n{$scope}" : $text;
	}

	private static function with_note( string $text, string $note ): string {
		return '' !== $note ? "{$text}   <-- {$note}" : $text;
	}

	private static function render_rows( array $rows ): string {
		$lines = array_map(
			static fn( array $row ): string => self::with_note( (string) ( $row['html'] ?? $row['text'] ?? '' ), (string) ( $row['note'] ?? '' ) ),
			$rows
		);
		return implode( "\n", $lines );
	}

	private static function render_compare( array $values, string $note ): string {
		$lines = array_map(
			static fn( array $item ): string => (string) ( $item['source'] ?? '' ) . ': ' . (string) ( $item['value'] ?? '' ),
			$values
		);
		if ( '' !== $note ) {
			$lines[] = $note;
		}
		return implode( "\n", $lines );
	}

	private static function render_missing( string $what ): string {
		/* translators: %s: elemento que falta en la página */
		return sprintf( __( 'Falta en esta página: %s', 'baloa-structure-auditor-seo' ), $what );
	}

	private static function number_text( float $value, string $unit ): string {
		return round( $value, 2 ) . $unit;
	}

	private static function target_text( array $evidence ): string {
		$unit = (string) ( $evidence['unit'] ?? '' );
		$min  = $evidence['min'] ?? null;
		$max  = $evidence['max'] ?? null;
		if ( null !== $min && null !== $max ) {
			/* translators: 1: valor mínimo, 2: valor máximo */
			return sprintf( __( 'Entre %1$s y %2$s', 'baloa-structure-auditor-seo' ), self::number_text( (float) $min, $unit ), self::number_text( (float) $max, $unit ) );
		}
		if ( null !== $min ) {
			/* translators: %s: valor mínimo */
			return sprintf( __( 'Mínimo %s', 'baloa-structure-auditor-seo' ), self::number_text( (float) $min, $unit ) );
		}
		/* translators: %s: valor máximo */
		return sprintf( __( 'Máximo %s', 'baloa-structure-auditor-seo' ), self::number_text( (float) $max, $unit ) );
	}

	private static function render_metric( array $evidence ): string {
		/* translators: %s: valor medido en la página */
		$lines = [ sprintf( __( 'Medido: %s', 'baloa-structure-auditor-seo' ), self::number_text( (float) ( $evidence['value'] ?? 0 ), (string) ( $evidence['unit'] ?? '' ) ) ) ];
		/* translators: %s: valor objetivo de la prueba */
		$lines[] = sprintf( __( 'Objetivo: %s', 'baloa-structure-auditor-seo' ), self::target_text( $evidence ) );
		if ( '' !== (string) ( $evidence['basis'] ?? '' ) ) {
			$lines[] = (string) $evidence['basis'];
		}
		return implode( "\n", $lines );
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
}
