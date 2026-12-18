<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Roobely_Css_Engine
 *
 * Server-side, metadata-driven CSS generator. This is the PHP mirror of
 * assets/reactjs/src/components/CssGenerator.js + CssHelper.js.
 *
 * IMPORTANT (compliance): this class never accepts or evaluates a CSS
 * string typed by a user. Its only inputs are:
 *   1. core/data/block-styles.json — a static schema built from the
 *      block source (build-tools/extract-css-manifest.js), describing
 *      which CSS selector template belongs to which attribute.
 *   2. The block attributes WordPress already parsed out of post_content
 *      via parse_blocks() — i.e. values chosen through editor UI controls
 *      (color pickers, sliders, toggles), never freeform text/CSS.
 *
 * Every value is inserted into a fixed selector template and escaped;
 * nothing here executes or stores arbitrary CSS/JS/PHP from a user.
 *
 * Ported blocks: all 28 top-level visual Roobely blocks, plus the 3 nested
 * (InnerBlocks child) blocks — roobely/column, roobely/accordion-item,
 * roobely/tab — that only ever appear inside a parent block (see
 * build-tools/extract-css-manifest.js BLOCKS_TO_PROCESS). postgrid is a
 * PHP-registered dynamic block with no JS attribute schema and is handled
 * separately; pagesettings/scss aren't visual blocks with a `style` schema.
 *
 * To pick up attribute/selector changes made in a block's source, re-run:
 *   node build-tools/extract-css-manifest.js
 * (no PHP changes needed unless a block introduces a genuinely new field
 * type this file doesn't dispatch yet — see apply_object_attribute() below).
 *
 * @since 1.7.0
 */
require_once __DIR__ . '/CssEnginePositional.php';
require_once __DIR__ . '/GoogleFonts.php';

class Roobely_Css_Engine
{
    use Roobely_Css_Positional_Sides;

    /** @var array|null Parsed core/data/block-styles.json, cached per-request. */
    private $manifest = null;

    private function get_manifest()
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }

        $file = plugin_dir_path(__FILE__) . 'data/block-styles.json';
        if (!file_exists($file)) {
            $this->manifest = ['blocks' => []];
            return $this->manifest;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local, plugin-bundled file; not user input, read on every request so WP_Filesystem's remote-credential overhead is avoided here.
        $raw = file_get_contents($file);
        $decoded = json_decode($raw, true);

        $this->manifest = (is_array($decoded) && isset($decoded['blocks']) && is_array($decoded['blocks']))
            ? $decoded
            : ['blocks' => []];

        return $this->manifest;
    }

    /**
     * Read the `style` schema for a PHP-registered dynamic block (i.e. one
     * registered via register_block_type() in core/blocks/*.php, such as
     * roobely/postgrid) straight from WordPress's live block registry.
     *
     * These blocks declare the same { default, style: [ { condition,
     * selector } ] } shape used in core/data/block-styles.json — they just
     * live in PHP instead of JS, so extract-css-manifest.js can't see them.
     * This mirrors that shape at runtime instead of requiring a build step.
     *
     * @param string $block_name e.g. "roobely/postgrid"
     * @return array|null Schema array keyed by attribute name, or null if
     *                     the block isn't registered / has no style schema.
     */
    private function get_dynamic_block_schema($block_name)
    {
        if (!class_exists('WP_Block_Type_Registry')) {
            return null;
        }

        $registry = WP_Block_Type_Registry::get_instance();
        if (!$registry->is_registered($block_name)) {
            return null;
        }

        $block_type = $registry->get_registered($block_name);
        if (empty($block_type->attributes) || !is_array($block_type->attributes)) {
            return null;
        }

        // Attribute defs are plain PHP arrays holding (object) literals for
        // nested condition/style entries (see core/blocks/postgrid.php).
        // Normalize everything to plain arrays so the rest of this class
        // (which expects array access like $def['style'], $cond['key']) can
        // treat a PHP-sourced schema identically to the JSON-decoded one.
        $normalized = json_decode(json_encode($block_type->attributes), true);

        return is_array($normalized) ? $normalized : null;
    }

    /**
     * Public entry point: generate all Roobely block CSS found in a post's content.
     *
     * @param string $content Raw post_content (already saved, from parse_blocks-ready source).
     * @return string Generated CSS.
     */
    public function generate_for_content($content)
    {
        if (empty($content) || !function_exists('parse_blocks')) {
            return '';
        }

        $blocks = parse_blocks($content);
        if (!is_array($blocks)) {
            return '';
        }

        return $this->process_blocks($blocks);
    }

    private function process_blocks($blocks)
    {
        $css = '';

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }

            if (isset($block['blockName']) && strpos($block['blockName'], 'roobely/') === 0) {
                $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
                $css  .= $this->generate_block_css($block['blockName'], $attrs);
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $css .= $this->process_blocks($block['innerBlocks']);
            }
        }

        return $css;
    }

    /**
     * Generate CSS for a single block instance.
     *
     * @param string $block_name e.g. "roobely/button"
     * @param array  $attrs      Attributes as saved in post_content.
     * @return string
     */
    public function generate_block_css($block_name, $attrs)
    {
        $manifest = $this->get_manifest();
        $short_name = str_replace('roobely/', '', $block_name);

        if (isset($manifest['blocks'][$short_name])) {
            $schema = $manifest['blocks'][$short_name];
        } else {
            // Not in the JS-derived manifest. Some blocks (e.g. postgrid) are
            // PHP-registered dynamic blocks whose `style` schema is declared
            // directly in their register_block_type() attributes rather than
            // mined from JS by build-tools/extract-css-manifest.js. Pull the
            // schema straight from the block registry for those instead of
            // silently dropping their CSS.
            $schema = $this->get_dynamic_block_schema($block_name);

            if ($schema === null) {
                // Genuinely not ported and not a registered dynamic block.
                return '';
            }

            // Cache for the rest of this request so repeated instances of
            // the same block don't re-hit the block registry every time.
            $this->manifest['blocks'][$short_name] = $schema;
        }

        if (empty($attrs['uniqueId']) || !is_string($attrs['uniqueId'])) {
            return '';
        }

        $selector_prefix = '.roobely-block-' . sanitize_html_class($attrs['uniqueId']);

        // Gutenberg omits attributes whose values equal their declared defaults
        // from saved block comments. The editor still applies those defaults
        // before CssGenerator runs, so the server fallback must do the same or
        // legacy blocks with only a uniqueId render without any block CSS.
        $merged = $attrs;
        foreach ($schema as $key => $def) {
            if (
                !array_key_exists($key, $merged) &&
                array_key_exists('default', $def)
            ) {
                $merged[$key] = $def['default'];
            }
        }

        $md = [];
        $sm = [];
        $xs = [];
        $not_responsive = [];

        foreach ($schema as $key => $def) {
            if (empty($def['style']) || !is_array($def['style'])) {
                continue;
            }
            if (!array_key_exists($key, $merged)) {
                continue;
            }

            $value = $merged[$key];

            foreach ($def['style'] as $style_entry) {
                if (empty($style_entry['selector'])) {
                    continue;
                }
                if (!$this->check_condition($style_entry, $merged)) {
                    continue;
                }

                $selector_tpl = $style_entry['selector'];

                if (is_array($value)) {
                    $device_used = false;
                    foreach (['md', 'sm', 'xs'] as $device) {
                        if (!$this->has_device_value($value, $device)) {
                            continue;
                        }
                        $device_used = true;
                        if (is_array($value[$device])) {
                            // e.g. row.padding: { md: { top, right, bottom, left }, unit }
                            // Mirrors: typeof settings[key].md == "object" ? objectField(settings[key].md).data : ...
                            $dimension = $this->css_dimension($value[$device]);
                        } else {
                            $dimension = $value[$device] . (isset($value['unit']) ? $value['unit'] : '');
                        }
                        $rendered = $this->single_field($selector_tpl, $selector_prefix, $key, $dimension);
                        if ($rendered !== null) {
                            ${$device}[] = $rendered;
                        }
                    }
                    if (!$device_used) {
                        $this->apply_object_attribute($value, $selector_tpl, $selector_prefix, $key, $md, $sm, $xs, $not_responsive);
                    }
                } else {
                    $rendered = $this->single_field($selector_tpl, $selector_prefix, $key, $value);
                    if ($rendered !== null) {
                        $not_responsive[] = $rendered;
                    }
                }
            }
        }

        $css = '';
        if (!empty($md)) {
            $css .= implode('', $md);
        }
        if (!empty($sm)) {
            $css .= '@media (max-width: 1199px) {' . implode('', $sm) . '}';
        }
        if (!empty($xs)) {
            $css .= '@media (max-width: 991px) {' . implode('', $xs) . '}';
        }
        if (!empty($not_responsive)) {
            $css .= implode('', $not_responsive);
        }

        return $css;
    }

    /**
     * Mirrors CssGenerator.js's `checkDepends`.
     */
    private function check_condition($style_entry, $settings)
    {
        if (empty($style_entry['condition']) || !is_array($style_entry['condition'])) {
            return true;
        }

        $depends = true;
        foreach ($style_entry['condition'] as $cond) {
            if (!isset($cond['key'], $cond['relation'])) {
                continue;
            }
            $actual = isset($settings[$cond['key']]) ? $settings[$cond['key']] : null;
            $expected = isset($cond['value']) ? $cond['value'] : null;
            $is_list = is_array($expected);

            if ($cond['relation'] === '==' || $cond['relation'] === '===') {
                $depends = $is_list ? in_array($actual, $expected) : ($actual == $expected);
            } elseif ($cond['relation'] === '!=' || $cond['relation'] === '!==') {
                $depends = $is_list ? !in_array($actual, $expected) : ($actual != $expected);
            }

            if (!$depends) {
                break;
            }
        }

        return $depends;
    }

    /**
     * Mirrors singleField() in CssGenerator.js for a plain scalar attribute value.
     * Returns null if there's nothing to render.
     */
    private function single_field($selector_tpl, $prefix, $key, $value)
    {
        $warp = $this->replace_warp($selector_tpl, $prefix);

        if (is_bool($value)) {
            return $value ? $warp : null;
        }

        if ($value === '' || $value === null) {
            return null;
        }

        if (strpos($warp, '{{') === false && strpos($warp, '{') === false) {
            // Selector is a bare wrapper with no template — not supported here by
            // design: this is the pathway CssGenerator.js uses for raw CSS text,
            // which this plugin intentionally never accepts from user input.
            return null;
        }

        return str_replace('{{' . $key . '}}', esc_attr($value), $warp);
    }

    private function replace_warp($selector_tpl, $prefix)
    {
        return str_replace('{{ROOBELY}}', $prefix, $selector_tpl);
    }

    /**
     * Dispatches a structured attribute object (padding, border, borderRadius,
     * spacer, color, typography, ...) to its field-specific generator and
     * folds the result into the md/sm/xs/not_responsive buckets, exactly like
     * the `objectField()` + bucket-fill logic in CssGenerator.js.
     */
    private function apply_object_attribute($value, $selector_tpl, $prefix, $key, &$md, &$sm, &$xs, &$not_responsive)
    {
        $warp = $this->replace_warp($selector_tpl, $prefix);

        // Mirrors the exact if/else-if priority chain of objectField() in
        // CssGenerator.js — order matters when a value object happens to
        // satisfy more than one condition's key check.
        if (!empty($value['openTypography'])) {
            $this->fold_typography($value, $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['openBg'])) {
            $css = $this->css_background($value);
            if ($css !== '') {
                $not_responsive[] = $warp . $css;
            }
            return;
        }

        if (!empty($value['openBorder'])) {
            $this->fold_border($value, $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['tableBorder'])) {
            $this->fold_device_rules($this->css_table_border($value), $warp, $md, $sm, $xs);
            return;
        }

        if (!empty($value['openShadow']) && !empty($value['color'])) {
            $not_responsive[] = $warp . $this->css_box_shadow($value);
            return;
        }

        if (isset($value['direction'])) {
            $not_responsive[] = $warp . $this->css_gradient($value);
            return;
        }

        if (isset($value['top']) || isset($value['left']) || isset($value['right']) || isset($value['bottom'])) {
            // Dimension fields use the selector template's own {{<attrKey>}}
            // slot (action "replace" in the JS), not a full brace-wrapped rule.
            $dimension = $this->css_dimension($value);
            $rendered = $this->single_field($selector_tpl, $prefix, $key, $dimension);
            if ($rendered !== null) {
                $not_responsive[] = $rendered;
            }
            return;
        }

        if (!empty($value['openShape'])) {
            $this->fold_shape($value, $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['openColor'])) {
            $css = $this->css_color($value);
            if ($css !== '{}') {
                $not_responsive[] = $warp . $css;
            }
            return;
        }

        if (!empty($value['spaceTop']) || !empty($value['spaceBottom'])) {
            $this->fold_device_rules($this->css_spacer($value), $warp, $md, $sm, $xs);
            return;
        }

        if (!empty($value['selectedSize'])) {
            $this->fold_device_rules($this->css_size($value), $warp, $md, $sm, $xs);
            return;
        }

        if (!empty($value['openBorderRadius'])) {
            $this->fold_shorthand_field($value, 'border-radius', 'radiusType', $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['openPadding'])) {
            $this->fold_shorthand_field($value, 'padding', 'paddingType', $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['openMargin'])) {
            $this->fold_shorthand_field($value, 'margin', 'marginType', $warp, $md, $sm, $xs, $not_responsive);
            return;
        }

        if (!empty($value['openRowReverse'])) {
            $this->fold_device_rules($this->css_row_reverse($value), $warp, $md, $sm, $xs);
            return;
        }

        if (!empty($value['openTransfrom'])) {
            $this->fold_device_rules($this->css_transform($value), $warp, $md, $sm, $xs);
            return;
        }

        // Anything else (e.g. the testimonial block's non-standard `openTy`
        // border toggle, which uses an ad-hoc shape rather than cssBorder's)
        // is intentionally skipped rather than guessed at.
    }

    private function fold_device_rules($device_rules, $warp, &$md, &$sm, &$xs)
    {
        foreach (['md', 'sm', 'xs'] as $device) {
            if (!empty($device_rules[$device])) {
                $bucket = &${$device};
                $output = '';
                foreach ($device_rules[$device] as $declaration) {
                    // Mirrors objectReplace() in CssGenerator.js, which appends
                    // ";" after every declaration when folding them into one rule.
                    $output .= $declaration . ';';
                }
                $bucket[] = $warp . '{' . $output . '}';
            }
        }
    }

    /**
     * Mirrors cssSpacer().
     */
    private function css_spacer($v)
    {
        $data = ['md' => [], 'sm' => [], 'xs' => []];
        if (!empty($v['spaceTop'])) {
            $data = $this->push_device($this->device_css($v['spaceTop'], 'padding-top:{{key}}'), $data);
        }
        if (!empty($v['spaceBottom'])) {
            $data = $this->push_device($this->device_css($v['spaceBottom'], 'padding-bottom:{{key}}'), $data);
        }
        return $data;
    }

    /**
     * Constrain a value that is only ever supposed to be a plain CSS
     * number (spacing, size, border-width, font-size, etc.) to a safe
     * numeric token before it is concatenated into a CSS rule string.
     *
     * Defense-in-depth: these values already come from editor UI controls
     * (sliders/number inputs), never freeform text, but this guarantees
     * that a malformed/tampered attribute value can never break out of
     * the declaration it's inserted into.
     *
     * Qubely stores some typography tokens with a leading dot and no
     * leading zero (letter-spacing ".04"). The number must keep that dot;
     * dropping it turns ".04em" into "04em".
     *
     * @param mixed $value
     * @return string A bare number (optionally decimal/negative), or '0'.
     */
    private function sanitize_numeric_css_value($value)
    {
        if (is_array($value)) {
            return '0';
        }

        if (preg_match('/-?(?:\d+\.\d+|\.\d+|\d+)/', (string) $value, $matches)) {
            return $matches[0];
        }

        return '0';
    }

    /**
     * Returns true when $arr[$device] holds a real, renderable value.
     *
     * Deliberately distinct from empty()/!! truthy checks: a device value of
     * 0 (or "0") is a legitimate, explicitly-set value (e.g. "no gutter on
     * tablet") and must not be treated the same as an unset/blank field, or
     * that breakpoint silently falls back to the next larger device's CSS.
     */
    private function has_device_value($arr, $device)
    {
        if (!is_array($arr) || !array_key_exists($device, $arr)) {
            return false;
        }

        $value = $arr[$device];

        if (is_array($value)) {
            return !empty($value);
        }

        return $value !== '' && $value !== null;
    }

    /**
     * Mirrors _device().
     */
    private function device_css($val, $selector)
    {
        $data = [];
        foreach (['md', 'sm', 'xs'] as $device) {
            if ($this->has_device_value($val, $device)) {
                $safe_value = $this->sanitize_numeric_css_value($val[$device]);
                $data[$device] = str_replace('{{key}}', $safe_value . (isset($val['unit']) ? $val['unit'] : ''), $selector);
            }
        }
        return $data;
    }

    /**
     * Mirrors _customDevice() — "custom" (per-side top/right/bottom/left) shorthand values,
     * stored as a single "T R B L" string, e.g. "10 5 10 5".
     */
    private function custom_device_css($val, $selector)
    {
        $data = [];
        foreach (['md', 'sm', 'xs'] as $device) {
            if (!$this->has_device_value($val, $device)) {
                continue;
            }
            $parts = explode(':', str_replace('{{key}}', $val[$device], $selector), 2);
            if (count($parts) !== 2) {
                continue;
            }
            list($css_prop, $shorthand) = $parts;
            $sides = $this->split_positional_sides($shorthand);
            $unit = isset($val['unit']) ? $val['unit'] : 'px';
            list($top, $right, $bottom, $left) = $sides;
            $data[$device] = "{$css_prop}:{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit};";
        }
        return $data;
    }

    private function push_device($device_css, $data)
    {
        foreach (['md', 'sm', 'xs'] as $device) {
            if (!empty($device_css[$device])) {
                $data[$device][] = $device_css[$device];
            }
        }
        return $data;
    }

    /**
     * Shared implementation for cssPadding()/cssBorderRadius() — identical shape,
     * differing only by CSS property name and the "*Type" field they key off.
     */
    private function fold_shorthand_field($v, $css_prop, $type_field, $warp, &$md, &$sm, &$xs, &$not_responsive)
    {
        $type = isset($v[$type_field]) ? $v[$type_field] : 'global';
        $unit = isset($v['unit']) ? $v['unit'] : 'px';

        if (isset($v['global']) && is_array($v['global']) || isset($v['custom']) && is_array($v['custom'])) {
            $data = ['md' => [], 'sm' => [], 'xs' => []];
            if ($type === 'global') {
                $val = is_array($v['global'] ?? null) ? array_merge($v['global'], ['unit' => $unit]) : ['unit' => $unit];
                $data = $this->push_device($this->device_css($val, $css_prop . ':{{key}};'), $data);
            } else {
                $val = is_array($v['custom'] ?? null) ? array_merge($v['custom'], ['unit' => $unit]) : ['unit' => $unit];
                $data = $this->push_device($this->custom_device_css($val, $css_prop . ':{{key}};'), $data);
            }
            $this->fold_device_rules($data, $warp, $md, $sm, $xs);
            return;
        }

        // Non-responsive (single value, not per-breakpoint).
        if ($type === 'global') {
            $global_val = isset($v['global']) ? $v['global'] : '0';
            $not_responsive[] = $warp . '{' . $css_prop . ':' . $global_val . $unit . ';}';
        } else {
            $sides = !empty($v['custom']) ? $this->split_positional_sides($v['custom']) : ['0', '0', '0', '0'];
            list($top, $right, $bottom, $left) = $sides;
            $not_responsive[] = $warp . '{' . $css_prop . ':' . "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit};" . '}';
        }
    }

    /**
     * Mirrors cssBorder() (border-width shorthand + fixed border-color/style).
     */
    private function fold_border($v, $warp, &$md, &$sm, &$xs, &$not_responsive)
    {
        $color = !empty($v['color']) ? $v['color'] : '#555d66';
        $type  = !empty($v['type']) ? $v['type'] : 'solid';
        $non_responsive_css = "border-color: {$color}; border-style: {$type};";
        $unit = isset($v['unit']) ? $v['unit'] : 'px';
        $width_type = isset($v['widthType']) ? $v['widthType'] : 'global';

        if (isset($v['global']) && is_array($v['global']) || isset($v['custom']) && is_array($v['custom'])) {
            $data = ['md' => [], 'sm' => [], 'xs' => []];
            if ($width_type === 'global') {
                $val = is_array($v['global'] ?? null) ? array_merge($v['global'], ['unit' => $unit]) : ['unit' => $unit];
                $data = $this->push_device($this->device_css($val, 'border-width:{{key}};'), $data);
            } else {
                $val = is_array($v['custom'] ?? null) ? array_merge($v['custom'], ['unit' => $unit]) : ['unit' => $unit];
                $data = $this->push_device($this->custom_device_css($val, 'border-width:{{key}};'), $data);
            }
            foreach (['md', 'sm', 'xs'] as $device) {
                $data[$device][] = $non_responsive_css;
            }
            $this->fold_device_rules($data, $warp, $md, $sm, $xs);
            return;
        }

        if ($width_type === 'global') {
            $global_val = isset($v['global']) ? $v['global'] : '0';
            $not_responsive[] = $warp . '{border-width:' . $global_val . $unit . ';' . $non_responsive_css . '}';
        } else {
            $sides = !empty($v['custom']) ? $this->split_positional_sides($v['custom']) : ['0', '0', '0', '0'];
            list($top, $right, $bottom, $left) = $sides;
            $not_responsive[] = $warp . '{border-width:' . "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit};" . $non_responsive_css . '}';
        }
    }

    /**
     * Mirrors cssColor() (solid color or linear/radial gradient, optional text-clip).
     */
    private function css_color($v)
    {
        $data = !empty($v['clip']) ? '-webkit-background-clip: text; -webkit-text-fill-color: transparent;' : '';
        $type = isset($v['type']) ? $v['type'] : 'color';
        $is_text = !empty($v['textColor']);

        if ($type === 'color') {
            if (!empty($v['color'])) {
                $data .= $is_text
                    ? 'color: ' . $v['color'] . ';'
                    : 'background-image: none; background-color: ' . $v['color'] . ';';
            }
        } elseif ($type === 'gradient' && !empty($v['gradient']) && is_array($v['gradient'])) {
            $g = $v['gradient'];
            $is_linear = isset($g['type']) && $g['type'] === 'linear';
            $stops = ($g['color1'] ?? '') . ' ' . ($g['start'] ?? 0) . '%,' . ($g['color2'] ?? '') . ' ' . ($g['stop'] ?? 100) . '%';

            if ($is_linear) {
                $gradient_css = 'linear-gradient(' . ($g['direction'] ?? 0) . 'deg, ' . $stops . ');';
            } else {
                $gradient_css = 'radial-gradient( circle at ' . ($g['radial'] ?? 'center') . ' , ' . $stops . ');';
            }

            if ($is_text) {
                $prefix = $is_linear ? 'background : -webkit-linear-gradient(' : 'background : radial-gradient(circle at ';
                // Faithful to the JS output shape for the text-clip case:
                $data .= ($is_linear
                    ? 'background : -webkit-linear-gradient(' . ($g['direction'] ?? 0) . 'deg, ' . $stops . ');'
                    : 'background : radial-gradient(circle at ' . ($g['radial'] ?? 'center') . ' , ' . $stops . ');'
                ) . '-webkit-background-clip: text;-webkit-text-fill-color: transparent;';
            } else {
                $data .= ($is_linear ? 'background-image : linear-gradient(' : 'background-image : radial-gradient( circle at ')
                    . ($is_linear ? (($g['direction'] ?? 0) . 'deg, ') : (($g['radial'] ?? 'center') . ' , '))
                    . $stops . ');';
            }
        }

        return '{' . $data . '}';
    }

    /**
     * :root custom properties for the active global color and typography preset.
     *
     * Matches assets/reactjs/src/helpers/globalCSS.js (setGlobalTypo_Variables
     * and the color variables). Blocks that reference a preset then use
     * var(--roobely-typoN-*). The same values are also written as
     * --qubely-typoN-* / --qubely-color-N so converted Qubely CSS still resolves.
     *
     * @param array $settings Decoded global options (presets + activePreset).
     * @return string
     */
    public function global_design_css($settings)
    {
        if (!is_array($settings)) {
            return '';
        }

        $preset_key = isset($settings['activePreset']) ? $settings['activePreset'] : null;
        $presets = isset($settings['presets']) && is_array($settings['presets']) ? $settings['presets'] : array();
        if ($preset_key === null || !isset($presets[$preset_key]) || !is_array($presets[$preset_key])) {
            return '';
        }

        $preset = $presets[$preset_key];
        $root = array('md' => array(), 'sm' => array(), 'xs' => array());
        $fixed = array();

        if (!empty($preset['colors']) && is_array($preset['colors'])) {
            $index = 1;
            foreach ($preset['colors'] as $color) {
                $safe = $this->sanitize_css_color($color);
                if ($safe === '') {
                    $index++;
                    continue;
                }
                $fixed[] = '--roobely-color-' . $index . ':' . $safe . ';';
                $fixed[] = '--qubely-color-' . $index . ':' . $safe . ';';
                $index++;
            }
        }

        if (!empty($preset['typography']) && is_array($preset['typography'])) {
            $index = 1;
            foreach ($preset['typography'] as $item) {
                $value = is_array($item) && isset($item['value']) && is_array($item['value']) ? $item['value'] : (is_array($item) ? $item : array());
                $this->append_global_typo_variables($value, $index, $root, $fixed);
                $index++;
            }
        }

        $css = '';
        if (!empty($root['md']) || !empty($fixed)) {
            $css .= ':root{' . $this->unique_declarations(array_merge($fixed, $root['md'])) . '}';
        }
        if (!empty($root['sm'])) {
            $css .= '@media (max-width: 1199px) {:root{' . $this->unique_declarations($root['sm']) . '}}';
        }
        if (!empty($root['xs'])) {
            $css .= '@media (max-width: 991px) {:root{' . $this->unique_declarations($root['xs']) . '}}';
        }

        return $css;
    }

    /**
     * One declaration per custom property. A Roobely name and its --qubely-*
     * alias are different properties and both stay.
     *
     * @param array $declarations Declaration strings, each ending in ";".
     * @return string
     */
    private function unique_declarations($declarations)
    {
        $seen = array();
        $out = '';
        foreach ($declarations as $declaration) {
            foreach (explode(';', (string) $declaration) as $part) {
                $part = trim($part);
                if ($part === '' || strpos($part, ':') === false) {
                    continue;
                }
                $name = strtolower(trim(strstr($part, ':', true)));
                if (isset($seen[$name])) {
                    continue;
                }
                $seen[$name] = true;
                $out .= $part . ';';
            }
        }
        return $out;
    }

    /**
     * @param array $value Typography value from a global preset.
     * @param int   $index 1-based preset index (globalSource).
     * @param array $root  Device buckets of custom properties.
     * @param array $fixed Non-responsive custom properties.
     */
    private function append_global_typo_variables($value, $index, &$root, &$fixed)
    {
        if (!is_array($value)) {
            return;
        }

        foreach (array(
            'size' => 'font-size',
            'height' => 'line-height',
            'spacing' => 'letter-spacing',
        ) as $field => $prop) {
            if (empty($value[$field]) || !is_array($value[$field])) {
                continue;
            }
            $token = $value[$field];
            $unit = isset($token['unit']) && $token['unit'] !== '' ? $this->sanitize_css_unit($token['unit']) : 'px';
            foreach (array('md', 'sm', 'xs') as $device) {
                if (!$this->has_device_value($token, $device)) {
                    continue;
                }
                $number = $this->sanitize_numeric_css_value($token[$device]);
                $decl = $this->typo_custom_property($index, $prop, $number . $unit);
                $root[$device][] = $decl;
            }
        }

        if (!empty($value['family'])) {
            $family = $this->sanitize_font_family($value['family']);
            $type = $this->sanitize_generic_family(isset($value['type']) ? $value['type'] : 'sans-serif');
            if ($family !== '') {
                $fixed[] = $this->typo_custom_property($index, 'font-family', "'" . $family . "'," . $type);
            }
        }

        if (isset($value['weight']) && $value['weight'] !== '') {
            $variant = roobely_google_font_variant($value['weight'], isset($value['style']) ? $value['style'] : '');
            $fixed[] = $this->typo_custom_property($index, 'font-weight', (string) $variant['weight']);
            $fixed[] = $this->typo_custom_property($index, 'font-style', $variant['italic'] ? 'italic' : 'normal');
        } elseif (!empty($value['style']) && !is_array($value['style'])) {
            $style = strtolower((string) $value['style']) === 'italic' ? 'italic' : 'normal';
            $fixed[] = $this->typo_custom_property($index, 'font-style', $style);
        }

        if (!empty($value['transform'])) {
            $transform = $this->sanitize_text_transform($value['transform']);
            if ($transform !== '') {
                $fixed[] = $this->typo_custom_property($index, 'text-transform', $transform);
            }
        }
    }

    /**
     * Write one custom property under both the Roobely and Qubely prefixes.
     */
    private function typo_custom_property($index, $prop, $value)
    {
        $index = (int) $index;
        return '--roobely-typo' . $index . '-' . $prop . ':' . $value . ';'
            . '--qubely-typo' . $index . '-' . $prop . ':' . $value . ';';
    }

    private function sanitize_font_family($family)
    {
        $family = preg_replace("/[^A-Za-z0-9 \\-]/", '', (string) $family);
        return trim($family);
    }

    private function sanitize_generic_family($type)
    {
        $allowed = array('sans-serif', 'serif', 'monospace', 'cursive', 'fantasy');
        $type = strtolower(trim((string) $type));
        return in_array($type, $allowed, true) ? $type : 'sans-serif';
    }

    private function sanitize_css_unit($unit)
    {
        $unit = strtolower(trim((string) $unit));
        return in_array($unit, array('px', 'em', 'rem', '%', 'vh', 'vw'), true) ? $unit : 'px';
    }

    private function sanitize_text_transform($transform)
    {
        $transform = strtolower(trim((string) $transform));
        return in_array($transform, array('none', 'capitalize', 'uppercase', 'lowercase'), true) ? $transform : '';
    }

    private function sanitize_css_color($color)
    {
        $color = trim((string) $color);
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
            return $color;
        }
        if (preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $color)) {
            return $color;
        }
        return '';
    }

    /**
     * Mirrors cssTypography(). A global preset emits the same var() rule the
     * editor writes. Custom typography still emits size, line-height, spacing,
     * family, weight and the other local properties. Google Font @import stays
     * out of block CSS; the stylesheet is enqueued separately.
     */
    private function fold_typography($v, $warp, &$md, &$sm, &$xs, &$not_responsive)
    {
        if (isset($v['activeSource']) && $v['activeSource'] === 'global') {
            $index = 0;
            if (isset($v['globalSource']) && $v['globalSource'] !== 'none' && $v['globalSource'] !== '') {
                $index = (int) $v['globalSource'];
            }
            if ($index > 0) {
                $not_responsive[] = $warp . '{font-family:var(--roobely-typo' . $index . '-font-family);'
                    . 'font-size:var(--roobely-typo' . $index . '-font-size);'
                    . 'font-weight:var(--roobely-typo' . $index . '-font-weight) !important;'
                    . 'font-style:var(--roobely-typo' . $index . '-font-style) !important;'
                    . 'line-height:var(--roobely-typo' . $index . '-line-height) !important;'
                    . 'letter-spacing:var(--roobely-typo' . $index . '-letter-spacing);'
                    . 'text-transform:var(--roobely-typo' . $index . '-text-transform);}';
            }
            return;
        }

        $data = ['md' => [], 'sm' => [], 'xs' => []];

        if (!empty($v['size']) && is_array($v['size'])) {
            $data = $this->push_device($this->device_css($v['size'], 'font-size:{{key}}'), $data);
        }
        if (!empty($v['height']) && is_array($v['height'])) {
            $data = $this->push_device($this->device_css($v['height'], 'line-height:{{key}} !important'), $data);
        }
        if (!empty($v['spacing']) && is_array($v['spacing'])) {
            $data = $this->push_device($this->device_css($v['spacing'], 'letter-spacing:{{key}}'), $data);
        }

        $this->fold_device_rules($data, $warp, $md, $sm, $xs);

        $simple = '';
        if (!empty($v['family'])) {
            $simple .= "font-family:'" . $v['family'] . "'," . (isset($v['type']) ? $v['type'] : 'sans-serif') . ';';
        }
        if (!empty($v['color'])) {
            $simple .= 'color:' . $v['color'] . ';';
        }
        if (!empty($v['style']) && !is_array($v['style'])) {
            $simple .= 'font-style:' . $v['style'] . ';';
        }
        if (!empty($v['decoration'])) {
            $simple .= 'text-decoration:' . $v['decoration'] . ';';
        }
        if (!empty($v['weight'])) {
            if (is_string($v['weight'])) {
                $simple .= 'font-weight:' . substr($v['weight'], 0, -1) . ';font-style:italic;';
            } else {
                $simple .= 'font-weight:' . $v['weight'] . ';font-style:normal;';
            }
        }
        if (!empty($v['transform'])) {
            $simple .= 'text-transform:' . $v['transform'] . ';';
        }

        if ($simple !== '') {
            $not_responsive[] = $warp . '{' . $simple . '}';
        }
    }

    /**
     * Mirrors cssBackground() + its inline split_bg() helper.
     * Returns '' when there's nothing to render (mirrors the JS `{}` sentinel).
     */
    private function css_background($v)
    {
        $type = isset($v['bgType']) ? $v['bgType'] : '';
        $image = isset($v['bgImage']) && is_array($v['bgImage']) ? $v['bgImage'] : [];
        $img_position = isset($v['bgimgPosition']) ? $v['bgimgPosition'] : '';
        $img_attachment = isset($v['bgimgAttachment']) ? $v['bgimgAttachment'] : '';
        $img_repeat = isset($v['bgimgRepeat']) ? $v['bgimgRepeat'] : '';
        $img_size = isset($v['bgimgSize']) ? $v['bgimgSize'] : '';
        $default_color = isset($v['bgDefaultColor']) ? $v['bgDefaultColor'] : '';
        $gradient = isset($v['bgGradient']) && is_array($v['bgGradient']) ? $v['bgGradient'] : [];
        $image_source = isset($v['bgimageSource']) ? $v['bgimageSource'] : 'local';
        $external_url = isset($v['externalImageUrl']) && is_array($v['externalImageUrl']) ? $v['externalImageUrl'] : [];

        $bg_data = $default_color !== '' ? 'background-color:' . $default_color . ';' : '';

        if ($type === 'image') {
            if ($image_source === 'local') {
                if (!empty($image['url'])) {
                    $bg_data .= 'background-image:url(' . $image['url'] . ');';
                }
            } elseif (!empty($external_url['url'])) {
                $bg_data .= 'background-image:url(' . $external_url['url'] . ');';
            }
            if ($img_position !== '') { $bg_data .= 'background-position:' . $img_position . ';'; }
            if ($img_attachment !== '') { $bg_data .= 'background-attachment:' . $img_attachment . ';'; }
            if ($img_repeat !== '') { $bg_data .= 'background-repeat:' . $img_repeat . ';'; }
            if ($img_size !== '') { $bg_data .= 'background-size:' . $img_size . ';'; }
        } elseif ($type === 'gradient' && !empty($gradient)) {
            $is_linear = isset($gradient['type']) && $gradient['type'] === 'linear';
            $stops = ($gradient['color1'] ?? '') . ' ' . ($gradient['start'] ?? 0) . '%,' . ($gradient['color2'] ?? '') . ' ' . ($gradient['stop'] ?? 100) . '%';
            if ($is_linear) {
                $bg_data .= 'background-image: linear-gradient(' . ($gradient['direction'] ?? 0) . 'deg, ' . $stops . ');';
            } else {
                $radial = isset($gradient['radial']) ? $gradient['radial'] : 'center';
                $bg_data .= 'background-image: radial-gradient( circle at ' . $radial . ' , ' . $stops . ');';
            }
        }

        $background = '{' . $bg_data . '}';

        if ($type === 'video' && !empty($v['bgVideoFallback']) && !empty($v['bgVideoFallback']['url'])) {
            $background .= 'background-image: url(' . $v['bgVideoFallback']['url']
                . '); background-position: center; background-repeat: no-repeat; background-size: cover;';
        }

        return $background === '{}' ? '' : $background;
    }

    /**
     * Mirrors tableBorder(). Expects the nested shape
     * { border: { widthType, global: {md,sm,xs}, color, unit } }.
     */
    private function css_table_border($v)
    {
        $border = isset($v['border']) && is_array($v['border']) ? $v['border'] : [];
        $color = !empty($border['color']) ? $border['color'] : '#E5E7EA';
        $non_responsive_css = 'border-style:hidden;';
        $unit = isset($border['unit']) ? $border['unit'] : 'px';
        $width_type = isset($border['widthType']) ? $border['widthType'] : '';

        $data = ['md' => [], 'sm' => [], 'xs' => []];
        if ($width_type === 'global' && isset($border['global']) && is_array($border['global'])) {
            foreach (['md', 'sm', 'xs'] as $device) {
                if (!empty($border['global'][$device])) {
                    $data[$device][] = 'box-shadow: 0 0 0 ' . $border['global'][$device] . $unit . ' ' . $color . ';';
                }
            }
        }
        foreach (['md', 'sm', 'xs'] as $device) {
            $data[$device][] = $non_responsive_css;
        }
        return $data;
    }

    /**
     * Mirrors cssBoxShadow().
     */
    private function css_box_shadow($v)
    {
        $inset = isset($v['inset']) ? $v['inset'] : '';
        return '{ box-shadow:' . $inset . ' ' . ($v['horizontal'] ?? 0) . 'px ' . ($v['vertical'] ?? 0) . 'px '
            . ($v['blur'] ?? 0) . 'px ' . ($v['spread'] ?? 0) . 'px ' . ($v['color'] ?? '') . '; }';
    }

    /**
     * Mirrors cssGradient(v, "return") — the direct/standalone gradient field
     * (as opposed to the gradient nested inside cssColor() or cssBackground()).
     */
    private function css_gradient($v)
    {
        $is_linear = isset($v['type']) && $v['type'] === 'linear';
        $gradient_value = $is_linear
            ? 'linear-gradient(' . ($v['direction'] ?? 0) . 'deg, '
            : 'radial-gradient( circle at ' . ($v['radial'] ?? 'center') . ' , ';
        $gradient_value .= ($v['color1'] ?? '') . ' ' . ($v['start'] ?? 0) . '%,' . ($v['color2'] ?? '') . ' ' . ($v['stop'] ?? 100) . '%)';

        $css = 'background:' . $gradient_value
            . (!empty($v['clip']) ? '-webkit-background-clip: text; -webkit-text-fill-color: transparent;' : '');

        return '{' . $css . '}';
    }

    /**
     * Mirrors cssDimension() — plain "T R B L" shorthand string, used via the
     * "replace" action (substituted into the selector template's own
     * {{<attrKey>}} slot rather than wrapped as a standalone rule).
     */
    private function css_dimension($v)
    {
        $unit = (isset($v['unit']) && $v['unit'] !== '') ? $v['unit'] : 'px';
        $top = $this->css_dimension_side(isset($v['top']) ? $v['top'] : 0);
        $right = $this->css_dimension_side(isset($v['right']) ? $v['right'] : 0);
        $bottom = $this->css_dimension_side(isset($v['bottom']) ? $v['bottom'] : 0);
        $left = $this->css_dimension_side(isset($v['left']) ? $v['left'] : 0);
        return $top . $unit . ' ' . $right . $unit . ' ' . $bottom . $unit . ' ' . $left . $unit;
    }

    /**
     * Mirror cssDimension()'s `side || 0`.
     *
     * A cleared dimension input is stored as "". Concatenating that with the
     * unit prints "px" and invalidates the shorthand. Numeric 0 stays 0.
     *
     * @param mixed $value
     * @return string
     */
    private function css_dimension_side($value)
    {
        if ($value === '' || $value === null || $value === false) {
            return '0';
        }

        return $this->sanitize_numeric_css_value($value);
    }

    /**
     * Mirrors cssShape() plus its bespoke dispatch branch in CssGenerator.js
     * (the `shape[]` entries are appended with the selector prefix but no
     * extra brace-wrapping since they're already full rules; the width/height
     * device rules use objectAppend semantics — concatenation, not folding
     * into one combined declaration block).
     */
    private function fold_shape($v, $warp, &$md, &$sm, &$xs, &$not_responsive)
    {
        $shape = [];
        if (!empty($v['color'])) {
            $shape[] = ' svg path{fill:' . $v['color'] . ';}';
            $shape[] = ' svg polygon{fill:' . $v['color'] . ';}';
        }
        if (!empty($v['flipShapeDivider'])) {
            $shape[] = (isset($v['shapeType']) && $v['shapeType'] === 'top')
                ? ' svg { transform: rotateY(180deg) translateX(50%);}'
                : ' svg { transform: rotate(180deg) translate(50%);}';
        }
        if (!empty($v['front'])) {
            $shape[] = '{z-index: 99;}';
        }
        foreach ($shape as $el) {
            $not_responsive[] = $warp . $el;
        }

        $data = ['md' => [], 'sm' => [], 'xs' => []];
        if (!empty($v['width']) && is_array($v['width'])) {
            $data = $this->push_device($this->device_css($v['width'], ' svg {width:{{key}};}'), $data);
        }
        if (!empty($v['height']) && is_array($v['height'])) {
            $data = $this->push_device($this->device_css($v['height'], ' svg {height:{{key}};}'), $data);
        }
        foreach (['md', 'sm', 'xs'] as $device) {
            if (empty($data[$device])) {
                continue;
            }
            $bucket = &${$device};
            $output = '';
            foreach ($data[$device] as $decl) {
                $output .= $warp . $decl; // objectAppend semantics: raw concatenation, no extra brace wrap.
            }
            $bucket[] = $output;
        }
    }

    /**
     * Mirrors cssSize() (paddingX/paddingY shorthand fields). Faithfully
     * reproduces the JS's double-unit quirk on the *X (left) value, since the
     * unit is baked into the template ahead of a global str_replace that also
     * appends the unit — kept for output parity with the client-side engine.
     */
    private function css_size($v)
    {
        $data = ['md' => [], 'sm' => [], 'xs' => []];
        if (!empty($v['paddingX']) && is_array($v['paddingX'])) {
            $unit = isset($v['paddingX']['unit']) ? $v['paddingX']['unit'] : '';
            $tpl = 'padding-left:{{key}}' . $unit . ';padding-right:{{key}}';
            $data = $this->push_device($this->device_css($v['paddingX'], $tpl), $data);
        }
        if (!empty($v['paddingY']) && is_array($v['paddingY'])) {
            $unit = isset($v['paddingY']['unit']) ? $v['paddingY']['unit'] : '';
            $tpl = 'padding-top:{{key}}' . $unit . ';padding-bottom:{{key}}';
            $data = $this->push_device($this->device_css($v['paddingY'], $tpl), $data);
        }
        return $data;
    }

    /**
     * Mirrors cssRowReverse().
     */
    private function css_row_reverse($v)
    {
        $data = ['md' => [], 'sm' => [], 'xs' => []];
        $values = isset($v['values']) && is_array($v['values']) ? $v['values'] : [];
        if (!empty($values['md'])) { $data['md'][] = 'flex-direction:row-reverse'; }
        if (!empty($values['sm'])) { $data['sm'][] = 'flex-direction:column-reverse'; }
        if (!empty($values['xs'])) { $data['xs'][] = 'flex-direction:column-reverse'; }
        return $data;
    }

    /**
     * Mirrors cssTransform() (translateX/translateY per breakpoint).
     */
    private function css_transform($v)
    {
        $tx = isset($v['translateX']) && is_array($v['translateX']) ? $v['translateX'] : [];
        $ty = isset($v['translateY']) && is_array($v['translateY']) ? $v['translateY'] : [];
        $data = ['md' => [], 'sm' => [], 'xs' => []];

        foreach (['md', 'sm', 'xs'] as $device) {
            if (!empty($tx[$device]) || !empty($ty[$device])) {
                $x_unit = isset($tx['unit']) ? $tx['unit'] : 'px';
                $y_unit = isset($ty['unit']) ? $ty['unit'] : 'px';
                $x_val = (isset($tx[$device]) && $tx[$device] !== '') ? $tx[$device] : '0';
                $y_val = (isset($ty[$device]) && $ty[$device] !== '') ? $ty[$device] : '0';
                $data[$device][] = 'transform: translateX(' . $x_val . $x_unit . ') translateY(' . $y_val . $y_unit . ')';
            }
        }

        return $data;
    }
}
