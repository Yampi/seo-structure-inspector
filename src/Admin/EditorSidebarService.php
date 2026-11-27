<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Admin\EditorSidebarService
 *
 * Enqueues block editor (Gutenberg) sidebar assets and localizes runtime data.
 *
 * @package BaloaStructureAuditorSEO\Admin
 * @since   4.0.0
 */

namespace BaloaStructureAuditorSEO\Admin;

use BaloaStructureAuditorSEO\Core\Capabilities;
use BaloaStructureAuditorSEO\Core\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EditorSidebarService {

	/**
	 * Registers action hooks for block editor assets.
	 */
	public static function register_hooks(): void {
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_editor_assets' ] );
		add_action( 'init', [ __CLASS__, 'register_post_meta' ] );
		add_action( 'wp_ajax_baloa_structure_auditor_seo_save_keyword', [ __CLASS__, 'ajax_save_keyword' ] );
	}

	/**
	 * Registers _baloa_keyword post meta for REST API schema.
	 */
	public static function register_post_meta(): void {
		register_post_meta( '', '_baloa_keyword', [
			'show_in_rest'  => true,
			'single'        => true,
			'type'          => 'string',
			'auth_callback' => static function(): bool {
				return current_user_can( 'edit_posts' );
			},
		] );
	}

	/**
	 * AJAX endpoint to update the target keyword directly from the Gutenberg sidebar.
	 */
	public static function ajax_save_keyword(): void {
		check_ajax_referer( 'baloa_structure_auditor_seo_nonce', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Permisos insuficientes o Post ID inválido.', 'baloa-structure-auditor-seo' ) ], 403 );
		}

		$keyword = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
		update_post_meta( $post_id, '_baloa_keyword', $keyword );
		wp_send_json_success( [ 'keyword' => $keyword ] );
	}

	/**
	 * Enqueues scripts and styles for the Gutenberg sidebar plugin.
	 */
	public static function enqueue_editor_assets(): void {
		if ( ! Capabilities::user_can_analyze() ) {
			return;
		}

		$post = get_post();
		$public_types = function_exists( 'get_post_types' ) ? array_values( array_diff( get_post_types( [ 'public' => true ] ), [ 'attachment' ] ) ) : [ 'post', 'page' ];
		if ( ! $post || ! in_array( $post->post_type, $public_types, true ) ) {
			return;
		}

		$css_file = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/admin-editor-sidebar.css';
		$js_file  = BALOA_STRUCTURE_AUDITOR_SEO_DIR . 'assets/admin-editor-sidebar.js';

		$css_ver = file_exists( $css_file ) ? (string) filemtime( $css_file ) : BALOA_STRUCTURE_AUDITOR_SEO_VERSION;
		$js_ver  = file_exists( $js_file ) ? (string) filemtime( $js_file ) : BALOA_STRUCTURE_AUDITOR_SEO_VERSION;

		wp_enqueue_style(
			'baloa-editor-sidebar-css',
			BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin-editor-sidebar.css',
			[ 'wp-components' ],
			$css_ver
		);

		$deps = [
			'wp-plugins',
			'wp-edit-post',
			'wp-element',
			'wp-components',
			'wp-data',
			'wp-block-editor',
			'wp-blocks',
			'wp-i18n',
		];

		wp_enqueue_script(
			'baloa-editor-sidebar-js',
			BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/admin-editor-sidebar.js',
			$deps,
			$js_ver,
			true
		);

		$is_premium = Plugin::get_instance()->get_license()->is_premium();
		$ai_active  = false;

		if ( class_exists( '\BaloaStructureAuditorSEO\Pro\Services\AI\AIManager' ) ) {
			$provider  = \BaloaStructureAuditorSEO\Pro\Services\AI\AIManager::get_active_provider();
			$ai_active = $provider && $provider->is_configured();
		}

		$localized = self::get_localized_data( $post, $is_premium, $ai_active );
		wp_localize_script( 'baloa-editor-sidebar-js', 'BALOA_EDITOR', $localized );
	}

	/**
	 * Builds localized configuration and strings for the block editor.
	 */
	private static function get_localized_data( \WP_Post $post, bool $is_premium, bool $ai_active ): array {
		$active_fixes = [];
		if ( class_exists( '\BaloaStructureAuditorSEO\Pro\Services\ReversionService' ) ) {
			$active_fixes = \BaloaStructureAuditorSEO\Pro\Services\ReversionService::get_post_active_fixes( $post->ID );
		}

		$permalink = get_permalink( $post->ID ) ?: '';
		$dashboard_url = admin_url( 'admin.php?page=baloa-structure-auditor-seo' );
		if ( ! empty( $permalink ) ) {
			$dashboard_url = add_query_arg( 'url', rawurlencode( $permalink ), $dashboard_url );
		}

		return [
			'ajax_url'      => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'baloa_structure_auditor_seo_nonce' ),
			'post_id'       => $post->ID,
			'post_url'      => $permalink,
			'post_title'    => $post->post_title,
			'keyword'       => (string) get_post_meta( $post->ID, '_baloa_keyword', true ),
			'mascot_url'    => BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/animation/buho/owl-3d-pod-transparent.png',
			'is_premium'    => $is_premium,
			'ai_active'     => $ai_active,
			'active_fixes'  => $active_fixes,
			'dashboard_url' => $dashboard_url,
			'i18n'          => self::get_i18n_strings(),
		];
	}

	/**
	 * Returns translated strings for the editor sidebar modules.
	 */
	private static function get_i18n_strings(): array {
		return array_merge( self::get_core_editor_i18n(), self::get_sourcing_i18n() );
	}

	/**
	 * General, health, outline, media, and AEO i18n strings.
	 */
	private static function get_core_editor_i18n(): array {
		return [
			// General & Tabs
			'assistant_title'        => __( 'Baloa Editor Assistant', 'baloa-structure-auditor-seo' ),
			'assistant_subtitle'     => __( 'Copiloto de estructura, medios, AEO y fuentes en tiempo real.', 'baloa-structure-auditor-seo' ),
			'keyword_label'          => __( 'Palabra clave objetivo', 'baloa-structure-auditor-seo' ),
			'keyword_placeholder'    => __( 'ej. auditoría seo técnica', 'baloa-structure-auditor-seo' ),
			'keyword_saved'          => __( '✓ Palabra clave guardada', 'baloa-structure-auditor-seo' ),
			'tab_outline'            => __( 'Jerarquía', 'baloa-structure-auditor-seo' ),
			'tab_media'              => __( 'Medios', 'baloa-structure-auditor-seo' ),
			'tab_aeo'                => __( 'AEO', 'baloa-structure-auditor-seo' ),
			'tab_polish'             => __( 'Pulido', 'baloa-structure-auditor-seo' ),
			'tab_citations'          => __( 'Autoridad & Fuentes', 'baloa-structure-auditor-seo' ),

			// Salud Estructural y Dashboard 14 Módulos
			'score_health_label'     => __( 'Salud Estructural en Vivo', 'baloa-structure-auditor-seo' ),
			'score_h1_ok'            => __( 'H1 del título OK', 'baloa-structure-auditor-seo' ),
			'score_h1_missing'       => __( 'Falta título del post (H1)', 'baloa-structure-auditor-seo' ),
			'score_h1_multiple'      => __( 'H1 duplicado en el cuerpo', 'baloa-structure-auditor-seo' ),
			'score_h2_ok'            => __( 'Estructura H2 presente', 'baloa-structure-auditor-seo' ),
			'score_h2_missing'       => __( 'Sin encabezados H2', 'baloa-structure-auditor-seo' ),
			'score_alt_ok'           => __( 'Imágenes con atributo ALT', 'baloa-structure-auditor-seo' ),
			'score_alt_missing'      => __( 'Imágenes sin texto ALT', 'baloa-structure-auditor-seo' ),
			'score_hierarchy_ok'     => __( 'Jerarquía coherente', 'baloa-structure-auditor-seo' ),
			'score_hierarchy_jump'   => __( 'Saltos en jerarquía', 'baloa-structure-auditor-seo' ),
			'score_length_ok'        => __( 'Longitud adecuada (>300 pal.)', 'baloa-structure-auditor-seo' ),
			'score_length_short'     => __( 'Contenido breve (<300 pal.)', 'baloa-structure-auditor-seo' ),
			'active_fixes_badge'     => __( 'AutoFixes Activos en Frontend', 'baloa-structure-auditor-seo' ),
			'open_dashboard_btn'     => __( 'Abrir Auditoría Completa (14 Módulos) ↗', 'baloa-structure-auditor-seo' ),
			'open_dashboard_tip'     => __( 'Escanea este post en el panel principal con análisis SEO, GEO, AEO, CWV y Schemas.', 'baloa-structure-auditor-seo' ),

			// Pestaña Estructura / Jerarquía
			'outline_title'          => __( 'Árbol de Encabezados en Vivo', 'baloa-structure-auditor-seo' ),
			'outline_desc'           => __( 'Inspección jerárquica H1-H6 con navegación directa y detección de saltos.', 'baloa-structure-auditor-seo' ),
			'no_headings'            => __( 'Aún no se han insertado encabezados en este documento.', 'baloa-structure-auditor-seo' ),
			'missing_h1'             => __( 'Falta un encabezado H1 en el contenido.', 'baloa-structure-auditor-seo' ),
			'multiple_h1'            => __( 'Se detectaron múltiples H1. Lo ideal es tener exactamente un H1.', 'baloa-structure-auditor-seo' ),
			'jump_detected'          => __( 'Salto de nivel detectado', 'baloa-structure-auditor-seo' ),
			'empty_heading'          => __( 'Encabezado sin texto', 'baloa-structure-auditor-seo' ),
			'long_heading'           => __( 'Encabezado extenso (>70 car.)', 'baloa-structure-auditor-seo' ),
			'normalize_hierarchy'    => __( 'Normalizar niveles de encabezado', 'baloa-structure-auditor-seo' ),
			'hierarchy_ok'           => __( '✓ Jerarquía de encabezados coherente (sin saltos).', 'baloa-structure-auditor-seo' ),
			'locate_heading'         => __( 'Localizar en editor', 'baloa-structure-auditor-seo' ),

			// Pestaña Imágenes & Alt Text
			'media_title'            => __( 'Auditor de Imágenes y Accesibilidad', 'baloa-structure-auditor-seo' ),
			'media_desc'             => __( 'Verificación de textos alternativos (ALT) para optimización SEO y WCAG.', 'baloa-structure-auditor-seo' ),
			'no_images'              => __( 'No se han insertado bloques de imagen en este post.', 'baloa-structure-auditor-seo' ),
			'total_images'           => __( 'Total imágenes', 'baloa-structure-auditor-seo' ),
			'missing_alt_count'      => __( 'Sin texto ALT', 'baloa-structure-auditor-seo' ),
			'alt_placeholder'        => __( 'Escribe el texto alternativo descriptivo...', 'baloa-structure-auditor-seo' ),
			'has_alt'                => __( 'Con ALT', 'baloa-structure-auditor-seo' ),
			'missing_alt'            => __( 'Falta ALT', 'baloa-structure-auditor-seo' ),
			'locate_image'           => __( 'Localizar imagen', 'baloa-structure-auditor-seo' ),

			// Pestaña AEO & Snippets
			'aeo_title'              => __( 'Optimización para Motores de Respuesta (AEO)', 'baloa-structure-auditor-seo' ),
			'aeo_desc'               => __( 'Adapta tu contenido para que las IAs extraigan respuestas directas.', 'baloa-structure-auditor-seo' ),
			'aeo_guide_title'        => __( '¿Cómo y cuándo aplicar AEO?', 'baloa-structure-auditor-seo' ),
			'aeo_timing_start'       => __( '🟢 Al iniciar redacción', 'baloa-structure-auditor-seo' ),
			'aeo_timing_draft'       => __( '🔵 Durante la redacción', 'baloa-structure-auditor-seo' ),
			'aeo_timing_end'         => __( '🟣 Al finalizar el post', 'baloa-structure-auditor-seo' ),
			'aeo_pos_top'            => __( '📍 Se inserta al inicio (bajo H1)', 'baloa-structure-auditor-seo' ),
			'aeo_pos_cursor'         => __( '📍 Se inserta en la posición del cursor', 'baloa-structure-auditor-seo' ),
			'aeo_pos_bottom'         => __( '📍 Se inserta al pie del contenido', 'baloa-structure-auditor-seo' ),
			'aeo_undo_btn'           => __( '↶ Deshacer Inserción AEO', 'baloa-structure-auditor-seo' ),
			'aeo_undo_toast'         => __( '✓ Inserción AEO deshecha.', 'baloa-structure-auditor-seo' ),
			'aeo_templates_title'    => __( 'Estructuras AEO Disponibles', 'baloa-structure-auditor-seo' ),
			'insert_key_takeaways'   => __( 'Puntos Clave (Key Takeaways)', 'baloa-structure-auditor-seo' ),
			'key_takeaways_desc'     => __( 'Resumen ejecutivo inicial que alimenta los resúmenes de IA.', 'baloa-structure-auditor-seo' ),
			'insert_quick_answer'    => __( 'Respuesta Directa / Definición', 'baloa-structure-auditor-seo' ),
			'quick_answer_desc'      => __( 'Párrafo conciso (40-60 palabras) respondiendo una duda exacta.', 'baloa-structure-auditor-seo' ),
			'insert_comparison_table'=> __( 'Tabla Comparativa o de Datos', 'baloa-structure-auditor-seo' ),
			'comparison_table_desc'  => __( 'Estructura tabular de alta densidad factual valorada por LLMs.', 'baloa-structure-auditor-seo' ),
			'insert_faq_section'     => __( 'Sección FAQ (Opcional)', 'baloa-structure-auditor-seo' ),
			'faq_desc'               => __( 'Preguntas frecuentes útiles para posts transaccionales o soporte.', 'baloa-structure-auditor-seo' ),
			'takeaways_inserted'     => __( '✓ Bloque de Puntos Clave insertado al inicio.', 'baloa-structure-auditor-seo' ),
			'quick_answer_inserted'  => __( '✓ Bloque de Respuesta Rápida insertado.', 'baloa-structure-auditor-seo' ),
			'table_inserted'         => __( '✓ Tabla comparativa insertada.', 'baloa-structure-auditor-seo' ),
			'faq_inserted'           => __( '✓ Sección FAQ insertada al final del contenido.', 'baloa-structure-auditor-seo' ),
			'no_questions'           => __( 'No se encontraron preguntas en encabezados.', 'baloa-structure-auditor-seo' ),
			'question_found'         => __( 'Pregunta detectada', 'baloa-structure-auditor-seo' ),
			'answer_target'          => __( 'Objetivo respuesta: 40-60 palabras.', 'baloa-structure-auditor-seo' ),
			'words_label'            => __( 'palabras', 'baloa-structure-auditor-seo' ),
			'answer_optimal'         => __( '✓ Longitud óptima para fragmento directo (AI Overview).', 'baloa-structure-auditor-seo' ),
			'answer_short'           => __( '⚠️ Respuesta breve (<35 palabras). Añade más contexto conciso.', 'baloa-structure-auditor-seo' ),
			'answer_long'            => __( '⚠️ Respuesta extensa (>70 palabras). Puede no ser elegida.', 'baloa-structure-auditor-seo' ),
			'no_answer_block'        => __( '⚠️ No hay un bloque de párrafo inmediatamente después.', 'baloa-structure-auditor-seo' ),
		];
	}

	/**
	 * Citations, glossary, and sourcing i18n strings.
	 */
	private static function get_sourcing_i18n(): array {
		return [
			'sidebar_title'          => __( 'Autoridad Temática & Fuentes Reconocidas', 'baloa-structure-auditor-seo' ),
			'sidebar_desc'           => __( 'Proporciona definiciones canónicas y referencias de fuentes reconocidas.', 'baloa-structure-auditor-seo' ),
			'search_biblio_btn'      => __( 'Analizar Términos Clave del Post', 'baloa-structure-auditor-seo' ),
			'searching_biblio'       => __( 'Extrayendo conceptos significativos y consultando fuentes...', 'baloa-structure-auditor-seo' ),
			'reanalyze_btn'          => __( 'Actualizar Análisis de Términos', 'baloa-structure-auditor-seo' ),
			'no_claims'              => __( 'Pulsa "Analizar Términos Clave del Post" o busca una palabra individual abajo.', 'baloa-structure-auditor-seo' ),
			'term_search_placeholder'=> __( 'Buscar término en Glosario o Fuentes...', 'baloa-structure-auditor-seo' ),
			'term_search_btn'        => __( 'Consultar', 'baloa-structure-auditor-seo' ),
			'searching_term'         => __( 'Consultando...', 'baloa-structure-auditor-seo' ),
			'term_not_found'         => __( 'No se encontraron definiciones para este término.', 'baloa-structure-auditor-seo' ),
			'internal_match_label'   => __( 'Glosario del Sitio (Interno)', 'baloa-structure-auditor-seo' ),
			'external_source_label'  => __( 'Fuente Reconocida', 'baloa-structure-auditor-seo' ),
			'insert_def_btn'         => __( 'Insertar Definición', 'baloa-structure-auditor-seo' ),
			'def_inserted_toast'     => __( '✓ Bloque de definición insertado en el editor.', 'baloa-structure-auditor-seo' ),
			'backed_badge'           => __( 'Enlazado en Texto', 'baloa-structure-auditor-seo' ),
			'unbacked_badge'         => __( 'Pendiente de Enlazar', 'baloa-structure-auditor-seo' ),
			'partial_badge'          => __( 'Fuente Sugerida', 'baloa-structure-auditor-seo' ),
			'source_suggested'       => __( 'Fuente de autoridad sugerida:', 'baloa-structure-auditor-seo' ),
			'suggested_anchor'       => __( 'Texto ancla sugerido:', 'baloa-structure-auditor-seo' ),
			'locate_block'           => __( 'Localizar bloque', 'baloa-structure-auditor-seo' ),
			'copy_citation'          => __( 'Copiar cita con referencia', 'baloa-structure-auditor-seo' ),
			'apply_all_btn'          => __( '⚡ Aplicar Todo en 1 Clic (Enlazar en texto + Glosario al pie)', 'baloa-structure-auditor-seo' ),
			'link_all_btn'           => __( '🔗 Enlazar Términos en el Texto (1 Clic)', 'baloa-structure-auditor-seo' ),
			'insert_biblio'          => __( '📚 Insertar Glosario / Bibliografía al pie del post', 'baloa-structure-auditor-seo' ),
			'biblio_heading'         => __( 'Glosario de Términos y Fuentes Consultadas', 'baloa-structure-auditor-seo' ),
			'biblio_success'         => __( '✓ Bloque de referencias insertado al pie del post.', 'baloa-structure-auditor-seo' ),
			'citation_copied'        => __( '✓ Cita copiada al portapapeles.', 'baloa-structure-auditor-seo' ),
			'undo_btn'               => __( '↶ Deshacer Último Cambio', 'baloa-structure-auditor-seo' ),
			'undo_success'           => __( '✓ Última acción deshecha con éxito.', 'baloa-structure-auditor-seo' ),
			'bulk_linked_success'    => __( '✓ Términos enlazados automáticamente con fuentes de autoridad.', 'baloa-structure-auditor-seo' ),
			'no_terms_to_link'       => __( 'Los términos clave ya están enlazados o no se encontraron en el texto.', 'baloa-structure-auditor-seo' ),
		];
	}
}
