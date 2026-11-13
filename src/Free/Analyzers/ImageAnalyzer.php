<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\ImageAnalyzer
 *
 * Detailed SEO image analyzer.
 * Checks for missing alt text, empty alt text, generic filenames, lazy loading, and WebP format.
 *
 * @package SEO_Structure_Inspector
 * @since   1.0.0
 */

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ImageAnalyzer extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param string $html Raw HTML content.
     * @param string $url  Optional URL.
     * @param array  $context Optional context.
     * @return array|AnalyzerResult
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
        $dom  = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
        $data = self::collect_image_data( $dom );

        $checks  = self::run_all_checks( $data );
        $details = self::build_details( $data );

        return ScoringEngine::build_result( $checks, $details );
    }

    private static function collect_image_data( \DOMDocument $dom ): array {
        $data = [ 'total' => 0, 'all' => [], 'no_alt' => [], 'empty_alt' => [], 'generic_names' => [], 'no_lazy' => [], 'non_webp' => [] ];
        $imgs = $dom->getElementsByTagName( 'img' );
        $data['total'] = $imgs->length;
        $img_index = 0;

        foreach ( $imgs as $img ) {
            $src = trim( $img->getAttribute( 'src' ) );
            // La copia dentro de <noscript> es el respaldo de un plugin de carga diferida: ya se cuenta la visible.
            if ( ! $src || self::in_noscript( $img ) ) continue;
            $img_index++;

            $data['all'][] = $src;
            self::classify_alt( $img, $data );
            self::classify_filename( $src, $data );
            self::classify_loading( $img, $src, $data, $img_index );
            self::classify_format( $img, $src, $data );
        }

        return $data;
    }

    private static function classify_alt( \DOMElement $img, array &$data ): void {
        if ( ! $img->hasAttribute( 'alt' ) ) {
            $data['no_alt'][] = trim( $img->getAttribute( 'src' ) );
        } elseif ( trim( $img->getAttribute( 'alt' ) ) === '' ) {
            $data['empty_alt'][] = trim( $img->getAttribute( 'src' ) );
        }
    }

    private static function classify_filename( string $src, array &$data ): void {
        if ( self::is_generic_filename( basename( $src ) ) ) {
            $data['generic_names'][] = $src;
        }
    }

    private static function classify_loading( \DOMElement $img, string $src, array &$data, int $index = 1 ): void {
        // The first image (hero / LCP candidate above-the-fold) should not be forced to lazy load.
        if ( 1 === $index ) {
            return;
        }

        if ( self::is_lazy_or_priority( $img, $src ) ) {
            return;
        }
        if ( ! $img->hasAttribute( 'loading' ) || strtolower( trim( $img->getAttribute( 'loading' ) ) ) !== 'lazy' ) {
            $data['no_lazy'][] = $src;
        }
    }

    /**
     * true si la imagen ya se carga en diferido por JavaScript (data-src, clase lazy, marcador data:)
     * o está marcada como prioritaria (fetchpriority="high", la candidata a LCP): no le falta lazy.
     */
    private static function is_lazy_or_priority( \DOMElement $img, string $src ): bool {
        if ( 'high' === strtolower( trim( $img->getAttribute( 'fetchpriority' ) ) ) || str_starts_with( $src, 'data:' ) ) {
            return true;
        }
        foreach ( [ 'data-src', 'data-lazy-src', 'data-srcset', 'data-lazy-srcset', 'data-original' ] as $attr ) {
            if ( $img->hasAttribute( $attr ) ) {
                return true;
            }
        }
        return (bool) preg_match( '/(^|\s)(lazy|lazyload|lazyloaded|lazyloading)(\s|$)/i', $img->getAttribute( 'class' ) );
    }

    public static function in_noscript( \DOMNode $node ): bool {
        for ( $p = $node->parentNode; $p instanceof \DOMNode; $p = $p->parentNode ) {
            if ( 'noscript' === strtolower( $p->nodeName ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Imágenes JPG/PNG que conviene pasar a WebP/AVIF. Los iconos pequeños (width y height declarados
     * de 64 px o menos) apenas pesan y los SVG/GIF no se convierten: no cuentan como problema.
     */
    private static function classify_format( \DOMElement $img, string $src, array &$data ): void {
        $ext = strtolower( pathinfo( (string) wp_parse_url( $src, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, [ 'jpg', 'jpeg', 'png' ], true ) ) {
            return;
        }
        $w = (int) $img->getAttribute( 'width' );
        $h = (int) $img->getAttribute( 'height' );
        if ( $w > 0 && $h > 0 && $w <= 64 && $h <= 64 ) {
            return;
        }
        $data['non_webp'][] = $src;
    }

    private static function run_all_checks( array $data ): array {
        if ( $data['total'] === 0 ) {
            return [ [ 'id' => 'images_present', 'severity' => 'warning', 'category' => 'images', 'message' => __( 'No se detectaron imágenes en la página', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Asegúrate de agregar imágenes descriptivas para mejorar la experiencia de usuario y capturar tráfico orgánico.', 'baloa-structure-auditor-seo' ) ] ];
        }

        return array_merge(
            self::check_missing_alt( $data ),
            self::check_empty_alt( $data ),
            self::check_generic_filenames( $data ),
            self::check_lazy_loading( $data ),
            self::check_webp_format( $data ),
            self::check_alt_ok( $data )
        );
    }

    private static function check_missing_alt( array $data ): array {
        $count = count( $data['no_alt'] );
        if ( $count === 0 ) return [];
        /* translators: %d: número de imágenes sin atributo alt */
        return [ [ 'id' => 'images_missing_alt', 'severity' => 'error', 'category' => 'images', 'message' => sprintf( _n( '%d imagen sin atributo alt', '%d imágenes sin atributo alt', $count, 'baloa-structure-auditor-seo' ), $count ), 'recommendation' => __( 'Agrega texto alternativo (alt) descriptivo a todas las imágenes importantes para accesibilidad y SEO.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count, 'samples' => array_slice( $data['no_alt'], 0, 3 ) ] ] ];
    }

    private static function check_empty_alt( array $data ): array {
        $count = count( $data['empty_alt'] );
        if ( $count === 0 ) return [];
        /* translators: %d: número de imágenes con alt vacío */
        // alt="" es la forma correcta de marcar una imagen decorativa (W3C): se informa, no resta nota.
        return [ [ 'id' => 'images_empty_alt', 'severity' => 'info', 'category' => 'images', 'message' => sprintf( _n( '%d imagen con alt vacío', '%d imágenes con alt vacío', $count, 'baloa-structure-auditor-seo' ), $count ), 'recommendation' => __( 'El alt vacío (alt="") es correcto solo si la imagen es decorativa. Si aporta contexto, añade texto descriptivo.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count, 'samples' => array_slice( $data['empty_alt'], 0, 3 ) ] ] ];
    }

    private static function check_generic_filenames( array $data ): array {
        $count = count( $data['generic_names'] );
        if ( $count === 0 ) return [];
        /* translators: %d: número de imágenes con nombre de archivo genérico */
        return [ [ 'id' => 'images_generic_filename', 'severity' => 'warning', 'category' => 'images', 'message' => sprintf( _n( '%d imagen con nombre de archivo genérico', '%d imágenes con nombre de archivo genérico', $count, 'baloa-structure-auditor-seo' ), $count ), 'recommendation' => __( 'Usa nombres de archivo descriptivos con palabras clave antes de subir las imágenes.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count, 'samples' => array_slice( $data['generic_names'], 0, 3 ) ] ] ];
    }

    private static function check_lazy_loading( array $data ): array {
        $count = count( $data['no_lazy'] );
        if ( $count === 0 ) return [];
        /* translators: %d: número de imágenes sin carga diferida */
        return [ [ 'id' => 'images_missing_lazy_loading', 'severity' => 'warning', 'category' => 'images', 'message' => sprintf( _n( '%d imagen sin carga diferida (lazy loading)', '%d imágenes sin carga diferida (lazy loading)', $count, 'baloa-structure-auditor-seo' ), $count ), 'recommendation' => __( 'Agrega el atributo loading="lazy" a las imágenes debajo del pliegue inicial para mejorar la velocidad.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count, 'samples' => array_slice( $data['no_lazy'], 0, 3 ) ] ] ];
    }

    private static function check_webp_format( array $data ): array {
        $count = count( $data['non_webp'] );
        if ( $count === 0 ) return [];
        $files = array_map( static fn( $src ) => basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ), array_slice( array_values( array_unique( $data['non_webp'] ) ), 0, 3 ) );
        /* translators: 1: número de imágenes grandes en JPG/PNG, 2: hasta tres nombres de archivo */
        $message = sprintf( _n( '%1$d imagen grande no está en WebP/AVIF: %2$s', '%1$d imágenes grandes no están en WebP/AVIF, entre ellas: %2$s', $count, 'baloa-structure-auditor-seo' ), $count, implode( ', ', $files ) );
        return [ [ 'id' => 'images_webp_format', 'severity' => 'warning', 'category' => 'images', 'message' => $message, 'recommendation' => __( 'Convierte tus imágenes a WebP o AVIF para reducir el peso de carga sin perder calidad visual.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count, 'samples' => array_slice( $data['non_webp'], 0, 3 ) ] ] ];
    }

    private static function check_alt_ok( array $data ): array {
        $ok_count = $data['total'] - count( $data['no_alt'] ) - count( $data['empty_alt'] );
        if ( $ok_count <= 0 ) return [];
        /* translators: 1: número de imágenes con alt correcto, 2: total de imágenes */
        return [ [ 'id' => 'images_with_alt', 'severity' => 'pass', 'category' => 'images', 'message' => sprintf( __( '%1$d/%2$d imágenes con alt correcto', 'baloa-structure-auditor-seo' ), $ok_count, $data['total'] ), 'context' => [ 'ok' => $ok_count, 'total' => $data['total'] ] ] ];
    }

    private static function build_details( array $data ): array {
        return [
            'total'          => $data['total'],
            'noalt_count'    => count( $data['no_alt'] ),
            'emptyalt_count' => count( $data['empty_alt'] ),
            'generic_count'  => count( $data['generic_names'] ),
            'nolazy_count'   => count( $data['no_lazy'] ),
            'nonwebp_count'  => count( $data['non_webp'] ),
            'samples'        => array_slice( $data['all'], 0, 5 ),
        ];
    }

    /**
     * Check if a filename is generic.
     *
     * @param string $filename The basename of the file.
     * @return bool
     */
    private static function is_generic_filename( string $filename ): bool {
        $name = pathinfo( $filename, PATHINFO_FILENAME );
        return (bool) preg_match( '/^(image|img|pic|photo|dsc|screenshot|capture|pantalla)[-_]?\d+$/i', $name );
    }

	public function id(): string {
		return 'images';
	}
}
