<?php
/**
 * Google Fonts stylesheet URLs for the CSS2 API.
 *
 * The previous builder put the CSS API v1 query (family:100,100italic|Other:400)
 * on fonts.googleapis.com/css2. That endpoint rejects the v1 syntax with HTTP 400,
 * so no font files load. css2 wants one family parameter per family:
 * family=Name:ital,wght@0,400;1,700
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Split a Qubely/Roobely weight into a numeric weight and an italic flag.
 *
 * Numeric weights are roman. A trailing "i" ("700i") or the word "italic"
 * marks italic, matching the editor's font-style handling.
 *
 * @param mixed  $weight
 * @param string $style Explicit font-style, when the typography value has one.
 * @return array{weight:int,italic:bool}
 */
function roobely_google_font_variant($weight, $style = '')
{
    $italic = (is_string($style) && strtolower($style) === 'italic');
    $numeric = 400;

    if (is_string($weight)) {
        $token = strtolower(trim($weight));
        if ($token !== '' && substr($token, -6) === 'italic') {
            $italic = true;
            $token = substr($token, 0, -6);
        } elseif ($token !== '' && substr($token, -1) === 'i' && is_numeric(substr($token, 0, -1))) {
            $italic = true;
            $token = substr($token, 0, -1);
        }
        if (is_numeric($token)) {
            $numeric = (int) $token;
        }
    } elseif (is_numeric($weight)) {
        $numeric = (int) $weight;
    }

    if ($numeric < 1 || $numeric > 1000) {
        $numeric = 400;
    }

    return array(
        'weight' => $numeric,
        'italic' => $italic,
    );
}

/**
 * One font face from a typography value, or null when it has no family.
 *
 * @param mixed $typo
 * @return array{family:string,weight:int,italic:bool}|null
 */
function roobely_google_font_face_from_typography($typo)
{
    if (!is_array($typo)) {
        return null;
    }

    $family = isset($typo['family']) ? trim((string) $typo['family']) : '';
    if ($family === '') {
        return null;
    }

    $variant = roobely_google_font_variant(
        isset($typo['weight']) ? $typo['weight'] : 400,
        isset($typo['style']) ? (string) $typo['style'] : ''
    );

    return array(
        'family' => $family,
        'weight' => $variant['weight'],
        'italic' => $variant['italic'],
    );
}

/**
 * Faces declared on block typography attributes, including inner blocks.
 *
 * @param array $blocks parse_blocks() output.
 * @return array<int,array{family:string,weight:int,italic:bool}>
 */
function roobely_google_font_faces_from_blocks($blocks)
{
    $faces = array();
    if (!is_array($blocks)) {
        return $faces;
    }

    foreach ($blocks as $block) {
        if (!is_array($block)) {
            continue;
        }
        if (!empty($block['attrs']) && is_array($block['attrs'])) {
            foreach ($block['attrs'] as $attr) {
                if (!is_array($attr) || empty($attr['family'])) {
                    continue;
                }
                if (isset($attr['activeSource']) && $attr['activeSource'] === 'global') {
                    continue;
                }
                $face = roobely_google_font_face_from_typography($attr);
                if ($face) {
                    $faces[] = $face;
                }
            }
        }
        if (!empty($block['innerBlocks'])) {
            $faces = array_merge($faces, roobely_google_font_faces_from_blocks($block['innerBlocks']));
        }
    }

    return $faces;
}

/**
 * Faces from the active global typography preset.
 *
 * @param array $settings Decoded roobely_global_options / qubely_global_options.
 * @return array<int,array{family:string,weight:int,italic:bool}>
 */
function roobely_google_font_faces_from_settings($settings)
{
    $faces = array();
    if (!is_array($settings)) {
        return $faces;
    }

    $preset_key = isset($settings['activePreset']) ? $settings['activePreset'] : null;
    $presets = isset($settings['presets']) && is_array($settings['presets']) ? $settings['presets'] : array();
    if ($preset_key === null || !isset($presets[$preset_key]['typography']) || !is_array($presets[$preset_key]['typography'])) {
        return $faces;
    }

    foreach ($presets[$preset_key]['typography'] as $item) {
        $value = is_array($item) && isset($item['value']) && is_array($item['value']) ? $item['value'] : $item;
        $face = roobely_google_font_face_from_typography($value);
        if ($face) {
            $faces[] = $face;
        }
    }

    return $faces;
}

/**
 * Build a css2 stylesheet URL, or '' when there is nothing to load.
 *
 * System fonts are omitted. Each remaining family is one `family` parameter
 * listing every used weight in roman and italic. Italic is requested for
 * every weight, because rich text can italicize that weight with <em> or <i>
 * even when the typography setting itself is roman. display=swap is always set.
 *
 * @param array $faces List of family/weight/italic faces.
 * @return string
 */
function roobely_google_fonts_url($faces)
{
    $system = array(
        'Arial',
        'Tahoma',
        'Verdana',
        'Helvetica',
        'Times New Roman',
        'Trebuchet MS',
        'Georgia',
    );

    $by_family = array();
    foreach ((array) $faces as $face) {
        if (!is_array($face) || empty($face['family'])) {
            continue;
        }
        $family = trim((string) $face['family']);
        if ($family === '' || in_array($family, $system, true)) {
            continue;
        }
        $variant = roobely_google_font_variant(
            isset($face['weight']) ? $face['weight'] : 400,
            !empty($face['italic']) ? 'italic' : ''
        );
        $ital = $variant['italic'] ? 1 : 0;
        $by_family[$family][$ital][$variant['weight']] = true;
        // <em> and <i> use the italic face of whatever weight is loaded.
        $by_family[$family][1][$variant['weight']] = true;
    }

    if (empty($by_family)) {
        return '';
    }

    $params = array();
    foreach ($by_family as $family => $italics) {
        $tuples = array();
        foreach (array(0, 1) as $ital) {
            if (empty($italics[$ital])) {
                continue;
            }
            $weights = array_keys($italics[$ital]);
            sort($weights, SORT_NUMERIC);
            foreach ($weights as $weight) {
                $tuples[] = $ital . ',' . $weight;
            }
        }
        $encoded = str_replace('%20', '+', rawurlencode($family));
        $params[] = 'family=' . $encoded . ':ital,wght@' . implode(';', $tuples);
    }

    return 'https://fonts.googleapis.com/css2?' . implode('&', $params) . '&display=swap';
}
