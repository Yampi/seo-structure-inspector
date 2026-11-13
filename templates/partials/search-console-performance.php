<?php
declare(strict_types=1);

/**
 * Partial: pestaña Rendimiento del panel de Search Console.
 * Requiere $bgsc_states (definido en templates/search-console-page.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\ContentInventory;
use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\DatasetStore;
use BaloaStructureAuditorSEO\Pro\Services\SearchConsole\PerformanceAnalyzer;

$bgsc_truncated_note = __( 'Search Console devolvió más filas de las que se guardan. El cálculo usa las filas con más impresiones.', 'baloa-structure-auditor-seo' );
$bgsc_list_note      = sprintf(
    /* translators: %d: max items per list */
    __( 'Se muestran las %d primeras, ordenadas por impresiones.', 'baloa-structure-auditor-seo' ),
    PerformanceAnalyzer::LIST_LIMIT
);
?>
<div x-show="tab === 'performance'" role="tabpanel" id="bgsc-panel-performance" aria-labelledby="bgsc-tab-performance" style="display:none;">

    <!-- Oportunidades de CTR -->
    <section class="bgsc-card">
        <h3><?php esc_html_e( 'Oportunidades de CTR', 'baloa-structure-auditor-seo' ); ?></h3>
        <p class="bgsc-desc"><?php esc_html_e( 'Páginas que Google muestra en buenas posiciones pero en las que poca gente hace clic.', 'baloa-structure-auditor-seo' ); ?></p>
        <p class="bgsc-desc"><strong><?php esc_html_e( 'Qué hacer:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'reescribe el título y la meta descripción para que respondan a lo que se busca.', 'baloa-structure-auditor-seo' ); ?></p>
        <details><summary class="bgsc-muted"><?php esc_html_e( 'Cómo se calcula', 'baloa-structure-auditor-seo' ); ?></summary>
        <p class="bgsc-muted"><?php echo esc_html( sprintf(
            /* translators: 1: max position, 2: min impressions */
            __( 'Páginas en posición media %1$s o mejor, con al menos %2$d impresiones y un CTR inferior a la mitad del CTR mediano de tus páginas en posiciones parecidas. Suele mejorar revisando el título y la meta descripción.', 'baloa-structure-auditor-seo' ),
            number_format_i18n( PerformanceAnalyzer::CTR_MAX_POSITION ),
            PerformanceAnalyzer::CTR_MIN_IMPRESSIONS
        ) ); ?></p>
        </details>
        <?php $bgsc_states( 'ctr', __( 'Ninguna página cumple el criterio en este periodo.', 'baloa-structure-auditor-seo' ) ); ?>
        <p class="bgsc-muted" x-show="sec('ctr').data && sec('ctr').data.truncated" style="display:none;"><?php echo esc_html( $bgsc_truncated_note ); ?></p>
        <div class="bgsc-table-wrap" x-show="isFilled('ctr')" style="display:none;">
            <p class="bgsc-muted"><?php echo esc_html( $bgsc_list_note ); ?></p>
            <table class="bgsc-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Página', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Impresiones', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Clics', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'CTR', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'CTR mediano en posiciones parecidas', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Posición media', 'baloa-structure-auditor-seo' ); ?></th>
                </tr></thead>
                <tbody>
                    <template x-for="row in items('ctr')" :key="row.key">
                        <tr>
                            <td class="bgsc-url"><a :href="row.key" target="_blank" rel="noopener noreferrer" x-text="shortUrl(row.key)"></a></td>
                            <td x-text="num(row.impressions)"></td>
                            <td x-text="num(row.clicks)"></td>
                            <td x-text="pct(row.ctr)"></td>
                            <td x-text="pct(row.median_ctr)"></td>
                            <td x-text="pos(row.position)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Casi en primera página -->
    <section class="bgsc-card">
        <h3><?php esc_html_e( 'Casi en primera página', 'baloa-structure-auditor-seo' ); ?></h3>
        <p class="bgsc-desc"><?php esc_html_e( 'Búsquedas en las que apareces justo detrás de la primera página.', 'baloa-structure-auditor-seo' ); ?></p>
        <p class="bgsc-desc"><strong><?php esc_html_e( 'Qué hacer:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'refuerza el contenido de la página que posiciona y enlázala desde otras páginas de tu web.', 'baloa-structure-auditor-seo' ); ?></p>
        <details><summary class="bgsc-muted"><?php esc_html_e( 'Cómo se calcula', 'baloa-structure-auditor-seo' ); ?></summary>
        <p class="bgsc-muted"><?php echo esc_html( sprintf(
            /* translators: 1: min position, 2: max position, 3: min impressions */
            __( 'Consultas en posición media entre %1$s y %2$s con al menos %3$d impresiones. Son candidatas a reforzar el contenido y los enlaces internos de la página que posiciona.', 'baloa-structure-auditor-seo' ),
            number_format_i18n( PerformanceAnalyzer::NEAR_MIN_POSITION ),
            number_format_i18n( PerformanceAnalyzer::NEAR_MAX_POSITION ),
            PerformanceAnalyzer::NEAR_MIN_IMPRESSIONS
        ) ); ?></p>
        </details>
        <?php $bgsc_states( 'near', __( 'No hay consultas que cumplan el criterio en este periodo.', 'baloa-structure-auditor-seo' ) ); ?>
        <div class="bgsc-table-wrap" x-show="isFilled('near')" style="display:none;">
            <p class="bgsc-muted"><?php echo esc_html( $bgsc_list_note ); ?></p>
            <table class="bgsc-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Consulta', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Impresiones', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Clics', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'CTR', 'baloa-structure-auditor-seo' ); ?></th>
                    <th><?php esc_html_e( 'Posición media', 'baloa-structure-auditor-seo' ); ?></th>
                </tr></thead>
                <tbody>
                    <template x-for="row in items('near')" :key="row.key">
                        <tr>
                            <td x-text="row.key"></td>
                            <td x-text="num(row.impressions)"></td>
                            <td x-text="num(row.clicks)"></td>
                            <td x-text="pct(row.ctr)"></td>
                            <td x-text="pos(row.position)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Canibalización -->
    <section class="bgsc-card">
        <h3><?php esc_html_e( 'Posible canibalización', 'baloa-structure-auditor-seo' ); ?></h3>
        <p class="bgsc-desc"><?php esc_html_e( 'Búsquedas en las que varias páginas de tu web se reparten las impresiones.', 'baloa-structure-auditor-seo' ); ?></p>
        <p class="bgsc-desc"><strong><?php esc_html_e( 'Qué hacer:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'si responden a lo mismo, elige una y enlázala desde la otra; si no, no hace falta tocar nada.', 'baloa-structure-auditor-seo' ); ?></p>
        <details><summary class="bgsc-muted"><?php esc_html_e( 'Cómo se calcula', 'baloa-structure-auditor-seo' ); ?></summary>
        <p class="bgsc-muted"><?php echo esc_html( sprintf(
            /* translators: 1: min impressions, 2: min share percent */
            __( 'Consultas en las que dos o más URLs de tu sitio reciben al menos %1$d impresiones y el %2$d%% de las impresiones de la consulta. No siempre es un problema: revisa si las páginas compiten por la misma intención.', 'baloa-structure-auditor-seo' ),
            PerformanceAnalyzer::CANNIBAL_MIN_IMPRESSIONS,
            (int) ( PerformanceAnalyzer::CANNIBAL_MIN_SHARE * 100 )
        ) ); ?></p>
        </details>
        <?php $bgsc_states( 'cannibal', __( 'No se detectaron consultas repartidas entre varias URLs.', 'baloa-structure-auditor-seo' ) ); ?>
        <p class="bgsc-muted" x-show="sec('cannibal').data && sec('cannibal').data.truncated" style="display:none;"><?php echo esc_html( $bgsc_truncated_note ); ?></p>
        <div x-show="isFilled('cannibal')" style="display:none;">
            <p class="bgsc-muted"><?php echo esc_html( $bgsc_list_note ); ?></p>
            <template x-for="group in items('cannibal')" :key="group.query">
                <div class="bgsc-group">
                    <div class="bgsc-group-head"><strong x-text="group.query"></strong> <span class="bgsc-muted" x-text="plural(group.impressions, 'impression')"></span></div>
                    <ul class="bgsc-list">
                        <template x-for="page in group.pages" :key="page.url">
                            <li><a :href="page.url" target="_blank" rel="noopener noreferrer" x-text="shortUrl(page.url)"></a>
                                <span class="bgsc-muted" x-text="plural(page.impressions, 'impression') + ' · ' + plural(page.clicks, 'click') + ' · ' + strings.position_short + ' ' + pos(page.position)"></span></li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>
    </section>

    <!-- Contenido sin rendimiento -->
    <section class="bgsc-card">
        <h3><?php esc_html_e( 'Contenido sin impresiones', 'baloa-structure-auditor-seo' ); ?></h3>
        <p class="bgsc-desc"><?php esc_html_e( 'Contenido publicado que Google no ha mostrado ni una vez en los últimos 90 días.', 'baloa-structure-auditor-seo' ); ?></p>
        <p class="bgsc-desc"><strong><?php esc_html_e( 'Qué hacer:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'comprueba en la pestaña Indexación que está indexado y que responde a una búsqueda real.', 'baloa-structure-auditor-seo' ); ?></p>
        <details><summary class="bgsc-muted"><?php esc_html_e( 'Cómo se calcula', 'baloa-structure-auditor-seo' ); ?></summary>
        <p class="bgsc-muted"><?php echo esc_html( sprintf(
            /* translators: 1: long period days, 2: min age days, 3: max items */
            __( 'Contenido publicado hace más de %2$d días que no tuvo ninguna impresión en los últimos %1$d días (se revisan hasta %3$d publicaciones recientes). Comprueba si está indexado, si responde a una búsqueda real o si conviene unirlo a otra página.', 'baloa-structure-auditor-seo' ),
            DatasetStore::LONG_PERIOD_DAYS,
            ContentInventory::MIN_AGE_DAYS,
            ContentInventory::MAX_ITEMS
        ) ); ?></p>
        </details>
        <?php $bgsc_states( 'noperf', __( 'Todo el contenido revisado tuvo impresiones en el periodo.', 'baloa-structure-auditor-seo' ) ); ?>
        <p class="bgsc-muted" x-show="sec('noperf').data && sec('noperf').data.truncated" style="display:none;"><?php esc_html_e( 'Search Console devolvió más páginas de las que se guardan, así que algunas URLs de esta lista podrían tener impresiones. Compruébalas en Search Console antes de actuar.', 'baloa-structure-auditor-seo' ); ?></p>
        <div x-show="isFilled('noperf')" style="display:none;">
            <p x-text="noperfLabel()"></p>
            <ul class="bgsc-list">
                <template x-for="row in items('noperf')" :key="row.id">
                    <li><a :href="row.url" target="_blank" rel="noopener noreferrer" x-text="row.title || shortUrl(row.url)"></a> <span class="bgsc-muted" x-text="shortUrl(row.url)"></span></li>
                </template>
            </ul>
        </div>
    </section>
</div>
