<?php
declare(strict_types=1);

/**
 * BSAS\Services\ReportService
 * Generates an ultra-compact, print-to-PDF ready HTML report page.
 */

namespace BaloaStructureAuditorSEO\Services;

if ( ! defined( 'ABSPATH' ) ) exit;

class ReportService {

    /**
     * Renders the compact HTML report.
     *
     * @param array  $results  Full analysis results array.
     * @param string $url      Analyzed URL.
     * @param bool   $is_print Trigger window.print on load.
     * @param string $module   Module key ('all' for general, or specific module).
     * @return string Renders the full HTML document.
     */
    public static function render( array $results, string $url, bool $is_print = false, string $module = 'all' ): string {
        $pro_class = '\\BaloaStructureAuditorSEO\\Pro\\Services\\PDFReport';
        if ( class_exists( $pro_class ) ) {
            return $pro_class::render( $results, $url, $is_print, $module );
        }

        $data = self::prepare_report_data( $results, $url, $module );

        ob_start();
        self::render_html( $data, $is_print, $module );
        return (string) ob_get_clean();
    }

    private static function prepare_report_data( array $results, string $url, string $module = 'all' ): array {
        $locale   = function_exists( 'determine_locale' ) ? determine_locale() : ( function_exists( 'get_locale' ) ? get_locale() : 'es_ES' );
        $lang     = strtolower( substr( (string) $locale, 0, 2 ) );
        $date     = function_exists( 'wp_date' ) ? wp_date( 'd/m/Y H:i' ) : gmdate( 'd/m/Y H:i' );
        $domain   = (string) ( wp_parse_url( $url, PHP_URL_HOST ) ?? $url );
        $keyword  = ! empty( $results['keyword'] ) && is_string( $results['keyword'] ) ? $results['keyword'] : '—';

        $scores = self::build_scores( $results );
        $valid_scores = array_filter( $scores, static fn( $s ) => $s !== null );
        $global = isset( $results['global_score'] ) && is_numeric( $results['global_score'] )
            ? (int) $results['global_score']
            : ( count( $valid_scores ) > 0 ? (int) round( array_sum( $valid_scores ) / count( $valid_scores ) ) : 0 );

        $sections_data = self::build_sections_data();
        $all_issues = [];
        $all_warnings = [];
        $all_passed = [];
        self::collect_all_items( $sections_data, $results, $all_issues, $all_warnings, $all_passed, $module );

        $module_info = null;
        if ( $module !== 'all' && isset( $sections_data[ $module ] ) ) {
            $module_info = $sections_data[ $module ];
            $module_info['score'] = $scores[ $module_info['title'] ] ?? 0;
            $module_info['data']  = $results[ $module ] ?? [];
        }

        return compact( 'lang', 'date', 'domain', 'keyword', 'scores', 'global', 'all_issues', 'all_warnings', 'all_passed', 'sections_data', 'module_info', 'url' );
    }

    private static function build_scores( array $results ): array {
        return [
            __( 'Estructura HTML', 'baloa-structure-auditor-seo' )    => $results['html']['score']        ?? null,
            __( 'EEAT & Autoría', 'baloa-structure-auditor-seo' )     => $results['eeat']['score']        ?? null,
            __( 'Schema.org', 'baloa-structure-auditor-seo' )         => $results['schema']['score']      ?? null,
            __( 'Legibilidad', 'baloa-structure-auditor-seo' )        => $results['readability']['score'] ?? null,
            __( 'Metatags & OG', 'baloa-structure-auditor-seo' )      => $results['metatags']['score']    ?? null,
            __( 'Enlaces e Imágenes', 'baloa-structure-auditor-seo' ) => $results['links']['score']       ?? null,
        ];
    }

    private static function build_sections_data(): array {
        return [
            'html'        => [ 'title' => __( 'Estructura HTML', 'baloa-structure-auditor-seo' ), 'icon' => '🏗️' ],
            'eeat'        => [ 'title' => __( 'EEAT & Autoría', 'baloa-structure-auditor-seo' ), 'icon' => '🎖️' ],
            'schema'      => [ 'title' => __( 'Schema.org', 'baloa-structure-auditor-seo' ), 'icon' => '🏷️' ],
            'readability' => [ 'title' => __( 'Legibilidad', 'baloa-structure-auditor-seo' ), 'icon' => '📖' ],
            'metatags'    => [ 'title' => __( 'Metatags', 'baloa-structure-auditor-seo' ), 'icon' => '🌐' ],
            'links'       => [ 'title' => __( 'Enlaces e Imágenes', 'baloa-structure-auditor-seo' ), 'icon' => '🔗' ],
        ];
    }

    private static function classify_impact( string $check_id, string $module ): array {
        $id = strtolower( $check_id );
        $mod = strtolower( $module );

        if ( $mod === 'aeo' || str_contains( $id, 'aeo' ) || str_contains( $id, 'speakable' ) || str_contains( $id, 'faq' ) || str_contains( $id, 'tldr' ) ) {
            return [
                'dim'   => 'aeo',
                'label' => __( 'Impacto AEO (Respuestas Directas)', 'baloa-structure-auditor-seo' ),
                'icon'  => '🎯',
                'class' => 'badge-impact-aeo',
                'bg'    => 'impact-aeo',
                'why'   => __( 'Afecta la selección para respuestas directas y asistentes por voz (Google Assistant, Siri).', 'baloa-structure-auditor-seo' ),
            ];
        }

        if ( $mod === 'llms' || $mod === 'geo' || $mod === 'eeat' || str_contains( $id, 'llm' ) || str_contains( $id, 'author' ) ) {
            return [
                'dim'   => 'geo',
                'label' => __( 'Impacto GEO (IA & LLMs)', 'baloa-structure-auditor-seo' ),
                'icon'  => '🤖',
                'class' => 'badge-impact-geo',
                'bg'    => 'impact-geo',
                'why'   => __( 'Afecta la capacidad de motores de IA (ChatGPT, Gemini, Perplexity) para sintetizar y citar tu contenido.', 'baloa-structure-auditor-seo' ),
            ];
        }

        return [
            'dim'   => 'seo',
            'label' => __( 'Impacto SEO Orgánico', 'baloa-structure-auditor-seo' ),
            'icon'  => '🌐',
            'class' => 'badge-impact-seo',
            'bg'    => 'impact-seo',
            'why'   => __( 'Afecta el rastreo, la indexabilidad y el ranking orgánico en Google y Bing.', 'baloa-structure-auditor-seo' ),
        ];
    }

    private static function collect_all_items( array $sections_data, array $results, array &$all_issues, array &$all_warnings, array &$all_passed, string $target_module ): void {
        foreach ( $sections_data as $key => $sec ) {
            if ( $target_module !== 'all' && $target_module !== $key ) continue;
            $data = $results[ $key ] ?? null;
            if ( ! is_array( $data ) || isset( $data['error'] ) ) continue;

            if ( ! empty( $data['checks'] ) && is_array( $data['checks'] ) ) {
                foreach ( $data['checks'] as $c ) {
                    if ( ! is_array( $c ) ) continue;
                    $sev = $c['severity'] ?? 'info';
                    $id  = $c['id'] ?? ( $key . '_check' );
                    $txt = $c['problem'] ?? $c['message'] ?? $c['title'] ?? $id;
                    $meta = self::classify_impact( $id, $key );

                    if ( $sev === 'error' || $sev === 'critical' ) {
                        $all_issues[] = [ 'id' => $id, 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt, 'meta' => $meta, 'severity' => 'critical' ];
                    } elseif ( $sev === 'warning' ) {
                        $all_warnings[] = [ 'id' => $id, 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt, 'meta' => $meta, 'severity' => 'warning' ];
                    } elseif ( $sev === 'pass' ) {
                        $all_passed[] = [ 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt ];
                    }
                }
            } else {
                foreach ( $data['issues'] ?? [] as $i ) {
                    $txt = is_array( $i ) ? ( $i['title'] ?? $i['text'] ?? '' ) : (string) $i;
                    $meta = self::classify_impact( $key . '_issue', $key );
                    $all_issues[] = [ 'id' => $key . '_issue', 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt, 'meta' => $meta, 'severity' => 'critical' ];
                }
                foreach ( $data['warnings'] ?? [] as $w ) {
                    $txt = is_array( $w ) ? ( $w['title'] ?? $w['text'] ?? '' ) : (string) $w;
                    $meta = self::classify_impact( $key . '_warn', $key );
                    $all_warnings[] = [ 'id' => $key . '_warn', 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt, 'meta' => $meta, 'severity' => 'warning' ];
                }
                foreach ( $data['passed'] ?? [] as $p ) {
                    $txt = is_array( $p ) ? ( $p['title'] ?? $p['text'] ?? '' ) : (string) $p;
                    $all_passed[] = [ 'section' => $sec['title'], 'icon' => $sec['icon'], 'text' => $txt ];
                }
            }
        }
    }

    private static function render_html( array $data, bool $is_print, string $module ): void {
        extract( $data );
        $all_problems = array_merge( $all_issues, $all_warnings );
        ?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $lang ?: 'es' ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( sprintf( __( 'Reporte SEO — %s', 'baloa-structure-auditor-seo' ), $domain ) ); ?></title>
<?php
wp_register_style( 'baloa-pdf-report', BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/pdf-report.css', [], BALOA_STRUCTURE_AUDITOR_SEO_VERSION );
wp_print_styles( 'baloa-pdf-report' );
?>
</head>
<body class="agency-theme">
<div class="report-controls-bar no-print">
  <div class="controls-inner">
    <div><strong><?php echo esc_html( $domain ); ?></strong></div>
    <button onclick="window.print()" class="btn-print-primary"><?php esc_html_e( 'Imprimir / PDF', 'baloa-structure-auditor-seo' ); ?></button>
  </div>
</div>
<div class="report-container">
  <section class="pdf-page">
    <div class="page-body">
      <div class="agency-header">
        <div class="agency-brand">
          <h1 class="report-main-title"><?php echo esc_html( sprintf( __( 'Informe de Auditoría SEO: %s', 'baloa-structure-auditor-seo' ), $domain ) ); ?></h1>
          <p class="target-url-text"><?php echo esc_html( $url ); ?></p>
        </div>
      </div>
      <div class="executive-overview-grid">
        <div class="score-donut-card">
          <div class="donut-content">
            <span class="donut-number"><?php echo esc_html( (string) $global ); ?>%</span>
          </div>
        </div>
      </div>

      <h2 class="section-headline" style="margin-top:24px;">
        <span class="headline-bar bg-red"></span>
        <?php esc_html_e( 'Problemas Detectados y Clasificación de Impacto', 'baloa-structure-auditor-seo' ); ?>
      </h2>

      <?php if ( empty( $all_problems ) ) : ?>
        <p style="color:var(--green); font-weight:700;"><?php esc_html_e( '✓ No se detectaron problemas críticos ni advertencias.', 'baloa-structure-auditor-seo' ); ?></p>
      <?php else : ?>
        <div class="agency-problem-stack">
          <?php foreach ( $all_problems as $prob ) : 
            $meta = $prob['meta'] ?? self::classify_impact( $prob['id'] ?? '', '' );
            $sev_class = $prob['severity'] === 'critical' ? 'crit' : 'warn';
            $sev_label = $prob['severity'] === 'critical' ? __( '🔴 CRÍTICO', 'baloa-structure-auditor-seo' ) : __( '🟠 ADVERTENCIA', 'baloa-structure-auditor-seo' );
          ?>
          <div class="agency-problem-card <?php echo esc_attr( $sev_class ); ?>">
            <div class="problem-card-header">
              <div class="problem-card-badges">
                <span class="badge-status <?php echo esc_attr( $prob['severity'] === 'critical' ? 'critical' : 'warning' ); ?>"><?php echo esc_html( $sev_label ); ?></span>
                <span class="badge-status section-pill"><?php echo esc_html( $prob['icon'] . ' ' . $prob['section'] ); ?></span>
                <span class="badge-status <?php echo esc_attr( $meta['class'] ); ?>"><?php echo esc_html( $meta['icon'] . ' ' . $meta['label'] ); ?></span>
              </div>
            </div>
            <h3 class="problem-card-title"><?php echo esc_html( $prob['text'] ); ?></h3>
            <div class="impact-explanation-box <?php echo esc_attr( $meta['bg'] ); ?>">
              <div class="impact-box-title <?php echo esc_attr( $meta['dim'] ); ?>">
                <span>💡</span> <strong><?php echo esc_html( sprintf( __( 'Impacto en %s', 'baloa-structure-auditor-seo' ), strtoupper( $meta['dim'] ) ) ); ?></strong>
              </div>
              <p class="impact-box-text"><?php echo esc_html( $meta['why'] ); ?></p>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
</body>
</html>
        <?php
    }
}
