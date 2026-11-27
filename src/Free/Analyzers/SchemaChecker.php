<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\SchemaChecker
 *
 * Detects and validates Schema.org markup (JSON-LD and microdata).
 *
 * Migrated to BaloaStructureAuditorSEO\Core\ScoringEngine in v0.3.0.
 * Fix: @type can be array or string â€” normalized before validation.
 *
 * @package SEO_Structure_Inspector
 * @since   0.1.0
 */

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\CheckPresenter;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;

if ( ! defined( 'ABSPATH' ) ) exit;

class SchemaChecker extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param string $html Raw page HTML.
     * @param string $url  Optional URL.
     * @param array  $context Optional context.
     * @return array Standard module result via ScoringEngine::build_result().
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
        $dom = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );

        $json_ld   = self::extract_json_ld( $dom );
        $microdata = self::detect_microdata( $dom );
        $baloa_raw = self::baloa_blocks( $dom );

        $has_schema = ! empty( $json_ld ) || $microdata['found'];

        $checks  = [];
        $details = [
            'has_schema'    => $has_schema,
            'json_ld_count' => count( $json_ld ),
            'microdata'     => $microdata,
            'schemas'       => [],
        ];

        // â”€â”€ Presence check â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        if ( ! $has_schema ) {
            $checks[] = [
                'id'             => 'schema_present',
                'severity'       => 'error',
                'category'       => 'seo',
                'context'        => [ 'has_schema' => false ], 'evidence' => Evidence::missing( __( 'JSON-LD structured data or microdata', 'baloa-structure-auditor-seo' ) ),
            ];
        } else {
            $checks[] = [
                'id'       => 'schema_present',
                'severity' => 'pass',
                'category' => 'seo',
                'context'  => [ 'has_schema' => true ],
            ];
        }

        // â”€â”€ JSON-LD analysis â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $all_entries = [];
        $sources     = [];
        foreach ( $json_ld as $raw ) {
            $data = json_decode( $raw, true );

            if ( ! $data ) {
                $checks[] = [
                    'evidence'       => Evidence::json( $raw, __( 'invalid JSON', 'baloa-structure-auditor-seo' ) ),
                    'id'             => 'schema_json_ld_valid',
                    'severity'       => 'error',
                    'category'       => 'seo',
                ];
                continue;
            }

            // Handle @graph wrapper
            $entries = isset( $data['@graph'] ) ? $data['@graph'] : [ $data ];
            foreach ( (array) $entries as $entry ) {
                if ( is_array( $entry ) ) {
                    $sources[ count( $all_entries ) ] = $baloa_raw[ $raw ] ?? '';
                    $all_entries[] = $entry;
                }
            }
        }

        $skip         = self::check_duplicate_entities( $all_entries, $checks, $sources );
        $field_checks = [];

        foreach ( $all_entries as $index => $entry ) {
            if ( isset( $skip[ $index ] ) ) {
                continue;
            }
            $raw_type            = $entry['@type'] ?? 'Desconocido';
            $type_display        = is_array( $raw_type ) ? implode( ', ', $raw_type ) : (string) $raw_type;
            $type_for_validation = \BaloaStructureAuditorSEO\Services\JsonLdExtractor::normalize_type( $raw_type );

            $validation = self::validate_schema( $entry, $type_for_validation );
            $details['schemas'][] = $validation;

            if ( ! empty( $validation['missing'] ) ) {
                $label = is_string( $entry['name'] ?? null ) && '' !== trim( $entry['name'] ) ? trim( $entry['name'] ) : $type_display;
                foreach ( $validation['missing'] as $field ) {
                    $id = 'schema_field_' . strtolower( $type_for_validation ) . '_' . $field;
                    // Varias entidades del mismo tipo sin el mismo dato (dos Person sin url): un solo aviso que las nombra.
                    if ( isset( $field_checks[ $id ] ) ) {
                        $field_checks[ $id ]['context']['names'][] = $label;
                        $field_checks[ $id ]['entries'][]          = $entry;
                        continue;
                    }
                    $field_checks[ $id ] = [
                        'id'             => $id,
                        'severity'       => 'warning',
                        'category'       => 'seo',
                        'context'        => [ 'type' => $type_display, 'field' => $field, 'entity' => $type_display, 'names' => [ $label ] ],
                        'entries'        => [ $entry ],
                    ];
                }
            } else {
                $checks[] = [
                    'id'       => 'schema_complete_' . strtolower( $type_for_validation ),
                    'severity' => 'pass',
                    'category' => 'seo',
                    'context'  => [ 'type' => $type_display ],
                ];
            }
        }

        // â”€â”€ Microdata â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        self::append_field_checks( $field_checks, $checks );

        if ( $microdata['found'] ) {
            $checks[] = [
                'id'       => 'schema_microdata',
                'severity' => 'pass',
                'category' => 'seo',
                'context'  => [ 'types' => $microdata['types'] ],
            ];
        }

        $checks = CheckPresenter::apply_en( $checks );
        return ScoringEngine::build_result( $checks, $details );
    }

    // â”€â”€ Extractors â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    private static function extract_json_ld( \DOMDocument $dom ): array {
        $xpath   = new \DOMXPath( $dom );
        $scripts = $xpath->query( '//script[@type="application/ld+json"]' );
        $blocks  = [];
        foreach ( $scripts as $script ) {
            $content = trim( $script->textContent );
            if ( $content ) $blocks[] = $content;
        }
        return $blocks;
    }

    private static function detect_microdata( \DOMDocument $dom ): array {
        $xpath = new \DOMXPath( $dom );
        $nodes = $xpath->query( '//*[@itemtype]' );
        $types = [];
        foreach ( $nodes as $node ) {
            $t = $node->getAttribute( 'itemtype' );
            if ( $t ) $types[] = $t;
        }
        return [
            'found' => count( $types ) > 0,
            'types' => array_unique( $types ),
        ];
    }

    // â”€â”€ Schema validators â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    /**
     * Dos o más WebPage (o WebSite) distintos en la misma página: Google no sabe cuál describe la página.
     * Los nodos con el mismo @id son la misma entidad repetida en el grafo, no un duplicado.
     *
     * @return array<int, true> Índices de los nodos sobrantes sin @id, cuyos avisos de campos se omiten.
     */
    /**
     * Un aviso por propiedad que falta, nombrando todas las entidades del mismo tipo que no la tienen.
     *
     * @param array<string,array> $field_checks
     */
    private static function append_field_checks( array $field_checks, array &$checks ): void {
        foreach ( $field_checks as $field_check ) {
            $ctx   = $field_check['context'];
            $names = array_values( array_unique( $ctx['names'] ) );
            $field_check['message'] = count( $names ) > 1
                ? sprintf( __( 'The Schema entities "%s" (%s) do not include the recommended property "%s"', 'baloa-structure-auditor-seo' ), $ctx['type'], implode( ', ', $names ), $ctx['field'] )
                : sprintf( __( 'The Schema entity "%s"%s does not include the recommended property "%s"', 'baloa-structure-auditor-seo' ), $ctx['type'], $names[0] !== $ctx['type'] ? ' (' . $names[0] . ')' : '', $ctx['field'] );
            $json = array_map( static fn( array $entry ): string => (string) wp_json_encode( $entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $field_check['entries'] );
            /* translators: %s: propiedad de Schema que falta */
            $field_check['evidence'] = Evidence::json( implode( "\n\n", $json ), sprintf( __( '%s missing', 'baloa-structure-auditor-seo' ), $ctx['field'] ) );
            unset( $field_check['entries'] );
            $checks[] = $field_check;
        }
    }

    /**
     * Bloques JSON-LD que imprime el propio Baloa (atributo data-baloa): contenido => clave guardada.
     *
     * @return array<string,string>
     */
    private static function baloa_blocks( \DOMDocument $dom ): array {
        $out = [];
        foreach ( ( new \DOMXPath( $dom ) )->query( '//script[@type="application/ld+json"][@data-baloa]' ) ?: [] as $script ) {
            $out[ trim( $script->textContent ) ] = $script->getAttribute( 'data-baloa' );
        }
        return $out;
    }

    /**
     * Varias fichas de negocio (LocalBusiness o subtipos) con distinto @id: Google no sabe cuál vale.
     * Si una la imprime Baloa, el aviso dice cómo quitarla.
     *
     * @param array<int,array> $entries
     * @param array<int,string> $sources
     */
    private static function duplicate_businesses( array $entries, array $sources ): ?array {
        $groups = [];
        foreach ( $entries as $index => $entry ) {
            if ( ! \BaloaStructureAuditorSEO\Services\JsonLdExtractor::is_local_business( $entry['@type'] ?? '' ) ) {
                continue;
            }
            $id = is_string( $entry['@id'] ?? null ) ? trim( $entry['@id'] ) : '';
            $groups[ '' !== $id ? $id : '#' . $index ][] = $index;
        }
        if ( count( $groups ) < 2 ) {
            return null;
        }
        $labels = [];
        $baloa  = false;
        foreach ( $groups as $key => $indexes ) {
            $first  = $entries[ $indexes[0] ];
            $name   = is_string( $first['name'] ?? null ) ? ' ' . sprintf( /* translators: %s: texto citado de la página */ __( '"%s"', 'baloa-structure-auditor-seo' ), $first['name'] ) : '';
            $mine   = '_baloa_local_schema' === ( $sources[ $indexes[0] ] ?? '' );
            $baloa  = $baloa || $mine;
            $labels[] = implode( '/', \BaloaStructureAuditorSEO\Services\JsonLdExtractor::types( $first['@type'] ?? '' ) ) . $name . ( $mine ? __( ' (from Baloa)', 'baloa-structure-auditor-seo' ) : '' );
        }
        return [ 'text' => sprintf( __( '%d business profiles (%s)', 'baloa-structure-auditor-seo' ), count( $groups ), implode( ', ', $labels ) ), 'baloa' => $baloa ];
    }

    private static function check_duplicate_entities( array $entries, array &$checks, array $sources = [] ): array {
        $skip  = [];
        $found = [];
        $business = self::duplicate_businesses( $entries, $sources );
        if ( null !== $business ) {
            $found[] = $business['text'];
        }
        foreach ( [ 'WebPage', 'WebSite' ] as $type ) {
            $groups = [];
            foreach ( $entries as $index => $entry ) {
                if ( ! in_array( $type, (array) ( $entry['@type'] ?? [] ), true ) ) {
                    continue;
                }
                $id = is_string( $entry['@id'] ?? null ) ? trim( $entry['@id'] ) : '';
                $groups[ '' !== $id ? $id : '#' . $index ][] = $index;
            }
            if ( count( $groups ) < 2 ) {
                continue;
            }

            $labels = [];
            $keeper = null;
            foreach ( $groups as $key => $indexes ) {
                $has_id   = ! str_starts_with( (string) $key, '#' );
                $labels[] = $has_id ? (string) $key : __( 'one without @id', 'baloa-structure-auditor-seo' );
                if ( $has_id && null === $keeper ) {
                    $keeper = $indexes[0];
                }
            }
            $keeper ??= reset( $groups )[0];
            foreach ( $groups as $key => $indexes ) {
                if ( str_starts_with( (string) $key, '#' ) && $indexes[0] !== $keeper ) {
                    $skip[ $indexes[0] ] = true;
                }
            }
            $found[] = sprintf( __( '%d %s entities (%s)', 'baloa-structure-auditor-seo' ), count( $groups ), $type, implode( ', ', $labels ) );
        }

        if ( [] !== $found ) {
            $checks[] = [
                'id'             => 'schema_duplicate_entities',
                'severity'       => 'warning',
                'category'       => 'seo',
                'message'        => __( 'The page declares the same entity several times: ', 'baloa-structure-auditor-seo' ) . implode( '; ', $found ) . __( '. It usually happens when two plugins print their own Schema.', 'baloa-structure-auditor-seo' ),
                'recommendation' => ( null !== $business && $business['baloa']
                        ? __( 'Your theme or another plugin already publishes your business profile: remove Baloa\'s in Change control (LocalBusiness Schema) and fill in the missing data there. ', 'baloa-structure-auditor-seo' )
                        : '' )
                    . __( 'Keep one entity per type: remove the extra block or merge it into the main one using the same @id so they combine into one.', 'baloa-structure-auditor-seo' ),
                'context'        => [ 'items' => $found ],
                'evidence'       => Evidence::rows( array_map( static fn( string $item ): array => Evidence::text_row( $item ), $found ) ),
            ];
        }
        return $skip;
    }

    private static function validate_schema( array $data, string $type ): array {
        $recommended = self::recommended_fields( $type );
        $missing     = [];

        foreach ( $recommended as $field ) {
            if ( empty( $data[ $field ] ) ) {
                $missing[] = $field;
            }
        }

        return [
            'type'    => $type,
            'fields'  => array_keys( $data ),
            'missing' => $missing,
        ];
    }

    private static function recommended_fields( string $type ): array {
        $map = [
            'Article'        => [ 'headline', 'author', 'datePublished', 'image' ],
            'BlogPosting'    => [ 'headline', 'author', 'datePublished', 'image' ],
            'NewsArticle'    => [ 'headline', 'author', 'datePublished', 'image' ],
            // description no es obligatoria en WebPage (Google no tiene resultado enriquecido para ella).
            'WebPage'        => [ 'name', 'url' ],
            'WebSite'        => [ 'name', 'url' ],
            'Organization'   => [ 'name', 'url', 'logo' ],
            'Person'         => [ 'name', 'url' ],
            'Product'        => [ 'name', 'image', 'description', 'offers' ],
            'BreadcrumbList' => [ 'itemListElement' ],
            'FAQPage'        => [ 'mainEntity' ],
            'QAPage'         => [ 'mainEntity' ],
            'HowTo'          => [ 'name', 'step' ],
            'LocalBusiness'  => [ 'name', 'address', 'telephone' ],
            'Event'          => [ 'name', 'startDate', 'location' ],
            'Recipe'         => [ 'name', 'recipeIngredient', 'recipeInstructions' ],
        ];

        // Tipos sin requisitos conocidos (Place, ImageObject, ...): no se inventan campos recomendados.
        return $map[ $type ] ?? [];
    }

	public function id(): string {
		return 'schema';
	}
}
