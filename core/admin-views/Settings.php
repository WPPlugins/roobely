<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ROOBELY_Settings
{

    public $options;
    public $fields;

    public function __construct()
    {
        add_action('admin_init', array($this, 'init_settings'));
        add_action('wp_ajax_roobely_update_options', array($this, 'roobely_ajax_update_options'));
    }


    /**
     * Settings Init
     * @since 1.5.2
     */
    public function init_settings()
    {
        require __DIR__ . '/Fields.php';
        $this->save_options();
        $this->option_setter();
    }

    /**
     * @param array $input
     * 
     * @return array
     * 
     * Sanitize input array
     */
    public function sanitize_settings_array($input = array())
    {
        $array = array();

        if (is_array($input) && count($input)) {
            foreach ($input as $key => $value) {
                if (is_array($value)) {
                    $array[$key] = $this->sanitize_settings_array($value);
                } else {
                    $key = sanitize_text_field($key);
                    $value = sanitize_text_field($value);
                    $array[$key] = $value;
                }
            }
        }

        return $array;
    }

    /**
     * Update option using roobely
     * @since 1.5.2
     */
  public function roobely_ajax_update_options() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Sorry you are not allowed to access this route');
    }

    if (!check_ajax_referer('roobely_nonce', '_wpnonce', false)) {
        wp_send_json_error('No data or nonce failed');
    }

    $raw_options = isset($_POST['options']) ? map_deep(wp_unslash($_POST['options']), 'sanitize_text_field') : array();


    $new_options = is_array($raw_options)
        ? $this->sanitize_settings_array($raw_options)
        : array();

    if (empty($new_options)) {
        wp_send_json_error('No data or nonce failed');
    }

    $options = get_option('roobely_options');
    $updated_options = wp_parse_args($new_options, $options);

    update_option('roobely_options', $updated_options);

    wp_send_json_success($updated_options);
}

    /**
     * Set options to the Class
     * @since 1.3.91
     */
    public function option_setter()
    {
        $this->options = (array) maybe_unserialize(get_option('roobely_options'));
        $this->fields = $this->fields();
    }

    /**
     * Save options to database
     * @since 1.3.91
     */
  public function save_options() {

    if (!current_user_can('manage_options')) {
        return new WP_Error(
            'roobely_error',
            __('Sorry you are not allowed to access this route', 'roobely')
        );
    }

    $nonce = isset($_POST['_wpnonce'])
        ? sanitize_text_field(wp_unslash($_POST['_wpnonce']))
        : '';

    if (
        !isset($_POST['roobely_option_save']) ||
        !$nonce ||
        !wp_verify_nonce($nonce, 'roobely_option_save')
    ) {
        return;
    }

   $raw_options = isset($_POST['roobely_options'])
    ? map_deep(wp_unslash($_POST['roobely_options']), 'sanitize_text_field')
    : array();


    $option = is_array($raw_options)
        ? $this->sanitize_settings_array($raw_options)
        : array();

    $option = (array) $option;
    $option = apply_filters('roobely_options_input', $option);

    do_action('roobely_options_before_save', $option);

    update_option('roobely_options', $option);

    do_action('roobely_options_after_save', $option);
}

    /**
     * @param null $key
     * @param bool $default
     * @return bool|mixed|void
     * Get option by key
     */
       public function get_option($key = null, $default = false)
    {
        $options = $this->options;
        if (empty($options) || !is_array($options) || !$key) {
            return $default;
        }

        if (array_key_exists($key, $options)) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            return apply_filters("roobely_get_option_{$key}", apply_filters($key, $options[$key]));
        }

        return $default;
    }


    /**
     * @return mixed|void
     * Settings Fields
     * @since 1.3.91
     */
    public function fields()
    {
        /**
         * Available Fields
         * 
         * @text,
         * @number,
         * @date,
         * @email,
         * @month,
         * @search,
         * @url,
         * @time,
         * @tel,
         * @week,
         * @color,
         * @select
         * @checkbox
         */
        $skeleton = array(
            // Tab General
            'general' => array(
                'label' => 'General',
                'field_groups' => array(
                    "gmap" => array(
                        'label' => 'Google MAP',
                        'fields' => array(
                            'roobely_gmap_api_key' => array(
                                'type' => 'text',
                                'label' => __('Google Map API Keys', 'roobely'),
                                'default' => '',
                                'placeholder' => '',
                                'desc' => sprintf(
                                    /* translators: 1: opening link tag, 2: closing link tag */
                                    __('Enter your Google map api key, %1$sGenerate API key%2$s', 'roobely'),
                                    '<a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank">',
                                    '</a>'
                                ),
                                'suffix' => '',
                                'size' => 'regular',
                            )
                        )
                    ),
                    "recaptcha" => array(
                        'label' => 'Google ReCaptcha',
                        'fields' => array(
                            'roobely_recaptcha_site_key' => array(
                                'type' => 'text',
                                'label' => __('ReCaptcha site key', 'roobely'),
                                'default' => '',
                                'desc' => __('Enter your ReCaptcha site key', 'roobely'),
                                'placeholder' => '',
                                'class' => '',
                                'size' => 'regular',
                            ),
                            'roobely_recaptcha_secret_key' => array(
                                'type' => 'text',
                                'label' => __('ReCaptcha secret key', 'roobely'),
                                'default' => '',
                                'desc' => sprintf(
                                    /* translators: 1: opening link tag, 2: closing link tag */
                                    __('Enter your ReCaptcha secret key, %1$sGet reCAPTCHA(v2) keys%2$s', 'roobely'),
                                    "<a href='https://www.google.com/recaptcha/admin/' target='_blank'>",
                                    "</a>"
                                ),
                                'placeholder' => '',
                                'suffix' => '',
                                'size' => 'regular',
                            )
                        )
                    ),
                    "mailchimp" => array(
                        'label' => 'MailChimp',
                        'fields' => array(
                            'mailchimp_api_key' => array(
                                'type' => 'text',
                                'label' => __('Default Form Action', 'roobely'),
                                'default' => '',
                                'desc' => sprintf(
                                    /* translators: 1: opening link tag, 2: closing link tag */
                                    __('Enter your MailChimp Form Action, %1$sor Create a Signup form here%2$s', 'roobely'),
                                    '<a href="https://mailchimp.com/help/add-a-signup-form-to-your-website/" target="_blank">',
                                    '</a>'
                                ),
                                'placeholder' => '',
                                'suffix' => '',
                                'size' => 'regular',
                            ),
                        ),
                    ),
                    'license' => array(
                        'label' => 'Roobely Pro',
                        'fields' => array(
                            'roobely_pro_license_key' => array(
                                'type' => 'text',
                                'label' => __('Roobely Pro License Key', 'roobely'),
                                'default' => '',
                                // 'desc' => __('Enter your Roobely Pro license key to activate Pro features.', 'roobely'),
                                'placeholder' => 'Enter Your License Key',
                                // 'license_key' => 'de97c0c2b41e84cf659308d2fc621877',
                                'suffix' => '',
                                'size' => 'regular',
                            )
                        )
                    ),
                    "roobely_email" => array(
                        'label' => 'Contact Form Settings',
                        'fields' => array(
                            'form_from_name' => array(
                                'type' => 'text',
                                'label' => __('From Name', 'roobely'),
                                'default' => sanitize_text_field(get_option('blogname', '')),
                                'desc' => __('Set the default "From Name" for contact forms', 'roobely'),
                                'placeholder' => 'Roobely',
                                'suffix' => '',
                                'size' => 'regular',
                            ),
                            'form_from_email' => array(
                                'type' => 'text',
                                'label' => __('From Email', 'roobely'),
                                'default' => sanitize_email(get_option('admin_email', '')),
                                'desc' => __('Set the default "From Email" for contact forms','roobely'),
                                'placeholder' => 'admin@example.com',
                                'suffix' => '',
                                'size' => 'regular',
                            ),
                        ),
                    )
                )
            ),
            // Tab Advanced
            'advanced' => array(
                'label' => 'Advanced',
                'fields' => array(
                    'css_save_as' => array(
                        'type' => 'select',
                        'label' => __('CSS location', 'roobely'),
                        'default' => '',
                        'desc' => __('Select where you want to save CSS', 'roobely'),
                        'options' => array(
                            'wp_head' => __('Header', 'roobely'),
                            'filesystem' => __('File System', 'roobely'),
                        ),
                        'suffix' => '',
                        'size' => 'regular',
                    ),
                    'import_with_global_settings' => array(
                        'type' => 'select',
                        'label' => __('Use global settings with Import layouts/section', 'roobely'),
                        'default' => 'manual',
                        'desc' => __('Apply global settings while importing layouts/sections', 'roobely'),
                        'options' => array(
                            'manually' => __('Manually', 'roobely'),
                            'always' => __('Always', 'roobely'),
                            'never' => __('Never', 'roobely'),
                        ),
                        'suffix' => '',
                        'size' => 'regular',
                    ),
                    'load_font_awesome_CSS' => array(
                        'type' => 'select',
                        'label' => __('Load Font Awesome CSS', 'roobely'),
                        'default' => 'yes',
                        'desc' => __('Select Yes if you want to load Font Awesome from Roobely', 'roobely'),
                        'options' => array(
                            'yes' => __('Yes', 'roobely'),
                            'no' => __('No', 'roobely'),
                        ),
                        'suffix' => '',
                        'size' => 'regular',
                    ),
                    'load_google_fonts' => array(
                        'type' => 'select',
                        'label' => __('Load Google Fonts', 'roobely'),
                        'default' => 'no',
                        'desc' => __('Select "Yes" if you want to load Google Fonts from Google servers. Disabled by default for privacy compliance. Only loads fonts used by Roobely blocks when enabled.', 'roobely'),
                        'options' => array(
                            'yes' => __('Yes', 'roobely'),
                            'no' => __('No (Recommended)', 'roobely'),
                        ),
                        'suffix' => '',
                        'size' => 'regular',
                    ),
                )
            )
        );

        return apply_filters('roobely_options', $skeleton);
    }

    /**
     * Setting Page Markup
     * @since 1.3.91
     */
    public function markup()
    {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Roobely Settings', 'roobely'); ?></h1>
            <div id="roobely-settings-tabs" class="nav-tab-wrapper">
                <?php
                $index = 0;
                foreach ($this->fields() as $key => $options) {
                    $index++;

                    $options['label'] = !empty($options['label']) ? $options['label'] : $key;
                    ?>
                    <a class="nav-tab <?php echo esc_attr($index === 0 ? 'nav-tab-active' : '') ?>"
                        href="#<?php echo esc_attr($key) ?>"><?php echo esc_html($options['label']) ?></a>
                    <?php
                    if ('advanced' === $key) {
                        ROOBELY_Qubely_Conversion_Tab::nav();
                    }
                }
                ?>
            </div>
            <form id="roobely-settings-tabs-content" method="POST">
                <?php wp_nonce_field('roobely_option_save') ?>
                <?php
                $index = 0;
                foreach ($this->fields() as $key => $options) {
                    $index++;
                    ?>
                    <div class="roobely-settings-inner" id="<?php echo esc_attr($key); ?>">
                        <?php if (isset($options['fields']) && is_array($options['fields']) && count($options['fields'])) { ?>
                            <table class="form-table">
                                <tbody>
                                    <?php
                                    foreach ($options['fields'] as $field_key => $field) {
                                        $field['key'] = $field_key;
                                        $field['value'] = $this->get_option($field_key, $field['default']);
                                        ROOBELY_Fields::get($field['type'], $field);
                                    }
                                    ?>
                                </tbody>
                            </table>
                        <?php } ?>
                        <?php
                        if (
                            isset($options['field_groups']) &&
                            is_array($options['field_groups']) &&
                            count($options['field_groups'])
                        ) {
                            foreach ($options['field_groups'] as $group_key => $group) {
                                $label = isset($group['label']) ? $group['label'] : null;
                                $description = isset($group['description']) ? $group['description'] : null;
                                echo $label ? '<h2>' . esc_html($label) . '</h2>' : '';
                                echo $description ? wp_kses_post($description) : "";
                                echo "<table class='form-table'><tbody>";
                                foreach ($group['fields'] as $field_key => $field) {
                                    $field['key'] = $field_key;
                                    $field['value'] = $this->get_option($field_key, $field['default']);
                                    ROOBELY_Fields::get($field['type'], $field);
                                }
                                echo "</tbody></table>";
                            }
                        }
                        if ('advanced' === $key) {
                            ROOBELY_Qubely_Conversion_Tab::advanced_extra();
                        }
                        ?>
                    </div>
                    <?php
                    if ('advanced' === $key) {
                        ROOBELY_Qubely_Conversion_Tab::panel();
                    }
                }
                submit_button('Save changes', 'primary', 'roobely_option_save');
                ?>
            </form>
            <?php ROOBELY_Qubely_Conversion_Tab::forms(); ?>
        </div>
        <?php
    }
}