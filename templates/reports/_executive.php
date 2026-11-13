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
    'quick'     => __( 'Rápido de resolver', 'baloa-structure-auditor-seo' ),
    'writing'   => __( 'Trabajo de redacción', 'baloa-structure-auditor-seo' ),
    'technical' => __( 'Requiere técnico', 'baloa-structure-auditor-seo' ),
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
        <?php esc_html_e( 'No pudimos medir la velocidad de carga, así que no cuenta en tu nota. En "Velocidad y experiencia" solo se valoran las imágenes.', 'baloa-structure-auditor-seo' ); ?>
      <?php else : ?>
        <?php esc_html_e( 'No pudimos medir la velocidad de carga, así que no cuenta en tu nota.', 'baloa-structure-auditor-seo' ); ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ( $bsa_failed_areas ) : ?>
      <?php echo esc_html( sprintf( /* translators: %s: lista de áreas */ __( 'Algunas revisiones no se pudieron completar: %s. Esa parte no cuenta en tu nota.', 'baloa-structure-auditor-seo' ), implode( ', ', $bsa_failed_areas ) ) ); ?>
    <?php endif; ?>
    <?php esc_html_e( 'Vuelve a analizar la página; si se repite, la pestaña Técnica indica el motivo.', 'baloa-structure-auditor-seo' ); ?>
  </p>
</div>
<?php endif; ?>

<?php if ( ! $d['has_data'] ) : ?>
<h2><?php esc_html_e( 'Próximo paso', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <p style="margin:0"><?php esc_html_e( 'Analiza la página desde el panel del plugin y vuelve a generar este informe. Si el análisis falla, revisa que la página esté publicada y sea accesible.', 'baloa-structure-auditor-seo' ); ?></p>
</div>
<?php return; endif; ?>

<h2><?php esc_html_e( 'Qué necesita mejorar', 'baloa-structure-auditor-seo' ); ?></h2>
<?php if ( empty( $bsa_top ) ) : ?>
  <div class="card"><?php esc_html_e( 'No encontramos puntos pendientes en las revisiones que se completaron.', 'baloa-structure-auditor-seo' ); ?></div>
<?php else : ?>
  <p class="muted" style="margin:-4px 0 10px"><?php esc_html_e( 'Ordenados por prioridad: primero lo importante y lo que se resuelve rápido.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php if ( (int) $d['traffic']['impressions'] > 0 ) : ?>
  <p class="muted" style="margin:-4px 0 10px">
    <?php echo esc_html( sprintf( /* translators: %s: impresiones */ _n( 'Esta página recibió %s impresión en Google en los últimos 28 días.', 'Esta página recibió %s impresiones en Google en los últimos 28 días.', (int) $d['traffic']['impressions'], 'baloa-structure-auditor-seo' ), function_exists( 'number_format_i18n' ) ? number_format_i18n( (int) $d['traffic']['impressions'] ) : number_format( (int) $d['traffic']['impressions'], 0, ',', '.' ) ) ); ?>
    <?php if ( ! empty( $d['traffic']['low_ctr'] ) ) : ?><?php esc_html_e( 'Pocas acaban en clic, así que van primero los puntos que cambian cómo se ve en Google.', 'baloa-structure-auditor-seo' ); ?><?php endif; ?>
  </p>
  <?php endif; ?>
  <?php foreach ( $bsa_top as $bsa_i => $bsa_item ) : $bsa_crit = 'critical' === $bsa_item['severity']; ?>
  <div class="<?php echo esc_attr( $bsa_crit ? 'card is-critical' : 'card' ); ?>">
    <h3><?php echo esc_html( ( $bsa_i + 1 ) . '. ' . $bsa_item['plain_title'] ); ?></h3>
    <p style="margin:0 0 8px"><?php echo esc_html( $bsa_item['plain_impact'] ); ?></p>
    <?php if ( $bsa_mixed ) : ?>
    <span class="pill <?php echo esc_attr( $bsa_crit ? 'critical' : 'warning' ); ?>"><?php echo esc_html( $bsa_crit ? __( 'Importante', 'baloa-structure-auditor-seo' ) : __( 'Recomendable', 'baloa-structure-auditor-seo' ) ); ?></span>
    <?php endif; ?>
    <span class="pill"><?php echo esc_html( $bsa_effort[ $bsa_item['effort'] ?? ( $bsa_item['quick'] ? 'quick' : 'technical' ) ] ?? $bsa_effort['technical'] ); ?></span>
    <?php if ( ! empty( $bsa_item['ctr_related'] ) ) : ?><span class="pill"><?php esc_html_e( 'Afecta a los clics desde Google', 'baloa-structure-auditor-seo' ); ?></span><?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php if ( $bsa_more > 0 ) : ?>
  <p class="muted"><?php echo esc_html( sprintf( /* translators: %d: puntos restantes */ _n( 'Y %d punto más en la lista de tareas de abajo.', 'Y %d puntos más en la lista de tareas de abajo.', $bsa_more, 'baloa-structure-auditor-seo' ), $bsa_more ) ); ?></p>
  <?php endif; ?>
<?php endif; ?>

<h2><?php esc_html_e( 'Qué significa tu nota', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <p style="margin:0 0 4px"><?php echo esc_html( sprintf( /* translators: 1: nota, 2: frase del tramo */ __( 'Tu nota es %1$d de 100: %2$s.', 'baloa-structure-auditor-seo' ), $d['global'], $bsa_lcfirst( $d['global_label'] ) ) ); ?></p>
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
  <p class="muted" style="margin:8px 0 0"><?php esc_html_e( 'La nota resume las revisiones de abajo. Mide cómo está construida la página, no tus visitas ni tu posición en Google.', 'baloa-structure-auditor-seo' ); ?>
    <?php if ( ! empty( $d['google'] ) || ! empty( $d['gsc_scored'] ) ) : ?>
      <?php esc_html_e( 'Los datos de Google (clics e impresiones) se muestran aparte y no cambian la nota. Solo cuentan los problemas de indexación que Google confirma, como un error 404 o una orden de no aparecer.', 'baloa-structure-auditor-seo' ); ?>
    <?php endif; ?>
  </p>
</div>

<div class="grid">
  <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) : $bsa_s = $d['area_scores'][ $bsa_key ] ?? null; ?>
  <div class="<?php echo esc_attr( null === $bsa_s ? 'card is-empty' : 'card' ); ?>">
    <h3><?php echo esc_html( $bsa_area['label'] ); ?></h3>
    <?php if ( null === $bsa_s ) : ?>
      <?php if ( isset( $bsa_failed_areas[ $bsa_key ] ) || ( 'speed' === $bsa_key && $bsa_speed_failed ) ) : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'Sin datos: esta revisión no se pudo completar. Vuelve a analizar la página.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php elseif ( 'topic' === $bsa_key ) : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'Sin datos: no indicaste tu tema principal. Escribe la palabra clave al analizar la página para activar esta revisión.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php else : ?>
      <div class="muted" style="font-weight:700"><?php esc_html_e( 'Sin datos: esta revisión no se ejecutó. Actívala en el panel y vuelve a analizar la página.', 'baloa-structure-auditor-seo' ); ?></div>
      <?php endif; ?>
    <?php else : ?>
      <div style="font-size:26px;font-weight:800;color:<?php echo esc_attr( $bsa_hex( $bsa_s ) ); ?>"><?php echo esc_html( (string) $bsa_s ); ?><small class="muted">/100</small></div>
      <div class="muted"><?php echo esc_html( \BaloaStructureAuditorSEO\Pro\Services\PDFReport::get_score_label( $bsa_s ) ); ?></div>
    <?php endif; ?>
    <p class="muted" style="margin:6px 0 0"><?php echo esc_html( $bsa_area['desc'] ); ?></p>
    <?php if ( 'speed' === $bsa_key && null !== $bsa_s && ! $d['speed_measured'] ) : ?>
      <p class="muted" style="margin:6px 0 0"><?php esc_html_e( 'La velocidad de carga no se midió en este análisis; aquí solo cuentan las imágenes.', 'baloa-structure-auditor-seo' ); ?></p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php $bsa_google_view = 'executive'; include __DIR__ . '/_google.php'; ?>

<h2><?php esc_html_e( 'Lista de tareas', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-checklist="executive">
  <?php if ( 0 === $bsa_total ) : ?>
    <p style="margin:0"><?php esc_html_e( 'No hay puntos que seguir: este análisis no encontró nada pendiente.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <p style="margin:0 0 6px"><strong><?php echo esc_html( sprintf( /* translators: 1: resueltos, 2: total */ __( '%1$d de %2$d puntos resueltos', 'baloa-structure-auditor-seo' ), $bsa_resolved, $bsa_total ) ); ?></strong></p>
  <div class="progress" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) $bsa_pct ); ?>%"></i></div>
  <?php if ( $bsa_hidden > 0 ) : ?>
    <p class="muted" style="margin:8px 0 0"><?php echo esc_html( sprintf( /* translators: %d: puntos agrupados */ _n( '%d punto depende de otro de la lista y se resuelve con él, así que no se repite aquí.', '%d puntos dependen de otros de la lista y se resuelven con ellos, así que no se repiten aquí.', $bsa_hidden, 'baloa-structure-auditor-seo' ), $bsa_hidden ) ); ?></p>
  <?php endif; ?>
  <?php if ( ! empty( $bsa_prog['has_history'] ) ) : ?>
    <p class="muted" style="margin:8px 0 0">
      <?php echo esc_html( sprintf( /* translators: 1: nota inicial, 2: nota actual */ __( 'Tu nota pasó de %1$d a %2$d desde el primer análisis.', 'baloa-structure-auditor-seo' ), (int) $bsa_prog['initial_score'], (int) $bsa_prog['current_score'] ) ); ?>
      <?php $bsa_change = is_array( $d['checks_change'] ?? null ) ? $d['checks_change'] : null; ?>
      <?php if ( $bsa_change && $bsa_change['added'] > 0 ) : ?>
        <?php echo esc_html( sprintf( /* translators: %d: revisiones nuevas */ _n( 'Desde entonces se añadió %d revisión nueva, por eso la nota puede cambiar aunque no hayas tocado nada.', 'Desde entonces se añadieron %d revisiones nuevas, por eso la nota puede cambiar aunque no hayas tocado nada.', (int) $bsa_change['added'], 'baloa-structure-auditor-seo' ), (int) $bsa_change['added'] ) ); ?>
      <?php elseif ( $bsa_change && $bsa_change['removed'] > 0 ) : ?>
        <?php echo esc_html( sprintf( /* translators: %d: revisiones retiradas */ _n( 'Desde entonces se dejó de hacer %d revisión, por eso la nota puede cambiar aunque no hayas tocado nada.', 'Desde entonces se dejaron de hacer %d revisiones, por eso la nota puede cambiar aunque no hayas tocado nada.', (int) $bsa_change['removed'], 'baloa-structure-auditor-seo' ), (int) $bsa_change['removed'] ) ); ?>
      <?php endif; ?>
    </p>
  <?php endif; ?>
  <p class="muted" style="margin:6px 0 0" id="bsa-manual-note">
    <?php esc_html_e( 'Puedes marcar un punto como "hecho". Se confirma como resuelto cuando vuelvas a analizar la página.', 'baloa-structure-auditor-seo' ); ?>
    (<span class="bsa-marked-count">0</span> <?php esc_html_e( 'marcados, pendientes de verificar', 'baloa-structure-auditor-seo' ); ?>)
  </p>
  <div class="filters no-print">
    <button type="button" class="btn on" data-filter="all"><?php esc_html_e( 'Todas', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="pending"><?php esc_html_e( 'Pendientes', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="resolved"><?php esc_html_e( 'Resueltas', 'baloa-structure-auditor-seo' ); ?></button>
  </div>
  <?php foreach ( array_merge( $bsa_list, $d['resolved'] ) as $bsa_task ) : $bsa_done = 'resolved' === $bsa_task['status']; ?>
  <div class="task task-row" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>" data-status="<?php echo esc_attr( $bsa_task['status'] ); ?>" style="padding:6px 0;border-top:1px solid var(--line)">
    <span class="glyph" aria-hidden="true"><?php echo $bsa_done ? '☑' : '☐'; ?></span>
    <div style="flex:1">
      <?php echo esc_html( $bsa_task['plain_title'] ); ?>
      <span class="pill <?php echo $bsa_done ? 'ok' : 'warning'; ?>"><?php echo $bsa_done ? esc_html__( 'Resuelto', 'baloa-structure-auditor-seo' ) : esc_html__( 'Pendiente', 'baloa-structure-auditor-seo' ); ?></span>
    </div>
    <?php if ( ! $bsa_done ) : ?>
      <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>"> <?php esc_html_e( 'Hecho, pendiente de verificar', 'baloa-structure-auditor-seo' ); ?></label>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<h2><?php esc_html_e( 'Qué ya está bien', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( (int) $d['passed_total'] < 1 ) : ?>
    <p style="margin:0"><?php esc_html_e( 'Ninguna revisión salió correcta todavía. Empieza por los puntos marcados como importantes.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <p style="margin:0 0 6px"><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( 'Pasaste %d revisión sin problemas.', 'Pasaste %d revisiones sin problemas.', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ) ); ?></p>
  <ul style="margin:0;padding-left:18px">
    <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) :
        $bsa_n = (int) ( $d['passed_by_area'][ $bsa_key ] ?? 0 );
        if ( $bsa_n < 1 ) continue;
    ?>
    <li><?php echo esc_html( sprintf( /* translators: 1: área, 2: cantidad */ _n( '%1$s: %2$d revisión correcta', '%1$s: %2$d revisiones correctas', $bsa_n, 'baloa-structure-auditor-seo' ), $bsa_area['label'], $bsa_n ) ); ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>

<h2><?php esc_html_e( 'Próximo paso', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $bsa_list ) ) : ?>
    <p style="margin:0"><?php esc_html_e( 'Comparte la pestaña Técnica (o su PDF) con tu desarrollador y vuelve a analizar la página cuando aplique los cambios.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
    <p style="margin:0"><?php esc_html_e( 'No hay cambios pendientes. Vuelve a analizar la página cuando publiques cambios importantes en ella.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
</div>
