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
  <h3><?php esc_html_e( 'Summary', 'baloa-structure-auditor-seo' ); ?></h3>
  <?php if ( $d['has_data'] ) : ?>
  <p class="muted" style="margin:0 0 8px">
    <?php
    echo esc_html(
        implode(
            ' · ',
            [
                /* translators: %d: cantidad */
                sprintf( _n( '%d critical', '%d critical', (int) $d['critical'], 'baloa-structure-auditor-seo' ), (int) $d['critical'] ),
                /* translators: %d: cantidad */
                sprintf( _n( '%d warning', '%d warnings', (int) $d['warnings'], 'baloa-structure-auditor-seo' ), (int) $d['warnings'] ),
                /* translators: %d: cantidad */
                sprintf( _n( '%d passed', '%d passed', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ),
                /* translators: 1: resueltos, 2: total */
                sprintf( __( 'Checklist: %1$d of %2$d resolved', 'baloa-structure-auditor-seo' ), $bsa_t_resolved, $bsa_t_total ),
            ]
        )
    );
    ?>
    (<span class="bsa-marked-count">0</span> <?php esc_html_e( 'marked, waiting to be verified', 'baloa-structure-auditor-seo' ); ?>)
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
  <h3><?php esc_html_e( 'Analyses that did not complete', 'baloa-structure-auditor-seo' ); ?></h3>
  <p class="muted" style="margin:0 0 6px"><?php esc_html_e( 'These modules have no score in the report and do not count toward the overall score. Analyze the URL again; if the error happens again, check the reason shown.', 'baloa-structure-auditor-seo' ); ?></p>
  <ul style="margin:0;padding-left:18px">
    <?php foreach ( $d['failed'] as $bsa_fmod => $bsa_f ) : ?>
    <li>
      <strong><?php echo esc_html( $bsa_f['label'] ); ?>:</strong> <?php echo esc_html( $bsa_f['error'] ); ?>
      <?php if ( in_array( $bsa_fmod, [ 'cwv', 'cwv_mobile', 'cwv_desktop' ], true ) && false === stripos( (string) $bsa_f['error'], 'cuota' ) ) : ?>
        <?php esc_html_e( '(Check the PageSpeed API key in Settings and make sure the URL is public.)', 'baloa-structure-auditor-seo' ); ?>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php $bsa_google_view = 'technical'; include __DIR__ . '/_google.php'; ?>

<?php if ( ! $d['has_data'] ) : ?>
  <div class="card"><?php esc_html_e( 'There are no analysis results for this URL. Analyze it from the plugin dashboard and generate the report again.', 'baloa-structure-auditor-seo' ); ?></div>
<?php elseif ( empty( $d['pending'] ) ) : ?>
  <div class="card"><?php esc_html_e( 'There are no pending errors or warnings in the analyzed modules.', 'baloa-structure-auditor-seo' ); ?></div>
<?php else : ?>

<h2><?php esc_html_e( 'Priority summary', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card table-card">
  <table class="priority-table">
    <colgroup><col style="width:31%"><col style="width:17%"><col style="width:14%"><col style="width:12%"><col style="width:14%"><col style="width:12%"></colgroup>
    <thead>
    <tr>
      <th><?php esc_html_e( 'Check (ID)', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Module', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Severity', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Dimension', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Effort', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Auto-Fix', 'baloa-structure-auditor-seo' ); ?></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ( $d['pending'] as $bsa_p ) : ?>
    <tr>
      <td><a href="#ficha-<?php echo esc_attr( $bsa_p['id'] ); ?>"><?php echo esc_html( $bsa_p['title'] ); ?></a><br><code><?php echo esc_html( $bsa_p['id'] ); ?></code></td>
      <td><?php echo esc_html( $d['module_labels'][ $bsa_p['module'] ] ?? $bsa_p['module'] ); ?></td>
      <td><?php echo 'critical' === $bsa_p['severity'] ? esc_html__( 'Critical', 'baloa-structure-auditor-seo' ) : esc_html__( 'Warning', 'baloa-structure-auditor-seo' ); ?></td>
      <td><?php echo esc_html( $bsa_p['dim_label'] ); ?></td>
      <td><?php echo $bsa_p['quick'] ? esc_html__( 'Low', 'baloa-structure-auditor-seo' ) : esc_html__( 'Medium/High', 'baloa-structure-auditor-seo' ); ?></td>
      <td><?php echo esc_html( $bsa_p['autofix'] ? __( 'Yes', 'baloa-structure-auditor-seo' ) : __( 'No', 'baloa-structure-auditor-seo' ) ); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted" style="margin:8px 0 0">
    <?php foreach ( $d['dimensions'] as $bsa_dim ) : ?>
      <strong><?php echo esc_html( $bsa_dim['short_label'] ); ?></strong>: <?php echo esc_html( $bsa_dim['desc'] ); ?><br>
    <?php endforeach; ?>
    <?php esc_html_e( 'Low effort: fixed with Auto-Fix or a one-off adjustment. Content changes (writing, answers, authorship) always count as medium or high effort.', 'baloa-structure-auditor-seo' ); ?>
  </p>
</div>

<h2><?php esc_html_e( 'Progress checklist', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-checklist="technical">
  <div class="filters no-print">
    <button type="button" class="btn on" data-filter="all"><?php esc_html_e( 'All', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="pending"><?php esc_html_e( 'Pending tasks', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-filter="resolved"><?php esc_html_e( 'Resolved tasks', 'baloa-structure-auditor-seo' ); ?></button>
  </div>
  <?php foreach ( array_merge( $d['pending'], $d['resolved'] ) as $bsa_task ) : $bsa_done = 'resolved' === $bsa_task['status']; ?>
  <div class="task task-row" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>" data-status="<?php echo esc_attr( $bsa_task['status'] ); ?>" style="padding:6px 0;border-top:1px solid var(--line)">
    <span class="glyph" aria-hidden="true"><?php echo $bsa_done ? '☑' : '☐'; ?></span>
    <div style="flex:1">
      <?php if ( ! $bsa_done ) : ?><a href="#ficha-<?php echo esc_attr( $bsa_task['id'] ); ?>"><?php echo esc_html( $bsa_task['title'] ); ?></a><?php else : echo esc_html( $bsa_task['title'] ); endif; ?>
      <code><?php echo esc_html( $bsa_task['id'] ); ?></code>
    </div>
    <?php if ( ! $bsa_done ) : ?>
      <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_task['id'] ); ?>"> <?php esc_html_e( 'Done, waiting to be verified', 'baloa-structure-auditor-seo' ); ?></label>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<h2><?php esc_html_e( 'Errors found', 'baloa-structure-auditor-seo' ); ?></h2>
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
    <label class="no-print muted"><input type="checkbox" class="bsa-manual" data-task="<?php echo esc_attr( $bsa_p['id'] ); ?>"> <?php esc_html_e( 'Done', 'baloa-structure-auditor-seo' ); ?></label>
  </div>
  <p class="muted" style="margin:4px 0 8px">
    <code><?php echo esc_html( $bsa_p['id'] ); ?></code>
    <span class="pill"><?php echo esc_html( $d['module_labels'][ $bsa_p['module'] ] ?? $bsa_p['module'] ); ?></span>
    <span class="pill <?php echo 'critical' === $bsa_p['severity'] ? 'critical' : 'warning'; ?>"><?php echo 'critical' === $bsa_p['severity'] ? esc_html__( 'Critical', 'baloa-structure-auditor-seo' ) : esc_html__( 'Warning', 'baloa-structure-auditor-seo' ); ?></span>
    <span class="pill"><?php echo esc_html( $bsa_p['dim_label'] ); ?></span>
  </p>

  <?php if ( '' !== trim( (string) $bsa_p['problem'] ) ) : ?>
  <p><strong><?php esc_html_e( 'What is wrong:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_p['problem'] ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_why ) : ?>
  <p><strong><?php esc_html_e( 'Why it matters:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_why ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_need ) : ?>
  <p><strong><?php esc_html_e( 'What you need:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_need ); ?></p>
  <?php endif; ?>
  <?php if ( '' !== $bsa_where ) : ?>
  <p><strong><?php esc_html_e( 'Where to fix it:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( $bsa_where ); ?></p>
  <?php endif; ?>

  <?php if ( ! empty( $bsa_p['steps'] ) ) : ?>
  <p style="margin-bottom:0"><strong><?php esc_html_e( 'How to fix it:', 'baloa-structure-auditor-seo' ); ?></strong></p>
  <ol>
    <?php foreach ( $bsa_p['steps'] as $bsa_step ) : ?><li><?php echo esc_html( is_string( $bsa_step ) ? $bsa_step : wp_json_encode( $bsa_step ) ); ?></li><?php endforeach; ?>
  </ol>
  <?php endif; ?>

  <?php if ( '' !== $bsa_p['example_bad'] || '' !== $bsa_p['example_good'] ) : ?>
  <div class="row2">
    <?php if ( '' !== $bsa_p['example_bad'] ) : ?><div><span class="muted">✗ <?php esc_html_e( 'Incorrect', 'baloa-structure-auditor-seo' ); ?></span><pre><?php echo esc_html( $bsa_p['example_bad'] ); ?></pre></div><?php endif; ?>
    <?php if ( '' !== $bsa_p['example_good'] ) : ?><div><span class="muted">✓ <?php esc_html_e( 'Correct', 'baloa-structure-auditor-seo' ); ?></span><pre><?php echo esc_html( $bsa_p['example_good'] ); ?></pre></div><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ( $bsa_risks ) : ?>
  <p><strong><?php esc_html_e( 'Risks and rollback:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( implode( ' ', $bsa_risks ) ); ?></p>
  <?php endif; ?>

  <p><strong><?php esc_html_e( 'How to verify:', 'baloa-structure-auditor-seo' ); ?></strong> <?php esc_html_e( 'Analyze the URL again. The change is applied correctly when this check turns to passed.', 'baloa-structure-auditor-seo' ); ?></p>

  <?php if ( $bsa_p['autofix'] ) :
      $bsa_link = add_query_arg( [ 'open_autofix' => $bsa_p['raw_id'], 'autofix_module' => $bsa_p['module'], 'target_url' => $d['url'] ], $d['admin_url'] );
  ?>
  <p class="no-print"><a class="btn primary" style="text-decoration:none;display:inline-block" target="_blank" rel="noopener" href="<?php echo esc_url( $bsa_link ); ?>"><?php esc_html_e( 'Fix with Auto-Fix', 'baloa-structure-auditor-seo' ); ?></a></p>
  <?php endif; ?>

  <?php if ( '' !== $bsa_p['source_url'] ) : ?>
  <p class="muted" style="margin:0"><?php esc_html_e( 'Reference:', 'baloa-structure-auditor-seo' ); ?> <a href="<?php echo esc_url( $bsa_p['source_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '' !== $bsa_p['source_name'] ? $bsa_p['source_name'] : $bsa_p['source_url'] ); ?></a></p>
  <?php endif; ?>
</article>
<?php endforeach; ?>

<?php if ( ! empty( $d['blueprint']['wpo'] ) ) : $bsa_wpo = $d['blueprint']['wpo']; ?>
<h2><?php esc_html_e( 'Performance directives (WPO)', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $d['blueprint']['generic'] ) ) : ?>
  <p class="notice warn" style="margin:0 0 8px;padding:8px 10px;border-radius:8px"><?php esc_html_e( 'Generic example: it was not generated from this page (no AI is configured or it did not respond). Check which scripts the page loads and adapt the selectors before applying it.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
  <?php if ( ! empty( $bsa_wpo['scripts'] ) ) : ?>
  <p class="muted"><?php echo ! empty( $d['blueprint']['generic'] ) ? esc_html__( 'Third-party scripts that can usually be deferred, if the page loads them ("Delay JavaScript Execution" in Perfmatters / WP Rocket / SG Optimizer):', 'baloa-structure-auditor-seo' ) : esc_html__( 'Scripts to defer ("Delay JavaScript Execution" in Perfmatters / WP Rocket / SG Optimizer):', 'baloa-structure-auditor-seo' ); ?></p>
  <pre><?php echo esc_html( implode( "\n", $bsa_wpo['scripts'] ) ); ?></pre>
  <?php endif; ?>
  <?php if ( '' !== $bsa_wpo['css'] ) : ?>
  <p class="muted"><?php esc_html_e( 'CSS to reduce Cumulative Layout Shift (CLS):', 'baloa-structure-auditor-seo' ); ?></p>
  <pre><?php echo esc_html( $bsa_wpo['css'] ); ?></pre>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ( '' !== $d['blueprint']['schema'] ) : ?>
<h2><?php esc_html_e( 'Suggested JSON-LD Schema', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( ! empty( $d['blueprint']['generic'] ) ) : ?>
  <p class="muted" style="margin:0 0 6px"><?php esc_html_e( 'Generic base template, without the entities the page already publishes. Complete it with the type that fits the page (Article, Product, LocalBusiness…) and validate it in Google\'s Rich Results Test.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>
  <pre><?php echo esc_html( $d['blueprint']['schema'] ); ?></pre>
</div>
<?php endif; ?>

<?php endif; ?>

<h2><?php esc_html_e( 'Checks passed', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card">
  <?php if ( (int) $d['passed_total'] < 1 ) : ?>
    <p style="margin:0"><?php esc_html_e( 'No check passed in this analysis.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php else : ?>
  <details>
    <summary><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( '%d check passed', '%d checks passed', (int) $d['passed_total'], 'baloa-structure-auditor-seo' ), (int) $d['passed_total'] ) ); ?></summary>
    <ul>
      <?php foreach ( $d['areas'] as $bsa_key => $bsa_area ) : $bsa_n = (int) ( $d['passed_by_area'][ $bsa_key ] ?? 0 ); if ( $bsa_n < 1 ) continue; ?>
      <li><?php echo esc_html( $bsa_area['label'] . ': ' . $bsa_n ); ?></li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif; ?>
</div>
