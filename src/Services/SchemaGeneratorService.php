<?php
/**
 * BaloaStructureAuditorSEO\Services\SchemaGeneratorService
 *
 * Intercepts public post loading to inject JSON-LD schemas and handles editor schema saving.
 *
 * @package SEO_Structure_Inspector
 * @since   2.5.0
 */

declare(strict_types=1);

namespace BaloaStructureAuditorSEO\Services;

use BaloaStructureAuditorSEO\Domain\Semantic\JsonLdGraph;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SchemaGeneratorService {

	/**
	 * Register schema-related action and filter hooks.
	 */
	public static function register_hooks(): void {
		add_action( 'wp_head', [ __CLASS__, 'inject_schema_in_head' ], 10 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_schema_builder_assets' ] );
		add_action( 'wp_ajax_baloa_structure_auditor_seo_save_schema', [ __CLASS__, 'ajax_save_schema' ] );
	}

	/**
	 * Inject the compiled JSON-LD graph into the public header.
	 */
	public static function inject_schema_in_head(): void {
		if ( ! is_singular() ) {
			return;
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return;
		}

		$schema_data = get_post_meta( $post_id, '_baloa_json_ld_schema', true );
		if ( empty( $schema_data ) || ! is_array( $schema_data ) ) {
			return;
		}

		try {
			$graph    = new JsonLdGraph( $schema_data );
			$compiled = $graph->compile();
			if ( ! empty( $compiled ) ) {
				echo "\n<!-- Baloa Structure Auditor - JSON-LD Schema -->\n";
				wp_print_inline_script_tag( $compiled, [ 'type' => 'application/ld+json' ] );
			}
		} catch ( \Throwable $e ) {
			\BaloaStructureAuditorSEO\Core\Logger::error( 'Schema Injection Error: ' . $e->getMessage() );
		}
	}

	/**
	 * Enqueue the schema builder asset script on the post editor page.
	 */
	public static function enqueue_schema_builder_assets( string $hook ): void {
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}

		wp_enqueue_script(
			'baloa-admin-schema-builder',
			\BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/js/admin-schema-builder.js',
			[ 'jquery' ],
			\BALOA_STRUCTURE_AUDITOR_SEO_VERSION,
			true
		);

		$post_id = get_the_ID();
		wp_localize_script(
			'baloa-admin-schema-builder',
			'baloaSchemaBuilder',
			[
				'nonce'   => wp_create_nonce( 'baloa_structure_auditor_seo_schema_builder_nonce' ),
				'post_id' => $post_id,
				'schema'  => get_post_meta( $post_id, '_baloa_json_ld_schema', true ) ?: [],
			]
		);
	}

	/**
	 * AJAX callback to validate and save the schema graph.
	 */
	public static function ajax_save_schema(): void {
		check_ajax_referer( 'baloa_structure_auditor_seo_schema_builder_nonce', 'nonce' );

		$post_id = filter_input( INPUT_POST, 'post_id', FILTER_VALIDATE_INT );
		if ( ! $post_id ) {
			wp_send_json_error( [ 'message' => __( 'ID de post inválido.', 'baloa-structure-auditor-seo' ) ], 400 );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'No tienes permisos para editar este contenido.', 'baloa-structure-auditor-seo' ) ], 403 );
		}

		$schema_json = isset( $_POST['schema_nodes'] ) ? wp_unslash( $_POST['schema_nodes'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$nodes = json_decode( (string) $schema_json, true );
		
		if ( ! is_array( $nodes ) ) {
			wp_send_json_error( [ 'message' => __( 'JSON inválido.', 'baloa-structure-auditor-seo' ) ], 400 );
		}

		try {
			// Validate using our domain entity logic
			$graph = new JsonLdGraph( $nodes );
			update_post_meta( $post_id, '_baloa_json_ld_schema', $graph->get_nodes() );
			wp_send_json_success( [ 'message' => __( 'Esquema guardado y validado correctamente.', 'baloa-structure-auditor-seo' ) ] );
		} catch ( \Throwable $e ) {
			wp_send_json_error( [ 'message' => esc_html( $e->getMessage() ) ], 400 );
		}
	}
}
