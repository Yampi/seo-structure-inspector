<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Admin\MetaBox
 * Meta box â€” appears inside the post/page editor.
 */

namespace BaloaStructureAuditorSEO\Admin;

if ( ! defined( 'ABSPATH' ) ) exit;

class MetaBox {

    public static function register_hooks(): void {
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_box' ], 10, 2 );
        add_action( 'save_post', [ __CLASS__, 'save_keyword' ] );
    }

    public static function add_meta_box( string $post_type = '', ?\WP_Post $post = null ): void {
        // Option A: When Gutenberg block editor is active, omit legacy metabox to keep the editor clean.
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
            return;
        }
        if ( $post instanceof \WP_Post && function_exists( 'use_block_editor_for_post' ) && use_block_editor_for_post( $post ) ) {
            return;
        }

        $screens = [ 'post', 'page' ];
        foreach ( $screens as $s ) {
            add_meta_box(
                'baloa-meta-box',
                __( 'Baloa Structure Auditor for SEO', 'baloa-structure-auditor-seo' ),
                [ __CLASS__, 'render' ],
                $s,
                'normal',
                'high'
            );
        }
    }

    public static function render( \WP_Post $post ): void {
        $permalink = get_permalink( $post->ID ) ?: '';
        $keyword   = get_post_meta( $post->ID, '_baloa_keyword', true );

        \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'meta-box', compact( 'permalink', 'keyword' ) );
    }

    public static function save_keyword( int $post_id ): void {
        $raw_nonce = isset( $_POST['baloa_structure_auditor_seo_keyword_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['baloa_structure_auditor_seo_keyword_nonce'] ) ) : '';
        if (
            empty( $raw_nonce ) ||
            ! wp_verify_nonce( $raw_nonce, 'baloa_structure_auditor_seo_save_keyword' )
        ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $keyword     = isset( $_POST['baloa_structure_auditor_seo_keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['baloa_structure_auditor_seo_keyword'] ) ) : '';
        update_post_meta( $post_id, '_baloa_keyword', $keyword );
    }
}