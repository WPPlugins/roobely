<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ROOBELY_Fields
{
    /**
     * Get Field Type
     */
    public static function get($type, $info)
    {
        switch ($type) {
            case 'text':
            case 'number':
            case 'date':
            case 'email':
            case 'month':
            case 'search':
            case 'url':
            case 'time':
            case 'tel':
            case 'week':
            case 'color':
                return self::text($info);
            case 'select':
                return self::select($info);
            case 'checkbox':
                return self::checkbox($info);
        }
    }

    /**
     * Text input field
     */
    private static function text($info)
    {
        $key = $info['key'] ?? '';
        $value = $info['value'] ?? '';
        $label = $info['label'] ?? '';
        $desc = $info['desc'] ?? '';
        $type = $info['type'] ?? 'text';
        $size = $info['size'] ?? 'regular';
        $placeholder = $info['placeholder'] ?? '';

        $is_license_field = $key === 'roobely_pro_license_key';

        include_once ABSPATH . 'wp-admin/includes/plugin.php';
        $is_roobely_pro_active = is_plugin_active('roobely-pro/roobely-pro.php');
        $license_status = get_option('roobely_license_status', 'inactive');
        $is_activated = $license_status === 'active';

        // Hide actual license key value if activated
        $display_value = $is_license_field && $is_activated ? '***********************' : $value;

        ?>
        <tr>
            <?php self::label($label); ?>
            <td>
                <?php if ($is_license_field && !$is_roobely_pro_active): ?>
                    <p style="color: red; font-weight: bold;">
                        <?php esc_html_e('First activate Roobely Pro plugin to enter license key.', 'roobely'); ?>
                    </p>
                <?php else: ?>
                    <input
                        name="roobely_options[<?php echo esc_attr($key); ?>]"
                        value="<?php echo esc_attr($display_value); ?>"
                        type="<?php echo esc_attr($type); ?>"
                        class="<?php echo esc_attr($size === 'regular' ? 'regular-text' : ''); ?>"
                        <?php echo esc_attr($is_license_field && $is_activated ? 'readonly' : ''); ?>
                        <?php if ($is_license_field): ?>
                            data-activated="<?php echo esc_attr($is_activated ? 'yes' : 'no'); ?>"
                        <?php endif; ?>
                        placeholder="<?php echo esc_attr($placeholder); ?>"
                    />

                    <?php if ($is_license_field): ?>
                        <p>
                            <button type="button" class="button button-primary" id="roobely-activate-license"
                                    style="<?php echo esc_attr($is_activated ? 'display: none;' : ''); ?>">
                                <?php echo esc_html__('Activate License', 'roobely'); ?>
                            </button>

                           <button 
    type="button" 
    class="button button-secondary" 
    id="roobely-deactivate-license"
    style="<?php echo esc_attr($is_activated 
        ? 'background:#2271b1;border-color:#2271b1;color:#fff;' 
        : 'display:none;background:#2271b1;border-color:#2271b1;color:#fff;'); ?>">
    <?php echo esc_html__('Remove', 'roobely'); ?>
</button>


                            <span id="roobely-license-message" style="margin-left: 10px;"></span>
                        </p>
                    <?php endif; ?>

                    <?php self::description($desc); ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    /**
     * Select field
     */
    private static function select($info)
    {
        $key = $info['key'] ?? '';
        $value = $info['value'] ?? '';
        $label = $info['label'] ?? '';
        $desc = $info['desc'] ?? '';
        $options = $info['options'] ?? [];

        ?>
        <tr>
            <?php self::label($label); ?>
            <td>
                <select name="roobely_options[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($key); ?>">
                    <?php foreach ($options as $opt_value => $opt_label): ?>
                        <option value="<?php echo esc_attr($opt_value); ?>" <?php selected($value, $opt_value); ?>>
                            <?php echo esc_html($opt_label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php self::description($desc); ?>
            </td>
        </tr>
        <?php
    }

    /**
     * Checkbox field
     */
    private static function checkbox($info)
    {
        $key = $info['key'] ?? '';
        $value = $info['value'] ?? '';
        $label = $info['label'] ?? '';
        $desc = $info['desc'] ?? '';

        ?>
        <tr>
            <?php self::label($label); ?>
            <td>
                <input
                    name="roobely_options[<?php echo esc_attr($key); ?>]"
                    value="true"
                    type="checkbox"
                    <?php checked($value, 'true'); ?>
                />
                <?php self::description($desc); ?>
            </td>
        </tr>
        <?php
    }

    /**
     * Render field label
     */
    private static function label($label)
    {
        if (!empty($label)) {
            echo '<th class="row">' . esc_html($label) . '</th>';
        }
    }

    /**
     * Render field description
     */
    private static function description($description)
    {
        if (!empty($description)) {
            echo '<p class="description">' . wp_kses_post($description) . '</p>';
        }
    }
}
