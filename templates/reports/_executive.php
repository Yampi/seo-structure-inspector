<?php
/**
 * Pestaña Ejecutiva (persona no técnica). Variables: $d, $bsa_hex (ver audit-report.php).
 *
 * REGLAS DE REDACCIÓN (no romperlas al editar esta plantilla):
 * - Frases de 20 palabras o menos, en segunda persona.
 * - Sin anglicismos; si hace falta uno, se explica entre paréntesis la primera vez (SEO, IA).
 * - Prohibido: "fricción", "cuello de botella", "intervención", "rastreo", "semántica", "DOM" y nombres de etiquetas HTML
 *   (lista completa en PDFReport::get_executive_banned_terms()).
 * - Sin <code> ni bloques de código.
 * - No prometer posiciones ni tráfico; no usar cifras inventadas.
 * - Ningún bloque queda vacío: si no hay datos, se dice qué pasa y qué hacer.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) exit;

$bsa_limit    = 7;
// Lista ejecutiva: sin checks que dependen de otro que ya falla ni duplicados (ver PDFReport::EXECUTIVE_COVERED_BY).
$bsa_list     = $d['exec_pending'];
$bsa_top      = array_slice( $bsa_list, 0, $bsa_limit );
$bsa_more     = max( 0, count( $bsa_list ) - $bsa_limit );
$bsa_resolved = (int) $d['counts']['resolved'];
// Mismo total que la pestaña Técnica (PDFReport::render_audit_report() → counts); los puntos agrupados se explican abajo.
$bsa_total    = (int) $d['counts']['total'];
$bsa_hidden   = (int) $d['counts']['exec_hidden'];
$bsa_effort   = [
    'quick'     => __( 'Quick to fix', 'baloa-structure-auditor-seo' ),
    'writing'   => __( 'Writing task', 'baloa-structure-auditor-seo' ),
    'technical' => __( 'Needs a developer', 'baloa-structure-auditor-seo' ),
];
// La etiqueta de severidad solo aporta si la lista mezcla puntos importantes y recomendables.
$bsa_mixed    = count( array_unique( array_column( $bsa_list, 'severity' ) ) ) > 1;
$bsa_pct      = $bsa_total > 0 ? (int) round( $bsa_resolved / $bsa_total * 100 ) : 100;
$bsa_prog     = is_array( $d['progress'] ) ? $d['progress'] : [];

// Áreas afectadas por módulos que no se pudieron analizar (se nombran en lenguaje llano).
$bsa_failed_areas = [];
foreach ( array_keys( $d['failed'] ) as $bsa_fmod ) {
    foreach ( $d['areas'] as $bsa_key => $bsa_area ) {
        if ( in_array( $bsa_fmod, $bsa_area['modules'], true ) ) {
            $bsa_failed_areas[ $bsa_key ] = $bsa_area['label'];
        }
    }
}
$bsa_speed_failed = isset( $bsa_failed_areas['speed'] ) && ! $d['speed_measured'];
unset( $bsa_failed_areas['speed'] );
$bsa_lcfirst = static function ( string $t ): string {
    return mb_strtolower( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
};
?>
<div class="card">
  <p style="margin:0"><?php echo esc_html( $d['summary'] ); ?></p>
</div>

<?php if ( $bsa_speed_failed || $bsa_failed_areas ) : ?>
<div class="card notice warn" role="status">
  <p style="margin:0">
    <?php if ( $bsa_speed_failed ) : ?>
      <?php if ( null !== ( $d['area_scores']['speed'] ?? null ) ) : ?>
        <?php esc_html_e( 'We could not measure load speed, so it does not count toward your score. In "Speed and experience" only images are scored.', 'baloa-structure-auditor-seo' ); ?>
      <?php else : ?>
        <?php esc_html_e( 'We could not measure load speed, so it does not count toward your score.', 'baloa-structure-auditor-seo' ); ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ( $bsa_failed_areas ) : ?>
      <?php echo esc_html( sprintf( /* translators: %s: lista de áreas */ __( 'Some checks could not be completed: %s. That part does not count toward your score.', 'baloa-structure-auditor-seo' ), implode( ', ', $bsa_failed_areas ) ) ); ?>
    <?php endif; ?>
    <?php esc_html_e( 'Analyze the page again; if it happens again, the Technical tab shows the reason.', 'baloa-structure-auditor-seo' ); ?>
  </p>
</div>
<?php endif; ?>

<?php if ( ! $d['has_data'] ) : ?>
<h2><?php esc_html_e( 'Next step', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <p style="margin:0"><?php esc_html_e( 'Analyze the page from the plugin dashboard and generate this report again. If the analysis fails, make sure the page is published and publicly accessible.', 'baloa-structure-auditor-seo' ); ?></p>
</div>
<?php return; endif; ?>

<h2><?php esc_html_e( 'What needs improvement', 'baloa-structure-auditor-seo' ); ?></h2>
<?php if ( empty( $bsa_top ) ) : ?>
  <div class="card"><?php esc_html_e( 'We found no pending items in the checks that were completed.', 'baloa-structure-auditor-seo' ); ?></div>
<?php else : ?>
  <p class="muted" style="margin:-4px 0 10px"><?php esc_html_e( 'Sorted by priority: important and quick-to-fix items come first.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php if ( (int) $d['traffic']['impressions'] > 0 ) : ?>
  <p class="muted" style="margin:-4px 0 10px">
    <?php echo esc_html( sprintf( /* translators: %s: impresiones */ _n( 'This page received %s impression on Google in the last 28 days.', 'This page received %s impressions on Google in the last 28 days.', (int) $d['traffic']['impressions'], 'baloa-structure-auditor-seo' ), function_exists( 'number_format_i18n' ) ? number_format_i18n( (int) $d['traffic']['impressions'] ) : number_format( (int) $d['traffic']['impressions'], 0, ',', '.' ) ) ); ?>
    <?php if ( ! empty( $d['traffic']['low_ctr'] ) ) : ?><?php esc_html_e( 'Few of them turn into clicks, so the items that change how the page looks on Google come first.', 'baloa-structure-auditor-seo' ); ?><?php endif; ?>
  </p>
  <?php endif; ?>
  <?php foreach ( $bsa_top as $bsa_i => $bsa_item ) : $bsa_crit = 'critical' === $bsa_item['severity']; ?>
  <div class="<?php echo esc_attr( $bsa_crit ? 'card is-critical' : 'card' ); ?>">
    <h3><?php echo esc_html( ( $bsa_i + 1 ) . '. ' . $bsa_item['plain_title'] ); ?></h3>
    <p style="margin:0 0 8px"><?php echo esc_html( $bsa_item['plain_impact'] ); ?></p>
    <?php if ( $bsa_mixed ) : ?>
    <span class="pill <?php echo esc_attr( $bsa_crit ? 'critical' : 'warning' ); ?>"><?php echo esc_html( $bsa_crit ? __( 'Important', 'baloa-structure-auditor-seo' ) : __( 'Recommended', 'baloa-structure-auditor-seo' ) ); ?></span>
    <?php endif; ?>
    <span class="pill"><?php echo esc_html( $bsa_effort[ $bsa_item['effort'] ?? ( $bsa_item['quick'] ? 'quick' : 'technical' ) ] ?? $bsa_effort['technical'] ); ?></span>
    <?php if ( ! empty( $bsa_item['ctr_related'] ) ) : ?><span class="pill"><?php esc_html_e( 'Affects clicks from Google', 'baloa-structure-auditor-seo' ); ?></span><?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php if ( $bsa_more > 0 ) : ?>
  <p class="muted"><?php echo esc_html( sprintf( /* translators: %d: puntos restantes */ _n( 'And %d more item in the task list below.', 'And %d more items in the task list below.', $bsa_more, 'baloa-structure-auditor-seo' ), $bsa_more ) ); ?></p>
  <?php endif; ?>
<?php endif; ?>

<h2><?php esc_html_e( 'What your score means', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <p style="margin:0 0 4px"><?php echo esc_html( sprintf( /* translators: 1: nota, 2: frase del tramo */ __( 'Your score is %1$d out of 100: %2$s.', 'baloa-structure-auditor-seo' ), $d['global'], $bsa_lcfirst( $d['global_label'] ) ) ); ?></p>
  <div class="scale" aria-hidden="true">
    <span style="background:#dc2626"></span><span style="background:#d97706"></span><span style="background:#65a30d"></span><span style="background:#16a34a"></span>
  </div>
  <div style="position:relative;height:18px" aria-hidden="true">
    <span style="position:absolute;left:<?php echo esc_attr( (string) max( 0, min( 98, $d['global'] ) ) ); ?>%;font-size:16px">▲</span>
  </div>
  <ul style="margin:8px 0 0;padding-left:18px">
    <?php foreach ( $d['tiers'] as $bsa_tier ) : ?>
    <li<?php echo ( $d['global'] >= $bsa_tier['min'] && $d['global'] <= $bsa_tier['max'] ) ? ' style="font-weight:700"' : ''; ?>>
      <?php echo esc_html( $bsa_tier['min'] . '–' . $bsa_tier['max'] . ': ' . $bsa_tier['label'] ); ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <p class="muted" style="margin:8px 0 0"><?php esc_html_e( 'The score summarizes the checks below. It measures how the page is built, not your traffic or your ranking on Google.', 'baloa-structure-auditor-seo' ); ?>
    <?php if ( ! empty( $d['google'] ) || ! empty( $d['gsc_scored'] ) ) : ?>
      <?php esc_html_e( 'Google data (clicks and impressions) is shown separately and does not change the score. Only indexing problems that Google confirms count, such as a 404 error or a noindex directive.', 'baloa-structure-auditor-seo' ); ?>
    <?php endif; ?>
  </p>
</div>

<div class="grid">
  <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) : $bsa_s = $d['area_scores'][ $bsa_key ] ?? null; ?>
  <div class="<?php echo esc_attr( null === $bsa_s ? 'card is-empty' : 'card' ); ?>">
    <h3><?php echo esc_html( $bsa_area['label'] ); ?></h3>
    <?php if ( null === $bsa_s ) : ?>
      <?php if ( isset( $bsa_failed_areas[ $bsa_key ] ) || ( 'speed' === $bsa_key && $bsa_speed_failed ) ) : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'No data: this check could not be completed. Analyze the page again.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php elseif ( 'topic' === $bsa_key ) : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'No data: you did not enter your main topic. Enter the keyword when you analyze the page to turn on this check.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php else : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'No data: this check did not run. Turn it on in the dashboard and analyze the page again.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php endif; ?>
    <?php else : ?>
      <div style="font-size:26px;font-weight:800;color:<?php echo esc_attr( $bsa_hex( $bsa_s ) ); ?>"><?php echo esc_html( (string) $bsa_s ); ?><small class="muted">/100</small></div>
      <div class="muted"><?php echo esc_html( \BaloaStructureAuditorSEO\Pro\Services\PDFReport::get_score_label( $bsa_s ) ); ?></div>
    <?php endif; ?>
    <p class="muted" style="margin:6px 0 0"><?php echo esc_html( $bsa_area['desc'] ); ?></p>
    <?php if ( 'speed' === $bsa_key && null !== $bsa_s && ! $d['speed_measured'] ) : ?>
      <p class="muted" style="margin:6px 0 0"><?php esc_html_e( 'Load speed was not measured in this analysis; only images count here.', 'baloa-structure-auditor-seo' ); ?></p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php $bsa_google_view = 'executive'; include __DIR__ . '/_google.php'; ?>

<h2><?php esc_html_e( 'Task list', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-checklist="executive">
  <?php if ( 0 === $bsa_total ) : ?>
    <p style="margin:0"><?php esc_html_e( 'Nothing to work on: this analysis found nothing pending.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <p style="margin:0 0 6px"><strong><?php echo esc_html( sprintf( /* translators: 1: resueltos, 2: total */ __( '%1$d of %2$d items resolved', 'baloa-structure-auditor-seo' ), $bsa_resolved, $bsa_total ) ); ?></strong></p>
  <div class="progress" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) $bsa_pct ); ?>%"></i></div>
  <?php if ( $bsa_hidden > 0 ) : ?>
    <p class="muted" style="margin:8px 0 0"><?php echo esc_html( sprintf( /* translators: %d: puntos agrupados */ _n( '%d item depends on another one in the list and is fixed along with it, so it is not repeated here.', '%d items depend on others in the list and are fixed along with them, so they are not repeated here.', $bsa_hidden, 'baloa-structure-auditor-seo' ), $bsa_hidden ) ); ?></p>
  <?php endif; ?>
  <?php if ( ! empty( $bsa_prog['has_history'] ) ) : ?>
    <p class="muted" style="margin:8px 0 0">
      <?php echo esc_html( sprintf( /* translators: 1: nota inicial, 2: nota actual */ __( 'Your score went from %1$d to %2$d since the first analysis.', 'baloa-structure-auditor-seo' ), (int) $bsa_prog['initial_score'], (int) $bsa_prog['current_score'] ) ); ?>
      <?php $bsa_change = is_array( $d['checks_change'] ?? null ) ? $d['checks_change'] : null; ?>
      <?php if ( $bsa_change && $bsa_change['added'] > 0 ) : ?>
        <?php echo esc_html( sprintf( /* translators: %d: revisiones nuevas */ _n( '%d new check has been added since then, so your score may change even if you have not touched anything.', '%d new checks have been added since then, so your score may change even if you have not touched anything.', (int) $bsa_change['added'], 'baloa-structure-auditor-seo' ), (int) $bsa_change['added'] ) ); ?>
      <?php elseif ( $bsa_change && $bsa_change['removed'] > 0 ) : ?>
        <?php echo esc_html( sprintf( /* translators: %d: revisiones retiradas */ _n( '%d check has been retired since then, so your score may change even if you have not touched anything.', '%d checks have been retired since then, so your score may change even if you have not touched anything.', (int) $bsa_change['removed'], 'baloa-structure-auditor-seo' ), (int) $bsa_change['removed'] ) ); ?>
      <?php endif; ?>
    </p>
  <?php endif; ?>
  <p class="muted" style="margin:6px 0 0" id="bsa-manual-note">
    <?php esc_html_e( 'You can mark an item as "done". It is confirmed as resolved when you analyze the page again.', 'baloa-structure-auditor-seo' ); ?>
    (<span class="bsa-marked-count">0</span> <?php esc_html_e( 'marked, waiting to be verified', 'baloa-structure-auditor-seo' ); ?>)
  </p>
  <div class="filters no-print">
    <button type="button" class="btn on" data-filter="all"><?php esc_html_e( 'All', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="pending"><?php esc_html_e( 'Pending tasks', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="resolved"><?php esc_html_e( 'Resolved tasks', 'baloa-structure-auditor-seo' ); ?></button>
  </div>
  <?php foreach ( array_merge( $bsa_list, $d['resolved'] ) as $bsa_task ) : $bsa_done = 'resolved' === $bsa_task['status']; ?>
  <div class="task task-row" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>" data-status="<?php echo esc_attr( $bsa_task['status'] ); ?>" style="padding:6px 0;border-top:1px solid var(--line)">
    <span class="glyph" aria-hidden="true"><?php echo $bsa_done ? '☑' : '☐'; ?></span>
    <div style="flex:1">
      <?php echo esc_html( $bsa_task['plain_title'] ); ?>
      <span class="pill <?php echo $bsa_done ? 'ok' : 'warning'; ?>"><?php echo $bsa_done ? esc_html__( 'Resolved', 'baloa-structure-auditor-seo' ) : esc_html__( 'Pending', 'baloa-structure-auditor-seo' ); ?></span>
    </div>
    <?php if ( ! $bsa_done ) : ?>
      <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>"> <?php esc_html_e( 'Done, waiting to be verified', 'baloa-structure-auditor-seo' ); ?></label>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<h2><?php esc_html_e( 'What is already fine', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( (int) $d['passed_total'] < 1 ) : ?>
    <p style="margin:0"><?php esc_html_e( 'No check has passed yet. Start with the items marked as important.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <p style="margin:0 0 6px"><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( 'You passed %d check without problems.', 'You passed %d checks without problems.', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ) ); ?></p>
  <ul style="margin:0;padding-left:18px">
    <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) :
        $bsa_n = (int) ( $d['passed_by_area'][ $bsa_key ] ?? 0 );
        if ( $bsa_n < 1 ) continue;
    ?>
    <li><?php echo esc_html( sprintf( /* translators: 1: área, 2: cantidad */ _n( '%1$s: %2$d check passed', '%1$s: %2$d checks passed', $bsa_n, 'baloa-structure-auditor-seo' ), $bsa_area['label'], $bsa_n ) ); ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>

<h2><?php esc_html_e( 'Next step', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $bsa_list ) ) : ?>
    <p style="margin:0"><?php esc_html_e( 'Share the Technical tab (or its PDF) with your developer and analyze the page again once the changes are in place.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
    <p style="margin:0"><?php esc_html_e( 'There are no pending changes. Analyze the page again when you publish major changes to it.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
</div>
