<?php
/**
 * Partial: Baloa Logo
 * Renders the owl mascot + "Baloa" wordmark.
 * Replaces the duplicated inline SVG logo across templates.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$size  = $size ?? 36;
?>
<div class="logo">
    <div class="logo-icon" aria-hidden="true">
        <?php
        \BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/mascot', [
            'size'  => $size,
            'class' => 'logo-mascot',
        ] );
        ?>
    </div>
    <div class="logo-text">
        <span class="logo-word">Baloa</span>
    </div>
</div>
