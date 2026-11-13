<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core;

use BaloaStructureAuditorSEO\Services\AnalysisService;
use BaloaStructureAuditorSEO\Services\FetcherService;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the background execution of SEO analysis tasks.
 */
class BackgroundProcess {

    public static function boot(): void {
        add_action( 'baloa_run_analysis_task_cron', [ __CLASS__, 'process_task' ], 10, 4 );
    }

    /**
     * Executes the SEO analysis in the background.
     *
     * @param string $task_id
     * @param string $url
     * @param string $keyword
     * @param string $manual_html
     */
    public static function process_task( string $task_id, string $url, string $keyword = '', string $manual_html = '' ): void {
        $transient_key = 'baloa_task_' . $task_id;
        $task_data = get_transient( $transient_key );

        // If task is not pending, or expired, abort.
        if ( ! is_array( $task_data ) || $task_data['status'] !== 'pending' ) {
            return;
        }

        try {
            $html = '';
            $strategy = 'background';

            if ( ! empty( $manual_html ) ) {
                $html = FetcherService::sanitize_manual_html( $manual_html );
                $strategy = 'manual';
            } else {
                $fetched = FetcherService::fetch_html( $url );
                if ( $fetched['error'] ) {
                    self::update_task_status( $transient_key, 'error', [ 'message' => $fetched['error'], 'allow_manual' => true ] );
                    return;
                }
                $html = $fetched['html'];
                $strategy = $fetched['strategy'];
            }

            if ( empty( trim( (string) $html ) ) ) {
                self::update_task_status( $transient_key, 'error', [ 'message' => __( 'HTML vacio.', 'baloa-structure-auditor-seo' ), 'allow_manual' => true ] );
                return;
            }

            $api_key = sanitize_text_field( \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'pagespeed_api_key' ) );
            $results = AnalysisService::analyze( $html, $url, $keyword, $api_key );

            $result_array = $results->toArray();
            $result_array['strategy'] = $strategy;
            $result_array = ResultPresenter::localize_analysis_results( $result_array );

            // Ensure the result transient holds the HTML if needed for solutions
            $user_id = $task_data['user_id'] ?? 0;
            if ( $user_id > 0 ) {
                set_transient( 'baloa_structure_auditor_seo_html_' . $user_id . '_' . md5( $url ), $html, 2 * HOUR_IN_SECONDS );
            }

            self::update_task_status( $transient_key, 'completed', [ 'results' => $result_array, 'html' => $html ] );

            // History service can be hooked if needed, currently done in AJAX.

        } catch ( \Throwable $e ) {
            Logger::error( 'background_analysis_failed', [
                'task_id' => $task_id,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ] );
            self::update_task_status( $transient_key, 'error', [ 'message' => __( 'Error interno durante el análisis en background.', 'baloa-structure-auditor-seo' ) ] );
        }
    }

    private static function update_task_status( string $transient_key, string $status, array $data = [] ): void {
        $task_data = get_transient( $transient_key );
        if ( ! is_array( $task_data ) ) {
            $task_data = [];
        }
        
        $task_data['status'] = $status;
        
        if ( $status === 'completed' && isset( $data['results'] ) ) {
            $task_data['results'] = $data['results'];
            // We only keep the HTML inside transient if necessary, but we already set the specific HTML transient above.
        } elseif ( $status === 'error' ) {
            $task_data['error'] = $data;
        }

        set_transient( $transient_key, $task_data, HOUR_IN_SECONDS );
    }
}
