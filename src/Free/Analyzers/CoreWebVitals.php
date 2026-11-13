<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\CoreWebVitals
 *
 * Fetches basic Core Web Vitals PageSpeed scores via Google PageSpeed Insights API.
 * Rate-limited via a 24-hour WordPress transient cache and limited to Mobile Strategy.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Http;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CoreWebVitals {

	const API_BASE = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

	public static function analyze( string $page_url, string $api_key = '', string $strategy = 'mobile' ): array|AnalyzerResult {
		return self::analyze_basic( $page_url, $api_key, $strategy );
	}

	public static function analyze_basic( string $page_url, string $api_key = '', string $strategy = 'mobile' ): AnalyzerResult {
		$trans_key = 'baloa_cwv_b_' . md5( $page_url . '_' . $strategy );
		$cached = get_transient( $trans_key );
		if ( is_array( $cached ) ) {
			return self::parse_results( $cached, $strategy );
		}

		$api_url = self::API_BASE . '?' . http_build_query( [ 'url' => $page_url, 'strategy' => $strategy ] );
		foreach ( [ 'performance', 'seo', 'accessibility', 'best-practices' ] as $cat ) {
			$api_url .= '&category=' . $cat;
		}
		if ( $api_key ) {
			$api_url .= '&key=' . urlencode( $api_key );
		}

		$response = wp_remote_get( $api_url, Http::args( [ 'timeout' => 45 ] ) );
		if ( is_wp_error( $response ) ) {
			return AnalyzerResult::error( 'PageSpeed connection failed: ' . $response->get_error_message() );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code !== 200 || ! $data ) {
			if ( self::is_quota_error( $code, is_array( $data ) ? $data : [] ) ) {
				return AnalyzerResult::error( self::quota_message( $api_key !== '' ) );
			}
			return AnalyzerResult::error( 'PageSpeed error: ' . ( $data['error']['message'] ?? 'Invalid response' ) );
		}

		$data = self::slim_for_cache( $data );
		set_transient( $trans_key, $data, DAY_IN_SECONDS );
		return self::parse_results( $data, $strategy );
	}

	/**
	 * Solo lo que lee parse_results(). La respuesta completa (capturas, trazas…) pasa de 1 MB y en
	 * servidores con max_allowed_packet bajo no se guardaba: cada análisis volvía a llamar a Google.
	 */
	protected static function slim_for_cache( array $data ): array {
		$audits = [];
		foreach ( (array) ( $data['lighthouseResult']['audits'] ?? [] ) as $id => $audit ) {
			if ( ! is_array( $audit ) ) {
				continue;
			}
			$slim = array_intersect_key( $audit, array_flip( [ 'score', 'numericValue', 'displayValue', 'title', 'description' ] ) );
			if ( isset( $audit['details']['type'] ) ) {
				$slim['details'] = array_intersect_key( $audit['details'], array_flip( [ 'type', 'overallSavingsMs' ] ) );
			}
			$audits[ $id ] = $slim;
		}
		$categories = [];
		foreach ( (array) ( $data['lighthouseResult']['categories'] ?? [] ) as $key => $cat ) {
			$categories[ $key ] = [ 'score' => is_array( $cat ) ? ( $cat['score'] ?? null ) : null ];
		}
		return [
			'lighthouseResult'  => [ 'audits' => $audits, 'categories' => $categories ],
			'loadingExperience' => [ 'metrics' => (array) ( $data['loadingExperience']['metrics'] ?? [] ) ],
		];
	}

	/**
	 * Detecta si Google rechazó la petición por cuota agotada (429 / RESOURCE_EXHAUSTED / "Quota exceeded").
	 */
	private static function is_quota_error( int $code, array $data ): bool {
		if ( $code === 429 ) {
			return true;
		}
		$status  = strtoupper( (string) ( $data['error']['status'] ?? '' ) );
		$message = strtolower( (string) ( $data['error']['message'] ?? '' ) );
		return $status === 'RESOURCE_EXHAUSTED' || str_contains( $message, 'quota exceeded' ) || str_contains( $message, 'ratelimitexceeded' );
	}

	/**
	 * Mensaje en español para el error de cuota, sin datos internos de Google (project_number, etc.).
	 */
	private static function quota_message( bool $has_key ): string {
		if ( $has_key ) {
			return __( 'Google PageSpeed rechazó la petición por cuota agotada en tu clave de API. Espera unos minutos o revisa los límites de tu proyecto en Google Cloud Console.', 'baloa-structure-auditor-seo' );
		}
		return __( 'Se agotó la cuota gratuita compartida de Google PageSpeed, por eso no hay datos de Core Web Vitals. Añade tu propia clave de API (gratuita) en Ajustes del plugin para evitarlo.', 'baloa-structure-auditor-seo' );
	}

	public static function analyze_both( string $page_url, string $api_key = '' ): array {
		$mobile = self::analyze_basic( $page_url, $api_key, 'mobile' );
		return [
			'mobile'  => $mobile,
			'desktop' => AnalyzerResult::skipped(),
		];
	}

	protected static function parse_results( array $data, string $strategy ): AnalyzerResult {
		$audits     = $data['lighthouseResult']['audits']     ?? [];
		$cat_scores = self::extract_category_scores( $data['lighthouseResult']['categories'] ?? [] );
		$metrics    = self::extract_lab_metrics( $audits );
		$field_data = self::extract_field_data( $data['loadingExperience']['metrics'] ?? [] );

		$checks = [];
		self::build_category_checks( $cat_scores, $checks );
		self::build_core_metrics_checks( $metrics, $checks );

		return ScoringEngine::build_result( $checks, [
			'strategy'       => $strategy,
			'category_scores'=> $cat_scores,
			'metrics'        => $metrics,
			'field_data'     => $field_data,
			'opportunities'  => self::top_opportunities( $audits ),
		] );
	}

	private static function extract_category_scores( array $categories ): array {
		$scores = [];
		foreach ( $categories as $key => $cat ) {
			$scores[ $key ] = (int) round( ( $cat['score'] ?? 0 ) * 100 );
		}
		return $scores;
	}

	private static function extract_lab_metrics( array $audits ): array {
		return [
			'lcp'         => self::metric( $audits, 'largest-contentful-paint' ),
			'cls'         => self::metric( $audits, 'cumulative-layout-shift' ),
			'inp'         => self::metric( $audits, 'interaction-to-next-paint' ),
			'fcp'         => self::metric( $audits, 'first-contentful-paint' ),
			'ttfb'        => self::metric( $audits, 'server-response-time' ),
			'speed_index' => self::metric( $audits, 'speed-index' ),
			'tbt'         => self::metric( $audits, 'total-blocking-time' ),
		];
	}

	private static function extract_field_data( array $field ): array {
		$data = [];
		$map  = [
			'LARGEST_CONTENTFUL_PAINT_MS'   => 'lcp',
			'CUMULATIVE_LAYOUT_SHIFT_SCORE' => 'cls',
			'INTERACTION_TO_NEXT_PAINT'     => 'inp',
			'FIRST_CONTENTFUL_PAINT_MS'     => 'fcp',
		];
		foreach ( $map as $k => $label ) {
			if ( isset( $field[ $k ] ) ) {
				$data[ $label ] = [
					'percentile' => $field[ $k ]['percentile'] ?? null,
					'category'   => $field[ $k ]['category']   ?? null,
				];
			}
		}
		return $data;
	}

	private static function build_category_checks( array $cat_scores, array &$checks ): void {
		$labels = [ 'performance' => 'Performance', 'seo' => 'SEO (Lighthouse)', 'accessibility' => 'Accesibilidad', 'best-practices' => 'Buenas practicas' ];
		$recs   = [
			'performance'    => 'Mejora el rendimiento: optimiza imagenes, usa lazy loading, minimiza JS/CSS y considera un CDN. El rendimiento es factor de ranking en Google.',
			'seo'            => 'Revisa los fallos SEO detectados por Lighthouse: pueden incluir meta tags, enlaces, estructura de encabezados o contenido no indexable.',
			'accessibility'  => 'Mejora la accesibilidad: agrega alt a imagenes, asegura contraste suficiente, usa roles ARIA donde corresponda. La accesibilidad tambien beneficia el SEO.',
			'best-practices' => 'Revisa las buenas practicas: HTTPS, sin librerias con vulnerabilidades conocidas, sin errores en consola.',
		];

		foreach ( $labels as $key => $label ) {
			$s = $cat_scores[ $key ] ?? null;
			if ( $s === null ) {
				continue;
			}
			$id = 'cwv_cat_' . str_replace( '-', '_', $key );
			if ( $s >= 90 ) {
				$checks[] = [ 'id' => $id, 'severity' => 'pass', 'category' => 'performance', 'message' => "{$label}: {$s}/100", 'context' => [ 'score' => $s ] ];
			} else {
				$checks[] = [ 'id' => $id, 'severity' => ( $s >= 50 ? 'warning' : 'error' ), 'category' => 'performance', 'message' => "{$label}: {$s}/100 — " . ( $s >= 50 ? 'mejorable' : 'critico' ), 'recommendation' => $recs[ $key ] ?? '', 'context' => [ 'score' => $s ] ];
			}
		}
	}

	private static function build_core_metrics_checks( array $metrics, array &$checks ): void {
		self::metric_check( $checks, $metrics['lcp'], 'cwv_lcp', 'LCP', 2500, 4000, 'ms', false,
			'El LCP (Largest Contentful Paint) mide cuando aparece el elemento mas grande visible. Mejoralo optimizando imagenes, usando formatos modernos (WebP/AVIF) y precargando recursos criticos.',
			'El LCP necesita mejora. Considera comprimir imagenes, usar CDN y optimizar el servidor.'
		);
		self::metric_check( $checks, $metrics['cls'], 'cwv_cls', 'CLS', 10, 25, null, true,
			'El CLS (Cumulative Layout Shift) mide la estabilidad visual. Buen resultado: los elementos no se mueven inesperadamente al cargar.',
			'El CLS esta elevado. Asigna dimensiones explicitas a imagenes y elementos embebidos para evitar que el layout se desplace al cargar.'
		);
		self::metric_check( $checks, $metrics['inp'], 'cwv_inp', 'INP', 200, 500, 'ms', false,
			'El INP (Interaction to Next Paint) mide la respuesta a interacciones. Buen resultado: la pagina responde rapidamente al usuario.',
			'El INP es alto. Optimiza el JavaScript que bloquea el hilo principal y reduce las tareas largas.'
		);
		self::metric_check( $checks, $metrics['fcp'], 'cwv_fcp', 'FCP', 1800, 3000, 'ms', false,
			'El FCP (First Contentful Paint) mide cuando aparece el primer contenido. Buen resultado.',
			'El FCP es lento. Elimina recursos que bloquean el render, optimiza el CSS critico e implementa preload para fuentes.'
		);
		self::metric_check( $checks, $metrics['ttfb'], 'cwv_ttfb', 'TTFB', 800, 1800, 'ms', false,
			'El TTFB (Time to First Byte) es adecuado. El servidor responde rapidamente.',
			'El TTFB es alto. Mejora el servidor, usa caching de paginas y considera un CDN para reducir la latencia.'
		);
	}

	private static function metric_check( array &$checks, ?array $metric, string $id, string $label, int $good, int $poor, ?string $unit, bool $is_float, string $pass_rec, string $warn_rec ): void {
		if ( ! $metric || $metric['value'] === null ) {
			return;
		}
		$raw     = (float) $metric['value'];
		$compare = $is_float ? (int) round( $raw * 100 ) : (int) $raw;
		$display = $metric['display'] ?? ( $is_float ? number_format( $raw, 3 ) : (int) $raw . $unit );

		if ( $compare <= $good ) {
			$checks[] = [ 'id' => $id, 'severity' => 'pass', 'category' => 'performance', 'message' => "{$label}: {$display}", 'context' => [ 'value' => $raw, 'display' => $display, 'rating' => 'good' ] ];
		} else {
			$sev = ( $compare <= $poor ) ? 'warning' : 'error';
			$checks[] = [ 'id' => $id, 'severity' => $sev, 'category' => 'performance', 'message' => "{$label}: {$display} — " . ( $compare <= $poor ? 'necesita mejora' : 'critico' ), 'recommendation' => $warn_rec, 'context' => [ 'value' => $raw, 'display' => $display, 'rating' => ( $compare <= $poor ? 'needs-improvement' : 'poor' ) ] ];
		}
	}

	private static function metric( array $audits, string $id ): ?array {
		if ( ! isset( $audits[ $id ] ) ) {
			return null;
		}
		$a = $audits[ $id ];
		$display = $a['displayValue'] ?? null;
		if ( is_string( $display ) ) {
			$display = preg_replace( '/^(Root document took|Initial server response time was)\s+/i', '', trim( $display ) );
		}
		return [
			'value'   => $a['numericValue'] ?? null,
			'display' => $display,
			'score'   => $a['score']        ?? null,
			'rating'  => self::rating( $a['score'] ?? null ),
		];
	}

	private static function rating( ?float $score ): string {
		if ( $score === null ) {
			return 'n/a';
		}
		return ( $score >= 0.9 ) ? 'good' : ( ( $score >= 0.5 ) ? 'needs-improvement' : 'poor' );
	}

	private static function top_opportunities( array $audits ): array {
		$opps = [];
		foreach ( $audits as $id => $audit ) {
			if ( ( $audit['score'] ?? 1 ) < 0.9 && isset( $audit['details']['type'] ) && in_array( $audit['details']['type'], [ 'opportunity', 'table' ], true ) ) {
				$opps[] = [
					'id'      => $id,
					'title'   => $audit['title']       ?? $id,
					'desc'    => $audit['description'] ?? '',
					'score'   => $audit['score']       ?? null,
					'savings' => isset( $audit['details']['overallSavingsMs'] ) ? round( $audit['details']['overallSavingsMs'] ) . 'ms' : null,
				];
			}
		}
		usort( $opps, fn( $a, $b ) => ( $a['score'] ?? 1 ) <=> ( $b['score'] ?? 1 ) );
		return array_slice( $opps, 0, 6 );
	}
}
