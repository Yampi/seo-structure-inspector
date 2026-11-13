<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Free\Analyzers\ReadabilityAnalyzer
 *
 * Analyzes content readability using Flesch-Kincaid adapted for Spanish
 * (Fernandez-Huerta), passive voice, long sentences, long paragraphs,
 * and transition word ratio.
 *
 * Migrated to BaloaStructureAuditorSEO\Core\ScoringEngine in v0.3.0.
 *
 * @package SEO_Structure_Inspector
 * @since   0.1.0
 */

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;

if ( ! defined( 'ABSPATH' ) ) exit;

class ReadabilityAnalyzer extends BaseAnalyzer {

    /**
     * Main entry point.
     *
     * @param string $html Raw HTML string.
     * @param string $url  Optional URL.
     * @param array  $context Optional context.
     * @return array Standard module result via ScoringEngine::build_result().
     */
    public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
        $dom  = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
        $text = self::extract_body_text( $dom );

        if ( empty( trim( $text ) ) ) {
            return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::error( 'No se encontro contenido de texto para analizar.' );
        }

        $sentences  = self::split_sentences( $text );
        $words      = self::split_words( $text );
        $paragraphs = self::extract_paragraphs( $dom );

        $flesch          = self::flesch_score( $text, $sentences, $words );
        $long_sentences  = self::long_sentences( $sentences );
        $passive         = self::passive_voice( $sentences );
        $long_paragraphs = self::long_paragraphs( $paragraphs );
        $transitions     = self::transition_word_ratio( $sentences );

        $details = [
            'flesch'          => $flesch,
            'flesch_label'    => self::flesch_label( $flesch ),
            'word_count'      => count( $words ),
            'sentence_count'  => count( $sentences ),
            'paragraph_count' => count( $paragraphs ),
            'samples'         => [
                'long_sentences' => array_slice( $long_sentences, 0, 3 ),
                'passive'        => array_slice( $passive, 0, 3 ),
            ],
        ];

        $checks = self::run_all_checks( $flesch, $sentences, $long_sentences, $passive, $long_paragraphs, $transitions );

        return ScoringEngine::build_result( $checks, $details );
    }

    private static function run_all_checks( int $flesch, array $sentences, array $long_sentences, array $passive, array $long_paragraphs, array $transitions ): array {
        return array_merge(
            self::check_flesch( $flesch, $long_sentences ),
            self::check_long_sentences( $sentences, $long_sentences ),
            self::check_passive_voice( $sentences, $passive ),
            self::check_long_paragraphs( $long_paragraphs ),
            self::check_transitions( $transitions )
        );
    }

    private static function check_flesch( int $flesch, array $long_sentences = [] ): array {
        $flesch_label = self::flesch_label( $flesch );
        $ctx          = [ 'score' => $flesch, 'formula' => 'Fernández-Huerta', 'samples' => array_slice( $long_sentences, 0, 3 ) ];
        $example      = self::longest_sentence_note( $long_sentences );

        if ( $flesch >= 60 ) {
            return [ [ 'id' => 'readability_flesch', 'severity' => 'pass', 'category' => 'seo', 'message' => "Legibilidad (Fernández-Huerta): {$flesch}/100 — {$flesch_label}", 'context' => $ctx ] ];
        }
        if ( $flesch >= 40 ) {
            return [ [ 'id' => 'readability_flesch', 'severity' => 'warning', 'category' => 'seo', 'message' => "Legibilidad (Fernández-Huerta) {$flesch}/100 — texto moderadamente difícil ({$flesch_label}){$example}", 'recommendation' => 'Simplifica el texto: usa oraciones más cortas, evita jerga innecesaria y prefiere vocabulario común. Un texto más legible mejora el tiempo de permanencia y es más fácil de procesar por LLMs.', 'context' => $ctx ] ];
        }
        return [ [ 'id' => 'readability_flesch', 'severity' => 'error', 'category' => 'seo', 'message' => "Legibilidad (Fernández-Huerta) {$flesch}/100 — texto muy difícil de leer ({$flesch_label}){$example}", 'recommendation' => 'El contenido es demasiado complejo. Divide oraciones largas, usa listas para información densa, y reduce el uso de palabras técnicas sin explicación. Los LLMs priorizan contenido claro y bien estructurado para sus respuestas.', 'context' => $ctx ] ];
    }

    /** ". Frase más larga: «…»" para que el usuario vea qué se midió. */
    private static function longest_sentence_note( array $long_sentences ): string {
        if ( [] === $long_sentences ) {
            return '';
        }
        usort( $long_sentences, static fn( $a, $b ) => self::word_count( $b ) <=> self::word_count( $a ) );
        $s     = (string) $long_sentences[0];
        $short = mb_strlen( $s ) > 140 ? mb_substr( $s, 0, 140 ) . '…' : $s;
        return sprintf( '. Frase más larga (%d palabras): «%s»', self::word_count( $s ), $short );
    }

    private static function check_long_sentences( array $sentences, array $long_sentences ): array {
        $long_pct = count( $sentences ) > 0 ? round( count( $long_sentences ) / count( $sentences ) * 100 ) : 0;

        if ( $long_pct <= 25 ) {
            return [ [ 'id' => 'readability_long_sentences', 'severity' => 'pass', 'category' => 'seo', 'message' => "Oraciones largas: {$long_pct}% (dentro del limite recomendado 25%)", 'context' => [ 'percent' => $long_pct ] ] ];
        }
        return [ [ 'id' => 'readability_long_sentences', 'severity' => 'warning', 'category' => 'seo', 'message' => "Oraciones largas (>20 palabras): {$long_pct}% — supera el 25% recomendado", 'recommendation' => 'Divide las oraciones largas en dos. Las oraciones cortas mejoran la legibilidad, el SEO y la probabilidad de ser usadas en featured snippets y respuestas de IA.', 'context' => [ 'percent' => $long_pct, 'samples' => array_slice( $long_sentences, 0, 2 ) ] ] ];
    }

    private static function check_passive_voice( array $sentences, array $passive ): array {
        $passive_pct = count( $sentences ) > 0 ? round( count( $passive ) / count( $sentences ) * 100 ) : 0;

        if ( $passive_pct <= 10 ) {
            return [ [ 'id' => 'readability_passive_voice', 'severity' => 'pass', 'category' => 'seo', 'message' => "Voz pasiva: {$passive_pct}% de oraciones (aceptable 10%)", 'context' => [ 'percent' => $passive_pct ] ] ];
        }
        return [ [ 'id' => 'readability_passive_voice', 'severity' => 'warning', 'category' => 'seo', 'message' => "Voz pasiva: {$passive_pct}% de oraciones — supera el 10% recomendado", 'recommendation' => 'Reescribe las oraciones en voz activa. Ejemplo: en lugar de "El artículo fue escrito por..." usa "escribió el artículo". La voz activa es más directa y fácil de procesar para lectores y LLMs.', 'context' => [ 'percent' => $passive_pct, 'samples' => array_slice( $passive, 0, 2 ) ] ] ];
    }

    private static function check_long_paragraphs( array $long_paragraphs ): array {
        $long_p_count = count( $long_paragraphs );

        if ( $long_p_count === 0 ) {
            return [ [ 'id' => 'readability_long_paragraphs', 'severity' => 'pass', 'category' => 'seo', 'message' => 'Sin parrafos excesivamente largos (>150 palabras)' ] ];
        }
        return [ [ 'id' => 'readability_long_paragraphs', 'severity' => 'warning', 'category' => 'geo', 'message' => "{$long_p_count} párrafo(s) con más de 150 palabras", 'recommendation' => 'Divide los párrafos largos en bloques más pequeños. Los LLMs extraen mejor la información de párrafos de 40-80 palabras. Los párrafos cortos también mejoran la chunkability del contenido para AI Overviews.', 'context' => [ 'count' => $long_p_count ] ] ];
    }

    private static function check_transitions( array $transitions ): array {
        $trans_pct = $transitions['ratio'];

        if ( $trans_pct >= 30 ) {
            return [ [ 'id' => 'readability_transitions', 'severity' => 'pass', 'category' => 'seo', 'message' => "Palabras de transicion: {$trans_pct}% de oraciones (buen flujo de lectura)", 'context' => [ 'percent' => $trans_pct ] ] ];
        }
        return [ [ 'id' => 'readability_transitions', 'severity' => 'warning', 'category' => 'seo', 'message' => "Palabras de transición: {$trans_pct}% de oraciones — por debajo del 30% recomendado", 'recommendation' => 'Agrega conectores: "sin embargo", "además", "por lo tanto", "en consecuencia", "por ejemplo". Mejoran la cohesión del texto y facilitan la lectura secuencial por parte de los LLMs.', 'context' => [ 'percent' => $trans_pct ] ] ];
    }

    /** Elementos de bloque: su final cierra una frase aunque no lleve punto (menús, botones, reseñas). */
    private const BLOCK_TAGS = [ 'p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'th', 'div', 'br', 'section', 'article', 'blockquote', 'dt', 'dd', 'figcaption', 'button', 'label', 'option', 'tr', 'ul', 'ol', 'table', 'form', 'main' ];

    /**
     * Texto de contenido con un salto de línea al final de cada bloque.
     * Excluye script, style, navegación, cabecera, pie, aside y lo oculto con aria-hidden.
     */
    private static function extract_body_text( \DOMDocument $dom ): string {
        $remove_tags = [ 'script', 'style', 'noscript', 'template', 'nav', 'header', 'footer', 'aside' ];
        foreach ( $remove_tags as $tag ) {
            $nodes     = $dom->getElementsByTagName( $tag );
            $to_remove = [];
            foreach ( $nodes as $node ) $to_remove[] = $node;
            foreach ( $to_remove as $node ) $node->parentNode?->removeChild( $node );
        }
        $xpath  = new \DOMXPath( $dom );
        $hidden = [];
        foreach ( $xpath->query( '//*[@aria-hidden="true"]' ) ?: [] as $node ) $hidden[] = $node;
        foreach ( $hidden as $node ) $node->parentNode?->removeChild( $node );

        foreach ( self::BLOCK_TAGS as $tag ) {
            $blocks = [];
            foreach ( $dom->getElementsByTagName( $tag ) as $node ) $blocks[] = $node;
            foreach ( $blocks as $node ) {
                if ( 'br' === $tag ) {
                    $node->parentNode?->insertBefore( $dom->createTextNode( "\n" ), $node );
                } else {
                    $node->appendChild( $dom->createTextNode( "\n" ) );
                }
            }
        }
        $body = $dom->getElementsByTagName( 'body' )->item(0);
        $text = $body ? $body->textContent : $dom->textContent;
        $text = (string) preg_replace( '/[^\S\n]+/u', ' ', $text );
        return trim( (string) preg_replace( '/\s*\n\s*/u', "\n", $text ) );
    }

    /** Número de palabras con soporte de tildes y eñes (str_word_count parte "más" en dos). */
    private static function word_count( string $text ): int {
        return (int) preg_match_all( '/[\p{L}\p{N}]+/u', $text );
    }

    private static function extract_paragraphs( \DOMDocument $dom ): array {
        $nodes      = $dom->getElementsByTagName( 'p' );
        $paragraphs = [];
        foreach ( $nodes as $node ) {
            $t = trim( $node->textContent );
            if ( strlen( $t ) > 20 ) $paragraphs[] = $t;
        }
        return $paragraphs;
    }

    private static function split_sentences( string $text ): array {
        $sentences = preg_split( '/(?<=[.!?…])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
        return array_values( array_filter( $sentences, fn( $s ) => self::word_count( $s ) > 2 ) );
    }

    private static function split_words( string $text ): array {
        preg_match_all( '/\b\w+\b/u', mb_strtolower( $text ), $matches );
        return $matches[0];
    }

    /**
     * Sílabas en español aproximadas por núcleos vocálicos: los diptongos (vocal débil + otra)
     * cuentan como una sílaba; dos vocales fuertes seguidas o una débil con tilde (í, ú) forman hiato.
     */
    public static function count_syllables( string $word ): int {
        $word = mb_strtolower( $word );
        if ( ! preg_match_all( '/[aeiouáéíóúü]+/u', $word, $groups ) ) {
            return 1;
        }
        $strong = [ 'a', 'e', 'o', 'á', 'é', 'ó', 'í', 'ú' ];
        $count  = 0;
        foreach ( $groups[0] as $group ) {
            $chars = mb_str_split( $group );
            $count++;
            for ( $i = 1, $n = count( $chars ); $i < $n; $i++ ) {
                if ( in_array( $chars[ $i - 1 ], $strong, true ) && in_array( $chars[ $i ], $strong, true ) ) {
                    $count++;
                }
            }
        }
        return max( 1, $count );
    }

    private static function flesch_score( string $text, array $sentences, array $words ): int {
        $word_count     = count( $words );
        $sentence_count = count( $sentences );

        if ( $word_count === 0 || $sentence_count === 0 ) return 0;

        $syllable_count = 0;
        foreach ( $words as $word ) {
            $syllable_count += self::count_syllables( $word );
        }

        $asl   = $word_count / $sentence_count;
        $asw   = $syllable_count / $word_count;
        $score = 206.84 - ( 60.1 * $asw ) - ( 1.02 * $asl );

        return (int) max( 0, min( 100, round( $score ) ) );
    }

    private static function flesch_label( int $score ): string {
        return match( true ) {
            $score >= 90 => 'Muy fácil',
            $score >= 80 => 'Fácil',
            $score >= 70 => 'Bastante fácil',
            $score >= 60 => 'Normal',
            $score >= 50 => 'Bastante difícil',
            $score >= 30 => 'Difícil',
            default      => 'Muy difícil',
        };
    }

    private static function long_sentences( array $sentences ): array {
        return array_values( array_filter( $sentences, fn( $s ) => self::word_count( $s ) > 20 ) );
    }

    private static function passive_voice( array $sentences ): array {
        $pattern = '/\b(fue|fueron|es|son|era|eran|sera|seran|ha sido|han sido|was|were|is|are|been|being|be)\s+\w+(ado|ido|ada|ida|ed|en)\b/iu';
        return array_values( array_filter( $sentences, fn( $s ) => preg_match( $pattern, $s ) ) );
    }

    private static function long_paragraphs( array $paragraphs ): array {
        return array_values( array_filter( $paragraphs, fn( $p ) => self::word_count( $p ) > 150 ) );
    }

    private static function transition_word_ratio( array $sentences ): array {
        $transitions = [
            'sin embargo','ademas','por lo tanto','no obstante','en consecuencia',
            'asimismo','por otro lado','en cambio','de hecho','es decir',
            'por ejemplo','en primer lugar','en segundo lugar','finalmente',
            'en conclusion','a pesar de','aunque','debido a','por eso',
            'asi que','entonces','tambien','incluso','mientras que',
            'however','furthermore','therefore','nevertheless','consequently',
            'moreover','on the other hand','in contrast','in fact','that is',
            'for example','first','second','finally','in conclusion',
            'despite','although','because','so','thus','also','even','whereas',
        ];

        $count = 0;
        foreach ( $sentences as $sentence ) {
            $lower = mb_strtolower( $sentence );
            foreach ( $transitions as $t ) {
                if ( str_contains( $lower, $t ) ) { $count++; break; }
            }
        }

        $total = count( $sentences );
        $ratio = $total > 0 ? (int) round( $count / $total * 100 ) : 0;

        return [ 'count' => $count, 'ratio' => $ratio ];
    }

	public function id(): string {
		return 'readability';
	}
}
