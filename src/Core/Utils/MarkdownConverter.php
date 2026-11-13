<?php
/**
 * BaloaStructureAuditorSEO\Core\Utils\MarkdownConverter
 *
 * Lightweight, high-performance HTML to Markdown converter tailored for LLM/RAG context windows.
 *
 * @package SEO_Structure_Inspector
 * @since   2.6.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MarkdownConverter {

	/**
	 * Convert HTML into clean, semantic Markdown.
	 */
	public static function convert( string $html ): string {
		$clean = self::clean_html( $html );
		if ( empty( trim( $clean ) ) ) {
			return '';
		}

		$dom = DOMUtils::load_dom( $clean );
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return '';
		}

		$output = self::process_children( $body );
		return self::normalize_markdown( $output );
	}

	/**
	 * Strips non-content and layout boilerplate tags.
	 */
	private static function clean_html( string $html ): string {
		$patterns = [
			'/<(script|style|svg|noscript|iframe|nav|footer|header|form)\b[^>]*>(.*?)<\/\1>/is',
			'/<!--(.*?)-->/s',
		];
		return (string) preg_replace( $patterns, '', $html );
	}

	/**
	 * Recursively process child nodes of a DOM element.
	 */
	public static function process_children( \DOMNode $node ): string {
		$text = '';
		foreach ( $node->childNodes as $child ) {
			$text .= self::convert_node( $child );
		}
		return $text;
	}

	/**
	 * Dispatches DOM node conversion by tag type.
	 */
	private static function convert_node( \DOMNode $node ): string {
		if ( $node->nodeType === XML_TEXT_NODE ) {
			return self::clean_text( $node->textContent );
		}
		if ( ! ( $node instanceof \DOMElement ) ) {
			return '';
		}

		$tag = strtolower( $node->nodeName );
		return match ( $tag ) {
			'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => self::convert_heading( $node, (int) $tag[1] ),
			'p'          => "\n\n" . trim( self::process_children( $node ) ) . "\n\n",
			'ul'         => "\n" . self::convert_list( $node, false ) . "\n",
			'ol'         => "\n" . self::convert_list( $node, true ) . "\n",
			'blockquote' => "\n\n> " . trim( self::process_children( $node ) ) . "\n\n",
			'pre', 'code'=> self::convert_code( $node ),
			'table'      => "\n\n" . self::convert_table( $node ) . "\n\n",
			'a'          => self::convert_link( $node ),
			'strong', 'b'=> '**' . trim( self::process_children( $node ) ) . '**',
			'em', 'i'    => '*' . trim( self::process_children( $node ) ) . '*',
			'hr'         => "\n\n---\n\n",
			'br'         => "  \n",
			default      => self::process_children( $node ),
		};
	}

	/**
	 * Converts heading elements.
	 */
	private static function convert_heading( \DOMElement $el, int $level ): string {
		$prefix = str_repeat( '#', $level );
		$content = trim( self::process_children( $el ) );
		return sprintf( "\n\n%s %s\n\n", $prefix, $content );
	}

	/**
	 * Converts list elements (ul/ol).
	 */
	private static function convert_list( \DOMElement $el, bool $ordered ): string {
		$items = [];
		$index = 1;
		foreach ( $el->childNodes as $child ) {
			if ( $child instanceof \DOMElement && strtolower( $child->nodeName ) === 'li' ) {
				$prefix  = $ordered ? "{$index}. " : '- ';
				$items[] = $prefix . trim( self::process_children( $child ) );
				$index++;
			}
		}
		return implode( "\n", $items );
	}

	/**
	 * Converts pre/code elements.
	 */
	private static function convert_code( \DOMElement $el ): string {
		$code = $el->textContent;
		if ( strtolower( $el->nodeName ) === 'pre' ) {
			return "\n\n```\n" . trim( $code ) . "\n```\n\n";
		}
		return '`' . trim( $code ) . '`';
	}

	/**
	 * Converts anchor elements.
	 */
	private static function convert_link( \DOMElement $el ): string {
		$href  = trim( $el->getAttribute( 'href' ) );
		$label = trim( self::process_children( $el ) );
		if ( empty( $href ) || empty( $label ) ) {
			return $label;
		}
		return sprintf( '[%s](%s)', $label, esc_url( $href ) );
	}

	/**
	 * Converts table elements to GFM table syntax.
	 */
	private static function convert_table( \DOMElement $table ): string {
		$rows = [];
		$header_done = false;
		foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
			$cells = self::extract_cells( $tr );
			if ( empty( $cells ) ) {
				continue;
			}
			$rows[] = '| ' . implode( ' | ', $cells ) . ' |';
			if ( ! $header_done ) {
				$dividers = array_fill( 0, count( $cells ), '---' );
				$rows[] = '| ' . implode( ' | ', $dividers ) . ' |';
				$header_done = true;
			}
		}
		return implode( "\n", $rows );
	}

	/**
	 * Extracts cell contents from a table row.
	 *
	 * @return array<int, string>
	 */
	private static function extract_cells( \DOMElement $tr ): array {
		$cells = [];
		foreach ( $tr->childNodes as $cell ) {
			if ( $cell instanceof \DOMElement && in_array( strtolower( $cell->nodeName ), [ 'th', 'td' ], true ) ) {
				$cells[] = str_replace( '|', '\|', trim( self::process_children( $cell ) ) );
			}
		}
		return $cells;
	}

	/**
	 * Normalizes spacing and removes excessive empty lines.
	 */
	private static function normalize_markdown( string $text ): string {
		$clean_lines = preg_replace( '/^[ \t]+$/m', '', $text );
		$normalized  = preg_replace( "/\n{3,}/", "\n\n", (string) $clean_lines );
		return trim( (string) $normalized ) . "\n";
	}

	/**
	 * Cleans text content while preserving single spaces.
	 */
	private static function clean_text( string $text ): string {
		return preg_replace( '/\s+/', ' ', $text ) ?? '';
	}

	/**
	 * Estimates token count for context window calculation.
	 */
	public static function estimate_tokens( string $markdown ): int {
		$words = str_word_count( strip_tags( $markdown ) );
		return (int) ceil( $words * 1.33 );
	}
}
