<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Services\AnalysisService
 *
 * Central service layer for running SEO analysis.
 * Coordinates fetching, normalization, and analysis layers.
 * Supports dynamic agnostic registry for OCP compliance.
 */

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Core\AnalyzerRegistry;
use BaloaStructureAuditorSEO\Core\Plugin;
use BaloaStructureAuditorSEO\Core\Hooks;
use BaloaStructureAuditorSEO\Core\DTO\AnalysisResult;
use BaloaStructureAuditorSEO\Core\DTO\AnalysisContext;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) exit;

class AnalysisService {

    /**
     * Run complete analysis on HTML content.
     *
     * @param string $html     HTML content to analyze.
     * @param string $url      Page URL.
     * @param string $keyword  Optional target keyword.
     * @param string $api_key  Optional PageSpeed API key.
     * @return AnalysisResult Complete analysis results.
     */
    public static function analyze( string $html, string $url, string $keyword = '', string $api_key = '' ): AnalysisResult {
        $raw_results = self::run_all_analyzers( $html, $url, $keyword, $api_key );

        self::merge_pro_analyzers( $raw_results );
        $module_results = self::build_module_results( $raw_results, $url );

        try {
            $global_score = \BaloaStructureAuditorSEO\Core\ScoringEngine::calculate_global_score_from_modules( $module_results );
        } catch ( \Throwable $e ) {
            \BaloaStructureAuditorSEO\Core\Logger::error( 'Global score calculation failed', [
                'class'   => get_class( $e ),
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ] );
            $global_score = 0;
        }

        $result = self::build_analysis_result( esc_url( $url ), $global_score, $module_results );

        return self::apply_hooks( $result, $url );
    }

    /**
     * Run isolated analysis for a single module.
     *
     * @param string $module_key Module identifier.
     * @param string $html       HTML content.
     * @param string $url        Page URL.
     * @param string $keyword    Optional target keyword.
     * @param string $api_key    Optional PageSpeed API key.
     * @return array Localized module result array.
     */
    public static function analyze_single_module( string $module_key, string $html, string $url, string $keyword = '', string $api_key = '' ): array {
        $raw = self::run_single_module_raw( $module_key, $html, $url, $keyword, $api_key );
        $dto = self::array_to_module_result( $raw );
        $dto = self::apply_resolved_checks( $dto, $url );

        return \BaloaStructureAuditorSEO\Core\ResultPresenter::localize_single_module( $dto, $module_key, $url );
    }

    private static function run_single_module_raw( string $module_key, string $html, string $url, string $keyword, string $api_key ): array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        if ( in_array( $module_key, [ 'cwv', 'cwv_mobile', 'cwv_desktop' ], true ) ) {
            $cwv = self::run_core_web_vitals( $url, $api_key );
            return $cwv[ $module_key ] ?? $cwv['cwv'] ?? [];
        }

        $context = new AnalysisContext( $html, $url, [ 'keyword' => $keyword ] );

        return match ( $module_key ) {
            'eeat'        => self::run_eeat_compound( $context ),
            'readability' => self::run_readability_compound( $context ),
            'llms'        => self::run_llms_compound( $context ),
            default       => self::run_registry_analyzer( $module_key, $context ),
        };
    }

    private static function run_registry_analyzer( string $key, AnalysisContext $context ): array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        try {
            $analyzer = AnalyzerRegistry::get( $key );
            if ( $analyzer ) {
                return $analyzer->analyze( $context );
            }
            return [ 'error' => sprintf( 'Analizador %s no registrado.', $key ), 'skipped' => true ];
        } catch ( \Throwable $e ) {
            \BaloaStructureAuditorSEO\Core\Logger::error( sprintf( 'Fallo al ejecutar analizador %s: %s', $key, $e->getMessage() ) );
            return [ 'error' => $e->getMessage(), 'skipped' => false ];
        }
    }

    private static function run_eeat_compound( AnalysisContext $context ): array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        $raw = [ 'eeat' => self::run_registry_analyzer( 'eeat', $context ) ];
        if ( AnalyzerRegistry::get( 'entities' ) ) {
            $raw['entities'] = self::run_registry_analyzer( 'entities', $context );
        }
        if ( AnalyzerRegistry::get( 'content_quality' ) ) {
            $raw['content_quality'] = self::run_registry_analyzer( 'content_quality', $context );
        }
        self::merge_pro_analyzers( $raw );
        return $raw['eeat'];
    }

    private static function run_readability_compound( AnalysisContext $context ): array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        $raw = [ 'readability' => self::run_registry_analyzer( 'readability', $context ) ];
        if ( AnalyzerRegistry::get( 'naturalness' ) ) {
            $raw['naturalness'] = self::run_registry_analyzer( 'naturalness', $context );
        }
        self::merge_pro_analyzers( $raw );
        return $raw['readability'];
    }

    private static function run_llms_compound( AnalysisContext $context ): array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        $llms = self::run_registry_analyzer( 'llms', $context );
        if ( ! AnalyzerRegistry::get( 'geo' ) ) {
            return $llms;
        }
        $geo = self::run_registry_analyzer( 'geo', $context );
        $llms_res = self::array_to_module_result( $llms );
        $geo_res  = self::array_to_module_result( $geo );
        $checks   = array_merge( $llms_res->checks, $geo_res->checks );
        $details  = array_merge( $llms_res->details, $geo_res->details );
        return \BaloaStructureAuditorSEO\Core\ScoringEngine::build_result( $checks, $details );
    }

	private static function run_all_analyzers( string $html, string $url, string $keyword, string $api_key ): array {
		$raw_results = self::run_core_web_vitals( $url, $api_key );
        $context = new AnalysisContext( $html, $url, [ 'keyword' => $keyword ] );

		foreach ( AnalyzerRegistry::get_all() as $key => $class_name ) {
			try {
                $analyzer = AnalyzerRegistry::get( $key );
                if ( $analyzer ) {
				    $raw_results[ $key ] = $analyzer->analyze( $context );
                }
			} catch ( \Throwable $e ) {
				\BaloaStructureAuditorSEO\Core\Logger::error( sprintf( 'Failed running analyzer %s: %s', $key, $e->getMessage() ) );
				$raw_results[ $key ] = [ 'error' => $e->getMessage(), 'skipped' => true ];
			}
		}

		return $raw_results;
	}

    private static function run_core_web_vitals( string $url, string $api_key ): array {
        $enable_cwv = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'enable_cwv', true );
        $default    = [ 'score' => null, 'checks' => [], 'skipped' => true ];
        $cwv_both   = [ 'mobile' => $default, 'desktop' => $default ];

        if ( ! $enable_cwv ) {
            return [ 'cwv' => $default, 'cwv_mobile' => $default, 'cwv_desktop' => $default ];
        }

        // If Pro or another add-on overrides CWV via filter, skip redundant Free API call.
        if ( function_exists( 'has_filter' ) && has_filter( 'baloa_core_web_vitals' ) ) {
            $cwv_both = apply_filters( 'baloa_core_web_vitals', $cwv_both, $url, $api_key );
            return [ 'cwv' => $cwv_both['mobile'], 'cwv_mobile' => $cwv_both['mobile'], 'cwv_desktop' => $cwv_both['desktop'] ];
        }

        // Default to Free analyzer if present
        if ( class_exists( '\BaloaStructureAuditorSEO\Free\Analyzers\CoreWebVitals' ) ) {
            $cwv_both = \BaloaStructureAuditorSEO\Free\Analyzers\CoreWebVitals::analyze_both( $url, $api_key );
        }

        return [ 'cwv' => $cwv_both['mobile'], 'cwv_mobile' => $cwv_both['mobile'], 'cwv_desktop' => $cwv_both['desktop'] ];
    }

	private static function build_module_results( array $raw_results, string $url ): array {
		$module_keys = [ 'html', 'keyword', 'schema', 'readability', 'metatags', 'links', 'images', 'aeo', 'llms', 'eeat', 'cwv', 'cwv_mobile', 'cwv_desktop', 'geo', 'gsc' ];
		$results = [];

        foreach ( $module_keys as $mod_key ) {
            $val = $raw_results[ $mod_key ] ?? null;
            if ( null === $val ) {
                $results[ $mod_key ] = null;
            } elseif ( $val instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult ) {
                $results[ $mod_key ] = self::apply_resolved_checks( $val, $url );
            } elseif ( is_array( $val ) ) {
                $results[ $mod_key ] = self::apply_resolved_checks( self::array_to_module_result( $val ), $url );
            } else {
                $results[ $mod_key ] = null;
            }
        }

        return $results;
    }

	private static function build_analysis_result( string $url, int $global_score, array $m ): AnalysisResult {
		return new AnalysisResult(
			url:         $url,
			globalScore: $global_score,
			html:        $m['html'],
			keyword:     $m['keyword'],
			eeat:        $m['eeat'],
			schema:      $m['schema'],
			readability: $m['readability'],
			metatags:    $m['metatags'],
			llms:        $m['llms'],
			aeo:         $m['aeo'],
			geo:         $m['geo'],
			cwv:         $m['cwv'],
			cwvMobile:   $m['cwv_mobile'],
			cwvDesktop:  $m['cwv_desktop'],
			links:       $m['links'],
			images:      $m['images'],
			strategy:    'direct',
			analyzedAt:  time(),
			gsc:         $m['gsc'] ?? null,
		);
	}

    private static function apply_hooks( AnalysisResult $result, string $url ): AnalysisResult {
        $result_array = $result->toArray();
        $result_array = Hooks::filter_results( $result_array, $url );
        Hooks::action_after_analysis( $result_array, $url );
        return AnalysisResult::fromArray( $result_array );
    }

    /**
     * Convert array result from analyzer to AnalyzerResult DTO.
     *
     * @param array|\BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult $data Result array from analyzer.
     * @return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult
     */
    private static function array_to_module_result( mixed $data ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        if ( $data instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult ) {
            return $data;
        }

        if ( ! is_array( $data ) ) {
            return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::error( 'Invalid result data: expected array or AnalyzerResult' );
        }

        return new \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult(
            score: (int) ( $data['score'] ?? 0 ),
            checks: (array) ( $data['checks'] ?? [] ),
            issues: (array) ( $data['issues'] ?? [] ),
            warnings: (array) ( $data['warnings'] ?? [] ),
            passed: (array) ( $data['passed'] ?? [] ),
            details: (array) ( $data['details'] ?? [] ),
            skipped: (bool) ( $data['skipped'] ?? false ),
            error: isset( $data['error'] ) ? (string) $data['error'] : null,
        );
    }

    /**
     * Apply resolved check overrides dynamically.
     *
     * @param \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult $module_result Original module result.
     * @param string                       $url           The analyzed URL.
     * @return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult Modified module result.
     */
    private static function apply_resolved_checks( \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult $module_result, string $url ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
        if ( $module_result->skipped || $module_result->error !== null ) {
            return $module_result;
        }

        $checks = $module_result->checks;
        $modified = false;

        // Un check con Auto-Fix aplicado ya no cuenta como problema: el usuario lo ve solucionado.
        foreach ( $checks as &$check ) {
            $check_id = $check['id'] ?? '';
            if ( ! empty( $check_id ) && apply_filters( 'baloa_is_check_resolved', false, $url, $check_id ) ) {
                if ( isset( $check['severity'] ) && $check['severity'] !== 'pass' ) {
                    $check['severity']    = 'pass';
                    $check['is_resolved'] = true;
                    if ( isset( $check['message'] ) ) {
                        $check['message'] .= ' (Solucionado vía Auto-Fix)';
                    }
                    $modified = true;
                }
            }
        }
        unset( $check );

        if ( $modified ) {
            return \BaloaStructureAuditorSEO\Core\ScoringEngine::build_result( $checks, $module_result->details );
        }

        return $module_result;
    }

    /**
     * Aplica los Auto-Fix registrados a un resultado ya guardado, sin volver a analizar la página.
     *
     * Las notas nunca bajan al aplicar un fix, aunque la guardada venga de otro cálculo (módulos promediados
     * con otros analizadores, análisis por módulos): cada módulo se queda con la mayor entre la guardada y la
     * fórmula con el fix, que es lo que daría el reanálisis, y la global suma lo que cambian los módulos.
     *
     * @param array  $report Resultado guardado.
     * @param string $url    URL analizada.
     * @return array{report: array, changed: array<string, array>}
     */
    public static function apply_fixes_to_report( array $report, string $url ): array {
        $keys    = [ 'html', 'keyword', 'eeat', 'schema', 'readability', 'metatags', 'llms', 'aeo', 'geo', 'cwv', 'cwv_mobile', 'cwv_desktop', 'links', 'images', 'gsc' ];
        $dtos    = [];
        $changed = [];

        foreach ( $keys as $key ) {
            if ( ! empty( $report[ $key ] ) && is_array( $report[ $key ] ) ) {
                $dtos[ $key ] = \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::fromArray( $report[ $key ] );
            }
        }

        $before = \BaloaStructureAuditorSEO\Core\ScoringEngine::calculate_global_score_from_modules( $dtos );

        foreach ( $dtos as $key => $dto ) {
            $updated = self::apply_resolved_checks( $dto, $url );
            if ( $updated !== $dto ) {
                $report[ $key ]  = array_merge( $report[ $key ], $updated->toArray(), [ 'score' => max( $dto->score, $updated->score ) ] );
                $dtos[ $key ]    = \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::fromArray( $report[ $key ] );
                $changed[ $key ] = $report[ $key ];
            }
        }

        if ( $changed ) {
            $after                  = \BaloaStructureAuditorSEO\Core\ScoringEngine::calculate_global_score_from_modules( $dtos );
            $stored                 = isset( $report['global_score'] ) ? (int) $report['global_score'] : $before;
            $report['global_score'] = min( 100, $stored + max( 0, $after - $before ) );
        }

        return [ 'report' => $report, 'changed' => $changed ];
    }

    private static function merge_pro_analyzers( array &$raw_results ): void {
        self::merge_module_to_result( $raw_results, 'entities', 'eeat', fn( int $dest, int $src ) => $dest > 0 ? (int) round( ( $dest + $src ) / 2 ) : $src );
        self::merge_module_to_result( $raw_results, 'naturalness', 'readability', fn( int $dest, int $src ) => (int) round( ( $dest + $src ) / 2 ) );
        self::merge_module_to_result( $raw_results, 'content_quality', 'eeat', fn( int $dest, int $src ) => $dest > 0 ? (int) round( ( $dest + $src ) / 2 ) : $src );
    }

    private static function merge_module_to_result( array &$raw_results, string $source_key, string $dest_key, callable $score_fn ): void {
        if ( ! isset( $raw_results[ $source_key ] ) ) {
            return;
        }
        $src = self::array_to_module_result( $raw_results[ $source_key ] );
        $dst = self::array_to_module_result( $raw_results[ $dest_key ] ?? [] );
        $raw_results[ $dest_key ] = new \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult(
            score: ! empty( $src->details['neutral'] ) ? $dst->score : $score_fn( $dst->score, $src->score ),
            checks: array_merge( $dst->checks, $src->checks ),
            issues: array_merge( $dst->issues, $src->issues ),
            warnings: array_merge( $dst->warnings, $src->warnings ),
            passed: array_merge( $dst->passed, $src->passed ),
            details: array_merge( $dst->details, [ $source_key => $src->details ] )
        );
    }
}