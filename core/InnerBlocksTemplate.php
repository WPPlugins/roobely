<?php
/**
 * WordPress 7.2 deprecates the InnerBlocks `template` prop. The replacement
 * is a static `template` on registerBlockType(), which cannot express the
 * column, tab, accordion and button templates this plugin builds from
 * attributes. Editors that still read the prop (WordPress 7.1 and earlier,
 * and Gutenberg before 23.8) must keep receiving it. Newer editors are told
 * to seed those inner blocks themselves.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether the current editor warns on the InnerBlocks `template` prop.
 *
 * Gutenberg 23.8 introduced the warning and the block-type template setting.
 * Compare against the alpha so release candidates are included:
 * version_compare() treats 7.2-RC1 as older than 7.2.
 *
 * @param string      $wp_version         WordPress version, such as get_bloginfo('version').
 * @param string|null $gutenberg_version  GUTENBERG_VERSION when the plugin is active.
 * @return bool
 */
function roobely_editor_deprecates_inner_blocks_template_prop($wp_version, $gutenberg_version = null)
{
    if (is_string($gutenberg_version) && $gutenberg_version !== '') {
        return version_compare($gutenberg_version, '23.8-alpha', '>=');
    }

    return version_compare((string) $wp_version, '7.2-alpha', '>=');
}
