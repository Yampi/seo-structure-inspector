<?php
/**
 * Template: Admin Page - Dark Theme Dashboard
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$bsa_theme = \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'ui_theme', 'dark' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$bsa_is_premium = \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$bsa_options = (array) get_option( \BaloaStructureAuditorSEO\Admin\Settings::OPTION_NAME, [] );
?>
<div class="seoi-dashboard-root" data-theme="<?php echo esc_attr( $bsa_theme ); ?>" x-data="baloaDashboard">
<?php
\BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/sidebar', [
    'current_page'   => 'dashboard',
    'is_spa'         => true,
    'bsa_is_premium' => $bsa_is_premium,
] );
?>

<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div class="url-input-wrap">
        <input id="baloa-url-input" class="url-input" type="url" value="" placeholder="<?php echo esc_attr__( 'https://tudominio.com/slug/', 'baloa-structure-auditor-seo' ); ?>" aria-label="<?php echo esc_attr__( 'URL a analizar', 'baloa-structure-auditor-seo' ); ?>" />
      </div>
      <button id="baloa-analyze-btn-dash" class="btn btn-primary" type="button" @click="triggerAnalysis"><?php echo esc_html__( 'Analizar', 'baloa-structure-auditor-seo' ); ?></button>
    </div>

    <div class="topbar-right">
      <span id="baloa-last-analyzed" class="topbar-meta"></span>
      
      <?php if ( $bsa_is_premium ) : ?>
      <!-- Premium Export Dropdown -->
      <div class="baloa-export-dropdown-container" @click.away="exportOpen = false">
        <button type="button" class="btn btn-secondary baloa-export-btn" id="baloa-export-btn" disabled @click="exportOpen = !exportOpen" :aria-expanded="exportOpen ? 'true' : 'false'">
          <span><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'download', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html__( 'Exportar', 'baloa-structure-auditor-seo' ); ?></span>
          <span class="dropdown-caret"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-down', [ 'size' => 12 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        </button>
        <div class="baloa-dropdown-menu baloa-dropdown-menu-styled" id="baloa-export-menu" x-show="exportOpen" style="display: none; max-height: 420px; overflow-y: auto;" role="menu">
          <div class="baloa-dropdown-header" style="padding: 6px 12px; font-size: 10px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid var(--border);">
            <?php echo esc_html__( 'Informe de Auditoría', 'baloa-structure-auditor-seo' ); ?>
          </div>
          <div class="baloa-dropdown-item" @click="triggerExport('audit', 'all')" role="menuitem">
            <span class="item-icon" style="color: #4f46e5;"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'sparkles', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <div class="item-desc">
              <strong><?php echo esc_html__( 'Informe de Auditoría', 'baloa-structure-auditor-seo' ); ?></strong>
              <span><?php echo esc_html__( 'Vista web con pestañas Ejecutiva y Técnica, checklist y PDF', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
          </div>

          <div class="baloa-dropdown-header" style="padding: 6px 12px; font-size: 10px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); margin-top: 4px;">
            <?php echo esc_html__( 'Informes por Módulos Individuales', 'baloa-structure-auditor-seo' ); ?>
          </div>
          
          <?php if ( ! empty( $bsa_core_modules ) ) : ?>
            <?php foreach ( $bsa_core_modules as $m_key => $m_info ) : ?>
            <div class="baloa-dropdown-item" @click="triggerExport('print', '<?php echo esc_attr( $m_key ); ?>')" role="menuitem" style="padding: 7px 12px;">
              <span class="item-icon"><?php echo \BaloaStructureAuditorSEO\UI\Icon::render( $m_info['icon'] ?? 'file-text', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
              <div class="item-desc">
                <strong style="font-size: 12px;"><?php echo esc_html( $m_info['label'] ?? $m_info['name'] ); ?></strong>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      
      <?php do_action( 'baloa_structure_auditor_seo_topbar_actions' ); ?>
    </div>
  </header>

  <!-- Banner de Advertencia de Lote -->
  <div id="baloa-batch-warning-banner" class="baloa-warning-banner" style="display:none; margin: 10px 40px 0 40px;">
    <span class="warning-icon">⏳</span>
    <span class="warning-text"><?php echo esc_html__( 'El escaneo masivo de sitio o recursos descubrirá y procesará múltiples páginas en lote. Esta acción requerirá un poco más de tiempo.', 'baloa-structure-auditor-seo' ); ?></span>
  </div>

  <?php
  // Aviso previo: sin clave propia, Core Web Vitals depende de la cuota anónima compartida de Google.
  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
  $bsa_has_psi_key = '' !== trim( (string) \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'pagespeed_api_key', '' ) );
  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
  $bsa_cwv_enabled = (bool) \BaloaStructureAuditorSEO\Admin\Settings::get_option( 'enable_cwv', true );
  if ( ! $bsa_has_psi_key && $bsa_cwv_enabled ) :
  ?>
  <div id="baloa-psi-key-notice" class="baloa-psi-key-notice" role="note">
    <strong><?php echo esc_html__( 'Core Web Vitals sin clave de PageSpeed:', 'baloa-structure-auditor-seo' ); ?></strong>
    <?php echo esc_html__( 'se usará la cuota gratuita compartida de Google, que suele agotarse y deja el módulo sin datos.', 'baloa-structure-auditor-seo' ); ?>
    <?php if ( \BaloaStructureAuditorSEO\Core\Capabilities::user_can_manage_settings() ) : ?>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-settings' ) ); ?>"><?php echo esc_html__( 'Añadir clave en Ajustes', 'baloa-structure-auditor-seo' ); ?></a>
    <?php endif; ?>
    <br /><span class="baloa-psi-key-notice__hint"><?php echo esc_html__( 'Es gratis: en Google Cloud Console crea un proyecto, activa «PageSpeed Insights API» y genera una clave en Credenciales.', 'baloa-structure-auditor-seo' ); ?></span>
  </div>
  <?php endif; ?>

  <div class="content">
    <!-- ═══════════════════════════════════════════════════
         VISTA 1: RESUMEN (VISUAL & PROGRESS)
         ═══════════════════════════════════════════════════ -->
    <div id="view-resumen" class="baloa-view" x-show="state.activeModule === 'resumen'">
      
      <!-- OVERVIEW TOP SECTION (GRID 2 COLUMNAS) -->
      <div class="baloa-overview-top-grid">
        
        <!-- HERO PRINCIPAL DE ESTADO (COLUMNA IZQUIERDA) -->
        <div class="baloa-hero-card">
          <!-- Mobile Header & Title (Visible en breakpoint mobile <768px) -->
          <div class="baloa-hero-mobile-header" aria-hidden="true">
            <h1 class="baloa-hero-mobile-title"><?php echo esc_html__( 'Resumen de Auditoría', 'baloa-structure-auditor-seo' ); ?></h1>
            <p class="baloa-hero-mobile-sub"><?php echo esc_html__( 'Visión general de la preparación y citabilidad en IA de tu sitio', 'baloa-structure-auditor-seo' ); ?></p>
          </div>

          <!-- Wave canvas para mobile -->
          <div class="baloa-hero-wave-wrap" id="baloa-hero-wave-wrap" aria-hidden="true">
            <canvas id="baloa-hero-wave-canvas" class="baloa-hero-wave-canvas" width="320" height="70"></canvas>
          </div>

          <!-- Subcolumna 1: Widget Hexagonal Conciso -->
          <div class="baloa-hero-hex-col">
            <div class="baloa-hero-hex-wrapper">
              <svg class="baloa-hero-hex-svg" viewBox="0 0 160 160" aria-hidden="true">
                <path class="baloa-hero-hex-track" d="M 87.5 12.3 L 135.4 39.9 Q 142.4 44 142.4 52 L 142.4 108 Q 142.4 116 135.4 120.1 L 87.5 147.7 Q 80 152 72.5 147.7 L 24.6 120.1 Q 17.6 116 17.6 108 L 17.6 52 Q 17.6 44 24.6 39.9 L 72.5 12.3 Q 80 8 87.5 12.3 Z" />
                <path class="baloa-hero-hex-inset" d="M 86.5 20.8 L 128.5 45 Q 134.6 48.5 134.6 55.5 L 134.6 104.5 Q 134.6 111.5 128.5 115 L 86.5 139.2 Q 80 143 73.5 139.2 L 31.5 115 Q 25.4 111.5 25.4 104.5 L 25.4 55.5 Q 25.4 48.5 31.5 45 L 73.5 20.8 Q 80 17 86.5 20.8 Z" />
                <path class="baloa-hero-hex-bar" id="baloa-global-donut" d="M 87.5 12.3 L 135.4 39.9 Q 142.4 44 142.4 52 L 142.4 108 Q 142.4 116 135.4 120.1 L 87.5 147.7 Q 80 152 72.5 147.7 L 24.6 120.1 Q 17.6 116 17.6 108 L 17.6 52 Q 17.6 44 24.6 39.9 L 72.5 12.3 Q 80 8 87.5 12.3 Z" />
              </svg>
              <div class="baloa-hero-hex-inner">
                <div class="baloa-hero-hex-score-row">
                  <span class="baloa-hero-hex-score-num" id="baloa-global-score">—</span>
                  <span class="baloa-hero-hex-score-max">/100</span>
                </div>
                <span class="baloa-hero-hex-badge tier-good" id="baloa-global-status"><?php echo esc_html__( 'Sin datos', 'baloa-structure-auditor-seo' ); ?></span>
              </div>
            </div>
          </div>

          <div class="baloa-hero-col-divider" aria-hidden="true"></div>

          <!-- Subcolumna 2: Estado general y AI Readiness -->
          <div class="baloa-hero-state-col">
            <h2 class="baloa-hero-col-title"><?php echo esc_html__( 'Preparación para IA (AI Readiness)', 'baloa-structure-auditor-seo' ); ?></h2>
            <p class="baloa-hero-subtext" id="baloa-hero-subtext">
              <?php echo esc_html__( 'Analiza una URL para diagnosticar la salud de tu arquitectura técnica, citabilidad en IA y experiencia de usuario.', 'baloa-structure-auditor-seo' ); ?>
            </p>
            <div class="baloa-hero-actions">
              <button type="button" class="baloa-btn-hero" @click.prevent="handleHeroCta()">
                <span x-text="heroCtaLabel()"><?php echo esc_html__( 'Ver problemas', 'baloa-structure-auditor-seo' ); ?></span>
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'arrow-right', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              </button>
            </div>
          </div>

          <!-- Subcolumna 3: Mascota Búho 3D Tech Avatar en Pod (Transparente) -->
          <div class="baloa-hero-mascot-col" aria-hidden="true">
            <div class="baloa-hero-mascot-wrap">
              <img src="<?php echo esc_url( BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/animation/buho/owl-3d-pod-transparent.png' ); ?>"
                   alt="<?php echo esc_attr__( 'Búho SEO Auditor', 'baloa-structure-auditor-seo' ); ?>"
                   class="baloa-hero-mascot-img" />
            </div>
          </div>
        </div>

        <!-- TARJETAS DE IMPACTO APILADAS VERTICALMENTE (COLUMNA DERECHA / MOBILE BOTTOM) -->
        <div class="baloa-metrics-column">
          <!-- Tarjeta 1: Problemas Críticos -->
          <div class="baloa-metric-card crit" @click.prevent="showFilteredProblems('critical')">
            <div class="baloa-metric-card-left">
              <span class="baloa-metric-card-title"><?php echo esc_html__( 'Problemas críticos', 'baloa-structure-auditor-seo' ); ?></span>
              <div class="baloa-metric-card-number">
                <span id="baloa-count-crit">0</span>
              </div>
              <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Requieren atención inmediata', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
            <div class="baloa-metric-card-icon">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-circle', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="baloa-metric-card-arrow" aria-hidden="true">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
          </div>

          <!-- Tarjeta 2: Mejoras recomendadas -->
          <div class="baloa-metric-card warn" @click.prevent="showFilteredProblems('warning')">
            <div class="baloa-metric-card-left">
              <span class="baloa-metric-card-title"><?php echo esc_html__( 'Advertencias', 'baloa-structure-auditor-seo' ); ?></span>
              <div class="baloa-metric-card-number">
                <span id="baloa-count-warn">0</span>
              </div>
              <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Recomendaciones importantes', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
            <div class="baloa-metric-card-icon">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-triangle', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="baloa-metric-card-arrow" aria-hidden="true">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
          </div>

          <!-- Tarjeta 3: Áreas auditadas (checks verificados) -->
          <div class="baloa-metric-card info" @click.prevent="setModule('problemas')">
            <div class="baloa-metric-card-left">
              <span class="baloa-metric-card-title"><?php echo esc_html__( 'Áreas auditadas', 'baloa-structure-auditor-seo' ); ?></span>
              <div class="baloa-metric-card-number">
                <span id="baloa-count-pass">0</span>
              </div>
              <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Verificadas en total', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
            <div class="baloa-metric-card-icon">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'clipboard-list', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="baloa-metric-card-arrow" aria-hidden="true">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
          </div>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════
           SECCIÓN TOP PRIORITIES (IMPROVE YOUR AI READINESS)
           ═══════════════════════════════════════════════════ -->
      <div class="baloa-top-priorities-section" id="baloa-top-priorities-section" style="display:none;">
        <div class="baloa-top-priorities-header">
          <div class="baloa-top-priorities-header-left">
            <div class="baloa-top-priorities-badge">
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              <span><?php echo esc_html__( 'Acciones Prioritarias', 'baloa-structure-auditor-seo' ); ?></span>
            </div>
            <h2 class="baloa-top-priorities-title"><?php echo esc_html__( 'Mejora tu AI Readiness', 'baloa-structure-auditor-seo' ); ?></h2>
            <p class="baloa-top-priorities-sub"><?php echo esc_html__( 'Las soluciones de mayor impacto para optimizar la estructura, comprensión semántica y citabilidad de tu sitio por sistemas de IA.', 'baloa-structure-auditor-seo' ); ?></p>
          </div>
          <div class="baloa-top-priorities-header-right">
            <button type="button" class="baloa-btn-see-all-problems" @click.prevent="setModule('problemas')">
              <span><?php echo esc_html__( 'Ver todos los problemas', 'baloa-structure-auditor-seo' ); ?></span>
              <span class="count-pill" x-text="(state.globalProblems || []).length">0</span>
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'arrow-right', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>
          </div>
        </div>

        <div class="baloa-top-priorities-list" id="baloa-top-priorities-list">
          <!-- Renderizado dinámico desde admin-dashboard.js -->
        </div>
      </div>

      <!-- GRID DE MÓDULOS PRINCIPALES -->
      <?php
      $bsa_core_modules = \BaloaStructureAuditorSEO\Admin\AdminPage::get_core_modules();
      ?>
      <div class="baloa-modules-section">
        <div class="baloa-modules-header">
          <div>
            <h2 class="baloa-modules-title"><?php echo esc_html__( 'Módulos principales', 'baloa-structure-auditor-seo' ); ?></h2>
            <p class="baloa-modules-desc"><?php echo esc_html__( 'Auditoría detallada por componentes técnicos', 'baloa-structure-auditor-seo' ); ?></p>
          </div>
        </div>

        <div class="baloa-modules-grid">
          <?php foreach ( $bsa_core_modules as $mod_key => $mod_info ) : ?>
          <div class="baloa-module-card" @click.prevent="openModuleAnalysis('<?php echo esc_attr( $mod_key ); ?>')">
            <div class="baloa-module-card-top">
              <div class="baloa-module-card-left">
                <div class="baloa-module-icon-wrap">
                  <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( $mod_info['icon'], [ 'size' => 18 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <div class="baloa-module-name-wrap">
                  <span class="baloa-module-card-name"><?php echo esc_html( $mod_info['label'] ?? $mod_info['name'] ); ?></span>
                  <span class="baloa-module-card-cat"><?php echo esc_html( $mod_info['description'] ?? '' ); ?></span>
                </div>
              </div>
              <div class="baloa-module-card-chevron">
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 16 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              </div>
            </div>
            <div class="baloa-module-card-bottom">
              <span class="baloa-module-score-badge" :class="badgeClass(moduleScore('<?php echo esc_attr( $mod_key ); ?>'))" x-show="!(state.deferredModules || []).includes('<?php echo esc_attr( $mod_key ); ?>')">
                <span x-text="moduleScoreText('<?php echo esc_attr( $mod_key ); ?>')">—</span>
                <span style="font-size:10px; opacity:0.7">/100</span>
              </span>
              <span class="baloa-card-deferred-pill" x-show="(state.deferredModules || []).includes('<?php echo esc_attr( $mod_key ); ?>')">
                <svg class="baloa-deferred-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                </svg>
                <span><?php echo esc_html__( 'En diferido...', 'baloa-structure-auditor-seo' ); ?></span>
              </span>
              <div class="baloa-module-bar-track">
                <div class="baloa-module-bar-fill" :style="'width: ' + (moduleScore('<?php echo esc_attr( $mod_key ); ?>') || 0) + '%; background: ' + scoreColor(moduleScore('<?php echo esc_attr( $mod_key ); ?>'))"></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div> <!-- /view-resumen -->

    <!-- ═══════════════════════════════════════════════════
         VISTA 2: RESOLVER PROBLEMAS (REPLICA EXACTA REFERENCE DESIGN)
         ═══════════════════════════════════════════════════ -->
    <div id="view-problemas" class="baloa-view" x-show="state.activeModule === 'problemas'" style="display:none;">
      
      <!-- FILA SUPERIOR UNIFICADA: TÍTULO + STEPPER + REESCANEAR -->
      <div class="baloa-prob-topbar">
        <h1 class="baloa-prob-title-main"><?php echo esc_html__( 'Resolver problemas', 'baloa-structure-auditor-seo' ); ?></h1>
        
        <!-- WORKFLOW STEPPER (4 PASOS INTERACTIVOS) -->
        <div class="baloa-prob-stepper" id="baloa-prob-stepper" role="tablist" aria-label="<?php echo esc_attr__( 'Flujo de resolución', 'baloa-structure-auditor-seo' ); ?>">
          <div class="baloa-prob-step step-1 active" data-step="1" role="button" tabindex="0" title="<?php echo esc_attr__( 'Paso 1: Re-detectar problemas en la página', 'baloa-structure-auditor-seo' ); ?>">
            <span class="step-num">1</span>
            <span class="step-label"><?php echo esc_html__( 'Detectar', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="step-divider"></div>
          <div class="baloa-prob-step step-2" data-step="2" role="button" tabindex="0" title="<?php echo esc_attr__( 'Paso 2: Revisar diagnóstico y simulación', 'baloa-structure-auditor-seo' ); ?>">
            <span class="step-num">2</span>
            <span class="step-label"><?php echo esc_html__( 'Revisar', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="step-divider"></div>
          <div class="baloa-prob-step step-3" data-step="3" role="button" tabindex="0" title="<?php echo esc_attr__( 'Paso 3: Aplicar corrección técnica o AutoFix', 'baloa-structure-auditor-seo' ); ?>">
            <span class="step-num">3</span>
            <span class="step-label"><?php echo esc_html__( 'Solucionar', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="step-divider"></div>
          <div class="baloa-prob-step step-4" data-step="4" role="button" tabindex="0" title="<?php echo esc_attr__( 'Paso 4: Verificar corrección y reescanear', 'baloa-structure-auditor-seo' ); ?>">
            <span class="step-num">4</span>
            <span class="step-label"><?php echo esc_html__( 'Verificar', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
        </div>

        <button type="button" class="baloa-btn-reanalyze-outline" @click="triggerAnalysis">
          <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'rotate-ccw', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <span><?php echo esc_html__( 'Reescanear', 'baloa-structure-auditor-seo' ); ?></span>
        </button>
      </div>

      <!-- WORKSPACE MASTER-DETAIL (2 COLUMNAS ESPACIOSAS) -->
      <div class="baloa-prob-workspace-grid">
        <!-- COLUMNA IZQUIERDA: TARJETA "Problemas encontrados" CON FILTROS Y BÚSQUEDA -->
        <div class="baloa-prob-master-col">
          <div class="baloa-prob-master-header">
            <div class="baloa-prob-master-header-top">
              <h3 class="baloa-prob-master-title"><?php echo esc_html__( 'Problemas encontrados', 'baloa-structure-auditor-seo' ); ?></h3>
              <span id="baloa-prob-total-count" class="baloa-prob-count-pill">0</span>
            </div>
            <div class="baloa-prob-search-wrap">
              <input type="text" id="baloa-prob-quick-search" placeholder="<?php echo esc_attr__( 'Buscar problema...', 'baloa-structure-auditor-seo' ); ?>" class="baloa-prob-search-input" autocomplete="off" />
            </div>
            <div class="baloa-prob-filter-chips" id="baloa-prob-filter-chips">
              <button type="button" class="baloa-prob-chip is-active" data-filter="all"><?php echo esc_html__( 'Todos', 'baloa-structure-auditor-seo' ); ?> <span class="chip-count" id="chip-count-all">0</span></button>
              <button type="button" class="baloa-prob-chip" data-filter="critical"><?php echo esc_html__( 'Críticos', 'baloa-structure-auditor-seo' ); ?> <span class="chip-count" id="chip-count-critical">0</span></button>
              <button type="button" class="baloa-prob-chip" data-filter="warning"><?php echo esc_html__( 'Advertencias', 'baloa-structure-auditor-seo' ); ?> <span class="chip-count" id="chip-count-warning">0</span></button>
              <button type="button" class="baloa-prob-chip" data-filter="autofix"><?php echo esc_html__( '✨ AutoFix', 'baloa-structure-auditor-seo' ); ?> <span class="chip-count" id="chip-count-autofix">0</span></button>
            </div>
          </div>
          <div id="baloa-problems-list" class="baloa-prob-master-list">
            <div class="baloa-prob-empty-init">
              <div class="baloa-prob-empty-icon">
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'search', [ 'size' => 28 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              </div>
              <h3><?php echo esc_html__( 'Auditoría de Problemas', 'baloa-structure-auditor-seo' ); ?></h3>
              <p><?php echo esc_html__( 'Ingresa una URL en el panel superior y presiona analizar para auditar los problemas.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>
          </div>
          <div class="baloa-prob-master-footer">
            <button type="button" id="baloa-prob-toggle-ignored" class="baloa-prob-ignored-link">
              <span id="baloa-prob-ignored-text"><?php echo esc_html__( 'Ver problemas ignorados (0)', 'baloa-structure-auditor-seo' ); ?></span>
              <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chevron-right', [ 'size' => 14 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>
          </div>
        </div>

        <!-- COLUMNA DERECHA: TARJETA DE DETALLE, ACCIÓN Y PREVISUALIZACIÓN -->
        <div class="baloa-prob-detail-col">
          <div id="baloa-prob-detail-view" class="baloa-prob-detail-card">
            <div class="baloa-prob-detail-empty">
              <div class="baloa-prob-empty-icon">
                <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'check-circle-2', [ 'size' => 32 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
              </div>
              <h3><?php echo esc_html__( 'Selecciona un problema', 'baloa-structure-auditor-seo' ); ?></h3>
              <p><?php echo esc_html__( 'Haz clic en cualquier elemento de la lista izquierda para ver su diagnóstico detallado, métrica visual y aplicar la solución.', 'baloa-structure-auditor-seo' ); ?></p>
            </div>
          </div>
        </div>
      </div>
    </div> <!-- /view-problemas -->

    <!-- ═══════════════════════════════════════════════════
         VISTA 3: OPTIMIZAR
         ═══════════════════════════════════════════════════ -->
    <div id="view-optimizar" class="baloa-view" x-show="state.activeModule === 'optimizar'" style="display:none;">
      <div class="section-header" style="margin-bottom: 20px;">
        <h2 class="section-title" style="font-size: 20px; font-weight: 800; color: var(--text-primary); margin: 0 0 4px 0;">
          <?php echo esc_html__( 'Centro de Optimización', 'baloa-structure-auditor-seo' ); ?>
        </h2>
        <p style="color: var(--text-secondary); font-size: 13px; margin: 0;">
          <?php echo esc_html__( 'Herramientas de automatización, escaneo de páginas, recomendaciones y resolución guiada.', 'baloa-structure-auditor-seo' ); ?>
        </p>
      </div>

      <div class="baloa-optimizer-grid">
        <?php if ( $bsa_is_premium ) : ?>
        <div class="baloa-metric-card" @click.prevent="setModule('sitemap')" tabindex="0" role="button" aria-label="<?php echo esc_attr__( 'Explorador Sitemap y Escaneo Masivo', 'baloa-structure-auditor-seo' ); ?>">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Explorador Sitemap', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Escaneo Masivo', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Descubre y audita URLs del sitemap en lote', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--accent-bright);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'globe', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="baloa-metric-card" @click.prevent="setModule('recommendations')" tabindex="0" role="button" aria-label="<?php echo esc_attr__( 'Recomendaciones del Grupo de Expertos IA', 'baloa-structure-auditor-seo' ); ?>">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Recomendaciones IA', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Grupo de Expertos', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Auditoría semántica especializada por perfiles', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(139, 92, 246, 0.1); color: var(--accent-purple-bright);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'brain', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </div>

        <?php if ( $bsa_is_premium ) : ?>
        <a class="baloa-metric-card" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-reversion' ) ); ?>" style="text-decoration:none;">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Control de Cambios', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Historial & Reversión', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Audita y revierte modificaciones aplicadas con seguridad', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--green);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'rotate-ccw', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </a>
        <?php endif; ?>

        <?php if ( $bsa_is_premium && \BaloaStructureAuditorSEO\Core\Capabilities::user_can_manage_settings() ) : ?>
        <a class="baloa-metric-card" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-search-console' ) ); ?>" style="text-decoration:none;">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Search Console', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Datos de Google', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Rendimiento, indexación, URLs rotas y redirecciones 301', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(79, 142, 247, 0.1); color: var(--accent-blue);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chart-bar', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </a>
        <?php elseif ( ! $bsa_is_premium ) : ?>
        <div class="baloa-metric-card" style="cursor:default;">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Search Console · Pro', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Datos de Google', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Clics, impresiones, indexación y redirecciones 301 de URLs rotas, con tu propia cuenta de Google Cloud. Disponible en Pro.', 'baloa-structure-auditor-seo' ); ?></span>
            <a class="baloa-metric-card-sub" href="<?php echo esc_url( (string) apply_filters( 'baloa_pro_buy_url', 'https://tecnicoelho.com/tienda/' ) ); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--accent-blue);"><?php echo esc_html__( 'Ver la versión Pro', 'baloa-structure-auditor-seo' ); ?></a>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(79, 142, 247, 0.1); color: var(--accent-blue);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'chart-bar', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </div>
        <?php endif; ?>

        <a class="baloa-metric-card" href="<?php echo esc_url( admin_url( 'admin.php?page=baloa-glossary' ) ); ?>" style="text-decoration:none;">
          <div class="baloa-metric-card-left">
            <span class="baloa-metric-card-title"><?php echo esc_html__( 'Glosario Técnico', 'baloa-structure-auditor-seo' ); ?></span>
            <div class="baloa-metric-card-number" style="font-size:18px;">
              <?php echo esc_html__( 'Base de Conocimiento', 'baloa-structure-auditor-seo' ); ?>
            </div>
            <span class="baloa-metric-card-sub"><?php echo esc_html__( 'Definiciones, directrices y estándares SEO & AEO', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div class="baloa-metric-card-icon" style="background: rgba(6, 182, 212, 0.1); color: var(--cyan);">
            <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'book-open', [ 'size' => 24 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </a>
      </div>
    </div> <!-- /view-optimizar -->

    <!-- VISTA: MÓDULO SEO ESTRUCTURAL (Variación 3: Ruta de Lectura IA + Selector Dinámico) -->
    <div id="view-seostructure" class="baloa-view" x-show="state.activeModule === 'html'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Estructura HTML', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $seostructure_view = dirname( __DIR__ ) . '/src/Modules/SEOStructure/templates/view.php';
      if ( file_exists( $seostructure_view ) ) {
          include $seostructure_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO AEO & CONTENIDO PRO (Curador de Fuentes & IA Readiness) -->
    <div id="view-aeo" class="baloa-view" x-show="state.activeModule === 'aeo'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Citabilidad & AEO', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $aeo_view = dirname( __DIR__ ) . '/src/Modules/AEO/templates/view.php';
      if ( file_exists( $aeo_view ) ) {
          include $aeo_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO META TAGS & SOCIAL -->
    <div id="view-metatags" class="baloa-view" x-show="state.activeModule === 'metatags'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Meta Tags & Social', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $metatags_view = dirname( __DIR__ ) . '/src/Modules/MetaTags/templates/view.php';
      if ( file_exists( $metatags_view ) ) {
          include $metatags_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO SCHEMA & ENTIDADES -->
    <div id="view-schema" class="baloa-view" x-show="state.activeModule === 'schema'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Schema & Entidades', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $schema_view = dirname( __DIR__ ) . '/src/Modules/Schema/templates/view.php';
      if ( file_exists( $schema_view ) ) {
          include $schema_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO READABILITY & FLUIDEZ TEXTUAL -->
    <div id="view-readability" class="baloa-view" x-show="state.activeModule === 'readability'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Legibilidad & UX', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $readability_view = dirname( __DIR__ ) . '/src/Modules/Readability/templates/view.php';
      if ( file_exists( $readability_view ) ) {
          include $readability_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO LINKS & ARQUITECTURA DE ENLACES -->
    <div id="view-links" class="baloa-view" x-show="state.activeModule === 'links'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Enlaces', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $links_view = dirname( __DIR__ ) . '/src/Modules/Links/templates/view.php';
      if ( file_exists( $links_view ) ) {
          include $links_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO IMAGES & MEDIA -->
    <div id="view-images" class="baloa-view" x-show="state.activeModule === 'images'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Imágenes', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $images_view = dirname( __DIR__ ) . '/src/Modules/Image/templates/view.php';
      if ( file_exists( $images_view ) ) {
          include $images_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO RENDIMIENTO & CORE WEB VITALS -->
    <div id="view-cwv" class="baloa-view" x-show="state.activeModule === 'cwv'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Rendimiento & CWV', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $cwv_view = dirname( __DIR__ ) . '/src/Modules/Performance/templates/view.php';
      if ( file_exists( $cwv_view ) ) {
          include $cwv_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO VISIBILIDAD IA & GEO -->
    <div id="view-llms" class="baloa-view" x-show="state.activeModule === 'llms'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Visibilidad IA & Protocolos', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $llms_view = dirname( __DIR__ ) . '/src/Modules/LLMs/templates/view.php';
      if ( file_exists( $llms_view ) ) {
          include $llms_view;
      }
      ?>
    </div>

    <!-- VISTA: MÓDULO SEÑALES E-E-A-T -->
    <div id="view-eeat" class="baloa-view" x-show="state.activeModule === 'eeat'" style="display:none;">
      <div class="baloa-module-top-nav">
        <button type="button" class="baloa-btn-back-arrow" @click.prevent="setModule('resumen')">
          ← <?php echo esc_html__( 'Volver al Resumen', 'baloa-structure-auditor-seo' ); ?>
        </button>
        <span class="baloa-nav-sep">/</span>
        <span class="baloa-nav-current"><?php echo esc_html__( 'Confianza & E-E-A-T', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
      <?php
      $eeat_view = dirname( __DIR__ ) . '/src/Modules/EEAT/templates/view.php';
      if ( file_exists( $eeat_view ) ) {
          include $eeat_view;
      }
      ?>
    </div>


    <?php if ( $bsa_is_premium ) : ?>
    <!-- VISTA: EXPLORADOR DE SITIO / SITEMAP -->
    <div id="view-sitemap" class="baloa-view" x-show="state.activeModule === 'sitemap'" style="display:none; position:relative;">
      <div class="sitemap-explorer-header" style="margin-bottom: 20px;">
        <h2 class="sitemap-explorer-title" style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin-bottom: 6px;">🗺️ <?php echo esc_html__( 'Explorador de Sitio & Sitemap', 'baloa-structure-auditor-seo' ); ?></h2>
        <p class="sitemap-explorer-desc" style="color: var(--text-secondary); font-size: 13px; line-height: 1.5;"><?php echo esc_html__( 'Descubre todas las páginas de tu sitio escaneando el sitemap.xml. Analiza las URLs en lote para obtener un diagnóstico general o selecciona una para optimizarla a fondo.', 'baloa-structure-auditor-seo' ); ?></p>
      </div>

      <!-- Tarjeta de Escaneo -->
      <div class="sitemap-scanner-card" style="background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow-sm); margin-bottom: 20px;">
        <div class="sitemap-scanner-inputs" style="display: flex; gap: 12px; align-items: flex-end;">
          <div class="sitemap-input-wrap" style="flex: 1; display: flex; flex-direction: column; gap: 6px;">
            <label for="baloa-sitemap-url-input" class="sitemap-input-label" style="font-size: 12px; font-weight: 700; color: var(--text-secondary);"><?php echo esc_html__( 'URL del Sitemap o del Sitio', 'baloa-structure-auditor-seo' ); ?></label>
            <input type="url" id="baloa-sitemap-url-input" class="url-input" placeholder="<?php echo esc_attr__( 'https://tudominio.com/wp-sitemap.xml', 'baloa-structure-auditor-seo' ); ?>" />
          </div>
          <button type="button" id="baloa-sitemap-discover-btn" class="btn btn-primary" style="height: 38px;">🔍 <?php echo esc_html__( 'Descubrir Páginas', 'baloa-structure-auditor-seo' ); ?></button>
        </div>
        <div id="baloa-sitemap-scan-status" class="sitemap-scan-status-msg" style="display:none; margin-top:12px; font-size:13px; font-weight:600; color:var(--text-secondary);"></div>
      </div>

      <!-- Panel de Control y Progreso Lote (Oculto inicialmente) -->
      <div id="baloa-sitemap-controls-panel" class="sitemap-controls-panel" style="display:none; background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow-sm); margin-bottom: 20px;">
        <div class="sitemap-summary-info" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
          <span id="baloa-sitemap-summary-text" style="font-size: 14px; color: var(--text-primary);"><?php echo esc_html__( 'Se encontraron', 'baloa-structure-auditor-seo' ); ?> <strong id="baloa-sitemap-count-badge" style="font-size: 16px; color: var(--accent-blue);">0</strong> <?php echo esc_html__( 'páginas en el sitemap.', 'baloa-structure-auditor-seo' ); ?></span>
          <div class="sitemap-batch-actions" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <div class="sitemap-keyword-batch-wrap" style="display:flex; align-items:center; gap:8px;">
              <input type="text" id="baloa-sitemap-batch-keyword" class="url-input" style="width:180px; padding:8px 12px; font-size:12px;" placeholder="<?php echo esc_attr__( 'Palabra clave opcional', 'baloa-structure-auditor-seo' ); ?>" />
            </div>
            <button type="button" id="baloa-sitemap-batch-btn" class="btn btn-primary" style="background:var(--green)">⚡ <?php echo esc_html__( 'Iniciar Análisis Masivo', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" id="baloa-sitemap-clear-btn" class="btn btn-secondary"><?php echo esc_html__( 'Limpiar lista', 'baloa-structure-auditor-seo' ); ?></button>
            <button type="button" id="baloa-sitemap-export-btn" class="btn btn-secondary" style="display: none; background: rgba(16, 185, 129, 0.1); color: var(--green); border-color: rgba(16, 185, 129, 0.2);">⬆ <?php echo esc_html__( 'Exportar Lote (CSV)', 'baloa-structure-auditor-seo' ); ?></button>
          </div>
        </div>

        <!-- Barra de Progreso Lote -->
        <div id="baloa-sitemap-progress-wrap" class="sitemap-progress-wrap" style="display:none; margin-top: 16px; border-top: 1px solid var(--border); padding-top: 16px;">
          <div class="sitemap-progress-header" style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; color: var(--text-secondary); margin-bottom: 6px;">
            <span><?php echo esc_html__( 'Procesando páginas:', 'baloa-structure-auditor-seo' ); ?> <strong id="baloa-sitemap-progress-count" style="color: var(--text-primary);">0/0</strong></span>
            <span id="baloa-sitemap-progress-percent" style="color: var(--accent-blue);">0%</span>
          </div>
          <div class="sitemap-progress-bar-bg" style="width: 100%; height: 8px; background: var(--bg-secondary); border-radius: 4px; overflow: hidden;">
            <div id="baloa-sitemap-progress-bar-fill" class="sitemap-progress-bar-fill" style="width:0%; height: 100%; background: linear-gradient(135deg, var(--green), var(--green-dim)); transition: width 0.3s ease; border-radius: 4px;"></div>
          </div>
        </div>
      </div>

      <!-- Tabla de Páginas Descubiertas -->
      <div id="baloa-sitemap-table-container" class="sitemap-table-container" style="display:none; margin-top:16px;">
        <div class="sitemap-table-wrap" style="background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); overflow-x: auto; -webkit-overflow-scrolling: touch; box-shadow: var(--shadow-sm);">
          <table class="sitemap-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
            <thead>
              <tr style="background: var(--bg-secondary); border-bottom: 1px solid var(--border); font-weight: 700; color: var(--text-primary);">
                <th style="width:45px; text-align:center; padding: 12px;"><input type="checkbox" id="baloa-sitemap-select-all" checked style="cursor:pointer;" /></th>
                <th style="padding: 12px; font-weight: 700;"><?php echo esc_html__( 'Página / URL', 'baloa-structure-auditor-seo' ); ?></th>
                <th style="width:160px; padding: 12px; font-weight: 700;"><?php echo esc_html__( 'Última Modificación', 'baloa-structure-auditor-seo' ); ?></th>
                <th style="width:110px; text-align:center; padding: 12px; font-weight: 700;"><?php echo esc_html__( 'Score SEO', 'baloa-structure-auditor-seo' ); ?></th>
                <th style="padding: 12px; font-weight: 700;"><?php echo esc_html__( 'Diagnóstico Rápido', 'baloa-structure-auditor-seo' ); ?></th>
                <th style="width:250px; text-align:right; padding: 12px; font-weight: 700;"><?php echo esc_html__( 'Acciones', 'baloa-structure-auditor-seo' ); ?></th>
              </tr>
            </thead>
            <tbody id="baloa-sitemap-table-body">
              <!-- Renderizado dinámico desde JS -->
            </tbody>
          </table>
        </div>
      </div>
    </div> <!-- /view-sitemap -->
    <?php endif; ?>

    <!-- VISTA: RECOMENDACIONES IA -->
    <div id="view-recommendations" class="baloa-view" x-show="state.activeModule === 'recommendations'" style="display:none; position:relative;">
      <div class="recommendations-header" style="margin-bottom: 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div>
          <h2 style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px 0; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <span>🧠</span> <?php echo esc_html__( 'Recomendaciones del Grupo de Expertos', 'baloa-structure-auditor-seo' ); ?>
            <span id="baloa-ai-dynamic-badge" class="baloa-badge-contextual" style="display:none; background:linear-gradient(135deg, #10b981, #059669); color:#fff; font-size:10px; padding:2px 8px; border-radius:12px; font-weight:700; margin-left:8px; vertical-align:middle; text-transform:uppercase;">
                ✦ <?php echo esc_html__( 'Contextual', 'baloa-structure-auditor-seo' ); ?>
            </span>
          </h2>
          <p style="color: var(--text-secondary); font-size: 13px; margin: 0; line-height: 1.5;">
            <?php echo esc_html__( 'Análisis semántico consolidado de nuestro equipo experto impulsado por IA para auditar accesibilidad, visibilidad e infraestructura.', 'baloa-structure-auditor-seo' ); ?>
          </p>
        </div>
        
        <!-- Motor de IA Selector Dinámico -->
        <?php if ( $bsa_is_premium ) : ?>
        <?php
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $openai_key  = ! empty( $bsa_options['openai_api_key'] );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $gemini_key  = ! empty( $bsa_options['gemini_api_key'] );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $claude_key  = ! empty( $bsa_options['claude_api_key'] );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $active_prov = $bsa_options['ai_provider'] ?? 'default';
        ?>
        <div class="ai-provider-selector-wrap" style="background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 6px 12px; display:flex; align-items:center; gap:8px;">
          <span style="font-size: 12px; font-weight:700; color:var(--text-secondary);"><?php echo esc_html__( 'Motor Activo:', 'baloa-structure-auditor-seo' ); ?></span>
                   <select name="baloa_structure_auditor_seo_options[ai_provider]" class="baloa-input" id="baloa-ai-provider-select">
                    <option value="default" <?php selected( $active_prov, 'default' ); ?>><?php echo esc_html__( 'Ninguno (Análisis Heurístico Local)', 'baloa-structure-auditor-seo' ); ?></option>
                    <option value="openai" <?php selected( $active_prov, 'openai' ); ?> <?php disabled( $openai_key, false ); ?>>🧠 OpenAI <?php if ( ! $openai_key ) : ?>(<?php echo esc_html__( 'API Key Requerida', 'baloa-structure-auditor-seo' ); ?>)<?php endif; ?></option>
                    <option value="claude" <?php selected( $active_prov, 'claude' ); ?> <?php disabled( $claude_key, false ); ?>>🧠 Anthropic Claude <?php if ( ! $claude_key ) : ?>(<?php echo esc_html__( 'API Key Requerida', 'baloa-structure-auditor-seo' ); ?>)<?php endif; ?></option>
                    <option value="gemini" <?php selected( $active_prov, 'gemini' ); ?> <?php disabled( $gemini_key, false ); ?>>♊ Google Gemini <?php if ( ! $gemini_key ) : ?>(<?php echo esc_html__( 'API Key Requerida', 'baloa-structure-auditor-seo' ); ?>)<?php endif; ?></option>
                </select>
                <div style="margin-top: 15px; padding: 12px; background: rgba(59, 130, 246, 0.05); border-left: 3px solid #3b82f6; border-radius: 4px;">
                    <p style="margin:0 0 8px; font-weight: 500; font-size: 13px;">🔒 <?php echo esc_html__( 'Privacidad Total y Modelo BYOK (Trae tu propia Key)', 'baloa-structure-auditor-seo' ); ?></p>
                    <p style="margin:0; font-size: 12px; color: var(--text-muted);">
                        <?php echo esc_html__( 'Baloa lee tu código, entiende la estructura y construye un contexto avanzado. Al usar tu propia API Key, la información viaja directamente al proveedor sin pasar por intermediarios.', 'baloa-structure-auditor-seo' ); ?><br><br>
                        <em><?php echo esc_html__( '¿No tienes tu clave? Aprende cómo obtenerlas en nuestra documentación oficial:', 'baloa-structure-auditor-seo' ); ?></em><br>
                        <a href="https://baloa.site/docs/seo/openai-key" target="_blank" rel="noopener"><?php echo esc_html__( 'Obtener clave OpenAI', 'baloa-structure-auditor-seo' ); ?></a> | 
                        <a href="https://baloa.site/docs/seo/claude-key" target="_blank" rel="noopener"><?php echo esc_html__( 'Obtener clave Claude', 'baloa-structure-auditor-seo' ); ?></a> | 
                        <a href="https://baloa.site/docs/seo/gemini-key" target="_blank" rel="noopener"><?php echo esc_html__( 'Obtener clave Gemini', 'baloa-structure-auditor-seo' ); ?></a>
                    </p>
                </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- KPI Summary Cards for IA -->
      <div class="dash-kpis" style="margin-bottom: 24px;">
        <div class="kpi-card" style="padding: 16px; min-height: auto;">
          <div class="kpi-title" style="margin-bottom:4px;"><?php echo esc_html__( 'Recomendaciones Generadas', 'baloa-structure-auditor-seo' ); ?></div>
          <div style="font-size: 24px; font-weight: 800; color: var(--accent-purple); display:flex; align-items:baseline; gap:4px;" id="baloa-ai-crit-container">
            <span id="baloa-ai-crit-count">—</span>
          </div>
          <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?php echo esc_html__( 'Sugerencias optimizadas por IA', 'baloa-structure-auditor-seo' ); ?></div>
        </div>
        <div class="kpi-card" style="padding: 16px; min-height: auto;">
          <div class="kpi-title" style="margin-bottom:4px;"><?php echo esc_html__( 'Perfiles de Auditoría', 'baloa-structure-auditor-seo' ); ?></div>
          <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);">
            3 <span style="font-size:13px; font-weight:500; color:var(--text-secondary);"><?php echo esc_html__( 'Especialidades', 'baloa-structure-auditor-seo' ); ?></span>
          </div>
          <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?php echo esc_html__( 'UI-UX | SEO & AEO | WP Architect', 'baloa-structure-auditor-seo' ); ?></div>
        </div>
        <div class="kpi-card" style="padding: 16px; min-height: auto;">
          <div class="kpi-title" style="margin-bottom:4px;"><?php echo esc_html__( 'Estado del Motor', 'baloa-structure-auditor-seo' ); ?></div>
          <div style="font-size: 18px; font-weight: 700; color: var(--green); display:flex; align-items:center; gap:6px; min-height:33px;" id="baloa-ai-engine-status">
            <span>✓</span> <span><?php echo esc_html( ! empty( $active_prov ) && 'default' !== $active_prov ? ucfirst( $active_prov ) : __( 'Heurístico Local', 'baloa-structure-auditor-seo' ) ); ?></span>
          </div>
          <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?php echo esc_html__( 'Auditoría privada en tu servidor', 'baloa-structure-auditor-seo' ); ?></div>
        </div>
      </div>

      <!-- Barra de Filtros por Perfil Experto -->
      <div class="baloa-problems-filter-bar" style="margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div class="filter-chips" style="display:flex; gap:8px;" id="baloa-ai-filter-chips">
          <button type="button" class="filter-chip active" data-role="all">
            👥 <?php echo esc_html__( 'Todos los Expertos', 'baloa-structure-auditor-seo' ); ?> (<span id="baloa-ai-count-all">0</span>)
          </button>
          <button type="button" class="filter-chip" data-role="ui_ux" style="border-left: 3px solid #3b82f6;">
            🎨 <?php echo esc_html__( 'Consultor UI-UX', 'baloa-structure-auditor-seo' ); ?> (<span id="baloa-ai-count-uiux">0</span>)
          </button>
          <button type="button" class="filter-chip" data-role="seo_geo_aeo" style="border-left: 3px solid #10b981;">
            📈 SEO-GEO-AEO (<span id="baloa-ai-count-seogeoaeo">0</span>)
          </button>
          <button type="button" class="filter-chip" data-role="wp_architect" style="border-left: 3px solid #8b5cf6;">
            ⚙️ <?php echo esc_html__( 'WP Architect', 'baloa-structure-auditor-seo' ); ?> (<span id="baloa-ai-count-wparch">0</span>)
          </button>
        </div>
        
        <div style="font-size: 11px; color: var(--text-muted); font-style:italic;">
          * <?php echo esc_html__( 'Haz clic en una tarjeta para ver la solución técnica paso a paso.', 'baloa-structure-auditor-seo' ); ?>
        </div>
      </div>

      <!-- Contenedor de la Lista de Recomendaciones de IA -->
      <div id="baloa-ai-rec-container">
        <div id="baloa-ai-rec-list" style="display:flex; flex-direction:column; gap:16px;">
          <!-- Se renderiza dinámicamente desde JS -->
          <div style="text-align:center; color:var(--text-muted); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">
            <span style="font-size:32px; display:block; margin-bottom:12px;">🔍</span>
            <?php echo esc_html__( 'Ingresa una URL en el panel superior y presiona analizar para que el grupo de expertos genere sugerencias detalladas.', 'baloa-structure-auditor-seo' ); ?>
          </div>
        </div>
      </div>
    </div> <!-- /view-recommendations -->

    <?php do_action( 'baloa_structure_auditor_seo_dashboard_views' ); ?>
  </div>
</div>

<!-- Barra de Navegación Inferior Móvil (Mobile Bottom Tab Bar) -->
<nav class="baloa-mobile-nav" aria-label="<?php echo esc_attr__( 'Navegación móvil', 'baloa-structure-auditor-seo' ); ?>">
  <div class="baloa-mobile-nav-inner">
    <button type="button" class="baloa-mobile-tab" :class="{ active: state.activeModule === 'resumen' }" @click.prevent="setModule('resumen')">
      <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'layout-dashboard', [ 'size' => 20 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span><?php echo esc_html__( 'Resumen', 'baloa-structure-auditor-seo' ); ?></span>
    </button>
    <button type="button" class="baloa-mobile-tab" :class="{ active: state.activeModule === 'problemas' }" @click.prevent="setModule('problemas')">
      <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'alert-triangle', [ 'size' => 20 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span><?php echo esc_html__( 'Problemas', 'baloa-structure-auditor-seo' ); ?></span>
      <span class="baloa-mobile-tab-badge" x-show="(state.globalProblems || []).filter(p => p.severity === 'critical' || p.severity === 'error').length > 0" x-text="(state.globalProblems || []).filter(p => p.severity === 'critical' || p.severity === 'error').length">0</span>
    </button>
    <button type="button" class="baloa-mobile-tab" :class="{ active: state.activeModule === 'optimizar' || state.activeModule === 'sitemap' || state.activeModule === 'recommendations' }" @click.prevent="setModule('optimizar')">
      <?php echo \BaloaStructureAuditorSEO\UI\Icon::render( 'zap', [ 'size' => 20 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <span><?php echo esc_html__( 'Centro de Optimización', 'baloa-structure-auditor-seo' ); ?></span>
    </button>
  </div>
</nav>

<!-- Modal de Escaneo Modular Corporativo con Fondo Borroso -->
<div id="baloa-scan-modal" class="baloa-scan-modal-overlay" style="display:none;" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="baloa-scan-modal-card">
    <div class="baloa-scan-modal-header">
      <div class="baloa-scan-header-left">
        <div class="baloa-scan-icon-wrap" aria-hidden="true">
          <svg class="baloa-scan-header-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
          </svg>
        </div>
        <div class="baloa-scan-header-info">
          <h3 class="baloa-scan-modal-title"><?php echo esc_html__( 'Auditoría de Arquitectura & IA', 'baloa-structure-auditor-seo' ); ?></h3>
          <span class="baloa-scan-modal-url" id="baloa-scan-modal-url-display"></span>
        </div>
      </div>
      <div class="baloa-scan-header-right">
        <div class="baloa-scan-percent-badge" id="baloa-scan-percent-val">0%</div>
      </div>
    </div>

    <div class="baloa-scan-progress-box">
      <div class="baloa-scan-progress-meta">
        <span class="baloa-scan-progress-label"><?php echo esc_html__( 'Progreso de evaluación', 'baloa-structure-auditor-seo' ); ?></span>
        <span class="baloa-scan-progress-count">
          <span id="baloa-scan-counter-val">0</span> / <span id="baloa-scan-counter-total">10</span> <?php echo esc_html__( 'módulos', 'baloa-structure-auditor-seo' ); ?>
        </span>
      </div>
      <div class="baloa-scan-progress-track">
        <div class="baloa-scan-progress-fill" id="baloa-scan-progress-fill" style="width: 0%;"></div>
      </div>
    </div>

    <div class="baloa-scan-modules-container">
      <div class="baloa-scan-modules-list" id="baloa-scan-modules-list">
        <!-- Renderizado dinámicamente -->
      </div>
    </div>

    <div class="baloa-scan-modal-footer">
      <div class="baloa-scan-modal-tip">
        <svg class="baloa-scan-tip-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        <span class="baloa-scan-tip-text"><?php echo esc_html__( 'Tolerancia a fallos: módulos con demora se procesan en diferido sin detener el escaneo.', 'baloa-structure-auditor-seo' ); ?></span>
      </div>
    </div>
  </div>
</div>

</div>


