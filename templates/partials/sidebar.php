<?php
declare(strict_types=1);

/**
 * Partial: Sidebar Aside Navigation
 * Renders the unified sidebar navigation for the dashboard and standalone admin pages.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_page     = $current_page ?? 'dashboard';
$is_spa           = ! empty( $is_spa );
$bsa_is_premium   = isset( $bsa_is_premium ) ? (bool) $bsa_is_premium : \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium();
$bsa_core_mods    = \BaloaStructureAuditorSEO\Admin\AdminPage::get_core_modules();
$bsa_group_titles = \BaloaStructureAuditorSEO\Admin\AdminPage::get_group_titles();
?>
<aside class="sidebar">
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo' ) ); ?>" class="logo" <?php if ( $is_spa ) : ?>@click.prevent="setModule('resumen')"<?php endif; ?> style="text-decoration: none; color: inherit;">
        <div class="logo-icon" aria-hidden="true">
            <?php \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/mascot', [ 'size' => 36, 'class' => 'logo-mascot' ] ); ?>
        </div>
        <div class="logo-text">
            <strong>BALOA</strong>
            <span><?php echo esc_html__( 'Structure Auditor', 'baloa-structure-auditor-seo' ); ?></span>
        </div>
    </a>

    <nav class="sidebar-nav">
        <a class="nav-item <?php echo ( $current_page === 'dashboard' && ! $is_spa ) ? 'active' : ''; ?>" <?php if ( $is_spa ) : ?>:class="{ active: state.activeModule === 'resumen' }" href="#" @click.prevent="setModule('resumen')"<?php else : ?>href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo' ) ); ?>"<?php endif; ?>>
            <span class="nav-left">
                <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'layout-dashboard', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php echo esc_html__( 'Resumen', 'baloa-structure-auditor-seo' ); ?>
            </span>
            <?php if ( $is_spa ) : ?>
            <span class="score-badge" :class="badgeClass(state.lastDashboardResult?.global_score)" x-text="state.lastDashboardResult?.global_score ?? '—'">—</span>
            <?php endif; ?>
        </a>

        <a class="nav-item" <?php if ( $is_spa ) : ?>:class="{ active: state.activeModule === 'problemas' }" href="#" @click.prevent="setModule('problemas')"<?php else : ?>href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo&module=problemas' ) ); ?>"<?php endif; ?>>
            <span class="nav-left">
                <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-triangle', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php echo esc_html__( 'Problemas', 'baloa-structure-auditor-seo' ); ?>
            </span>
            <?php if ( $is_spa ) : ?>
            <span class="score-badge badge-red" x-show="(state.globalProblems || []).filter(p => p.severity === 'critical' || p.severity === 'error').length > 0" x-text="(state.globalProblems || []).filter(p => p.severity === 'critical' || p.severity === 'error').length">0</span>
            <?php endif; ?>
        </a>

        <?php foreach ( $bsa_group_titles as $bsa_group_key => $bsa_group_title ) : ?>
        <div class="nav-pillar-group">
            <div class="nav-pillar-header"><?php echo esc_html( $bsa_group_title ); ?></div>
            <?php
            foreach ( $bsa_core_mods as $mod_key => $mod_info ) :
                if ( ( $mod_info['group'] ?? '' ) !== $bsa_group_key ) {
                    continue;
                }
            ?>
            <a class="nav-item" <?php if ( $is_spa ) : ?>:class="{ active: state.activeModule === '<?php echo esc_attr( $mod_key ); ?>' }" href="#" @click.prevent="setModule('<?php echo esc_attr( $mod_key ); ?>')"<?php else : ?>href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo&module=' . $mod_key ) ); ?>"<?php endif; ?>>
                <span class="nav-left">
                    <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( $mod_info['icon'], [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <?php echo esc_html( $mod_info['label'] ?? $mod_info['name'] ); ?>
                </span>
                <?php if ( $is_spa ) : ?>
                <span class="baloa-nav-deferred-badge" x-show="(state.deferredModules || []).includes('<?php echo esc_attr( $mod_key ); ?>')" title="<?php echo esc_attr__( 'Evaluando en diferido...', 'baloa-structure-auditor-seo' ); ?>">
                    <svg class="baloa-deferred-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                    </svg>
                </span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="nav-pillar-group">
            <div class="nav-pillar-header"><?php echo esc_html__( 'Herramientas', 'baloa-structure-auditor-seo' ); ?></div>
            <a class="nav-item" <?php if ( $is_spa ) : ?>:class="{ active: state.activeModule === 'optimizar' || state.activeModule === 'sitemap' || state.activeModule === 'recommendations' }" href="#" @click.prevent="setModule('optimizar')"<?php else : ?>href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-structure-auditor-seo&module=optimizar' ) ); ?>"<?php endif; ?>>
                <span class="nav-left">
                    <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <?php echo esc_html__( 'Centro de Optimización', 'baloa-structure-auditor-seo' ); ?>
                </span>
            </a>
            <?php if ( $bsa_is_premium && \BaloaStructureAuditorSEO\Core\Capabilities::user_can_manage_settings() ) : ?>
            <a class="nav-item <?php echo ( $current_page === 'search-console' ) ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-search-console' ) ); ?>">
                <span class="nav-left">
                    <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chart-bar', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <?php echo esc_html__( 'Search Console', 'baloa-structure-auditor-seo' ); ?>
                </span>
            </a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="sidebar-footer">
        <a class="nav-item <?php echo ( $current_page === 'glossary' ) ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-glossary' ) ); ?>">
            <span class="nav-left">
                <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'book-open', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php echo esc_html__( 'Glosario', 'baloa-structure-auditor-seo' ); ?>
            </span>
        </a>
        <?php if ( $bsa_is_premium ) : ?>
        <a class="nav-item <?php echo ( $current_page === 'reversion' ) ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-reversion' ) ); ?>">
            <span class="nav-left">
                <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'rotate-ccw', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php echo esc_html__( 'Control de Cambios', 'baloa-structure-auditor-seo' ); ?>
            </span>
        </a>
        <?php endif; ?>
        <a class="nav-item <?php echo ( $current_page === 'settings' ) ? 'active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-settings' ) ); ?>">
            <span class="nav-left">
                <span class="nav-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'gear', [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php echo esc_html__( 'Configuración', 'baloa-structure-auditor-seo' ); ?>
            </span>
        </a>
    </div>
</aside>
