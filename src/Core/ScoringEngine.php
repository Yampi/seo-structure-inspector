<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Core\ScoringEngine
 *
 * Central scoring engine for Baloa Structure Auditor for SEO.
 * All modules must return checks in the standard format and
 * delegate score calculation to this class.
 *
 * Standard check format:
 * [
 *   'id'             => 'unique_check_id',       // snake_case, unique per module
 *   'severity'       => 'error|warning|pass',    // error = problem, warning = advisory, pass = ok
 *   'category'       => 'seo|geo|aeo|performance|accessibility',
 *   'message'        => 'Human-readable result',
 *   'recommendation' => 'What to do about it',   // only for error/warning
 *   'context'        => [],                       // optional extra data (counts, found values, etc.)
 * ]
 *
 * @package SEO_Structure_Inspector
 * @since   0.3.0
 */

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;
use BaloaStructureAuditorSEO\Core\DTO\AnalysisResult;

if ( ! defined( 'ABSPATH' ) ) exit;

class ScoringEngine {

    // ── Severity weights ────────────────────────────────────────────────────────
    // errors cost more; passes earn points; warnings are advisory
    const WEIGHT_ERROR   = 2;
    const WEIGHT_WARNING = 1;
    const WEIGHT_PASS    = 1;

    // ── Module weights for global score calculation ─────────────────────
    /**
     * Get default module weights.
     * Single source of truth: Settings::get_defaults()['module_weights']
     *
     * @return array
     */
    public static function get_default_weights(): array {
        return \BaloaStructureAuditorSEO\Admin\Settings::get_defaults()['module_weights'];
    }

    /**
     * Calculate a 0–100 score from a set of checks.
     *
     * Formula: pass_points / total_points * 100
     * - Each pass  counts as WEIGHT_PASS   point(s) earned
     * - Each error counts as WEIGHT_ERROR  point(s) in the denominator (not earned)
     * - Each warning counts as WEIGHT_WARNING point(s) in denominator (not earned)
     *
     * Custom weights can override per-check defaults via $weight_overrides:
     * [ 'check_id' => 2.5 ]
     *
     * @param array $checks          Array of standard check arrays.
     * @param array $weight_overrides Optional map of check_id => weight multiplier.
     * @return int Score 0–100.
     */
    public static function calculate_score( array $checks, array $weight_overrides = [] ): int {
        if ( empty( $checks ) ) return 0;

        $earned = 0.0;
        $total  = 0.0;

        foreach ( $checks as $check ) {
            $severity = $check['severity'] ?? 'warning';
            $id       = $check['id']       ?? '';

            // 'info' severity is purely informational — does not affect score.
            if ( $severity === 'info' ) {
                continue;
            }

            // Base weight for this check
            $base_weight = match ( $severity ) {
                'pass'    => self::WEIGHT_PASS,
                'warning' => self::WEIGHT_WARNING,
                'error'   => self::WEIGHT_ERROR,
                default   => self::WEIGHT_WARNING,
            };

            // Apply custom override if present
            $weight = isset( $weight_overrides[ $id ] )
                ? (float) $weight_overrides[ $id ]
                : (float) $base_weight;

            $total += $weight;

            if ( $severity === 'pass' ) {
                $earned += $weight;
            }
        }

        if ( $total === 0.0 ) return 0;

        return (int) round( ( $earned / $total ) * 100 );
    }

    /**
     * Split checks into the legacy issues/warnings/passed arrays
     * for backward compatibility with the existing JS frontend.
     *
     * @param array $checks Standard check arrays.
     * @return array { issues: string[], warnings: string[], passed: string[] }
     */
    public static function split_checks( array $checks ): array {
        $issues   = [];
        $warnings = [];
        $passed   = [];

        foreach ( $checks as $check ) {
            $msg = $check['message'] ?? '';
            switch ( $check['severity'] ?? '' ) {
                case 'error':
                    $issues[] = $msg;
                    break;
                case 'warning':
                    $warnings[] = $msg;
                    break;
                case 'pass':
                case 'info':
                    $passed[] = $msg;
                    break;
            }
        }

        return compact( 'issues', 'warnings', 'passed' );
    }

    /**
     * Extract only error/warning checks with their recommendations.
     * Used to build the "suggestions" panel in the frontend.
     *
     * @param array $checks Standard check arrays.
     * @return array[] Only checks with severity error or warning.
     */
    public static function get_actionable( array $checks ): array {
        return array_values( array_filter( $checks, function ( $c ) {
            return in_array( $c['severity'] ?? '', [ 'error', 'warning' ], true );
        } ) );
    }

    /**
     * Build the full module result as a typed DTO.
     * Convenience wrapper used by every module's analyze() method.
     *
     * @param array  $checks   Standard check arrays.
     * @param array  $details  Module-specific raw data.
     * @param array  $weight_overrides Optional per-check weight overrides.
     * @return AnalyzerResult
     */
    /**
     * Remove null/empty/invalid entries from a checks list.
     *
     * @param array<int, array<string, mixed>|null> $checks
     * @return array<int, array<string, mixed>>
     */
    public static function normalize_checks( array $checks ): array {
        return array_values( array_filter( $checks, function ( $check ) {
            return is_array( $check ) && $check !== [] && isset( $check['id'], $check['severity'], $check['message'] );
        } ) );
    }

    public static function build_result( array $checks, array $details = [], array $weight_overrides = [] ): AnalyzerResult {
        $checks = self::normalize_checks( $checks );
        $score  = self::calculate_score( $checks, $weight_overrides );
        $split  = self::split_checks( $checks );

        return new AnalyzerResult(
            score:    $score,
            checks:   $checks,
            issues:   $split['issues'],
            warnings: $split['warnings'],
            passed:   $split['passed'],
            details:  $details,
            skipped:  false,
            error:    null,
        );
    }

    /**
     * Validate that a check array has the required fields.
     * Use during development/debug — not in production hot paths.
     *
     * @param array $check
     * @return bool
     */
    public static function validate_check( array $check ): bool {
        $required = [ 'id', 'severity', 'category', 'message' ];
        foreach ( $required as $field ) {
            if ( empty( $check[ $field ] ) ) return false;
        }
        return in_array( $check['severity'], [ 'error', 'warning', 'pass', 'info' ], true );
    }

    /**
     * Calculate global score from AnalysisResult using module weights.
     * Excludes skipped modules and modules with errors.
     *
     * @param AnalysisResult $result Complete analysis result.
     * @return int Global score 0-100.
     */
    public static function calculate_global_score( AnalysisResult $result ): int {
        $modules = [
            'html'        => $result->html,
            'keyword'     => $result->keyword,
            'eeat'        => $result->eeat,
            'schema'      => $result->schema,
            'readability' => $result->readability,
            'metatags'    => $result->metatags,
            'llms'        => $result->llms,
            'aeo'         => $result->aeo,
            'geo'         => $result->geo,
            'cwv'         => $result->cwv,
            'cwv_mobile'  => $result->cwvMobile,
            'cwv_desktop' => $result->cwvDesktop,
            'links'       => $result->links,
            'images'      => $result->images,
            'gsc'         => $result->gsc,
        ];

        return self::calculate_global_score_from_modules( $modules );
    }

    /**
     * Calculate global score from module results array using module weights.
     * Excludes skipped modules and modules with errors.
     *
     * @param array $modules Array of AnalyzerResult objects keyed by module name.
     * @return int Global score 0-100.
     */
    public static function calculate_global_score_from_modules( array $modules ): int {
        $settings_weights = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'module_weights' );
        $weights = apply_filters( 'baloa_structure_auditor_seo_module_weights', $settings_weights );

        $weighted_sum = 0.0;
        $total_weight = 0.0;

        foreach ( $modules as $name => $module ) {
            if ( ! $module instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult ) {
                continue;
            }
            if ( $module->skipped || $module->error !== null ) {
                continue;
            }

            if ( 'cwv' === $name || 'cwv_mobile' === $name || 'cwv_desktop' === $name ) {
                continue;
            }

            $weight = $weights[ $name ] ?? 1.0;
            $weighted_sum += $module->score * $weight;
            $total_weight += $weight;
        }

        $cwv_mobile  = $modules['cwv_mobile'] ?? null;
        $cwv_desktop = $modules['cwv_desktop'] ?? null;
        $cwv         = $modules['cwv'] ?? null;

        if ( $cwv_mobile instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult && ! $cwv_mobile->skipped && $cwv_mobile->error === null &&
             $cwv_desktop instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult && ! $cwv_desktop->skipped && $cwv_desktop->error === null ) {
            $cwv_avg = ( $cwv_mobile->score + $cwv_desktop->score ) / 2;
            $weight = $weights['cwv'] ?? 1.0;
            $weighted_sum += $cwv_avg * $weight;
            $total_weight += $weight;
        } elseif ( $cwv instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult && ! $cwv->skipped && $cwv->error === null ) {
            $weight = $weights['cwv'] ?? 1.0;
            $weighted_sum += $cwv->score * $weight;
            $total_weight += $weight;
        }

        if ( $total_weight === 0.0 ) {
            return 0;
        }

        return (int) round( $weighted_sum / $total_weight );
    }

    /**
     * Estimates the score improvement (delta) if a specific check is resolved.
     * Pure mathematical calculation using existing module and global weights.
     *
     * @param array  $check          The check to resolve.
     * @param array  $module_checks  All checks in the module.
     * @param string $module_key     Module identifier.
     * @return array{module_delta: int, global_delta: int}
     */
    public static function estimate_check_impact( array $check, array $module_checks, string $module_key ): array {
        if ( empty( $module_checks ) || ( $check['severity'] ?? '' ) === 'pass' || ( $check['severity'] ?? '' ) === 'info' ) {
            return [ 'module_delta' => 0, 'global_delta' => 0 ];
        }

        $current_score = self::calculate_score( $module_checks );
        $target_id     = $check['id'] ?? '';

        $simulated_checks = array_map( static function ( array $c ) use ( $target_id ): array {
            if ( ( $c['id'] ?? '' ) === $target_id ) {
                $c['severity'] = 'pass';
            }
            return $c;
        }, $module_checks );

        $simulated_score = self::calculate_score( $simulated_checks );
        $module_delta    = max( 0, $simulated_score - $current_score );

        $weights      = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'module_weights' );
        $mod_weight   = (float) ( $weights[ $module_key ] ?? 1.0 );
        $total_weight = (float) array_sum( $weights );
        $global_delta = $total_weight > 0 ? (int) round( ( $module_delta * $mod_weight ) / $total_weight ) : 0;

        return [
            'module_delta' => $module_delta,
            'global_delta' => $global_delta,
        ];
    }
}