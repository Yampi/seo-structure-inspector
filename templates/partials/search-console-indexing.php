<?php
declare(strict_types=1);

/**
 * Partial: pestaña Indexación y sitemaps del panel de Search Console.
 * Requiere $bgsc_states (definido en templates/search-console-page.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\InspectionService;
?>
<div x-show="tab === 'indexing'" role="tabpanel" id="bgsc-panel-indexing" aria-labelledby="bgsc-tab-indexing" style="display:none;">

    <div class="bgsc-notice" x-show="!isReady()" style="display:none;">
        <?php esc_html_e( 'Los sitemaps y la inspección de URL necesitan Search Console conectado. IndexNow funciona sin conexión.', 'baloa-structure-auditor-seo' ); ?>
        <button type="button" class="bgsc-link" @click="openWizard(1)"><?php esc_html_e( 'Conectar Search Console', 'baloa-structure-auditor-seo' ); ?></button>
    </div>

    <!-- Sitemaps -->
    <section class="bgsc-card" id="bgsc-sitemaps" x-show="isReady()">
        <h3><?php esc_html_e( 'Sitemaps en Search Console', 'baloa-structure-auditor-seo' ); ?></h3>
        <p class="bgsc-desc"><?php esc_html_e( 'Estado de los sitemaps enviados a esta propiedad: última lectura de Google, errores y avisos.', 'baloa-structure-auditor-seo' ); ?></p>
        <?php $bgsc_states( 'sitemaps', __( 'Esta propiedad no tiene ningún sitemap enviado en Search Console.', 'baloa-structure-auditor-seo' ) ); ?>
        <div class="bgsc-table-wrap" x-show="isFilled('sitemaps')" style="display:none;">
            <table class="bgsc-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Sitemap', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Estado', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Última lectura', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'URLs enviadas', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Errores', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Avisos', 'baloa-structure-auditor-seo' ); ?></th>
                </tr></thead>
                <tbody>
                    <template x-for="row in items('sitemaps')" :key="row.path">
                        <tr>
                            <td class="bgsc-url"><a :href="row.path" target="_blank" rel="noopener noreferrer" x-text="shortUrl(row.path)"></a> <span class="bgsc-pill" x-show="row.is_index"><?php esc_html_e( 'índice', 'baloa-structure-auditor-seo' ); ?></span></td>
                            <td x-text="row.is_pending ? '<?php echo esc_js( __( 'Pendiente de procesar', 'baloa-structure-auditor-seo' ) ); ?>' : (row.errors > 0 ? '<?php echo esc_js( __( 'Con errores', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Procesado', 'baloa-structure-auditor-seo' ) ); ?>')"></td>
                            <td x-text="row.last_downloaded ? date(row.last_downloaded) : '<?php echo esc_js( __( 'Aún no leído por Google', 'baloa-structure-auditor-seo' ) ); ?>'"></td>
                            <td x-text="num(row.contents.reduce((s, c) => s + c.submitted, 0))"></td>
                            <td :class="{ 'bgsc-bad': row.errors > 0 }" x-text="num(row.errors)"></td>
                            <td :class="{ 'bgsc-warn': row.warnings > 0 }" x-text="num(row.warnings)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="bgsc-submit" x-show="sec('sitemaps').status === 'ready'" style="display:none;">
            <label class="bgsc-label" for="bgsc-feed"><?php esc_html_e( 'Enviar un sitemap a Search Console', 'baloa-structure-auditor-seo' ); ?></label>
            <p class="bgsc-desc" x-show="sec('sitemaps').data && !sec('sitemaps').data.can_submit"><?php esc_html_e( 'La cuenta de servicio tiene permiso Restringido y Google no le permite enviar sitemaps. Cámbiala a Completo en Search Console → Ajustes → Usuarios y permisos, o envía el sitemap a mano en Search Console → Sitemaps.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="bgsc-inline">
                <input type="url" id="bgsc-feed" class="url-input" x-model="feedUrl" placeholder="<?php echo esc_attr( home_url( '/wp-sitemap.xml' ) ); ?>">
                <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="submitSitemap()" :disabled="busy.sitemap || !feedUrl"><?php esc_html_e( 'Enviar sitemap', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
            <div class="bgsc-notice" :class="sitemapMsg.ok ? 'bgsc-notice-ok' : 'bgsc-notice-error'" x-show="sitemapMsg.text" x-text="sitemapMsg.text" style="display:none;"></div>
        </div>
    </section>

    <!-- Inspección de URL -->
    <section class="bgsc-card" id="bgsc-inspection" x-show="isReady()">
        <div class="bgsc-card-head">
            <div>
                <h3><?php esc_html_e( 'Inspección de URL por lotes', 'baloa-structure-auditor-seo' ); ?></h3>
                <p class="bgsc-desc"><?php echo esc_html( sprintf(
                    /* translators: 1: max urls, 2: daily limit, 3: cache days */
                    __( 'Pregunta a Google por el estado de indexación de hasta %1$d URLs del sitemap. Se usan como máximo %2$d inspecciones al día por propiedad (Google permite 2000) y cada resultado se reutiliza durante %3$d días. Mantén esta página abierta mientras avanza.', 'baloa-structure-auditor-seo' ),
                    InspectionService::MAX_URLS,
                    InspectionService::DAILY_LIMIT,
                    InspectionService::CACHE_DAYS
                ) ); ?></p>
            </div>
        </div>
        <div class="bgsc-inspect-bar" x-show="sec('inspection').data" style="display:none;">
            <span x-text="inspectionLabel()"></span>
            <div class="bgsc-progress" x-show="inspect.running || (inspectStatus().pending > 0)"><div class="bgsc-progress-fill" :style="'width:' + inspectionPct() + '%'"></div></div>
        </div>
        <div class="bgsc-actions">
            <button type="button" class="btn btn-primary bgsc-btn-sm" x-show="!inspect.running && inspectStatus().pending === 0" @click="startInspection(false)" :disabled="busy.inspect"><?php esc_html_e( 'Inspeccionar URLs del sitemap', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" class="btn btn-primary bgsc-btn-sm" x-show="!inspect.running && inspectStatus().pending > 0" @click="runInspection()"><?php esc_html_e( 'Continuar la cola', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" class="btn btn-secondary bgsc-btn-sm" x-show="inspect.running" @click="inspect.running = false"><?php esc_html_e( 'Pausar', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" class="btn btn-outline bgsc-btn-sm" x-show="!inspect.running && inspectStatus().pending > 0" @click="cancelInspection()"><?php esc_html_e( 'Vaciar la cola', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" class="btn btn-outline bgsc-btn-sm" x-show="!inspect.running && inspectStatus().pending === 0 && inspectStatus().inspected > 0" @click="startInspection(true)" :disabled="busy.inspect"><?php esc_html_e( 'Volver a inspeccionar todo', 'baloa-structure-auditor-seo' ); ?></button>
        </div>
        <div class="bgsc-notice bgsc-notice-error" x-show="inspect.error" x-text="inspect.error" style="display:none;"></div>
        <div class="bgsc-notice" x-show="inspect.info" x-text="inspect.info" style="display:none;"></div>
        <?php $bgsc_states( 'inspection', __( 'Aún no se ha inspeccionado ninguna URL. Pulsa "Inspeccionar URLs del sitemap".', 'baloa-structure-auditor-seo' ) ); ?>

        <div x-show="isFilled('inspection')" style="display:none;">
            <label class="bgsc-check"><input type="checkbox" x-model="inspect.onlyIssues"> <?php esc_html_e( 'Mostrar solo URLs con problemas', 'baloa-structure-auditor-seo' ); ?></label>
            <p class="bgsc-desc"><?php esc_html_e( '«Pedir indexación en Google»: se abre Search Console con la URL ya inspeccionada; pulsa «Solicitar indexación». Google limita cuántas puedes pedir al día.', 'baloa-structure-auditor-seo' ); ?></p>
            <div class="bgsc-state bgsc-state-empty" x-show="inspect.onlyIssues && inspectionRows().length === 0" style="display:none;">
                <?php esc_html_e( 'Ninguna de las URLs inspeccionadas tiene problemas. Desmarca la casilla para verlas todas.', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <div class="bgsc-table-wrap" x-show="inspectionRows().length > 0">
                <table class="bgsc-table">
                    <thead><tr>
                        <th><?php esc_html_e( 'URL', 'baloa-structure-auditor-seo' ); ?></th>
                        <th><?php esc_html_e( 'Estado en Google', 'baloa-structure-auditor-seo' ); ?></th>
                        <th><?php esc_html_e( 'Problemas detectados', 'baloa-structure-auditor-seo' ); ?></th>
                        <th><?php esc_html_e( 'Resultados enriquecidos', 'baloa-structure-auditor-seo' ); ?></th>
                        <th><span class="screen-reader-text"><?php esc_html_e( 'Acciones', 'baloa-structure-auditor-seo' ); ?></span></th>
                    </tr></thead>
                    <tbody>
                        <template x-for="row in inspectionRows()" :key="row.url">
                            <tr>
                                <td class="bgsc-url"><a :href="row.url" target="_blank" rel="noopener noreferrer" x-text="shortUrl(row.url)"></a>
                                    <div class="bgsc-muted" x-show="row.last_crawl" x-text="'<?php echo esc_js( __( 'Último rastreo:', 'baloa-structure-auditor-seo' ) ); ?> ' + date(row.last_crawl)"></div></td>
                                <td>
                                    <span x-show="row.error" x-text="row.error"></span>
                                    <strong x-show="!row.error" x-text="verdictLabel(row.verdict)"></strong>
                                    <div class="bgsc-muted" x-show="!row.error && row.coverage" x-text="row.coverage"></div>
                                </td>
                                <td>
                                    <span class="bgsc-muted" x-show="!row.error && (!row.issues || !row.issues.length)"><?php esc_html_e( 'Ninguno', 'baloa-structure-auditor-seo' ); ?></span>
                                    <ul class="bgsc-issues"><template x-for="label in (row.issue_labels || [])" :key="label"><li x-text="label"></li></template></ul>
                                    <div class="bgsc-muted" x-show="row.issues && row.issues.includes('canonical_mismatch')">
                                        <div x-text="'<?php echo esc_js( __( 'Declarada:', 'baloa-structure-auditor-seo' ) ); ?> ' + row.user_canonical"></div>
                                        <div x-text="'<?php echo esc_js( __( 'Elegida por Google:', 'baloa-structure-auditor-seo' ) ); ?> ' + row.google_canonical"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="bgsc-muted" x-show="!row.rich_results || !row.rich_results.length"><?php esc_html_e( 'Ninguno detectado', 'baloa-structure-auditor-seo' ); ?></span>
                                    <template x-for="rich in (row.rich_results || [])" :key="rich.type">
                                        <span class="bgsc-pill" :class="{ 'bgsc-pill-warn': rich.issues > 0 }" x-text="rich.type + (rich.issues > 0 ? ' (' + plural(rich.issues, 'warning') + ')' : '')"></span>
                                    </template>
                                </td>
                                <td><a class="btn btn-secondary bgsc-btn-sm" x-show="row.index_link" :href="row.index_link" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pedir indexación en Google', 'baloa-structure-auditor-seo' ); ?></a></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- IndexNow -->
    <section class="bgsc-card">
        <div class="bgsc-card-head">
            <div>
                <h3><?php esc_html_e( 'IndexNow', 'baloa-structure-auditor-seo' ); ?></h3>
                <p class="bgsc-desc"><?php esc_html_e( 'Avisa al instante a Bing, Yandex, Seznam y Naver cuando publicas o actualizas. Google no usa IndexNow. Las URLs publicadas se agrupan y se envían un minuto después, en segundo plano, a api.indexnow.org.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>
            <label class="bgsc-check"><input type="checkbox" :checked="sec('indexnow').data && sec('indexnow').data.enabled" @change="toggleIndexNow($event.target.checked)" :disabled="busy.indexnow || !sec('indexnow').data"> <?php esc_html_e( 'IndexNow activo', 'baloa-structure-auditor-seo' ); ?></label>
        </div>
        <?php $bgsc_states( 'indexnow', '' ); ?>
        <div x-show="sec('indexnow').data" style="display:none;">
            <p class="bgsc-desc" x-show="sec('indexnow').data && !sec('indexnow').data.enabled"><?php esc_html_e( 'Desactivado. Al activarlo se genera una clave y el plugin la publica en un archivo de texto de tu sitio, sin crear archivos en el servidor.', 'baloa-structure-auditor-seo' ); ?></p>
            <div x-show="sec('indexnow').data && sec('indexnow').data.enabled">
                <p class="bgsc-desc"><?php esc_html_e( 'Archivo de clave (los buscadores lo leen para comprobar que el sitio es tuyo):', 'baloa-structure-auditor-seo' ); ?>
                    <a :href="sec('indexnow').data ? sec('indexnow').data.key_url : '#'" target="_blank" rel="noopener noreferrer" x-text="sec('indexnow').data ? sec('indexnow').data.key_url : ''"></a></p>
                <p class="bgsc-muted" x-show="sec('indexnow').data && sec('indexnow').data.pending > 0" x-text="plural(sec('indexnow').data ? sec('indexnow').data.pending : 0, 'pending_url')"></p>
                <div class="bgsc-notice" :class="indexNowLast() && indexNowLast().ok ? 'bgsc-notice-ok' : 'bgsc-notice-error'" x-show="indexNowLast()" style="display:none;">
                    <strong x-text="indexNowLastLabel()"></strong>
                    <div x-text="indexNowLast() ? indexNowLast().message : ''"></div>
                </div>
                <p class="bgsc-desc" x-show="!indexNowLast()"><?php esc_html_e( 'Todavía no se ha enviado ninguna URL.', 'baloa-structure-auditor-seo' ); ?></p>
                <label class="bgsc-label" for="bgsc-indexnow-url"><?php esc_html_e( 'Enviar ahora una URL de este sitio', 'baloa-structure-auditor-seo' ); ?></label>
                <div class="bgsc-inline">
                    <input type="url" id="bgsc-indexnow-url" class="url-input" x-model="indexNowUrl" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>">
                    <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="sendIndexNow()" :disabled="busy.indexnow || !indexNowUrl"><?php esc_html_e( 'Enviar ahora', 'baloa-structure-auditor-seo' ); ?></button>
                </div>
            </div>
            <div class="bgsc-notice bgsc-notice-error" x-show="indexNowError" x-text="indexNowError" style="display:none;"></div>
        </div>
    </section>
</div>
