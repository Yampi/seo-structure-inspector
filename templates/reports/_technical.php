<?php
/**
 * Pestaña Técnica (desarrollador). Variables: $d, $bsa_hex (ver audit-report.php).
 * Solo se pintan fichas de checks que fallan; los bloques con código solo si el check relacionado falla.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) exit;

$bsa_t_resolved = (int) $d['counts']['resolved'];
$bsa_t_total    = (int) $d['counts']['total'];
?>
<div class="card">
  <h3><?php esc_html_e( 'Resumen', 'baloa-structure-auditor-seo' ); ?></h3>
  <?php if ( $d['has_data'] ) : ?>
  <p class="muted" style="margin:0 0 8px">
    <?php
    echo esc_html(
        implode(
            ' · ',
            [
                /* translators: %d: cantidad */
                sprintf( _n( '%d crítico', '%d críticos', (int) $d['critical'], 'baloa-structure-auditor-seo' ), (int) $d['critical'] ),
                /* translators: %d: cantidad */
                sprintf( _n( '%d advertencia', '%d advertencias', (int) $d['warnings'], 'baloa-structure-auditor-seo' ), (int) $d['warnings'] ),
                /* translators: %d: cantidad */
                sprintf( _n( '%d aprobado', '%d aprobados', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ),
                /* translators: 1: resueltos, 2: total */
                sprintf( __( 'Checklist: %1$d de %2$d resueltos', 'baloa-structure-auditor-seo' ), $bsa_t_resolved, $bsa_t_total ),
            ]
        )
    );
    ?>
    (<span class="bsa-marked-count">0</span> <?php esc_html_e( 'marcados, pendientes de verificar', 'baloa-structure-auditor-seo' ); ?>)
  </p>
  <?php endif; ?>
  <?php if ( ! empty( $d['module_scores'] ) ) : ?>
  <table>
    <tr><?php foreach ( array_keys( $d['module_scores'] ) as $bsa_name ) : ?><th><?php echo esc_html( $bsa_name ); ?></th><?php endforeach; ?></tr>
    <tr><?php foreach ( $d['module_scores'] as $bsa_sc ) : ?><td style="font-weight:700;color:<?php echo esc_attr( $bsa_hex( (int) $bsa_sc ) ); ?>"><?php echo esc_html( (string) $bsa_sc ); ?></td><?php endforeach; ?></tr>
  </table>
  <?php endif; ?>
</div>

<?php if ( ! empty( $d['failed'] ) ) : ?>
<div class="card notice warn" role="status">
  <h3><?php esc_html_e( 'Análisis que no se completaron', 'baloa-structure-auditor-seo' ); ?></h3>
  <p class="muted" style="margin:0 0 6px"><?php esc_html_e( 'Estos módulos no tienen nota en el informe y no cuentan en la nota global. Vuelve a analizar la URL; si el error se repite, revisa el motivo indicado.', 'baloa-structure-auditor-seo' ); ?></p>
  <ul style="margin:0;padding-left:18px">
    <?php foreach ( $d['failed'] as $bsa_fmod => $bsa_f ) : ?>
    <li>
      <strong><?php echo esc_html( $bsa_f['label'] ); ?>:</strong> <?php echo esc_html( $bsa_f['error'] ); ?>
      <?php if ( in_array( $bsa_fmod, [ 'cwv', 'cwv_mobile', 'cwv_desktop' ], true ) && false === stripos( (string) $bsa_f['error'], 'cuota' ) ) : ?>
        <?php esc_html_e( '(Comprueba la clave de la API de PageSpeed en Ajustes y que la URL sea pública.)', 'baloa-structure-auditor-seo' ); ?>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php $bsa_google_view = 'technical'; include __DIR__ . '/_google.php'; ?>

<?php if ( ! $d['has_data'] ) : ?>
  <div class="card"><?php esc_html_e( 'No hay resultados de análisis para esta URL. Analízala desde el panel del plugin y vuelve a generar el informe.', 'baloa-structure-auditor-seo' ); ?></div>
<?php elseif ( empty( $d['pending'] ) ) : ?>
  <div class="card"><?php esc_html_e( 'No hay errores ni advertencias pendientes en los módulos analizados.', 'baloa-structure-auditor-seo' ); ?></div>
<?php else : ?>

<h2><?php esc_html_e( 'Resumen de prioridades', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card table-card">
  <table class="priority-table">
    <colgroup><col style="width:31%"><col style="width:17%"><col style="width:14%"><col style="width:12%"><col style="width:14%"><col style="width:12%"></colgroup>
    <thead>
    <tr>
      <th><?php esc_html_e( 'Revisión (ID)', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Módulo', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Severidad', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Dimensión', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Esfuerzo', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Auto-Fix', 'baloa-structure-auditor-seo' ); ?></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ( $d['pending'] as $bsa_p ) : ?>
    <tr>
      <td><a href="#ficha-<?php echo esc_attr( $bsa_p['id'] ); ?>"><?php echo esc_html( $bsa_p['title'] ); ?></a><br><code><?php echo esc_html( $bsa_p['id'] ); ?></code></td>
      <td><?php echo esc_html( $d['module_labels'][ $bsa_p['module'] ] ?? $bsa_p['module'] ); ?></td>
      <td><?php echo 'critical' === $bsa_p['severity'] ? esc_html__( 'Crítico', 'baloa-structure-auditor-seo' ) : esc_html__( 'Advertencia', 'baloa-structure-auditor-seo' ); ?></td>
      <td><?php echo esc_html( $bsa_p['dim_label'] ); ?></td>
      <td><?php echo $bsa_p['quick'] ? esc_html__( 'Bajo', 'baloa-structure-auditor-seo' ) : esc_html__( 'Medio/Alto', 'baloa-structure-auditor-seo' ); ?></td>
      <td><?php echo esc_html( $bsa_p['autofix'] ? __( 'Sí', 'baloa-structure-auditor-seo' ) : __( 'No', 'baloa-structure-auditor-seo' ) ); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted" style="margin:8px 0 0">
    <?php foreach ( $d['dimensions'] as $bsa_dim ) : ?>
      <strong><?php echo esc_html( $bsa_dim['short_label'] ); ?></strong>: <?php echo esc_html( $bsa_dim['desc'] ); ?><br>
    <?php endforeach; ?>
    <?php esc_html_e( 'Esfuerzo bajo: se resuelve con Auto-Fix o con un ajuste puntual. Los cambios de contenido (redacción, respuestas, autoría) cuentan siempre como esfuerzo medio o alto.', 'baloa-structure-auditor-seo' ); ?>
  </p>
</div>

<h2><?php esc_html_e( 'Checklist de avance', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-checklist="technical">
  <div class="filters no-print">
    <button type="button" class="btn on" data-filter="all"><?php esc_html_e( 'Todas', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="pending"><?php esc_html_e( 'Pendientes', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="resolved"><?php esc_html_e( 'Resueltas', 'baloa-structure-auditor-seo' ); ?></button>
  </div>
  <?php foreach ( array_merge( $d['pending'], $d['resolved'] ) as $bsa_task ) : $bsa_done = 'resolved' === $bsa_task['status']; ?>
  <div class="task task-row" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>" data-status="<?php echo esc_attr( $bsa_task['status'] ); ?>" style="padding:6px 0;border-top:1px solid var(--line)">
    <span class="glyph" aria-hidden="true"><?php echo $bsa_done ? '☑' : '☐'; ?></span>
    <div style="flex:1">
      <?php if ( ! $bsa_done ) : ?><a href="#ficha-<?php echo esc_attr( $bsa_task['id'] ); ?>"><?php echo esc_html( $bsa_task['title'] ); ?></a><?php else : echo esc_html( $bsa_task['title'] ); endif; ?>
      <code><?php echo esc_html( $bsa_task['id'] ); ?></code>
    </div>
    <?php if ( ! $bsa_done ) : ?>
      <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>"> <?php esc_html_e( 'Hecho, pendiente de verificar', 'baloa-structure-auditor-seo' ); ?></label>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<h2><?php esc_html_e( 'Errores detectados', 'baloa-structure-auditor-seo' ); ?></h2>
<?php foreach ( $d['pending'] as $bsa_p ) :
    $bsa_ctx = is_array( $bsa_p['context'] ) ? $bsa_p['context'] : [];
    $bsa_need  = trim( (string) ( $bsa_ctx['fuente_datos'] ?? '' ) );
    $bsa_where = trim( (string) ( $bsa_ctx['archivos'] ?? '' ) );
    $bsa_risks = array_filter( [ (string) ( $bsa_ctx['riesgos'] ?? '' ), (string) ( $bsa_ctx['si_falla'] ?? '' ) ] );
    // Solo el why del check; como_afecta del catálogo dice lo mismo y solo se usa si no hay why.
    $bsa_why   = '' !== trim( (string) $bsa_p['why'] ) ? (string) $bsa_p['why'] : trim( (string) ( $bsa_ctx['como_afecta'] ?? '' ) );
?>
<article class="card" id="ficha-<?php echo esc_attr( $bsa_p['id'] ); ?>" data-task="<?php echo esc_attr( $bsa_p['id'] ); ?>">
  <div style="display:flex;gap:8px;align-items:flex-start;justify-content:space-between">
    <h3 style="margin:0"><?php echo esc_html( $bsa_p['title'] ); ?></h3>
    <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_p['id'] ); ?>"> <?php esc_html_e( 'Hecho', 'baloa-structure-auditor-seo' ); ?></label>
  </div>
  <p class="muted" style="margin:4px 0 8px">
    <code><?php echo esc_html( $bsa_p['id'] ); ?></code>
    <span class="pill"><?php echo esc_html( $d['module_labels'][ $bsa_p['module'] ] ?? $bsa_p['module'] ); ?></span>
    <span class="pill <?php echo 'critical' === $bsa_p['severity'] ? 'critical' : 'warning'; ?>"><?php echo 'critical' === $bsa_p['severity'] ? esc_html__( 'Crítico', 'baloa-structure-auditor-seo' ) : esc_html__( 'Advertencia', 'baloa-structure-auditor-seo' ); ?></span>
    <span class="pill"><?php echo esc_html( $bsa_p['dim_label'] ); ?></span>
  </p>

  <?php if ( '' !== trim( (string) $bsa_p['problem'] ) ) : ?>
  <p><strong><?php esc_html_e( 'Qué está mal:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_p['problem'] ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_why ) : ?>
  <p><strong><?php esc_html_e( 'Por qué importa:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_why ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_need ) : ?>
  <p><strong><?php esc_html_e( 'Qué necesitas:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_need ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_where ) : ?>
  <p><strong><?php esc_html_e( 'Dónde corregirlo:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_where ); ?></p>
  <?php endif; ?>

  <?php if ( ! empty( $bsa_p['steps'] ) ) : ?>
  <p style="margin-bottom:0"><strong><?php esc_html_e( 'Cómo solucionarlo:', 'baloa-structure-auditor-seo' ); ?></strong></p>
  <ol>
    <?php foreach ( $bsa_p['steps'] as $bsa_step ) : ?><li><?php echo esc_html( is_string( $bsa_step ) ? $bsa_step : wp_json_encode( $bsa_step ) ); ?></li><?php endforeach; ?>
  </ol>
  <?php endif; ?>

  <?php if ( '' !== $bsa_p['example_bad'] || '' !== $bsa_p['example_good'] ) : ?>
  <div class="row2">
    <?php if ( '' !== $bsa_p['example_bad'] ) : ?><div><span class="muted">✗ <?php esc_html_e( 'Incorrecto', 'baloa-structure-auditor-seo' ); ?></span><pre><?php echo esc_html( $bsa_p['example_bad'] ); ?></pre></div><?php endif; ?>
    <?php if ( '' !== $bsa_p['example_good'] ) : ?><div><span class="muted">✓ <?php esc_html_e( 'Correcto', 'baloa-structure-auditor-seo' ); ?></span><pre><?php echo esc_html( $bsa_p['example_good'] ); ?></pre></div><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ( $bsa_risks ) : ?>
  <p><strong><?php esc_html_e( 'Riesgos y reversión:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( implode( ' ', $bsa_risks ) ); ?></p>
  <?php endif; ?>

  <p><strong><?php esc_html_e( 'Cómo verificar:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'Vuelve a analizar la URL. El cambio está bien aplicado cuando este check pasa a aprobado.', 'baloa-structure-auditor-seo' ); ?></p>

  <?php if ( $bsa_p['autofix'] ) :
      $bsa_link = add_query_arg( [ 'open_autofix' => $bsa_p['raw_id'], 'autofix_module' => $bsa_p['module'], 'target_url' => $d['url'] ], $d['admin_url'] );
  ?>
  <p class="no-print"><a class="btn primary" style="text-decoration:none;display:inline-block" target="_blank" rel="noopener" href="<?php echo esc_url( $bsa_link ); ?>"><?php esc_html_e( 'Resolver con Auto-Fix', 'baloa-structure-auditor-seo' ); ?></a></p>
  <?php endif; ?>

  <?php if ( '' !== $bsa_p['source_url'] ) : ?>
  <p class="muted" style="margin:0"><?php esc_html_e( 'Referencia:', 'baloa-structure-auditor-seo' ); ?> <a href="<?php echo esc_url( $bsa_p['source_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '' !== $bsa_p['source_name'] ? $bsa_p['source_name'] : $bsa_p['source_url'] ); ?></a></p>
  <?php endif; ?>
</article>
<?php endforeach; ?>

<?php if ( ! empty( $d['blueprint']['wpo'] ) ) : $bsa_wpo = $d['blueprint']['wpo']; ?>
<h2><?php esc_html_e( 'Directivas de rendimiento (WPO)', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $d['blueprint']['generic'] ) ) : ?>
  <p class="notice warn" style="margin:0 0 8px;padding:8px 10px;border-radius:8px"><?php esc_html_e( 'Ejemplo genérico: no se generó a partir de esta página (no hay IA configurada o no respondió). Comprueba qué scripts carga la página y adapta los selectores antes de aplicarlo.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
  <?php if ( ! empty( $bsa_wpo['scripts'] ) ) : ?>
  <p class="muted"><?php echo ! empty( $d['blueprint']['generic'] ) ? esc_html__( 'Scripts de terceros que suelen poder diferirse, si la página los carga ("Delay JavaScript Execution" en Perfmatters / WP Rocket / SG Optimizer):', 'baloa-structure-auditor-seo' ) : esc_html__( 'Scripts a diferir ("Delay JavaScript Execution" en Perfmatters / WP Rocket / SG Optimizer):', 'baloa-structure-auditor-seo' ); ?></p>
  <pre><?php echo esc_html( implode( "\n", $bsa_wpo['scripts'] ) ); ?></pre>
  <?php endif; ?>
  <?php if ( '' !== $bsa_wpo['css'] ) : ?>
  <p class="muted"><?php esc_html_e( 'CSS para reducir el Cumulative Layout Shift (CLS):', 'baloa-structure-auditor-seo' ); ?></p>
  <pre><?php echo esc_html( $bsa_wpo['css'] ); ?></pre>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ( '' !== $d['blueprint']['schema'] ) : ?>
<h2><?php esc_html_e( 'Schema JSON-LD sugerido', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $d['blueprint']['generic'] ) ) : ?>
  <p class="muted" style="margin:0 0 6px"><?php esc_html_e( 'Plantilla base genérica, sin las entidades que la página ya publica. Complétala con el tipo que corresponda a la página (Article, Product, LocalBusiness…) y valídala en la prueba de resultados enriquecidos de Google.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
  <pre><?php echo esc_html( $d['blueprint']['schema'] ); ?></pre>
</div>
<?php endif; ?>

<?php endif; ?>

<h2><?php esc_html_e( 'Comprobaciones aprobadas', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( (int) $d['passed_total'] < 1 ) : ?>
    <p style="margin:0"><?php esc_html_e( 'Ninguna comprobación aprobada en este análisis.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <details>
    <summary><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( '%d comprobación aprobada', '%d comprobaciones aprobadas', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ) ); ?></summary>
    <ul>
      <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) : $bsa_n = (int) ( $d['passed_by_area'][ $bsa_key ] ?? 0 ); if ( $bsa_n < 1 ) continue; ?>
      <li><?php echo esc_html( $bsa_area['label'] . ': ' . $bsa_n ); ?></li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif; ?>
</div>
