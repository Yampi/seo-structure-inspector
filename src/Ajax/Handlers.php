<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Ajax\Handlers
 * Central AJAX hooks router for Baloa Structure Auditor for SEO.
 */

namespace BaloaStructureAuditorSEO\Ajax;

if ( ! defined( 'ABSPATH' ) ) exit;

class Handlers {
    use AjaxHelper;

    /**
     * Registers all AJAX endpoints and hooks them to their specific delegate handler classes.
     *
     * @return void
     */
    public static function register_hooks(): void {
        // Single URL Analysis
        add_action( 'wp_ajax_baloa_structure_auditor_seo_init_analysis', [ AnalysisHandlers::class, 'init_analysis' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_analyze_module', [ AnalysisHandlers::class, 'analyze_module' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_analyze', [ AnalysisHandlers::class, 'analyze_url' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_check_analysis_task', [ AnalysisHandlers::class, 'check_analysis_task' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_fetch_sitemap', [ AnalysisHandlers::class, 'fetch_sitemap' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_discover_resources', [ AnalysisHandlers::class, 'discover_resources' ] );

        // History
        add_action( 'wp_ajax_baloa_structure_auditor_seo_get_history', [ __CLASS__, 'get_history' ] );

        // AI Recommendations (Free) — priority 20 so PRO handler (priority 10) runs first when PRO is active
        add_action( 'wp_ajax_baloa_structure_auditor_seo_get_ai_recommendations', [ __CLASS__, 'get_ai_recommendations' ], 20 );

        // Solution modal — available for Free and Premium
        add_action( 'wp_ajax_baloa_structure_auditor_seo_get_solution', [ __CLASS__, 'get_solution' ] );

        // Lightweight SEO Structure Module AJAX endpoints
        add_action( 'wp_ajax_baloa_structure_auditor_seo_get_content_items', [ AnalysisHandlers::class, 'get_content_items' ] );
        add_action( 'wp_ajax_baloa_structure_auditor_seo_scan_structure_only', [ AnalysisHandlers::class, 'scan_structure_only' ] );
    }

    /**
     * AJAX handler to get AI recommendations using the local heuristic engine.
     *
     * @return void
     */
    public static function get_ai_recommendations(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        if ( ! self::check_rate_limit( 'ai_recommendations', 30, 60 ) ) {
            wp_send_json_error( [ 'message' => __( 'Demasiadas solicitudes. Espera un momento.', 'baloa-structure-auditor-seo' ) ], 429 );
        }

        $url = isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '';
        if ( ! $url ) {
            wp_send_json_error( [ 'message' => __( 'URL inválida o ausente.', 'baloa-structure-auditor-seo' ) ] );
        }

        try {
            $user_id = get_current_user_id();
            $analysis_cache_key = 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . md5( $url );
            $cached_analysis = get_transient( $analysis_cache_key );
            $context = [];
            if ( is_array( $cached_analysis ) ) {
                $context['analysis_results'] = $cached_analysis;
            }

            $provider = new \BaloaStructureAuditorSEO\Services\AI\DefaultAIProvider();
            $recommendations = $provider->get_recommendations( $url, $context );
            wp_send_json_success( $recommendations );
        } catch ( \Throwable $e ) {
            \BaloaStructureAuditorSEO\Core\Logger::error( 'get_ai_recommendations failed', [ 'message' => $e->getMessage() ] );
            wp_send_json_error( [ 'message' => __( 'Error al obtener recomendaciones de IA.', 'baloa-structure-auditor-seo' ) ] );
        }
    }

    /**
     * AJAX handler to get post historical analysis snapshots.
     *
     * @return void
     */
    public static function get_history(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
        if ( $post_id <= 0 ) {
            wp_send_json_error( [ 'message' => __( 'Post ID inválido.', 'baloa-structure-auditor-seo' ) ] );
        }

        $history = \BaloaStructureAuditorSEO\Services\HistoryService::get_history( $post_id );
        wp_send_json_success( [ 'history' => $history ] );
    }

    /**
     * Informe y HTML guardados del último análisis, aunque la URL llegue con o sin barra final.
     *
     * @return array{report: array, html: string}
     */
    private static function cached_analysis( string $url ): array {
        $user_id = get_current_user_id();
        $alt_url = str_ends_with( $url, '/' ) ? rtrim( $url, '/' ) : $url . '/';

        foreach ( [ $url, $alt_url ] as $candidate ) {
            $report = get_transient( 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . md5( $candidate ) );
            if ( is_array( $report ) && [] !== $report ) {
                return [ 'report' => $report, 'html' => (string) get_transient( 'baloa_structure_auditor_seo_html_' . $user_id . '_' . md5( $candidate ) ) ];
            }
        }

        return [ 'report' => [], 'html' => (string) get_transient( 'baloa_structure_auditor_seo_html_' . $user_id . '_' . md5( $url ) ) ];
    }

    /**
     * AJAX handler to get a detailed step-by-step solution for a specific check.
     * Available for both Free (explanation) and Premium (explanation + autofix).
     *
     * @return void
     */
    public static function get_solution(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $check_id = isset( $_POST['check_id'] ) ? sanitize_text_field( wp_unslash( $_POST['check_id'] ) ) : '';
        $module   = isset( $_POST['module'] ) ? sanitize_text_field( wp_unslash( $_POST['module'] ) ) : '';
        $desc     = isset( $_POST['desc'] ) ? sanitize_text_field( wp_unslash( $_POST['desc'] ) ) : '';
        $url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

        $html     = '';
        $details  = [];
        $evidence = [];
        if ( $url ) {
            $cached = self::cached_analysis( $url );
            $html   = $cached['html'];
            $report = $cached['report'];
            if ( isset( $report[ $module ]['details'] ) && is_array( $report[ $module ]['details'] ) ) {
                $details = $report[ $module ]['details'];
            }
            $evidence = \BaloaStructureAuditorSEO\Core\Evidence::find( $report, $module, $check_id );
        }

        if ( class_exists( '\BaloaStructureAuditorSEO\Pro\Services\SolutionService' ) ) {
            $solution_html = \BaloaStructureAuditorSEO\Pro\Services\SolutionService::get_solution_html( $check_id, $module, $desc, $html, $details, $evidence );
        } else {
            try {
                $solution_html = \BaloaStructureAuditorSEO\Core\SolutionBuilder::build( $check_id, $module, $desc, $html, $details, $evidence );
            } catch ( \Throwable $e ) {
                if ( class_exists( '\BaloaStructureAuditorSEO\Core\Logger' ) ) {
                    \BaloaStructureAuditorSEO\Core\Logger::error( 'get_solution failed', [
                        'check_id' => $check_id,
                        'error'    => $e->getMessage(),
                        'file'     => $e->getFile(),
                        'line'     => $e->getLine(),
                    ] );
                }
                $solution_html = '<div class="baloa-solution">'
                    . '<h4 class="baloa-solution-title">' . esc_html__( 'Solución no disponible', 'baloa-structure-auditor-seo' ) . '</h4>'
                    . '<p class="baloa-solution-desc">' . esc_html__( 'No se pudo generar la solución detallada para este check.', 'baloa-structure-auditor-seo' ) . '</p>'
                    . '</div>';
            }
        }

        wp_send_json_success( [ 'solution_html' => $solution_html ] );
    }
}