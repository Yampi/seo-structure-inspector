<?php
declare(strict_types=1);

/**
 * Partial: pestaña Errores y redirecciones del panel de Search Console (maquetación del mockup aprobado).
 * Requiere $bgsc_states (definido en templates/search-console-page.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\NotFoundLog;
use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\SectionService;

$bgsc_index_help = __( 'Se abre Search Console con la URL ya inspeccionada; pulsa «Solicitar indexación». Google limita cuántas puedes pedir al día.', 'baloa-structure-auditor-seo' );
?>
<div x-show="tab === 'broken'" role="tabpanel" id="bgsc-panel-broken" aria-labelledby="bgsc-tab-broken" style="display:none;">

    <div class="bgsc-notice" x-show="!state.connected" style="display:none;">
        <?php esc_html_e( 'Search Console no está conectado: la lista usa solo el registro de 404 de este sitio. Al conectarlo, las URLs con clics o impresiones en Google aparecen primero.', 'baloa-structure-auditor-seo' ); ?>
        <button type="button" class="bgsc-link" @click="openWizard(1)"><?php esc_html_e( 'Conectar Search Console', 'baloa-structure-auditor-seo' ); ?></button>
    </div>

    <div class="bgsc-notice bgsc-notice-warn" x-show="conflicts().length" style="display:none;">
        <span x-text="'<?php echo esc_js( __( 'También está activo:', 'baloa-structure-auditor-seo' ) ); ?> ' + conflicts().join(', ') + '.'"></span>
        <?php esc_html_e( 'Ese plugin también gestiona redirecciones. Crea cada redirección en un solo sitio para no duplicarlas ni crear cadenas: este módulo no ve las redirecciones de otros plugins.', 'baloa-structure-auditor-seo' ); ?>
    </div>

    <!-- 404 que te cuestan visitas -->
    <section class="bgsc-card">
        <div class="bgsc-head">
            <div>
                <h2 class="bgsc-ttl"><?php esc_html_e( '404 que te cuestan visitas', 'baloa-structure-auditor-seo' ); ?> <span class="bgsc-bdg bgsc-b-r" x-show="isFilled('broken')" x-text="num(items('broken').length)"></span></h2>
                <p class="bgsc-mdesc"><?php esc_html_e( 'Google las conocía o alguien las enlaza. Revisa el destino sugerido antes de redirigir.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>
        </div>
        <?php $bgsc_states( 'broken', __( 'No hay 404 que cuesten visitas. El registro de 404 se llena con visitas reales y la inspección de URL añade las que Google ve como 404.', 'baloa-structure-auditor-seo' ) ); ?>

        <div x-show="isFilled('broken')" style="display:none;">
            <template x-for="(row, i) in brokenRows()" :key="row.path">
                <div class="bgsc-row" :style="i === 0 ? 'border-top: 0' : ''">
                    <div>
                        <div class="bgsc-row-url" x-text="row.path"></div>
                        <div class="bgsc-tags">
                            <span class="bgsc-bdg" :class="row.clicks > 0 ? 'bgsc-b-r' : 'bgsc-b-n'" x-show="gscMetric(row) !== '—'" x-text="brokenMetric(row)"></span>
                            <span class="bgsc-bdg bgsc-b-n" x-show="row.hits > 0" x-text="plural(row.hits, 'visits_404')"></span>
                            <span class="bgsc-bdg bgsc-b-n" x-show="row.first_seen" x-text="'<?php echo esc_js( __( 'Desde el', 'baloa-structure-auditor-seo' ) ); ?> ' + shortDbDate(row.first_seen)"></span>
                        </div>
                    </div>
                    <div>
                        <span class="bgsc-lbl"><?php esc_html_e( 'Por qué importa', 'baloa-structure-auditor-seo' ); ?></span>
                        <template x-for="reason in reasonTexts(row)" :key="reason"><p class="bgsc-txt" x-text="reason"></p></template>
                        <p class="bgsc-sub" style="margin-top: 6px;" x-show="row.suggestion" x-text="row.suggestion ? '<?php echo esc_js( __( 'Sugerido:', 'baloa-structure-auditor-seo' ) ); ?> ' + row.suggestion.title : ''"></p>
                    </div>
                    <div class="bgsc-side">
                        <label class="bgsc-lbl" :for="'bgsc-target-' + i" x-text="row.suggestion ? '<?php echo esc_js( __( 'Redirigir a', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Redirigir a (opcional)', 'baloa-structure-auditor-seo' ) ); ?>'"></label>
                        <input type="text" class="url-input" :id="'bgsc-target-' + i" x-model="targets[row.path]" placeholder="<?php echo esc_attr__( 'Escribe el destino o déjala en 404', 'baloa-structure-auditor-seo' ); ?>">
                        <button type="button" class="btn btn-primary" style="justify-content: center;" @click="approveRedirect(row)" :disabled="busy.redirect || !targets[row.path]"><?php esc_html_e( 'Crear redirección 301', 'baloa-structure-auditor-seo' ); ?></button>
                        <a class="bgsc-mlink" x-show="row.index_link" :href="row.index_link" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $bgsc_index_help ); ?>"><?php esc_html_e( 'Pedir indexación en Google', 'baloa-structure-auditor-seo' ); ?></a>
                    </div>
                </div>
            </template>
            <button type="button" class="btn btn-secondary" x-show="items('broken').length > brokenRows().length" @click="showAllBroken = true" x-text="showAllLabel()"></button>
        </div>
        <div class="bgsc-notice" :class="redirectMsg.ok ? 'bgsc-notice-ok' : 'bgsc-notice-error'" x-show="redirectMsg.text && redirectMsg.where === 'broken'" style="display:none;">
            <span x-text="redirectMsg.text"></span>
            <span x-show="redirectMsg.indexLink"> <a class="btn btn-secondary bgsc-btn-sm" :href="redirectMsg.indexLink" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pedir indexación del destino en Google', 'baloa-structure-auditor-seo' ); ?></a></span>
        </div>
    </section>

    <!-- Google no puede entrar -->
    <section class="bgsc-card" x-show="state.property" style="display:none;">
        <h2 class="bgsc-ttl"><?php esc_html_e( 'Google no puede entrar', 'baloa-structure-auditor-seo' ); ?> <span class="bgsc-bdg bgsc-b-o" x-show="isFilled('blocked')" x-text="num(items('blocked').length)"></span></h2>
        <p class="bgsc-mdesc"><?php esc_html_e( '403 y 5xx detectados por la inspección. Se arreglan en el servidor, no con una redirección.', 'baloa-structure-auditor-seo' ); ?></p>
        <?php $bgsc_states( 'blocked', __( 'Ninguna URL inspeccionada dio 403 ni error del servidor.', 'baloa-structure-auditor-seo' ) ); ?>
        <div x-show="isFilled('blocked')" style="display:none;">
            <template x-for="(row, i) in items('blocked')" :key="row.url">
                <div class="bgsc-row" :style="i === 0 ? 'border-top: 0' : ''">
                    <div>
                        <div class="bgsc-row-url"><a :href="row.url" target="_blank" rel="noopener noreferrer" x-text="shortUrl(row.url)"></a></div>
                        <div class="bgsc-tags">
                            <template x-for="label in row.issue_labels" :key="label"><span class="bgsc-bdg bgsc-b-o" x-text="label"></span></template>
                        </div>
                    </div>
                    <div>
                        <span class="bgsc-lbl"><?php esc_html_e( 'Qué es', 'baloa-structure-auditor-seo' ); ?></span>
                        <p class="bgsc-txt" style="margin-bottom: 10px;"><?php esc_html_e( 'El servidor no deja pasar a Google o falla al responder. La página existe, pero saldrá de los resultados si sigue así.', 'baloa-structure-auditor-seo' ); ?></p>
                        <span class="bgsc-lbl"><?php esc_html_e( 'Qué revisar', 'baloa-structure-auditor-seo' ); ?></span>
                        <ol class="bgsc-olist">
                            <li><?php esc_html_e( 'El cortafuegos del hosting o de Cloudflare.', 'baloa-structure-auditor-seo' ); ?></li>
                            <li><?php esc_html_e( 'El plugin de seguridad (bloqueo por país o por bots).', 'baloa-structure-auditor-seo' ); ?></li>
                            <li><?php esc_html_e( 'Si la página tiene contraseña.', 'baloa-structure-auditor-seo' ); ?></li>
                        </ol>
                    </div>
                    <div class="bgsc-side">
                        <button type="button" class="btn btn-secondary" style="justify-content: center;" @click="reinspect(row.url)" :disabled="busy.inspect || inspect.running"><?php esc_html_e( 'Volver a inspeccionar', 'baloa-structure-auditor-seo' ); ?></button>
                        <a class="btn btn-secondary" style="justify-content: center;" :href="row.index_link || 'https://search.google.com/search-console'" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir Search Console', 'baloa-structure-auditor-seo' ); ?></a>
                    </div>
                </div>
            </template>
        </div>
        <div class="bgsc-notice bgsc-notice-error" x-show="inspect.error" x-text="inspect.error" style="display:none;"></div>
        <div class="bgsc-mnote" x-show="sec('blocked').data && sec('blocked').data.inspected === 0" style="display:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 7h.01"></path></svg>
            <p><strong><?php esc_html_e( 'Todavía no has inspeccionado URLs, así que no se puede saber.', 'baloa-structure-auditor-seo' ); ?></strong> <button type="button" class="bgsc-mlink" @click="goTo('indexing', 'bgsc-inspection')"><?php esc_html_e( 'Inspeccionar URLs del sitemap', 'baloa-structure-auditor-seo' ); ?></button></p>
        </div>
        <div class="bgsc-mnote" x-show="sec('blocked').data && sec('blocked').data.inspected > 0" style="display:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 7h.01"></path></svg>
            <p><strong x-text="blockedNote()"></strong> <span class="bgsc-sub"><?php esc_html_e( 'Solo cubre esas URLs. Para el resto, revisa los registros de error del hosting.', 'baloa-structure-auditor-seo' ); ?></span></p>
        </div>
    </section>

    <div class="bgsc-grid-2">
        <!-- Ruido de bots -->
        <section class="bgsc-card">
            <div class="bgsc-head">
                <div>
                    <h2 class="bgsc-ttl"><?php esc_html_e( 'Ruido de bots', 'baloa-structure-auditor-seo' ); ?> <span class="bgsc-bdg bgsc-b-n" x-text="num(noise().total)"></span></h2>
                    <p class="bgsc-mdesc"><?php esc_html_e( 'Google nunca las mostró y nadie las enlaza. No las redirijas.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
                <button type="button" class="btn btn-secondary" @click="toggleLogList()" :aria-expanded="showLog ? 'true' : 'false'" aria-controls="bgsc-log">
                    <span x-show="!showLog"><?php esc_html_e( 'Ver lista', 'baloa-structure-auditor-seo' ); ?></span>
                    <span x-show="showLog"><?php esc_html_e( 'Ocultar lista', 'baloa-structure-auditor-seo' ); ?></span>
                </button>
            </div>
            <div class="bgsc-figures">
                <template x-for="group in noiseGroups()" :key="group.id">
                    <div x-show="group.count > 0"><span x-text="group.label"></span><strong x-text="num(group.count)"></strong></div>
                </template>
            </div>
            <div class="bgsc-mnote bgsc-mnote-warn" x-show="noise().spike" style="display:none;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="2" aria-hidden="true"><path d="M12 3l9 16H3z"></path><path d="M12 10v4M12 17h.01"></path></svg>
                <p x-text="noiseSpikeText()"></p>
            </div>
        </section>

        <!-- Redirecciones activas -->
        <section class="bgsc-card">
            <div class="bgsc-head">
                <div>
                    <h2 class="bgsc-ttl"><?php esc_html_e( 'Redirecciones activas', 'baloa-structure-auditor-seo' ); ?> <span class="bgsc-bdg bgsc-b-n" x-text="num(activeRedirects().length)"></span></h2>
                    <p class="bgsc-mdesc" x-text="redirectUsesLabel()"></p>
                </div>
                <button type="button" class="btn btn-secondary" @click="showNewRedirect = !showNewRedirect" :aria-expanded="showNewRedirect ? 'true' : 'false'"><?php esc_html_e( 'Nueva redirección', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
            <div x-show="showNewRedirect" style="display:none;">
                <div class="bgsc-side" style="margin-top: 12px;">
                    <input type="text" id="bgsc-new-redirect-source" class="url-input" x-model="manual.source" placeholder="<?php echo esc_attr__( 'Origen: /pagina-antigua', 'baloa-structure-auditor-seo' ); ?>" aria-label="<?php echo esc_attr__( 'URL de origen', 'baloa-structure-auditor-seo' ); ?>">
                    <input type="text" class="url-input" x-model="manual.target" placeholder="<?php echo esc_attr__( 'Destino: /pagina-nueva o https://…', 'baloa-structure-auditor-seo' ); ?>" aria-label="<?php echo esc_attr__( 'URL de destino', 'baloa-structure-auditor-seo' ); ?>">
                    <button type="button" class="btn btn-primary" style="justify-content: center;" @click="createManualRedirect()" :disabled="busy.redirect || !manual.source || !manual.target"><?php esc_html_e( 'Crear redirección 301', 'baloa-structure-auditor-seo' ); ?></button>
                </div>
                <details><summary class="bgsc-sub" style="margin-top: 8px; cursor: pointer;"><?php esc_html_e( 'Cómo funcionan', 'baloa-structure-auditor-seo' ); ?></summary>
                <p class="bgsc-sub"><?php esc_html_e( 'Cada redirección se aplica solo cuando la ruta coincide exactamente (sin distinguir mayúsculas ni la barra final) y se aplica aunque la página de origen exista. Si el destino no tiene parámetros, se conservan los de la visita (por ejemplo ?utm_source=…). No se permiten bucles ni cadenas. Si WordPress está instalado en un subdirectorio, el origen debe incluirlo (por ejemplo /blog/pagina-antigua).', 'baloa-structure-auditor-seo' ); ?></p>
                </details>
            </div>
            <div class="bgsc-notice" :class="redirectMsg.ok ? 'bgsc-notice-ok' : 'bgsc-notice-error'" x-show="redirectMsg.text && redirectMsg.where === 'redirects'" style="display:none;">
                <span x-text="redirectMsg.text"></span>
                <span x-show="redirectMsg.indexLink"> <a class="btn btn-secondary bgsc-btn-sm" :href="redirectMsg.indexLink" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pedir indexación del destino en Google', 'baloa-structure-auditor-seo' ); ?></a></span>
            </div>
            <?php $bgsc_states( 'redirects', __( 'No hay redirecciones creadas.', 'baloa-structure-auditor-seo' ) ); ?>
            <div class="bgsc-table-wrap" style="margin-top: 12px;" x-show="isFilled('redirects')">
                <table class="bgsc-mtable">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e( 'Origen → destino', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Usos', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Acciones', 'baloa-structure-auditor-seo' ); ?></span></th>
                    </tr></thead>
                    <tbody>
                        <template x-for="row in items('redirects')" :key="row.id">
                            <tr :class="{ 'bgsc-row-off': row.status !== 'active' }">
                                <td style="word-break: break-all;"><span x-text="row.source_path"></span> → <span x-text="shortUrl(row.target_url)"></span></td>
                                <td x-text="num(row.hits)"></td>
                                <td style="white-space: nowrap;">
                                    <button type="button" class="bgsc-mlink" @click="toggleRedirect(row)" :disabled="busy.redirect" x-text="row.status === 'active' ? '<?php echo esc_js( __( 'Desactivar', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Activar', 'baloa-structure-auditor-seo' ) ); ?>'"></button>
                                    · <button type="button" class="bgsc-mlink" @click="deleteRedirect(row)" :disabled="busy.redirect"><?php esc_html_e( 'Borrar', 'baloa-structure-auditor-seo' ); ?></button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Registro de 404 (plegado; se abre con «Ver lista» o desde Acciones rápidas) -->
    <section class="bgsc-card" id="bgsc-log" x-show="showLog" style="display:none;">
        <div class="bgsc-head">
            <div>
                <h2 class="bgsc-ttl"><?php esc_html_e( 'Registro de 404', 'baloa-structure-auditor-seo' ); ?></h2>
                <p class="bgsc-mdesc"><?php echo esc_html( sprintf(
                    /* translators: 1: max rows, 2: retention days */
                    __( 'Guarda las rutas que respondieron 404 en este sitio (sin administración, REST ni archivos estáticos). Se conservan hasta %1$s rutas y se borran las que llevan %2$d días sin visitas.', 'baloa-structure-auditor-seo' ),
                    number_format_i18n( NotFoundLog::MAX_ROWS ),
                    NotFoundLog::RETENTION_DAYS
                ) ); ?></p>
            </div>
            <label class="bgsc-check"><input type="checkbox" :checked="logEnabled()" @change="toggleLog($event.target.checked)" :disabled="busy.log"> <?php esc_html_e( 'Registro activo', 'baloa-structure-auditor-seo' ); ?></label>
        </div>
        <div class="bgsc-notice bgsc-notice-warn" x-show="sec('log').data && !logEnabled()" style="display:none;"><?php esc_html_e( 'El registro está desactivado: no se guardan nuevos 404.', 'baloa-structure-auditor-seo' ); ?></div>
        <?php $bgsc_states( 'log', __( 'No se ha registrado ningún 404 todavía.', 'baloa-structure-auditor-seo' ) ); ?>
        <div x-show="isFilled('log')" style="display:none;">
            <p class="bgsc-sub"><?php echo esc_html( sprintf(
                /* translators: %d: max rows shown */
                __( 'Se muestran las %d rutas más visitadas.', 'baloa-structure-auditor-seo' ),
                SectionService::LOG_LIMIT
            ) ); ?></p>
            <div class="bgsc-table-wrap">
                <table class="bgsc-mtable">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e( 'Ruta', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Visitas', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Última vez', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Enlazada desde', 'baloa-structure-auditor-seo' ); ?></th>
                        <th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Acciones', 'baloa-structure-auditor-seo' ); ?></span></th>
                    </tr></thead>
                    <tbody>
                        <template x-for="row in items('log')" :key="row.id">
                            <tr>
                                <td style="word-break: break-all;" x-text="row.path"></td>
                                <td x-text="num(row.hits)"></td>
                                <td x-text="shortDbDate(row.last_seen)"></td>
                                <td style="word-break: break-all;" x-text="row.referer || '—'"></td>
                                <td><button type="button" class="bgsc-mlink" @click="deleteLogRow(row)" :disabled="busy.log"><?php esc_html_e( 'Quitar', 'baloa-structure-auditor-seo' ); ?></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-outline bgsc-btn-sm" @click="clearLog()" :disabled="busy.log"><?php esc_html_e( 'Vaciar registro', 'baloa-structure-auditor-seo' ); ?></button>
        </div>
    </section>
</div>
