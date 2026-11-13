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
			$check['recommendation'] = 'Oportunidad: aplícalo en tus páginas de servicio o del blog. ' . ( $check['recommendation'] ?? '' );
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
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "{$count} heading(s) en formato pregunta detectados", 'context' => [ 'count' => $count, 'items' => $found ] ] );
		} elseif ( $count === 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Solo 1 heading en formato pregunta', 'recommendation' => 'Agrega mas headings con formato pregunta (H2/H3 terminados en ?). Cada pregunta es una oportunidad de aparecer en un featured snippet o en respuestas de IA.', 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Sin headings en formato pregunta', 'recommendation' => 'Usa H2/H3 con preguntas reales que tu audiencia busca. Ejemplo: "¿Cuánto cuesta…?", "¿Cómo funciona…?" o "¿Qué incluye…?". Es la técnica más directa para aparecer en featured snippets.' ] );
		}
	}

	private static function check_faq( \DOMDocument $dom, array &$checks, array &$details ): void {
		$faq = self::detect_faq_schema( $dom );
		$details['faq_schema'] = $faq;
		$check = [ 'id' => 'aeo_faq_schema', 'category' => 'aeo' ];

		$limit = ' Google limita hoy los resultados enriquecidos de FAQ a sitios de gobierno y salud; aun así, el marcado ayuda a buscadores e IA a leer cada pregunta con su respuesta.';

		if ( $faq['found'] ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "Schema {$faq['type']} detectado ({$faq['count']} entradas)", 'context' => $faq ] );
			return;
		}

		$pairs = self::find_qa_pairs( $dom );
		$count = count( $pairs );
		if ( $count >= 2 ) {
			$questions = array_slice( array_column( $pairs, 'question' ), 0, 3 );
			$checks[]  = array_merge( $check, [
				'severity'       => 'warning',
				'message'        => "La página tiene {$count} preguntas con su respuesta visibles (" . implode( ', ', array_map( static fn( $q ) => '«' . $q . '»', $questions ) ) . ') y no están marcadas con Schema FAQPage ni QAPage',
				'recommendation' => 'Marca esas preguntas y respuestas con JSON-LD @type FAQPage, con el mismo texto que se ve en la página.' . $limit,
				'context'        => [ 'count' => $count, 'items' => $questions ],
			] );
			return;
		}

		$checks[] = array_merge( $check, [
			'severity'       => 'info',
			'message'        => 'La página no tiene preguntas frecuentes visibles, así que no necesita Schema FAQPage',
			'recommendation' => 'Si tienes una página de preguntas frecuentes, márcala allí con FAQPage.' . $limit,
			'context'        => [ 'count' => $count ],
		] );
	}

	private static function check_qa_pairs( \DOMDocument $dom, array &$checks, array &$details ): void {
		$pairs = self::find_qa_pairs( $dom );
		$details['qa_pairs'] = $pairs;
		$count = count( $pairs );
		$check = [ 'id' => 'aeo_qa_pairs', 'category' => 'aeo' ];

		if ( $count >= 2 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "{$count} pares pregunta-respuesta detectados en el DOM", 'context' => [ 'count' => $count, 'samples' => array_slice( $pairs, 0, 2 ) ] ] );
		} elseif ( $count === 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Solo 1 par pregunta-respuesta en el DOM', 'recommendation' => 'Agrega mas secciones con heading pregunta seguido de parrafo respuesta. Los LLMs detectan este patron y lo usan para generar respuestas directas.', 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Sin estructura pregunta-respuesta clara en el contenido', 'recommendation' => 'Estructura secciones como: H2 con pregunta -> parrafo con respuesta concisa. Este patron es el mas efectivo para featured snippets y AI Overviews de Google.' ] );
		}
	}

	private static function check_definitions( \DOMDocument $dom, array &$checks, array &$details ): void {
		$defs = self::find_definitions( $dom );
		$details['definitions'] = $defs;
		$count = count( $defs );
		$check = [ 'id' => 'aeo_definitions', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "{$count} oracion(es) definitoria(s) detectada(s)", 'context' => [ 'count' => $count, 'samples' => array_slice( $defs, 0, 2 ) ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Sin oraciones de definición directa', 'recommendation' => 'Incluye oraciones que definan claramente el tema: "X es...", "X se define como...", "X consiste en...". Son las frases que Google y los LLMs usan para definiciones rápidas.' ] );
		}
	}

	private static function check_answer_lists( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::find_answer_lists( $dom );
		$details['answer_lists'] = $count;
		$check = [ 'id' => 'aeo_answer_lists', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => ( 1 === $count ? '1 lista de respuesta detectada' : "{$count} listas de respuesta detectadas" ) . ' (ul/ol después de un encabezado)', 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Sin listas de respuesta (ul/ol después de un encabezado)', 'recommendation' => 'Agrega listas ordenadas o no ordenadas después de los encabezados. Google usa listas para los fragmentos destacados de tipo lista.' ] );
		}
	}

	private static function check_snippet_length_paragraphs( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::check_snippet_length( $dom );
		$details['snippet_ready'] = $count;
		$check = [ 'id' => 'aeo_snippet_length', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "{$count} parrafo(s) con longitud ideal para featured snippet (40-60 palabras)", 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Ningún párrafo con la longitud recomendada para un fragmento destacado (40-60 palabras)', 'recommendation' => 'Escribe párrafos de respuesta de entre 40 y 60 palabras. Es la longitud habitual de los fragmentos destacados de Google y facilita que los LLMs los citen.' ] );
		}
	}

	private static function check_instructional_patterns( \DOMDocument $dom, array &$checks, array &$details ): void {
		$count = self::find_how_patterns( $dom );
		$check = [ 'id' => 'aeo_how_patterns', 'category' => 'aeo' ];

		if ( $count >= 1 ) {
			$checks[] = array_merge( $check, [ 'severity' => 'pass', 'message' => "{$count} patron(es) instructivo(s) detectado(s) (como, que es, pasos)", 'context' => [ 'count' => $count ] ] );
		} else {
			$checks[] = array_merge( $check, [ 'severity' => 'warning', 'message' => 'Sin patrones instructivos explícitos', 'recommendation' => 'Incluye encabezados con patrones como "Cómo hacer X", "Qué es X", "Pasos para X". Responden a búsquedas informativas frecuentes y a preguntas que se hacen a la IA.' ] );
		}
	}

	private static function find_question_headings( \DOMDocument $dom ): array {
		$found = [];
		foreach ( [ 'h2', 'h3', 'h4' ] as $tag ) {
			foreach ( $dom->getElementsByTagName( $tag ) as $node ) {
				$text = trim( $node->textContent );
				if ( preg_match( '/[?]$/', $text ) || preg_match( '/^[?]/u', $text ) ) {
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
				$type = \BaloaStructureAuditorSEO\Services\JsonLdExtractor::normalize_type( $entry['@type'] ?? '' );
				if ( in_array( $type, [ 'FAQPage', 'QAPage' ], true ) ) {
					return [ 'found' => true, 'type' => $type, 'count' => count( $entry['mainEntity'] ?? [] ) ];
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
				if ( ! ( preg_match( '/[?]$/', $text ) || preg_match( '/^[?]/u', $text ) ) || self::is_cta_question( $text ) ) {
					continue;
				}
				$answer = self::get_sibling_paragraph( $node );
				if ( $answer && str_word_count( $answer ) >= 10 ) {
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
		$sibling = $node->nextSibling;
		while ( $sibling && $sibling->nodeType === XML_TEXT_NODE ) {
			$sibling = $sibling->nextSibling;
		}
		return ( $sibling && $sibling->nodeName === 'p' ) ? trim( $sibling->textContent ) : null;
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
