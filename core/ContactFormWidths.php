<?php
/**
 * Roobely 1.0.20: Contact Form field widths for content that was not saved by
 * Roobely's own editor (for example Qubely-converted pages).
 *
 * Roobely's front-end CSS sizes every form group with
 * width: var(--roobely-form-width-md, 100%). Roobely's own save() writes that
 * variable (and -sm / -xs) on each group, but markup saved by Qubely only
 * carries a ".roobely-form-group-index-N { width: X% }" rule that is less
 * specific than Roobely's rule, so every field rendered at 100%.
 *
 * The widths are still in the block's formItems attribute, so at render time
 * the same variables save() would write are added to each group that does not
 * have them. Markup that already has the variables is left untouched.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * One breakpoint value the way save() reads it: a positive number becomes "N%".
 *
 * @param mixed $value
 * @return string Empty string when there is no usable width.
 */
function roobely_contactform_width_value($value)
{
    if (!is_numeric($value) || (float) $value <= 0) {
        return '';
    }
    $number = (float) $value;
    return (0.0 === fmod($number, 1.0) ? (string) (int) $number : rtrim(rtrim(sprintf('%.4F', $number), '0'), '.')) . '%';
}

/**
 * Inline custom properties for one form item, mirroring Save.js _formGroupStyle().
 *
 * @param mixed $item formItems entry.
 * @return string
 */
function roobely_contactform_width_style($item)
{
    $width = (is_array($item) && isset($item['width']) && is_array($item['width'])) ? $item['width'] : array();
    $md = roobely_contactform_width_value(isset($width['md']) ? $width['md'] : '');
    $sm = roobely_contactform_width_value(isset($width['sm']) ? $width['sm'] : '');
    $xs = roobely_contactform_width_value(isset($width['xs']) ? $width['xs'] : '');

    $md_out = '' !== $md ? $md : '100%';
    $sm_out = '' !== $sm ? $sm : $md_out;
    $xs_out = '' !== $xs ? $xs : $sm_out;

    return '--roobely-form-width-md:' . $md_out . ';--roobely-form-width-sm:' . $sm_out . ';--roobely-form-width-xs:' . $xs_out . ';';
}

/**
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function roobely_contactform_apply_widths($block_content, $block)
{
    if (!is_string($block_content) || !is_array($block) || empty($block['blockName']) || 'roobely/contactform' !== $block['blockName']) {
        return $block_content;
    }
    if (empty($block['attrs']['formItems']) || !is_array($block['attrs']['formItems'])) {
        return $block_content;
    }
    if (false === strpos($block_content, 'roobely-form-group-index-')) {
        return $block_content;
    }
    $items = array_values($block['attrs']['formItems']);

    $updated = preg_replace_callback(
        '~<div\b([^>]*?\sclass\s*=\s*"[^"]*\broobely-form-group-index-(\d+)\b[^"]*"[^>]*)>~',
        function ($m) use ($items) {
            $index = (int) $m[2];
            if (!isset($items[$index]) || false !== strpos($m[1], '--roobely-form-width-md')) {
                return $m[0];
            }
            $style = roobely_contactform_width_style($items[$index]);
            $attrs = $m[1];
            if (preg_match('~\sstyle\s*=\s*"([^"]*)"~', $attrs)) {
                $attrs = preg_replace_callback(
                    '~(\sstyle\s*=\s*")([^"]*)"~',
                    function ($s) use ($style) {
                        $existing = trim($s[2]);
                        if ('' !== $existing && ';' !== substr($existing, -1)) {
                            $existing .= ';';
                        }
                        return $s[1] . $existing . $style . '"';
                    },
                    $attrs,
                    1
                );
            } else {
                $attrs .= ' style="' . $style . '"';
            }
            return '<div' . $attrs . '>';
        },
        $block_content
    );

    return is_string($updated) ? $updated : $block_content;
}
// Priority 20, like the Row alignment filter: after Pro's qubely -> roobely runtime filter (priority 10).
add_filter('render_block', 'roobely_contactform_apply_widths', 20, 2);
