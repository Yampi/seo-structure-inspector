<?php
/**
 * BaloaStructureAuditorSEO\Api\TelemetryController
 *
 * REST API handler for receiving RUM metric samples.
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Api;

use BaloaStructureAuditorSEO\Domain\Performance\MetricSample;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TelemetryController {

    /**
     * Register telemetry rest routes.
     */
    public static function register_routes(): void {
        register_rest_route( 'baloa-structure-auditor-seo/v1', '/telemetry', [
            'methods'             => 'POST',
            'callback'            => [ __CLASS__, 'receive_telemetry' ],
            'permission_callback' => '__return_true', // Public endpoint for client browsers
        ] );
    }

    /**
     * Callback to receive telemetry.
     */
    public static function receive_telemetry( \WP_REST_Request $request ): \WP_REST_Response {
        if ( ! \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'enable_telemetry', false ) ) {
            return new \WP_REST_Response( [
                'success' => false,
                'message' => 'Telemetry is disabled.',
            ], 403 );
        }

        // Parse JSON body (supports both application/json and sendBeacon text/plain fallback)
        $params = $request->get_json_params();
        if ( ! is_array( $params ) || empty( $params ) ) {
            $raw    = $request->get_body();
            $parsed = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
            $params = is_array( $parsed ) ? $parsed : null;
        }
        if ( ! is_array( $params ) ) {
            return new \WP_REST_Response( [
                'success' => false,
                'message' => 'Invalid JSON.',
            ], 400 );
        }

        $url = esc_url_raw( (string) ( $params['url'] ?? '' ) );
        $items = [];
        if ( isset( $params['metrics'] ) && is_array( $params['metrics'] ) ) {
            foreach ( array_slice( $params['metrics'], 0, 6 ) as $m ) {
                if ( is_array( $m ) ) {
                    $items[] = [
                        'name'  => sanitize_text_field( (string) ( $m['name'] ?? '' ) ),
                        'value' => floatval( $m['value'] ?? 0.0 ),
                    ];
                }
            }
        } else {
            $items[] = [
                'name'  => sanitize_text_field( (string) ( $params['name'] ?? '' ) ),
                'value' => floatval( $params['value'] ?? 0.0 ),
            ];
        }

        if ( empty( $items ) ) {
            return new \WP_REST_Response( [
                'success' => false,
                'message' => 'No metrics provided.',
            ], 400 );
        }

        try {
            $samples = [];
            foreach ( $items as $item ) {
                $samples[] = new MetricSample( $item['name'], $item['value'], $url );
            }
            if ( class_exists( '\BaloaStructureAuditorSEO\Pro\Services\TelemetryService' ) ) {
                foreach ( $samples as $sample ) {
                    \BaloaStructureAuditorSEO\Pro\Services\TelemetryService::store_sample( $sample );
                }
            }
        } catch ( \InvalidArgumentException $e ) {
            return new \WP_REST_Response( [
                'success' => false,
                'message' => $e->getMessage(),
            ], 400 );
        }

        return new \WP_REST_Response( [
            'success' => true,
        ], 200 );
    }
}
