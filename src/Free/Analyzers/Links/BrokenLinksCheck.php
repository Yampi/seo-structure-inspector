<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\Links\BrokenLinksCheck
 *
 * Checks for broken links using HEAD requests.
 * Classifies links as ok, broken, redirect, or timeout.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers\Links;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\Http;
use BaloaStructureAuditorSEO\Services\FetcherService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BrokenLinksCheck {

	public static function check_links( array $urls, int $timeout = 5 ): array {
		if ( count( $urls ) > 1 && class_exists( '\WpOrg\Requests\Requests' ) && empty( $GLOBALS['wp_mock_http_response'] ) && empty( $GLOBALS['wp_mock_fetch_handler'] ) ) {
			return self::check_links_parallel( $urls, $timeout );
		}

		$results = [];
		foreach ( $urls as $url ) {
			$results[] = self::check_single_link( $url, $timeout );
		}
		return $results;
	}

	private static function check_links_parallel( array $urls, int $timeout ): array {
		$results  = [];
		$requests = [];
		$safe_map = [];

		foreach ( $urls as $idx => $url ) {
			if ( ! FetcherService::is_safe_remote_url( $url ) || ! FetcherService::is_dns_safe( $url ) ) {
				$results[ $idx ] = [ 'url' => $url, 'status_code' => null, 'type' => 'broken', 'error' => __( 'URL not allowed (SSRF protection)', 'baloa-structure-auditor-seo' ) ];
				continue;
			}
			$requests[ $idx ] = [
				'url'     => $url,
				'type'    => 'HEAD',
				'headers' => [ 'User-Agent' => 'Baloa-Structure-Auditor-SEO/1.0' ],
			];
			$safe_map[ $idx ] = $url;
		}

		if ( ! empty( $requests ) ) {
			$responses = \WpOrg\Requests\Requests::request_multiple( $requests, [
				'timeout'          => min( $timeout, 4 ),
				'follow_redirects' => false,
				'redirects'        => 0,
			] );

			foreach ( $safe_map as $idx => $url ) {
				$resp = $responses[ $idx ] ?? null;
				if ( $resp instanceof \WpOrg\Requests\Response ) {
					$status = (int) $resp->status_code;
					if ( $status >= 400 ) {
						$results[ $idx ] = self::check_single_link( $url, min( $timeout, 4 ) );
						continue;
					}
					$loc = is_object( $resp->headers ) && isset( $resp->headers['location'] ) ? (string) $resp->headers['location'] : '';
					$results[ $idx ] = [
						'url'         => $url,
						'status_code' => $status,
						'type'        => self::classify_status( $url, $status ),
						'location'    => self::absolute_location( $url, trim( $loc ) ),
					];
				} else {
					$err  = ( $resp instanceof \Throwable ) ? $resp->getMessage() : __( 'no response', 'baloa-structure-auditor-seo' );
					$type = str_contains( strtolower( $err ), 'timed out' ) ? 'timeout' : 'broken';
					$results[ $idx ] = [ 'url' => $url, 'status_code' => null, 'type' => $type, 'error' => $err ];
				}
			}
		}

		ksort( $results );
		return array_values( $results );
	}

	private static function check_single_link( string $url, int $timeout ): array {
		if ( ! FetcherService::is_safe_remote_url( $url ) || ! FetcherService::is_dns_safe( $url ) ) {
			return [ 'url' => $url, 'status_code' => null, 'type' => 'broken', 'error' => __( 'URL not allowed (SSRF protection)', 'baloa-structure-auditor-seo' ) ];
		}

		$response = wp_remote_head( $url, Http::args( [ 'timeout' => $timeout, 'redirection' => 0 ] ) );

		// Muchos servidores (LinkedIn, Instagram, CDNs) rechazan HEAD: se repite con un GET corto antes de juzgar.
		if ( ! is_wp_error( $response ) && (int) wp_remote_retrieve_response_code( $response ) >= 400 ) {
			$response = wp_remote_get( $url, Http::args( [ 'timeout' => $timeout, 'limit_response_size' => 2048, 'redirection' => 0 ] ) );
		}

		if ( is_wp_error( $response ) ) {
			$err = $response->get_error_message();
			$type = ( str_contains( $err, 'timed out' ) ) ? 'timeout' : 'broken';
			return [ 'url' => $url, 'status_code' => null, 'type' => $type, 'error' => $err ];
		}

		$status   = (int) wp_remote_retrieve_response_code( $response );
		$location = wp_remote_retrieve_header( $response, 'location' );
		$location = is_array( $location ) ? (string) end( $location ) : (string) $location;
		return [ 'url' => $url, 'status_code' => $status, 'type' => self::classify_status( $url, $status ), 'location' => self::absolute_location( $url, trim( $location ) ) ];
	}

	/** Location relativa ("/ruta", "//host/ruta") resuelta contra la URL pedida. */
	private static function absolute_location( string $url, string $location ): string {
		if ( '' === $location || preg_match( '#^[a-z][a-z0-9+.-]*://#i', $location ) ) {
			return $location;
		}
		$scheme = (string) wp_parse_url( $url, PHP_URL_SCHEME );
		if ( str_starts_with( $location, '//' ) ) {
			return "{$scheme}:{$location}";
		}
		$origin = $scheme . '://' . (string) wp_parse_url( $url, PHP_URL_HOST );
		$port   = wp_parse_url( $url, PHP_URL_PORT );
		$origin .= $port ? ":{$port}" : '';
		if ( str_starts_with( $location, '/' ) ) {
			return $origin . $location;
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		return $origin . substr( $path, 0, (int) strrpos( '/' . ltrim( $path, '/' ), '/' ) ) . '/' . $location;
	}

	/** Acortadores y enlaces de servicio: su redirección es parte de cómo funcionan. */
	private const SERVICE_REDIRECT_HOSTS = [ 'wa.me', 'api.whatsapp.com', 'maps.app.goo.gl', 'g.page', 'goo.gl', 'bit.ly', 't.co' ];

	/** Cambios de dominio conocidos: el enlace debe apuntar ya al dominio nuevo. */
	private const MOVED_HOSTS = [ 'twitter.com' => 'x.com' ];

	private static function bare_host( string $url ): string {
		return (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	}

	/**
	 * true si la redirección se evita actualizando el enlace: mismo sitio con otro esquema, www o barra
	 * final (o con otra ruta del mismo dominio), o un cambio de dominio conocido (twitter.com → x.com).
	 * Acortadores, enlaces de servicio y saltos a otro dominio no listado son inevitables.
	 */
	public static function is_avoidable_redirect( string $url, string $location ): bool {
		$from = self::bare_host( $url );
		if ( in_array( $from, self::SERVICE_REDIRECT_HOSTS, true ) ) {
			return false;
		}
		// Sin cabecera Location no se puede demostrar que el destino sea el mismo: no se marca.
		if ( '' === $location ) {
			return false;
		}
		// Redes que mandan a su login o a un aviso de cookies a quien no tiene sesión: el enlace ya es el bueno.
		if ( self::is_login_wall( $location ) ) {
			return false;
		}
		$to = self::bare_host( $location );
		if ( '' === $to || $to === $from ) {
			return true;
		}
		return ( self::MOVED_HOSTS[ $from ] ?? '' ) === $to;
	}

	/**
	 * Clasifica un código HTTP. Los rechazos anti-bot (401, 403, 429, 999) y cualquier 4xx de redes
	 * sociales conocidas no prueban que el enlace esté roto: se marcan como "no verificable".
	 */
	public static function classify_status( string $url, int $status ): string {
		if ( $status >= 200 && $status < 300 ) {
			return 'ok';
		}
		if ( $status >= 300 && $status < 400 ) {
			return 'redirect';
		}
		if ( in_array( $status, [ 401, 403, 429, 999 ], true ) ) {
			return 'unverifiable';
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$host = (string) preg_replace( '/^www\./', '', $host );
		if ( $status < 500 && in_array( $host, self::BOT_HOSTILE_HOSTS, true ) ) {
			return 'unverifiable';
		}
		return 'broken';
	}

	/** true si el destino es una pantalla de inicio de sesión o de consentimiento (Facebook, Instagram, LinkedIn…). */
	private static function is_login_wall( string $location ): bool {
		$path = strtolower( (string) wp_parse_url( $location, PHP_URL_PATH ) );
		return (bool) preg_match( '#/(login|accounts/login|authwall|checkpoint|consent|signin|uas/login)(/|\.php|$)#', $path );
	}

	/** Dominios que responden con errores a peticiones automáticas aunque la página exista. */
	private const BOT_HOSTILE_HOSTS = [ 'linkedin.com', 'instagram.com', 'facebook.com', 'x.com', 'twitter.com', 'tiktok.com' ];

	/**
	 * "url (código)" de los primeros enlaces, para que el mensaje diga cuáles fallan.
	 */
	private static function describe( array $items, int $max = 3 ): string {
		$out = [];
		foreach ( array_slice( $items, 0, $max ) as $r ) {
			$code  = $r['status_code'] ?? null;
			$out[] = ( $r['url'] ?? '' ) . ' (' . ( null !== $code ? (string) $code : ( (string) ( $r['error'] ?? __( 'no response', 'baloa-structure-auditor-seo' ) ) ) ) . ')';
		}
		$rest = count( $items ) - count( $out );
		return implode( ', ', $out ) . ( $rest > 0 ? sprintf( __( ' and %s more', 'baloa-structure-auditor-seo' ), $rest ) : '' );
	}

	/** Una fila por enlace con el código que devolvió o el error. */
	private static function link_rows( array $items ): array {
		return array_map( static fn( array $r ): array => Evidence::text_row( (string) ( $r['url'] ?? '' ), null !== ( $r['status_code'] ?? null ) ? (string) $r['status_code'] : (string) ( $r['error'] ?? '' ) ), $items );
	}

	private static function redirect_rows( array $items ): array {
		return array_map( static fn( array $r ): array => Evidence::text_row( (string) ( $r['url'] ?? '' ) . ' → ' . (string) ( $r['location'] ?? '' ), (string) ( $r['status_code'] ?? '' ) ), $items );
	}

	public static function generate_checks( array $results ): array {
		$total = count( $results );
		if ( $total === 0 ) {
			return [];
		}
		$stats = self::calculate_stats( $results );
		$checks = [];

		self::add_broken_checks( $stats, $total, $results, $checks );
		self::add_redirect_checks( $stats, $total, $results, $checks );
		self::add_timeout_checks( $stats, $total, $results, $checks );
		self::add_unverifiable_checks( $stats, $total, $results, $checks );
		self::add_ok_checks( $stats, $total, $checks );

		return $checks;
	}

	private static function calculate_stats( array $results ): array {
		$stats = [ 'broken' => 0, 'redirect' => 0, 'timeout' => 0, 'unverifiable' => 0, 'ok' => 0 ];
		foreach ( $results as $r ) {
			$type = $r['type'] ?? 'broken';
			$stats[ $type ] = ( $stats[ $type ] ?? 0 ) + 1;
		}
		return $stats;
	}

	private static function add_broken_checks( array $stats, int $total, array $results, array &$checks ): void {
		if ( $stats['broken'] <= 0 ) {
			return;
		}
		$broken = array_values( array_filter( $results, fn( $r ) => ( $r['type'] ?? '' ) === 'broken' ) );
		$checks[] = [
			'id'             => 'links_broken_check',
			'severity'       => 'error',
			'category'       => 'links',
			'message'        => ( 1 === (int) $stats['broken'] ? sprintf( __( '1 broken link was found (1 of %s checked): ', 'baloa-structure-auditor-seo' ), $total ) : sprintf( __( '%1$s broken links were found (%2$s of %3$s checked): ', 'baloa-structure-auditor-seo' ), $stats['broken'], $stats['broken'], $total ) ) . self::describe( $broken ),
			'recommendation' => __( 'Broken links hurt the user experience and SEO crawling. Review and fix or remove the links that return 404, 410 or 500 errors.', 'baloa-structure-auditor-seo' ),
			'evidence'       => Evidence::rows( self::link_rows( $broken ) ),
			'context'        => [
				'broken_count' => $stats['broken'],
				'total'        => $total,
				'broken_links' => $broken,
				'items'        => $broken,
				'samples'      => $broken,
			],
		];
	}

	private static function add_redirect_checks( array $stats, int $total, array $results, array &$checks ): void {
		if ( $stats['redirect'] <= 0 ) {
			return;
		}
		$redirects = array_values( array_filter( $results, fn( $r ) => ( $r['type'] ?? '' ) === 'redirect' ) );
		$avoidable = array_values( array_filter( $redirects, fn( $r ) => self::is_avoidable_redirect( (string) ( $r['url'] ?? '' ), (string) ( $r['location'] ?? '' ) ) ) );
		$context   = [
			'redirect_count'  => $stats['redirect'],
			'avoidable_count' => count( $avoidable ),
			'total'           => $total,
			'items'           => $redirects,
			'samples'         => $redirects,
		];

		if ( [] === $avoidable ) {
			$checks[] = [
				'id'             => 'links_redirect_check',
				'severity'       => 'info',
				'category'       => 'links',
				'evidence'       => Evidence::rows( self::redirect_rows( $redirects ) ),
				'message'        => sprintf( __( '%s link(s) redirect, but that is normal for URL shorteners and WhatsApp/Maps links: ', 'baloa-structure-auditor-seo' ), $stats['redirect'] ) . self::describe( $redirects ),
				'recommendation' => __( 'There is no need to change them: the service redirects to its destination by design.', 'baloa-structure-auditor-seo' ),
				'context'        => $context,
			];
			return;
		}

		$pairs = array_map( fn( $r ) => ( $r['url'] ?? '' ) . ' → ' . ( '' !== (string) ( $r['location'] ?? '' ) ? $r['location'] : __( 'destination not given', 'baloa-structure-auditor-seo' ) ), array_slice( $avoidable, 0, 3 ) );
		$rest  = count( $avoidable ) - count( $pairs );
		$context['items']   = $avoidable;
		$context['samples'] = $avoidable;
		$checks[] = [
			'id'             => 'links_redirect_check',
			'severity'       => 'warning',
			'category'       => 'links',
			'evidence'       => Evidence::rows( self::redirect_rows( $avoidable ) ),
			'message'        => sprintf( __( '%d link(s) go through an avoidable redirect: %s%s. Update the link to the final URL.', 'baloa-structure-auditor-seo' ), count( $avoidable ), implode( ', ', $pairs ), $rest > 0 ? sprintf( __( ' and %s more', 'baloa-structure-auditor-seo' ), $rest ) : '' ),
			'recommendation' => __( 'Unnecessary redirects slow down loading and dilute authority: update the link to the final URL.', 'baloa-structure-auditor-seo' ),
			'context'        => $context,
		];
	}

	private static function add_timeout_checks( array $stats, int $total, array $results, array &$checks ): void {
		if ( $stats['timeout'] <= 0 ) {
			return;
		}
		$timeouts = array_values( array_filter( $results, fn( $r ) => ( $r['type'] ?? '' ) === 'timeout' ) );
		$checks[] = [
			'id'             => 'links_timeout_check',
			'severity'       => 'warning',
			'category'       => 'links',
			'message'        => sprintf( __( '%1$s links timed out (%2$s/%3$s): ', 'baloa-structure-auditor-seo' ), $stats['timeout'], $stats['timeout'], $total ) . self::describe( $timeouts ),
			'recommendation' => __( 'Links that do not respond may indicate slow or down servers. Check these links regularly.', 'baloa-structure-auditor-seo' ),
			'evidence'       => Evidence::rows( self::link_rows( $timeouts ) ),
			'context'        => [
				'timeout_count' => $stats['timeout'],
				'total'         => $total,
				'items'         => $timeouts,
				'samples'       => $timeouts,
			],
		];
	}

	private static function add_unverifiable_checks( array $stats, int $total, array $results, array &$checks ): void {
		if ( $stats['unverifiable'] <= 0 ) {
			return;
		}
		$items = array_values( array_filter( $results, fn( $r ) => ( $r['type'] ?? '' ) === 'unverifiable' ) );
		$checks[] = [
			'id'             => 'links_unverifiable_check',
			'severity'       => 'info',
			'category'       => 'links',
			'message'        => sprintf( __( '%s link(s) could not be verified because the site rejects automated checks: ', 'baloa-structure-auditor-seo' ), $stats['unverifiable'] ) . self::describe( $items ),
			'recommendation' => __( 'It is not an error on your page. Open them in your browser if you want to confirm they still work.', 'baloa-structure-auditor-seo' ),
			'evidence'       => Evidence::rows( self::link_rows( $items ) ),
			'context'        => [ 'count' => $stats['unverifiable'], 'total' => $total, 'items' => $items, 'samples' => $items ],
		];
	}

	private static function add_ok_checks( array $stats, int $total, array &$checks ): void {
		// Sin rotos ni timeouts el check de enlaces rotos aprueba, aunque haya redirecciones o enlaces
		// no verificables: esos tienen su propio aviso.
		if ( $stats['broken'] === 0 && $stats['timeout'] === 0 && ( $stats['ok'] + $stats['redirect'] + $stats['unverifiable'] ) > 0 ) {
			$working = $stats['ok'] + $stats['redirect'];
			$checks[] = [
				'id'       => 'links_broken_check',
				'severity' => 'pass',
				'category' => 'links',
				'message'  => sprintf( __( 'No broken links: %1$s of %2$s respond correctly', 'baloa-structure-auditor-seo' ), $working, $total ) . ( $stats['unverifiable'] > 0 ? sprintf( __( ' and %s could not be verified', 'baloa-structure-auditor-seo' ), $stats['unverifiable'] ) : '' ) . '.',
				'context'  => [ 'ok_count' => $stats['ok'], 'redirect_count' => $stats['redirect'], 'unverifiable_count' => $stats['unverifiable'], 'total' => $total ],
			];
		}
	}
}
