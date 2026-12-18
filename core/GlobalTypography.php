<?php
/**
 * Skip global-preset typography on reusable blocks that Qubely never styled.
 *
 * A reusable block with no qubely-css-{id}.css and no _qubely_css was left
 * to the theme. After conversion, blocks whose typography source is "global"
 * get the preset's font, size and line-height, including !important, which
 * replaces those theme sizes. Pro marks the reusable blocks that should
 * keep the theme.
 *
 * Contract with Roobely Pro (either signal is enough):
 *
 * - Post meta `_roobely_skip_global_typo` on the wp_block post. Values 1,
 *   "1", "true", "yes" and "on" skip global typography for every Roobely
 *   block stored in that reusable block.
 * - Block attribute `skipGlobalTypo: true` on the core/block reference, or
 *   on an individual Roobely block.
 *
 * Custom typography (activeSource other than "global") is still written.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Post meta key Pro sets on a wp_block that must not receive global typography.
 *
 * @return string
 */
function roobely_skip_global_typo_meta_key()
{
    return '_roobely_skip_global_typo';
}

/**
 * @param mixed $value Meta value or block attribute.
 * @return bool
 */
function roobely_is_skip_global_typo_flag($value)
{
    if (true === $value) {
        return true;
    }
    if (is_int($value) || is_float($value)) {
        return 1 === (int) $value;
    }
    if (!is_string($value)) {
        return false;
    }
    return in_array(strtolower(trim($value)), array('1', 'true', 'yes', 'on'), true);
}

/**
 * @param mixed $attrs Block attributes.
 * @return bool
 */
function roobely_block_attrs_skip_global_typo($attrs)
{
    return is_array($attrs)
        && isset($attrs['skipGlobalTypo'])
        && roobely_is_skip_global_typo_flag($attrs['skipGlobalTypo']);
}

/**
 * @param int   $post_id wp_block post id from the core/block ref.
 * @param array $attrs   Attributes of that core/block.
 * @return bool
 */
function roobely_reusable_block_skips_global_typo($post_id, $attrs = array())
{
    if (roobely_block_attrs_skip_global_typo($attrs)) {
        return true;
    }
    $post_id = (int) $post_id;
    if ($post_id < 1 || !function_exists('get_post_meta')) {
        return false;
    }
    return roobely_is_skip_global_typo_flag(get_post_meta($post_id, roobely_skip_global_typo_meta_key(), true));
}

/**
 * Turn global-source typography into the "none" source, which emits no rule.
 *
 * @param array $attrs Block attributes.
 * @return array
 */
function roobely_attrs_without_global_typography($attrs)
{
    if (!is_array($attrs)) {
        return $attrs;
    }
    foreach ($attrs as $key => $value) {
        if (!is_array($value)) {
            continue;
        }
        if (isset($value['activeSource']) && $value['activeSource'] === 'global') {
            $attrs[$key]['globalSource'] = 'none';
            continue;
        }
        $attrs[$key] = roobely_attrs_without_global_typography($value);
    }
    return $attrs;
}
