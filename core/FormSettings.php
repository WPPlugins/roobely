<?php
/**
 * Keep email and reCAPTCHA secret settings out of front-end form HTML.
 *
 * Older Contact Form saves, and Roobely Pro's form block, still write these
 * values into hidden inputs. The submit handler reads them from the block
 * attributes, so the inputs are not needed in the browser. Message fields
 * and the reCAPTCHA site key stay: the form script reads those from the DOM.
 *
 * Pro 1.0.14 strips the same input names on render_block (priority 10).
 * This runs on the block-specific hook after that. A second pass finds
 * nothing, so the two filters do not fight.
 *
 * @package Roobely
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Remove hidden settings inputs from one form block's HTML.
 *
 * @param string $html Rendered block HTML.
 * @return string
 */
function roobely_strip_form_setting_inputs($html)
{
    if (!is_string($html) || $html === '') {
        return $html;
    }

    $stripped = preg_replace(
        '~<input\b[^>]*\bname=(["\'])(email-receiver|email-headers|email-from|email-subject|email-body|recaptcha-secret-key)\1[^>]*>\s*~is',
        '',
        $html
    );

    return is_string($stripped) ? $stripped : $html;
}
