<?php
/**
 * Roobely 1.0.13: Row "Alignment: None" must not render full/wide, even when
 * the saved markup still carries alignfull/alignwide (content saved before
 * the 1.0.8 editor fix, 6375ad4, or Qubely-converted). Fixes it at render
 * time, no re-save needed.
 *
 * Only the Row's OUTER wrapper (its first opening tag) is touched; shape
 * dividers, inner containers and nested blocks keep their classes. Nested
 * Rows are rendered (and filtered) on their own with their own attributes.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function roobely_row_strip_unset_alignment($block_content, $block)
{
    if (!is_array($block) || empty($block['blockName']) || !in_array($block['blockName'], array('roobely/row', 'qubely/row'), true)) {
        return $block_content;
    }
    $align = isset($block['attrs']['align']) ? (string) $block['attrs']['align'] : '';
    if ('' !== $align && 'none' !== $align) {
        return $block_content;
    }
    if (!is_string($block_content) || false === strpos($block_content, 'align')) {
        return $block_content;
    }
    // First opening tag only (leading whitespace allowed).
    if (!preg_match('~^(\s*<[a-zA-Z][a-zA-Z0-9-]*)([^>]*)>~', $block_content, $m)) {
        return $block_content;
    }
    $attrs = preg_replace_callback(
        '~(\sclass\s*=\s*)(["\'])(.*?)\2~s',
        function ($c) {
            // Remove only the alignfull/alignwide tokens; keep everything else as saved.
            $cls = preg_replace('~(^|\s+)align(?:full|wide)(?=\s|$)~', '', $c[3]);
            return $c[1] . $c[2] . ltrim($cls) . $c[2];
        },
        $m[2],
        1
    );
    if ($attrs === $m[2]) {
        return $block_content;
    }
    return $m[1] . $attrs . '>' . substr($block_content, strlen($m[0]));
}
// Priority 20: after Pro's qubely -> roobely runtime filter (priority 10).
add_filter('render_block', 'roobely_row_strip_unset_alignment', 20, 2);
