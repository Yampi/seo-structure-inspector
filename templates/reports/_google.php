<?php
/**
 * Sección "Datos de Google" (fase 2, Google Search Console). Variables: $d, $bsa_google_view ('executive' | 'technical').
 *
 * No se pinta si $d['google'] está vacío. Los datos llegan por el filtro
 * `baloa_structure_auditor_seo_report_google_data` (forma documentada en PDFReport::get_google_report_data()).
 * Los números se muestran tal como llegan de Google: aquí no se calculan ni se estiman.
 * indexing.status (y coverage, fetch) deben llegar ya traducidos a una frase llana (p. ej. "Google la tiene indexada"); esa
 * traducción de los estados de la API la hace GoogleReportBridge, no esta plantilla.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) exit;

$bsa_g = is_array( $d['google'] ?? null ) ? $d['google'] : [];
if ( ! $bsa_g ) {
    return;
}
$bsa_g_tech = 'technical' === ( $bsa_google_view ?? 'executive' );
$bsa_perf   = is_array( $bsa_g['performance'] ?? null ) ? $bsa_g['performance'] : [];
$bsa_index  = is_array( $bsa_g['indexing'] ?? null ) ? $bsa_g['indexing'] : [];
$bsa_broken = is_array( $bsa_g['broken_urls'] ?? null ) ? array_filter( $bsa_g['broken_urls'], 'is_array' ) : [];
$bsa_fmt    = static function ( $v, int $dec = 0 ): string {
    if ( ! is_numeric( $v ) ) {
        return '—';
    }
    return function_exists( 'number_format_i18n' ) ? number_format_i18n( (float) $v, $dec ) : number_format( (float) $v, $dec, ',', '.' );
};
?>
<h2><?php esc_html_e( 'Google data', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-section="google">
  <?php if ( ! empty( $bsa_g['period'] ) ) : ?>
    <p class="muted" style="margin:0 0 8px"><?php echo esc_html( sprintf( /* translators: %s: periodo */ __( 'Period: %s', 'baloa-structure-auditor-seo' ), (string) $bsa_g['period'] ) ); ?></p>
  <?php endif; ?>

  <?php if ( $bsa_perf ) : ?>
  <table>
    <tr>
      <th><?php esc_html_e( 'Clicks', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Impressions', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'CTR', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Average position', 'baloa-structure-auditor-seo' ); ?></th>
    </tr>
    <tr>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['clicks'] ?? null ) ); ?></td>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['impressions'] ?? null ) ); ?></td>
      <td><?php echo esc_html( is_numeric( $bsa_perf['ctr'] ?? null ) ? $bsa_fmt( $bsa_perf['ctr'], 1 ) . ' %' : '—' ); ?></td>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['position'] ?? null, 1 ) ); ?></td>
    </tr>
  </table>
  <p class="muted" style="margin:6px 0 0"><?php esc_html_e( 'Clicks: times someone visited from Google. Impressions: times the page appeared in the results. CTR: percentage of impressions that turned into a click. Average position: the average spot where the page appeared on Google (1 is the top).', 'baloa-structure-auditor-seo' ); ?></p>
  <?php elseif ( $bsa_index || $bsa_broken ) : ?>
  <p class="muted" style="margin:0"><?php esc_html_e( 'Search Console has no click or impression data for this page in the last 28 days.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>

  <?php if ( $bsa_index ) : ?>
  <p style="margin:10px 0 0"><strong><?php esc_html_e( 'Status on Google:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( (string) ( $bsa_index['status'] ?? __( 'No data', 'baloa-structure-auditor-seo' ) ) ); ?>
    <?php if ( ! empty( $bsa_index['coverage'] ) ) : ?> <?php echo esc_html( (string) $bsa_index['coverage'] ); ?><?php endif; ?></p>
    <?php if ( $bsa_g_tech && ! empty( $bsa_index['fetch'] ) ) : ?>
    <p class="muted" style="margin:4px 0 0"><?php esc_html_e( 'Last crawl:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( (string) $bsa_index['fetch'] ); ?></p>
    <?php endif; ?>
    <?php if ( $bsa_g_tech && ! empty( $bsa_index['inspect_url'] ) ) : ?>
    <p class="no-print" style="margin:4px 0 0"><a href="<?php echo esc_url( (string) $bsa_index['inspect_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Inspect this URL in Search Console', 'baloa-structure-auditor-seo' ); ?></a></p>
    <?php endif; ?>
    <?php
    $bsa_gc = (string) ( $bsa_index['google_canonical'] ?? '' );
    $bsa_uc = (string) ( $bsa_index['user_canonical'] ?? '' );
    $bsa_mismatch = array_key_exists( 'canonical_mismatch', $bsa_index ) ? ! empty( $bsa_index['canonical_mismatch'] ) : ( '' !== $bsa_gc && '' !== $bsa_uc && $bsa_gc !== $bsa_uc );
    if ( $bsa_mismatch ) :
    ?>
    <p style="margin:6px 0 0"><?php esc_html_e( 'Google chose a different address as the official one for this page.', 'baloa-structure-auditor-seo' ); ?></p>
      <?php if ( $bsa_g_tech ) : ?>
      <p class="muted" style="margin:4px 0 0"><?php esc_html_e( 'Declared canonical:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $bsa_uc ); ?> · <?php esc_html_e( 'Google-selected canonical:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $bsa_gc ); ?></p>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ( $bsa_broken ) : ?>
  <p style="margin:10px 0 4px"><strong><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( 'There is %d broken address on your site (404 error log and Google).', 'There are %d broken addresses on your site (404 error log and Google).', count( $bsa_broken ), 'baloa-structure-auditor-seo' ), count( $bsa_broken ) ) ); ?></strong>
    <?php if ( ! $bsa_g_tech ) : ?> <?php esc_html_e( 'The Technical tab lists them; send them to your developer.', 'baloa-structure-auditor-seo' ); ?><?php endif; ?></p>
    <?php if ( $bsa_g_tech ) : ?>
    <table>
      <tr><th><?php esc_html_e( 'URL', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Status', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Note', 'baloa-structure-auditor-seo' ); ?></th><th class="no-print"><?php esc_html_e( 'Action', 'baloa-structure-auditor-seo' ); ?></th></tr>
      <?php foreach ( $bsa_broken as $bsa_b ) : ?>
      <tr>
        <td><?php echo esc_html( (string) ( $bsa_b['url'] ?? '' ) ); ?></td>
        <td><?php echo esc_html( (string) ( $bsa_b['status'] ?? '—' ) ); ?></td>
        <td><?php echo esc_html( (string) ( $bsa_b['note'] ?? '' ) ); ?></td>
        <td class="no-print"><?php if ( ! empty( $bsa_b['inspect_url'] ) ) : ?><a href="<?php echo esc_url( (string) $bsa_b['inspect_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Request indexing on Google', 'baloa-structure-auditor-seo' ); ?></a><?php else : ?>—<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ( ! empty( $bsa_g['note'] ) ) : ?>
    <p class="muted" style="margin:8px 0 0"><?php echo esc_html( (string) $bsa_g['note'] ); ?></p>
  <?php endif; ?>
</div>
