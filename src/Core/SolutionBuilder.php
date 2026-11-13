<?php
declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

class SolutionBuilder {

	/**
	 * Build complete HTML solution card for a given check.
	 */
	public static function build( string $check_id, string $module, string $fallback_desc = '', string $html = '', array $details = [] ): string {
		$check_id_original = $check_id;
		$check_id = self::normalize_check_id( $check_id );

		$user_snippet = null;
		if ( ( ! empty( $html ) || ! empty( $details ) ) && class_exists( '\BaloaStructureAuditorSEO\Core\SnippetExtractor' ) ) {
			$user_snippet = SnippetExtractor::extract( $check_id_original, $html, $details );
		}

		$term = Bookman::get_term( $check_id_original ) ?: Bookman::get_term( $check_id );
		$how_steps = self::get_structured_action_steps( $check_id_original, $module, $term, $fallback_desc, $details );
		$context   = self::get_resolution_context( $check_id, $module, $details );

		if ( $term ) {
			return self::format_solution(
				$term['name'],
				! empty( $fallback_desc ) ? $fallback_desc : $term['short_definition'],
				$term['example_good'] ?? '',
				$user_snippet,
				$term['why_it_matters'] ?? '',
				$how_steps,
				$term['source_name'] ?? '',
				$term['source_url'] ?? '',
				[ 'term_id' => $check_id_original, 'module' => $module ],
				$context
			);
		}

		$title = ! empty( $fallback_desc ) ? 'Acción recomendada: ' . CheckCatalog::display_name( $check_id_original ) : 'Solución: ' . CheckCatalog::display_name( $check_id_original );
		$why_default = __( 'Resolver este aspecto técnico optimiza la comprensión semántica del contenido, mejora la experiencia del usuario y refuerza la citabilidad en buscadores e Inteligencia Artificial.', 'baloa-structure-auditor-seo' );

		return self::format_solution(
			$title,
			! empty( $fallback_desc ) ? esc_html( $fallback_desc ) : 'Se requiere atención técnica en este elemento para cumplir con los estándares de indexabilidad.',
			'',
			$user_snippet,
			$why_default,
			$how_steps,
			'Guía de Estándares Web',
			'https://developers.google.com/search/docs',
			[ 'term_id' => $check_id_original, 'module' => $module ],
			$context
		);
	}

	/**
	 * Normalizes check ID aliases and strips dynamic variants.
	 */
	public static function normalize_check_id( string $check_id ): string {
		$check_id = SnippetExtractor::normalize_id( $check_id );
		$mappings = [
			'images_empty_alt'       => 'images_missing_alt',
			'schema_json_ld_valid'   => 'schema_present',
			'llms_full_txt_present'  => 'llms_txt_present',
			'twitter_incomplete'     => 'twitter_card',
		];
		foreach ( $mappings as $prefix => $target ) {
			if ( str_starts_with( $check_id, $prefix ) || $check_id === $prefix ) {
				return $target;
			}
		}
		return $check_id;
	}

	/**
	 * Generates structured 3-phase action steps (Localize -> Implement -> Validate).
	 */
	public static function get_structured_action_steps( string $check_id, string $module, ?array $term = null, string $fallback_desc = '', array $details = [] ): array {
		$id = self::normalize_check_id( $check_id );

		// 0. Data-driven steps when live page details are available.
		$dynamic = self::build_dynamic_steps( $id, $details );
		if ( ! empty( $dynamic ) ) {
			return $dynamic;
		}

		// 1. Check if dedicated steps exist for common checks
		$steps_map = self::get_action_steps_catalog();
		if ( isset( $steps_map[ $id ] ) ) {
			return $steps_map[ $id ];
		}
		if ( isset( $steps_map[ $check_id ] ) ) {
			return $steps_map[ $check_id ];
		}

		// 2. Check if CheckCatalog provides custom steps
		if ( class_exists( '\BaloaStructureAuditorSEO\Core\CheckCatalog' ) ) {
			$presented = CheckCatalog::present( [ 'id' => $id, 'severity' => 'warning' ] );
			if ( is_array( $presented ) && ! empty( $presented['how'] ) && count( $presented['how'] ) > 1 ) {
				return $presented['how'];
			}
		}

		// 3. Fallback: Build structured 3-step guidance tailored by module
		$rec = ( $term && ! empty( $term['recommendation'] ) ) ? $term['recommendation'] : $fallback_desc;
		return self::build_module_fallback_steps( $module, $id, $rec );
	}

	/**
	 * Builds steps from real page details when available.
	 */
	private static function build_dynamic_steps( string $id, array $details ): array {
		$headings = $details['heading_order'] ?? [];
		if ( 'heading_order' === $id && is_array( $headings ) && ! empty( $headings ) ) {
			return self::build_heading_order_steps( $headings );
		}
		return [];
	}

	private static function build_heading_order_steps( array $headings ): array {
		$skip = self::find_heading_skip( $headings );
		if ( empty( $skip ) ) {
			return [];
		}

		$off      = $skip['offending'];
		$prev     = $skip['previous'];
		$expected = 'h' . (int) $skip['expected'];

		return [
			sprintf(
				/* translators: 1: offending tag, 2: heading text, 3: css selector, 4: previous tag */
				__( 'Paso 1 (Localizar): Localiza el <%1$s> «%2$s» (selector: %3$s). Rompe la secuencia porque el encabezado anterior es <%4$s>.', 'baloa-structure-auditor-seo' ),
				$off['tag'],
				$off['text'],
				$off['selector'],
				$prev['tag']
			),
			sprintf(
				/* translators: 1: offending tag, 2: expected tag, 3: previous tag, 4: previous text */
				__( 'Paso 2 (Implementar): Cambia ese <%1$s> a <%2$s>, el nivel correcto tras <%3$s> «%4$s». Conserva su texto y sus clases.', 'baloa-structure-auditor-seo' ),
				$off['tag'],
				$expected,
				$prev['tag'],
				$prev['text']
			),
			__( 'Paso 3 (Validar): Guarda los cambios y re-escanea la URL en el módulo SEO Estructural para confirmar que no quedan saltos de nivel.', 'baloa-structure-auditor-seo' ),
		];
	}

	private static function find_heading_skip( array $headings ): array {
		$level_map = [ 'h1' => 1, 'h2' => 2, 'h3' => 3 ];
		$prev      = null;

		foreach ( $headings as $heading ) {
			$tag   = strtolower( (string) ( $heading['tag'] ?? '' ) );
			$level = $level_map[ $tag ] ?? null;
			if ( $level === null ) {
				continue;
			}
			if ( $prev !== null && $level > $prev['level'] + 1 ) {
				return [
					'offending' => self::heading_info( $heading ),
					'previous'  => $prev,
					'expected'  => $prev['level'] + 1,
				];
			}
			$prev = [
				'level' => $level,
				'tag'   => $tag,
				'text'  => trim( (string) ( $heading['text'] ?? '' ) ),
			];
		}

		return [];
	}

	private static function heading_info( array $heading ): array {
		return [
			'tag'      => strtolower( (string) ( $heading['tag'] ?? '' ) ),
			'text'     => trim( (string) ( $heading['text'] ?? '' ) ),
			'selector' => trim( (string) ( $heading['css_selector'] ?? '' ) ) ?: __( 'no disponible', 'baloa-structure-auditor-seo' ),
		];
	}

	/**
	 * Catalog of hand-crafted 3-phase action steps for audit checks.
	 */
	private static function get_action_steps_catalog(): array {
		return [
			'single_h1' => [
				__( 'Paso 1 (Localizar): Abre la entrada o página en el editor de bloques (Gutenberg) o inspecciona la plantilla de tu tema (header.php / single.php).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Asegura que el título del documento sea el único encabezado <h1>. Convierte cualquier otro H1 dentro del contenido en <h2> o <h3>.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Guarda los cambios y re-escanea la página con Baloa Structure Auditor para comprobar que el conteo de H1 es exactamente 1.', 'baloa-structure-auditor-seo' ),
			],
			'heading_hierarchy' => [
				__( 'Paso 1 (Localizar): Abre el esquema de estructura de bloques en el editor de WordPress (icono de lista en la barra superior).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Organiza los encabezados de forma secuencial (H1 -> H2 -> H3). No saltes niveles como pasar de H1 a H3 sin un H2 previo.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Revisa el árbol de encabezados en el módulo SEO Estructural y confirma la jerarquía continua.', 'baloa-structure-auditor-seo' ),
			],
			'has_main' => [
				__( 'Paso 1 (Localizar): Abre el archivo de plantilla de tu tema activo (ej. page.php, single.php o index.php).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Envuelve el bloque central del contenido en una etiqueta <main role="main">...</main>, excluyendo cabecera y pie.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Inspecciona el DOM con Ctrl+U y re-escanea la URL para verificar la presencia de la etiqueta <main>.', 'baloa-structure-auditor-seo' ),
			],
			'has_footer' => [
				__( 'Paso 1 (Localizar): Abre el archivo footer.php de tu tema o el bloque de pie de página de tu constructor de plantillas.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Coloca los enlaces secundarios, avisos legales y copyright dentro de una etiqueta semántica <footer>...</footer>.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea la URL para confirmar que el footer semántico es detectado correctamente.', 'baloa-structure-auditor-seo' ),
			],
			'semantic_tags' => [
				__( 'Paso 1 (Localizar): Identifica divs genéricos con clases estructurales (.sidebar, .post-body, .nav) en tu maquetador o plantilla.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Sustituye los divs contenedores por etiquetas semánticas HTML5: <article> para la publicación, <nav> para menús, <aside> para la barra lateral y <section> para secciones temáticas.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea la URL para verificar que el árbol semántico enriquecido supera la auditoría.', 'baloa-structure-auditor-seo' ),
			],
			'has_paragraphs' => [
				__( 'Paso 1 (Localizar): Revisa el texto de la entrada en el editor para detectar el uso excesivo de saltos de línea (<br><br>) en lugar de párrafos.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Separa cada idea o bloque textual en su propia etiqueta de párrafo <p>...</p>.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Comprueba la legibilidad y estructura tipográfica en el módulo de Contenido.', 'baloa-structure-auditor-seo' ),
			],
			'meta_title' => [
				__( 'Paso 1 (Localizar): Dirígete al panel de configuración SEO de la entrada (Metabox de Baloa SEO o plugin de SEO instalado).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Escribe un título atractivo de entre 50 y 60 caracteres que inicie con la palabra clave principal e invite al clic.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Observa la barra de caracteres en el editor y re-escanea para comprobar que la longitud está en rango óptimo.', 'baloa-structure-auditor-seo' ),
			],
			'meta_description' => [
				__( 'Paso 1 (Localizar): Abre el metabox de SEO de la página en la barra lateral o al pie del editor de WordPress.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Redacta una descripción comercial de 120 a 160 caracteres que sintetice el valor del contenido con un llamado a la acción persuasivo.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Actualiza la página y re-escanea para confirmar que el medidor de meta descripción pasa a estado correcto (verde).', 'baloa-structure-auditor-seo' ),
			],
			'meta_canonical' => [
				__( 'Paso 1 (Localizar): Revisa la sección Avanzada de SEO de la página o el archivo header.php.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Inserta una etiqueta <link rel="canonical" href="https://tudominio.com/url-limpia/" /> con la URL preferida definitiva.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Inspecciona el código fuente con Ctrl+U y verifica que solo exista una etiqueta canonical apuntando a la URL correcta.', 'baloa-structure-auditor-seo' ),
			],
			'meta_robots' => [
				__( 'Paso 1 (Localizar): Ve a Ajustes -> Lectura en WordPress y comprueba que la casilla "Disuadir a los motores de búsqueda" esté desactivada.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Añade <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1"> en el <head> de tus páginas públicas.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea la URL y comprueba que no existen cabeceras noindex accidentales.', 'baloa-structure-auditor-seo' ),
			],
			'meta_viewport' => [
				__( 'Paso 1 (Localizar): Abre el archivo header.php de tu tema hijo o la sección de cabecera personalizada.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Inserta <meta name="viewport" content="width=device-width, initial-scale=1.0"> dentro del elemento <head>.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea la URL para comprobar que la adaptabilidad móvil está verificada.', 'baloa-structure-auditor-seo' ),
			],
			'images_missing_alt' => [
				__( 'Paso 1 (Localizar): Revisa la lista de imágenes señaladas en el módulo de Imágenes o abre la Biblioteca de Medios de WordPress.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Asigna un "Texto alternativo" (atributo alt) descriptivo y conciso a cada imagen representativa del contenido.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea la URL para comprobar que el 100% de las imágenes cuentan con atributo alt válido.', 'baloa-structure-auditor-seo' ),
			],
			'images_empty_alt' => [
				__( 'Paso 1 (Localizar): Revisa las imágenes con alt="" detectadas en la página.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Si la imagen aporta información, añade su descripción en el campo ALT. Si es puramente decorativa, mantén el atributo vacío.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea para comprobar el estado de accesibilidad y SEO gráfico.', 'baloa-structure-auditor-seo' ),
			],
			'images_missing_lazy_loading' => [
				__( 'Paso 1 (Localizar): Localiza las imágenes del cuerpo inferior en el editor de la entrada.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Asegúrate de que las imágenes tengan loading="lazy" (nativo en WordPress) y no precargues imágenes fuera de pantalla.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Inspecciona el rendimiento de carga y velocidad LCP.', 'baloa-structure-auditor-seo' ),
			],
			'schema_present' => [
				__( 'Paso 1 (Localizar): Abre el Generador de Schema en el Centro de Optimización o tu plugin de datos estructurados.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Inyecta un bloque JSON-LD válido (Article, WebPage, Organization o FAQPage) en la cabecera o pie del documento.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Valida el código con la herramienta oficial Google Rich Results Test (search.google.com/test/rich-results) y re-escanea la URL.', 'baloa-structure-auditor-seo' ),
			],
			'llms_txt_present' => [
				__( 'Paso 1 (Localizar): Crea un archivo de texto plano llamado llms.txt en el directorio raíz de tu servidor web (public_html o raíz del dominio).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Redacta un mapa en formato Markdown con el nombre de tu proyecto, descripción concisa y enlaces a las páginas y recursos principales.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Visita https://tudominio.com/llms.txt en tu navegador y comprueba que responde con código 200 OK.', 'baloa-structure-auditor-seo' ),
			],
			'twitter_card' => [
				__( 'Paso 1 (Localizar): Accede a los ajustes de Redes Sociales en el editor de la página o en los ajustes globales de Baloa SEO.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Configura las metaetiquetas twitter:card (summary_large_image), twitter:title, twitter:description y sube una imagen recomendada de 1200x630px.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea el módulo Metatags y comprueba la previsualización social interactiva.', 'baloa-structure-auditor-seo' ),
			],
			'og_incomplete' => [
				__( 'Paso 1 (Localizar): Revisa la configuración de Open Graph en la barra lateral de optimización social.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Completa todas las propiedades clave: og:title, og:description, og:image, og:url y og:type (article o website).', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Valida la tarjeta en Facebook Sharing Debugger o re-analiza el módulo de Metatags en el plugin.', 'baloa-structure-auditor-seo' ),
			],
			'cwv_lcp' => [
				__( 'Paso 1 (Localizar): Identifica el elemento LCP (imagen de cabecera Hero o título H1) en el informe de Core Web Vitals.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Añade una directiva de precarga en <head>: <link rel="preload" href="/imagen-hero.webp" as="image" fetchpriority="high"> y reduce el peso de la imagen.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Vuelve a medir la puntuación LCP con la API de PageSpeed (meta: menos de 2.5 segundos).', 'baloa-structure-auditor-seo' ),
			],
			'aeo_snippet_length' => [
				__( 'Paso 1 (Localizar): Ubica el primer párrafo o sección introductoria tras el encabezado principal H1 en tu entrada.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 2 (Implementar): Inserta una respuesta directa (bloque TL;DR) de entre 40 y 60 palabras que responda de forma directa la pregunta clave del usuario.', 'baloa-structure-auditor-seo' ),
				__( 'Paso 3 (Validar): Re-escanea el módulo Citabilidad & AEO para confirmar que el fragmento optimizado califica para respuestas destacadas de IA.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	/**
	 * Build dynamic fallback steps based on module.
	 */
	private static function build_module_fallback_steps( string $module, string $check_id, string $recommendation = '' ): array {
		$clean_rec = $recommendation ?: __( 'Aplica las directrices técnicas recomendadas para este elemento.', 'baloa-structure-auditor-seo' );

		switch ( $module ) {
			case 'html':
				return [
					__( 'Paso 1 (Localizar): Abre la plantilla de tu tema de WordPress o el editor de bloques Gutenberg de la página.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Inspecciona el árbol DOM resultante y re-escanea la URL con Baloa Structure Auditor.', 'baloa-structure-auditor-seo' ),
				];
			case 'metatags':
				return [
					__( 'Paso 1 (Localizar): Abre el metabox de SEO o configuración de cabecera de la entrada en WordPress.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Comprueba la previsualización en la vista previa del snippet y re-escanea la página.', 'baloa-structure-auditor-seo' ),
				];
			case 'schema':
				return [
					__( 'Paso 1 (Localizar): Accede al Generador de Schema en el Centro de Optimización o a tu archivo header.php.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Valida el bloque JSON-LD con Google Rich Results Test y re-escanea.', 'baloa-structure-auditor-seo' ),
				];
			case 'images':
				return [
					__( 'Paso 1 (Localizar): Abre la Biblioteca de Medios o selecciona las imágenes de la entrada en el editor.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Re-escanea el módulo de Imágenes para confirmar que todas superan la auditoría.', 'baloa-structure-auditor-seo' ),
				];
			case 'links':
				return [
					__( 'Paso 1 (Localizar): Revisa los enlaces de la página en el editor visual de WordPress.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Verifica la respuesta HTTP de los enlaces y re-escanea la URL.', 'baloa-structure-auditor-seo' ),
				];
			case 'aeo':
			case 'llms':
				return [
					__( 'Paso 1 (Localizar): Revisa la estructura de respuesta rápida y archivos de visibilidad IA (/llms.txt o cabeceras).', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Re-escanea el módulo de Visibilidad IA y comprueba la claridad semántica para LLMs.', 'baloa-structure-auditor-seo' ),
				];
			default:
				return [
					__( 'Paso 1 (Localizar): Accede al panel de administración de WordPress o archivo de plantilla correspondiente.', 'baloa-structure-auditor-seo' ),
					/* translators: %s: recommendation text */
					sprintf( __( 'Paso 2 (Implementar): %s', 'baloa-structure-auditor-seo' ), $clean_rec ),
					__( 'Paso 3 (Validar): Guarda los cambios y ejecuta un nuevo análisis para confirmar la resolución.', 'baloa-structure-auditor-seo' ),
				];
		}
	}

	/**
	 * Returns the resolution context (files, risks, consequences, rollback).
	 */
	public static function get_resolution_context( string $check_id, string $module, array $details = [] ): array {
		$catalog = self::get_context_catalog();
		if ( isset( $catalog[ $check_id ] ) ) {
			return $catalog[ $check_id ];
		}
		$by_module = self::get_module_context_catalog();
		return $by_module[ $module ] ?? $by_module['default'];
	}

	private static function get_context_catalog(): array {
		return array_merge(
			self::get_structure_contexts(),
			self::get_seo_meta_contexts(),
			self::get_media_cwv_contexts(),
			self::get_schema_aeo_geo_contexts()
		);
	}

	private static function get_structure_contexts(): array {
		return [
			'single_h1' => [
				'fuente_datos' => __( 'El título principal de tu publicación o página en WordPress (campo superior "Añade un título" en Gutenberg).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Google, Bing y los modelos de IA identifican sin ambigüedad el tema central de la página, concentrando toda la relevancia temática.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Múltiples H1 dispersan la jerarquía semántica; 0 H1 obliga a los rastreadores a inferir el tema, reduciendo la precisión de indexación.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor Gutenberg (asegura que los encabezados del contenido sean H2/H3 y solo el título sea H1) o activa el ⚡ AutoFix de H1 de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Si tu CSS aplica estilos por etiqueta h1 en lugar de clases, cambiar un H1 interno a H2 puede modificar su tamaño visual.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Deshaz con Ctrl+Z en el editor de bloques o desactiva la corrección desde la pestaña Reversión de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'heading_hierarchy' => [
				'fuente_datos' => __( 'La estructura jerárquica de tus secciones (H2 para temas principales, H3 para subsecciones de ese H2).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Permite a los lectores de pantalla y a los indexadores RAG de IA fragmentar el contenido en entidades y párrafos lógicos.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Saltar niveles (ej. de H1 a H3 sin H2) rompe el árbol de navegación semántica y dificulta la extracción de respuestas directas por IAs.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Abre la vista de lista en el editor de Gutenberg (icono con 3 barras) para localizar los saltos y ajustar los niveles secuencialmente.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Modificación del tamaño o peso tipográfico del encabezado según las reglas CSS del tema activo.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Reasigna el nivel previo en la barra de herramientas del bloque en el editor.', 'baloa-structure-auditor-seo' ),
			],
			'heading_order' => [
				'fuente_datos' => __( 'El flujo secuencial de lectura del documento desde el inicio hasta el pie.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Garantiza que el contenido se interprete en el orden previsto tanto por usuarios humanos como por rastreadores automáticos.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Encabezados desordenados incumplen las pautas de accesibilidad WCAG y dificultan los resúmenes generados por IA.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor de bloques de la entrada o plantilla del tema activo (single.php, page.php).', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Posible variación de márgenes o espaciados en la maquetación si el tema usa selectores rígidos.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Deshaz con Ctrl+Z o restaura el nivel original en el bloque.', 'baloa-structure-auditor-seo' ),
			],
			'has_main' => [
				'fuente_datos' => __( 'El cuerpo principal y exclusivo del artículo, excluyendo cabeceras de navegación, barras laterales y pies de página.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Permite a Google y a los crawlers de LLMs ignorar el ruido de la plantilla y concentrar el procesamiento en tu texto de valor.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin <main>, los bots deben adivinar dónde inicia tu contenido, arriesgando snippets contaminados con texto de menús o widgets.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Plantilla del tema (singular.php / index.php) o activa el ⚡ AutoFix de Contenedor Semántico de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno si la etiqueta no incluye clases CSS restrictivas de ancho.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'has_footer' => [
				'fuente_datos' => __( 'Enlaces legales, copyright, aviso de privacidad y enlaces secundarios de cierre.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Delimita formalmente los enlaces periféricos para que los buscadores no diluyan la relevancia del contenido central.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Los motores de búsqueda pueden interpretar textos legales o avisos de cookies como parte del artículo principal.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'footer.php de tu tema hijo o activa el ⚡ AutoFix de Footer Semántico de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'semantic_tags' => [
				'fuente_datos' => __( 'Estructura modular del documento (<article> para el post, <nav> para menús, <aside> para widgets).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Reemplaza la "divitis" genérica por significado semántico HTML5 universalmente reconocido por lectores y bots.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'El abuso de divs anidados sin rol semántico encarece el procesamiento y perjudica la accesibilidad.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Plantilla del tema o activa el ⚡ AutoFix Semántico de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Verificar que las reglas CSS del maquetador apunten a clases y no a elementos <div> puros.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Revierte los cambios en el editor o plantilla.', 'baloa-structure-auditor-seo' ),
			],
			'has_paragraphs' => [
				'fuente_datos' => __( 'Las frases e ideas de tu contenido explicativo organizadas en bloques textuales.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Facilita la lectura en móviles, respeta la tipografía responsive y permite la indexación de pasajes clave.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Usar múltiples saltos de línea (<br><br>) en vez de párrafos (<p>) rompe el flujo tipográfico y descoloca el espaciado.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor Gutenberg: separa cada idea con Enter para que WordPress cree bloques de párrafo independientes.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Deshaz con Ctrl+Z en el editor de bloques.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_seo_meta_contexts(): array {
		return [
			'meta_title' => [
				'fuente_datos' => __( 'Tu palabra clave principal + el beneficio directo o nombre de marca (50-60 caracteres).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Es el enlace azul visible en la SERP de Google y el factor on-page más influyente en el CTR.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Títulos ausentes, muy cortos (<30 car.) o cortados (>60 car.) suelen recibir menos clics en los resultados.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Metabox de SEO en el post (Baloa, Yoast o Rank Math), o activa el ⚡ AutoFix de Meta Title de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Si tienes más de un plugin de SEO imprimiendo títulos, desactiva la función en uno de ellos para evitar duplicados.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Restaura el título original en el metabox de SEO o desde la pestaña Reversión.', 'baloa-structure-auditor-seo' ),
			],
			'meta_description' => [
				'fuente_datos' => __( 'Un resumen comercial y persuasivo de 120-155 caracteres que explique por qué vale la pena leer el post.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Convierte impresiones en clics en Google y sirve de base para que Perplexity y Google AI formulen respuestas.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Si está vacía, Google elegirá un extracto aleatorio del contenido que puede incluir fragmentos descontextualizados.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Metabox de SEO de la entrada en el editor o activa el ⚡ AutoFix de Meta Descripción de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Edita el campo en el metabox de la entrada o revierte desde el panel de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'meta_canonical' => [
				'fuente_datos' => __( 'La URL canónica definitiva y limpia del artículo (sin parámetros ?utm, ?ref o ?p=123).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Consolida toda la autoridad de enlaces en una sola dirección oficial y previene problemas de contenido duplicado.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin canonical, parámetros de seguimiento en redes sociales pueden diluir la autoridad y provocar desindexaciones.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'WordPress la emite automáticamente vía wp_head; si tu tema la omitió, activa el ⚡ AutoFix Canónico de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Asegúrate de que la URL canónica apunte a esta misma publicación (salvo republicaciones sindicadas voluntarias).', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión.', 'baloa-structure-auditor-seo' ),
			],
			'meta_robots' => [
				'fuente_datos' => __( 'Las directivas de rastreo e indexación (index, follow, max-image-preview:large, max-snippet:-1).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Le indica a Google e IAs que pueden indexar la página y mostrar imágenes grandes en Discover y fragmentos destacados.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Una directiva noindex accidental elimina la página de los resultados de Google y de las citas de asistentes IA.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Ajustes > Lectura en WordPress (general) o en los ajustes avanzados de SEO del post.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'No marques "Disuadir motores de búsqueda" en Ajustes de WordPress si deseas recibir tráfico orgánico.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Comprueba que la casilla de disuadir motores en Ajustes > Lectura esté desmarcada.', 'baloa-structure-auditor-seo' ),
			],
			'meta_viewport' => [
				'fuente_datos' => __( 'La instrucción responsiva estándar: width=device-width, initial-scale=1.0.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Adapta el contenido automáticamente a la pantalla del móvil, base obligatoria de Mobile-First Indexing.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin viewport, los móviles muestran la web como si fuera de escritorio, con zoom alejado y texto diminuto.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'header.php de tu tema o activa el ⚡ AutoFix de Meta Viewport de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde Reversión.', 'baloa-structure-auditor-seo' ),
			],
			'og_incomplete' => [
				'fuente_datos' => __( 'La Imagen Destacada de tu post (mín. 1200x630 px) y el título/resumen optimizado para redes.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Al compartir el enlace en WhatsApp, LinkedIn, Facebook, Slack o Telegram, genera una vista previa rica y profesional.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Si falta, las aplicaciones de mensajería muestran un enlace plano o una imagen rota, y el enlace recibe menos clics.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Asigna una "Imagen destacada" en el panel lateral de la entrada o activa el ⚡ AutoFix Social de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Usa imágenes con relación de aspecto 1.91:1 (ej. 1200x630) para evitar recortes indeseados en redes sociales.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Sube una nueva imagen destacada a la Biblioteca de Medios.', 'baloa-structure-auditor-seo' ),
			],
			'twitter_card' => [
				'fuente_datos' => __( 'Tipo de tarjeta (summary_large_image) junto con el título e imagen optimizados para la red social X (Twitter).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Despliega una tarjeta visual grande en X en lugar de un enlace de texto plano sin imagen.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Las publicaciones en X sin tarjeta interactiva pasan inadvertidas en el feed con un CTR sensiblemente inferior.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Barra lateral de SEO en el editor o activa el ⚡ AutoFix Twitter Card de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_media_cwv_contexts(): array {
		return [
			'images_missing_alt' => [
				'fuente_datos' => __( 'Descripción concisa de lo que se ve en la imagen (imagina describírsela a alguien por teléfono).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Permite a personas con discapacidad visual comprender la imagen mediante lectores de pantalla y posiciona en Google Imágenes.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'No cumple el criterio 1.1.1 de WCAG 2.2, que exigen algunas normativas de accesibilidad.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor Gutenberg: selecciona la imagen y escribe en "Texto alternativo (ALT)" en el panel lateral derecho, o usa el ⚡ AutoFix ALT de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'No repitas la misma keyword idéntica en todas las fotos para evitar sospechas de keyword stuffing.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Modifica el texto alternativo desde la Biblioteca de Medios o en el bloque de imagen.', 'baloa-structure-auditor-seo' ),
			],
			'images_dimensions' => [
				'fuente_datos' => __( 'El ancho (width) y alto (height) intrínsecos de la imagen en píxeles (disponibles en la Biblioteca de Medios).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'El navegador reserva el espacio exacto antes de descargar la imagen, manteniendo el layout estable (CLS = 0.00).', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Imágenes sin atributos width/height provocan saltos de contenido durante la carga y empeoran la métrica CLS en Google PageSpeed.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Usa bloques nativos de imagen en Gutenberg o activa el ⚡ AutoFix de Dimensiones de Imagen de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno; el CSS moderno de WordPress mantiene la responsividad con height: auto.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'cwv_lcp' => [
				'fuente_datos' => __( 'La imagen principal o Hero visible en la primera pantalla del artículo sobre el pliegue.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Instruye al navegador a priorizar la descarga inmediata de la imagen principal, recortando hasta 1-2 segundos de tiempo LCP.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Cargar la imagen Hero de forma diferida (lazy load) es un anti-patrón de rendimiento que dispara advertencias en Core Web Vitals.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Baloa exime automáticamente la primera imagen del lazy load y le asigna fetchpriority="high" en frontend.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Nunca precargues más de una imagen o saturarás la conexión móvil del usuario.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Revisa los ajustes de optimización de imágenes en el panel.', 'baloa-structure-auditor-seo' ),
			],
			'links_internal_nofollow' => [
				'fuente_datos' => __( 'Los enlaces internos de tu contenido que apuntan a otras páginas de tu propio dominio.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Permite que el PageRank y la autoridad fluyan libremente entre las páginas de tu sitio web.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Poner nofollow en enlaces internos destruye la distribución de autoridad propia y aísla páginas ante los bots de búsqueda.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor de bloques: selecciona el enlace, haz clic en editar y desmarca la opción "Añadir nofollow" o usa el ⚡ AutoFix de Enlaces de Baloa.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno. Los enlaces internos en un mismo sitio deben ser dofollow por estándar.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Vuelve a marcar el atributo en el editor si era intencional.', 'baloa-structure-auditor-seo' ),
			],
			'links_broken' => [
				'fuente_datos' => __( 'Las URLs de destino de los hipervínculos dentro del cuerpo del artículo.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Garantiza una navegación fluida sin páginas de error 404 para tus visitantes y arañas de rastreo.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Enlaces rotos generan frustración inmediata, aumentan la tasa de rebote y transmiten falta de mantenimiento ante Google.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Abre la entrada en el editor y actualiza o elimina la URL defectuosa señalada en el informe.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Verificar que la nueva URL de destino esté publicada y responda con código HTTP 200 OK.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Deshaz el cambio en el editor de bloques.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_schema_aeo_geo_contexts(): array {
		return [
			'schema_present' => [
				'fuente_datos' => __( 'Los metadatos oficiales del artículo: título, autor, fecha de publicación, imagen destacada y logotipo de tu sitio.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Entrega tu contenido en lenguaje máquina (JSON-LD) para optar a fragmentos enriquecidos en Google y citas en IAs.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin Schema, tu contenido compite en desventaja visual en la SERP y es menos propenso a ser indexado como entidad verificada.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Generador de Schema de Baloa SEO o activa el ⚡ AutoFix de Schema Article / Breadcrumbs.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'No dupliques bloques idénticos si ya usas un plugin de SEO que emite Schema sin errores.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el AutoFix desde la pestaña Reversión de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'schema_breadcrumbs' => [
				'fuente_datos' => __( 'La ruta jerárquica de la entrada: Inicio > Categoría > Subcategoría > Título del Post.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Muestra el hilo de navegación (migas de pan) interactivo directamente en el resultado de búsqueda de Google.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'En lugar de un hilo de navegación limpio, Google muestra la URL cruda, que suele ser menos atractiva para el usuario.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Activa el ⚡ AutoFix de Breadcrumb Schema de Baloa para generar el JSON-LD automáticamente según tu taxonomía.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el Schema desde la pestaña Reversión.', 'baloa-structure-auditor-seo' ),
			],
			'aeo_snippet_length' => [
				'fuente_datos' => __( 'Un resumen directo de 40 a 60 palabras respondiendo con claridad la duda principal planteada en el post.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Formato óptimo para fragmentos destacados de Google (Featured Snippets), Google AI Overviews y Perplexity.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Párrafos con rodeos o respuestas dispersas provocan que las IAs seleccionen a competidores más concisos como fuente.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Inserta un bloque de "Respuesta Rápida" o "Puntos Clave" bajo el H1 en Gutenberg o usa el ⚡ AutoFix AEO TL;DR.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Evita respuestas mayores a 75 palabras o se considerarán demasiado largas para fragmentos directos.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Edita o borra el bloque en el editor de WordPress.', 'baloa-structure-auditor-seo' ),
			],
			'geo_meta_position' => [
				'fuente_datos' => __( 'Google Maps: busca la dirección de tu negocio, haz clic derecho sobre el marcador y copia la latitud y longitud numéricas.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Posiciona negocios locales en el "Local Pack" de Google Maps y en consultas por cercanía en ChatGPT Search y Perplexity.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Si tienes un local físico y no declaras coordenadas, pierdes visibilidad ante competidores locales. Si eres un negocio online/global, este check no te penaliza.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Menú Baloa SEO > Ajustes > Variables GEO o en el metabox de la página de contacto.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Solo aplica a negocios con ubicación física de atención al cliente.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Borra las coordenadas en los ajustes de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'llms_txt_present' => [
				'fuente_datos' => __( 'El nombre del sitio, su descripción y los enlaces en Markdown a las 5-10 páginas más relevantes de tu web.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Permite a los rastreadores de IA (GPTBot, ClaudeBot, PerplexityBot) leer la estructura de tu web con menos peticiones.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin llms.txt, los bots de IA pueden limitar el rastreo de sitios con HTML pesado para no agotar su presupuesto de tokens.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Generador de /llms.txt en el menú de Baloa SEO o mediante el ⚡ AutoFix de llms.txt.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'No incluyas enlaces a páginas de acceso restringido o carritos de compra.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Borra o actualiza el archivo desde el panel de Baloa.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function get_module_context_catalog(): array {
		return [
			'html' => [
				'fuente_datos' => __( 'La estructura de bloques en el editor de WordPress o los archivos de plantilla de tu tema activo.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Crea un árbol semántico limpio y accesible que facilita la comprensión rápida por buscadores y lectores de pantalla.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Estructuras desordenadas dificultan la indexación precisa y empeoran la usabilidad en el móvil.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Editor de bloques Gutenberg, constructor visual (Elementor/Bricks) o plantilla del tema hijo.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Si modificas archivos PHP del tema, hazlo siempre en un tema hijo para no perder cambios con futuras actualizaciones.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Deshaz con Ctrl+Z en el editor o restaura el archivo desde una copia de seguridad.', 'baloa-structure-auditor-seo' ),
			],
			'metatags' => [
				'fuente_datos' => __( 'Palabras clave, títulos persuasivos y resúmenes descriptivos de tu contenido.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Controla con exactitud cómo aparece tu enlace en los resultados de búsqueda y redes sociales, maximizando el CTR.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Metadatos ausentes o duplicados confunden a los buscadores y suelen recibir menos clics desde los resultados.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Barra lateral de SEO en la entrada o el plugin de SEO activo (Baloa, Yoast, Rank Math).', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Evita activar sobreescrituras en múltiples plugins a la vez para no duplicar etiquetas.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Borra la sobreescritura o revierte desde la pestaña Reversión.', 'baloa-structure-auditor-seo' ),
			],
			'schema' => [
				'fuente_datos' => __( 'Información oficial de tu entidad, autor, fecha y tipo de contenido (artículo, producto, servicio, negocio, etc.).', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Habilita resultados enriquecidos con estrellas, autor y migas de pan en Google y fortalece citas en IAs.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Sin Schema, tu resultado en Google compite en desventaja visual sin formato enriquecido.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Generador de Schema en Baloa SEO o el generador de datos estructurados de tu plugin activo.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Valida siempre el bloque JSON-LD con la herramienta oficial de Rich Results de Google.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Desactiva el bloque Schema generado en el panel de Baloa.', 'baloa-structure-auditor-seo' ),
			],
			'images' => [
				'fuente_datos' => __( 'Biblioteca de Medios de WordPress o los bloques de imagen insertados en el contenido.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Mejora el posicionamiento en Google Imágenes y cumple estándares de accesibilidad WCAG.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Imágenes sin descripción reducen la accesibilidad y no cumplen las pautas WCAG.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Biblioteca de Medios (Medios > Biblioteca) o panel de ajustes del bloque en el editor.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Ninguno.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Modifica el texto descriptivo en la Biblioteca de Medios.', 'baloa-structure-auditor-seo' ),
			],
			'default' => [
				'fuente_datos' => __( 'Panel de administración de WordPress o la configuración técnica correspondiente de la entrada.', 'baloa-structure-auditor-seo' ),
				'como_ayuda'   => __( 'Asegura el cumplimiento de los estándares recomendados por Google Search Central y W3C.', 'baloa-structure-auditor-seo' ),
				'como_afecta'  => __( 'Ignorar este aspecto técnico reduce la solidez del posicionamiento orgánico y la experiencia de usuario.', 'baloa-structure-auditor-seo' ),
				'archivos'     => __( 'Panel de control de WordPress o editor de bloques de la entrada.', 'baloa-structure-auditor-seo' ),
				'riesgos'      => __( 'Realiza cambios de configuración preferentemente en un entorno de pruebas si no estás seguro.', 'baloa-structure-auditor-seo' ),
				'si_falla'     => __( 'Restaura el ajuste previo o deshaz la última acción desde el editor.', 'baloa-structure-auditor-seo' ),
			],
		];
	}

	private static function render_context_section( array $context ): string {
		if ( empty( $context ) ) {
			return '';
		}

		$labels = [
			'fuente_datos' => __( '¿De dónde saco estos datos?', 'baloa-structure-auditor-seo' ),
			'como_ayuda'   => __( '¿Cómo te ayuda?', 'baloa-structure-auditor-seo' ),
			'como_afecta'  => __( '¿Cómo te afecta no tenerlo?', 'baloa-structure-auditor-seo' ),
			'archivos'     => __( 'Dónde y cómo editarlo en WordPress', 'baloa-structure-auditor-seo' ),
			'riesgos'      => __( 'Riesgos a considerar', 'baloa-structure-auditor-seo' ),
			'puede_pasar'  => __( 'Qué puede pasar', 'baloa-structure-auditor-seo' ),
			'si_falla'     => __( 'Si algo falla / cómo revertir', 'baloa-structure-auditor-seo' ),
		];

		$html  = '<div class="baloa-solution-section baloa-solution-context">';
		$html .= '<div class="baloa-solution-section-title">';
		$html .= '<strong>' . esc_html__( 'Cómo resolverlo (WordPress)', 'baloa-structure-auditor-seo' ) . '</strong></div>';
		$html .= '<dl class="baloa-context-list">';

		foreach ( $labels as $key => $label ) {
			if ( empty( $context[ $key ] ) ) {
				continue;
			}
			$html .= '<dt>' . esc_html( $label ) . '</dt>';
			$html .= '<dd>' . esc_html( (string) $context[ $key ] ) . '</dd>';
		}

		$html .= '</dl></div>';
		return $html;
	}

	/**
	 * Formats a solution block into structured HTML.
	 */
	public static function format_solution(
		string $title,
		string $desc,
		string $example,
		?string $user_snippet = null,
		?string $why = null,
		array $how_steps = [],
		string $source_name = '',
		string $source_url = '',
		array $extra_meta = [],
		array $context = []
	): string {
		$html  = '<div class="baloa-solution-card">';
		
		// Header title and description
		$html .= '<div class="baloa-solution-header">';
		$html .= '<h4 class="baloa-solution-title">' . esc_html( $title ) . '</h4>';
		$html .= '<p class="baloa-solution-desc">' . esc_html( $desc ) . '</p>';
		$html .= '</div>';

		// Strategic Impact / Why it matters
		if ( $why !== null && $why !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-why">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">💡</span> <strong>' . esc_html__( 'Por qué es importante (Impacto)', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<p class="baloa-solution-why-text">' . esc_html( $why ) . '</p>';
			$html .= '</div>';
		}

		// Step-by-Step Action Roadmap
		if ( ! empty( $how_steps ) ) {
			$html .= '<div class="baloa-solution-section baloa-solution-how">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">🛠️</span> <strong>' . esc_html__( 'Plan de Acción y Pasos de Solución', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<div class="baloa-solution-steps-list">';
			
			$step_idx = 1;
			foreach ( $how_steps as $step ) {
				$html .= '<div class="baloa-action-step-item">';
				$html .= '<span class="baloa-step-badge">' . $step_idx . '</span>';
				$html .= '<div class="baloa-step-content">' . esc_html( $step ) . '</div>';
				$html .= '</div>';
				$step_idx++;
			}
			$html .= '</div>';
			$html .= '</div>';
		}

		// Detected snippet in current page
		if ( $user_snippet !== null && $user_snippet !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-detected">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">⚠️</span> <strong>' . esc_html__( 'Código o contenido detectado en tu página', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<div class="baloa-code-block-wrap">';
			$html .= '<pre class="baloa-solution-code"><code>' . esc_html( $user_snippet ) . '</code></pre>';
			$html .= '</div>';
			$html .= '</div>';
		}

		// Suggested Code Implementation
		if ( $example !== '' ) {
			$html .= '<div class="baloa-solution-section baloa-solution-example">';
			$html .= '<div class="baloa-solution-section-title">';
			$html .= '<span class="baloa-sol-icon">✨</span> <strong>' . esc_html__( 'Código o Configuración Sugerida', 'baloa-structure-auditor-seo' ) . '</strong>';
			$html .= '</div>';
			$html .= '<div class="baloa-code-block-wrap">';
			$html .= '<pre class="baloa-solution-code"><code>' . esc_html( $example ) . '</code></pre>';
			$html .= '</div>';
			$html .= '</div>';
		}

		// Resolution context (where to edit, risks, what can happen, how to revert)
		$html .= self::render_context_section( $context );

		// Official Source / Reference
		if ( $source_url !== '' ) {
			$label = $source_name !== '' ? $source_name : __( 'Documentación oficial', 'baloa-structure-auditor-seo' );
			$html .= '<div class="baloa-solution-footer">';
			$html .= '<span class="baloa-footer-lbl">' . esc_html__( 'Referencia técnica:', 'baloa-structure-auditor-seo' ) . '</span> ';
			$html .= '<a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener noreferrer" class="baloa-solution-source-link">';
			$html .= esc_html( $label ) . ' ↗';
			$html .= '</a>';
			$html .= '</div>';
		}

		$html .= '</div>';
		return $html;
	}
}

