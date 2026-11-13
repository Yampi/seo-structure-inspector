<?php
declare(strict_types=1);

/**
 * Partial: pestaña Informe de IA del panel de Search Console (maquetación del mockup aprobado).
 * Requiere $bgsc_states (definido en templates/search-console-page.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$bgsc_settings_url = admin_url( 'admin.php?page=baloa-settings' );
?>
<div x-show="tab === 'report'" role="tabpanel" id="bgsc-panel-report" aria-labelledby="bgsc-tab-report" style="display:none;">

    <div class="bgsc-head" style="align-items: center;">
        <h2 class="bgsc-ttl" style="font-size: 20px;"><?php esc_html_e( 'Informe de tu web', 'baloa-structure-auditor-seo' ); ?></h2>
        <div class="bgsc-actions" style="margin: 0;">
            <button type="button" class="btn btn-secondary" @click="setTab('overview')"><?php esc_html_e( 'Volver al resumen', 'baloa-structure-auditor-seo' ); ?></button>
            <a class="btn btn-secondary" href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir Search Console', 'baloa-structure-auditor-seo' ); ?></a>
            <button type="button" class="btn btn-primary" x-show="state.ai_available" @click="generateReport()" :disabled="busy.report" x-text="reportLast() ? strings.report_regenerate : strings.report_generate"></button>
        </div>
    </div>

    <div class="bgsc-notice" x-show="!state.ai_available" style="display:none;">
        <?php esc_html_e( 'No hay un proveedor de IA configurado. Añade una clave de OpenAI, Gemini o Claude y elige ese motor; el resto del panel funciona sin IA.', 'baloa-structure-auditor-seo' ); ?>
        <a href="<?php echo esc_url( $bgsc_settings_url ); ?>"><?php esc_html_e( 'Ir a Configuración', 'baloa-structure-auditor-seo' ); ?></a>
    </div>
    <div class="bgsc-state" x-show="busy.report" style="display:none;"><span class="bgsc-spinner" aria-hidden="true"></span><?php esc_html_e( 'Generando el informe. Puede tardar hasta un minuto…', 'baloa-structure-auditor-seo' ); ?></div>
    <div class="bgsc-notice bgsc-notice-error" x-show="reportError" x-text="reportError" style="display:none;"></div>
    <div x-show="!reportLast()"><?php $bgsc_states( 'report', __( 'Todavía no has generado ningún informe.', 'baloa-structure-auditor-seo' ) ); ?></div>

    <!-- En una frase -->
    <section class="bgsc-card bgsc-headline-card" x-show="reportLast() && !busy.report" style="display:none;">
        <div class="bgsc-head" style="align-items: center;">
            <span class="bgsc-eye"><?php esc_html_e( 'En una frase', 'baloa-structure-auditor-seo' ); ?></span>
            <span class="bgsc-sub" x-text="reportMeta()"></span>
        </div>
        <p class="bgsc-headline" x-text="reportLast() ? reportLast().report.headline : ''"></p>
    </section>

    <div class="bgsc-split" x-show="reportLast() && !busy.report" style="display:none;">
        <div class="bgsc-split-main">
            <template x-for="(finding, i) in reportFindings()" :key="i">
                <article class="bgsc-card">
                    <div class="bgsc-fh">
                        <h2 x-text="(i + 1) + '. ' + finding.title"></h2>
                        <span class="bgsc-bdg" :class="finding.confidence === 'high' ? 'bgsc-b-g' : (finding.confidence === 'medium' ? 'bgsc-b-o' : 'bgsc-b-n')" x-text="confidenceLabel(finding.confidence)"></span>
                    </div>
                    <div class="bgsc-flbl"><?php esc_html_e( 'Qué pasa', 'baloa-structure-auditor-seo' ); ?></div>
                    <p class="bgsc-ftxt" x-text="finding.what"></p>
                    <div x-show="finding.why">
                        <div class="bgsc-flbl"><?php esc_html_e( 'Por qué lo creemos', 'baloa-structure-auditor-seo' ); ?></div>
                        <p class="bgsc-ftxt bgsc-ftxt-muted" x-text="finding.why"></p>
                    </div>
                    <div x-show="finding.action_text">
                        <div class="bgsc-flbl"><?php esc_html_e( 'Qué hacer', 'baloa-structure-auditor-seo' ); ?></div>
                        <p class="bgsc-ftxt" x-text="finding.action_text"></p>
                    </div>
                    <div class="bgsc-actions" style="margin: 16px 0 0;" x-show="finding.action.type !== 'none'">
                        <button type="button" class="btn btn-primary" x-show="finding.action.type === 'redirect'" @click="runFindingRedirect(finding)" :disabled="busy.redirect" x-text="findingActionLabel(finding)"></button>
                        <a class="btn btn-primary" x-show="finding.action.type === 'edit_post'" :href="finding.action.edit_url || '#'" target="_blank" rel="noopener noreferrer" x-text="findingActionLabel(finding)"></a>
                        <button type="button" class="btn btn-secondary" x-show="finding.action.type === 'open_tab'" @click="goTo(finding.action.tab)" x-text="findingActionLabel(finding)"></button>
                    </div>
                </article>
            </template>

            <div class="bgsc-notice" :class="redirectMsg.ok ? 'bgsc-notice-ok' : 'bgsc-notice-error'" x-show="redirectMsg.text && redirectMsg.where === 'report'" style="display:none;">
                <span x-text="redirectMsg.text"></span>
            </div>

            <article class="bgsc-card bgsc-dashed" x-show="reportLast() && reportLast().report.inconclusive.length" style="display:none;">
                <div class="bgsc-fh">
                    <h2><?php esc_html_e( 'Lo que todavía no se puede concluir', 'baloa-structure-auditor-seo' ); ?></h2>
                    <span class="bgsc-bdg bgsc-b-n"><?php esc_html_e( 'Pocos datos', 'baloa-structure-auditor-seo' ); ?></span>
                </div>
                <template x-for="(text, i) in (reportLast() ? reportLast().report.inconclusive : [])" :key="i">
                    <p class="bgsc-ftxt" style="margin-top: 10px;" x-text="text"></p>
                </template>
            </article>
        </div>

        <aside class="bgsc-split-side">
            <section class="bgsc-card">
                <h2 class="bgsc-ttl" style="margin-bottom: 12px;"><?php esc_html_e( 'Cómo leer este informe', 'baloa-structure-auditor-seo' ); ?></h2>
                <div class="bgsc-readme">
                    <div><span class="bgsc-bdg bgsc-b-g"><?php esc_html_e( 'Alta', 'baloa-structure-auditor-seo' ); ?></span> <?php esc_html_e( 'Los datos lo muestran claramente.', 'baloa-structure-auditor-seo' ); ?></div>
                    <div><span class="bgsc-bdg bgsc-b-o"><?php esc_html_e( 'Media', 'baloa-structure-auditor-seo' ); ?></span> <?php esc_html_e( 'Es la explicación más probable, pero hay otras.', 'baloa-structure-auditor-seo' ); ?></div>
                    <div><span class="bgsc-bdg bgsc-b-n"><?php esc_html_e( 'Baja', 'baloa-structure-auditor-seo' ); ?></span> <?php esc_html_e( 'Aún no hay suficientes datos para afirmarlo.', 'baloa-structure-auditor-seo' ); ?></div>
                    <p><?php esc_html_e( 'Las cifras salen de tus datos. Si alguna no cuadra, compruébala en Search Console.', 'baloa-structure-auditor-seo' ); ?></p>
                </div>
            </section>
            <section class="bgsc-card">
                <h2 class="bgsc-ttl" style="margin-bottom: 10px;"><?php esc_html_e( 'Qué se envió a la IA', 'baloa-structure-auditor-seo' ); ?></h2>
                <ul class="bgsc-mlist">
                    <li><?php esc_html_e( 'Clics e impresiones por semana (90 días)', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( 'Páginas y búsquedas que ganan o pierden visitas', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( 'Fecha, día y categoría de tus publicaciones', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( 'Resultados de la auditoría del plugin', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( '404, 403 y redirecciones, con su fecha', 'baloa-structure-auditor-seo' ); ?></li>
                </ul>
                <p class="bgsc-mdesc" style="font-size: 12px; margin-top: 10px;"><?php esc_html_e( 'Sin datos personales de visitantes.', 'baloa-structure-auditor-seo' ); ?></p>
            </section>
        </aside>
    </div>
</div>
