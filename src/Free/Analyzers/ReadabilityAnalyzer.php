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

use BaloaStructureAuditorSEO\Core\Evidence;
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
            return \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult::error( __( 'No text content was found to analyze.', 'baloa-structure-auditor-seo' ) );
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
            return [ [ 'id' => 'readability_flesch', 'severity' => 'pass', 'category' => 'seo', 'message' => sprintf( __( 'Readability (Fernández-Huerta): %1$s/100 — %2$s', 'baloa-structure-auditor-seo' ), $flesch, $flesch_label ), 'context' => $ctx ] ];
        }
        if ( $flesch >= 40 ) {
            return [ [ 'id' => 'readability_flesch', 'evidence' => self::flesch_evidence( $flesch, $long_sentences ), 'severity' => 'warning', 'category' => 'seo', 'message' => sprintf( __( 'Readability (Fernández-Huerta) %1$s/100 — moderately difficult text (%2$s)%3$s', 'baloa-structure-auditor-seo' ), $flesch, $flesch_label, $example ), 'recommendation' => __( 'Simplify the text: use shorter sentences, avoid unnecessary jargon and prefer common vocabulary. More readable text improves time on page and is easier for LLMs to process.', 'baloa-structure-auditor-seo' ), 'context' => $ctx ] ];
        }
        return [ [ 'id' => 'readability_flesch', 'evidence' => self::flesch_evidence( $flesch, $long_sentences ), 'severity' => 'error', 'category' => 'seo', 'message' => sprintf( __( 'Readability (Fernández-Huerta) %1$s/100 — very difficult text to read (%2$s)%3$s', 'baloa-structure-auditor-seo' ), $flesch, $flesch_label, $example ), 'recommendation' => __( 'The content is too complex. Split long sentences, use lists for dense information and reduce unexplained technical words. LLMs prioritize clear, well-structured content for their answers.', 'baloa-structure-auditor-seo' ), 'context' => $ctx ] ];
    }

    /** Sin frases largas que señalar, la evidencia es la propia nota. */
    private static function flesch_evidence( int $flesch, array $long_sentences ): array {
        return [] !== $long_sentences ? Evidence::rows( self::sentence_rows( $long_sentences ) ) : Evidence::metric( (float) $flesch, 60, null, '/100' );
    }

    private static function sentence_rows( array $texts ): array {
        /* translators: %d: número de palabras */
        return array_map( static fn( string $text ): array => Evidence::text_row( $text, sprintf( __( '%d words', 'baloa-structure-auditor-seo' ), self::word_count( $text ) ) ), $texts );
    }

    /** ". Frase más larga: «…»" para que el usuario vea qué se midió. */
    private static function longest_sentence_note( array $long_sentences ): string {
        if ( [] === $long_sentences ) {
            return '';
        }
        usort( $long_sentences, static fn( $a, $b ) => self::word_count( $b ) <=> self::word_count( $a ) );
        $s     = (string) $long_sentences[0];
        $short = mb_strlen( $s ) > 140 ? mb_substr( $s, 0, 140 ) . '…' : $s;
        return sprintf( __( '. Longest sentence (%d words): "%s"', 'baloa-structure-auditor-seo' ), self::word_count( $s ), $short );
    }

    private static function check_long_sentences( array $sentences, array $long_sentences ): array {
        $long_pct = count( $sentences ) > 0 ? round( count( $long_sentences ) / count( $sentences ) * 100 ) : 0;

        if ( $long_pct <= 25 ) {
            return [ [ 'id' => 'readability_long_sentences', 'severity' => 'pass', 'category' => 'seo', 'message' => sprintf( __( 'Long sentences: %s%% (within the recommended limit of 25%%)', 'baloa-structure-auditor-seo' ), $long_pct ), 'context' => [ 'percent' => $long_pct ] ] ];
        }
        return [ [ 'id' => 'readability_long_sentences', 'severity' => 'warning', 'category' => 'seo', 'message' => sprintf( __( 'Long sentences (>20 words): %s%% — above the recommended 25%%', 'baloa-structure-auditor-seo' ), $long_pct ), 'recommendation' => __( 'Split long sentences in two. Short sentences improve readability, SEO and the chances of being used in featured snippets and AI answers.', 'baloa-structure-auditor-seo' ), 'context' => [ 'percent' => $long_pct, 'samples' => array_slice( $long_sentences, 0, 2 ) ], 'evidence' => Evidence::rows( self::sentence_rows( $long_sentences ) ) ] ];
    }

    private static function check_passive_voice( array $sentences, array $passive ): array {
        $passive_pct = count( $sentences ) > 0 ? round( count( $passive ) / count( $sentences ) * 100 ) : 0;

        if ( $passive_pct <= 10 ) {
            return [ [ 'id' => 'readability_passive_voice', 'severity' => 'pass', 'category' => 'seo', 'message' => sprintf( __( 'Passive voice: %s%% of sentences (acceptable 10%%)', 'baloa-structure-auditor-seo' ), $passive_pct ), 'context' => [ 'percent' => $passive_pct ] ] ];
        }
        return [ [ 'id' => 'readability_passive_voice', 'severity' => 'warning', 'category' => 'seo', 'message' => sprintf( __( 'Passive voice: %s%% of sentences — above the recommended 10%%', 'baloa-structure-auditor-seo' ), $passive_pct ), 'recommendation' => __( 'Rewrite the sentences in the active voice. Example: instead of "The article was written by..." use "wrote the article". The active voice is more direct and easier for readers and LLMs to process.', 'baloa-structure-auditor-seo' ), 'context' => [ 'percent' => $passive_pct, 'samples' => array_slice( $passive, 0, 2 ) ], 'evidence' => Evidence::rows( array_map( static fn( string $s ): array => Evidence::text_row( $s, __( 'passive voice', 'baloa-structure-auditor-seo' ) ), $passive ) ) ] ];
    }

    private static function check_long_paragraphs( array $long_paragraphs ): array {
        $long_p_count = count( $long_paragraphs );

        if ( $long_p_count === 0 ) {
            return [ [ 'id' => 'readability_long_paragraphs', 'severity' => 'pass', 'category' => 'seo', 'message' => __( 'No overly long paragraphs (>150 words)', 'baloa-structure-auditor-seo' ) ] ];
        }
        return [ [ 'id' => 'readability_long_paragraphs', 'severity' => 'warning', 'category' => 'geo', 'message' => sprintf( __( '%s paragraph(s) with more than 150 words', 'baloa-structure-auditor-seo' ), $long_p_count ), 'recommendation' => __( 'Split long paragraphs into smaller blocks. LLMs extract information better from paragraphs of 40-80 words. Short paragraphs also improve the content\'s chunkability for AI Overviews.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $long_p_count ], 'evidence' => Evidence::rows( self::sentence_rows( $long_paragraphs ) ) ] ];
    }

    private static function check_transitions( array $transitions ): array {
        $trans_pct = $transitions['ratio'];

        if ( $trans_pct >= 30 ) {
            return [ [ 'id' => 'readability_transitions', 'severity' => 'pass', 'category' => 'seo', 'message' => sprintf( __( 'Transition words: %s%% of sentences (good reading flow)', 'baloa-structure-auditor-seo' ), $trans_pct ), 'context' => [ 'percent' => $trans_pct ] ] ];
        }
        return [ [ 'id' => 'readability_transitions', 'severity' => 'warning', 'category' => 'seo', 'evidence' => Evidence::metric( (float) $trans_pct, 30, null, '%', sprintf( __( '%1$d of %2$d sentences', 'baloa-structure-auditor-seo' ), $transitions['count'], $transitions['total'] ) ), 'message' => sprintf( __( 'Transition words: %s%% of sentences — below the recommended 30%%', 'baloa-structure-auditor-seo' ), $trans_pct ), 'recommendation' => __( 'Add connectors: "however", "also", "therefore", "as a result", "for example". They improve the text\'s cohesion and make sequential reading easier for LLMs.', 'baloa-structure-auditor-seo' ), 'context' => [ 'percent' => $trans_pct ] ] ];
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
            $score >= 90 => __( 'Very easy', 'baloa-structure-auditor-seo' ),
            $score >= 80 => __( 'Easy', 'baloa-structure-auditor-seo' ),
            $score >= 70 => __( 'Fairly easy', 'baloa-structure-auditor-seo' ),
            $score >= 60 => 'Normal',
            $score >= 50 => __( 'Fairly difficult', 'baloa-structure-auditor-seo' ),
            $score >= 30 => __( 'Difficult', 'baloa-structure-auditor-seo' ),
            default      => __( 'Very difficult', 'baloa-structure-auditor-seo' ),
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
            'sin embargo','además','ademas','por lo tanto','no obstante','en consecuencia',
            'asimismo','por otro lado','en cambio','de hecho','es decir',
            'por ejemplo','en primer lugar','en segundo lugar','finalmente',
            'en conclusión','en conclusion','a pesar de','aunque','debido a','por eso',
            'así que','asi que','entonces','también','tambien','incluso','mientras que',
            'however','furthermore','therefore','nevertheless','consequently',
            'moreover','on the other hand','in contrast','in fact','that is',
            'for example','first','second','finally','in conclusion',
            'despite','although','because','so','thus','also','even','whereas',
        ];
        $pattern = '/(?<![\p{L}\p{N}])(?:' . implode( '|', array_map( static fn( string $t ): string => preg_quote( $t, '/' ), $transitions ) ) . ')(?![\p{L}\p{N}])/iu';

        $count = 0;
        foreach ( $sentences as $sentence ) {
            if ( preg_match( $pattern, $sentence ) === 1 ) {
                $count++;
            }
        }

        $total = count( $sentences );
        $ratio = $total > 0 ? (int) round( $count / $total * 100 ) : 0;

        return [ 'count' => $count, 'ratio' => $ratio, 'total' => $total ];
    }

	public function id(): string {
		return 'readability';
	}
}
