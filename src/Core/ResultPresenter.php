<?php
declare(strict_types=1);


namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class ResultPresenter {
    public static function localize_analysis_results( array $results ): array {
        // Merge 'geo' checks and details into 'llms' to unify GEO / LLMs under a single frontend module
        if ( isset( $results['geo'] ) && is_array( $results['geo'] ) ) {
            if ( ! isset( $results['llms'] ) || ! is_array( $results['llms'] ) ) {
                $results['llms'] = [
                    'score'    => 0,
                    'checks'   => [],
                    'issues'   => [],
                    'warnings' => [],
                    'passed'   => [],
                    'details'  => [],
                    'skipped'  => false,
                    'error'    => null,
                ];
            }
            $geo_checks = $results['geo']['checks'] ?? [];
            $llms_checks = $results['llms']['checks'] ?? [];
            
            // Combine checks
            $combined_checks = array_merge( $llms_checks, $geo_checks );
            $results['llms']['checks'] = ScoringEngine::normalize_checks( $combined_checks );
            
            // Combine details
            $results['llms']['details'] = array_merge( $results['llms']['details'] ?? [], $results['geo']['details'] ?? [] );
            
            // Recalculate combined score
            $results['llms']['score'] = ScoringEngine::calculate_score( $results['llms']['checks'] );
        }

        $modules = [ 'html', 'metatags', 'links', 'images', 'schema', 'readability', 'aeo', 'llms', 'eeat', 'cwv', 'keyword', 'gsc' ];

        foreach ( $modules as $mod ) {
            if ( ! isset( $results[ $mod ] ) || ! is_array( $results[ $mod ] ) ) continue;
            $results[ $mod ] = self::localize_module_result( $results[ $mod ], $mod, $results['url'] ?? '' );
        }

        return $results;
    }

    /**
     * Localize and enrich a single module's result array or DTO.
     *
     * @param \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult|array $module_data
     * @param string $mod_key
     * @param string $url
     * @return array
     */
    public static function localize_single_module( \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult|array $module_data, string $mod_key, string $url ): array {
        $arr = $module_data instanceof \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult ? $module_data->toArray() : (array) $module_data;
        return self::localize_module_result( $arr, $mod_key, $url );
    }

    private static function localize_module_result( array $module, string $mod_key, string $url ): array {
        if ( empty( $module['checks'] ) || ! is_array( $module['checks'] ) ) return $module;

        $raw_checks = $module['checks'];
        $checks     = [];

        foreach ( $raw_checks as $check ) {
            if ( ! is_array( $check ) ) continue;
            $checks[] = self::enrich_check( $check, $raw_checks, $mod_key, $url );
        }

        $checks = CheckPresenter::apply_with( $checks, static fn( string $s ): string => $s );
        $split  = ScoringEngine::split_checks( $checks );

        $module['issues']   = $split['issues'];
        $module['warnings'] = $split['warnings'];
        $module['passed']   = $split['passed'];
        $module['checks']   = $checks;

        return $module;
    }

    private static function enrich_check( array $check, array $all_checks, string $mod_key, string $url ): array {
        $check_id = (string) ( $check['id'] ?? '' );
        $severity = (string) ( $check['severity'] ?? 'warning' );

        $af_info     = self::get_autofix_details( $check_id, $mod_key, $url );
        $has_autofix = ! empty( $af_info['available'] );
        $impact      = ScoringEngine::estimate_check_impact( $check, $all_checks, $mod_key );

        $check['supports_autofix']    = $has_autofix;
        $check['is_expert']           = ! empty( $af_info['is_expert'] );
        $check['requires_disclaimer'] = ! empty( $af_info['requires_disclaimer'] );
        $check['is_resolved']         = ! empty( $af_info['is_resolved'] );
        $check['action_type']         = $has_autofix ? 'auto' : 'manual';
        $check['priority_tier']       = self::classify_priority( $check_id, $severity, $mod_key );
        $check['score_impact_pts']    = $impact['global_delta'];
        $check['module_delta_pts']    = $impact['module_delta'];
        $check['wp_edit_url']         = self::resolve_wp_edit_url( $check_id, $url );

        return self::preserve_en_keys( $check );
    }

    private static function get_autofix_details( string $check_id, string $mod_key, string $url ): array {
        if ( empty( $check_id ) || ! class_exists( '\BaloaStructureAuditorSEO\Pro\Services\AutoFixService' ) ) {
            return [];
        }
        return \BaloaStructureAuditorSEO\Pro\Services\AutoFixService::get_autofix_info( $check_id, $mod_key, $url );
    }

    private static function classify_priority( string $id, string $severity, string $mod ): string {
        if ( in_array( $severity, [ 'pass', 'info' ], true ) ) {
            return 'low';
        }
        if ( in_array( $mod, [ 'aeo', 'llms', 'schema' ], true ) ) {
            return 'high';
        }
        if ( $mod === 'html' && in_array( $id, [ 'single_h1', 'single_body', 'has_main', 'heading_hierarchy' ], true ) ) {
            return 'high';
        }
        if ( str_contains( $id, 'crawler_blocked' ) || $id === 'ai_crawlers_wildcard_blocked' ) {
            return 'high';
        }
        if ( $mod === 'readability' || in_array( $id, [ 'html_dom_depth', 'semantic_tags', 'has_paragraphs' ], true ) ) {
            return 'low';
        }
        return 'medium';
    }

    private static function resolve_wp_edit_url( string $id, string $url ): string {
        if ( empty( $url ) ) return '';
        $post_id = url_to_postid( $url );
        if ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) ) {
            $link = get_edit_post_link( $post_id, 'raw' );
            return $link ?: '';
        }
        if ( in_array( $id, [ 'has_main', 'has_footer', 'single_h1', 'semantic_tags' ], true ) ) {
            return admin_url( 'admin.php?page=baloa-settings' );
        }
        return '';
    }

    private static function preserve_en_keys( array $check ): array {
        if ( CheckCatalog::present( $check ) === null ) return $check;
        foreach ( [ 'title', 'problem', 'why', 'how', 'message', 'recommendation' ] as $k ) {
            if ( array_key_exists( $k, $check ) && ! array_key_exists( $k . '_en', $check ) ) {
                $check[ $k . '_en' ] = $check[ $k ];
            }
        }
        return $check;
    }
}