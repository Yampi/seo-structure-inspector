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
<h2><?php esc_html_e( 'Datos de Google', 'baloa-structure-auditor-seo' ); ?></h2>
<div class="card" data-section="google">
  <?php if ( ! empty( $bsa_g['period'] ) ) : ?>
    <p class="muted" style="margin:0 0 8px"><?php echo esc_html( sprintf( /* translators: %s: periodo */ __( 'Periodo: %s', 'baloa-structure-auditor-seo' ), (string) $bsa_g['period'] ) ); ?></p>
  <?php endif; ?>

  <?php if ( $bsa_perf ) : ?>
  <table>
    <tr>
      <th><?php esc_html_e( 'Clics', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Impresiones', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'CTR', 'baloa-structure-auditor-seo' ); ?></th>
      <th><?php esc_html_e( 'Posición media', 'baloa-structure-auditor-seo' ); ?></th>
    </tr>
    <tr>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['clicks'] ?? null ) ); ?></td>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['impressions'] ?? null ) ); ?></td>
      <td><?php echo esc_html( is_numeric( $bsa_perf['ctr'] ?? null ) ? $bsa_fmt( $bsa_perf['ctr'], 1 ) . ' %' : '—' ); ?></td>
      <td><?php echo esc_html( $bsa_fmt( $bsa_perf['position'] ?? null, 1 ) ); ?></td>
    </tr>
  </table>
  <p class="muted" style="margin:6px 0 0"><?php esc_html_e( 'Clics: veces que alguien entró desde Google. Impresiones: veces que la página apareció en los resultados. CTR: porcentaje de impresiones que acabaron en clic. Posición media: puesto medio en que apareció la página en Google (1 es el primero).', 'baloa-structure-auditor-seo' ); ?></p>
  <?php elseif ( $bsa_index || $bsa_broken ) : ?>
  <p class="muted" style="margin:0"><?php esc_html_e( 'Search Console no tiene datos de clics ni impresiones de esta página en los últimos 28 días.', 'baloa-structure-auditor-seo' ); ?></p>
  <?php endif; ?>

  <?php if ( $bsa_index ) : ?>
  <p style="margin:10px 0 0"><strong><?php esc_html_e( 'Estado en Google:', 'baloa-structure-auditor-seo' ); ?></strong> <?php echo esc_html( (string) ( $bsa_index['status'] ?? __( 'Sin dato', 'baloa-structure-auditor-seo' ) ) ); ?>
    <?php if ( ! empty( $bsa_index['coverage'] ) ) : ?> <?php echo esc_html( (string) $bsa_index['coverage'] ); ?><?php endif; ?></p>
    <?php if ( $bsa_g_tech && ! empty( $bsa_index['fetch'] ) ) : ?>
    <p class="muted" style="margin:4px 0 0"><?php esc_html_e( 'Último rastreo:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( (string) $bsa_index['fetch'] ); ?></p>
    <?php endif; ?>
    <?php if ( $bsa_g_tech && ! empty( $bsa_index['inspect_url'] ) ) : ?>
    <p class="no-print" style="margin:4px 0 0"><a href="<?php echo esc_url( (string) $bsa_index['inspect_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Inspeccionar esta URL en Search Console', 'baloa-structure-auditor-seo' ); ?></a></p>
    <?php endif; ?>
    <?php
    $bsa_gc = (string) ( $bsa_index['google_canonical'] ?? '' );
    $bsa_uc = (string) ( $bsa_index['user_canonical'] ?? '' );
    $bsa_mismatch = array_key_exists( 'canonical_mismatch', $bsa_index ) ? ! empty( $bsa_index['canonical_mismatch'] ) : ( '' !== $bsa_gc && '' !== $bsa_uc && $bsa_gc !== $bsa_uc );
    if ( $bsa_mismatch ) :
    ?>
    <p style="margin:6px 0 0"><?php esc_html_e( 'Google eligió otra dirección como la oficial de esta página.', 'baloa-structure-auditor-seo' ); ?></p>
      <?php if ( $bsa_g_tech ) : ?>
      <p class="muted" style="margin:4px 0 0"><?php esc_html_e( 'Canónica declarada:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $bsa_uc ); ?> · <?php esc_html_e( 'Canónica elegida por Google:', 'baloa-structure-auditor-seo' ); ?> <?php echo esc_html( $bsa_gc ); ?></p>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ( $bsa_broken ) : ?>
  <p style="margin:10px 0 4px"><strong><?php echo esc_html( sprintf( /* translators: %d: cantidad */ _n( 'Hay %d dirección rota en tu sitio (registro de errores 404 y Google).', 'Hay %d direcciones rotas en tu sitio (registro de errores 404 y Google).', count( $bsa_broken ), 'baloa-structure-auditor-seo' ), count( $bsa_broken ) ) ); ?></strong>
    <?php if ( ! $bsa_g_tech ) : ?> <?php esc_html_e( 'La pestaña Técnica las lista; pásaselas a tu desarrollador.', 'baloa-structure-auditor-seo' ); ?><?php endif; ?></p>
    <?php if ( $bsa_g_tech ) : ?>
    <table>
      <tr><th><?php esc_html_e( 'URL', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Estado', 'baloa-structure-auditor-seo' ); ?></th><th><?php esc_html_e( 'Nota', 'baloa-structure-auditor-seo' ); ?></th><th class="no-print"><?php esc_html_e( 'Acción', 'baloa-structure-auditor-seo' ); ?></th></tr>
      <?php foreach ( $bsa_broken as $bsa_b ) : ?>
      <tr>
        <td><?php echo esc_html( (string) ( $bsa_b['url'] ?? '' ) ); ?></td>
        <td><?php echo esc_html( (string) ( $bsa_b['status'] ?? '—' ) ); ?></td>
        <td><?php echo esc_html( (string) ( $bsa_b['note'] ?? '' ) ); ?></td>
        <td class="no-print"><?php if ( ! empty( $bsa_b['inspect_url'] ) ) : ?><a href="<?php echo esc_url( (string) $bsa_b['inspect_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Pedir indexación en Google', 'baloa-structure-auditor-seo' ); ?></a><?php else : ?>—<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ( ! empty( $bsa_g['note'] ) ) : ?>
    <p class="muted" style="margin:8px 0 0"><?php echo esc_html( (string) $bsa_g['note'] ); ?></p>
  <?php endif; ?>
</div>
