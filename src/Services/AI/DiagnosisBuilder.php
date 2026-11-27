<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Services\AI\DiagnosisBuilder
 *
 * Builds a per-check diagnosis (real excerpt, page location, manual guide and
 * auto-fix preview) reusing existing extractor, solution and auto-fix services.
 */

namespace BaloaStructureAuditorSEO\Services\AI;

use BaloaStructureAuditorSEO\Core\SnippetExtractor;
use BaloaStructureAuditorSEO\Core\SolutionBuilder;
use BaloaStructureAuditorSEO\Core\Bookman;

if ( ! defined( 'ABSPATH' ) ) exit;

class DiagnosisBuilder {

	/**
	 * Build a map of check_id => diagnosis for every emitted check.
	 */
	public static function build_map( string $url, array $analysis_results, string $html = '' ): array {
		$map = [];

		foreach ( AnalysisContextExtractor::MODULES as $module ) {
			$checks = $analysis_results[ $module ]['checks'] ?? [];
			if ( ! is_array( $checks ) ) {
				continue;
			}
			$details = $analysis_results[ $module ]['details'] ?? [];
			foreach ( $checks as $check ) {
				if ( ! is_array( $check ) || ! isset( $check['id'] ) ) {
					continue;
				}
				$map[ (string) $check['id'] ] = self::build_one( $url, $module, $check, $details, $html );
			}
		}

		return $map;
	}

	/**
	 * Build a single check diagnosis.
	 */
	public static function build_one( string $url, string $module, array $check, array $details, string $html ): array {
		$id       = (string) $check['id'];
		$base_id  = SnippetExtractor::normalize_id( $id );
		$term     = Bookman::get_term( $base_id ) ?: Bookman::get_term( $id );
		$extracto = (string) SnippetExtractor::extract( $id, $html, $details, is_array( $check['evidence'] ?? null ) ? $check['evidence'] : [] );
		$steps    = SolutionBuilder::get_structured_action_steps( $id, $module, $term, self::causa( $check, $term ), $details );

		return [
			'id'          => $id,
			'module'      => $module,
			'severity'    => (string) ( $check['severity'] ?? 'warning' ),
			'problema'    => [
				'causa_dom'          => self::causa( $check, $term ),
				'impacto_rastreador' => (string) ( $term['why_it_matters'] ?? '' ),
			],
			'ubicacion'   => self::ubicacion( $module, $check, $details, $extracto ),
			'guia_manual' => $steps,
			'autofix'     => self::autofix( $url, $base_id, $module, $extracto, $details ) + [ 'check_id' => $id ],
		];
	}

	private static function causa( array $check, ?array $term ): string {
		$text = (string) ( $check['problem'] ?? $check['message'] ?? '' );
		if ( '' !== $text ) {
			return $text;
		}
		return (string) ( $term['short_definition'] ?? '' );
	}

	private static function ubicacion( string $module, array $check, array $details, string $extracto ): array {
		$section  = self::section_label( $module );
		$selector = '';

		if ( str_starts_with( (string) ( $check['id'] ?? '' ), 'heading_order' ) ) {
			$offender = self::heading_offender( $details );
			if ( $offender ) {
				$selector = $offender['selector'];
				$section  = __( 'Cuerpo de contenido principal', 'baloa-structure-auditor-seo' );
			}
		}

		return [
			'seccion'       => $section,
			'selector'      => $selector,
			'extracto_html' => $extracto,
		];
	}

	private static function heading_offender( array $details ): ?array {
		$headings = $details['heading_order'] ?? [];
		if ( ! is_array( $headings ) || empty( $headings ) ) {
			return null;
		}

		$level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
		$prev_level = 0;

		foreach ( $headings as $heading ) {
			$tag   = strtolower( (string) ( $heading['tag'] ?? '' ) );
			$level = $level_map[ $tag ] ?? null;
			if ( $level === null ) {
				continue;
			}
			if ( $prev_level > 0 && $level > $prev_level + 1 ) {
				return [
					'tag'      => $tag,
					'text'     => trim( (string) ( $heading['text'] ?? '' ) ),
					'selector' => trim( (string) ( $heading['css_selector'] ?? '' ) ),
					'expected' => 'h' . ( $prev_level + 1 ),
				];
			}
			$prev_level = $level;
		}

		return null;
	}

	private static function section_label( string $module ): string {
		$labels = [
			'html'      => __( 'Cuerpo de contenido principal', 'baloa-structure-auditor-seo' ),
			'metatags'  => __( 'Cabecera del documento (<head>)', 'baloa-structure-auditor-seo' ),
			'schema'    => __( 'Datos estructurados (JSON-LD)', 'baloa-structure-auditor-seo' ),
			'images'    => __( 'Contenido (imágenes)', 'baloa-structure-auditor-seo' ),
			'links'     => __( 'Cuerpo de contenido principal (enlaces)', 'baloa-structure-auditor-seo' ),
			'aeo'       => __( 'Cuerpo de contenido principal (respuestas AEO)', 'baloa-structure-auditor-seo' ),
		];
		return $labels[ $module ] ?? __( 'Página auditada', 'baloa-structure-auditor-seo' );
	}

	private static function autofix( string $url, string $base_id, string $module, string $extracto, array $details ): array {
		$info    = self::autofix_info( $url, $base_id, $module );
		$applies = ! empty( $info['available'] );

		return [
			'aplica'     => $applies,
			'antes'      => $applies ? $extracto : '',
			'despues'    => $applies ? self::propose_after( $base_id, $extracto, $details ) : '',
			'preservado' => $applies
				? __( 'Se conservan las clases, el id y los atributos del elemento; solo cambia lo estrictamente necesario.', 'baloa-structure-auditor-seo' )
				: '',
		];
	}

	private static function autofix_info( string $url, string $check_id, string $module ): array {
		if ( ! class_exists( '\BaloaStructureAuditorSEO\Pro\Services\AutoFixService' ) ) {
			return [];
		}
		return \BaloaStructureAuditorSEO\Pro\Services\AutoFixService::get_autofix_info( $check_id, $module, $url );
	}

	private static function propose_after( string $check_id, string $extracto, array $details ): string {
		if ( 'heading_order' !== $check_id || '' === $extracto ) {
			return '';
		}
		$offender = self::heading_offender( $details );
		if ( ! $offender ) {
			return '';
		}
		$tag   = preg_quote( $offender['tag'], '/' );
		$after = preg_replace( '/<(\/?)' . $tag . '(\b|>)/i', '<$1' . $offender['expected'] . '$2', $extracto, 1 );
		return is_string( $after ) ? $after : '';
	}
}
