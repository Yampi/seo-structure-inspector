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
		$local_terms = [ 'teléfono', 'telefono', 'calle', 'avenida', 'código postal', 'codigo postal', 'dirección', 'direccion', 'nuestras oficinas', 'nuestra tienda' ];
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
			$checks[] = [ 'id' => 'geo_meta_position', 'severity' => 'pass', 'category' => 'geo', 'message' => "Etiqueta geo.position detectada y valida: {$geo_pos}" ];
		} elseif ( null !== $geo_pos && '' !== $geo_pos ) {
			$checks[] = self::geo_position_format_check( $geo_pos, $is_local ? 'warning' : 'info' );
		} else {
			$sev = $is_local ? 'warning' : 'info';
			$checks[] = [
				'id'             => 'geo_meta_position',
				'severity'       => $sev,
				'category'       => 'geo',
				'message'        => $is_local ? 'Falta o es invalida la etiqueta meta geo.position' : 'Etiqueta meta geo.position ausente (opcional para contenido global)',
				'recommendation' => 'Agrega <meta name="geo.position" content="latitud;longitud"> para indexacion geografica explicita en mapas y buscadores.'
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
				'message'        => $is_local ? 'Falta la etiqueta meta geo.region' : 'Etiqueta meta geo.region ausente (opcional para contenido global)',
				'recommendation' => [] !== $countries
					? "Agrega <meta name=\"geo.region\" content=\"{$countries[0]}\"> , el país que declara el Schema del negocio en addressCountry (o {$countries[0]}-subdivisión si conoces el código ISO 3166-2 de la región)."
					: 'Agrega <meta name="geo.region" content="código del país"> con el código ISO 3166 del país del negocio y, si quieres, su subdivisión (p. ej. MX, o ES-M para Madrid).',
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
			'message'        => "La etiqueta geo.position tiene un formato incorrecto: \"{$geo_pos}\". El formato es latitud;longitud, separados por punto y coma." . ( '' !== $suggested ? " Valor corregido sugerido: \"{$suggested}\"." : '' ),
			'recommendation' => '' !== $suggested
				? "Usa <meta name=\"geo.position\" content=\"{$suggested}\">."
				: 'Usa <meta name="geo.position" content="latitud;longitud"> con números decimales con punto (ej. "10.4897;-66.8668").',
			'context'        => [ 'value' => $geo_pos, 'suggested' => $suggested ],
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
			return [ 'id' => 'geo_meta_region', 'severity' => 'pass', 'category' => 'geo', 'message' => "Etiqueta geo.region detectada y válida: {$code}" ];
		}

		if ( null === $code ) {
			$why = "El valor \"{$geo_reg}\" no sigue el formato ISO 3166: código de país de 2 letras y, opcionalmente, guion y subdivisión (ej. \"VE\", \"VE-A\", \"ES-M\").";
		} else {
			$why = sprintf( 'El valor "%1$s" indica el país %2$s, pero el Schema del negocio declara addressCountry %3$s.', $geo_reg, substr( $code, 0, 2 ), implode( '/', $countries ) );
		}
		$fix = '' !== $suggested
			? "Usa <meta name=\"geo.region\" content=\"{$suggested}\"> (o {$suggested}-subdivisión si conoces el código ISO 3166-2 de la región)."
			: 'Usa el código ISO 3166 del país donde está el negocio (ej. "VE" para Venezuela, "MX-CMX" para Ciudad de México).';

		return [
			'id'             => 'geo_meta_region',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => "geo.region incorrecto: {$why}" . ( '' !== $suggested ? " Valor sugerido: \"{$suggested}\"." : '' ),
			'recommendation' => $fix,
			'context'        => [ 'value' => $geo_reg, 'countries' => $countries, 'suggested' => $suggested ],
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
				$hrefs[ $href ] = true;
			}
		}
		if ( [] === $hrefs ) {
			return;
		}

		$schema_phones = array_values( array_filter( array_column( $entities, 'telephone' ) ) );
		$issues        = [];
		$valid         = [];
		foreach ( array_keys( $hrefs ) as $href ) {
			$number = rawurldecode( substr( $href, 4 ) );
			$len    = strlen( self::phone_digits( $number ) );
			if ( $len < 7 || $len > 15 ) {
				$issues[] = "{$href} ({$len} dígitos; un teléfono válido tiene entre 7 y 15)";
			} else {
				$valid[] = $number;
			}
		}
		// Un negocio puede tener varias líneas: solo es incoherente si ningún enlace válido marca el teléfono del Schema.
		if ( [] !== $schema_phones && [] !== $valid && [] === array_filter( $valid, static fn( $n ) => self::phone_in_list( $n, $schema_phones ) ) ) {
			$issues[] = 'ningún enlace tel: marca el teléfono del Schema (' . implode( ', ', array_unique( $schema_phones ) ) . ')';
		}
		$details['tel_links'] = [ 'hrefs' => array_keys( $hrefs ), 'issues' => $issues ];

		if ( [] === $issues ) {
			$checks[] = [ 'id' => 'geo_tel_links', 'severity' => 'pass', 'category' => 'geo', 'message' => 'Los enlaces de teléfono (tel:) tienen un número válido y coherente con el Schema.' ];
			return;
		}
		$checks[] = [
			'id'             => 'geo_tel_links',
			'severity'       => 'warning',
			'category'       => 'geo',
			'message'        => 'Enlaces de teléfono con un número incorrecto: ' . implode( '; ', $issues ),
			'recommendation' => 'Corrige el href de esos enlaces para que marquen el número real del negocio (formato internacional, ej. tel:+582127405210) y que sea el mismo que declara el Schema.',
			'context'        => [ 'items' => $issues ],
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
				'message'        => $is_local ? 'Falta marcado de LocalBusiness Schema o datos NAP' : 'Marcado LocalBusiness Schema ausente (opcional para sitios no locales)',
				'recommendation' => 'Implementa JSON-LD LocalBusiness con Name, Address y Telephone para impulsar el posicionamiento local y consistencia NAP.'
			];
			return;
		}

		$checks[] = [ 'id' => 'geo_local_schema', 'severity' => 'pass', 'category' => 'geo', 'message' => "Marcado LocalBusiness Schema detectado: {$nap['name']}" ];

		$visible   = self::visible_text( $dom );
		$phones    = self::visible_phones( $dom, $visible );
		$conflicts = self::find_entity_conflicts( $entities );
		$missing   = [];
		foreach ( $entities as $e ) {
			if ( '' !== $e['name'] && ! self::name_in_text( $e['name'], $visible ) ) {
				$missing[] = "nombre \"{$e['name']}\" ({$e['source']})";
			}
			if ( '' !== $e['telephone'] && ! self::phone_in_list( $e['telephone'], $phones ) ) {
				$missing[] = "teléfono {$e['telephone']} ({$e['source']})";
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
				'message'        => 'El nombre del negocio no es idéntico en todas las fuentes: ' . implode( '; ', array_map( static fn( $e ) => "{$e['source']}: \"{$e['name']}\"", $variants ) ) . '. Google pide el mismo nombre en todas partes.',
				'recommendation' => 'Usa exactamente el mismo nombre del negocio en todas las fuentes (JSON-LD de cada plugin, microdata de widgets y ficha de Google Business Profile).',
				'context'        => [ 'entities' => $entities, 'name_variants' => $variants, 'items' => $variants ],
			];
			return;
		}

		if ( [] === $conflicts && [] === $missing ) {
			$checks[] = [ 'id' => 'geo_nap_consistency', 'severity' => 'pass', 'category' => 'geo', 'message' => 'Datos NAP (Name, Phone) consistentes entre Schema y el cuerpo visible del sitio.' ];
			return;
		}

		$list = implode( '; ', array_map( static fn( $e ) => "{$e['source']}: \"{$e['name']}\" / " . ( '' !== $e['telephone'] ? $e['telephone'] : 'sin teléfono' ), $entities ) );
		if ( [] !== $conflicts ) {
			$checks[] = [
				'id'             => 'geo_nap_consistency',
				'severity'       => 'error',
				'category'       => 'geo',
				'message'        => sprintf( 'Hay %d versiones distintas de los datos del negocio en el marcado: %s', count( $entities ), $list ),
				'recommendation' => 'Unifica nombre y teléfono en todas las fuentes (JSON-LD de cada plugin y microdata de widgets) y, si describen el mismo negocio, enlázalas con un mismo @id o elimina las sobrantes.',
				'context'        => [ 'entities' => $entities, 'conflicts' => $conflicts, 'not_visible' => $missing, 'items' => $entities ],
			];
			return;
		}
		$checks[] = [
			'id'             => 'geo_nap_consistency',
			'severity'       => 'error',
			'category'       => 'geo',
			'message'        => 'Datos del Schema que no aparecen en el texto visible: ' . implode( ', ', $missing ),
			'recommendation' => 'Muestra en la página el mismo nombre y teléfono del negocio que declara el Schema, o corrige el Schema para que coincida con lo publicado.',
			'context'        => [ 'entities' => $entities, 'not_visible' => $missing, 'items' => $entities ],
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
					$conflicts[] = "nombre \"{$a['name']}\" / \"{$b['name']}\"";
				}
				if ( '' !== $a['telephone'] && '' !== $b['telephone'] && ! self::phones_match( $a['telephone'], $b['telephone'] ) ) {
					$conflicts[] = "teléfono {$a['telephone']} / {$b['telephone']}";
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
