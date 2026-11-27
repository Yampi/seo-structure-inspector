<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\GEOAnalyzer
 *
 * Local SEO and Geolocation Analyzer - Basic check.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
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

class GEOAnalyzer extends BaseAnalyzer {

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

		$is_local = self::has_local_intent( $dom, $html );
		$details['is_local_intent'] = $is_local;

		$entities = self::extract_business_entities( $dom );
		self::check_geographic_meta( $xpath, $is_local, $entities, $checks, $details );
		self::check_nap_consistency( $dom, $entities, $is_local, $checks, $details );
		self::check_tel_links( $dom, $entities, $checks, $details );

		return ScoringEngine::build_result( $checks, $details );
	}

	/**
	 * Valida un geo.region con formato ISO 3166-1 alfa-2 u opcionalmente ISO 3166-2 ("VE", "VE-A", "ES-M").
	 * Lo comparten el analizador y el AutoFix que guarda el valor.
	 *
	 * @return string|null El código normalizado en mayúsculas, o null si el formato no es válido.
	 */
	public static function normalize_geo_region( string $value ): ?string {
		$code = strtoupper( trim( $value ) );
		return 1 === preg_match( '/^[A-Z]{2}(-[A-Z0-9]{1,3})?$/', $code ) ? $code : null;
	}

	/**
	 * Nodo JSON-LD que describe un negocio: LocalBusiness/subtipos, u Organization con teléfono.
	 */
	public static function is_business_node( array $entry ): bool {
		$types = array_values( array_filter( (array) ( $entry['@type'] ?? [] ), 'is_string' ) );
		if ( ! self::is_business_type( $types ) ) {
			return false;
		}
		$tel = is_string( $entry['telephone'] ?? null ) ? trim( $entry['telephone'] ) : '';
		// Una Organization sin teléfono suele ser el editor del sitio, no la ficha del negocio.
		return '' !== $tel || self::is_local_type( $types );
	}

	private static function has_local_intent( \DOMDocument $dom, string $html ): bool {
		$options = get_option( 'baloa_structure_auditor_seo_options', [] );
		if ( ! empty( $options['enable_local_seo'] ) ) {
			return true;
		}
		if ( stripos( $html, 'LocalBusiness' ) !== false || stripos( $html, 'geo.position' ) !== false ) {
			return true;
		}
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return false;
		}
		$text = mb_strtolower( \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::visible_text( $dom ) );
		// Exclude legal/privacy/cookies pages where address/phone appear solely for regulatory compliance.
		$title_node = $dom->getElementsByTagName( 'title' )->item( 0 );
		$h1_node    = $dom->getElementsByTagName( 'h1' )->item( 0 );
		$heading_ctx = mb_strtolower( ( $title_node ? $title_node->textContent : '' ) . ' ' . ( $h1_node ? $h1_node->textContent : '' ) );
		if ( preg_match( '/\b(aviso legal|política de privacidad|politica de privacidad|política de cookies|politica de cookies|términos y condiciones|terminos y condiciones|privacy policy|cookie policy|terms of service|legal notice)\b/u', $heading_ctx ) ) {
			return false;
		}
		$local_terms = [ 'teléfono', 'telefono', 'calle', 'avenida', 'código postal', 'codigo postal', 'dirección', 'direccion', 'nuestras oficinas', 'nuestra tienda', 'phone', 'street address', 'zip code', 'our office', 'our store' ];
		$matches = 0;
		foreach ( $local_terms as $term ) {
			if ( str_contains( $text, $term ) ) {
				$matches++;
			}
		}
		return $matches >= 2;
	}

	private static function check_geographic_meta( \DOMXPath $xpath, bool $is_local, array $entities, array &$checks, array &$details ): void {
		$geo_pos = self::get_meta_content( $xpath, 'geo.position' );
		$geo_reg = self::get_meta_content( $xpath, 'geo.region' );
		$icbm    = self::get_meta_content( $xpath, 'ICBM' );

		$details['geo_position'] = $geo_pos;
		$details['geo_region']   = $geo_reg;
		$details['icbm']         = $icbm;

		if ( $geo_pos && preg_match( '/^-?\d+(\.\d+)?;\s*-?\d+(\.\d+)?$/', $geo_pos ) ) {
			$checks[] = [ 'id' => 'geo_meta_position', 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'geo.position tag found and valid: %s', 'baloa-structure-auditor-seo' ), $geo_pos ) ];
		} elseif ( null !== $geo_pos && '' !== $geo_pos ) {
			$checks[] = self::geo_position_format_check( $geo_pos, $is_local ? 'warning' : 'info' );
		} else {
			$sev = $is_local ? 'warning' : 'info';
			$checks[] = [
				'id'             => 'geo_meta_position',
				'severity'       => $sev,
				'category'       => 'geo',
				'evidence' => Evidence::missing( __( '<meta name="geo.position">', 'baloa-structure-auditor-seo' ) ),
				'message'        => $is_local ? __( 'The geo.position meta tag is missing or invalid', 'baloa-structure-auditor-seo' ) : __( 'geo.position meta tag missing (optional for global content)', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Add <meta name="geo.position" content="latitude;longitude"> for explicit geographic indexing in maps and search engines.', 'baloa-structure-auditor-seo' )
			];
		}

		if ( $geo_reg ) {
			$checks[] = self::geo_region_check( $geo_reg, $entities );
		} else {
			$sev       = $is_local ? 'warning' : 'info';
			$countries = array_values( array_unique( array_filter( array_column( $entities, 'country' ) ) ) );
			$checks[]  = [
				'id'             => 'geo_meta_region',
				'severity'       => $sev,
				'category'       => 'geo',
				'evidence' => Evidence::missing( __( '<meta name="geo.region">', 'baloa-structure-auditor-seo' ) ),
				'message'        => $is_local ? __( 'The geo.region meta tag is missing', 'baloa-structure-auditor-seo' ) : __( 'geo.region meta tag missing (optional for global content)', 'baloa-structure-auditor-seo' ),
				'recommendation' => [] !== $countries
					? sprintf( __( 'Add <meta name="geo.region" content="%1$s">, the country the business Schema declares in addressCountry (or %2$s-subdivision if you know the region\'s ISO 3166-2 code).', 'baloa-structure-auditor-seo' ), $countries[0], $countries[0] )
					: __( 'Add <meta name="geo.region" content="country code"> with the ISO 3166 code of the business\'s country and, if you want, its subdivision (e.g. MX, or ES-M for Madrid).', 'baloa-structure-auditor-seo' ),
			];
		}
	}

	/**
	 * geo.position presente pero con mal formato (ej. "10.4897, -66.8668" con coma): dice el valor
	 * detectado, el formato correcto y, si hay dos números, el valor corregido.
	 */
	private static function geo_position_format_check( string $geo_pos, string $severity ): array {
		preg_match_all( '/-?\d+(?:\.\d+)?/', $geo_pos, $m );
		$suggested = 2 === count( $m[0] ) ? $m[0][0] . ';' . $m[0][1] : '';
		return [
			'id'             => 'geo_meta_position',
			'severity'       => $severity,
			'category'       => 'geo',
			'message'        => sprintf( __( 'The geo.position tag has an incorrect format: "%s". The format is latitude;longitude, separated by a semicolon.', 'baloa-structure-auditor-seo' ), $geo_pos ) . ( '' !== $suggested ? sprintf( __( ' Suggested corrected value: "%s".', 'baloa-structure-auditor-seo' ), $suggested ) : '' ),
			'recommendation' => '' !== $suggested
				? sprintf( __( 'Use <meta name="geo.position" content="%s">.', 'baloa-structure-auditor-seo' ), $suggested )
				: __( 'Use <meta name="geo.position" content="latitude;longitude"> with decimal numbers using a point (e.g. "10.4897;-66.8668").', 'baloa-structure-auditor-seo' ),
			'context'        => [ 'value' => $geo_pos, 'suggested' => $suggested ],
			'evidence'       => Evidence::tag( '<meta name="geo.position" content="' . $geo_pos . '">', __( 'incorrect format', 'baloa-structure-auditor-seo' ), '', '' !== $suggested ? '<meta name="geo.position" content="' . $suggested . '">' : '' ),
		];
	}

	/**
	 * geo.region con formato ISO válido y, si el Schema del negocio declara addressCountry, del mismo país.
	 */
	private static function geo_region_check( string $geo_reg, array $entities ): array {
		$countries = array_values( array_unique( array_filter( array_column( $entities, 'country' ) ) ) );
		$code      = self::normalize_geo_region( $geo_reg );
		$suggested = $countries[0] ?? '';

		if ( null !== $code && ( [] === $countries || in_array( substr( $code, 0, 2 ), $countries, true ) ) ) {
			return [ 'id' => 'geo_meta_region', 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'geo.region tag found and valid: %s', 'baloa-structure-auditor-seo' ), $code ) ];
		}

		if ( null === $code ) {
			$why = sprintf( __( 'The value "%s" does not follow the ISO 3166 format: a 2-letter country code and, optionally, a hyphen and subdivision (e.g. "VE", "VE-A", "ES-M").', 'baloa-structure-auditor-seo' ), $geo_reg );
		} else {
			$why = sprintf( __( 'The value "%1$s" indicates the country %2$s, but the business Schema declares addressCountry %3$s.', 'baloa-structure-auditor-seo' ), $geo_reg, substr( $code, 0, 2 ), implode( '/', $countries ) );
		}
		$fix = '' !== $suggested
			? sprintf( __( 'Use <meta name="geo.region" content="%1$s"> (or %2$s-subdivision if you know the region\'s ISO 3166-2 code).', 'baloa-structure-auditor-seo' ), $suggested, $suggested )
			: __( 'Use the ISO 3166 code of the country where the business is located (e.g. "VE" for Venezuela, "MX-CMX" for Mexico City).', 'baloa-structure-auditor-seo' );

		return [
			'id'             => 'geo_meta_region',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => sprintf( __( 'Incorrect geo.region: %s', 'baloa-structure-auditor-seo' ), $why ) . ( '' !== $suggested ? sprintf( __( ' Suggested value: "%s".', 'baloa-structure-auditor-seo' ), $suggested ) : '' ),
			'recommendation' => $fix,
			'context'        => [ 'value' => $geo_reg, 'countries' => $countries, 'suggested' => $suggested ],
			'evidence'       => Evidence::tag( '<meta name="geo.region" content="' . $geo_reg . '">', __( 'incorrect value', 'baloa-structure-auditor-seo' ), '', '' !== $suggested ? '<meta name="geo.region" content="' . $suggested . '">' : '' ),
		];
	}

	/**
	 * Enlaces tel: con longitud E.164 válida (7-15 dígitos) y que coinciden con algún teléfono del Schema.
	 */
	private static function check_tel_links( \DOMDocument $dom, array $entities, array &$checks, array &$details ): void {
		$hrefs = [];
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( str_starts_with( strtolower( $href ), 'tel:' ) ) {
				$hrefs[ $href ] = Evidence::node_row( $a );
			}
		}
		if ( [] === $hrefs ) {
			return;
		}

		$schema_phones = array_values( array_filter( array_column( $entities, 'telephone' ) ) );
		$issues        = [];
		$valid         = [];
		$rows          = [];
		foreach ( array_keys( $hrefs ) as $href ) {
			$number = rawurldecode( substr( $href, 4 ) );
			$len    = strlen( self::phone_digits( $number ) );
			if ( $len < 7 || $len > 15 ) {
				$issues[] = sprintf( __( '%1$s (%2$s digits; a valid phone number has between 7 and 15)', 'baloa-structure-auditor-seo' ), $href, $len );
				/* translators: %d: número de dígitos */
				$rows[] = array_merge( $hrefs[ $href ], [ 'note' => sprintf( __( '%d digits', 'baloa-structure-auditor-seo' ), $len ) ] );
			} else {
				$valid[] = $number;
			}
		}
		// Un negocio puede tener varias líneas: solo es incoherente si ningún enlace válido marca el teléfono del Schema.
		if ( [] !== $schema_phones && [] !== $valid && [] === array_filter( $valid, static fn( $n ) => self::phone_in_list( $n, $schema_phones ) ) ) {
			$issues[] = __( 'no tel: link dials the Schema phone number (', 'baloa-structure-auditor-seo' ) . implode( ', ', array_unique( $schema_phones ) ) . ')';
			$rows   = array_merge( $rows, array_map( static fn( array $row ): array => array_merge( $row, [ 'note' => __( 'does not match the Schema', 'baloa-structure-auditor-seo' ) ] ), array_values( $hrefs ) ) );
		}
		$details['tel_links'] = [ 'hrefs' => array_keys( $hrefs ), 'issues' => $issues ];

		if ( [] === $issues ) {
			$checks[] = [ 'id' => 'geo_tel_links', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'The phone links (tel:) have a valid number consistent with the Schema.', 'baloa-structure-auditor-seo' ) ];
			return;
		}
		$checks[] = [
			'id'             => 'geo_tel_links',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => __( 'Phone links with an incorrect number: ', 'baloa-structure-auditor-seo' ) . implode( '; ', $issues ),
			'recommendation' => __( 'Fix the href of those links so they dial the business\'s real number (international format, e.g. tel:+582127405210) and match the number the Schema declares.', 'baloa-structure-auditor-seo' ),
			'context'        => [ 'items' => $issues ],
			'evidence'       => Evidence::rows( $rows ),
		];
	}

	private static function check_nap_consistency( \DOMDocument $dom, array $entities, bool $is_local, array &$checks, array &$details ): void {
		$nap      = $entities[0] ?? [ 'found' => false, 'name' => '', 'telephone' => '', 'address' => '' ];
		$details['schema_nap']        = $nap;
		$details['business_entities'] = $entities;

		if ( [] === $entities ) {
			$sev = $is_local ? 'warning' : 'info';
			$checks[] = [
				'id'             => 'geo_local_schema',
				'severity'       => $sev,
				'category'       => 'geo',
				'evidence' => Evidence::missing( __( 'LocalBusiness Schema with name, address and phone', 'baloa-structure-auditor-seo' ) ),
				'message'        => $is_local ? __( 'LocalBusiness Schema markup or NAP data is missing', 'baloa-structure-auditor-seo' ) : __( 'LocalBusiness Schema markup missing (optional for non-local sites)', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Implement LocalBusiness JSON-LD with Name, Address and Telephone to boost local ranking and NAP consistency.', 'baloa-structure-auditor-seo' )
			];
			return;
		}

		$checks[] = [ 'id' => 'geo_local_schema', 'severity' => 'pass', 'category' => 'geo', 'message' => sprintf( __( 'LocalBusiness Schema markup found: %s', 'baloa-structure-auditor-seo' ), $nap['name'] ) ];

		$visible   = self::visible_text( $dom );
		$phones    = self::visible_phones( $dom, $visible );
		$conflicts = self::find_entity_conflicts( $entities );
		$missing   = [];
		foreach ( $entities as $e ) {
			if ( '' !== $e['name'] && ! self::name_in_text( $e['name'], $visible ) ) {
				$missing[] = sprintf( __( 'name "%1$s" (%2$s)', 'baloa-structure-auditor-seo' ), $e['name'], $e['source'] );
			}
			if ( '' !== $e['telephone'] && ! self::phone_in_list( $e['telephone'], $phones ) ) {
				$missing[] = sprintf( __( 'phone %1$s (%2$s)', 'baloa-structure-auditor-seo' ), $e['telephone'], $e['source'] );
			}
		}
		$details['nap_consistency'] = [ 'conflicts' => $conflicts, 'not_visible' => $missing ];

		$variants = [] === $conflicts ? self::name_variants( $entities ) : [];
		$details['nap_consistency']['name_variants'] = $variants;

		if ( [] === $conflicts && [] === $missing && [] !== $variants ) {
			$checks[] = [
				'id'             => 'geo_nap_consistency',
				'severity'       => 'warning',
				'category'       => 'geo',
				'message'        => __( 'The business name is not identical across all sources: ', 'baloa-structure-auditor-seo' ) . implode( '; ', array_map( static fn( $e ) => "{$e['source']}: \"{$e['name']}\"", $variants ) ) . __( '. Google asks for the same name everywhere.', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Use exactly the same business name in every source (each plugin\'s JSON-LD, widget microdata and the Google Business Profile listing).', 'baloa-structure-auditor-seo' ),
				'context'        => [ 'entities' => $entities, 'name_variants' => $variants, 'items' => $variants ],
				'evidence'       => Evidence::compare( self::nap_values( $entities ), __( 'The name is not identical', 'baloa-structure-auditor-seo' ) ),
			];
			return;
		}

		if ( [] === $conflicts && [] === $missing ) {
			$checks[] = [ 'id' => 'geo_nap_consistency', 'severity' => 'pass', 'category' => 'geo', 'message' => __( 'NAP data (Name, Phone) consistent between the Schema and the site\'s visible body.', 'baloa-structure-auditor-seo' ) ];
			return;
		}

		$list = implode( '; ', array_map( static fn( $e ) => "{$e['source']}: \"{$e['name']}\" / " . ( '' !== $e['telephone'] ? $e['telephone'] : __( 'no phone', 'baloa-structure-auditor-seo' ) ), $entities ) );
		if ( [] !== $conflicts ) {
			$checks[] = [
				'id'             => 'geo_nap_consistency',
				'severity'       => 'error',
				'category'       => 'geo',
				'message'        => sprintf( __( 'There are %d different versions of the business data in the markup: %s', 'baloa-structure-auditor-seo' ), count( $entities ), $list ),
				'recommendation' => __( 'Unify the name and phone in every source (each plugin\'s JSON-LD and widget microdata) and, if they describe the same business, link them with the same @id or remove the extra ones.', 'baloa-structure-auditor-seo' ),
				'context'        => [ 'entities' => $entities, 'conflicts' => $conflicts, 'not_visible' => $missing, 'items' => $entities ],
				'evidence'       => Evidence::compare( self::nap_values( $entities ), implode( '; ', $conflicts ) ),
			];
			return;
		}
		$checks[] = [
			'id'             => 'geo_nap_consistency',
			'severity'       => 'error',
			'category'       => 'geo',
			'message'        => __( 'Schema data that does not appear in the visible text: ', 'baloa-structure-auditor-seo' ) . implode( ', ', $missing ),
			'recommendation' => __( 'Show on the page the same business name and phone the Schema declares, or fix the Schema to match what is published.', 'baloa-structure-auditor-seo' ),
			'context'        => [ 'entities' => $entities, 'not_visible' => $missing, 'items' => $entities ],
			'evidence'       => Evidence::compare( self::nap_values( $entities ), implode( ', ', $missing ) ),
		];
	}

	/**
	 * Entidades de negocio (LocalBusiness/Organization y subtipos) en JSON-LD y microdata.
	 *
	 * @return array<int, array{found:bool,name:string,telephone:string,address:string,source:string,type:string,country:string}>
	 */
	private static function extract_business_entities( \DOMDocument $dom ): array {
		$out = [];
		foreach ( \BaloaStructureAuditorSEO\Services\JsonLdExtractor::extract_from_dom( $dom ) as $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}
			$entries = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : ( array_is_list( $data ) ? $data : [ $data ] );
			foreach ( $entries as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				if ( ! self::is_business_node( $entry ) ) {
					continue;
				}
				$types  = array_values( array_filter( (array) ( $entry['@type'] ?? [] ), 'is_string' ) );
				$name   = is_string( $entry['name'] ?? null ) ? trim( $entry['name'] ) : '';
				$tel    = is_string( $entry['telephone'] ?? null ) ? trim( $entry['telephone'] ) : '';
				$addr   = $entry['address'] ?? null;
				$street = is_array( $addr ) ? (string) ( $addr['streetAddress'] ?? '' ) : ( is_string( $addr ) ? $addr : '' );
				$out[]  = [ 'found' => true, 'name' => $name, 'telephone' => $tel, 'address' => $street, 'source' => 'JSON-LD ' . implode( '/', $types ), 'type' => (string) ( $types[0] ?? '' ), 'country' => self::address_country( $addr ) ];
			}
		}
		$xpath = new \DOMXPath( $dom );
		foreach ( $xpath->query( '//*[@itemscope and @itemtype]' ) ?: [] as $scope ) {
			$type = (string) preg_replace( '#^https?://schema\.org/#i', '', trim( $scope->getAttribute( 'itemtype' ) ) );
			if ( ! self::is_business_type( [ $type ] ) ) {
				continue;
			}
			$name = self::microdata_prop( $xpath, $scope, 'name' );
			$tel  = self::microdata_prop( $xpath, $scope, 'telephone' );
			if ( '' === $name && '' === $tel ) {
				continue;
			}
			$out[] = [ 'found' => true, 'name' => $name, 'telephone' => $tel, 'address' => '', 'source' => "Microdata {$type}", 'type' => $type, 'country' => '' ];
		}
		// La misma entidad impresa dos veces (mismo origen, nombre y teléfono) es una sola versión.
		$unique = [];
		foreach ( $out as $e ) {
			$unique[ $e['source'] . '|' . $e['name'] . '|' . $e['telephone'] ] ??= $e;
		}
		return array_values( $unique );
	}

	/** Código ISO alfa-2 de address.addressCountry (texto o Country{name}); vacío si no es un código. */
	private static function address_country( mixed $addr ): string {
		$country = is_array( $addr ) ? ( $addr['addressCountry'] ?? '' ) : '';
		if ( is_array( $country ) ) {
			$country = $country['name'] ?? '';
		}
		$country = is_string( $country ) ? strtoupper( trim( $country ) ) : '';
		return 1 === preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
	}

	/** Propiedad microdata propia del ámbito (no de un itemscope anidado). */
	private static function microdata_prop( \DOMXPath $xpath, \DOMElement $scope, string $prop ): string {
		foreach ( $xpath->query( './/*[@itemprop="' . $prop . '"]', $scope ) ?: [] as $node ) {
			$owner = $node->parentNode;
			while ( $owner instanceof \DOMElement && $owner !== $scope && ! $owner->hasAttribute( 'itemscope' ) ) {
				$owner = $owner->parentNode;
			}
			if ( $owner !== $scope ) {
				continue;
			}
			$val = $node->hasAttribute( 'content' ) ? $node->getAttribute( 'content' ) : $node->textContent;
			return trim( (string) preg_replace( '/\s+/u', ' ', $val ) );
		}
		return '';
	}

	private static function is_local_type( array $types ): bool {
		return \BaloaStructureAuditorSEO\Services\JsonLdExtractor::is_local_business( $types );
	}

	private static function is_business_type( array $types ): bool {
		return \BaloaStructureAuditorSEO\Services\JsonLdExtractor::is_organization( $types );
	}

	/**
	 * Pares de entidades cuyo nombre o teléfono no coinciden. Un nombre contenido en otro no es conflicto:
	 * lo avisa name_variants() como aviso aparte.
	 *
	 * @return array<int, string>
	 */
	private static function find_entity_conflicts( array $entities ): array {
		$conflicts = [];
		$n         = count( $entities );
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $j = $i + 1; $j < $n; $j++ ) {
				$a = $entities[ $i ];
				$b = $entities[ $j ];
				if ( '' !== $a['name'] && '' !== $b['name'] && ! self::names_compatible( $a['name'], $b['name'] ) ) {
					$conflicts[] = sprintf( __( 'name "%1$s" / "%2$s"', 'baloa-structure-auditor-seo' ), $a['name'], $b['name'] );
				}
				if ( '' !== $a['telephone'] && '' !== $b['telephone'] && ! self::phones_match( $a['telephone'], $b['telephone'] ) ) {
					$conflicts[] = sprintf( __( 'phone %1$s / %2$s', 'baloa-structure-auditor-seo' ), $a['telephone'], $b['telephone'] );
				}
			}
		}
		return array_values( array_unique( $conflicts ) );
	}

	/**
	 * Entidades con nombre cuando hay más de una forma de escribirlo (una contiene a la otra, ej.
	 * "Rafael Casique" y "Rafael Casique - AseguraPro"). Mayúsculas, tildes y signos no cuentan.
	 *
	 * @return array<int, array> Las entidades con nombre, o [] si todas usan el mismo.
	 */
	private static function name_variants( array $entities ): array {
		$named = array_values( array_filter( $entities, static fn( $e ) => '' !== $e['name'] ) );
		$keys  = [];
		foreach ( $named as $e ) {
			$tokens = self::name_tokens( $e['name'] );
			sort( $tokens );
			$keys[ implode( ' ', $tokens ) ] = true;
		}
		return count( $keys ) > 1 ? $named : [];
	}

	/** Palabras significativas de un nombre, sin tildes ni signos. */
	private static function name_tokens( string $name ): array {
		$plain = strtr( mb_strtolower( $name ), [ 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n' ] );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) ?: [];
		$stop  = [ 'de', 'del', 'la', 'las', 'el', 'los', 'y', 'tu', 'su', 'the', 'and', 'of' ];
		return array_values( array_unique( array_filter( $words, static fn( $w ) => mb_strlen( $w ) > 1 && ! in_array( $w, $stop, true ) ) ) );
	}

	private static function names_compatible( string $a, string $b ): bool {
		$ta = self::name_tokens( $a );
		$tb = self::name_tokens( $b );
		return [] === array_diff( $ta, $tb ) || [] === array_diff( $tb, $ta );
	}

	/** El nombre aparece si todas sus palabras significativas están en el texto visible. */
	private static function name_in_text( string $name, string $visible ): bool {
		$tokens = self::name_tokens( $name );
		$words  = array_flip( self::name_tokens( $visible ) );
		foreach ( $tokens as $t ) {
			if ( ! isset( $words[ $t ] ) ) {
				return false;
			}
		}
		return [] !== $tokens;
	}

	/** Dígitos sin prefijos de marcación (00, + o 0 troncal). */
	private static function phone_digits( string $phone ): string {
		return ltrim( (string) preg_replace( '/\D/', '', $phone ), '0' );
	}

	/**
	 * Mismo número aunque uno lleve prefijo de país: 0212 740 5210 equivale a +58 212 740 5210.
	 */
	private static function phones_match( string $a, string $b ): bool {
		$da = self::phone_digits( $a );
		$db = self::phone_digits( $b );
		if ( strlen( $da ) < 7 || strlen( $db ) < 7 ) {
			return false;
		}
		return str_ends_with( $da, $db ) || str_ends_with( $db, $da );
	}

	private static function phone_in_list( string $phone, array $candidates ): bool {
		foreach ( $candidates as $c ) {
			if ( self::phones_match( $phone, $c ) ) {
				return true;
			}
		}
		return false;
	}

	/** Números con aspecto de teléfono en el texto visible y en los enlaces tel:. */
	private static function visible_phones( \DOMDocument $dom, string $visible ): array {
		preg_match_all( '/\+?\d[\d\s().\-]{5,}\d/u', $visible, $m );
		$out = $m[0];
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( str_starts_with( strtolower( $href ), 'tel:' ) ) {
				$out[] = substr( $href, 4 );
			} elseif ( preg_match( '#^https?://(?:wa\.me/|(?:api\.)?whatsapp\.com/send/?\?(?:.*&)?phone=)\+?(\d{7,15})#i', $href, $wa ) ) {
				// Un botón de WhatsApp con el número del negocio cuenta como teléfono visible (decisión 2026-11-05).
				$out[] = '+' . $wa[1];
			}
		}
		return $out;
	}

	/** Cada versión de los datos del negocio con la fuente de donde sale. */
	private static function nap_values( array $entities ): array {
		return array_map( static fn( array $e ): array => [ 'source' => (string) $e['source'], 'value' => $e['name'] . ' / ' . $e['telephone'] ], $entities );
	}

	/** Texto que ve el usuario: el body sin script, style, noscript ni template. */
	private static function visible_text( \DOMDocument $dom ): string {
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return '';
		}
		$copy = $body->cloneNode( true );
		foreach ( [ 'script', 'style', 'noscript', 'template' ] as $tag ) {
			$nodes = [];
			foreach ( $copy->getElementsByTagName( $tag ) as $n ) {
				$nodes[] = $n;
			}
			foreach ( $nodes as $n ) {
				$n->parentNode?->removeChild( $n );
			}
		}
		// Nodos de texto unidos con espacio: textContent pega bloques vecinos («TecniCoelhoEscríbenos»).
		$parts = [];
		foreach ( ( new \DOMXPath( $dom ) )->query( './/text()', $copy ) ?: [] as $node ) {
			$parts[] = $node->nodeValue;
		}
		return (string) preg_replace( '/\s+/u', ' ', ' ' . implode( ' ', $parts ) . ' ' );
	}

	private static function get_meta_content( \DOMXPath $xpath, string $name ): ?string {
		$nodes = $xpath->query( '//meta[@name="' . esc_attr( $name ) . '"]' );
		if ( $nodes instanceof \DOMNodeList && $nodes->length > 0 ) {
			return trim( $nodes->item( 0 )->getAttribute( 'content' ) );
		}
		return null;
	}

	public function id(): string {
		return 'geo';
	}
}
