<?php
/**
 * BaloaStructureAuditorSEO\Free\Analyzers\AEOAnalyzer
 *
 * Answer Engine Optimization - Basic heuristic checks.
 *
 * @package SEO_Structure_Inspector
 * @since   2.2.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Free\Analyzers;

use BaloaStructureAuditorSEO\Core\Evidence;
use BaloaStructureAuditorSEO\Core\ScoringEngine;
use BaloaStructureAuditorSEO\Core\BaseAnalyzer;
use BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult;
use BaloaStructureAuditorSEO\Services\PageTypeDetector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AEOAnalyzer extends BaseAnalyzer {

	public function analyze( \BaloaStructureAuditorSEO\Core\DTO\AnalysisContext $context ): \BaloaStructureAuditorSEO\Core\DTO\AnalyzerResult {
		$html = $context->html;
		$url = $context->url;
		$context_array = $context->extra;
		return self::analyze_basic( $html, $url, $context_array );
	}

	public static function analyze_basic( string $html, string $url = '', array $context = [] ): AnalyzerResult {
		$dom   = \BaloaStructureAuditorSEO\Core\Utils\DOMUtils::load_dom( $html );
		$checks  = [];
		$details = [];

		$details['page_type'] = PageTypeDetector::detect( $dom, $url );
		$relaxed              = PageTypeDetector::is_home( $details['page_type'] );

		self::check_questions( $dom, $checks, $details );
		self::check_faq( $dom, $checks, $details );
		self::check_qa_pairs( $dom, $checks, $details );
		self::check_definitions( $dom, $checks, $details );
		self::check_answer_lists( $dom, $checks, $details );
		self::check_snippet_length_paragraphs( $dom, $checks, $details );
		self::check_instructional_patterns( $dom, $checks, $details );

		if ( $relaxed ) {
			$checks = self::relax_for_home( $checks, [ 'aeo_question_headings', 'aeo_qa_pairs', 'aeo_answer_lists', 'aeo_how_patterns', 'aeo_faq_schema', 'aeo_definitions', 'aeo_snippet_length' ] );
		}

		return ScoringEngine::build_result( $checks, $details );
	}

	/**
	 * En una portada los patrones de contenido informativo son una oportunidad, no un fallo:
	 * los avisos indicados pasan a info (no restan nota).
	 *
	 * @param array[]  $checks
	 * @param string[] $ids
	 * @return array[]
	 */
	protected static function relax_for_home( array $checks, array $ids ): array {
		foreach ( $checks as &$check ) {
			if ( 'warning' !== ( $check['severity'] ?? '' ) || ! in_array( $check['id'] ?? '', $ids, true ) ) {
				continue;
			}
			$check['severity']       = 'info';
			$check['recommendation'] = __( 'Opportunity: apply it on your service or blog pages. ', 'baloa-structure-auditor-seo' ) . ( $check['recommendation'] ?? '' );
			$check['context']        = array_merge( is_array( $check['context'] ?? null ) ? $check['context'] : [], [ 'page_type' => PageTypeDetector::HOME ] );
		}
		unset( $check );
		return $checks;
	}

	private static function check_questions( \DOMDocument $dom, array &$checks, array &$details ): void {
		$found = self::find_question_headings( $dom );
		$details['question_headings'] = $found;
		$count = count( $found );
		$check = [ 'id' => 'aeo_question_headings', 'category' => 'aeo' ];

		if ( $count >= 2 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s question-style heading(s) found', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count, 'items' => $found ] ] );
		} elseif ( $count === 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::rows( [ Evidence::text_row( $found[0]['text'], __( 'only one', 'baloa-structure-auditor-seo' ) ) ] ), 'message' => __( 'Only 1 question-style heading', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add more question-style headings (H2/H3 ending in ?). Each question is a chance to appear in a featured snippet or in AI answers.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'H2 or H3 headings phrased as questions', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No question-style headings', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Use H2/H3 with real questions your audience searches for. Example: "How much does… cost?", "How does… work?" or "What does… include?". It is the most direct technique for appearing in featured snippets.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function check_faq( \DOMDocument $dom, array &$checks, array &$details ): void {
		$faq = self::detect_faq_schema( $dom );
		$details['faq_schema'] = $faq;
		$check = [ 'id' => 'aeo_faq_schema', 'category' => 'aeo' ];

		$limit = __( ' Google currently limits FAQ rich results to government and health sites; even so, the markup helps search engines and AI read each question with its answer.', 'baloa-structure-auditor-seo' );

		if ( $faq['found'] ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%1$s Schema found (%2$s entries)', 'baloa-structure-auditor-seo' ), $faq['type'], $faq['count'] ), 'context' => $faq ] );
			return;
		}

		$pairs = self::find_qa_pairs( $dom );
		$count = count( $pairs );
		if ( $count >= 2 ) {
			$questions = array_slice( array_column( $pairs, 'question' ), 0, 3 );
			$checks[]  = array_merge( $check, [
				'severity'       => 'warning',
				'message'        => sprintf( __( 'The page has %s visible questions with their answers (', 'baloa-structure-auditor-seo' ), $count ) . implode( ', ', array_map( static fn( $q ) => sprintf( /* translators: %s: texto citado de la página */ __( '"%s"', 'baloa-structure-auditor-seo' ), $q ), $questions ) ) . __( ') and they are not marked up with FAQPage or QAPage Schema', 'baloa-structure-auditor-seo' ),
				'recommendation' => __( 'Mark up those questions and answers with JSON-LD @type FAQPage, using the same text shown on the page.', 'baloa-structure-auditor-seo' ) . $limit,
				'context'        => [ 'count' => $count, 'items' => $questions ],
				'evidence'       => Evidence::rows( array_map( static fn( array $pair ): array => Evidence::text_row( $pair['question'], __( 'not marked up', 'baloa-structure-auditor-seo' ) ), $pairs ) ),
			] );
			return;
		}

		$checks[] = array_merge( $check, [
			'severity'       => 'info',
			'evidence' => Evidence::missing( __( 'Visible frequently asked questions', 'baloa-structure-auditor-seo' ) ),
			'message'        => __( 'The page has no visible frequently asked questions, so it does not need FAQPage Schema', 'baloa-structure-auditor-seo' ),
			'recommendation' => __( 'If you have a frequently asked questions page, mark it up there with FAQPage.', 'baloa-structure-auditor-seo' ) . $limit,
			'context'        => [ 'count' => $count ],
		] );
	}

	private static function check_qa_pairs( \DOMDocument $dom, array &$checks, array &$details ): void {
		$pairs = self::find_qa_pairs( $dom );
		$details['qa_pairs'] = $pairs;
		$count = count( $pairs );
		$check = [ 'id' => 'aeo_qa_pairs', 'category' => 'aeo' ];

		if ( $count >= 2 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s question-answer pairs found in the DOM', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count, 'samples' => array_slice( $pairs, 0, 2 ) ] ] );
		} elseif ( $count === 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::rows( [ Evidence::text_row( $pairs[0]['question'], __( 'just one', 'baloa-structure-auditor-seo' ) ) ] ), 'message' => __( 'Only 1 question-answer pair in the DOM', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add more sections with a question heading followed by an answer paragraph. LLMs detect this pattern and use it to generate direct answers.', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'A question followed by its answer paragraph', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No clear question-answer structure in the content', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Structure sections as: H2 with a question -> paragraph with a concise answer. This pattern is the most effective for featured snippets and Google\'s AI Overviews.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function check_definitions( \DOMDocument $dom, array &$checks, array &$details ): void {
		$defs = self::find_definitions( $dom );
		$details['definitions'] = $defs;
		$count = count( $defs );
		$check = [ 'id' => 'aeo_definitions', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s defining sentence(s) found', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count, 'samples' => array_slice( $defs, 0, 2 ) ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'A sentence that defines the topic', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No direct definition sentences', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Include sentences that clearly define the topic: "X is...", "X is defined as...", "X consists of...". These are the sentences Google and LLMs use for quick definitions.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function check_answer_lists( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::find_answer_lists( $dom );
		$details['answer_lists'] = $count;
		$check = [ 'id' => 'aeo_answer_lists', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => ( 1 === $count ? __( '1 answer list found', 'baloa-structure-auditor-seo' ) : sprintf( __( '%s answer lists found', 'baloa-structure-auditor-seo' ), $count ) ) . __( ' (ul/ol after a heading)', 'baloa-structure-auditor-seo' ), 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'A list after a heading', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No answer lists (ul/ol after a heading)', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Add ordered or unordered lists after the headings. Google uses lists for list-type featured snippets.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function check_snippet_length_paragraphs( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::check_snippet_length( $dom );
		$details['snippet_ready'] = $count;
		$check = [ 'id' => 'aeo_snippet_length', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s paragraph(s) with the ideal length for a featured snippet (40-60 words)', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'A paragraph of 40 to 60 words', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No paragraph with the recommended length for a featured snippet (40-60 words)', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Write answer paragraphs of 40 to 60 words. That is the usual length of Google\'s featured snippets and makes it easier for LLMs to cite them.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function check_instructional_patterns( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::find_how_patterns( $dom );
		$check = [ 'id' => 'aeo_how_patterns', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => sprintf( __( '%s instructional pattern(s) found (how to, what is, steps)', 'baloa-structure-auditor-seo' ), $count ), 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'evidence' => Evidence::missing( __( 'Headings such as How to, What is or Steps to', 'baloa-structure-auditor-seo' ) ), 'message' => __( 'No explicit instructional patterns', 'baloa-structure-auditor-seo' ), 'recommendation' => __( 'Include headings with patterns such as "How to do X", "What is X", "Steps to X". They answer frequent informational searches and questions people ask AI.', 'baloa-structure-auditor-seo' ) ] );
		}
	}

	private static function find_question_headings( \DOMDocument $dom ): array {
		$found = [];
		foreach ( [ 'h2', 'h3', 'h4' ] as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $node ) {
				$text = trim( $node->textContent );
				if ( preg_match( '/[?]$/', $text ) || preg_match( '/^¿/u', $text ) ) {
					$found[] = [ 'tag' => $tag, 'text' => $text ];
				}
			}
		}
		return $found;
	}

	private static function detect_faq_schema( \DOMDocument $dom ): array {
		$items = \BaloaStructureAuditorSEO\Services\JsonLdExtractor::extract_from_dom( $dom );
		foreach ( $items as $data ) {
			$entries = $data['@graph'] ?? [ $data ];
			foreach ( $entries as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$entry_types = \BaloaStructureAuditorSEO\Services\JsonLdExtractor::types( $entry['@type'] ?? '' );
				$matched     = array_values( array_intersect( $entry_types, [ 'FAQPage', 'QAPage' ] ) );
				if ( ! empty( $matched ) ) {
					return [ 'found' => true, 'type' => $matched[0], 'count' => count( $entry['mainEntity'] ?? [] ) ];
				}
			}
		}
		return [ 'found' => false, 'type' => null, 'count' => 0 ];
	}

	private static function find_qa_pairs( \DOMDocument $dom ): array {
		$pairs = [];
		foreach ( [ 'h2', 'h3', 'h4' ] as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $node ) {
				$text = trim( $node->textContent );
				if ( ! ( preg_match( '/[?]$/', $text ) || preg_match( '/^¿/u', $text ) ) || self::is_cta_question( $text ) ) {
					continue;
				}
				$answer = self::get_sibling_paragraph( $node );
				if ( $answer && preg_match_all( '/[\p{L}\p{N}]+/u', $answer ) >= 10 ) {
					$pairs[] = [ 'question' => $text, 'answer' => mb_substr( $answer, 0, 120 ) ];
				}
			}
		}
		return $pairs;
	}

	/**
	 * Preguntas que invitan a actuar («¿Hablamos de tu proyecto?», «¿Qué necesita tu negocio hoy?»):
	 * son llamadas a la acción, no preguntas frecuentes con su respuesta.
	 */
	private static function is_cta_question( string $text ): bool {
		$q = mb_strtolower( trim( $text, " \t\n\r\0\x0B¿?" ) );
		return (bool) preg_match( '/^(hablamos|empezamos|comenzamos|conversamos|listos?|listas?|preparad[oa]s?|quieres|necesitas|buscas|tienes un|tienes una|te ayudamos|te interesa|qué necesita tu|qué necesitas|por qué elegirnos|por qué nosotros|y si|cómo podemos ayudarte|en qué podemos ayudarte|ready|want|need|looking for|let\'s|shall we|how can we help|why choose)\b/u', $q );
	}

	private static function get_sibling_paragraph( \DOMNode $node ): ?string {
		$current = $node;
		// Check direct sibling first, then up to 2 ancestor wrapper containers (Elementor/Divi/Bricks widgets).
		for ( $depth = 0; $depth < 3 && $current instanceof \DOMNode; $depth++ ) {
			$sibling = $current->nextSibling;
			while ( $sibling && $sibling->nodeType !== XML_ELEMENT_NODE ) {
				$sibling = $sibling->nextSibling;
			}
			if ( $sibling instanceof \DOMElement ) {
				$tag = strtolower( $sibling->nodeName );
				if ( 'p' === $tag ) {
					return trim( $sibling->textContent );
				}
				if ( in_array( $tag, [ 'div', 'section', 'article' ], true ) ) {
					$first_p = $sibling->getElementsByTagName( 'p' )->item( 0 );
					if ( $first_p instanceof \DOMElement && '' !== trim( $first_p->textContent ) ) {
						return trim( $first_p->textContent );
					}
				}
				return null;
			}
			$current = $current->parentNode;
		}
		return null;
	}

	private static function find_definitions( \DOMDocument $dom ): array {
		$patterns = [
			'/\b\w[\w\s]{2,30}?\s+(es\s+(un|una|el|la|los|las)|se\s+define\s+como|se\s+refiere\s+a|consiste\s+en)\b/iu',
			'/\b\w[\w\s]{2,30}?\s+(is\s+(a|an|the)|refers\s+to|is\s+defined\s+as)\b/iu',
		];
		$definitions = [];
		foreach ( $dom->getElementsByTagName( 'p' ) as $p ) {
			$text = trim( $p->textContent );
			foreach ( $patterns as $pattern ) {
				if ( preg_match( $pattern, $text ) ) {
					$definitions[] = mb_substr( $text, 0, 120 );
					break;
				}
			}
			if ( count( $definitions ) >= 5 ) {
				break;
			}
		}
		return $definitions;
	}

	private static function find_answer_lists( \DOMDocument $dom ): int {
		$count = 0;
		foreach ( [ 'ul', 'ol' ] as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $list ) {
				$prev = $list->previousSibling;
				while ( $prev && $prev->nodeType === XML_TEXT_NODE ) {
					$prev = $prev->previousSibling;
				}
				if ( $prev && in_array( $prev->nodeName, [ 'h1', 'h2', 'h3', 'h4', 'h5', 'p' ], true ) ) {
					$count++;
				}
			}
		}
		return $count;
	}

	private static function check_snippet_length( \DOMDocument $dom ): int {
		$count = 0;
		foreach ( $dom->getElementsByTagName( 'p' ) as $p ) {
			$words = str_word_count( trim( $p->textContent ) );
			if ( $words >= 40 && $words <= 60 ) {
				$count++;
			}
		}
		return $count;
	}

	private static function find_how_patterns( \DOMDocument $dom ): int {
		$patterns = [
			'/\b(como|cómo)\b/iu',
			'/\b(que|qué)\s+es\b/iu',
			'/\bpaso\s+\d/iu',
			'/\b(guia|guía)\b/iu',
			'/\btutorial\b/iu',
			'/\bhow\s+to\b/iu',
			'/\bwhat\s+is\b/iu',
			'/\bstep\s+\d/iu',
		];
		$count = 0;
		foreach ( [ 'h1', 'h2', 'h3', 'h4' ] as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $node ) {
				$text = mb_strtolower( trim( $node->textContent ) );
				foreach ( $patterns as $p ) {
					if ( preg_match( $p, $text ) ) {
						$count++;
						break;
					}
				}
			}
		}
		return $count;
	}

	public function id(): string {
		return 'aeo';
	}
}
