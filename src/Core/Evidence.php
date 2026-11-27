<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\Evidence
 *
 * Contrato de lo que una prueba encontró en la página: se guarda en el campo 'evidence' del check
 * en el momento de evaluar, cuando el elemento real todavía existe.
 * Solo describe datos: decidir qué falló es de la prueba y presentarlo, del SnippetExtractor.
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Core\Utils\DOMUtils;

if ( ! defined( 'ABSPATH' ) ) exit;

final class Evidence {

	public const ROWS    = 'rows';
	public const TAG     = 'tag';
	public const COMPARE = 'compare';
	public const JSON    = 'json';
	public const MISSING = 'missing';
	public const METRIC  = 'metric';

	/** Por encima de este tamaño, un elemento se guarda como etiqueta de apertura y comienzo de su texto. */
	private const MAX_MARKUP = 600;

	private const MAX_ATTRIBUTE = 120;

	private const MAX_INNER_TEXT = 200;

	/** Tope por prueba: el informe se guarda en la base de datos y una página puede tener miles de elementos. */
	private const MAX_ROWS = 200;

	private const MAX_JSON = 20000;

	/**
	 * Lista de elementos o fragmentos que fallan. 'total' es siempre el número real, aunque se guarden menos.
	 *
	 * @param array<int, array<string, mixed>> $rows Filas de node_row() o text_row().
	 */
	public static function rows( array $rows, string $note = '' ): array {
		return [ 'type' => self::ROWS, 'total' => count( $rows ), 'rows' => array_slice( array_values( $rows ), 0, self::MAX_ROWS ), 'note' => $note ];
	}

	public static function node_row( \DOMElement $node, string $note = '' ): array {
		return [ 'html' => self::markup( $node ), 'note' => $note ];
	}

	public static function text_row( string $text, string $note = '' ): array {
		return [ 'text' => $text, 'note' => $note ];
	}

	/**
	 * Una sola etiqueta tal como está en la página.
	 *
	 * @param \DOMElement|string $element   El elemento, o su HTML si la prueba solo conserva el valor.
	 * @param string             $mark      Trozo del contenido que se resalta, por ejemplo lo que pasa del límite.
	 * @param string             $suggested Valor correcto calculado para esta página; sustituye al ejemplo genérico.
	 */
	public static function tag( \DOMElement|string $element, string $note = '', string $mark = '', string $suggested = '' ): array {
		$html = $element instanceof \DOMElement ? self::markup( $element ) : $element;
		return [ 'type' => self::TAG, 'html' => $html, 'note' => $note, 'mark' => $mark, 'suggested' => $suggested ];
	}

	/**
	 * Valores enfrentados y de dónde sale cada uno.
	 *
	 * @param array<int, array{source: string, value: string}> $values
	 */
	public static function compare( array $values, string $note = '' ): array {
		return [ 'type' => self::COMPARE, 'values' => array_values( $values ), 'note' => $note ];
	}

	public static function json( string $json, string $note = '' ): array {
		return [ 'type' => self::JSON, 'json' => mb_substr( $json, 0, self::MAX_JSON ), 'note' => $note ];
	}

	/** Lo que la prueba buscó y no existe en la página. */
	public static function missing( string $what ): array {
		return [ 'type' => self::MISSING, 'what' => $what ];
	}

	/**
	 * Número medido frente a su umbral.
	 *
	 * @param float|null $min   Mínimo aceptable, o null si no lo hay.
	 * @param float|null $max   Máximo aceptable, o null si no lo hay.
	 * @param string     $unit  Se escribe pegado al número: "%" o " palabras".
	 * @param string     $basis De qué sale el cálculo: "16 de 100 oraciones".
	 */
	public static function metric( float $value, ?float $min, ?float $max, string $unit = '', string $basis = '' ): array {
		return [ 'type' => self::METRIC, 'value' => $value, 'min' => $min, 'max' => $max, 'unit' => $unit, 'basis' => $basis ];
	}

	/**
	 * Evidencia de una prueba en un informe guardado. Mira primero su módulo y luego el resto:
	 * algunos módulos se fusionan al presentarse (geo en llms). 'autofix' indica si esa prueba tiene Auto-Fix.
	 */
	public static function find( array $report, string $module, string $check_id ): array {
		foreach ( array_merge( [ $report[ $module ] ?? [] ], $report ) as $data ) {
			foreach ( is_array( $data ) ? (array) ( $data['checks'] ?? [] ) : [] as $check ) {
				if ( is_array( $check ) && ( $check['id'] ?? '' ) === $check_id && is_array( $check['evidence'] ?? null ) ) {
					return $check['evidence'] + [ 'autofix' => ! empty( $check['supports_autofix'] ) ];
				}
			}
		}
		return [];
	}

	/**
	 * Quita la evidencia de un informe o de un módulo antes de enviarlo fuera del servidor:
	 * el navegador guarda el informe en localStorage y la tarjeta de solución ya se pide aparte.
	 */
	public static function strip( array $data ): array {
		$data = self::strip_checks( $data );
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) && isset( $value['checks'] ) ) {
				$data[ $key ] = self::strip_checks( $value );
			}
		}
		return $data;
	}

	private static function strip_checks( array $module ): array {
		foreach ( (array) ( $module['checks'] ?? [] ) as $index => $check ) {
			if ( is_array( $check ) ) {
				unset( $module['checks'][ $index ]['evidence'] );
			}
		}
		return $module;
	}

	/**
	 * HTML real del elemento. Si es muy grande, conserva la etiqueta y el inicio de su texto, nunca un corte
	 * a mitad de código: lo capturado se guarda con el resultado del análisis.
	 */
	private static function markup( \DOMElement $node ): string {
		$full = $node->cloneNode( true );
		self::shorten_attributes( $full );
		$html = trim( (string) $node->ownerDocument->saveHTML( $full ) );
		if ( mb_strlen( $html ) <= self::MAX_MARKUP ) {
			return $html;
		}

		$copy = $node->cloneNode( false );
		self::shorten_attributes( $copy );
		$text = DOMUtils::get_clean_text( $node );
		if ( '' !== $text ) {
			$short = mb_strlen( $text ) > self::MAX_INNER_TEXT ? mb_substr( $text, 0, self::MAX_INNER_TEXT ) . '…' : $text;
			$copy->appendChild( $node->ownerDocument->createTextNode( $short ) );
		}
		return trim( (string) $node->ownerDocument->saveHTML( $copy ) );
	}

	/** Valores enormes como srcset o imágenes data: que no aportan nada para localizar el elemento. */
	private static function shorten_attributes( \DOMElement $node ): void {
		foreach ( iterator_to_array( $node->attributes ) as $attribute ) {
			if ( mb_strlen( $attribute->value ) > self::MAX_ATTRIBUTE ) {
				$node->setAttribute( $attribute->name, mb_substr( $attribute->value, 0, self::MAX_ATTRIBUTE ) . '…' );
			}
		}
	}
}
