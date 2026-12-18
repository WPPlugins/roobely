<?php
/**
 * Plugin Name: Roobely – Advanced Blocks
 * Plugin URI: https://roobely.com/pricing/
 * Description: Roobely is a modern WordPress block plugin designed for performance, flexibility, and a clean editing experience. A lightweight collection of advanced blocks for the Block Editor.
 * Version: 1.0.22
 * Requires at least: 6.1
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: Tiger12
 * Author URI: https://roobely.com
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: roobely
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Declare align-wide support as a fallback only (not an override): plugins
// shouldn't dictate theme layout capabilities, so this only applies when the
// active theme hasn't already made its own decision about align-wide via
// after_setup_theme, preserving existing wide/full block alignment for sites
// that rely on it while still respecting themes that opt out.
add_action('after_setup_theme', function () {
    if (!current_theme_supports('align-wide')) {
        add_theme_support('align-wide');
    }
}, 20);

// Language Load - Removed manual call (WordPress handles automatically)
 // load_plugin_textdomain() removed to avoid warning

// Define Constants
define('ROOBELY_VERSION', '1.0.22');
define('ROOBELY_LICENSE', 'free');
define('ROOBELY_DIR_URL', plugin_dir_url(__FILE__));
define('ROOBELY_DIR_PATH', plugin_dir_path(__FILE__));

// Include Required Files
require_once ROOBELY_DIR_PATH . 'core/initial-setup.php';
require_once ROOBELY_DIR_PATH . 'core/Options.php';
require_once ROOBELY_DIR_PATH . 'core/RowAlign.php';
require_once ROOBELY_DIR_PATH . 'core/ContactFormWidths.php';
require_once ROOBELY_DIR_PATH . 'core/GoogleFonts.php';
require_once ROOBELY_DIR_PATH . 'core/GlobalTypography.php';
require_once ROOBELY_DIR_PATH . 'core/FormSettings.php';
require_once ROOBELY_DIR_PATH . 'core/InnerBlocksTemplate.php';
require_once ROOBELY_DIR_PATH . 'core/Template.php';
new ROOBELY_Options();

// if (class_exists('ROOBELY_Options')) {
//     new ROOBELY_Options();
// }

// Version Check
if (!version_compare(PHP_VERSION, '7.4', '>=')) {
    add_action('admin_notices', ['ROOBELY_Initial_Setup', 'php_error_notice']);
} elseif (!version_compare(get_bloginfo('version'), '6.1', '>=')) {
    add_action('admin_notices', ['ROOBELY_Initial_Setup', 'wordpress_error_notice']);
} else {
    require_once ROOBELY_DIR_PATH . 'core/ROOBELY.php';
    require_once ROOBELY_DIR_PATH . 'core/media-styles-guard.php';
}

    function roobely_blocks_add_orderby($params) {
        $params['orderby']['enum'][] = 'rand';
        $params['orderby']['enum'][] = 'menu_order';
        return $params;
    }

require_once plugin_dir_path(__FILE__) . 'includes/Roobely_Cache_Disabler.php';

// ===================================================================
// REST API FIELDS (Original - Unchanged)
// ===================================================================
    function roobely_register_rest_fields() {
        $post_types = ROOBELY_MAIN::get_post_types();
        foreach ($post_types as $key => $value) {
            register_rest_field(
                $value['value'],
                'roobely_featured_image_url',
                [
                    'get_callback' => 'roobely_get_featured_image_url',
                    'update_callback' => null,
                    'schema' => [
                        'description' => __('Different sized featured images', 'roobely'),
                        'type' => 'array',
                    ],
                ]
            );
            register_rest_field(
                $value['value'],
                'roobely_author',
                [
                    'get_callback' => 'roobely_get_author_info',
                    'update_callback' => null,
                    'schema' => null,
                ]
            );
            register_rest_field(
                $value['value'],
                'roobely_comment',
                [
                    'get_callback' => 'roobely_get_comment_info',
                    'update_callback' => null,
                    'schema' => null,
                ]
            );
            register_rest_field(
                $value['value'],
                'roobely_category',
                [
                    'get_callback' => 'roobely_get_category_list',
                    'update_callback' => null,
                    'schema' => [
                        'description' => __('Category list links', 'roobely'),
                        'type' => 'string',
                    ],
                ]
            );
            register_rest_field(
                $value['value'],
                'roobely_excerpt',
                [
                    'get_callback' => 'roobely_get_excerpt',
                    'update_callback' => null,
                    'schema' => null,
                ]
            );
        }
    }

    function roobely_get_author_info($object) {
        $author = isset($object['author']) ? $object['author'] : '';
        return [
            'display_name' => get_the_author_meta('display_name', $author),
            'author_link'  => get_author_posts_url($author)
        ];
    }

    function roobely_get_comment_info($object) {
        $comments_count = wp_count_comments($object['id']);
        return $comments_count->total_comments;
    }

    function roobely_get_category_list($object) {
        $taxonomies = get_post_taxonomies($object['id']);
        if ('post' === get_post_type($object['id'])) {
            return get_the_category_list(esc_html__(', ', 'roobely'), '', $object['id']);
        } else {
            if (!empty($taxonomies)) {
                return get_the_term_list($object['id'], $taxonomies[0], '', ', ');
            }
        }
        return '';
    }

    function roobely_get_featured_image_url($object) {
        $featured_images = [];
        if (!isset($object['featured_media'])) {
            return $featured_images;
        }

        $image = wp_get_attachment_image_src($object['featured_media'], 'full', false);
        if (is_array($image)) {
            $featured_images['full'] = $image;
            $featured_images['landscape'] = wp_get_attachment_image_src($object['featured_media'], 'roobely_landscape', false);
            $featured_images['portraits'] = wp_get_attachment_image_src($object['featured_media'], 'roobely_portrait', false);
            $featured_images['thumbnail'] = wp_get_attachment_image_src($object['featured_media'], 'roobely_thumbnail', false);

            $image_sizes = ROOBELY_MAIN::get_all_image_sizes();
            foreach ($image_sizes as $key => $value) {
                $size = $value['value'];
                $featured_images[$size] = wp_get_attachment_image_src($object['featured_media'], $size, false);
            }
        }
        return $featured_images;
    }

    function roobely_get_excerpt($object) {
        $excerpt = wp_trim_words(get_the_excerpt($object['id']), 55, '...');
        return $excerpt ?: null;
    }

add_action('rest_api_init', 'roobely_register_rest_fields');

    function roobely_register_rest_order_by_fields() {
        $post_types = ROOBELY_MAIN::get_post_types();
        foreach ($post_types as $key => $type) {
            add_filter("rest_{$type['value']}_collection_params", 'roobely_blocks_add_orderby', 10, 1);
        }
    }
add_action('init', 'roobely_register_rest_order_by_fields');

    function roobely_blog_posts_image_sizes() {
        add_image_size('roobely_landscape', 1200, 750, true);
        add_image_size('roobely_portrait', 540, 320, true);
        add_image_size('roobely_thumbnail', 140, 100, true);
    }
add_action('after_setup_theme', 'roobely_blog_posts_image_sizes');

// Font Awesome
    function roobely_enqueue_font_awesome() {
        if (!wp_style_is('roobely-fontawesome', 'enqueued')) {
            wp_enqueue_style(
                'roobely-fontawesome',
                ROOBELY_DIR_URL . 'assets/fontawesome/css/all.min.css',
                array(),
                '7.2.0'
            );
        }
    }
add_action('wp_enqueue_scripts', 'roobely_enqueue_font_awesome');
add_action('admin_enqueue_scripts', 'roobely_enqueue_font_awesome');
add_action('enqueue_block_assets', 'roobely_enqueue_font_awesome');

// ===================================================================
// LICENSE SYSTEM (Cleaned - No error_log)
// ===================================================================

add_action('admin_enqueue_scripts', function () {
    wp_enqueue_script(
        'roobely-license-activation',
        ROOBELY_DIR_URL . 'assets/js/license-activation.min.js',
        ['jquery'],
        ROOBELY_VERSION,
        true
    );
    wp_localize_script('roobely-license-activation', 'roobelyLicense', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('roobely_license_nonce'),
        'is_active'=> get_option('roobely_license_status', 'inactive') === 'active',
    ]);
});

    function roobely_get_clean_domain() {
        $url = home_url();
        $url = str_replace(['http://', 'https://', 'www.'], '', $url);
        return rtrim($url, '/');
    }

// Activation
add_action('wp_ajax_roobely_activate_license', function () {
    check_ajax_referer('roobely_license_nonce', '_ajax_nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('You do not have permission to manage plugin licenses.');
    }

    $key = sanitize_text_field(wp_unslash($_POST['license_key'] ?? ''));

    if (empty($key)) {
        wp_send_json_error('License key cannot be empty.');
    }

    $response = wp_remote_post('https://roobely.com/wp-json/roobely/v1/validate', [
        'body'    => wp_json_encode(['license_key' => $key, 'site_url' => home_url()]),
        'headers' => ['Content-Type' => 'application/json'],
        'timeout' => 25,
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error('Server connection failed. Please try again.');
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    if (!empty($data['status']) && $data['status'] === true) {
        $options = get_option('roobely_options', []);
        $options['roobely_pro_license_key'] = $key;
        update_option('roobely_options', $options);
        update_option('roobely_license_status', 'active');
        wp_send_json_success('License activated successfully!');
    } else {
        update_option('roobely_license_status', 'inactive');
        wp_send_json_error($data['message'] ?? 'License validation failed');
    }
});

// Deactivation
add_action('wp_ajax_roobely_deactivate_license', function () {
    check_ajax_referer('roobely_license_nonce', '_ajax_nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('You do not have permission to manage plugin licenses.');
    }

    $options = get_option('roobely_options', []);
    $key = $options['roobely_pro_license_key'] ?? '';

    if ($key) {
        wp_remote_post('https://roobely.com/wp-json/roobely/v1/deactivate', [
            'body'    => wp_json_encode(['license_key' => $key, 'site_url' => home_url()]),
            'headers' => ['Content-Type' => 'application/json'],
            'timeout' => 15,
        ]);
    }

    unset($options['roobely_pro_license_key']);
    update_option('roobely_options', $options);
    update_option('roobely_license_status', 'inactive');

    wp_send_json_success('License deactivated!');
});

register_deactivation_hook(__FILE__, function () {
    $timestamp = wp_next_scheduled('roobely_check_license_event');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'roobely_check_license_event');
    }
});

// Remaining Original Assets
    function roobely_enqueue_animated_heading_assets() {
        wp_enqueue_script('roobely-animated-headline', ROOBELY_DIR_URL . 'assets/js/jquery.animatedheadline.min.js', ['jquery'], ROOBELY_VERSION, true);
    }
add_action('enqueue_block_editor_assets', 'roobely_enqueue_animated_heading_assets');
add_action('enqueue_block_assets', 'roobely_enqueue_animated_heading_assets');

    function roobely_enqueue_frontend_scripts() {
        // Only enqueue when Video Popup block is present (performance + WP best practice)
        if (has_block('roobely/videopopup') || is_singular() && has_block('roobely/videopopup', get_post())) {
            wp_enqueue_script(
                'roobely-video-popup',
                ROOBELY_DIR_URL . 'assets/js/roobely-video-popup.min.js',
                [],
                ROOBELY_VERSION,
                true
            );
        }
    }
add_action('wp_enqueue_scripts', 'roobely_enqueue_frontend_scripts');

    function roobely_enqueue_custom_script() {
        wp_enqueue_script(
            'roobely-custom-roobely-script',
            ROOBELY_DIR_URL . 'assets/js/custom-roobely.min.js',
            ['wp-blocks', 'wp-data', 'wp-dom-ready', 'wp-edit-post'],
            ROOBELY_VERSION,
            true
        );
        // RENAMED per WordPress.org review: 'wp' prefix is reserved for core.
        wp_localize_script('roobely-custom-roobely-script', 'roobelyApiSettings', [
            'root'  => esc_url_raw(rest_url()),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);
    }
add_action('enqueue_block_editor_assets', 'roobely_enqueue_custom_script');

    function roobely_enqueue_html_decoder() {
        wp_enqueue_script(
            'roobely-html-decoder',
            ROOBELY_DIR_URL . 'assets/js/htmlDecoder.min.js',
            array(),
            ROOBELY_VERSION,
            true
        );
    }
add_action('wp_enqueue_scripts', 'roobely_enqueue_html_decoder');

/**
 * Whether Roobely Pro is active. Pro converts Qubely blocks to Roobely blocks;
 * Roobely (free) does not.
 *
 * @return bool
 */
function roobely_is_pro_active() {
    return defined('ROOBELY_PRO_VERSION');
}

add_action( 'enqueue_block_editor_assets', function () {

    // Block recovery helper for Roobely Pro's Qubely conversion. Not needed without Pro.
    if ( ! roobely_is_pro_active() ) {
        return;
    }

    $validation_script = ROOBELY_DIR_PATH . 'assets/js/disable-block-validation.min.js';
    $validation_version = file_exists($validation_script) ? filemtime($validation_script) : ROOBELY_VERSION;

    wp_enqueue_script(
        'roobely-disable-block-validation',
        plugins_url( 'assets/js/disable-block-validation.min.js', __FILE__ ),
        [ 'wp-blocks', 'wp-dom-ready', 'wp-edit-post' ],
        $validation_version,
        true
    );

} );

/**
 * Post editor notice when the post contains Qubely blocks and Roobely Pro is not active.
 */
function roobely_enqueue_qubely_notice() {
    if ( roobely_is_pro_active() ) {
        return;
    }

    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'post' !== $screen->base ) {
        return;
    }

    wp_enqueue_script(
        'roobely-qubely-notice',
        ROOBELY_DIR_URL . 'assets/js/qubely-notice.min.js',
        [ 'wp-data', 'wp-dom-ready' ],
        ROOBELY_VERSION,
        true
    );

    wp_localize_script( 'roobely-qubely-notice', 'roobelyQubelyNotice', [
        'message' => esc_html__( 'This page contains Qubely blocks. Roobely Pro converts them to Roobely blocks automatically.', 'roobely' ),
        'label'   => esc_html__( 'See Roobely Pro', 'roobely' ),
        'url'     => esc_url( 'https://roobely.com/roobely-pricing/' ),
    ] );
}
add_action( 'enqueue_block_editor_assets', 'roobely_enqueue_qubely_notice' );
