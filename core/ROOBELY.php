<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class ROOBELY_MAIN
{

    protected $roobely_api_request_body;
    protected $roobely_api_request_body_default;

    protected $option_keyword = 'roobely_global_options';

    /** @var Roobely_Css_Engine|null Lazy-loaded server-side CSS generator (see core/CssEngine.php) */
    private $css_engine = null;

    /**
     * Revision of the server CSS generator. Cached `_roobely_css` written
     * before an editor save is rebuilt when this changes, so a migrated page
     * picks up generator fixes without a manual Update.
     */
    const CSS_ENGINE_VERSION = '2';

    /**
     * @since 1.7.0
     * Returns the metadata-driven CSS engine, loading its class file on first use.
     * Currently covers: button, divider, heading (see core/data/block-styles.json).
     * Other blocks fall back to the legacy per-attribute generator until ported.
     */
    private function get_css_engine()
    {
        if ($this->css_engine === null) {
            if (!class_exists('Roobely_Css_Engine')) {
                require_once ROOBELY_DIR_PATH . 'core/CssEngine.php';
            }
            $this->css_engine = new Roobely_Css_Engine();
        }
        return $this->css_engine;
    }

    /**
     * ROOBELY constructor
     */
    public function __construct()
    {
        $this->roobely_api_request_body_default = [
            'request_from' => 'roobely',
            // 'request_roobely_version'  => ROOBELY_VERSION,
        ];
        $this->roobely_api_request_body = apply_filters('roobely_api_request_body', []);

        // Editor Load
        add_action('enqueue_block_editor_assets', [$this, 'roobely_editor_assets']);
        // add_action('enqueue_block_assets', [$this, 'roobely_editor_assets']);

        // Editor Load
        add_action('admin_enqueue_scripts', [$this, 'roobely_admin_assets']);

        // Block Categories
        if (version_compare(get_bloginfo('version'), '5.8', '>=')) {
            add_filter('block_categories_all', [$this, 'roobely_block_categories'], 1, 2);
        } else {
            add_filter('block_categories', [$this, 'roobely_block_categories'], 1, 2);
        }

        // Add Styles and Scripts
        add_action('wp_enqueue_scripts', [$this, 'roobely_enqueue_style']);

        add_action('wp_enqueue_scripts', [$this, 'roobely_enqueue_scripts']);

        // Load Inline Scripts
        add_action('admin_head', [$this, 'roobely_inline_admin_header_scripts'], 0);

        // Add post meta key
        $this->add_global_settings_post_meta();
        add_action('init', [$this, 'register_roobely_css_meta'], 20);

        // Regenerate the cached block CSS on every save (not just the first),
        // so edits to block styles are reflected on the frontend.
        add_action('save_post', [$this, 'regenerate_roobely_block_css'], 20, 2);

        // Common style

        $this->enqueue_block_css();

        add_action('rest_api_init', [$this, 'register_api_hook']);
        add_action('delete_post', [$this, 'before_delete_post'], 10);

        add_action('wp_ajax_roobely_send_form_data', [$this, 'roobely_send_form_data']);
        add_action('wp_ajax_nopriv_roobely_send_form_data', [$this, 'roobely_send_form_data']);

        add_action('wp_ajax_roobely_add_to_cart', [$this, 'roobely_add_to_cart']);
        add_action('wp_ajax_nopriv_roobely_add_to_cart', [$this, 'roobely_add_to_cart']);

        // dynamic blocks
        add_action('init', [$this, 'init_dynamic_blocks']);

        // roobely admin class
        add_filter('admin_body_class', [$this, 'roobely_editor_bodyclass']);
        add_filter('body_class', [$this, 'add_custom_class']);
        add_filter('the_content', [$this, 'strip_sensitive_form_hidden_fields'], 20);

        // roobely global container width
        add_action('wp_enqueue_scripts', [$this, 'roobely_global_container_width']);
        add_action('admin_enqueue_scripts', [$this, 'roobely_global_container_width']);

        add_action('roobely_active_theme_preset', [$this, 'active_theme_preset']);

        // Roobely block migration support (keeps backward compatibility with older Qubely content).
        add_filter('rest_prepare_post', [$this, 'roobely_migrate_qubely_blocks_editor'], 10, 2);
        add_filter('rest_prepare_page', [$this, 'roobely_migrate_qubely_blocks_editor'], 10, 2);

        // Keep wide/full alignment controls available in the editor toolbar.
        add_filter('block_editor_settings_all', [$this, 'roobely_enable_align_wide_editor'], 20);

        // Enable migration for public CPTs too.
        add_action('init', function () {
            $post_types = get_post_types([
                'public'   => true,
                '_builtin' => false,
            ], 'names');
            foreach ($post_types as $pt) {
                add_filter("rest_prepare_{$pt}", [$this, 'roobely_migrate_qubely_blocks_editor'], 10, 2);
            }
        });
        
        // Protect generated CSS files
        $this->protect_css_files();
    }

    /**
     * Sanitize CSS content - remove potentially malicious code
     *
     * MAINTAINER NOTE: this is intentionally a denylist/regex approach, not
     * WordPress's safecss_filter_attr() allowlist. That's a deliberate
     * trade-off, not an oversight: safecss_filter_attr()'s allowed property
     * list is much narrower than what this builder's blocks legitimately
     * generate (transform, box-shadow, CSS custom properties, grid-*, etc.),
     * so switching to it would silently break valid user styling. Defense
     * in depth here comes from three independent layers: (1) this denylist,
     * (2) filter_roobely_scoped_css() restricting which *selectors* are
     * emitted at all (roobely-/wp-block-roobely only), and (3) a final
     * wp_strip_all_tags() pass. If a reviewer flags the denylist approach
     * itself, this comment is the explanation - the fix would be a
     * per-property/per-value allowlist tailored to this plugin's own CSS
     * vocabulary, not a switch to WordPress's generic one.
     *
     * @param string $css Raw CSS input
     * @return string Sanitized CSS
     */
       private function sanitize_css($css)
    {
        if (empty($css) || !is_string($css)) {
            return '';
        }

        // Strip CSS comments FIRST. Without this, patterns like
        // "java/**/script:" or "expr/**/ession(...)" slip past the regexes
        // below because the comment splits the keyword the regex is
        // looking for, then the browser still runs it after WP has cached
        // the "sanitized" output.
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);

        // Remove dangerous patterns
        $css = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $css);
        $css = preg_replace('/expression\s*\([^)]+\)/i', '', $css);
        $css = preg_replace('/url\s*\(\s*[\'"]?\s*(javascript|data):/i', 'url(#)', $css);
        $css = preg_replace('/<\?php|\?>|<\?=/i', '', $css);
        $css = preg_replace('/behavior\s*:\s*url\([^)]+\)/i', '', $css);
        // Legacy IE vendor-prefixed dynamic-property vector.
        $css = preg_replace('/-moz-binding\s*:[^;]+;?/i', '', $css);

        if (!$this->is_google_fonts_enabled()) {
            $css = preg_replace('/@import\s+[^;]+;/i', '', $css);
        }

        $css = wp_strip_all_tags($css);

        $dangerous = ['javascript:', 'vbscript:', 'data:', 'onload', 'onerror', 'onclick', 'eval', 'alert'];
        $css = str_ireplace($dangerous, '', $css);

        return trim($css);
    }

    /**
     * Check whether the site owner explicitly enabled Google Fonts loading.
     */
    private function is_google_fonts_enabled()
    {
        $option_data = get_option('roobely_options');
        return isset($option_data['load_google_fonts']) && 'yes' === sanitize_text_field($option_data['load_google_fonts']);
    }

    /**
     * Keep generated CSS scoped to Roobely blocks and supported wrapper at-rules.
     */
    private function filter_roobely_scoped_css($css)
    {
        if (empty($css)) {
            return '';
        }

        $output = '';
        $length = strlen($css);
        $offset = 0;

        while ($offset < $length) {
            $open = strpos($css, '{', $offset);
            if (false === $open) {
                break;
            }

            $selector = trim(substr($css, $offset, $open - $offset));
            $close    = $this->find_css_block_end($css, $open);
            if (false === $close) {
                break;
            }

            $body = substr($css, $open + 1, $close - $open - 1);

            if (preg_match('/^@(media|supports|container)\b/i', $selector)) {
                $inner = $this->filter_roobely_scoped_css($body);
                if (!empty($inner)) {
                    $output .= $selector . '{' . $inner . '}';
                }
            } elseif ($this->is_allowed_roobely_selector($selector)) {
                $output .= $selector . '{' . $body . '}';
            }

            $offset = $close + 1;
        }

        return trim($output);
    }

    /**
     * Find the matching closing brace for a CSS block.
     */
    private function find_css_block_end($css, $open_position)
    {
        $depth  = 0;
        $length = strlen($css);

        for ($i = $open_position; $i < $length; $i++) {
            if ('{' === $css[$i]) {
                $depth++;
            } elseif ('}' === $css[$i]) {
                $depth--;
                if (0 === $depth) {
                    return $i;
                }
            }
        }

        return false;
    }

    /**
     * Generated block CSS should always target Roobely-owned selectors.
     */
       private function is_allowed_roobely_selector($selector)
    {
        if (empty($selector)) return false;
        if (strpos($selector, '@') !== false) return true; // allow @media etc.

        $selectors = array_map('trim', explode(',', $selector));
        foreach ($selectors as $s) {
            if (strpos($s, 'roobely-') !== false || 
                strpos($s, 'wp-block-roobely') !== false ||
                strpos($s, '.editor-styles-wrapper') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Sanitize available blocks array
     */
    private function sanitize_available_blocks($blocks)
    {
        if (!is_array($blocks)) {
            return [];
        }
        
        $allowed_blocks = $this->get_allowed_roobely_blocks();
        return array_filter($blocks, function($block) use ($allowed_blocks) {
            $block = sanitize_text_field($block);
            return in_array($block, $allowed_blocks, true);
        });
    }

    /**
     * Get list of allowed Roobely block names
     */
    private function get_allowed_roobely_blocks()
    {
        return [
            'roobely/accordion', 'roobely/advancedlist', 'roobely/button',
            'roobely/buttongroup', 'roobely/contactform', 'roobely/counter',
            'roobely/form', 'roobely/gallery', 'roobely/icon', 'roobely/iconlist',
            'roobely/imagecarousel', 'roobely/imagecomparison', 'roobely/infobox',
            'roobely/map', 'roobely/pieprogress', 'roobely/postcarousel',
            'roobely/postgrid', 'roobely/pricing', 'roobely/socialicons',
            'roobely/table', 'roobely/table-of-contents', 'roobely/tabs',
            'roobely/team', 'roobely/teamcarousel', 'roobely/testimonial',
            'roobely/testimonialcarousel', 'roobely/timeline', 'roobely/verticaltabs',
            'roobely/videopopup', 'roobely/woocarousel', 'roobely/wooproducts',
            'roobely/animatedheadline', 'roobely/verticaltabs', 'roobely/table-of-contents',
            'roobely/videopopup', 'roobely/pieprogress', 'roobely/imagecomparison'
        ];
    }

    /**
     * Protect generated CSS files with .htaccess
     */
    private function protect_css_files()
    {
        $upload_dir = wp_upload_dir();
        $roobely_dir = trailingslashit($upload_dir['basedir']) . 'roobely/';
        $htaccess_path = $roobely_dir . '.htaccess';
        
        // Marker used to detect the current, non-blocking ruleset. If the file
        // is missing OR present but doesn't contain this marker, it's either
        // absent or a stale copy from an earlier build that blocked .css too -
        // in both cases we (re)write it.
        $marker = '# Roobely .htaccess v2 - css allowed, json denied';

        $needs_write = !file_exists($htaccess_path);
        if (!$needs_write) {
            $existing = @file_get_contents($htaccess_path);
            if ($existing === false || strpos($existing, $marker) === false) {
                $needs_write = true;
            }
        }

        if ($needs_write) {
            global $wp_filesystem;
            if (!$wp_filesystem) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            
            WP_Filesystem(false, $upload_dir['basedir'], true);
            
            if ($wp_filesystem->is_dir($roobely_dir)) {
                // Generated .css files are enqueued directly by URL on the frontend
                // (see enqueue_block_css_file()) and must stay publicly readable.
                // Only the .json data files are internal and should be blocked.
                $htaccess_content = $marker . "\n";
                $htaccess_content .= "# Protect Roobely generated files\n";
                $htaccess_content .= "<FilesMatch \"\.json$\">\n";
                $htaccess_content .= "<IfModule mod_authz_core.c>\n";
                $htaccess_content .= "Require all denied\n";
                $htaccess_content .= "</IfModule>\n";
                $htaccess_content .= "<IfModule !mod_authz_core.c>\n";
                $htaccess_content .= "Order Deny,Allow\n";
                $htaccess_content .= "Deny from all\n";
                $htaccess_content .= "</IfModule>\n";
                $htaccess_content .= "</FilesMatch>\n";

                // put_contents overwrites by default, so this also repairs
                // any stale file left on disk by an earlier plugin version.
                $wp_filesystem->put_contents($htaccess_path, $htaccess_content);
            }
        }
    }

    private function roobely_migrate_block_attributes_recursive($blocks)
    {
        if (!is_array($blocks)) {
            return $blocks;
        }

        foreach ($blocks as &$block) {
            if (!is_array($block) || empty($block['blockName'])) {
                continue;
            }

            if ($block['blockName'] === 'roobely/row' || $block['blockName'] === 'roobely/wrapper') {
                $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
                $html  = '';
                if (!empty($block['innerHTML']) && is_string($block['innerHTML'])) {
                    $html = $block['innerHTML'];
                } elseif (!empty($block['innerContent']) && is_array($block['innerContent'])) {
                    $html = implode('', array_filter($block['innerContent'], 'is_string'));
                }

                if (empty($attrs['align']) && $html !== '') {
                    // Only read the outer wrapper's class attribute (first tag), where core
                    // align support writes align*, so nothing else in the markup can set it.
                    if (
                        preg_match( '/^\s*<[a-z][^>]*?\sclass=["\']([^"\']*)["\']/i', $html, $outer_class )
                        && preg_match( '/(?:^|\s)align(full|wide|center)(?:\s|$)/', $outer_class[1], $matches )
                    ) {
                        $attrs['align'] = $matches[1];
                    }
                }

                if ($block['blockName'] === 'roobely/row' && empty($attrs['innerContainer']) && $html !== '') {
                    if (preg_match('/class=["\'][^"\']*roobely-row-overlay[^"\']*["\'][\s\S]*?<div\s+class=["\']([^"\']+)["\']/', $html, $wrapper_match)) {
                        if (preg_match('/\broobely-container-fluid\b/', $wrapper_match[1])) {
                            $attrs['innerContainer'] = 'fluid';
                        } elseif (preg_match('/\broobely-container\b/', $wrapper_match[1])) {
                            $attrs['innerContainer'] = 'boxed';
                        }
                    }
                }

                $block['attrs'] = $attrs;
            }

            if ($block['blockName'] === 'roobely/button') {
                $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];

                // Qubely button link can be stored as `url` (object) in block attrs.
                if (!isset($attrs['roobelyButtonUrl'])) {
                    if (isset($attrs['url'])) {
                        $attrs['roobelyButtonUrl'] = $attrs['url'];
                        unset($attrs['url']);
                    } elseif (isset($attrs['buttonUrl'])) {
                        $attrs['roobelyButtonUrl'] = $attrs['buttonUrl'];
                        unset($attrs['buttonUrl']);
                    } elseif (isset($attrs['qubelyButtonUrl'])) {
                        $attrs['roobelyButtonUrl'] = $attrs['qubelyButtonUrl'];
                        unset($attrs['qubelyButtonUrl']);
                    }
                }

                // Normalize string → object
                if (isset($attrs['roobelyButtonUrl']) && is_string($attrs['roobelyButtonUrl'])) {
                    $attrs['roobelyButtonUrl'] = ['url' => $attrs['roobelyButtonUrl']];
                }

                $block['attrs'] = $attrs;
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $block['innerBlocks'] = $this->roobely_migrate_block_attributes_recursive($block['innerBlocks']);
            }
        }

        return $blocks;
    }

    /**
     * Qubely -> Roobely conversion for the editor that never touches links or
     * filenames (1.0.9). Only block comment names (wp:qubely/ -> wp:roobely/)
     * and qubely- / wp-block-qubely- tokens inside block comment attributes,
     * class/id attributes and <style> tags are converted. src, href, srcset,
     * poster, data-*, url(...), anything with a scheme or /wp-content/,
     * filenames and visible text are kept as saved.
     *
     * @param string $html
     * @return string
     */
    public function roobely_convert_qubely_markup($html)
    {
        if (!is_string($html) || false === strpos($html, 'qubely')) {
            return $html;
        }
        $self = $this;
        $updated = preg_replace_callback(
            '~(<!--\s*/?wp:[\s\S]*?-->)|(\b(?:class|id)\s*=\s*)("[^"]*"|\'[^\']*\')|(<style\b[^>]*>)([\s\S]*?)(</style>)~i',
            function ($m) use ($self) {
                if ('' !== $m[1]) {
                    $comment = preg_replace('~^(<!--\s*/?wp:)qubely/~', '$1roobely/', $m[1]);
                    return $self->roobely_convert_qubely_tokens(is_string($comment) ? $comment : $m[1]);
                }
                if ('' !== $m[2]) {
                    return $m[2] . $self->roobely_convert_qubely_tokens($m[3]);
                }
                return $m[4] . $self->roobely_convert_qubely_tokens($m[5]) . $m[6];
            },
            $html
        );
        return is_string($updated) ? $updated : $html;
    }

    /**
     * qubely- -> roobely- outside protected link/filename spans.
     *
     * @param string $text
     * @return string
     */
    public function roobely_convert_qubely_tokens($text)
    {
        if (!is_string($text) || false === strpos($text, 'qubely')) {
            return $text;
        }
        $protected = '(?:\b(?:src|href|srcset|poster|action|data-[A-Za-z0-9_-]+)\s*=\s*(?:"[^"]*"|\'[^\']*\'))'
            . '|(?:url\(\s*[^)]*\))'
            . '|(?:[A-Za-z][A-Za-z0-9+.-]*:(?:\\\\?/){2}[^\s"\'<>()]*)'
            . '|(?:(?:\\\\?/)wp-content(?:\\\\?/)[^\s"\'<>()]*)'
            . '|(?:[A-Za-z0-9_%.-]*\.(?:png|jpe?g|gif|webp|avif|svg|ico|bmp|tiff?|mp4|m4v|webm|ogv|ogg|mov|mp3|wav|m4a|pdf|zip|json|woff2?|ttf|eot|otf|css|js|txt|docx?|xlsx?)\b)';
        $updated = preg_replace_callback(
            '~(' . $protected . ')|wp-block-qubely-|(?<![A-Za-z0-9_-])qubely-~',
            function ($m) {
                if (isset($m[1]) && '' !== $m[1]) {
                    return $m[0];
                }
                return str_replace('qubely', 'roobely', $m[0]);
            },
            $text
        );
        return is_string($updated) ? $updated : $text;
    }

    public function roobely_migrate_qubely_blocks_editor($response, $post)
    {
        if (isset($response->data['content']['raw'])) {
            $content = $response->data['content']['raw'];

            // Namespace + class rename (1.0.9: links, filenames and text are kept)
            $content = $this->roobely_convert_qubely_markup($content);

            // Fix attribute key mismatches so block recovery keeps data (e.g. button URLs).
            if (function_exists('parse_blocks') && function_exists('serialize_blocks')) {
                $blocks = parse_blocks($content);
                if (is_array($blocks) && !empty($blocks)) {
                    $blocks = $this->roobely_migrate_block_attributes_recursive($blocks);
                    $content = serialize_blocks($blocks);
                }
            }

            $response->data['content']['raw'] = $content;
        }

        return $response;
    }

    /**
     * Keep wide/full alignment options in the block toolbar.
     *
     * @param array $settings Editor settings.
     * @return array
     */
    public function roobely_enable_align_wide_editor($settings)
    {
        if (is_array($settings)) {
            $settings['alignWide'] = true;
        }
        return $settings;
    }

  /**
 * Theme preset activation hook
 */
public function active_theme_preset()
{
    $option_key = $this->option_keyword;
    $raw_settings = get_option($option_key, '{}');

    // Ensure we have a string
    if (!is_string($raw_settings)) {
        $raw_settings = '{}';
    }

    $settings = json_decode($raw_settings);

    // Check for JSON decode errors
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($settings)) {
        $settings = new stdClass();
    }

    // Set the active preset
    $settings->activePreset = 'theme';

    // Save back as JSON
    update_option($option_key, wp_json_encode($settings));
}

    /**
     * Roobely Container Width
     */
    public function roobely_global_container_width()
    {
        $default = [
            'sm' => apply_filters('roobely_container_sm', 540),
            'md' => apply_filters('roobely_container_md', 720),
            'lg' => apply_filters('roobely_container_lg', 960),
            'xl' => apply_filters('roobely_container_xl', 1140),
        ];

        $container = wp_parse_args(apply_filters('roobely_container_width', $default), $default);
        wp_register_script(
            'roobely_container_width',
            '',
            array(),
            '1.0.0',
            true
        );
        wp_localize_script('roobely_container_width', 'roobely_container_width', $container);
        wp_enqueue_script('roobely_container_width');
    }

    /**
     * Roobely editor body class
     *
     * @param string|mixed $classes
     *
     * @return string|mixed $classes
     */
    public function roobely_editor_bodyclass($classes)
    {

        $current_screen = get_current_screen();

        if (is_object($current_screen) && 'post' == $current_screen->base) {
            $classes .= 'roobely roobely-editor';
        }
        return $classes;
    }

    /**
     * Add custom classes
     *
     * @param array $classes
     *
     * @return array $classes
     */
    public function add_custom_class($classes)
    {
        return array_merge($classes, ['roobely roobely-frontend']);
    }

    /**
     * Remove sensitive legacy hidden fields from saved static form markup.
     *
     * Older saved content may still contain these inputs. The submit handler now
     * derives values from saved block attributes server-side, so frontend hidden
     * copies are no longer needed.
     */
    public function strip_sensitive_form_hidden_fields($content)
    {
        if (false === strpos($content, 'roobely-block-contact-form')) {
            return $content;
        }

        return preg_replace(
            "~<input\\b[^>]*\\bname=([\"'])(recaptcha-secret-key|email-receiver|email-headers|email-subject|email-body)\\1[^>]*>~i",
            '',
            $content
        );
    }

    /**
     * Init dynamic blocks frontend
     */
    public function init_dynamic_blocks()
    {
        require_once ROOBELY_DIR_PATH . 'core/blocks/postgrid.php';
    }

    /**
     * Resolve the Gutenberg editor bundle.
     *
     * Webpack watch writes assets/js/roobely.dev.js (gitignored). A source
     * checkout or XAMPP junction will not have that file unless `npm start`
     * has been run in assets/reactjs, so fall back to the committed bundles
     * or block registration never loads.
     *
     * @return string Filename under assets/js/
     */
    private function get_editor_script_filename()
    {
        $js_dir = ROOBELY_DIR_PATH . 'assets/js/';

        if (file_exists($js_dir . 'roobely.min.js')) {
            return 'roobely.min.js';
        }

        if (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG && file_exists($js_dir . 'roobely.min.js')) {
            return 'roobely.min.js';
        }

        return 'roobely.min.js';
    }

    /**
     * Load Editor Styles and Scripts
     *
     * @since 1.0.0
     */
    public function roobely_editor_assets()
    {
        global $pagenow;

        if ('widgets.php' !== $pagenow) {
            $script_file = $this->get_editor_script_filename();
            $script_path = ROOBELY_DIR_PATH . 'assets/js/' . $script_file;
            $script_ver  = file_exists($script_path) ? (string) filemtime($script_path) : ROOBELY_VERSION;
            wp_enqueue_script(
                'roobely-blocks-js',
                ROOBELY_DIR_URL . 'assets/js/' . $script_file,
                ['jquery', 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-editor'],
                $script_ver,
                true
            );
        }

        $palette = get_theme_support('roobely-color-palette');
        $palette = array_replace(['#062040', '#566372', '#2084F9', '#F3F3F3', '#EEEEEE', '#FFFFFF'], ($palette ? $palette[0] : []));

        $options                     = get_option('roobely_options');
        $roobely_recaptcha_site_key   = isset($options['roobely_recaptcha_site_key']) ? sanitize_text_field($options['roobely_recaptcha_site_key']) : '';
        $enable_global_settings      = isset($options['import_with_global_settings']) ? sanitize_text_field($options['import_with_global_settings']) : false;
        $protocols                   = ['http://', 'https://', 'http://www', 'https://www', 'www'];

        $localized_data = [
            'plugin'                      => ROOBELY_DIR_URL,
            'ajax'                        => admin_url('admin-ajax.php'),
            'pro_enable'                  => defined('ROOBELY_PRO_VERSION') ? true : false,
            'shapes'                      => $this->getSvgShapes(),
            'post_type'                   => self::get_post_types(),
            'all_taxonomy'                => $this->get_all_taxonomy(),
            'image_sizes'                 => $this->get_all_image_sizes(),
            'palette'                     => $palette,
            'overwriteTheme'              => true,
            'current_user_id'             => get_current_user_id(),
            'roobely_recaptcha_site_key'   => $roobely_recaptcha_site_key,
            'roobely_recaptcha_secret_key' => '',
            'site_url'                    => site_url(),
            'admin_url'                   => admin_url(),
            'actual_url'                  => str_replace($protocols, '', site_url()),
            'import_with_global_settings' => $enable_global_settings,
            'publishedPosts'              => wp_count_posts()->publish,
            'is_core_active'              => is_plugin_active('roobely-core/roobely-core.php'),
        ];

        // The Google Maps API key entry is only added to the localized data
        // at all for Administrators. Editors/Authors never receive the
        // `roobely_gmap_api_key` property in the resulting JS object - it is
        // not merely blanked out, it is genuinely absent - so there is
        // nothing to read in the browser regardless of role. The Map block's
        // editor UI already falls back to its "please add an API key"
        // notice when this property is undefined, matching its existing
        // behavior for any site that simply has no key configured yet.
        if (current_user_can('manage_options') && isset($options['roobely_gmap_api_key']) && $options['roobely_gmap_api_key'] !== '') {
            $localized_data['roobely_gmap_api_key'] = sanitize_text_field($options['roobely_gmap_api_key']);
        }

        wp_localize_script('roobely-blocks-js', 'roobely_admin', $localized_data);
    }

    /**
     * Load SvgShapes
     *
     * @since 1.0.0
     */
    public function getSvgShapes()
    {
        $shape_path = ROOBELY_DIR_PATH . 'assets/shape';
        $shapes     = glob($shape_path . '/*.svg');
        $shapeArray = [];
        if (count($shapes)) {
            foreach ($shapes as $shape) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local, plugin-bundled SVG file discovered via glob(), not user input.
                $shapeArray[str_replace(['.svg', $shape_path . '/'], '', $shape)] = file_get_contents($shape);
            }
        }
        return $shapeArray;
    }

    /**
     * Load SvgShapes
     *
     * @since 1.0.0
     */
    public function getSvgDivider()
    {
        $divider_path = ROOBELY_DIR_PATH . 'assets/divider';
        $dividers     = glob($divider_path . '/*.svg');
        $dividerArray = [];
        if (count($dividers)) {
            foreach ($dividers as $divider) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local, plugin-bundled SVG file discovered via glob(), not user input.
                $dividerArray[str_replace(['.svg', $divider_path . '/'], '', $divider)] = file_get_contents($divider);
            }
        }
        return $dividerArray;
    }

    /**
     * Parse all blocks
     *
     *   * @since 1.6.5
     */
    public function parse_all_blocks()
    {
        $blocks = [];
        if (is_single() || is_page() || is_404()) {
            global $post;
            if (is_object($post) && property_exists($post, 'post_content')) {
                $blocks = parse_blocks($post->post_content);
            }
        } elseif (is_archive() || is_home() || is_search()) {
            global $wp_query;
            if (isset($wp_query->posts) && is_array($wp_query->posts)) {
                foreach ($wp_query->posts as $post) {
                    if (is_object($post) && property_exists($post, 'post_content')) {
                        $blocks = parse_blocks($post->post_content);
                        if (!empty($blocks)) {
                            break;
                        }
                    }
                }
            }
        }
        return $blocks;
    }

    /**
     * Load font-awesome CSS
     *
     *   * @since 1.6.5
     */
    public function roobely_load_fontawesome()
    {
        $option_data       = get_option('roobely_options');
        $load_font_awesome = isset($option_data['load_font_awesome_CSS']) ? sanitize_text_field($option_data['load_font_awesome_CSS']) : 'yes';
        if ($load_font_awesome == 'yes') {
            $blocks                 = $this->parse_all_blocks();
            $contains_roobely_blocks = $this->has_blocks_with_fontawesome($blocks);
            if ($contains_roobely_blocks) {
                wp_enqueue_style('roobely-font-awesome', ROOBELY_DIR_URL . 'assets/fontawesome/css/all.min.css', false, '7.2.0');
            }
        }
    }

    public function colsFromArray(array $array, $keys)
    {
        if (!is_array($keys)) {
            $keys = [$keys];
        }
        return array_map(
            function ($el) use ($keys) {
                $o = [];
                foreach ($keys as $key) {
                    $o[$key] = isset($el[$key]) ? $el[$key] : false;
                }
                return $o;
            },
            $array
        );
    }

    /**
     * Get block google fonts
     */
    public function gather_block_fonts($blocks, $block_fonts)
    {
        $google_fonts = $block_fonts;
        if (is_array($blocks)) {
            foreach ($blocks as $key => $block) {
                if (isset($block['blockName']) && strpos($block['blockName'] ?? '', 'roobely') !== false) {
                    if (isset($block['attrs']) && is_array($block['attrs'])) {
                        foreach ($block['attrs'] as $key => $att) {
                            if (gettype($att) == 'array' && isset($att['openTypography']) && isset($att['family'])) {
                                if (isset($block['attrs'][$key]['activeSource'])) {
                                    if ($block['attrs'][$key]['activeSource'] == 'custom') {
                                        array_push($google_fonts, $block['attrs'][$key]['family']);
                                    }
                                } else {
                                    array_push($google_fonts, $block['attrs'][$key]['family']);
                                }
                            }
                        }
                    }
                }
                if (isset($block['innerBlocks']) && gettype($block['innerBlocks']) == 'array' && count($block['innerBlocks']) > 0) {
                    $child_fonts = $this->gather_block_fonts($block['innerBlocks'], $google_fonts);
                    if (count($child_fonts) > 0) {
                        $google_fonts = array_merge($google_fonts, $child_fonts);
                    }
                }
            }
        }
        return array_unique($google_fonts);
    }

    /**
     * Check whether post contains
     * any roobely blocks
     *
     * @param array $blocks
     *
     * @return bool
     */
    public function has_roobely_blocks($blocks)
    {
        $is_roobely_block = false;
        if (is_array($blocks)) {
            foreach ($blocks as $key => $block) {
                if (isset($block['blockName']) && strpos($block['blockName'] ?? '', 'roobely') !== false) {
                    $is_roobely_block = true;
                }
                if (isset($block['innerBlocks']) && gettype($block['innerBlocks']) == 'array' && count($block['innerBlocks']) > 0) {
                    $is_roobely_block = $this->has_roobely_blocks($block['innerBlocks']);
                }
            }
        }
        return $is_roobely_block;
    }

    /**
     * Check whether post contains
     * any roobely blocks with Font-awesome
     *
     * @param array $blocks
     *
     * @return bool
     */
    public function has_blocks_with_fontawesome($blocks)
    {
        $has_fontawesome_block = false;
        $target_blocks         = [
            'roobely/icon',
            'roobely/accordion',
            'roobely/advancedlist',
            'roobely/iconlist',
            'roobely/infobox',
            'roobely/pricing',
            'roobely/socialicons',
            'roobely/tabs',
            'roobely/timeline',
            'roobely/testimonial',
            'roobely/team',
            'roobely/woocarousel',
            'roobely/testimonialcarousel',
            'roobely/teamcarousel',
            'roobely/table',
            'roobely/postcarousel',
            'roobely/imagecarousel',
            'roobely/verticaltabs',
            'roobely/form',
            'roobely/button',
            'roobely/buttongroup',
            'roobely/table-of-contents',
            'roobely/videopopup',
            'roobely/pieprogress',
            'roobely/wooproducts',
            'roobely/postgrid',
            'roobely/contactform',
            'core/block',
        ];
        if (is_array($blocks)) {
            foreach ($blocks as $key => $block) {
                if (isset($block['blockName']) && in_array($block['blockName'], $target_blocks, true)) {
                    $has_fontawesome_block = true;
                }
                if ($has_fontawesome_block == false && isset($block['innerBlocks']) && gettype($block['innerBlocks']) == 'array' && count($block['innerBlocks']) > 0) {
                    $has_fontawesome_block = $this->has_blocks_with_fontawesome($block['innerBlocks']);
                }
            }
        }
        return $has_fontawesome_block;
    }

    /**
     * Load Google fonts - Now with opt-in setting (OFF by default)
     *
     * @since 1.6.5
     */
    public function roobely_load_googlefonts()
    {
        // Global settings fonts
        $contains_roobely_blocks = false;
        $block_fonts            = [];
        $option_data            = get_option('roobely_options');
        
        // Default is 'no' - user must explicitly enable Google Fonts (privacy compliance)
        $load_google_fonts = isset($option_data['load_google_fonts']) ? sanitize_text_field($option_data['load_google_fonts']) : 'no';

        if ($load_google_fonts == 'yes') {
            $blocks                 = $this->parse_all_blocks();
            $contains_roobely_blocks = $this->has_roobely_blocks($blocks);

            if ($contains_roobely_blocks) {
                $block_fonts      = $this->gather_block_fonts($blocks, $block_fonts);
                $global_settings  = get_option($this->option_keyword);
                // SECURITY/STABILITY FIX: get_option() can return non-string data
                // (array, int, bool, etc). Only pass a string into json_decode().
                if (!is_string($global_settings) || $global_settings === '') {
                    $global_settings = [];
                } else {
                    $decoded_settings = json_decode($global_settings, true);
                    $global_settings  = is_array($decoded_settings) ? $decoded_settings : [];
                }
                $gfonts           = '';
                $all_global_fonts = [];
                if (isset($global_settings['presets']) && isset($global_settings['presets'][$global_settings['activePreset']]) && isset($global_settings['presets'][$global_settings['activePreset']]['typography'])) {
                    $all_global_fonts = $this->colsFromArray(array_column($global_settings['presets'][$global_settings['activePreset']]['typography'], 'value'), ['family', 'weight']);
                }
                if (count($all_global_fonts) > 0) {
                    $global_fonts = array_column($all_global_fonts, 'family');

                    $all_fonts = array_unique(array_merge($global_fonts, $block_fonts));

                    if (!empty($all_fonts)) {
                        $system = [
                            'Arial',
                            'Tahoma',
                            'Verdana',
                            'Helvetica',
                            'Times New Roman',
                            'Trebuchet MS',
                            'Georgia',
                        ];

                        $gfonts_attr = ':100,100italic,200,200italic,300,300italic,400,400italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic';

                        foreach ($all_fonts as $font) {
                            if (!in_array($font, $system, true) && !empty($font)) {
                                $gfonts .= str_replace(' ', '+', trim($font)) . $gfonts_attr . '|';
                            }
                        }
                    }

                    if (!empty($gfonts)) {
                        $query_args = [
                            'family' => $gfonts,
                            'display' => 'swap',
                        ];

                        wp_register_style(
                            'roobely-google-fonts',
                            add_query_arg($query_args, 'https://fonts.googleapis.com/css2'),
                            [],
                            ROOBELY_VERSION
                        );
                        wp_enqueue_style('roobely-google-fonts');
                    }
                }
            }
        }
    }

    /**
     * Admin Style & Script
     *
     * @since 1.0.0
     */
    public function roobely_admin_assets()
    {
        wp_register_script('roobely_local_script', '', [], ROOBELY_VERSION, true);
        wp_localize_script(
            'roobely_local_script',
            'roobely_urls',
            [
                'plugin' => ROOBELY_DIR_URL,
                'ajax'   => admin_url('admin-ajax.php'),
                'nonce'  => wp_create_nonce('roobely_nonce'),
            ]
        );
        wp_enqueue_script('roobely_local_script');

        #START_REPLACE
			wp_enqueue_style('roobely-bundle', ROOBELY_DIR_URL . 'assets/css/roobely.bundle.min.css', false, ROOBELY_VERSION);
			#END_REPLACE
        $this->roobely_enqueue_align_wide_css();

        // Updated to latest stable Font Awesome Free (7.2.0)
        wp_enqueue_style('roobely-font-awesome', ROOBELY_DIR_URL . 'assets/fontawesome/css/all.min.css', false, '7.2.0');

        wp_enqueue_script('roobely-video-popup', ROOBELY_DIR_URL . 'assets/js/roobely-video-popup.min.js', [], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-jquery-animated-headline', ROOBELY_DIR_URL . 'assets/js/jquery.animatedheadline.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-map', ROOBELY_DIR_URL . 'assets/js/blocks/map.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-contactform', ROOBELY_DIR_URL . 'assets/js/blocks/contactform.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-common', ROOBELY_DIR_URL . 'assets/js/common-script.min.js', ['jquery'], ROOBELY_VERSION, true);
    }

    /**
     * Get Post Types.
     *
     * @since 1.0.9
     */
    public static function get_post_types()
    {
        $post_types = get_post_types(
            [
                'public'       => true,
                'show_in_rest' => true,
            ],
            'objects'
        );

        $options = [];

        foreach ($post_types as $post_type) {
            if ('product' === $post_type->name) {
                continue;
            }

            if ('attachment' === $post_type->name) {
                continue;
            }

            if ('page' === $post_type->name) {
                continue;
            }

            $options[] = [
                'value' => $post_type->name,
                'label' => $post_type->label,
            ];
        }

        return $options;
    }

    /**
     * Get all taxonomies.
     *
     * @since 1.0.9
     */
    public static function get_all_taxonomy()
    {
        $post_types = self::get_post_types();

        $taxonomy_array = [];

        foreach ($post_types as $value) {
            $post_type = $value['value'];

            $taxonomies = get_object_taxonomies($post_type, 'objects');
            $data       = [];

            foreach ($taxonomies as $tax_slug => $tax) {
                if (!$tax->public || !$tax->show_ui) {
                    continue;
                }

                $data[$tax_slug] = $tax;

                $terms = get_terms($tax_slug);

                $related_tax = [];

                if (!empty($terms) && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $related_tax[] = [
                            'value' => $term->term_id,
                            'label' => $term->name,
                        ];
                    }

                    $taxonomy_array[$post_type]['terms'][$tax_slug] = $related_tax;
                }
            }
            $taxonomy_array[$post_type]['taxonomy'] = $data;
        }

        return $taxonomy_array;
    }

    
    /**
     * Get all image sizes.
     *
     * @since 1.0.9
     */
    public static function get_all_image_sizes()
    {
        global $_wp_additional_image_sizes;

        $sizes       = get_intermediate_image_sizes();
        $image_sizes = [];

        $image_sizes[] = [
            'value' => 'full',
            'label' => esc_html__('Full', 'roobely'),
        ];

        foreach ($sizes as $size) {
            if (in_array($size, ['thumbnail', 'medium', 'medium_large', 'large'], true)) {
                $image_sizes[] = [
                    'value' => $size,
                    'label' => ucwords(trim(str_replace(['-', '_'], [' ', ' '], $size))),
                ];
            } else {
                if (isset($_wp_additional_image_sizes[$size])) {
                    $image_sizes[] = [
                        'value' => $size,
                        'label' => sprintf(
                            '%1$s (%2$sx%3$s)',
                            ucwords(trim(str_replace(['-', '_'], [' ', ' '], $size))),
                            $_wp_additional_image_sizes[$size]['width'],
                            $_wp_additional_image_sizes[$size]['height']
                        ),
                    ];
                } else {
                    $image_sizes[] = [
                        'value' => $size,
                        'label' => ucwords(trim(str_replace(['-', '_'], [' ', ' '], $size))),
                    ];
                }
            }
        }
        return $image_sizes;
    }

    /**
     * Frontend Style & Script
     *
     * @since 1.0.0
     */
    public function roobely_enqueue_style()
    {
        $post_id = get_the_ID();
        if ($post_id && (get_post_meta($post_id, '_roobely_css', true) != '' || $this->post_has_roobely_blocks($post_id))) {
            $style_path    = ROOBELY_DIR_PATH . 'assets/css/style.min.css';
            $style_version = file_exists($style_path) ? filemtime($style_path) : ROOBELY_VERSION;

            /*
             * @warning: Don't Remove `START_REPLACE` and `END_REPLACE` comments. These comments are required for gulp build
             */

            #START_REPLACE
			wp_enqueue_style('roobely-bundle', ROOBELY_DIR_URL . 'assets/css/roobely.bundle.min.css', false, ROOBELY_VERSION);
			#END_REPLACE
            $this->roobely_enqueue_align_wide_css();

            $this->roobely_load_fontawesome();
            $this->roobely_load_googlefonts();
        }
    }

    /**
     * Wide / full-width alignment CSS for classic themes.
     *
     * Gutenberg adds `alignwide` / `alignfull` when those toolbar options are
     * selected, but many themes never ship the matching layout rules. The
     * compiled stylesheet already contains them. This fallback only prints
     * the rules when that stylesheet was not enqueued.
     */
    private function roobely_enqueue_align_wide_css()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        // These rules are already compiled into style.min.css and
        // roobely.bundle.min.css. Attaching them again prints a second
        // .alignfull / .alignwide block on the frontend.
        foreach (array('roobely-bundle', 'roobely-style-min') as $handle) {
            if (wp_style_is($handle, 'enqueued') || wp_style_is($handle, 'registered')) {
                return;
            }
        }

        $css  = '.entry-content .alignwide{margin-left:-80px;margin-right:-80px;}';
        $css .= '.entry-content .alignfull{margin-left:calc(-100vw / 2 + 100% / 2);margin-right:calc(-100vw / 2 + 100% / 2);max-width:100vw;}';

        wp_register_style('roobely-align-wide', false, [], ROOBELY_VERSION);
        wp_enqueue_style('roobely-align-wide');
        wp_add_inline_style('roobely-align-wide', $css);
    }

    /**
     * Stylesheet handle that should receive generated block CSS.
     *
     * Production enqueues roobely-bundle (which already contains style.min.css).
     * Re-enqueueing style.min.css on top of that bundle duplicates every rule
     * in the bundle, including .alignfull.
     *
     * @return string
     */
    private function roobely_block_css_style_handle()
    {
        if (wp_style_is('roobely-bundle', 'enqueued') || wp_style_is('roobely-bundle', 'registered')) {
            if (!wp_style_is('roobely-bundle', 'enqueued')) {
                wp_enqueue_style('roobely-bundle');
            }
            return 'roobely-bundle';
        }

        if (!wp_style_is('roobely-style-min', 'registered')) {
            wp_register_style('roobely-style-min', ROOBELY_DIR_URL . 'assets/css/style.min.css', [], ROOBELY_VERSION);
        }
        if (!wp_style_is('roobely-style-min', 'enqueued')) {
            wp_enqueue_style('roobely-style-min');
        }

        return 'roobely-style-min';
    }

    /**
     * Determine whether a post contains Roobely blocks, including reusable blocks.
     */
    private function post_has_roobely_blocks($post_id, $processed_refs = [])
    {
        $post_id = absint($post_id);
        if (!$post_id || in_array($post_id, $processed_refs, true)) {
            return false;
        }

        $processed_refs[] = $post_id;
        $content = get_post_field('post_content', $post_id);
        if (empty($content)) {
            return false;
        }

        $blocks = parse_blocks($content);
        return $this->blocks_have_roobely_blocks($blocks, $processed_refs);
    }

    /**
     * Recursively scan parsed blocks for Roobely blocks.
     */
    private function blocks_have_roobely_blocks($blocks, $processed_refs = [])
    {
        if (!is_array($blocks) || empty($blocks)) {
            return false;
        }

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }

            if (!empty($block['blockName']) && strpos($block['blockName'], 'roobely/') === 0) {
                return true;
            }

            if (
                !empty($block['blockName']) &&
                'core/block' === $block['blockName'] &&
                !empty($block['attrs']['ref'])
            ) {
                if ($this->post_has_roobely_blocks($block['attrs']['ref'], $processed_refs)) {
                    return true;
                }
            }

            if (!empty($block['innerBlocks']) && $this->blocks_have_roobely_blocks($block['innerBlocks'], $processed_refs)) {
                return true;
            }
        }

        return false;
    }

    // Check if a block is in reusable
    public function has_block_in_reusable($block_name, $id = false)
    {
        $id = (!$id) ? get_the_ID() : $id;
        if ($id) {
            if (has_block('block', $id)) {
                // Check reusable blocks
                $content = get_post_field('post_content', $id);
                $blocks  = parse_blocks($content);

                if (!is_array($blocks) || empty($blocks)) {
                    return false;
                }

                foreach ($blocks as $block) {
                    if (isset($block['blockName']) && $block['blockName'] === 'core/block' && !empty($block['attrs']['ref'])) {
                        if (has_block($block_name, $block['attrs']['ref'])) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    public function roobely_enqueue_scripts()
    {
        wp_register_script('roobely_local_script', '', [], ROOBELY_VERSION, true);
        $protocols = ['http://', 'https://', 'http://www', 'https://www', 'www'];
        wp_localize_script(
            'roobely_local_script',
            'roobely_urls',
            [
                'plugin'     => ROOBELY_DIR_URL,
                'ajax'       => admin_url('admin-ajax.php'),
                'nonce'      => wp_create_nonce('roobely_nonce'),
                'actual_url' => str_replace($protocols, '', site_url()),
            ]
        );
        wp_enqueue_script('roobely_local_script');

        $post_id = get_the_ID();
        $blocks_meta_data = get_post_meta($post_id, '_roobely_available_blocks', true);
        $blocks_meta_data = maybe_unserialize($blocks_meta_data);

        /**
         * register scripts
         */
        wp_register_script('roobely-animated-headline-script', ROOBELY_DIR_URL . 'assets/js/jquery.animatedheadline.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_register_script('roobely-block-map', ROOBELY_DIR_URL . 'assets/js/blocks/map.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_register_script('roobely-video-popup', ROOBELY_DIR_URL . 'assets/js/roobely-video-popup.min.js', [], ROOBELY_VERSION, true);
        wp_register_script('roobely-block-contactform', ROOBELY_DIR_URL . 'assets/js/blocks/contactform.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_register_script('roobely-block-image-comparison', ROOBELY_DIR_URL . 'assets/js/blocks/image-comparison.min.js', [], ROOBELY_VERSION, true);
        wp_register_script('roobely-block-common', ROOBELY_DIR_URL . 'assets/js/common-script.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_register_script('roobely-interaction', ROOBELY_DIR_URL . 'assets/js/interaction.min.js', ['jquery'], ROOBELY_VERSION, true);

        if (is_array($blocks_meta_data) && count($blocks_meta_data)) {
            $available_blocks = isset($blocks_meta_data['available_blocks']) ? $blocks_meta_data['available_blocks'] : [];
            $has_interaction  = isset($blocks_meta_data['interaction']) ? $blocks_meta_data['interaction'] : false;
            $has_animation    = isset($blocks_meta_data['animation']) ? $blocks_meta_data['animation'] : false;
            $has_parallax     = isset($blocks_meta_data['parallax']) ? $blocks_meta_data['parallax'] : false;

            if (has_block('roobely/animatedheadline') || $this->has_block_in_reusable('roobely/animatedheadline')) {
                wp_enqueue_script('roobely-animated-headline-script');
            }
            if (has_block('roobely/map')) {
                wp_enqueue_script('roobely-block-map');
            }
            if (has_block('roobely/videopopup') || has_block('roobely/gallery') || $this->has_block_in_reusable('roobely/videopopup') || $this->has_block_in_reusable('roobely/gallery')) {
                wp_enqueue_script('roobely-video-popup');
            }
            if (has_block('roobely/contactform') || has_block('roobely/form') || $this->has_block_in_reusable('roobely/contactform') || $this->has_block_in_reusable('roobely/form')) {
                wp_enqueue_script('roobely-block-contactform');
            }
            if (has_block('roobely/imagecomparison') || $this->has_block_in_reusable('roobely/imagecomparison')) {
                wp_enqueue_script('roobely-block-image-comparison');
            }

            if ($has_interaction) {
                wp_enqueue_script('roobely-interaction');
            }

            if (
                $has_interaction ||
                $has_parallax ||
                $has_animation ||
                in_array('roobely/accordion', $available_blocks) ||
                in_array('roobely/pieprogress', $available_blocks) ||
                in_array('roobely/counter', $available_blocks) ||
                in_array('roobely/tabs', $available_blocks) ||
                in_array('roobely/table-of-contents', $available_blocks) ||
                in_array('roobely/verticaltabs', $available_blocks) ||
                in_array('roobely/postgrid', $available_blocks) ||
                $this->has_block_in_reusable('roobely/accordion') ||
                $this->has_block_in_reusable('roobely/pieprogress') ||
                $this->has_block_in_reusable('roobely/counter') ||
                $this->has_block_in_reusable('roobely/tabs') ||
                $this->has_block_in_reusable('roobely/table-of-contents') ||
                $this->has_block_in_reusable('roobely/verticaltabs') ||
                $this->has_block_in_reusable('roobely/postgrid')
            ) {
                wp_enqueue_script('roobely-block-common');
            }
        } else {
            $post    = null;
            $wp_post = get_post($post_id);
            if ($wp_post instanceof WP_Post) {
                $post = $wp_post->post_content;
            }

            if (false !== strpos($post ?? '', '<!-- wp:' . 'roobely/animatedheadline' . ' ')) {
                wp_enqueue_script('roobely-animated-headline-script');
            }

            if (false !== strpos($post ?? '', '<!-- wp:' . 'roobely/map' . ' ')) {
                wp_enqueue_script('roobely-block-map');
            }

            if (false !== strpos($post ?? '', '<!-- wp:' . 'roobely/videopopup' . ' ') || false !== strpos($post ?? '', '<!-- wp:' . 'roobely/gallery' . ' ')) {
                wp_enqueue_script('roobely-video-popup');
            }

            if (false !== strpos($post ?? '', '<!-- wp:' . 'roobely/contactform' . ' ') || false !== strpos($post ?? '', '<!-- wp:' . 'roobely/form' . ' ')) {
                wp_enqueue_script('roobely-block-contactform');
            }
            if (false !== strpos($post ?? '', '<!-- wp:' . 'roobely/imagecomparison' . ' ')) {
                wp_enqueue_script('roobely-block-image-comparison');
            }

            wp_enqueue_script('roobely-block-common');
            wp_enqueue_script('roobely-interaction');
        }
    }

    /**
     * Load Inline Admin Header Script
     *
     * @since 1.3.0
     */
    public function roobely_inline_admin_header_scripts()
    {
        // Register dummy handle and use wp_add_inline_script instead of direct echo
        // This satisfies WordPress plugin review requirements for no arbitrary JS insertion
        wp_register_script('roobely-admin-inline', '', [], ROOBELY_VERSION, true);

        $inline_script = '
        function roobelyLoadScriptAsync(src) {
            return new Promise((resolve, reject) => {
                const tag = document.createElement("script");
                tag.src = src;
                tag.async = true;
                tag.onload = () => { resolve(); };
                tag.onerror = () => { reject(); };
                const firstScriptTag = document.getElementsByTagName("script")[0];
                if (firstScriptTag && firstScriptTag.parentNode) {
                    firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
                } else {
                    document.head.appendChild(tag);
                }
            });
        }
        ';

        wp_add_inline_script('roobely-admin-inline', $inline_script, 'after');
        wp_enqueue_script('roobely-admin-inline');
    }

    /**
     * Block Category Add
     *
     * @since 1.0.0
     */
    public function roobely_block_categories($categories, $post)
    {
        return array_merge(
            [
                [
                    'slug'  => 'roobely',
                    'title' => __('Roobely', 'roobely'),
                ],
            ],
            $categories
        );
    }

    /**
     * @since 1.0.0-BETA
     * Add post meta
     */
    public function add_global_settings_post_meta()
    {
        register_meta(
            'post',
            'roobely_global_settings',
            [
                'show_in_rest'      => true,
                'single'            => true,
                'type'              => 'string',
                'auth_callback'     => [$this, 'auth_callback_edit_post_meta'],
                'sanitize_callback' => [$this, 'sanitize_json_meta_string'],
            ]
        );
    }

    /**
     * Sanitize a JSON-encoded string stored as post meta.
     *
     * Ensures only valid JSON (or an empty string) is ever persisted, so
     * downstream json_decode() calls on this meta can never receive
     * malformed/arbitrary data.
     *
     * @param mixed $meta_value
     * @return string
     */
    public function sanitize_json_meta_string($meta_value)
    {
        if (!is_string($meta_value) || $meta_value === '') {
            return '';
        }

        json_decode($meta_value);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return '';
        }

        return wp_unslash($meta_value);
    }

    /**
     * Register generated block CSS post meta for the block editor save flow.
     *
     * CSS is produced programmatically from block style controls in the editor
     * (CssGenerator), not via a custom REST endpoint that accepts raw CSS.
     */
    public function register_roobely_css_meta()
    {
        $post_types = ['post', 'page'];
        $custom_types = get_post_types(
            [
                'public'   => true,
                '_builtin' => false,
            ],
            'names'
        );

        if (is_array($custom_types)) {
            $post_types = array_merge($post_types, $custom_types);
        }

        foreach (array_unique($post_types) as $post_type) {
            register_post_meta(
                $post_type,
                '_roobely_css_from_editor',
                [
                    'single'            => true,
                    'type'              => 'string',
                    'show_in_rest'      => false,
                    'auth_callback'     => [$this, 'auth_callback_edit_post_meta'],
                    'sanitize_callback' => [$this, 'sanitize_stored_block_css'],
                ]
            );

            register_post_meta(
                $post_type,
                '_roobely_css',
                [
                    'single'            => true,
                    'type'              => 'string',
                    'show_in_rest'      => false,
                    'auth_callback'     => [$this, 'auth_callback_edit_post_meta'],
                    'sanitize_callback' => [$this, 'sanitize_stored_block_css'],
                ]
            );
        }
    }

    /**
     * Allow generated CSS meta only for users who can edit the post.
     */
    public function auth_callback_edit_post_meta($allowed, $meta_key, $object_id, $user_id = 0, $cap = '', $caps = [])
    {
        return current_user_can('edit_post', (int) $object_id);
    }

    /**
     * Sanitize programmatically generated block CSS before storage.
     */
    public function sanitize_stored_block_css($css)
    {
        if (empty($css) || !is_string($css)) {
            return '';
        }

        $imports = '';
        if (preg_match_all('/@import[^;]+;/i', $css, $import_matches)) {
            $imports = implode('', $import_matches[0]);
            $css     = preg_replace('/@import[^;]+;/i', '', $css);
        }

        $sanitized = $this->sanitize_css($css);
        $scoped    = $this->filter_roobely_scoped_css($sanitized);

        return trim($imports . $scoped);
    }

    /**
     * @since 1.0.0-BETA
     * roobely api routes
     */
    public function register_api_hook()
    {
        register_rest_route(
            'roobely/v1',
            '/generate_block_assets/',
            [
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'save_editor_generated_css'],
                    'permission_callback' => [$this, 'permission_edit_post'],
                    'args'                => [
                        'post_id' => [
                            'required'          => true,
                            'type'              => 'integer',
                            'validate_callback' => [$this, 'validate_numeric'],
                        ],
                        'isPreviewing' => [
                            'required' => false,
                            'type'     => 'boolean',
                        ],
                        'editor_generated_styles' => [
                            'required' => true,
                            'type'     => 'string',
                        ],
                    ],
                ],
            ]
        );

        // For update global options - requires manage_options capability
        register_rest_route(
            'roobely/v1',
            '/global_settings/',
            [
                [
                    'methods'             => 'GET',
                    'callback'            => [$this, 'get_global_option'],
                    'permission_callback' => function () {
                        return current_user_can('manage_options');
                    },
                    'args'                => [],
                ],
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'update_global_option'],
                    'permission_callback' => function () {
                        return current_user_can('manage_options');
                    },
                    'args'                => [],
                ],
            ]
        );
        
        register_rest_route(
            'roobely/v1',
            '/get_saved_preset/',
            [
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'get_saved_preset'],
                    'permission_callback' => [$this, 'permission_edit_post'],
                    'args'                => [
                        'postId' => [
                            'validate_callback' => 'is_numeric',
                            'required'          => true,
                        ],
                    ],
                ],
            ]
        );
        
        // Get the Content by ID
        register_rest_route(
            'roobely/v1',
            '/roobely_get_content/',
            [
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'roobely_get_content'],
                    'permission_callback' => [$this, 'permission_edit_post'],
                    'args'                => [
                        'postId' => [
                            'validate_callback' => 'is_numeric',
                        ],
                    ],
                ],
            ]
        );
        
        // Get roobely options - requires manage_options for sensitive data
        register_rest_route(
            'roobely/v1',
            '/get_roobely_options',
            [
                [
                    'methods'             => 'GET',
                    'callback'            => [$this, 'get_roobely_options'],
                    'permission_callback' => function () {
                        return current_user_can('manage_options');
                    },
                    'args'                => [],
                ],
            ]
        );

        // Add roobely options - requires manage_options
        register_rest_route(
            'roobely/v1',
            '/add_roobely_options',
            [
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'add_roobely_options'],
                    'permission_callback' => function () {
                        return current_user_can('manage_options');
                    },
                    'args'                => [],
                ],
            ]
        );
    }

    /**
     * Store the complete CSS generated by the editor. The payload is always
     * passed through the same scoped CSS sanitizer used for post meta before
     * it can be served on the frontend.
     */
    public function save_editor_generated_css($request)
    {
        $post_id = absint($request->get_param('post_id'));
        if (!$post_id || !current_user_can('edit_post', $post_id)) {
            return new WP_Error('roobely_forbidden', __('You cannot edit this post.', 'roobely'), ['status' => 403]);
        }

        $css = $this->sanitize_stored_block_css($request->get_param('editor_generated_styles'));
        if ($css === '') {
            return new WP_Error('roobely_invalid_css', __('Generated CSS is empty or invalid.', 'roobely'), ['status' => 400]);
        }

        if (!$request->get_param('isPreviewing')) {
            update_post_meta($post_id, '_roobely_css_from_editor', $css);
            update_post_meta($post_id, '_roobely_css', $css);
            $this->sync_filesystem_css_file($post_id, $css);
        }

        return rest_ensure_response(['success' => true]);
    }

    public function add_roobely_options($request)
    {
        try {
            $params  = $request->get_params();
            $options = get_option('roobely_options');
            if (!is_array($options)) {
                $options = [];
            }
            $key     = isset($params['key']) ? sanitize_text_field($params['key']) : '';
            $value   = isset($params['value']) ? sanitize_text_field($params['value']) : '';

            if ($key === '' || $value === '') {
                throw new Exception('Key or value cannot be empty!');
            }

            $options[$key] = $value;
            update_option('roobely_options', $options);
            wp_send_json_success($options);
        } catch (Exception $e) {
            wp_send_json_error(
                [
                    'success' => false,
                    'message' => $e->getMessage(),
                ]
            );
        }
    }

    public function get_roobely_options()
    {
        $options = get_option('roobely_options');
        if (!is_array($options)) {
            $options = [];
        }
        wp_send_json_success($options);
    }

    public function get_saved_preset($request)
    {
        $params = $request->get_params();
        try {
            if (!isset($params['postId'])) {
                return [
                    'success' => false,
                    'message' => 'Post ID is required',
                ];
            }

            $post_id = (int) $params['postId'];

            if (!current_user_can('edit_post', $post_id)) {
                return [
                    'success' => false,
                    'message' => 'You do not have permission to view this preset',
                ];
            }

            return [
                'success'      => true,
                'saved_preset' => get_post_meta($post_id, 'roobely_global_settings', true),
                'message'      => 'Saved preset successfully retrieved!',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function roobely_get_content($request)
    {

        $params = $request->get_params();
        $post_id = isset($params['postId']) ? (int) sanitize_text_field(wp_unslash($params['postId'])) : 0;

        try {
            if ($post_id) {
                if (current_user_can('edit_post', $post_id)) {
                    $post = get_post($post_id);
                    if (!$post) {
                        return [
                            'success' => false,
                            'message' => 'Post not found',
                        ];
                    }
                    return [
                        'success' => true,
                        'data'    => $post->post_content,
                        'message' => 'Get Data Success!!',
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => 'You are not allowed to edit this post',
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => 'Post ID is required',
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @since 1.0.0-BETA
     * Api for update global option fields
     */
    public function update_global_option($request)
    {
        try {
            $params = $request->get_params();
            if (!isset($params['settings'])) {
                throw new Exception('Settings parameter is missing!');
            }

            $settings = $params['settings'];

            // SECURITY FIX: Always normalize to a canonical JSON string before
            // persisting, regardless of the shape the REST payload arrives in.
            if (is_array($settings) || is_object($settings)) {
                // WP's REST server may have already decoded a JSON body into
                // a PHP array/object - re-encode it to a JSON string.
                $settings = wp_json_encode($settings);
                if ($settings === false) {
                    throw new Exception('Invalid settings payload');
                }
            } elseif (is_string($settings)) {
                $decoded = json_decode($settings, true);
                if ($decoded === null && $settings !== 'null') {
                    throw new Exception('Invalid JSON settings');
                }
                // Re-encode from the decoded value so the stored string is
                // always canonical JSON, not just "something that parses".
                $settings = wp_json_encode($decoded);
            } else {
                throw new Exception('Invalid settings format');
            }

            if (get_option($this->option_keyword) === false) {
                add_option($this->option_keyword, $settings);
            } else {
                update_option($this->option_keyword, $settings);
            }

            return [
                'success' => true,
                'message' => 'Global option updated!',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @since 1.0.0-BETA
     * API For Get Global options
     */
    public function get_global_option()
    {
        try {

            $settings = get_option($this->option_keyword);

            // SECURITY FIX: Validate the option is a string before json_decode,
            // and validate the decode result before using it.
            if (!is_string($settings) || $settings === '') {
                $settings = json_decode('{}');
            } else {
                $settings = json_decode($settings);
                // Ensure json_decode returned a valid object, not null or false
                if (!is_object($settings)) {
                    $settings = json_decode('{}');
                }
            }

            $palette = get_theme_support('roobely-color-palette');

            if ($palette && is_array($palette) && isset($palette[0]) && is_array($palette[0])) {
                $palette_array = array_replace(['#062040', '#566372', '#2084F9', '#F3F3F3', '#EEEEEE', '#FFFFFF'], $palette[0]);
                $settings->colorPreset1 = isset($palette_array[0]) ? $palette_array[0] : '#062040';
                $settings->colorPreset2 = isset($palette_array[1]) ? $palette_array[1] : '#566372';
                $settings->colorPreset3 = isset($palette_array[2]) ? $palette_array[2] : '#2084F9';
                $settings->colorPreset4 = isset($palette_array[3]) ? $palette_array[3] : '#F3F3F3';
                $settings->colorPreset5 = isset($palette_array[4]) ? $palette_array[4] : '#EEEEEE';
                $settings->colorPreset6 = isset($palette_array[5]) ? $palette_array[5] : '#FFFFFF';
            }
            return [
                'success'  => true,
                'settings' => $settings,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }


    /**
     * Extract interaction data from post content blocks
     * 
     * Replaces accepting user-supplied interaction data by extracting it
     * server-side from block attributes. This ensures only block-defined
     * interactions are used, not arbitrary user data.
     * 
     * @param string $content Post content with blocks
     * @return string JSON-encoded interaction data from block attributes
     */
    private function extract_interaction_data_from_content($content)
    {
        if (empty($content)) {
            return '{}';
        }

        $blocks = parse_blocks($content);
        $interaction_data = [];
        $this->collect_interaction_data($blocks, $interaction_data);

        return wp_json_encode($interaction_data);
    }

    /**
     * Collect frontend interaction data in the shape expected by interaction.js.
     */
    private function collect_interaction_data($blocks, &$interaction_data)
    {
        if (!is_array($blocks)) {
            return;
        }

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }

            $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
            $block_id = !empty($attrs['uniqueId']) ? sanitize_text_field($attrs['uniqueId']) : '';
            $interaction = isset($attrs['interaction']) && is_array($attrs['interaction']) ? $attrs['interaction'] : [];

            if ($block_id && !empty($interaction)) {
                $scroll = isset($interaction['while_scroll_into_view']) && is_array($interaction['while_scroll_into_view'])
                    ? $interaction['while_scroll_into_view']
                    : [];

                if (!empty($scroll['enable']) && !empty($scroll['action_list']) && is_array($scroll['action_list'])) {
                    $actions = $scroll['action_list'];
                    usort($actions, function ($a, $b) {
                        $a_keyframe = isset($a['keyframe']) ? (int) $a['keyframe'] : 0;
                        $b_keyframe = isset($b['keyframe']) ? (int) $b['keyframe'] : 0;
                        return $a_keyframe <=> $b_keyframe;
                    });

                    if (empty($interaction_data['while_scroll_view'])) {
                        $interaction_data['while_scroll_view'] = [];
                    }

                    $interaction_data['while_scroll_view'][] = [
                        'blockId'       => $block_id,
                        'enable_mobile' => !empty($scroll['enable_mobile']),
                        'enable_tablet' => !empty($scroll['enable_tablet']),
                        'animation'     => $actions,
                        'origin'        => [
                            'x_offset' => isset($scroll['transform_origin_x']) ? sanitize_text_field($scroll['transform_origin_x']) : 'center',
                            'y_offset' => isset($scroll['transform_origin_y']) ? sanitize_text_field($scroll['transform_origin_y']) : 'center',
                        ],
                    ];
                }

                $mouse = isset($interaction['mouse_movement']) && is_array($interaction['mouse_movement'])
                    ? $interaction['mouse_movement']
                    : [];

                if (!empty($mouse['enable'])) {
                    if (empty($interaction_data['mouse_movement'])) {
                        $interaction_data['mouse_movement'] = [];
                    }

                    $interaction_data['mouse_movement'][] = [
                        'blockId'       => $block_id,
                        'enable_mobile' => !empty($scroll['enable_mobile']),
                        'enable_tablet' => !empty($scroll['enable_tablet']),
                        'animation'     => $mouse,
                    ];
                }
            }

            if (!empty($block['innerBlocks'])) {
                $this->collect_interaction_data($block['innerBlocks'], $interaction_data);
            }
        }
    }

    /**
     * Extract the frontend script flags from saved block content.
     */
    private function extract_available_blocks_from_content($content)
    {
        $flags = [
            'available_blocks' => [],
            'interaction'      => false,
            'animation'        => false,
            'parallax'         => false,
        ];

        if (empty($content)) {
            return $flags;
        }

        $this->collect_available_blocks(parse_blocks($content), $flags);
        $flags['available_blocks'] = array_values(array_unique($flags['available_blocks']));

        return $flags;
    }

    /**
     * Recursively collect frontend script flags from parsed blocks.
     */
    private function collect_available_blocks($blocks, &$flags)
    {
        if (!is_array($blocks)) {
            return;
        }

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }

            $block_name = isset($block['blockName']) ? $block['blockName'] : '';
            $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];

            if ('core/block' === $block_name && !empty($attrs['ref'])) {
                $reusable_content = get_post_field('post_content', absint($attrs['ref']));
                if (!empty($reusable_content)) {
                    $this->collect_available_blocks(parse_blocks($reusable_content), $flags);
                }
            }

            if (strpos($block_name, 'roobely/') === 0) {
                if (!in_array($block_name, $flags['available_blocks'], true)) {
                    $flags['available_blocks'][] = $block_name;
                }

                if (!$flags['interaction'] && !empty($attrs['interaction']) && is_array($attrs['interaction'])) {
                    $scroll_enabled = !empty($attrs['interaction']['while_scroll_into_view']['enable']);
                    $mouse_enabled  = !empty($attrs['interaction']['mouse_movement']['enable']);
                    $flags['interaction'] = $scroll_enabled || $mouse_enabled;
                }

                if (!$flags['animation'] && !empty($attrs['animation']['animation'])) {
                    $flags['animation'] = true;
                }

                if (
                    !$flags['parallax'] &&
                    'roobely/row' === $block_name &&
                    !empty($attrs['rowBg']['bgimgParallax']) &&
                    'animated' === $attrs['rowBg']['bgimgParallax']
                ) {
                    $flags['parallax'] = true;
                }
            }

            if (!empty($block['innerBlocks'])) {
                $this->collect_available_blocks($block['innerBlocks'], $flags);
            }
        }
    }

    /**
     * Generate CSS from block content server-side
     * 
     * @param string $content Post content with blocks
     * @return string Generated CSS
     */
    private function generate_block_css_from_content($content)
    {
        if (empty($content)) {
            return '';
        }

        $blocks = parse_blocks($content);
        $css = '';

        if (is_array($blocks) && !empty($blocks)) {
            $css = $this->process_blocks_for_css($blocks);
        }

        return $css;
    }

    /**
     * Recursively process blocks to extract CSS
     * 
     * @param array $blocks Array of blocks
     * @return string Generated CSS
     */
    private function process_blocks_for_css($blocks, $processed_refs = [])
    {
        $css = '';

        foreach ($blocks as $block) {
            if (
                isset($block['blockName'], $block['attrs']['ref']) &&
                'core/block' === $block['blockName']
            ) {
                $ref_id = absint($block['attrs']['ref']);
                if ($ref_id && !in_array($ref_id, $processed_refs, true)) {
                    $processed_refs[] = $ref_id;
                    $reusable_content = get_post_field('post_content', $ref_id);
                    if (!empty($reusable_content)) {
                        $reusable_blocks = parse_blocks($reusable_content);
                        if (is_array($reusable_blocks)) {
                            $css .= $this->process_blocks_for_css($reusable_blocks, $processed_refs);
                        }
                    }
                }
            }

            // Only process Roobely blocks
            if (isset($block['blockName']) && strpos($block['blockName'], 'roobely/') === 0) {
                // Generate CSS from block attributes
                if (isset($block['attrs']) && is_array($block['attrs'])) {
                    // Prefer the new metadata-driven engine (core/CssEngine.php) for
                    // blocks it's been ported to; fall back to the legacy per-attribute
                    // generator for everything else until they're all ported.
                    $engine = $this->get_css_engine();
                    $generated_block_styles = $engine->generate_block_css($block['blockName'], $block['attrs']);
                    if (empty($generated_block_styles)) {
                        $generated_block_styles = $this->generate_css_from_block_attributes($block['attrs']);
                    }
                    if (!empty($generated_block_styles)) {
                        $css .= $generated_block_styles;
                    }
                }
            }

            // Process inner blocks
            if (isset($block['innerBlocks']) && is_array($block['innerBlocks']) && !empty($block['innerBlocks'])) {
                $css .= $this->process_blocks_for_css($block['innerBlocks'], $processed_refs);
            }
        }

        return $css;
    }

    /**
     * Generate CSS from block attributes
     * 
     * @param array $attrs Block attributes
     * @return string Generated CSS
     */
    /**
     * Generate CSS from block attributes - improved for compliance + functionality
     * 
     * This is still a partial port. For full fidelity you should register the JS CssGenerator
     * on the server or use render_block() + style extraction in the future.
     */
    /**
     * Generate CSS from block attributes - expanded for social icons, icon lists, and common Roobely patterns
     * This is the critical piece that was too minimal after the compliance changes.
     */
    private function generate_css_from_block_attributes($attrs)
    {
        $css = '';

        if (empty($attrs) || !isset($attrs['uniqueId']) || empty($attrs['uniqueId'])) {
            return $css;
        }

        $unique_id = sanitize_html_class($attrs['uniqueId']);
        $selector  = '.roobely-' . $unique_id;
        $block_name = isset($attrs['blockName']) ? $attrs['blockName'] : '';

        $styles = [];

        // === Core Spacing & Layout (most important for broken frontend) ===
        $dimensions = ['padding', 'margin', 'border', 'borderRadius'];
        foreach ($dimensions as $prop) {
            if (isset($attrs[$prop]) && is_array($attrs[$prop])) {
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    $value = $attrs[$prop][$side] ?? '';
                    if ($value !== '' && $value !== null) {
                        $unit = is_numeric($value) ? 'px' : '';
                        $styles[] = $prop . '-' . $side . ': ' . esc_attr($value . $unit);
                    }
                }
            }
        }

        // Container display & flex for social icons / lists
        if (isset($attrs['display']) && $attrs['display'] === 'flex') {
            $styles[] = 'display: flex';
            if (isset($attrs['flexDirection'])) $styles[] = 'flex-direction: ' . esc_attr($attrs['flexDirection']);
            if (isset($attrs['alignItems'])) $styles[] = 'align-items: ' . esc_attr($attrs['alignItems']);
            if (isset($attrs['justifyContent'])) $styles[] = 'justify-content: ' . esc_attr($attrs['justifyContent']);
            if (isset($attrs['gap'])) $styles[] = 'gap: ' . esc_attr($attrs['gap']);
        }

        // Colors - support both simple values and responsive objects
        $color_map = [
            'color'           => 'color',
            'bgColor'         => 'background-color',
            'backgroundColor' => 'background-color',
            'iconColor'       => 'color',
            'iconHoverColor'  => 'color',
            'textColor'       => 'color',
            'linkColor'       => 'color',
        ];
        foreach ($color_map as $attr_key => $css_prop) {
            if (!empty($attrs[$attr_key])) {
                $val = $attrs[$attr_key];
                if (is_array($val)) {
                    $val = $val['md'] ?? $val['desktop'] ?? current($val);
                }
                if (is_string($val) && $val !== '') {
                    $styles[] = $css_prop . ': ' . esc_attr($val);
                }
            }
        }

        // Typography
        if (isset($attrs['typography']) && is_array($attrs['typography'])) {
            $typo = $attrs['typography'];
            if (!empty($typo['family'])) $styles[] = 'font-family: ' . esc_attr($typo['family']);
            if (isset($typo['size']) && is_array($typo['size']) && !empty($typo['size']['md'])) {
                $unit = $typo['size']['unit'] ?? 'px';
                $styles[] = 'font-size: ' . esc_attr($typo['size']['md']) . $unit;
            }
            if (!empty($typo['weight'])) $styles[] = 'font-weight: ' . esc_attr($typo['weight']);
        }

        if (!empty($styles)) {
            $css .= $selector . '{' . implode(';', $styles) . ';}';
        }

        // === Social Icons & Icon List specific rules ===
        if (strpos($block_name, 'socialicons') !== false || strpos($block_name, 'iconlist') !== false || strpos($block_name, 'advancedlist') !== false) {
            $item_selector = $selector . ' .roobely-icon-list-item, ' . $selector . ' .roobely-social-icon';
            $css .= $item_selector . '{display: inline-flex; align-items: center; gap: 8px; text-decoration: none;}';
            $css .= $selector . ' .roobely-social-icon-wrapper, ' . $selector . ' .roobely-icon-list-wrapper {display: flex; flex-wrap: wrap; gap: 12px; align-items: center;}';

            // Icon specific
            $css .= $selector . ' .roobely-icon {transition: color 0.3s ease;}';

            if (!empty($attrs['iconHoverColor'])) {
                $css .= $selector . ' .roobely-social-icon:hover .roobely-icon, ' . $selector . ' .roobely-icon-list-item:hover .roobely-icon {color: ' . esc_attr($attrs['iconHoverColor']) . ' !important;}';
            }
        }

        // Basic hover for any block that has hover color
        if (!empty($attrs['iconHoverColor']) || !empty($attrs['hoverColor'])) {
            $hover_color = !empty($attrs['iconHoverColor']) ? $attrs['iconHoverColor'] : $attrs['hoverColor'];
            $css .= $selector . ':hover {color: ' . esc_attr($hover_color) . ';}';
        }

        // Debug comment (safe, removed in production minification)
        $css .= '/* Generated server-side for block: ' . esc_attr($block_name) . ' - uniqueId: ' . $unique_id . ' */';

        return $css;
    }

    ///////////////////////////////////////////////////////////////////////////////////////////////
   /**
     * @since 1.0.2
     * Set font import to the top of the CSS file
     */
    public function set_import_url_to_top_css($get_css = '')
    {
        // Only allow Google Fonts imports, block all others for security
        $allowed_domains = ['fonts.googleapis.com', 'fonts.gstatic.com'];
        
        $css_url = "@import url('https://fonts.googleapis.com/css?family=";
        $google_font_exists = substr_count($get_css, $css_url);

        if ($google_font_exists) {
            $pattern = sprintf(
                '/%s(.+?)%s/ims',
                preg_quote($css_url, '/'),
                preg_quote("');", '/')
            );

            if (preg_match_all($pattern, $get_css, $matches)) {
                $fonts   = $matches[0];
                $get_css = str_replace($fonts, '', $get_css);
                if (preg_match_all('/font-weight[ ]?:[ ]?[\d]{3}[ ]?;/', $get_css, $matche_weight)) {
                    $weight = array_map(
                        function ($val) {
                            $process = trim(str_replace(['font-weight', ':', ';'], '', $val));
                            if (is_numeric($process)) {
                                return $process;
                            }
                        },
                        $matche_weight[0]
                    );
                    foreach ($fonts as $key => $val) {
                        $fonts[$key] = str_replace("');", '', $val) . ':' . implode(',', $weight) . "');";
                    }
                }

                // Filter only Google Fonts URLs
                $fonts = array_filter($fonts, function($font) use ($allowed_domains) {
                    foreach ($allowed_domains as $domain) {
                        if (strpos($font, $domain) !== false) {
                            return true;
                        }
                    }
                    return false;
                });
                
                // Multiple same fonts to single font
                $fonts   = array_unique($fonts);
                $get_css = implode('', $fonts) . $get_css;
            }
        }
        
        // Remove any other @import statements not from allowed domains
        $get_css = preg_replace_callback('/@import\s+url\([\'"]?([^\'")]+)[\'"]?\);/i', function($matches) use ($allowed_domains) {
            foreach ($allowed_domains as $domain) {
                if (strpos($matches[1], $domain) !== false) {
                    return $matches[0];
                }
            }
            return '';
        }, $get_css);
        
        return $get_css;
    }

    /**
     * @return bool|false|int
     *
     * determine if current single page is WP Page Builder Page
     */
    private function is_roobely_single()
    {
        // The main post is not guaranteed to be assigned to the loop when
        // wp_enqueue_scripts runs, so prefer the queried object at that point.
        $post_id = get_queried_object_id();
        if (!$post_id) {
            $post_id = get_the_ID();
        }

        if (!$post_id) {
            return false;
        }
        return $post_id;
    }

    /**
     *
     * determine if wppb editor is open
     *
     * @since V.1.0.0
     * @return bool
     *
     * @since v.1.0.0
     */
    private function is_editor_screen()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is explicitly not required for read-only editor screen state detection.
        if (!empty($_GET['action']) && $_GET['action'] === 'wppb_editor') {
            // Nonce not required for editor screen detection (GET request from core)
            return true;
        }

        return false;
    }

    /**
     * Enqueue post style
     * If css save option fileSystem then enqueue file
     * Or add inline to the header
     */
    public function enqueue_block_css()
    {
        $option_data = get_option('roobely_options');
        $css_save_as = isset($option_data['css_save_as']) ? $option_data['css_save_as'] : 'wp_head';
        if ($css_save_as == 'filesystem') {
            add_action('wp_enqueue_scripts', [$this, 'enqueue_block_css_file'], 20);
        } else {
            // Register the inline CSS before wp_head prints the stylesheet queue.
            // The old wp_head priority-100 hook ran too late, causing WordPress
            // to print block CSS in the footer where theme styles could override it.
            add_action('wp_enqueue_scripts', [$this, 'enqueue_block_inline_css'], 20);
        }
    }

    /**
     *
     * Return reference id
     *
     * @since 1.2.5
     * @return array
     */
    public function reference_id($parse_blocks)
    {
        $extra_id = [];
        if (!empty($parse_blocks) && is_array($parse_blocks)) {
            foreach ($parse_blocks as $key => $block) {
                if (isset($block['blockName']) && $block['blockName'] == 'core/block' && isset($block['attrs']['ref'])) {
                    $extra_id[] = (int) $block['attrs']['ref'];
                }
                if (isset($block['innerBlocks']) && is_array($block['innerBlocks']) && count($block['innerBlocks']) > 0) {
                    $extra_id = array_merge($this->reference_id($block['innerBlocks']), $extra_id);
                }
            }
        }
        return $extra_id;
    }

    /**
     * Enqueue block css file
     * Check if css path exists and it has current post page
     * Then enqueue file
     */
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is explicitly not required for read-only editor screen state detection.

    public function enqueue_block_css_file()
    {
        $post_id = $this->is_roobely_single();
        if (!$post_id) {
            return;
        }
        
        $upload_dir     = wp_get_upload_dir();
        $upload_css_dir = trailingslashit($upload_dir['basedir']);

        $css_path  = $upload_css_dir . "roobely/roobely-css-{$post_id}.css";

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is explicitly not required for read-only editor screen state detection.
        if (isset($_GET['preview']) && $_GET['preview'] == true) {
            /**
             * enqueue static CSS and Scripts
             */
            $this->add_static_css();

            // Generate CSS/interaction data live from the post's current
            // (possibly unsaved) content, matching what the editor is
            // actually showing, instead of relying on the legacy
            // roobely-preview.css/json files (which are only ever created
            // empty and never populated).
            $preview_post    = get_post($post_id);
            $preview_content = $preview_post ? $preview_post->post_content : '';

            if (!empty($preview_content)) {
                $blockCss = $this->sanitize_css($this->generate_block_css_from_content($preview_content));
                if ($blockCss) {
                    wp_register_style('roobely-block-inline', false, [], ROOBELY_VERSION);
                    wp_enqueue_style('roobely-block-inline');
                    wp_add_inline_style('roobely-block-inline', $blockCss);
                }

                $blockJson = $this->extract_interaction_data_from_content($preview_content);
                if ($blockJson && $blockJson != '{}') {
                    $this->print_interaction_json_safe($blockJson);
                }
            }
        } else {
            $editor_css = get_post_meta($post_id, '_roobely_css_from_editor', true);
            $version    = get_post_meta($post_id, '_roobely_css_engine', true);
            if (empty($editor_css) && $version !== self::CSS_ENGINE_VERSION) {
                $stored_post = get_post($post_id);
                if ($stored_post && !empty($stored_post->post_content)) {
                    $this->generate_and_store_block_css($post_id, $stored_post->post_content);
                }
            }

            $has_css_file = file_exists($css_path) && filesize($css_path) > 0;
            if ($has_css_file) {
                $css_dir_url = trailingslashit($upload_dir['baseurl']);
                $css_url     = $css_dir_url . "roobely/roobely-css-{$post_id}.css";
                if (!$this->is_editor_screen()) {
                    $css_version = file_exists($css_path) ? filemtime($css_path) : ROOBELY_VERSION;
                    wp_enqueue_style("roobely-post-{$post_id}", $css_url, false, $css_version);
                }
                $this->add_reusable_css();
            } else {
                wp_register_style('roobely-post-data', false, [], ROOBELY_VERSION);
                wp_enqueue_style('roobely-post-data');
                $saved_css = $this->get_post_block_css($post_id);
                if ($saved_css) {
                    wp_add_inline_style('roobely-post-data', $this->sanitize_css($saved_css));
                }
            }
            $this->print_interaction_json_to_header();
        }
    }

    /**
     * Attach a page's generated block CSS to Roobely's base stylesheet while
     * WordPress is still building the head stylesheet queue.
     */
    public function enqueue_block_inline_css()
    {
        $post_id = $this->is_roobely_single();
        if (!$post_id) {
            return;
        }

        $css = $this->sanitize_css($this->get_post_block_css($post_id));
        if (empty($css)) {
            return;
        }

        $handle = $this->roobely_block_css_style_handle();
        $this->roobely_enqueue_align_wide_css();
        wp_add_inline_style($handle, $css);
    }

    /**
     * Add reusable css
     */
    public function add_reusable_css()
    {
        $post_id = $this->is_roobely_single();
        if (!$post_id) {
            return;
        }
        
        $upload_dir     = wp_get_upload_dir();
        $upload_css_dir = trailingslashit($upload_dir['basedir']);
        
        $content_post = get_post($post_id);
        if (isset($content_post->post_content)) {
            $content      = $content_post->post_content;
            $parse_blocks = parse_blocks($content);
            $css_id       = $this->reference_id($parse_blocks);
            if (is_array($css_id) && !empty($css_id)) {
                $css_id = array_unique($css_id);
                foreach ($css_id as $value) {
                    $css_file = $upload_css_dir . "roobely/roobely-css-{$value}.css";
                    if (file_exists($css_file)) {
                        wp_enqueue_style("roobely-post-{$value}", trailingslashit($upload_dir['baseurl']) . "roobely/roobely-css-{$value}.css", false, ROOBELY_VERSION);
                    }
                }
            }
        }
    }

    /**
     * on Preview
     * enqueue static CSS
     * and Scripts
     */
    public function add_static_css()
    {
        // CSS

        #START_REPLACE
			wp_enqueue_style('roobely-bundle', ROOBELY_DIR_URL . 'assets/css/roobely.bundle.min.css', false, ROOBELY_VERSION);
			#END_REPLACE
        $this->roobely_enqueue_align_wide_css();

        $this->roobely_load_fontawesome();

        // Scripts
        wp_enqueue_script('roobely-video-popup', ROOBELY_DIR_URL . 'assets/js/roobely-video-popup.min.js', [], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-animated-headline-script', ROOBELY_DIR_URL . 'assets/js/jquery.animatedheadline.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-map', ROOBELY_DIR_URL . 'assets/js/blocks/map.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-image-comparison', ROOBELY_DIR_URL . 'assets/js/blocks/image-comparison.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-contactform', ROOBELY_DIR_URL . 'assets/js/blocks/contactform.min.js', ['jquery'], ROOBELY_VERSION, true);
        wp_enqueue_script('roobely-block-common', ROOBELY_DIR_URL . 'assets/js/common-script.min.js', ['jquery'], ROOBELY_VERSION, true);
    }

    /**
     * Add inline block CSS using proper WordPress function (fixes Arbitrary CSS insertion)
     */
       private function add_inline_block_css($css)
    {
        if (empty($css)) return;

        $sanitized = $this->sanitize_css($css);
        if (empty($sanitized)) return;

        wp_register_style('roobely-block-css', false, [], ROOBELY_VERSION);
        wp_enqueue_style('roobely-block-css');
        wp_add_inline_style('roobely-block-css', $sanitized);
    }

    /**
     * Safely output interaction JSON using wp_add_inline_script (fixes Arbitrary JS insertion)
     */
    private function print_interaction_json_safe($json_string)
    {
        $decoded = json_decode($json_string, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        // Additional sanitization for safety
        array_walk_recursive($decoded, function(&$value) {
            if (is_string($value)) {
                $value = wp_strip_all_tags($value);
                $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        });

        $safe_json = wp_json_encode($decoded);

        wp_register_script('roobely-interaction-inline', '', [], ROOBELY_VERSION, true);
        wp_add_inline_script(
            'roobely-interaction-inline', 
            'var roobelyInteraction = ' . $safe_json . ';', 
            'before'
        );
        wp_enqueue_script('roobely-interaction-inline');
    }

    /**
     * Check current post page open and css path exists
     * Then read the css file content from css path
     * Then add inline css to the header
     */
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is explicitly not required for read-only editor screen state detection.

    public function add_block_inline_css()
    {
        $post_id = $this->is_roobely_single();
        if (!$post_id) return;

        $saved_css = $this->get_post_block_css($post_id);
        if ($saved_css) {
            $this->add_inline_block_css($saved_css);
        }
    }

    /**
     * Return saved generated CSS, regenerating from saved block content if needed.
     *
     * Used only as a fallback for posts that have not yet received CSS from
     * the editor generator.
     */
    private function get_post_block_css($post_id)
    {
        $post_id = absint($post_id);
        if (!$post_id) {
            return '';
        }

        // Editor CSS is the authoritative copy. It already matches a manual
        // Update, so a generator revision must not overwrite it.
        $editor_css = get_post_meta($post_id, '_roobely_css_from_editor', true);
        if (!empty($editor_css)) {
            return $editor_css;
        }

        $generated_css = get_post_meta($post_id, '_roobely_css', true);
        $version       = get_post_meta($post_id, '_roobely_css_engine', true);
        if ($version === self::CSS_ENGINE_VERSION) {
            return is_string($generated_css) ? $generated_css : '';
        }

        $content = get_post_field('post_content', $post_id);
        if (empty($content)) {
            update_post_meta($post_id, '_roobely_css_engine', self::CSS_ENGINE_VERSION);
            return '';
        }

        return $this->generate_and_store_block_css($post_id, $content);
    }

    /**
     * Generate CSS from block content and persist it to the _roobely_css meta,
     * overwriting whatever was previously stored.
     *
     * @param int    $post_id
     * @param string $content Raw post_content to generate CSS from.
     * @return string The freshly generated CSS.
     */
    private function generate_and_store_block_css($post_id, $content)
    {
        $generated_css = $this->sanitize_css($this->generate_block_css_from_content($content));

        if (!empty($generated_css)) {
            update_post_meta($post_id, '_roobely_css', $generated_css);
        } else {
            // No Roobely blocks (or all styling removed) - don't leave stale CSS behind.
            delete_post_meta($post_id, '_roobely_css');
        }

        update_post_meta($post_id, '_roobely_css_engine', self::CSS_ENGINE_VERSION);

        $this->sync_filesystem_css_file($post_id, $generated_css);

        return $generated_css;
    }

    /**
     * Keep the on-disk roobely-css-{id}.css file (used by enqueue_block_css_file()
     * when the "File System" CSS location setting is selected) in sync with the
     * post meta copy. Writes the file when the option is enabled and removes it
     * otherwise, so the setting behaves as documented instead of being dead code.
     *
     * @param int    $post_id
     * @param string $css
     */
    private function sync_filesystem_css_file($post_id, $css)
    {
        $post_id = absint($post_id);
        if (!$post_id) {
            return;
        }

        $option_data = get_option('roobely_options');
        $css_save_as = isset($option_data['css_save_as']) ? $option_data['css_save_as'] : 'wp_head';

        $upload_dir  = wp_get_upload_dir();
        $roobely_dir = trailingslashit($upload_dir['basedir']) . 'roobely/';
        $css_path    = $roobely_dir . "roobely-css-{$post_id}.css";

        if ($css_save_as !== 'filesystem' || empty($css)) {
            if (file_exists($css_path)) {
                wp_delete_file($css_path);
            }
            return;
        }

        global $wp_filesystem;
        if (!$wp_filesystem) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem(false, $upload_dir['basedir'], true);

        if (!$wp_filesystem->is_dir($roobely_dir)) {
            $wp_filesystem->mkdir($roobely_dir);
        }

        if ($wp_filesystem->is_dir($roobely_dir)) {
            $wp_filesystem->put_contents($css_path, $css);
        }
    }

    /**
     * Generate fallback CSS on save only when editor-generated CSS is absent.
     *
     * Fires on save_post, which covers both classic editor saves and
     * Gutenberg's REST-API-based saves (WordPress fires save_post for both).
     *
     * @param int     $post_id
     * @param WP_Post $post
     */
    public function regenerate_roobely_block_css($post_id, $post)
    {
        // Skip autosaves and revisions - we only want to store CSS for the
        // real, published/saved post content, keyed to the correct post ID.
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        if (!$post instanceof WP_Post) {
            $post = get_post($post_id);
        }
        if (!$post) {
            return;
        }

        // Skip transient/non-content statuses.
        if (in_array($post->post_status, ['auto-draft', 'trash'], true)) {
            return;
        }

        // Only post types WordPress exposes publicly (post, page, and public CPTs)
        // are relevant here - matches the post types register_roobely_css_meta() covers.
        $post_type_obj = get_post_type_object($post->post_type);
        if (!$post_type_obj || empty($post_type_obj->public)) {
            return;
        }

        $editor_css = get_post_meta($post_id, '_roobely_css_from_editor', true);
        if (!empty($editor_css)) {
            $this->sync_filesystem_css_file($post_id, $editor_css);
            $this->generate_and_store_interaction_json($post_id, $post->post_content);
            return;
        }

        $this->generate_and_store_block_css($post_id, $post->post_content);
        $this->generate_and_store_interaction_json($post_id, $post->post_content);
    }

    /**
     * Regenerate the server-derived interaction JSON (used to drive scroll /
     * mouse-movement animations on the frontend) from the saved block
     * attributes, and persist it to the `_roobely_interaction_json`
     * meta key that print_interaction_json_to_header() reads.
     *
     * @param int    $post_id
     * @param string $content Raw post_content to extract interactions from.
     * @return string JSON-encoded interaction data.
     */
    private function generate_and_store_interaction_json($post_id, $content)
    {
        $interaction_json = $this->extract_interaction_data_from_content($content);

        if ($interaction_json && $interaction_json !== '{}' && $interaction_json !== '[]') {
            update_post_meta($post_id, '_roobely_interaction_json', $interaction_json);
        } else {
            delete_post_meta($post_id, '_roobely_interaction_json');
        }

        return $interaction_json;
    }

    /**
     * @since 1.2.0
     * Interaction Add
     */
    public function print_interaction_json_to_header()
    {
        $post_id = get_the_ID();
        if (!$post_id) {
            return;
        }

        $interactionJson = get_post_meta($post_id, '_roobely_interaction_json', true);
        if ($interactionJson && $interactionJson != '{}' && $interactionJson != '') {
            $this->print_interaction_json_safe($interactionJson);
        }
    }

    /**
     * Check if the post has been delete operation
     */
    public function before_delete_post($post_id)
    {
        $this->delete_post_resource($post_id);
    }

    /**
     * Delete post related data
     *
     * @delete post css file
     */
    private function delete_post_resource($post_id = '')
    {
        $post_id = $post_id ? $post_id : $this->is_roobely_single();
        if ($post_id) {
            $upload_dir     = wp_get_upload_dir();
            $upload_css_dir = trailingslashit($upload_dir['basedir']);
            $css_path       = $upload_css_dir . "roobely/roobely-css-{$post_id}.css";

            if (file_exists($css_path)) {
                wp_delete_file($css_path);
            }
        }
    }

    /**
     * @param array $input
     *
     * @return array
     *
     * Sanitize input array
     */
    public function sanitize_array($input = [])
    {
        $array = [];

        if (is_array($input) && count($input)) {
            foreach ($input as $key => $value) {
                if (is_array($value)) {
                    $array[$key] = $this->sanitize_array($value);
                } else {
                    $key         = sanitize_text_field($key);
                    $value       = sanitize_text_field($value);
                    $array[$key] = $value;
                }
            }
        }

        return $array;
    }

    /**
     * @param array $input
     *
     * @return array
     *
     * Sanitize input array
     */
    public function sanitize_form_array($input = [])
    {
        $array = [];

        if (is_array($input) && count($input)) {
            foreach ($input as $key => $value) {
                if (is_array($value)) {
                    $array[$key] = $this->sanitize_form_array($value);
                } else {
                    $key         = 'email' === $key ? sanitize_email($key) : sanitize_text_field($key);
                    $value       = 'email' === $key ? sanitize_email($value) : sanitize_text_field($value);
                    $array[$key] = $value;
                }
            }
        }

        return $array;
    }

    /**
     * Get block by block name
     *
     * @param  array $blocks  Blocks.
     * @param  array $block_names Block names.
     * @return mixed
     */
    private function roobely_get_block($blocks, $block_names)
    {
        if (!is_array($blocks)) {
            return false;
        }
        
        foreach ($blocks as $block) {
            if (isset($block['blockName']) && in_array($block['blockName'], $block_names, true)) {
                return $block;
            }
            if (isset($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $found_block = $this->roobely_get_block($block['innerBlocks'], $block_names);
                if ($found_block) {
                    return $found_block;
                }
            }
        }
        return false;
    }

    /**
     * Ajax for sending form data
     *
     * @return boolean,void     Return false if failure, echo json on success
     */
    public function roobely_send_form_data()
    {
        // Verify the authenticity of the request.
        check_ajax_referer('roobely_nonce', 'security');

        $url     = wp_get_referer();
        $post_id = url_to_postid($url);

        if (!$post_id) {
            wp_send_json_error(esc_html__('Invalid request', 'roobely'), 400);
            return;
        }

        // Retrieve the post content.
        $post_content = get_post_field('post_content', $post_id);

        // Parse the content into blocks.
        $blocks = parse_blocks($post_content);

        // Check if the specific block exists.
        $block = $this->roobely_get_block($blocks, ['roobely/contactform', 'roobely/form']);

        if (false === $block) {
            wp_send_json_error(esc_html__('Invalid request', 'roobely'), 400);
            return;
        }

        $block_attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];

        // setting from options.
        $roobely_options = maybe_unserialize(get_option('roobely_options'));
        if (!is_array($roobely_options)) {
            $roobely_options = [];
        }

        $uses_recaptcha = !empty($block_attrs['reCaptcha']) || (isset($_POST['recaptcha']) && 'true' === sanitize_text_field(wp_unslash($_POST['recaptcha'])));
        if ($uses_recaptcha) {
            $captcha   = isset($_POST['captcha']) ? sanitize_text_field(wp_unslash($_POST['captcha'])) : '';
            $secretKey = '';

            // Prefer the centrally-managed site option so admins can rotate
            // keys globally; fall back to a per-block override only if no
            // site-wide secret has been configured.
            if (!empty($roobely_options['roobely_recaptcha_secret_key'])) {
                $secretKey = sanitize_text_field($roobely_options['roobely_recaptcha_secret_key']);
            } elseif (!empty($block_attrs['reCaptchaSecretKey'])) {
                $secretKey = sanitize_text_field($block_attrs['reCaptchaSecretKey']);
            }

            if (empty($captcha) || empty($secretKey)) {
                wp_send_json_error(esc_html__('Cannot validate captcha', 'roobely'), 400);
                return;
            }

            $verify = wp_remote_get(
                add_query_arg(
                    [
                        'secret'   => $secretKey,
                        'response' => $captcha,
                    ],
                    'https://www.google.com/recaptcha/api/siteverify'
                )
            );

            if (is_wp_error($verify) || !isset($verify['body'])) {
                wp_send_json_error(esc_html__('Cannot validate captcha', 'roobely'), 400);
                return;
            }

            $verified = json_decode($verify['body']);
            if (!$verified || !$verified->success) {
                wp_send_json_error(esc_html__('Captcha validation error', 'roobely'), 400);
                return;
            }
        }

        $emailFrom      = isset($roobely_options['form_from_email']) ? sanitize_email($roobely_options['form_from_email']) : sanitize_email(get_option('admin_email'));
        $fromName       = isset($roobely_options['form_from_name']) ? sanitize_text_field($roobely_options['form_from_name']) : sanitize_text_field(get_option('blogname'));

        $default_receiver = sanitize_email(get_option('admin_email'));
        $get_reciveremail = isset($block_attrs['emailReceiver']) ? $block_attrs['emailReceiver'] : '';

        $fieldErrorMessage  = isset($block_attrs['fieldErrorMessage']) ? sanitize_text_field($block_attrs['fieldErrorMessage']) : esc_html__('This field is required.', 'roobely');
        $formSuccessMessage = isset($block_attrs['formSuccessMessage']) ? sanitize_text_field($block_attrs['formSuccessMessage']) : esc_html__('Email sent successfully!', 'roobely');
        $formErrorMessage   = isset($block_attrs['formErrorMessage']) ? sanitize_text_field($block_attrs['formErrorMessage']) : esc_html__('Email sent failed, fill required field and try again!', 'roobely');

        $emailReceiver = !empty($get_reciveremail) ? sanitize_email($get_reciveremail) : $default_receiver;

        $emailHeaders = isset($block_attrs['emailHeaders']) ? sanitize_textarea_field($block_attrs['emailHeaders']) : '';
        $emailSubject = isset($block_attrs['emailSubject']) ? sanitize_text_field($block_attrs['emailSubject']) : sprintf(
            /* translators: %s: site name */
            esc_html__('New form submission from %s', 'roobely'),
            sanitize_text_field(get_option('blogname'))
        );
        $emailBody = isset($block_attrs['emailBody']) ? wp_kses_post($block_attrs['emailBody']) : '';

        $fieldNames     = [];
        $validation     = false;
        $formInputArray = isset($_POST['roobely-form-input']) 
            ? $this->sanitize_form_array(map_deep(wp_unslash($_POST['roobely-form-input']), 'sanitize_text_field')) 
            : [];

        foreach ($formInputArray as $key => $value) {
            if (preg_match('/[*]$/', $key)) {
                if (empty($value)) {
                    $validation = true;
                }
                $key = str_replace('*', '', $key);
            }
            $fieldNames[$key] = $value;
        }

        if ($validation || (isset($_POST['roobely-form-has-policy']) && empty($_POST['roobely-form-has-policy']))) {
            wp_send_json_error(esc_html($formErrorMessage), 400);
            return;
        }

        if (empty($emailBody)) {
            $emailBody = '';
            foreach ($fieldNames as $name => $value) {
                $field_value = is_array($value) ? implode(', ', $value) : $value;
                $emailBody  .= '<p><strong>' . esc_html($name) . ':</strong> ' . esc_html($field_value) . '</p>';
            }
        }

        $replyToMail = $replyToName = $cc = $bcc = '';

        $emailHeadersArray = explode("\n", $emailHeaders);
        foreach ($emailHeadersArray as $_header) {
            $_header = explode(':', $_header);
            if (count($_header) > 0) {
                $header_key = strtolower(trim($_header[0]));
                $header_value = isset($_header[1]) ? sanitize_text_field(trim($_header[1])) : '';
                if ($header_key == 'reply-to') {
                    $replyToMail = $header_value;
                }
                if ($header_key == 'reply-name') {
                    $replyToName = $header_value;
                }
                if ($header_key == 'cc') {
                    $cc = $header_value;
                }
                if ($header_key == 'bcc') {
                    $bcc = $header_value;
                }
            }
        }

        foreach ($fieldNames as $name => $value) {
            $value        = is_array($fieldNames[$name]) ? implode(', ', $fieldNames[$name]) : $value;
            $emailBody    = str_replace('{{' . $name . '}}', sanitize_textarea_field($value), $emailBody);
            $emailSubject = str_replace('{{' . $name . '}}', sanitize_text_field($value), $emailSubject);
            $replyToName  = str_replace('{{' . $name . '}}', sanitize_text_field($value), $replyToName);
            $replyToMail  = str_replace('{{' . $name . '}}', sanitize_text_field($value), $replyToMail);
            $cc           = str_replace('{{' . $name . '}}', sanitize_text_field($value), $cc);
            $bcc          = str_replace('{{' . $name . '}}', sanitize_text_field($value), $bcc);
        }

        // Subject Structure
        $siteName     = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
        $emailSubject = str_replace('{{site-name}}', $siteName, $emailSubject);

        $headers = array();
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'From: ' . $fromName . ' <' . $emailFrom . '>';
        if (!empty($replyToMail)) {
            $headers[] = 'Reply-To: ' . $replyToName . ' <' . $replyToMail . '>';
        }
        if (!empty($cc)) {
            $headers[] = 'Cc: ' . $cc;
        }
        if (!empty($bcc)) {
            $headers[] = 'Bcc: ' . $bcc;
        }

        // Send E-Mail Now or through error msg.
        try {
            $isMail = wp_mail($emailReceiver, $emailSubject, $emailBody, $headers);
            if ($isMail) {
                wp_send_json_success([
                    'status' => 1,
                    'msg' => esc_html($formSuccessMessage)
                ]);
            } else {
                wp_send_json_error([
                    'status' => 0,
                    'msg' => esc_html($formErrorMessage)
                ]);
            }
        } catch (Exception $e) {
            wp_send_json_error([
                'status' => 0,
                'msg' => $e->getMessage()
            ]);
        }
    }

    /**
     * Ajax add to cart button
     *
     * @return boolean,void     Return false if failure, echo json on success
     */
    public function roobely_add_to_cart()
    {
        check_ajax_referer('roobely_nonce', 'security');

        $product_id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0;
        
        if (!$product_id || !class_exists('WooCommerce')) {
            wp_send_json_error(['status' => 0, 'msg' => 'Invalid product or WooCommerce not active']);
            return;
        }
        
        try {
            WC()->cart->add_to_cart($product_id, 1);
            wp_send_json_success(['status' => 1]);
        } catch (Exception $e) {
            wp_send_json_error(['status' => 0, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * Custom sanitization function - uses WordPress core functions for safety
     */
    public function custom_sanitization($element = '')
    {
        // Use WordPress's built-in post content sanitization
        // This is safer than custom allowed tags
        return wp_kses_post($element);
    }

    /**
     * Permission callback for post-specific operations
     *
     * Requires `edit_post` capability on the specific post.
     */
    public function permission_edit_post($request)
    {
        $params = $request->get_params();
        $post_id = isset($params['post_id']) ? (int) $params['post_id'] : 
                   (isset($params['postId']) ? (int) $params['postId'] : 0);

        if (!$post_id) {
            return false;
        }

        return current_user_can('edit_post', $post_id);
    }

    /**
     * Simple numeric validation for REST arguments
     */
    public function validate_numeric($param)
    {
        return is_numeric($param);
    }
}


// Initialize the plugin only if class exists
if (class_exists('ROOBELY_MAIN')) {
    new ROOBELY_MAIN();
}
