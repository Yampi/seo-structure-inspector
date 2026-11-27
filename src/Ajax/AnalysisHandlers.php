<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Ajax\AnalysisHandlers
 * AJAX handlers for single URL analysis and resource discovery.
 */

namespace BaloaStructureAuditorSEO\Ajax;

use BaloaStructureAuditorSEO\Services\AnalysisService;
use BaloaStructureAuditorSEO\Services\FetcherService;
use BaloaStructureAuditorSEO\Core\ResultPresenter;

if ( ! defined( 'ABSPATH' ) ) exit;

class AnalysisHandlers {
    use AjaxHelper;

    const MAX_HTML_SIZE = 1048576; // 1MB max for manual HTML input

    /**
     * AJAX handler to analyze a single URL or manual HTML.
     *
     * @return void
     */
    public static function analyze_url(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        if ( ! self::check_rate_limit( 'analyze', 30, 300 ) ) {
            wp_send_json_error( [ 'message' => __( 'Demasiadas solicitudes. Espera unos minutos.', 'baloa-structure-auditor-seo' ) ], 429 );
        }

        $url         = isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '';
        $keyword     = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
        $raw_html    = isset( $_POST['manual_html'] ) ? wp_unslash( $_POST['manual_html'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $manual_html = trim( $raw_html );
        $post_id     = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

        if ( ! $url ) {
            wp_send_json_error( [ 'message' => __( 'URL invalida o ausente.', 'baloa-structure-auditor-seo' ) ] );
        }

        if ( ! empty( $manual_html ) && strlen( $manual_html ) > self::MAX_HTML_SIZE ) {
            wp_send_json_error( [ 'message' => __( 'El HTML manual excede el tamaño máximo permitido (1MB).', 'baloa-structure-auditor-seo' ) ] );
        }

        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 120 );
        }

        try {
            $html     = '';
            $strategy = 'direct';

            if ( ! empty( $manual_html ) ) {
                $html     = FetcherService::sanitize_manual_html( $manual_html );
                $strategy = 'manual';
            } else {
                $fetched = FetcherService::fetch_html( $url );
                if ( ! empty( $fetched['error'] ) ) {
                    wp_send_json_error( [
                        'message'      => $fetched['error'],
                        'allow_manual' => true,
                    ] );
                }
                $html     = $fetched['html'];
                $strategy = $fetched['strategy'];
            }

            if ( empty( trim( (string) $html ) ) ) {
                wp_send_json_error( [
                    'message'      => __( 'HTML vacio o no recuperable.', 'baloa-structure-auditor-seo' ),
                    'allow_manual' => true,
                ] );
            }

            $api_key      = sanitize_text_field( \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'pagespeed_api_key' ) );
            $results      = AnalysisService::analyze( $html, $url, $keyword, $api_key );
            $result_array = $results->toArray();
            $result_array['strategy'] = $strategy;
            $result_array = ResultPresenter::localize_analysis_results( $result_array );

            $user_id = get_current_user_id();
            $hash    = md5( $url );
            set_transient( 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . $hash, $result_array, 2 * HOUR_IN_SECONDS );
            set_transient( 'baloa_structure_auditor_seo_html_' . $user_id . '_' . $hash, $html, 2 * HOUR_IN_SECONDS );

            $result_array['wordpress_data'] = self::detect_wordpress_and_get_posts( $url, $html );

            if ( $post_id <= 0 && ! empty( $url ) && function_exists( 'url_to_postid' ) ) {
                $post_id = (int) url_to_postid( $url );
            }
            if ( $post_id > 0 ) {
                $result_array['post_id']  = $post_id;
                $result_array['edit_url'] = get_edit_post_link( $post_id, 'raw' );
            }
            if ( class_exists( '\BaloaStructureAuditorSEO\Services\HistoryService' ) ) {
                \BaloaStructureAuditorSEO\Services\HistoryService::save_snapshot_data( $post_id, (string) $url, $result_array, (string) $keyword );
            }

            wp_send_json_success( \BaloaStructureAuditorSEO\Core\Evidence::strip( $result_array ) );
        } catch ( \Throwable $e ) {
            \BaloaStructureAuditorSEO\Core\Logger::error( 'analyze_url failed', [
                'class'   => get_class( $e ),
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ] );
            wp_send_json_error( [ 'message' => __( 'Error interno durante el análisis.', 'baloa-structure-auditor-seo' ) ] );
        }
    }

    /**
     * AJAX handler to initialize modular analysis and fetch/cache HTML.
     */
    public static function init_analysis(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        if ( ! self::check_rate_limit( 'init_analysis', 30, 300 ) ) {
            wp_send_json_error( [ 'message' => __( 'Demasiadas solicitudes. Espera unos minutos.', 'baloa-structure-auditor-seo' ) ], 429 );
        }

        $params = self::get_init_request_params();
        if ( empty( $params['url'] ) ) {
            wp_send_json_error( [ 'message' => __( 'URL inválida o ausente.', 'baloa-structure-auditor-seo' ) ] );
        }

        $html_res = self::resolve_init_html( $params );
        if ( ! empty( $html_res['error'] ) ) {
            wp_send_json_error( [ 'message' => $html_res['error'], 'allow_manual' => true ] );
        }

        self::cache_initial_analysis_state( $params['url'], $html_res['html'], $params['keyword'] );
        $modules = self::build_pipeline_modules( ! empty( $params['keyword'] ) );

        $post_id = $params['post_id'];
        if ( $post_id <= 0 && ! empty( $params['url'] ) && function_exists( 'url_to_postid' ) ) {
            $post_id = (int) url_to_postid( $params['url'] );
        }
        $edit_url = ( $post_id > 0 ) ? get_edit_post_link( $post_id, 'raw' ) : null;

        wp_send_json_success( [
            'url'            => $params['url'],
            'hash'           => md5( $params['url'] ),
            'modules'        => $modules,
            'wordpress_data' => self::detect_wordpress_and_get_posts( $params['url'], $html_res['html'] ),
            'post_id'        => $post_id > 0 ? $post_id : null,
            'edit_url'       => $edit_url,
        ] );
    }

    // phpcs:disable WordPress.Security.NonceVerification.Missing
    private static function get_init_request_params(): array {
        $raw_html = isset( $_POST['manual_html'] ) ? wp_unslash( $_POST['manual_html'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        return [
            'url'         => isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '',
            'keyword'     => isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '',
            'manual_html' => trim( (string) $raw_html ),
            'post_id'     => isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0,
        ];
    }
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    private static function resolve_init_html( array $p ): array {
        if ( ! empty( $p['manual_html'] ) ) {
            if ( strlen( $p['manual_html'] ) > self::MAX_HTML_SIZE ) {
                return [ 'error' => __( 'El HTML manual excede 1MB.', 'baloa-structure-auditor-seo' ) ];
            }
            return [ 'html' => FetcherService::sanitize_manual_html( $p['manual_html'] ), 'error' => null ];
        }
        $fetched = FetcherService::fetch_html( $p['url'] );
        if ( ! empty( $fetched['error'] ) ) {
            return [ 'error' => $fetched['error'] ];
        }
        if ( empty( trim( (string) ( $fetched['html'] ?? '' ) ) ) ) {
            return [ 'error' => __( 'HTML vacío o no recuperable.', 'baloa-structure-auditor-seo' ) ];
        }
        return [ 'html' => $fetched['html'], 'error' => null ];
    }

    private static function cache_initial_analysis_state( string $url, string $html, string $keyword ): void {
        $user_id = get_current_user_id();
        $hash    = md5( $url );
        set_transient( 'baloa_structure_auditor_seo_html_' . $user_id . '_' . $hash, $html, 2 * HOUR_IN_SECONDS );

        $initial_rep = [
            'url'          => $url,
            'global_score' => 0,
            'keyword'      => $keyword,
            'analyzed_at'  => time(),
            'strategy'     => 'direct',
        ];
        set_transient( 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . $hash, $initial_rep, 2 * HOUR_IN_SECONDS );
    }

    private static function build_pipeline_modules( bool $has_keyword ): array {
        $modules = [
            [ 'key' => 'html',        'name' => __( 'Estructura HTML', 'baloa-structure-auditor-seo' ),       'icon' => 'file-text' ],
            [ 'key' => 'metatags',    'name' => __( 'Meta Tags & Social', 'baloa-structure-auditor-seo' ),   'icon' => 'tags' ],
            [ 'key' => 'links',       'name' => __( 'Enlaces', 'baloa-structure-auditor-seo' ),              'icon' => 'link' ],
            [ 'key' => 'images',      'name' => __( 'Imágenes', 'baloa-structure-auditor-seo' ),             'icon' => 'image' ],
            [ 'key' => 'schema',      'name' => __( 'Schema & Entidades', 'baloa-structure-auditor-seo' ),   'icon' => 'code' ],
            [ 'key' => 'readability', 'name' => __( 'Legibilidad & UX', 'baloa-structure-auditor-seo' ),     'icon' => 'book-open' ],
            [ 'key' => 'aeo',         'name' => __( 'Citabilidad & AEO', 'baloa-structure-auditor-seo' ),    'icon' => 'help-circle' ],
            [ 'key' => 'llms',        'name' => __( 'Visibilidad IA', 'baloa-structure-auditor-seo' ),       'icon' => 'bot' ],
            [ 'key' => 'eeat',        'name' => __( 'Confianza & E-E-A-T', 'baloa-structure-auditor-seo' ),  'icon' => 'shield-check' ],
            [ 'key' => 'cwv',         'name' => __( 'Rendimiento & CWV', 'baloa-structure-auditor-seo' ),    'icon' => 'zap' ],
        ];
        if ( $has_keyword ) {
            $modules[] = [ 'key' => 'keyword', 'name' => __( 'Palabra Clave', 'baloa-structure-auditor-seo' ), 'icon' => 'key' ];
        }
        if ( \BaloaStructureAuditorSEO\Core\AnalyzerRegistry::has( 'gsc' ) ) {
            $modules[] = [ 'key' => 'gsc', 'name' => __( 'Search Console', 'baloa-structure-auditor-seo' ), 'icon' => 'search' ];
        }
        return $modules;
    }

    /**
     * AJAX handler to analyze a single module, update transient report and recalculate global score.
     */
    public static function analyze_module(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $params = self::get_module_request_params();
        if ( empty( $params['url'] ) || empty( $params['module'] ) ) {
            wp_send_json_error( [ 'message' => __( 'URL o módulo inválido.', 'baloa-structure-auditor-seo' ) ] );
        }

        $html = self::get_or_fetch_module_html( $params['url'] );
        if ( empty( $html ) ) {
            wp_send_json_error( [ 'message' => __( 'No se pudo obtener el HTML de la página.', 'baloa-structure-auditor-seo' ) ] );
        }

        $api_key = sanitize_text_field( \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'pagespeed_api_key' ) );
        $module_res = AnalysisService::analyze_single_module( $params['module'], $html, $params['url'], $params['keyword'], $api_key );

        $score = self::update_report_cache_and_score( $params['url'], $params['module'], $module_res, $params['post_id'], $params['keyword'] );

        wp_send_json_success( [
            'module'       => $params['module'],
            'result'       => \BaloaStructureAuditorSEO\Core\Evidence::strip( $module_res ),
            'global_score' => $score,
            'is_deferred'  => $params['is_deferred'],
        ] );
    }

    // phpcs:disable WordPress.Security.NonceVerification.Missing
    private static function get_module_request_params(): array {
        return [
            'url'         => isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '',
            'module'      => isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '',
            'keyword'     => isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '',
            'post_id'     => isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0,
            'is_deferred' => ! empty( $_POST['is_deferred'] ),
        ];
    }
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    private static function get_or_fetch_module_html( string $url ): string {
        $user_id = get_current_user_id();
        $hash    = md5( $url );
        $key     = 'baloa_structure_auditor_seo_html_' . $user_id . '_' . $hash;
        $html    = (string) get_transient( $key );

        if ( ! empty( $html ) ) {
            return $html;
        }
        $fetched = FetcherService::fetch_html( $url );
        if ( ! empty( $fetched['html'] ) ) {
            set_transient( $key, (string) $fetched['html'], 2 * HOUR_IN_SECONDS );
            return (string) $fetched['html'];
        }
        return '';
    }

    private static function update_report_cache_and_score( string $url, string $module, array $module_res, int $post_id, string $keyword ): int {
        $user_id   = get_current_user_id();
        $rep_key   = 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . md5( $url );
        $cached    = get_transient( $rep_key );
        $report    = is_array( $cached ) ? $cached : [ 'url' => $url, 'strategy' => 'direct', 'analyzed_at' => time() ];
        $report[ $module ] = $module_res;

        $dtos = [];
        $keys = [ 'html', 'keyword', 'eeat', 'schema', 'readability', 'metatags', 'llms', 'aeo', 'geo', 'cwv', 'cwv_mobile', 'cwv_desktop', 'links', 'images', 'gsc' ];
        foreach ( $keys as $k ) {
            if ( isset( $report[ $k ] ) && is_array( $report[ $k ] ) ) {
                $dtos[ $k ] = \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::fromArray( $report[ $k ] );
            }
        }
        $score = \BaloaStructureAuditorSEO\Core\ScoringEngine::calculate_global_score_from_modules( $dtos );
        $report['global_score'] = $score;
        set_transient( $rep_key, $report, 2 * HOUR_IN_SECONDS );

        // Only persist snapshot once core modules have run (avoid 10 partial snapshots burning MAX_SNAPSHOTS).
        $core_present = isset( $report['html'], $report['metatags'], $report['links'], $report['images'], $report['schema'] );
        if ( $core_present && class_exists( '\BaloaStructureAuditorSEO\Services\HistoryService' ) ) {
            \BaloaStructureAuditorSEO\Services\HistoryService::save_snapshot_data( $post_id, $url, $report, $keyword );
        }
        return $score;
    }

    /**
     * AJAX handler to check the status of an ongoing analysis task.
     *
     * @return void
     */
    public static function check_analysis_task(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $task_id = isset( $_POST['task_id'] ) ? sanitize_text_field( wp_unslash( $_POST['task_id'] ) ) : '';
        if ( empty( $task_id ) ) {
            wp_send_json_error( [ 'message' => __( 'Task ID inválido.', 'baloa-structure-auditor-seo' ) ] );
        }

        $transient_key = 'baloa_task_' . $task_id;
        $task_data = get_transient( $transient_key );

        if ( ! is_array( $task_data ) ) {
            wp_send_json_error( [ 'message' => __( 'La tarea ha expirado o no existe.', 'baloa-structure-auditor-seo' ) ] );
        }

        if ( $task_data['status'] === 'pending' ) {
            // Self-healing: if task was left in pending, execute it immediately on demand
            if ( class_exists( '\BaloaStructureAuditorSEO\Core\BackgroundProcess' ) ) {
                \BaloaStructureAuditorSEO\Core\BackgroundProcess::process_task(
                    $task_id,
                    (string) ( $task_data['url'] ?? '' ),
                    (string) ( $task_data['keyword'] ?? '' ),
                    (string) ( $task_data['manual_html'] ?? '' )
                );
                $task_data = get_transient( $transient_key );
            }
        }

        if ( $task_data['status'] === 'error' ) {
            $error_data = $task_data['error'] ?? [];
            wp_send_json_error( $error_data );
        }

        if ( $task_data['status'] === 'completed' ) {
            $results = $task_data['results'] ?? [];
            
            // Set results in transient for history/reports like the old flow
            $user_id = $task_data['user_id'] ?? get_current_user_id();
            $url = $task_data['url'] ?? '';
            $hash = md5( $url );
            set_transient( 'baloa_structure_auditor_seo_rep_' . $user_id . '_' . $hash, $results, 2 * HOUR_IN_SECONDS );

            $results['wordpress_data'] = self::detect_wordpress_and_get_posts( $url, $task_data['html'] ?? '' );
            
            // History saving
            $post_id = $task_data['post_id'] ?? 0;
            if ( $post_id <= 0 && ! empty( $url ) && function_exists( 'url_to_postid' ) ) {
                $post_id = (int) url_to_postid( $url );
            }
            if ( class_exists( '\BaloaStructureAuditorSEO\Services\HistoryService' ) ) {
                \BaloaStructureAuditorSEO\Services\HistoryService::save_snapshot_data( $post_id, (string) $url, $results, (string) ( $task_data['keyword'] ?? '' ) );
            }
            if ( $post_id > 0 ) {
                $results['post_id']  = $post_id;
                $results['edit_url'] = get_edit_post_link( $post_id, 'raw' );
            }

            // Cleanup task
            delete_transient( $transient_key );

            wp_send_json_success( \BaloaStructureAuditorSEO\Core\Evidence::strip( $results ) );
        }

        wp_send_json_error( [ 'message' => __( 'Estado de tarea desconocido.', 'baloa-structure-auditor-seo' ) ] );
    }

    /**
     * AJAX handler to fetch URLs from a sitemap (PRO).
     *
     * @return void
     */
    public static function fetch_sitemap(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_premium_request();

        if ( ! self::check_rate_limit( 'sitemap', 10, 60 ) ) {
            wp_send_json_error( [ 'message' => __( 'Demasiadas solicitudes. Espera un minuto.', 'baloa-structure-auditor-seo' ) ], 429 );
        }

        $url     = isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '';
        if ( ! $url ) {
            wp_send_json_error( [ 'message' => __( 'URL invalida o ausente.', 'baloa-structure-auditor-seo' ) ] );
        }

        if ( ! class_exists( '\BaloaStructureAuditorSEO\Pro\Services\SitemapReader' ) ) {
            wp_send_json_error( [ 'message' => __( 'La lectura de sitemaps XML requiere la versión PRO.', 'baloa-structure-auditor-seo' ) ] );
        }

        $result = \BaloaStructureAuditorSEO\Pro\Services\SitemapReader::discover( $url );

        if ( $result['error'] ) {
            wp_send_json_error( [ 'message' => $result['error'] ] );
        }

        wp_send_json_success( $result );
    }

    /**
     * AJAX handler to discover local post/page resources or external sitemaps.
     *
     * @return void
     */
    public static function discover_resources(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        $scope = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'single';
        if ( $scope === 'sitemap' ) {
            self::verify_premium_request();
        } else {
            self::verify_request();
        }

        if ( ! self::check_rate_limit( 'discover_resources', 20, 60 ) ) {
            wp_send_json_error( [ 'message' => __( 'Demasiadas solicitudes. Espera un momento.', 'baloa-structure-auditor-seo' ) ], 429 );
        }

        $url   = isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '';

        if ( $scope === 'sitemap' ) {
            if ( ! $url ) {
                wp_send_json_error( [ 'message' => __( 'URL inválida o ausente.', 'baloa-structure-auditor-seo' ) ] );
            }
            if ( ! class_exists( '\BaloaStructureAuditorSEO\Pro\Services\SitemapReader' ) ) {
                wp_send_json_error( [ 'message' => __( 'La lectura de sitemaps XML requiere la versión PRO.', 'baloa-structure-auditor-seo' ) ] );
            }
            $result = \BaloaStructureAuditorSEO\Pro\Services\SitemapReader::discover( $url );
            if ( $result['error'] ) {
                wp_send_json_error( [ 'message' => $result['error'] ] );
            }
            wp_send_json_success( $result );
            return;
        }

        if ( in_array( $scope, [ 'posts', 'pages' ], true ) ) {
            $post_type = $scope === 'posts' ? 'post' : 'page';
            
            $cache_key = 'baloa_structure_auditor_seo_disc_' . $post_type;
            $cached    = get_transient( $cache_key );
            if ( is_array( $cached ) ) {
                wp_send_json_success( [ 'urls' => $cached, 'count' => count( $cached ), 'error' => null ] );
                return;
            }

            $args = [
                'post_type'      => $post_type,
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ];

            $posts = get_posts( $args );
            $urls  = [];

            foreach ( $posts as $p ) {
                $permalink = get_permalink( $p->ID );
                if ( $permalink ) {
                    $urls[] = [
                        'url'     => esc_url_raw( $permalink ),
                        'lastmod' => get_the_modified_date( 'Y-m-d H:i:s', $p->ID ),
                        'title'   => get_the_title( $p->ID ),
                    ];
                }
            }

            set_transient( $cache_key, $urls, 900 );
            wp_send_json_success( [ 'urls' => $urls, 'count' => count( $urls ), 'error' => null ] );
            return;
        }

        wp_send_json_error( [ 'message' => __( 'Alcance de escaneo inválido.', 'baloa-structure-auditor-seo' ) ] );
    }

    /**
     * Private helper to detect if target is WordPress and fetch posts/pages.
     */
    private static function detect_wordpress_and_get_posts( string $url, string $html ): array {
        $data = [ 'is_wordpress' => false, 'is_local' => false, 'posts' => [], 'pages' => [] ];
        $target_host = wp_parse_url( $url, PHP_URL_HOST );

        if ( wp_parse_url( home_url(), PHP_URL_HOST ) === $target_host ) {
            return self::get_local_wordpress_data( $data );
        }

        $data['is_wordpress'] = self::detect_remote_wordpress( $url, $html );

        if ( $data['is_wordpress'] && $target_host ) {
            $data = self::get_remote_wordpress_data( $data, $url, $target_host );
        }

        return $data;
    }

    private static function get_local_wordpress_data( array $data ): array {
        $data['is_wordpress'] = true;
        $data['is_local']     = true;
        $data['posts']        = self::fetch_local_post_type( 'post' );
        $data['pages']        = self::fetch_local_post_type( 'page' );
        return $data;
    }

    private static function fetch_local_post_type( string $post_type ): array {
        $items = get_posts( [ 'numberposts' => 3, 'post_type' => $post_type, 'post_status' => 'publish' ] );
        $result = [];
        if ( ! is_array( $items ) ) {
            return $result;
        }
        foreach ( $items as $item ) {
            $result[] = [ 'id' => $item->ID, 'title' => get_the_title( $item ), 'url' => get_permalink( $item ) ];
        }
        return $result;
    }

    private static function detect_remote_wordpress( string $url, string $html ): bool {
        if ( str_contains( $html, '<meta name="generator" content="WordPress' ) ) {
            return true;
        }
        if ( str_contains( $html, '/wp-content/' ) || str_contains( $html, '/wp-includes/' ) ) {
            return true;
        }
        $api_url  = rtrim( $url, '/' ) . '/wp-json/wp/v2/posts';
        $response = FetcherService::safe_remote_head( $api_url, \BaloaStructureAuditorSEO\Core\Http::args( [ 'timeout' => 1.5 ] ) );
        return ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200;
    }

    private static function get_remote_wordpress_data( array $data, string $url, string $target_host ): array {
        $transient_key = 'baloa_structure_auditor_seo_wp_ext_' . md5( $target_host );
        $cached = get_transient( $transient_key );

        if ( is_array( $cached ) ) {
            $data['posts'] = $cached['posts'] ?? [];
            $data['pages'] = $cached['pages'] ?? [];
            return $data;
        }

        $data['posts'] = self::fetch_remote_post_type( $url, 'posts' );
        $data['pages'] = self::fetch_remote_post_type( $url, 'pages' );

        set_transient( $transient_key, [ 'posts' => $data['posts'], 'pages' => $data['pages'] ], HOUR_IN_SECONDS );

        return $data;
    }

    private static function fetch_remote_post_type( string $url, string $type ): array {
        $rest_url = rtrim( $url, '/' ) . '/wp-json/wp/v2/' . $type . '?per_page=3&_fields=id,title,link';
        $response = FetcherService::safe_remote_get( $rest_url, \BaloaStructureAuditorSEO\Core\Http::args( [ 'timeout' => 2.0 ] ) );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return [];
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $result = [];
        if ( ! is_array( $body ) ) {
            return $result;
        }
        foreach ( $body as $item ) {
            $title    = is_array( $item['title'] ) ? ( $item['title']['rendered'] ?? '' ) : ( $item['title'] ?? '' );
            $result[] = [ 'id' => $item['id'] ?? 0, 'title' => html_entity_decode( $title ), 'url' => $item['link'] ?? '' ];
        }
        return $result;
    }

    /**
     * AJAX endpoint to return the latest published posts and pages.
     */
    public static function get_content_items(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $posts_raw = get_posts( [
            'numberposts' => 15,
            'post_status' => 'publish',
            'orderby'     => 'date',
            'order'       => 'DESC',
        ] );

        $pages_raw = get_pages( [
            'number'      => 15,
            'post_status' => 'publish',
            'sort_column' => 'post_date',
            'sort_order'  => 'DESC',
        ] );

        $posts = array_map( function( $p ) {
            return [
                'id'    => $p->ID,
                'title' => get_the_title( $p ),
                'url'   => get_permalink( $p ),
                'type'  => 'post',
                'date'  => get_the_date( 'd M Y', $p ),
            ];
        }, $posts_raw );

        $pages = array_map( function( $p ) {
            return [
                'id'    => $p->ID,
                'title' => get_the_title( $p ),
                'url'   => get_permalink( $p ),
                'type'  => 'page',
                'date'  => get_the_date( 'd M Y', $p ),
            ];
        }, $pages_raw );

        wp_send_json_success( [
            'posts' => $posts,
            'pages' => $pages,
        ] );
    }

    /**
     * AJAX endpoint to run a lightweight, instant scan exclusively for SEO Structure module.
     */
    public static function scan_structure_only(): void {
        check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
        self::verify_request();

        $url     = isset( $_POST['url'] ) ? self::sanitize_url( esc_url_raw( wp_unslash( $_POST['url'] ) ) ) : '';
        $post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

        if ( $post_id > 0 && ! current_user_can( 'read_post', $post_id ) ) {
            wp_send_json_error( [ 'message' => __( 'No tienes permisos para acceder a este contenido.', 'baloa-structure-auditor-seo' ) ], 403 );
        }

        if ( ! $url && $post_id > 0 ) {
            $url = get_permalink( $post_id ) ?: '';
        }

        if ( ! $url ) {
            wp_send_json_error( [ 'message' => __( 'URL inválida o no encontrada.', 'baloa-structure-auditor-seo' ) ] );
        }

        $html = self::resolve_post_html( $post_id, $url );
        if ( empty( $html ) ) {
            wp_send_json_error( [ 'message' => __( 'No se pudo obtener el contenido HTML de la página.', 'baloa-structure-auditor-seo' ) ] );
        }

        $context = new \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext( $html, $url );
        $is_premium = \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium();
        $inspector_class = ( $is_premium && class_exists( '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\HTMLInspector' ) )
            ? '\\BaloaStructureAuditorSEO\\Pro\\Analyzers\\HTMLInspector'
            : '\\BaloaStructureAuditorSEO\\Free\\Analyzers\\HTMLInspector';

        $inspector = new $inspector_class();
        $result    = $inspector->analyze( $context );

        wp_send_json_success( [
            'url'     => $url,
            'post_id' => $post_id,
            'score'   => $result->score,
            'checks'  => $result->checks,
            'details' => $result->details,
        ] );
    }

    private static function resolve_post_html( int $post_id, string $url ): string {
        if ( $post_id > 0 ) {
            if ( ! current_user_can( 'read_post', $post_id ) ) {
                return '';
            }
            $post = get_post( $post_id );
            if ( $post && ! empty( $post->post_content ) ) {
                $rendered = apply_filters( 'the_content', $post->post_content );
                return '<!DOCTYPE html><html><head><title>' . esc_html( get_the_title( $post ) ) . '</title></head><body><main><article>' . $rendered . '</article></main></body></html>';
            }
        }

        $fetch_res = FetcherService::fetch_html( $url );
        return ! empty( $fetch_res['html'] ) ? (string) $fetch_res['html'] : '';
    }
}