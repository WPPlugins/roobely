<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ROOBELY_Options
{

    public $settings;

    public function __construct()
    {
        add_action('init', [$this, 'init']);
        add_action('admin_menu', [$this, 'admin_menu']);
    }

    public function init()
    {
        require __DIR__ . '/admin-views/Settings.php';
        require_once __DIR__ . '/admin-views/QubelyConversion.php';
        $this->settings = new ROOBELY_Settings();
    }

    /**
     * Add Menu Page Callback
     *
     * @since 1.0.0
     */
    public function admin_menu()
    {
        $parent_slug = 'roobely-settings';
        $cap         = 'manage_options';

        add_menu_page(
            esc_html__('Roobely', 'roobely'),
            esc_html__('Roobely', 'roobely'),
            $cap,
            $parent_slug,
            [$this->settings, 'markup'],
            ROOBELY_DIR_URL . 'assets/img/roobely-logo-white.svg'
        );

        add_submenu_page(
            $parent_slug,
            esc_html__('Roobely Settings', 'roobely'),
            esc_html__('Settings', 'roobely'),
            $cap,
            'roobely-settings',
            [$this->settings, 'markup']
        );

    }
}
