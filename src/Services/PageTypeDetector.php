<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Tipo de página con señales baratas (URL y Schema). Lo usan AEO y E-E-A-T para no exigir
 * a una portada comercial lo mismo que a un artículo.
 */
class PageTypeDetector {

    public const HOME    = 'portada';
    public const ARTICLE = 'articulo';
    public const FAQ     = 'faq';
    public const PAGE    = 'pagina';

    private const ARTICLE_TYPES = [ 'Article', 'BlogPosting', 'NewsArticle' ];

    public static function detect( \DOMDocument $dom, string $url = '' ): string {
        $types = [];
        $home  = self::is_root_url( $url ) || self::is_wp_home_body( $dom );
        foreach ( JsonLdExtractor::extract_from_dom( $dom ) as $data ) {
            $entries = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : [ $data ];
            foreach ( $entries as $entry ) {
                if ( ! is_array( $entry ) ) {
                    continue;
                }
                $entry_types = JsonLdExtractor::types( $entry['@type'] ?? '' );
                $types       = array_merge( $types, $entry_types );
                if ( [] !== array_intersect( $entry_types, [ 'WebPage', 'CollectionPage' ] ) ) {
                    $id   = is_string( $entry['@id'] ?? null ) ? explode( '#', $entry['@id'] )[0] : '';
                    $home = $home || self::is_root_url( is_string( $entry['url'] ?? null ) ? $entry['url'] : $id );
                }
            }
        }

        if ( $home ) {
            return self::HOME;
        }
        // og:type solo cuenta sin Schema: Yoast pone og:type=article en todas las páginas, también en Contacto.
        // La clase single-post del <body> la pone WordPress en cada entrada, con o sin plugin SEO.
        if ( [] !== array_intersect( $types, self::ARTICLE_TYPES ) || ( [] === $types && self::og_type( $dom ) === 'article' ) || self::is_wp_single_post( $dom ) ) {
            return self::ARTICLE;
        }
        if ( in_array( 'FAQPage', $types, true ) ) {
            return self::FAQ;
        }
        return self::PAGE;
    }

    /** Portada: no se le exigen patrones de artículo ni citas como a un contenido informativo. */
    public static function is_home( string $type ): bool {
        return self::HOME === $type;
    }

    private static function is_root_url( string $url ): bool {
        if ( '' === trim( $url ) || ! preg_match( '#^https?://#i', $url ) ) {
            return false;
        }
        $path = (string) ( wp_parse_url( $url, PHP_URL_PATH ) ?? '' );
        $is_root_path = in_array( $path, [ '', '/' ], true )
            || (bool) preg_match( '#^/[a-z]{2}(?:-[a-z]{2})?/?$#i', $path );
        if ( ! $is_root_path ) {
            return false;
        }
        $query = wp_parse_url( $url, PHP_URL_QUERY );
        if ( null === $query || '' === $query ) {
            return true;
        }
        // Allow tracking-only query params (utm_*, fbclid, gclid) on homepages.
        parse_str( (string) $query, $params );
        foreach ( array_keys( $params ) as $k ) {
            $kl = strtolower( (string) $k );
            if ( ! str_starts_with( $kl, 'utm_' ) && ! in_array( $kl, [ 'fbclid', 'gclid', 'ref' ], true ) ) {
                return false;
            }
        }
        return true;
    }

    private static function is_wp_home_body( \DOMDocument $dom ): bool {
        $body = $dom->getElementsByTagName( 'body' )->item( 0 );
        return $body instanceof \DOMElement && (bool) preg_match( '/(^|\s)(home|front-page)(\s|$)/', $body->getAttribute( 'class' ) );
    }

    private static function is_wp_single_post( \DOMDocument $dom ): bool {
        $body = $dom->getElementsByTagName( 'body' )->item( 0 );
        return $body instanceof \DOMElement && (bool) preg_match( '/(^|\s)single-post(\s|$)/', $body->getAttribute( 'class' ) );
    }

    private static function og_type( \DOMDocument $dom ): string {
        foreach ( $dom->getElementsByTagName( 'meta' ) as $meta ) {
            if ( 'og:type' === strtolower( $meta->getAttribute( 'property' ) ) ) {
                return strtolower( trim( $meta->getAttribute( 'content' ) ) );
            }
        }
        return '';
    }
}
