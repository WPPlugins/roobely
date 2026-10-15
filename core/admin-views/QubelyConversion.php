<?php
/**
 * Roobely 1.0.13: "Qubely Conversion" settings tab.
 *
 * Free only SCANS (read-only) and shows what still uses Qubely. It contains
 * no code that writes content, CSS or files. The "Run conversion now" button
 * is enabled only when a runner is supplied through the filter
 * 'roobely_qubely_conversion_runner' (Roobely Pro does this when licensed).
 *
 * Hook API (version ROOBELY_QUBELY_CONVERSION_API):
 * - filter roobely_qubely_conversion_runner (null): return a callable
 *   function (string $context): array|WP_Error  step => changed count.
 *   Return null when the runner is not allowed (e.g. no license).
 * - filter roobely_qubely_conversion_scan (array step => count): a more exact
 *   scan may replace Free's.
 * - filter roobely_qubely_conversion_last (null): last run info
 *   array('time','context','version','result'=>array,'backup').
 * - filter roobely_qubely_conversion_disabled_message: text shown under the
 *   disabled button.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ROOBELY_QUBELY_CONVERSION_API', 1);

class ROOBELY_Qubely_Conversion_Tab
{
    const TAB         = 'qubely_conversion';
    const OPT_HIDDEN  = 'roobely_qubely_conversion_tab_hidden';
    const RESULT_KEY  = 'roobely_qc_result_';

    public static function init()
    {
        add_action('admin_post_roobely_qubely_conversion_run', array(__CLASS__, 'handle_run'));
        add_action('admin_post_roobely_qubely_conversion_hide', array(__CLASS__, 'handle_hide'));
        add_action('admin_post_roobely_qubely_conversion_show', array(__CLASS__, 'handle_show'));
    }

    public static function is_hidden()
    {
        return (bool) get_option(self::OPT_HIDDEN, false);
    }

    public static function url()
    {
        return admin_url('admin.php?page=roobely-settings#' . self::TAB);
    }

    /**
     * @return callable|null
     */
    public static function runner()
    {
        $r = apply_filters('roobely_qubely_conversion_runner', null);
        return is_callable($r) ? $r : null;
    }

    /**
     * Read-only scan. step => number of items still using Qubely.
     *
     * @return array
     */
    public static function scan()
    {
        global $wpdb;
        $out = array('content' => 0, 'meta' => 0, 'customizer' => 0, 'theme_css' => 0, 'default_styles' => 0);
        // phpcs:disable WordPress.DB.DirectDatabaseQuery
        $out['content'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM `{$wpdb->posts}` WHERE (`post_content` LIKE %s OR `post_content` LIKE %s) AND `post_status` != 'trash' AND `post_type` NOT IN ('revision','custom_css')",
            '%' . $wpdb->esc_like('<!-- wp:qubely/') . '%',
            '%' . $wpdb->esc_like('wp-block-qubely-') . '%'
        ));
        $out['meta'] = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `{$wpdb->postmeta}` WHERE `meta_key` = %s", '_qubely_css'));
        // phpcs:enable
        foreach (array_unique(array(get_stylesheet(), get_template())) as $ss) {
            $p = function_exists('wp_get_custom_css_post') ? wp_get_custom_css_post($ss) : null;
            if ($p && self::css_has_qubely($p->post_content)) {
                $out['customizer']++;
            }
        }
        foreach (array_unique(array(get_stylesheet_directory(), get_template_directory())) as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile() || false !== strpos(wp_normalize_path($f->getPathname()), '/node_modules/')) {
                    continue;
                }
                $ext = strtolower($f->getExtension());
                if ('qubely-default-styles.css' === $f->getFilename()) {
                    $out['default_styles']++;
                } elseif ('php' === $ext && false !== strpos((string) file_get_contents($f->getPathname()), 'qubely-default-styles')) {
                    $out['default_styles']++;
                }
                if ('css' === $ext && self::css_has_qubely((string) file_get_contents($f->getPathname()))) {
                    $out['theme_css']++;
                }
            }
        }
        $scan = apply_filters('roobely_qubely_conversion_scan', $out);
        return is_array($scan) ? $scan : $out;
    }

    /** Qubely selectors (.qubely-x, .wp-block-qubely-x), ignoring url(...) and quoted strings. */
    public static function css_has_qubely($css)
    {
        $css = preg_replace('~url\([^)]*\)|"[^"]*"|\'[^\']*\'~', '', (string) $css);
        return (bool) preg_match('~\.(?:wp-block-)?qubely(?:-|\b)~', $css);
    }

    public static function labels()
    {
        return array(
            'content'        => __('Posts with Qubely blocks', 'roobely'),
            'meta'           => __('Saved Qubely CSS (_qubely_css)', 'roobely'),
            'customizer'     => __('Customizer Additional CSS', 'roobely'),
            'theme_css'      => __('Theme / child theme CSS files', 'roobely'),
            'default_styles' => __('qubely-default-styles file and references', 'roobely'),
            'free_css'       => __('Roobely (free) CSS files', 'roobely'),
            'links'          => __('Link repair', 'roobely'),
        );
    }

    /** Nav tab link (called by ROOBELY_Settings::markup right after Advanced). */
    public static function nav()
    {
        if (self::is_hidden()) {
            return;
        }
        echo '<a class="nav-tab" href="#' . esc_attr(self::TAB) . '">' . esc_html__('Qubely Conversion', 'roobely') . '</a>';
    }

    /**
     * Panel (inside the settings form). Its buttons use form="..." so they
     * submit the separate forms printed by forms() after the settings form.
     */
    public static function panel()
    {
        if (self::is_hidden() || !current_user_can('manage_options')) {
            return;
        }
        $runner = self::runner();
        $scan   = self::scan();
        $labels = self::labels();
        $last   = apply_filters('roobely_qubely_conversion_last', null);
        echo '<div class="roobely-settings-inner" id="' . esc_attr(self::TAB) . '">';
        echo '<h2>' . esc_html__('Qubely → Roobely conversion', 'roobely') . '</h2>';
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only
        if (isset($_GET['rq_conv'])) {
            $st = sanitize_key(wp_unslash($_GET['rq_conv']));
            if ('done' === $st) {
                echo '<div class="notice notice-success inline"><p>' . esc_html__('Conversion finished.', 'roobely') . '</p></div>';
            } elseif ('locked' === $st) {
                echo '<div class="notice notice-error inline"><p>' . esc_html__('A conversion is already running. Try again in a few minutes.', 'roobely') . '</p></div>';
            } else {
                echo '<div class="notice notice-error inline"><p>' . esc_html__('Activate a Roobely Pro license to convert.', 'roobely') . '</p></div>';
            }
        }
        // phpcs:enable
        $total = array_sum(array_map('intval', $scan));
        echo '<p>' . ($total ? esc_html__('Still using Qubely:', 'roobely') : esc_html__('Nothing left to convert.', 'roobely')) . '</p>';
        echo '<table class="widefat striped" style="max-width:640px"><tbody>';
        foreach ($scan as $k => $n) {
            echo '<tr><td>' . esc_html(isset($labels[$k]) ? $labels[$k] : $k) . '</td><td class="rq-scan-' . esc_attr($k) . '">' . (int) $n . '</td></tr>';
        }
        echo '</tbody></table>';
        if (is_array($last) && !empty($last['result']) && is_array($last['result'])) {
            echo '<h3>' . esc_html__('Last run', 'roobely') . '</h3>';
            if (!empty($last['time'])) {
                echo '<p>' . esc_html(wp_date('Y-m-d H:i', (int) $last['time'])) . '</p>';
            }
            echo '<table class="widefat striped" style="max-width:640px"><tbody>';
            foreach ($last['result'] as $k => $n) {
                echo '<tr><td>' . esc_html(isset($labels[$k]) ? $labels[$k] : $k) . '</td><td class="rq-last-' . esc_attr($k) . '">' . (int) $n . ' ' . esc_html__('changed', 'roobely') . '</td></tr>';
            }
            echo '</tbody></table>';
            if (!empty($last['backup'])) {
                echo '<p>' . esc_html__('Backup of the originals:', 'roobely') . ' <code>' . esc_html($last['backup']) . '</code></p>';
            }
        }
        echo '<p>';
        if ($runner) {
            echo '<button type="submit" form="roobely-qc-run" class="button button-primary">' . esc_html__('Run conversion now', 'roobely') . '</button>';
        } else {
            echo '<button type="submit" form="roobely-qc-run" class="button button-primary" disabled="disabled">' . esc_html__('Run conversion now', 'roobely') . '</button></p>';
            $msg = apply_filters('roobely_qubely_conversion_disabled_message', __('Activate a Roobely Pro license to convert', 'roobely'));
            echo '<p class="description rq-disabled">' . esc_html($msg) . ' &mdash; <a href="https://roobely.com/roobely-pro/" target="_blank" rel="noopener noreferrer">roobely.com</a>';
        }
        echo '</p><hr><p><button type="submit" form="roobely-qc-hide" class="button-link" onclick="return confirm(\'' . esc_js(__('Hide the Qubely Conversion tab? You can show it again from the Advanced tab.', 'roobely')) . '\');">'
            . esc_html__('Hide this tab permanently', 'roobely') . '</button></p>';
        echo '</div>';
    }

    /** Restore link for the Advanced tab panel. */
    public static function advanced_extra()
    {
        if (!self::is_hidden() || !current_user_can('manage_options')) {
            return;
        }
        echo '<p class="rq-show"><button type="submit" form="roobely-qc-show" class="button-link">' . esc_html__('Show Qubely Conversion tab', 'roobely') . '</button></p>';
    }

    /** Separate forms (after the settings form; HTML forms cannot nest). */
    public static function forms()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $post = esc_url(admin_url('admin-post.php'));
        foreach (array('run', 'hide', 'show') as $a) {
            echo '<form id="roobely-qc-' . esc_attr($a) . '" method="post" action="' . $post . '" style="display:none">';
            wp_nonce_field('roobely_qubely_conversion_' . $a, '_wpnonce', false);
            echo '<input type="hidden" name="action" value="roobely_qubely_conversion_' . esc_attr($a) . '"></form>';
        }
    }

    protected static function guard($action)
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to do that.', 'roobely'), 403);
        }
        if ('POST' !== (isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : '')) {
            wp_die(esc_html__('Use the button on the Qubely Conversion tab.', 'roobely'), 405);
        }
        check_admin_referer('roobely_qubely_conversion_' . $action);
    }

    public static function handle_run()
    {
        self::guard('run');
        $runner = self::runner();
        if (!$runner) {
            $st = 'unlicensed';
        } else {
            $res = call_user_func($runner, 'manual');
            if (is_wp_error($res)) {
                $st = 'roobely_pro_locked' === $res->get_error_code() ? 'locked' : 'unlicensed';
            } else {
                $st = 'done';
            }
        }
        wp_safe_redirect(add_query_arg('rq_conv', $st, admin_url('admin.php?page=roobely-settings')) . '#' . self::TAB);
        exit;
    }

    public static function handle_hide()
    {
        self::guard('hide');
        update_option(self::OPT_HIDDEN, 1, false);
        wp_safe_redirect(admin_url('admin.php?page=roobely-settings') . '#advanced');
        exit;
    }

    public static function handle_show()
    {
        self::guard('show');
        delete_option(self::OPT_HIDDEN);
        wp_safe_redirect(self::url());
        exit;
    }
}

ROOBELY_Qubely_Conversion_Tab::init();
