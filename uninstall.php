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
delete_option( 'baloa_structure_auditor_seo_llms_txt_content' );
delete_option( 'baloa_structure_auditor_seo_llms_full_txt_content' );
delete_option( 'baloa_structure_auditor_seo_license_key' );
delete_option( 'baloa_structure_auditor_seo_ai_crawler_options' );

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

// ── Delete post meta ────────────────────────────────────────────────────────
global $wpdb;
$baloa_structure_auditor_seo_meta_keys = [
    '_baloa_meta_desc',
    '_baloa_schema',
    '_baloa_meta_title',
    '_baloa_canonical',
    '_baloa_robots',
    '_baloa_og_title',
    '_baloa_og_desc',
    '_baloa_og_img',
    '_baloa_tw_card',
    '_baloa_tw_title',
    '_baloa_tw_desc',
    '_baloa_tw_img',
    '_baloa_cwv_preload',
    '_baloa_aeo_tldr',
    '_baloa_autofill_alt',
    '_baloa_history',
    '_baloa_schedule',
    '_baloa_keyword',
    '_baloa_json_ld_schema'
];

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)",
        $baloa_structure_auditor_seo_meta_keys[0],
        $baloa_structure_auditor_seo_meta_keys[1],
        $baloa_structure_auditor_seo_meta_keys[2],
        $baloa_structure_auditor_seo_meta_keys[3],
        $baloa_structure_auditor_seo_meta_keys[4],
        $baloa_structure_auditor_seo_meta_keys[5],
        $baloa_structure_auditor_seo_meta_keys[6],
        $baloa_structure_auditor_seo_meta_keys[7],
        $baloa_structure_auditor_seo_meta_keys[8],
        $baloa_structure_auditor_seo_meta_keys[9],
        $baloa_structure_auditor_seo_meta_keys[10],
        $baloa_structure_auditor_seo_meta_keys[11],
        $baloa_structure_auditor_seo_meta_keys[12],
        $baloa_structure_auditor_seo_meta_keys[13],
        $baloa_structure_auditor_seo_meta_keys[14],
        $baloa_structure_auditor_seo_meta_keys[15],
        $baloa_structure_auditor_seo_meta_keys[16],
        $baloa_structure_auditor_seo_meta_keys[17],
        $baloa_structure_auditor_seo_meta_keys[18]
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
