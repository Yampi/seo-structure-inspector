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

use BaloaStructureAuditorSEO\Core\Http;
use BaloaStructureAuditorSEO\Services\FetcherService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BrokenLinksCheck {

	public static function check_links( array $urls, int $timeout = 5 ): array {
		$results = [];
		foreach ( $urls as $url ) {
			$results[] = self::check_single_link( $url, $timeout );
		}
		return $results;
	}

	private static function check_single_link( string $url, int $timeout ): array {
		if ( ! FetcherService::is_safe_remote_url( $url ) || ! FetcherService::is_dns_safe( $url ) ) {
			return [ 'url' => $url, 'status_code' => null, 'type' => 'broken', 'error' => 'URL no permitida (SSRF protection)' ];
		}

		$response = wp_remote_head( $url, Http::args( [ 'timeout' => $timeout ] ) );

		// Muchos servidores (LinkedIn, Instagram, CDNs) rechazan HEAD: se repite con un GET corto antes de juzgar.
		if ( ! is_wp_error( $response ) && (int) wp_remote_retrieve_response_code( $response ) >= 400 ) {
			$response = wp_remote_get( $url, Http::args( [ 'timeout' => $timeout, 'limit_response_size' => 2048 ] ) );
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
			$out[] = ( $r['url'] ?? '' ) . ' (' . ( null !== $code ? (string) $code : ( (string) ( $r['error'] ?? 'sin respuesta' ) ) ) . ')';
		}
		$rest = count( $items ) - count( $out );
		return implode( ', ', $out ) . ( $rest > 0 ? " y {$rest} más" : '' );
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
			'message'        => ( 1 === (int) $stats['broken'] ? "Se encontró 1 enlace roto (1 de {$total} revisados): " : "Se encontraron {$stats['broken']} enlaces rotos ({$stats['broken']} de {$total} revisados): " ) . self::describe( $broken ),
			'recommendation' => 'Los enlaces rotos perjudican la experiencia de usuario y el rastreo SEO. Revisa y corrige o elimina los enlaces que devuelven errores 404, 410 o 500.',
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
				'message'        => "{$stats['redirect']} enlace(s) redirigen, pero son normales en acortadores y enlaces de WhatsApp/Maps: " . self::describe( $redirects ),
				'recommendation' => 'No hace falta cambiarlos: el servicio redirige a su destino por diseño.',
				'context'        => $context,
			];
			return;
		}

		$pairs = array_map( fn( $r ) => ( $r['url'] ?? '' ) . ' → ' . ( '' !== (string) ( $r['location'] ?? '' ) ? $r['location'] : 'destino no indicado' ), array_slice( $avoidable, 0, 3 ) );
		$rest  = count( $avoidable ) - count( $pairs );
		$context['items']   = $avoidable;
		$context['samples'] = $avoidable;
		$checks[] = [
			'id'             => 'links_redirect_check',
			'severity'       => 'warning',
			'category'       => 'links',
			'message'        => sprintf( '%d enlace(s) pasan por una redirección evitable: %s%s. Actualiza el enlace a la URL final.', count( $avoidable ), implode( ', ', $pairs ), $rest > 0 ? " y {$rest} más" : '' ),
			'recommendation' => 'Las redirecciones innecesarias ralentizan la carga y diluyen la autoridad: actualiza el enlace a la URL final.',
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
			'message'        => "Se encontraron {$stats['timeout']} enlaces con timeout ({$stats['timeout']}/{$total}): " . self::describe( $timeouts ),
			'recommendation' => 'Los enlaces que no responden pueden indicar servidores lentos o caídos. Revisa estos enlaces periódicamente.',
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
			'message'        => "{$stats['unverifiable']} enlace(s) no se pudieron verificar porque el sitio rechaza las comprobaciones automáticas: " . self::describe( $items ),
			'recommendation' => 'No es un error de tu página. Ábrelos en el navegador si quieres confirmar que siguen funcionando.',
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
				'message'  => "Ningún enlace roto: {$working} de {$total} responden correctamente" . ( $stats['unverifiable'] > 0 ? " y {$stats['unverifiable']} no se pudieron verificar" : '' ) . '.',
				'context'  => [ 'ok_count' => $stats['ok'], 'redirect_count' => $stats['redirect'], 'unverifiable_count' => $stats['unverifiable'], 'total' => $total ],
			];
		}
	}
}
