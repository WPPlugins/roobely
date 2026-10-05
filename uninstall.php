<?php
/**
 * Uninstall handler for Roobely.
 *
 * Fired only when the plugin is deleted from the Plugins screen (not on
 * simple deactivation). Removes all options, post meta, and generated
 * files created by the plugin.
 */

// Guard against direct access - WordPress defines this constant when it
// calls this file during a genuine uninstall.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Delete plugin options (single-site and, where applicable, every site
 * in a multisite network).
 */
function roobely_uninstall_delete_options()
{
    $options = [
        'roobely_options',
        'roobely_global_options',
        'roobely_license_status',
        'roobely_legacy_qubely_detected',
    ];

    foreach ($options as $option) {
        delete_option($option);
    }

    if (is_multisite()) {
        $site_ids = get_sites(['fields' => 'ids']);
        foreach ($site_ids as $site_id) {
            switch_to_blog($site_id);
            foreach ($options as $option) {
                delete_option($option);
            }
            restore_current_blog();
        }
    }
}

/**
 * Delete post meta added by the plugin across all posts.
 */
function roobely_uninstall_delete_postmeta()
{
    global $wpdb;

    $meta_keys = [
        '_roobely_css',
        '_roobely_css_engine',
        '_roobely_interaction_json',
    ];

    foreach ($meta_keys as $meta_key) {
        // delete_post_meta_by_key() is the documented WP helper for a
        // bulk delete across all posts and is multisite/table-prefix safe.
        delete_post_meta_by_key($meta_key);
    }

    unset($wpdb);
}

/**
 * Remove the plugin's uploads directory (generated CSS/JSON files and the
 * .htaccess written to protect them).
 */
function roobely_uninstall_delete_uploads()
{
    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    global $wp_filesystem;

    $upload_dir  = wp_upload_dir();
    $roobely_dir = trailingslashit($upload_dir['basedir']) . 'roobely/';

    WP_Filesystem(false, $upload_dir['basedir'], true);

    if ($wp_filesystem && $wp_filesystem->is_dir($roobely_dir)) {
        $wp_filesystem->delete($roobely_dir, true);
    }
}

roobely_uninstall_delete_options();
roobely_uninstall_delete_postmeta();
roobely_uninstall_delete_uploads();
