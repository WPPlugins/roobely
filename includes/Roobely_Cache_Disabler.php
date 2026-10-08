<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Roobely_Cache_Disabler {

    public static function init() {
        add_filter('option_qubely_settings', [__CLASS__, 'strip_cache_settings']);
    }

    public static function strip_cache_settings($settings) {
        unset($settings['enable_cache']);
        unset($settings['head_css']);
        unset($settings['head_css_cache']);
        return $settings;
    }
}

Roobely_Cache_Disabler::init();