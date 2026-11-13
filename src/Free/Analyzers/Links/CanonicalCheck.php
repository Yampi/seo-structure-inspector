<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\Links\CanonicalCheck
 *
 * Checks canonical URL presence and correctness.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers\Links;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CanonicalCheck {

	public static function build_check( \DOMXPath $xpath, string $page_url ): array {
		$canonical = trim( $xpath->query( '//link[@rel="canonical"]/@href' )->item(0)?->nodeValue ?? '' );
		if ( ! $canonical ) {
			return [
				'id'             => 'links_canonical',
				'severity'       => 'warning',
				'category'       => 'seo',
				'message'        => 'URL canonica ausente',
				'recommendation' => 'Agrega un canonical para evitar problemas de contenido duplicado. Sin el, Google puede indexar versiones incorrectas de la URL (con/sin trailing slash, con parametros, etc.).',
				'context'        => [ 'value' => $canonical ],
			];
		}
		return self::check_canonical_url( $canonical, $page_url );
	}

	private static function check_canonical_url( string $canonical, string $page_url ): array {
		$self_ref = rtrim( $canonical, '/' ) === rtrim( $page_url, '/' );
		$check = [ 'id' => 'links_canonical', 'category' => 'seo' ];
		if ( $self_ref ) {
			return array_merge( $check, [ 'severity' => 'pass', 'message' => "Canonical correcto y auto-referencial: {$canonical}", 'context' => [ 'value' => $canonical ] ] );
		}
		return array_merge( $check, [ 'severity' => 'warning', 'message' => "Canonical apunta a URL diferente: {$canonical}", 'recommendation' => 'El canonical apunta a una URL diferente a la pagina analizada. Verifica si es intencional. Si no lo es, corrígelo para apuntar a la URL actual.', 'context' => [ 'canonical' => $canonical, 'page' => $page_url ] ] );
	}
}
