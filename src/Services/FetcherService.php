<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Services\FetcherService
 * Handles HTML fetching with multiple strategies.
 */

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Core\Http;

if ( ! defined( 'ABSPATH' ) ) exit;

class FetcherService {

    public const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0';
    public const FALLBACK_USER_AGENT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    /**
     * @param string $url Validated URL.
     * @return array{ html: string|null, strategy: string|null, error: string|null }
     */
    public static function fetch_html( string $url ): array {
        if ( ! self::is_safe_remote_url( $url ) ) {
            return [ 'html' => null, 'strategy' => null, 'error' => 'URL no permitida por seguridad (SSRF protection).' ];
        }

        if ( ! self::is_dns_safe( $url ) ) {
            return [ 'html' => null, 'strategy' => null, 'error' => 'URL no permitida por seguridad (DNS rebinding detected).' ];
        }

        $timeout = (int) \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'timeout', 20 );
        $ua      = (string) apply_filters( 'baloa_structure_auditor_seo_fetch_user_agent', self::DEFAULT_USER_AGENT, $url );

        $response = self::execute_fetch( $url, $ua, $timeout );
        $code     = ! is_wp_error( $response ) ? (int) wp_remote_retrieve_response_code( $response ) : 0;

        if ( ! is_wp_error( $response ) && $code === 200 ) {
            $html = wp_remote_retrieve_body( $response );
            if ( ! empty( trim( $html ) ) ) {
                return [ 'html' => $html, 'strategy' => 'direct', 'error' => null ];
            }
        }

        if ( in_array( $code, [ 403, 406 ], true ) ) {
            $fallback_html = self::attempt_fallback_fetch( $url, $timeout );
            if ( $fallback_html !== null ) {
                return [ 'html' => $fallback_html, 'strategy' => 'direct_fallback', 'error' => null ];
            }
        }

        $error_msg = self::build_fetch_error_message( $response, $code );

        return [ 'html' => null, 'strategy' => null, 'error' => $error_msg ];
    }

    /**
     * @param string $url
     * @param string $user_agent
     * @param int $timeout
     * @return array<string, mixed>|\WP_Error
     */
    private static function execute_fetch( string $url, string $user_agent, int $timeout ) {
        $headers = (array) apply_filters( 'baloa_structure_auditor_seo_fetch_headers', [
            'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
            'Cache-Control'   => 'no-cache',
        ], $url );

        $args = Http::args( [
            'timeout'     => $timeout,
            'redirection' => 0,
            'user-agent'  => $user_agent,
            'headers'     => $headers,
        ] );

        $response = self::fetch_with_redirect_validation( $url, $args );
        if ( is_wp_error( $response ) ) {
            \BaloaStructureAuditorSEO\Core\Logger::error( 'Direct fetch failed: ' . $response->get_error_message() );
        }

        return $response;
    }

    private static function attempt_fallback_fetch( string $url, int $timeout ): ?string {
        $fallback_ua = (string) apply_filters(
            'baloa_structure_auditor_seo_fetch_fallback_user_agent',
            self::FALLBACK_USER_AGENT,
            $url
        );

        $fallback_res = self::execute_fetch( $url, $fallback_ua, $timeout );
        if ( is_wp_error( $fallback_res ) ) {
            return null;
        }

        $fallback_code = (int) wp_remote_retrieve_response_code( $fallback_res );
        if ( $fallback_code === 200 ) {
            $html = wp_remote_retrieve_body( $fallback_res );
            if ( ! empty( trim( $html ) ) ) {
                \BaloaStructureAuditorSEO\Core\Logger::info( "Fallback fetch succeeded for {$url} using bot user-agent." );
                return $html;
            }
        }

        return null;
    }

    public static function sanitize_manual_html( string $html ): string {
        $html = preg_replace( '/<\?php.*?\?>/si', '', $html );
        $html = preg_replace( '/<\?=.*?\?>/si', '', $html );
        $html = preg_replace( '/\s+on\w+\s*=\s*(["\']).*?\1/si', '', $html );
        $html = preg_replace( '/\s+on\w+\s*=\s*[^\s>]+/si', '', $html );
        $html = preg_replace( '/\b(href|src|action)\s*=\s*(["\'])javascript:.*?\2/si', '', $html );

        $html = preg_replace_callback(
            '/<script([^>]*)>(.*?)<\/script>/si',
            function ( $matches ) {
                $attrs = $matches[1];
                $body  = $matches[2];
                if ( stripos( $attrs, 'application/ld+json' ) !== false ) {
                    return '<script' . $attrs . '>' . $body . '</script>';
                }
                return '';
            },
            $html
        );

        return $html;
    }

    private static function build_fetch_error_message( $response, int $code ): string {
        if ( is_wp_error( $response ) ) {
            return self::humanize_wp_error( $response->get_error_message() );
        }

        if ( $code === 404 || $code === 410 ) {
            return "HTTP {$code} — la página o recurso no fue encontrado. Verifica que la URL esté escrita correctamente.";
        }

        if ( $code === 403 ) {
            return 'HTTP 403 — acceso denegado (WAF/Cloudflare). Intenta pegar el HTML manualmente.';
        }

        if ( $code === 0 ) {
            return 'No se pudo conectar con el servidor. Verifica DNS, SSL o intenta pegar el HTML manualmente.';
        }

        if ( $code >= 500 ) {
            return "HTTP {$code} — error del servidor remoto. Intenta pegar el HTML manualmente.";
        }

        return "HTTP {$code} — el servidor bloqueó la solicitud (WAF/Cloudflare). Intenta pegar el HTML manualmente.";
    }

    private static function humanize_wp_error( string $message ): string {
        $lower = strtolower( $message );

        if ( str_contains( $lower, 'timed out' ) || str_contains( $lower, 'timeout' ) ) {
            return 'Tiempo de espera agotado al obtener la URL. Intenta pegar el HTML manualmente.';
        }

        if ( str_contains( $lower, 'ssl' ) || str_contains( $lower, 'certificate' ) ) {
            return 'Error SSL al conectar. Si usas hosting compartido, contacta al administrador o pega el HTML manualmente.';
        }

        if ( str_contains( $lower, 'could not resolve' ) || str_contains( $lower, 'dns' ) ) {
            return 'Fallo de resolución DNS. Verifica la URL o pega el HTML manualmente.';
        }

        return $message . ' Intenta pegar el HTML manualmente.';
    }

    public static function is_safe_remote_url( string $url ): bool {
        $parsed = wp_parse_url( $url );
        if ( ! $parsed || ! isset( $parsed['host'] ) ) {
            return false;
        }

        $scheme = strtolower( $parsed['scheme'] ?? '' );
        if ( ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
            return false;
        }

        $host = strtolower( trim( $parsed['host'], '[]' ) );

        $localhost_patterns = [ 'localhost', '127.0.0.1', '::1', '0.0.0.0' ];
        if ( in_array( $host, $localhost_patterns, true ) ) {
            return false;
        }

        if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
            if ( filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
                return false;
            }
        }

        $blocked_hosts = [ '169.254.169.254', 'metadata.google.internal' ];
        if ( in_array( $host, $blocked_hosts, true ) ) {
            return false;
        }

        if ( str_ends_with( $host, '.local' ) || str_ends_with( $host, '.internal' ) || str_ends_with( $host, '.corp' ) ) {
            return false;
        }

        return true;
    }

    public static function is_dns_safe( string $url ): bool {
        $parsed = wp_parse_url( $url );
        if ( ! $parsed || ! isset( $parsed['host'] ) ) {
            return false;
        }

        $ips = apply_filters( 'baloa_structure_auditor_seo_dns_ips', null, $parsed['host'], $url );
        if ( ! is_array( $ips ) ) {
            $ips = gethostbynamel( $parsed['host'] );
        }
        if ( $ips === false || empty( $ips ) ) {
            return false;
        }

        foreach ( $ips as $ip ) {
            if ( $ip === '127.0.0.1' || $ip === '::1' || $ip === '0.0.0.0' ) {
                return false;
            }
            if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
                return false;
            }
            if ( $ip === '169.254.169.254' ) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>|\WP_Error
     */
    private static function fetch_with_redirect_validation( string $url, array $args ) {
        $max_redirects   = 5;
        $current_url     = $url;
        $redirect_count  = 0;

        while ( $redirect_count < $max_redirects ) {
            $response = wp_remote_get( $current_url, $args );

            if ( is_wp_error( $response ) ) {
                return $response;
            }

            $code    = (int) wp_remote_retrieve_response_code( $response );
            $headers = wp_remote_retrieve_headers( $response );

            if ( in_array( $code, [ 301, 302, 303, 307, 308 ], true ) ) {
                $location = $headers['location'] ?? $headers['Location'] ?? null;
                if ( ! $location ) {
                    return $response;
                }

                if ( ! str_starts_with( $location, 'http://' ) && ! str_starts_with( $location, 'https://' ) ) {
                    $parsed   = wp_parse_url( $current_url );
                    $location = ( $parsed['scheme'] ?? 'https' ) . '://' . ( $parsed['host'] ?? '' ) . '/' . ltrim( $location, '/' );
                }

                if ( ! self::is_safe_remote_url( $location ) ) {
                    return new \WP_Error( 'baloa_structure_auditor_seo_ssrf', 'Redirección bloqueada por seguridad (SSRF protection).' );
                }

                if ( ! self::is_dns_safe( $location ) ) {
                    return new \WP_Error( 'baloa_structure_auditor_seo_dns', 'Redirección bloqueada por seguridad (DNS rebinding detected).' );
                }

                $current_url = $location;
                $redirect_count++;
                continue;
            }

            return $response;
        }

        return new \WP_Error( 'baloa_structure_auditor_seo_redirects', 'Demasiadas redirecciones.' );
    }
}