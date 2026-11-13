<?php
declare(strict_types=1);

/**
 * Partial: pestaña Resumen del panel de Search Console (maquetación del mockup aprobado).
 * Requiere $bgsc_states (definido en templates/search-console-page.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\DatasetStore;

$bgsc_settings_url = admin_url( 'admin.php?page=baloa-settings' );
$bgsc_short        = (int) DatasetStore::PERIOD_DAYS;
$bgsc_long         = (int) DatasetStore::LONG_PERIOD_DAYS;
?>
<div x-show="tab === 'overview'" role="tabpanel" id="bgsc-panel-overview" aria-labelledby="bgsc-tab-overview" style="display:none;">

    <!-- De un vistazo -->
    <section class="bgsc-card bgsc-hero">
        <span class="bgsc-eye"><?php echo esc_html( sprintf(
            /* translators: %d: period days */
            __( 'Tu web en Google · últimos %d días', 'baloa-structure-auditor-seo' ),
            $bgsc_short
        ) ); ?></span>
        <div class="bgsc-grid-3">
            <template x-for="signal in signals()" :key="signal.id">
                <div class="bgsc-signal">
                    <div class="bgsc-ico" :class="'bgsc-ico-' + signal.level" aria-hidden="true">
                        <svg x-show="signal.level === 'good'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 17l6-6 4 4 8-8"></path><path d="M14 7h7v7"></path></svg>
                        <svg x-show="signal.level === 'critical'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v6M12 17h.01"></path></svg>
                        <svg x-show="signal.level === 'warning'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 3l9 16H3z"></path><path d="M12 10v4M12 17h.01"></path></svg>
                        <svg x-show="!signal.level" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 7h.01"></path></svg>
                    </div>
                    <div>
                        <strong x-text="signal.title"></strong>
                        <p class="bgsc-mdesc" x-text="signal.text"></p>
                        <button type="button" class="bgsc-mlink" x-show="signal.action" @click="signal.go()" x-text="signal.action"></button>
                    </div>
                </div>
            </template>
        </div>
    </section>

    <!-- Cifras principales -->
    <section class="bgsc-grid-4" x-show="isFilled('summary')" style="display:none;" aria-label="<?php echo esc_attr__( 'Cifras principales', 'baloa-structure-auditor-seo' ); ?>">
        <template x-for="kpi in kpis()" :key="kpi.id">
            <div class="bgsc-card">
                <div class="bgsc-kpi-name" x-text="kpi.label"></div>
                <div class="bgsc-kpi-big" x-text="kpi.value"></div>
                <svg class="bgsc-spark" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true" :style="'color: ' + kpi.color"><path :d="sparkPath(kpi.id)" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"></path></svg>
                <div class="bgsc-kf" style="margin-top: 8px;" :class="{ 'bgsc-good': kpi.trend === 'good', 'bgsc-crit': kpi.trend === 'bad', 'bgsc-sub': kpi.trend === 'flat' }" x-text="kpi.change"></div>
                <p class="bgsc-mdesc" style="font-size: 12px;" x-text="kpi.help"></p>
            </div>
        </template>
    </section>
    <section class="bgsc-card" x-show="!isFilled('summary')" style="display:none;">
        <h2 class="bgsc-ttl"><?php esc_html_e( 'Cifras principales', 'baloa-structure-auditor-seo' ); ?></h2>
        <?php $bgsc_states( 'summary', __( 'Search Console no registra impresiones para esta propiedad en los últimos 28 días. Si el sitio sí recibe visitas desde Google, comprueba que la propiedad elegida es la correcta (http o https, con o sin www).', 'baloa-structure-auditor-seo' ) ); ?>
    </section>

    <div class="bgsc-grid-main">
        <!-- Evolución diaria -->
        <section class="bgsc-card">
            <div class="bgsc-head">
                <div>
                    <h2 class="bgsc-ttl"><?php esc_html_e( 'Evolución en Google', 'baloa-structure-auditor-seo' ); ?></h2>
                    <p class="bgsc-mdesc"><?php esc_html_e( 'Compara los picos y caídas con lo que cambiaste en la web.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
                <div class="bgsc-segmented" role="group" aria-label="<?php echo esc_attr__( 'Periodo', 'baloa-structure-auditor-seo' ); ?>">
                    <button type="button" :aria-pressed="chartRange === <?php echo esc_js( (string) $bgsc_short ); ?> ? 'true' : 'false'" :class="{ active: chartRange === <?php echo esc_js( (string) $bgsc_short ); ?> }" @click="chartRange = <?php echo esc_js( (string) $bgsc_short ); ?>; chartHover = null"><?php echo esc_html( sprintf( /* translators: %d: days */ __( '%d días', 'baloa-structure-auditor-seo' ), $bgsc_short ) ); ?></button>
                    <button type="button" :aria-pressed="chartRange === <?php echo esc_js( (string) $bgsc_long ); ?> ? 'true' : 'false'" :class="{ active: chartRange === <?php echo esc_js( (string) $bgsc_long ); ?> }" @click="chartRange = <?php echo esc_js( (string) $bgsc_long ); ?>; chartHover = null"><?php echo esc_html( sprintf( /* translators: %d: days */ __( '%d días', 'baloa-structure-auditor-seo' ), $bgsc_long ) ); ?></button>
                </div>
            </div>
            <div class="bgsc-legend-row">
                <span><span class="bgsc-swatch" style="background: #3B82F6;"></span><?php esc_html_e( 'Clics', 'baloa-structure-auditor-seo' ); ?></span>
                <span><span class="bgsc-swatch" style="background: #06B6D4;"></span><?php esc_html_e( 'Impresiones', 'baloa-structure-auditor-seo' ); ?></span>
                <span><span class="bgsc-swatch bgsc-swatch-dot" style="background: #22C55E;"></span><?php esc_html_e( 'Publicaste', 'baloa-structure-auditor-seo' ); ?></span>
                <span><span class="bgsc-swatch bgsc-swatch-diamond" style="background: #F59E0B;"></span><?php esc_html_e( 'Cambio en la web', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
            <?php $bgsc_states( 'trend', __( 'Search Console no registra clics ni impresiones en este periodo.', 'baloa-structure-auditor-seo' ) ); ?>
            <div x-show="isFilled('trend')" style="display:none;">
                <div class="bgsc-chart" @mousemove="chartMove($event)" @mouseleave="chartHover = null">
                    <svg viewBox="0 0 1000 200" preserveAspectRatio="none" role="img" :aria-label="chartSummary()">
                        <line class="bgsc-chart-base" x1="0" y1="200" x2="1000" y2="200" vector-effect="non-scaling-stroke"></line>
                        <path class="bgsc-chart-impressions" :d="chart().impressions" vector-effect="non-scaling-stroke"></path>
                        <path class="bgsc-chart-clicks" :d="chart().clicks" vector-effect="non-scaling-stroke"></path>
                        <line class="bgsc-chart-cursor" x-show="chartHover" :x1="chartHover ? chartHover.x : 0" :x2="chartHover ? chartHover.x : 0" y1="0" y2="200" vector-effect="non-scaling-stroke"></line>
                    </svg>
                    <template x-for="mark in chartMarkers()" :key="mark.date">
                        <span role="img" :title="mark.title" :aria-label="mark.title" :style="'position: absolute; bottom: 0; left: ' + mark.left + '; width: ' + (mark.post ? '12px' : '10px') + '; height: ' + (mark.post ? '12px' : '10px') + '; margin-left: -6px; border-radius: ' + (mark.post ? '50%' : '1px') + '; transform: ' + (mark.post ? 'none' : 'rotate(45deg)') + '; background: ' + (mark.post ? '#22C55E' : '#F59E0B') + ';'"></span>
                    </template>
                    <div class="bgsc-chart-tip" x-show="chartHover" :style="chartHover ? 'left:' + chartHover.left : ''" x-text="chartTooltip()"></div>
                </div>
                <div class="bgsc-chart-axis">
                    <template x-for="label in chart().labels" :key="label.id">
                        <span :class="'bgsc-axis-' + label.align" :style="'left:' + label.left" x-text="label.text"></span>
                    </template>
                </div>
            </div>
        </section>

        <!-- Informe de IA -->
        <section class="bgsc-card bgsc-ai">
            <span class="bgsc-eye"><?php esc_html_e( 'Análisis con IA', 'baloa-structure-auditor-seo' ); ?></span>
            <h2 class="bgsc-ttl bgsc-ttl-lg"><?php esc_html_e( '¿Qué está pasando y qué hago?', 'baloa-structure-auditor-seo' ); ?></h2>
            <p class="bgsc-mdesc" style="margin: 0;"><?php esc_html_e( 'Cruza estos datos con tus publicaciones, la auditoría y los errores, y te dice qué hacer primero.', 'baloa-structure-auditor-seo' ); ?></p>
            <button type="button" class="btn btn-primary bgsc-btn-block" x-show="state.ai_available" @click="openReport(true)" :disabled="busy.report"><?php esc_html_e( 'Generar informe', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" class="btn btn-secondary" style="justify-content: center;" x-show="reportLast()" @click="openReport(false)"><?php esc_html_e( 'Ver el último informe', 'baloa-structure-auditor-seo' ); ?></button>
            <p class="bgsc-mdesc" style="font-size: 12px; margin: 0;" x-show="state.ai_available"><?php esc_html_e( 'Cada informe es una llamada a tu proveedor de IA, con tu clave.', 'baloa-structure-auditor-seo' ); ?> <span x-show="reportLast()" x-text="reportMeta()"></span></p>
            <p class="bgsc-mdesc" style="margin: 0;" x-show="!state.ai_available">
                <?php esc_html_e( 'Para usarlo, añade una clave de OpenAI, Gemini o Claude y elige ese motor.', 'baloa-structure-auditor-seo' ); ?>
                <a href="<?php echo esc_url( $bgsc_settings_url ); ?>"><?php esc_html_e( 'Ir a Configuración', 'baloa-structure-auditor-seo' ); ?></a>
            </p>
        </section>
    </div>

    <!-- Lo que mejor funciona · Búsquedas que te traen visitas -->
    <section class="bgsc-card" x-show="!isFilled('top')" style="display:none;">
        <h2 class="bgsc-ttl"><?php esc_html_e( 'Lo que mejor funciona', 'baloa-structure-auditor-seo' ); ?></h2>
        <?php $bgsc_states( 'top', __( 'Ninguna página ni búsqueda recibió clics o impresiones en este periodo.', 'baloa-structure-auditor-seo' ) ); ?>
    </section>
    <div class="bgsc-grid-2" x-show="isFilled('top')" style="display:none;">
        <template x-for="group in topGroups()" :key="group.id">
            <section class="bgsc-card">
                <h2 class="bgsc-ttl" x-text="group.id === 'pages' ? '<?php echo esc_js( __( 'Lo que mejor funciona', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Búsquedas que te traen visitas', 'baloa-structure-auditor-seo' ) ); ?>'"></h2>
                <p class="bgsc-mdesc" x-text="group.id === 'pages' ? '<?php echo esc_js( __( 'Tus páginas con más clics. Cuidado al cambiarlas.', 'baloa-structure-auditor-seo' ) ); ?>' : '<?php echo esc_js( __( 'Lo que escribe la gente antes de llegar a tu web.', 'baloa-structure-auditor-seo' ) ); ?>'"></p>
                <p class="bgsc-sub" style="margin-top: 10px;" x-show="!group.rows.length"><?php esc_html_e( 'Sin datos en este periodo.', 'baloa-structure-auditor-seo' ); ?></p>
                <div class="bgsc-table-wrap" style="margin-top: 10px;" x-show="group.rows.length">
                    <table class="bgsc-mtable">
                        <thead><tr>
                            <th scope="col" x-text="group.keyLabel"></th>
                            <th scope="col"><?php esc_html_e( 'Clics', 'baloa-structure-auditor-seo' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Frente a antes', 'baloa-structure-auditor-seo' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Posición', 'baloa-structure-auditor-seo' ); ?></th>
                        </tr></thead>
                        <tbody>
                            <template x-for="row in group.rows" :key="row.key">
                                <tr>
                                    <td>
                                        <template x-if="group.id === 'pages'">
                                            <div><a :href="row.key" target="_blank" rel="noopener noreferrer" x-text="row.title || shortUrl(row.key)"></a>
                                                <div class="bgsc-sub" x-show="row.title" x-text="shortUrl(row.key)"></div></div>
                                        </template>
                                        <template x-if="group.id !== 'pages'"><span style="font-weight: 600;" x-text="row.key"></span></template>
                                    </td>
                                    <td x-text="num(row.clicks)"></td>
                                    <td><span class="bgsc-bdg" :class="deltaBadge(clicksDelta(row).trend, row)" x-text="clicksDelta(row).text"></span></td>
                                    <td x-text="pos(row.position)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>

    <!-- Hacia dónde se movió el tráfico -->
    <section class="bgsc-card" id="bgsc-movers">
        <h2 class="bgsc-ttl"><?php esc_html_e( 'Hacia dónde se movió el tráfico', 'baloa-structure-auditor-seo' ); ?></h2>
        <p class="bgsc-mdesc"><?php echo esc_html( sprintf(
            /* translators: %d: period days */
            __( 'Frente a los %d días anteriores. Si una sube mientras otra baja con la misma búsqueda, Google puede estar cambiando una por otra.', 'baloa-structure-auditor-seo' ),
            $bgsc_short
        ) ); ?></p>
        <?php $bgsc_states( 'drops', __( 'Ninguna página ni búsqueda ganó o perdió clics por encima del umbral.', 'baloa-structure-auditor-seo' ) ); ?>
        <template x-for="group in dropGroups()" :key="group.id">
            <div x-show="group.gains.length || group.drops.length">
                <div class="bgsc-movers">
                    <div>
                        <div class="bgsc-kf bgsc-good" style="font-size: 13px; margin-bottom: 10px;" x-text="'<?php echo esc_js( __( 'Ganan visitas', 'baloa-structure-auditor-seo' ) ); ?> · ' + group.label"></div>
                        <p class="bgsc-sub" x-show="!group.gains.length"><?php esc_html_e( 'Ninguna por encima del umbral.', 'baloa-structure-auditor-seo' ); ?></p>
                        <div class="bgsc-mover-list">
                            <template x-for="row in group.gains" :key="row.key">
                                <div :title="(row.position_previous === null ? strings.no_data : pos(row.position_previous)) + ' → ' + pos(row.position) + ' (' + strings.position_short + ')'">
                                    <div class="bgsc-mover-head"><span x-text="group.id === 'pages' ? shortUrl(row.key) : row.key"></span><strong class="bgsc-good" x-text="'+' + num(row.clicks_gained)"></strong></div>
                                    <div class="bgsc-bar"><span class="bgsc-fill-good" :style="'width:' + barWidth(row.clicks_gained, group.gains, 'clicks_gained')"></span></div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div>
                        <div class="bgsc-kf bgsc-crit" style="font-size: 13px; margin-bottom: 10px;" x-text="'<?php echo esc_js( __( 'Pierden visitas', 'baloa-structure-auditor-seo' ) ); ?> · ' + group.label"></div>
                        <p class="bgsc-sub" x-show="!group.drops.length"><?php esc_html_e( 'Ninguna por encima del umbral.', 'baloa-structure-auditor-seo' ); ?></p>
                        <div class="bgsc-mover-list">
                            <template x-for="row in group.drops" :key="row.key">
                                <div :title="pos(row.position_previous) + ' → ' + (row.position === null ? strings.no_data : pos(row.position)) + ' (' + strings.position_short + ')'">
                                    <div class="bgsc-mover-head"><span x-text="group.id === 'pages' ? shortUrl(row.key) : row.key"></span><strong class="bgsc-crit" x-text="'−' + num(row.clicks_lost)"></strong></div>
                                    <div class="bgsc-bar"><span class="bgsc-fill-bad" :style="'width:' + barWidth(row.clicks_lost, group.drops, 'clicks_lost')"></span></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </section>

    <div class="bgsc-grid-wide">
        <!-- Errores y redirecciones -->
        <section class="bgsc-card">
            <div class="bgsc-head">
                <h2 class="bgsc-ttl"><?php esc_html_e( 'Errores y redirecciones', 'baloa-structure-auditor-seo' ); ?></h2>
                <button type="button" class="btn btn-secondary" @click="goTo('broken')"><?php esc_html_e( 'Ver todos', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
            <div class="bgsc-grid-4" style="gap: 12px; margin-top: 14px;">
                <template x-for="box in errorBoxes()" :key="box.id">
                    <div class="bgsc-box" :class="box.id === 'redirects' ? 'bgsc-box-blue' : (box.level ? 'bgsc-box-' + box.level : '')">
                        <div class="bgsc-box-label" x-text="box.label"></div>
                        <div class="bgsc-box-value" x-text="box.value"></div>
                        <div class="bgsc-sub" x-text="box.note"></div>
                    </div>
                </template>
            </div>
        </section>

        <!-- Acciones rápidas -->
        <section class="bgsc-card">
            <h2 class="bgsc-ttl"><?php esc_html_e( 'Acciones rápidas', 'baloa-structure-auditor-seo' ); ?></h2>
            <div class="bgsc-quick">
                <button type="button" class="btn btn-secondary" @click="goTo('broken', 'bgsc-new-redirect-source')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h13l-3-3"></path><path d="M20 17H7l3 3"></path></svg><?php esc_html_e( 'Crear redirección', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="goTo('indexing', 'bgsc-inspection')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg><?php esc_html_e( 'Inspeccionar URL', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="goTo('indexing', 'bgsc-sitemaps')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4z"></path><path d="M8 9h8M8 13h8M8 17h5"></path></svg><?php esc_html_e( 'Reenviar sitemap', 'baloa-structure-auditor-seo' ); ?></button>
                <button type="button" class="btn btn-secondary" @click="goTo('broken', 'bgsc-log')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"></path><path d="M3 6h.01M3 12h.01M3 18h.01"></path></svg><?php esc_html_e( 'Registro de 404', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </section>
    </div>
</div>
