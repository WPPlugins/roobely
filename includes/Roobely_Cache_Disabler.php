<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Roobely_Cache_Disabler {

    public static function init() {
        add_filter('option_qubely_settings', [__CLASS__, 'strip_cache_settings']);

        // Only pay the per-render str_replace() cost on sites that actually
        // migrated from the old Qubely plugin. Detect that by the presence
        // of a leftover Qubely settings option or legacy `wp:qubely/` block
        // markup, rather than filtering the_content unconditionally,
        // forever, on every site.
        if (self::site_has_legacy_qubely_signature()) {
            add_filter('the_content', [__CLASS__, 'replace_qubely_paths']);
        }
    }

    /**
     * Detect whether this site was previously running the old Qubely
     * plugin, based on data it would actually have left behind: its
     * settings option, or legacy `wp:qubely/` block markup in content
     * (see ROOBELY::roobely_migrate_qubely_blocks_editor()).
     *
     * The result is cached in an option so we only run the content query
     * once per site, not on every single page load.
     */
    private static function site_has_legacy_qubely_signature() {
    $cached = get_option( 'roobely_legacy_qubely_detected' );

    if ( false !== $cached ) {
        return ( 'yes' === $cached );
    }

    $detected = false;

    if ( false !== get_option( 'qubely_settings' ) ) {
        $detected = true;
    } else {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time legacy detection. The result is cached in the roobely_legacy_qubely_detected option.
        $match = $wpdb->get_var(
            "SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE '%wp:qubely/%' LIMIT 1"
        );

        $detected = ! empty( $match );
    }

    update_option(
        'roobely_legacy_qubely_detected',
        $detected ? 'yes' : 'no',
        false
    );

    return $detected;
}

    public static function strip_cache_settings($settings) {
        unset($settings['enable_cache']);
        unset($settings['head_css']);
        unset($settings['head_css_cache']);
        return $settings;
    }

    public static function replace_qubely_paths($content) {
        return str_replace('/qubely/', '/roobely/', $content);
    }
}

Roobely_Cache_Disabler::init();