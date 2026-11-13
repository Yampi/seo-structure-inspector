<?php
declare(strict_types=1);

/**
 * Template: Search Console (Pro)
 * Asistente de conexión con cuenta de servicio y panel de datos. Los datos se cargan por AJAX
 * (assets/admin-search-console.js); aquí solo hay textos y estructura.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$bgsc_theme     = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'ui_theme', 'dark' );
$bgsc_crypto_ok = ! empty( $gsc_crypto_ok );

/**
 * Bloques de estado de una sección: cargando, error con reintento y vacío.
 */
$bgsc_states = static function ( string $key, string $empty ): void {
    ?>
    <div class="bgsc-state" x-show="isLoading('<?php echo esc_attr( $key ); ?>')">
        <span class="bgsc-spinner" aria-hidden="true"></span>
        <?php esc_html_e( 'Cargando datos…', 'baloa-structure-auditor-seo' ); ?>
    </div>
    <div class="bgsc-state bgsc-state-error" x-show="isError('<?php echo esc_attr( $key ); ?>')" style="display:none;">
        <p><strong><?php esc_html_e( 'No se pudo cargar esta sección.', 'baloa-structure-auditor-seo' ); ?></strong> <span x-text="sec('<?php echo esc_attr( $key ); ?>').error"></span></p>
        <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="loadSection('<?php echo esc_attr( $key ); ?>')"><?php esc_html_e( 'Reintentar', 'baloa-structure-auditor-seo' ); ?></button>
    </div>
    <div class="bgsc-state bgsc-state-empty" x-show="isEmpty('<?php echo esc_attr( $key ); ?>')" style="display:none;">
        <?php echo esc_html( $empty ); ?>
    </div>
    <div class="bgsc-notice bgsc-notice-warn" x-show="sec('<?php echo esc_attr( $key ); ?>').data && sec('<?php echo esc_attr( $key ); ?>').data.cache_failed" style="display:none;">
        <?php esc_html_e( 'Los datos se muestran, pero no se pudieron guardar en la caché de WordPress (posiblemente son demasiado grandes para la base de datos). Cada vez que abras esta página se volverán a pedir a Google. Si ocurre siempre, pide a tu hosting que aumente max_allowed_packet de MySQL.', 'baloa-structure-auditor-seo' ); ?>
    </div>
    <?php
};
?>
<div class="seoi-dashboard-root bgsc-root" data-theme="<?php echo esc_attr( $bgsc_theme ); ?>" x-data="baloaGsc" x-cloak>
    <?php
    \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/sidebar', [
        'current_page'   => 'search-console',
        'is_spa'         => false,
        'bsa_is_premium' => true,
    ] );
    ?>

    <div class="main">
        <header class="topbar">
            <h2 class="bgsc-title"><?php esc_html_e( 'Search Console', 'baloa-structure-auditor-seo' ); ?></h2>
            <div class="topbar-right" x-show="isReady()" style="display:none;">
                <span class="topbar-meta" x-show="lastFetched" x-text="lastFetchedLabel()"></span>
                <button type="button" class="bgsc-bdg bgsc-b-g" @click="showConnection = !showConnection" :aria-expanded="showConnection ? 'true' : 'false'" aria-controls="bgsc-connection" x-text="'<?php echo esc_js( __( 'Conectado', 'baloa-structure-auditor-seo' ) ); ?> · ' + propertyLabel()"></button>
                <button type="button" class="btn btn-secondary" @click="refreshAll()" :disabled="busy.refresh">
                    <span x-show="!busy.refresh"><?php esc_html_e( 'Actualizar datos', 'baloa-structure-auditor-seo' ); ?></span>
                    <span x-show="busy.refresh"><?php esc_html_e( 'Actualizando…', 'baloa-structure-auditor-seo' ); ?></span>
                </button>
            </div>
        </header>

        <div class="content">
            <div class="bgsc-wrap">

                <?php if ( ! $bgsc_crypto_ok ) : ?>
                <div class="bgsc-notice bgsc-notice-error">
                    <?php esc_html_e( 'Este servidor no tiene la extensión OpenSSL de PHP con AES-256-GCM. Es necesaria para guardar la clave cifrada y firmar las peticiones a Google. Pide a tu hosting que la active; mientras tanto no se puede conectar Search Console. El registro de 404 y las redirecciones sí funcionan.', 'baloa-structure-auditor-seo' ); ?>
                </div>
                <?php endif; ?>

                <div class="bgsc-state" x-show="!loaded">
                    <span class="bgsc-spinner" aria-hidden="true"></span>
                    <?php esc_html_e( 'Comprobando la conexión…', 'baloa-structure-auditor-seo' ); ?>
                </div>

                <div class="bgsc-notice bgsc-notice-error" x-show="globalError" x-text="globalError" style="display:none;"></div>

                <?php require __DIR__ . '/partials/search-console-wizard.php'; ?>

                <!-- Barra de conexión -->
                <section class="bgsc-card bgsc-connection" id="bgsc-connection" x-show="loaded && state.connected && !showWizard && (showConnection || !isReady())" style="display:none;">
                    <div class="bgsc-connection-info">
                        <div>
                            <span class="bgsc-label-sm"><?php esc_html_e( 'Cuenta de servicio', 'baloa-structure-auditor-seo' ); ?></span>
                            <code x-text="state.account ? state.account.client_email : ''"></code>
                        </div>
                        <div>
                            <span class="bgsc-label-sm"><?php esc_html_e( 'Propiedad', 'baloa-structure-auditor-seo' ); ?></span>
                            <span x-text="state.property ? state.property.site_url : '<?php echo esc_js( __( 'Sin elegir', 'baloa-structure-auditor-seo' ) ); ?>'"></span>
                            <span class="bgsc-pill" x-show="state.property" x-text="permissionLabel(state.property ? state.property.permission : '')"></span>
                        </div>
                    </div>
                    <div class="bgsc-actions">
                        <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="openWizard(6); testConnection()"><?php esc_html_e( 'Probar conexión', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="openWizard(6); loadProperties()"><?php esc_html_e( 'Cambiar propiedad', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" class="btn btn-outline bgsc-btn-sm" @click="disconnect()"><?php esc_html_e( 'Desconectar', 'baloa-structure-auditor-seo' ); ?></button>
                    </div>
                </section>

                <!-- Panel -->
                <div class="bgsc-panels" x-show="loaded && !showWizard" style="display:none;">
                    <nav class="bgsc-tabs" role="tablist" x-ref="tabs">
                        <button type="button" role="tab" id="bgsc-tab-overview" aria-controls="bgsc-panel-overview" x-show="isReady()" :aria-selected="tab === 'overview' ? 'true' : 'false'" :class="{ active: tab === 'overview' }" @click="selectTab('overview')"><?php esc_html_e( 'Resumen', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" role="tab" id="bgsc-tab-performance" aria-controls="bgsc-panel-performance" x-show="isReady()" :aria-selected="tab === 'performance' ? 'true' : 'false'" :class="{ active: tab === 'performance' }" @click="selectTab('performance')"><?php esc_html_e( 'Rendimiento', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" role="tab" id="bgsc-tab-indexing" aria-controls="bgsc-panel-indexing" :aria-selected="tab === 'indexing' ? 'true' : 'false'" :class="{ active: tab === 'indexing' }" @click="selectTab('indexing')"><?php esc_html_e( 'Indexación', 'baloa-structure-auditor-seo' ); ?></button>
                        <button type="button" role="tab" id="bgsc-tab-broken" aria-controls="bgsc-panel-broken" :aria-selected="tab === 'broken' ? 'true' : 'false'" :class="{ active: tab === 'broken' }" @click="selectTab('broken')"><?php esc_html_e( 'Errores y redirecciones', 'baloa-structure-auditor-seo' ); ?> <span class="bgsc-bdg bgsc-b-r" x-show="items('broken').length" x-text="num(items('broken').length)"></span></button>
                        <button type="button" role="tab" id="bgsc-tab-report" aria-controls="bgsc-panel-report" x-show="isReady()" :aria-selected="tab === 'report' ? 'true' : 'false'" :class="{ active: tab === 'report' }" @click="selectTab('report')"><?php esc_html_e( 'Informe de IA', 'baloa-structure-auditor-seo' ); ?></button>
                    </nav>

                    <?php require __DIR__ . '/partials/search-console-overview.php'; ?>
                    <?php require __DIR__ . '/partials/search-console-performance.php'; ?>
                    <?php require __DIR__ . '/partials/search-console-indexing.php'; ?>
                    <?php require __DIR__ . '/partials/search-console-broken.php'; ?>
                    <?php require __DIR__ . '/partials/search-console-report.php'; ?>

                    <footer class="bgsc-card bgsc-footer" style="margin-top: 24px;">
                        <p><?php esc_html_e( 'Para filtrar por país, dispositivo o fechas a medida, o ver el informe completo de indexación, usa Search Console.', 'baloa-structure-auditor-seo' ); ?></p>
                        <a class="btn btn-secondary" href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir Search Console', 'baloa-structure-auditor-seo' ); ?></a>
                    </footer>
                </div>

            </div>
        </div>
    </div>
</div>
