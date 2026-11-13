<?php
/**
 * Template: Meta Box - Modern Design
 * @var string $permalink
 * @var string $keyword
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="baloa-metabox">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">⬇ <?php echo esc_html__( 'Baloa Structure Auditor for SEO', 'baloa-structure-auditor-seo' ); ?></h3>
        </div>
        <div class="baloa-form-row">
            <input
                type="text"
                id="baloa-keyword-input"
                name="baloa_structure_auditor_seo_keyword"
                class="baloa-input baloa-input--kw"
                placeholder="<?php echo esc_attr__( 'Palabra clave objetivo', 'baloa-structure-auditor-seo' ); ?>"
                value="<?php echo esc_attr( $keyword ); ?>"
                autocomplete="off"
            />
            <button
                id="baloa-analyze-btn"
                class="baloa-btn"
                data-url="<?php echo esc_attr( $permalink ); ?>"
                <?php disabled( ! $permalink ); ?>
            >
                <?php if ( ! empty( $permalink ) ) : ?>
                    <?php esc_html_e( 'Analizar', 'baloa-structure-auditor-seo' ); ?>
                <?php else : ?>
                    <?php esc_html_e( 'Guarda primero el post', 'baloa-structure-auditor-seo' ); ?>
                <?php endif; ?>
            </button>
        </div>

        <div id="baloa-results" class="baloa-results" style="display:none;"></div>
        <div id="baloa-loading" class="baloa-loading" style="display:none;">
            <span class="baloa-spinner"></span> <?php echo esc_html__( 'Analizando...', 'baloa-structure-auditor-seo' ); ?>
        </div>
    </div>
</div>
<?php wp_nonce_field( 'baloa_structure_auditor_seo_save_keyword', 'baloa_structure_auditor_seo_keyword_nonce' ); ?>
