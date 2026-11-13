<?php
/**
 * Partial: Owl Mascot
 * Usage: include this partial to render the static owl mascot image (idle pose).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$size  = $size ?? 48;
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$class = $class ?? '';
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$alt   = $alt ?? __( 'Baloa SEO Mascot', 'baloa-structure-auditor-seo' );
?>
<div class="baloa-mascot <?php echo esc_attr( $class ); ?>" style="width:<?php echo (int) $size; ?>px;height:<?php echo (int) $size; ?>px;flex-shrink:0;overflow:visible;display:inline-flex;align-items:center;justify-content:center;">
    <img src="<?php echo esc_url( BALOA_STRUCTURE_AUDITOR_SEO_URL . 'assets/animation/buho/owl-3d-pod-transparent.png' ); ?>"
         alt="<?php echo esc_attr( $alt ); ?>"
         style="width:100%;height:100%;object-fit:contain;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.15));" />
</div>
