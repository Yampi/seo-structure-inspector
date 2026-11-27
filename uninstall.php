<?php
/**
 * Uninstall routine for Baloa Structure Auditor for SEO.
 * This file is automatically called by WordPress when the plugin is deleted.
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// ── Delete plugin options ────────────────────────────────────────────────────────
delete_option( 'baloa_structure_auditor_seo_options' );
delete_option( 'baloa_structure_auditor_seo_url_overrides' );
delete_option( 'baloa_structure_auditor_seo_resolved_checks' );
delete_option( 'baloa_structure_auditor_seo_active_fix_index' );
delete_option( 'baloa_structure_auditor_seo_llms_txt_content' );
delete_option( 'baloa_structure_auditor_seo_llms_full_txt_content' );
delete_option( 'baloa_structure_auditor_seo_license_key' );
delete_option( 'baloa_structure_auditor_seo_ai_crawler_options' );
delete_option( 'baloa_structure_auditor_seo_telemetry_vitals' );
delete_option( 'baloa_enable_agent_link_headers' );
delete_option( 'baloa_agent_link_headers_enabled' );
delete_option( 'baloa_enable_markdown_negotiation' );
delete_option( 'baloa_markdown_negotiation_enabled' );
delete_option( 'baloa_content_signals_enabled' );
delete_option( 'baloa_content_signals_config' );
delete_option( 'baloa_agent_api_catalog_enabled' );
delete_option( 'baloa_agent_search_enabled' );
delete_option( 'baloa_autofix_allow_ai_crawlers' );
delete_option( 'baloa_autofix_virtual_robots' );
delete_option( 'baloa_autofix_robots_sitemap' );
delete_option( 'baloa_autofix_core_sitemap' );

// ── Delete PRO license options (if PRO was installed) ────────────────────────
delete_option( 'baloa_pro_license_key' );
delete_option( 'baloa_pro_license_token' );
delete_option( 'baloa_pro_license_expires_at' );
delete_option( 'baloa_pro_license_last_validated' );
delete_option( 'baloa_pro_license_status' );
delete_option( 'baloa_pro_license_site_url' );
delete_option( 'baloa_pro_license_max_activations' );
delete_option( 'baloa_pro_hmac_verified' );
delete_option( 'baloa_pro_license_server_url' );
delete_option( 'baloa_pro_license_fail_count' );

// ── Delete all _baloa_* post meta ───────────────────────────────────────────────
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
        $wpdb->esc_like( '_baloa_' ) . '%'
    )
);

// ── Delete transients ────────────────────────────────────────────────────────
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    "DELETE FROM {$wpdb->options}
     WHERE option_name LIKE '_transient_baloa_%'
     OR option_name LIKE '_transient_timeout_baloa_%'"
);

// ── Search Console module (PRO): options and own tables ─────────────────────────
// Transients use the "baloa_gsc_" prefix and are removed by the query above.
foreach ( [
    'baloa_gsc_credentials',
    'baloa_gsc_account',
    'baloa_gsc_property',
    'baloa_gsc_cache_gen',
    'baloa_gsc_inspections',
    'baloa_gsc_inspect_queue',
    'baloa_gsc_inspect_quota',
    'baloa_gsc_404_log_enabled',
    'baloa_gsc_schema_version',
    'baloa_gsc_redirect_map',
    'baloa_gsc_indexnow',
    'baloa_gsc_indexnow_last',
    'baloa_gsc_indexnow_queue',
] as $baloa_structure_auditor_seo_gsc_option ) {
    delete_option( $baloa_structure_auditor_seo_gsc_option );
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}baloa_seo_404_log, {$wpdb->prefix}baloa_seo_redirects" );

// ── Clear scheduled cron events ──────────────────────────────────────────────────
wp_clear_scheduled_hook( 'baloa_structure_auditor_seo_run_scheduled' );
wp_clear_scheduled_hook( 'baloa_gsc_daily_cleanup' );
wp_clear_scheduled_hook( 'baloa_gsc_indexnow_flush' );
