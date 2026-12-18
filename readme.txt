=== Roobely – Advanced Blocks ===
Contributors: tiger12, gteigland
Donate link: https://roobely.com
Tags: blocks, page-builder, block-editor, responsive, custom-blocks
Requires at least: 6.1
Tested up to: 7.2
Stable tag: 1.0.22
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Actively maintained fork of Qubely. 29 advanced blocks for the block editor; Roobely Pro converts existing Qubely blocks automatically.

== Description ==

Roobely is a modern WordPress block plugin designed for performance, flexibility, and a clean editing experience.

Roobely adds 29 advanced blocks to the WordPress block editor, plus a flexible row-column layout builder, global colors and typography, and responsive controls with per-device visibility.

Roobely is an actively maintained fork of the Qubely blocks plugin. It gets regular updates and fixes so your blocks keep working with new WordPress releases.

Roobely focuses on:

* Faster editor performance
* Lightweight asset loading
* Clean and maintainable architecture
* Responsive design controls
* Better compatibility with modern themes
* Optimized frontend performance

== Features ==

* Advanced block collection
* Responsive layout controls
* Typography and spacing customization
* Gradient, shadow, and animation support
* Lightweight frontend assets
* Flexible design system
* Compatible with modern WordPress themes
* Performance-focused architecture

== Included Blocks ==

Roobely includes these 29 blocks:

* Row
* Heading
* Advanced Text
* Animated Headline
* Button
* Button Group
* Icon
* Icon List
* Advanced List
* Image
* Image Comparison
* Divider
* Info Box
* Pricing
* Team
* Testimonial
* Counter
* Progress Bar
* Pie Progress
* Tabs
* Accordion
* Social Icons
* Video Popup
* Google Map
* Post Grid
* Timeline
* Table of Contents
* Contact Form
* Block Wrapper

== Pro Features ==

Coming from Qubely? Roobely Pro automatically converts your Qubely and Qubely Pro blocks to Roobely blocks, so you can switch without rebuilding your pages.

Roobely Pro includes:

* Automatic conversion of Qubely and Qubely Pro blocks to Roobely blocks
* WooCommerce blocks
* Forms builder
* Carousel blocks
* Additional premium design components
* Extended customization options

More information: https://roobely.com

== Coming from Qubely? ==

If your site was built with Qubely, you do not have to rebuild it.

Roobely Pro automatically converts your Qubely and Qubely Pro blocks to Roobely blocks and keeps their content and styling, so you can switch without rebuilding your pages. Automatic conversion is a Roobely Pro feature.

Follow the step-by-step guide: https://roobely.com/tutorial/

= Free blocks =

Accordion, Advanced List, Advanced Text, Animated Headline, Button, Button Group, Contact Form, Counter, Divider, Google Map, Heading, Icon, Icon List, Image, Image Comparison, Info Box, Pie Progress, Post Grid, Pricing, Progress Bar, Row, Social Icons, Table of Contents, Tabs, Team, Testimonial, Timeline, Video Popup, Wrapper.
Block documentation: https://roobely.com/documentation/

= Roobely Pro (optional, sold separately) =

Roobely Pro adds 15 Pro blocks (including Countdown, Form Builder, Gallery, Modal and Table Builder) and automatic Qubely-to-Roobely block conversion. Pricing: https://roobely.com/roobely-pricing/


== Installation ==

1. In WordPress, go to Plugins → Add New, search for "Roobely", then Install and Activate. Or upload the plugin folder to /wp-content/plugins/roobely and activate it.
2. Open any page in the block editor and add Roobely blocks from the inserter.
3. Switching from Qubely? Follow https://roobely.com/tutorial/. The automatic conversion requires Roobely Pro.

== External Services ==

This plugin connects to several external services to provide additional functionality. All services are optional and require explicit user configuration.

### 1. Google Fonts API
- **Purpose**: Loads custom fonts for better typography in Roobely blocks
- **Data Sent**: Font family names selected by the user in block settings
- **When**: When a Roobely block uses custom fonts AND the user enables Google Fonts in plugin settings (OFF by default)
- **Service Provider**: Google LLC
- **Privacy Policy**: https://policies.google.com/privacy
- **Terms of Service**: https://developers.google.com/fonts/terms

### 2. Google reCAPTCHA
- **Purpose**: Prevents spam submissions in Roobely Contact Form blocks
- **Data Sent**: User's interaction with the contact form, CAPTCHA response token, page URL
- **When**: When the Contact Form block is configured with reCAPTCHA enabled
- **Service Provider**: Google LLC
- **Privacy Policy**: https://policies.google.com/privacy
- **Terms of Service**: https://policies.google.com/terms

### 3. Google Maps API
- **Purpose**: Displays interactive maps in the Map block
- **Data Sent**: Location data, place IDs, map coordinates, API key (provided by site owner)
- **When**: When the Map block is added to a page and configured with a Google Maps API key
- **Service Provider**: Google LLC
- **Privacy Policy**: https://policies.google.com/privacy
- **Terms of Service**: https://cloud.google.com/maps-platform/terms

### 4. Roobely Licensing Server (Pro Version Only)
- **Purpose**: Validates Pro license keys for premium features
- **Data Sent**: License key, site URL, product ID
- **When**: During license activation and periodic validation checks
- **Service Provider**: Roobely (tiger12)
- **Privacy Policy**: https://roobely.com/privacy-policy/
- **Terms of Service**: https://roobely.com/terms-of-service/

### 5. YouTube
This plugin connects to YouTube's embedding service to display video content in the Video Popup block.

When a user loads a page containing the Video Popup block, the plugin:
- Builds an embedded YouTube player URL
- Loads the YouTube iframe player API
- The visitor's browser connects to YouTube and may send standard request data such as IP address, browser details, cookies, and the page URL/referrer according to Google's policies

This service is provided by YouTube (Google):
- Terms of Service: https://www.youtube.com/t/terms
- Privacy Policy: https://policies.google.com/privacy

### 6. Vimeo
This plugin connects to Vimeo's embedding service to display video content in the Video Popup block when a Vimeo URL is used.

When a user loads a page containing the Video Popup block configured with a Vimeo video, the plugin:
- Builds an embedded Vimeo player URL (player.vimeo.com)
- The visitor's browser connects to Vimeo and may send standard request data such as IP address, browser details, cookies, and the page URL/referrer according to Vimeo's policies

This service is provided by Vimeo, Inc.:
- Terms of Service: https://vimeo.com/terms
- Privacy Policy: https://vimeo.com/privacy

### 7. Mailchimp
This plugin optionally connects to Mailchimp to submit form data.

When: When a contact form block is configured with Mailchimp as the form action
Data Sent: Form field values submitted to Mailchimp's form endpoint
Service Provider: Mailchimp (The Rocket Science Group)
Privacy Policy: https://mailchimp.com/legal/privacy/
Terms of Service: https://mailchimp.com/legal/terms/

== Source Code ==

This plugin ships with compiled and minified JavaScript assets for best performance and smaller download size.

The complete original unminified source code (React components, build tools, and all development files) used to generate these assets is publicly available at:

**https://bitbucket.org/tiger12/roobely**

**Build Instructions:**

cd assets/reactjs
npm install
npm run build


You can browse the full unminified source code (including the React source) directly in the public repository above (no login required).

**Note:** The minified `.js` files included in this plugin were built from the sources in the repository linked above.

**Primary source location:** `assets/reactjs/src/` in the repository above contains the primary, hand-edited React source code for this plugin. Files such as `assets/js/roobely.js` are generated webpack bundles produced from that source via the build instructions above, not source files themselves.

**Minified asset sources**

In the public Bitbucket repository (these unminified `.js` files are not included in the plugin ZIP; they are only available in the repository linked above):

* assets/js/roobely.min.js → assets/js/roobely.js
* assets/js/license-activation.min.js → assets/js/license-activation.js
* assets/js/common-script.min.js → assets/js/common-script.js
* assets/js/custom-roobely.min.js → assets/js/custom-roobely.js
* assets/js/htmlDecoder.min.js → assets/js/htmlDecoder.js
* assets/js/interaction.min.js → assets/js/interaction.js
* assets/js/jquery.animatedheadline.min.js → assets/js/jquery.animatedheadline.js
* assets/js/roobely-video-popup.min.js → assets/js/roobely-video-popup.js
* assets/js/blocks/contactform.min.js → assets/js/blocks/contactform.js
* assets/js/blocks/image-comparison.min.js → assets/js/blocks/image-comparison.js
* assets/js/blocks/map.min.js → assets/js/blocks/map.js

== Third-Party Libraries ==

Library: Font Awesome
Version: 7.2.0
License: MIT
Source: https://fontawesome.com/
Status: Actively maintained

Library: Roobely Video Popup (Custom Implementation)
Version: 1.0
License: GPLv2 or later (original code, bundled with this plugin — not a fork of Magnific Popup, and MIT terms do not apply)
Source: https://bitbucket.org/tiger12/roobely/src/main/assets/js/roobely-video-popup.js
Status: Maintained by the Roobely team
Notes: A small, dependency-free custom lightbox used by the Video Popup block to embed YouTube and Vimeo videos.

Library: jQuery
Version: WP Core
License: MIT
Source: https://jquery.com/
Status: Actively maintained

== Frequently Asked Questions ==
= Is Roobely free? =
Yes. The core plugin is free.
= Does Roobely work with all themes? =
Roobely works with most modern block editor compatible themes.
= Is the plugin optimized for performance? =
Yes. Google Fonts are disabled by default.
= How do I enable Google Fonts? =
Go to Roobely → Settings → Advanced and set "Load Google Fonts" to Yes.
= Where do I get help? =
Use the WordPress.org support forum for the free plugin, or https://roobely.com/contact/ for Pro and licensing questions.

= Coming from Qubely? =
Roobely Pro automatically converts your Qubely and Qubely Pro blocks to Roobely blocks and keeps their content and styling, so you can switch without rebuilding your pages. Automatic conversion is a Roobely Pro feature. Follow the step-by-step guide: https://roobely.com/tutorial/

== Security ==

We take the security of Roobely seriously. If you believe you have found a security vulnerability, please report it privately so we can fix it before it is disclosed.

* Email: security@gantry.org
* Please include the Roobely version, the affected file or URL, steps to reproduce, and the impact you observed.
* Please do not post vulnerabilities in the WordPress.org support forums or other public channels.

We aim to acknowledge reports within 3 business days and to keep you updated until a fix is released. Security fixes are noted in the changelog with a "Security:" prefix. You can also report through the WordPress.org plugin security team (plugins@wordpress.org) or Wordfence and Patchstack's coordinated disclosure programs.

== Changelog ==
= 1.0.22 =

Fixed: Italic text such as em and i tags now uses a real italic font. Every loaded weight is requested in italic as well as roman, and the Google Fonts address stays a valid css2 URL.
Fixed: Saved global colors were losing to the default purple and blue in the block stylesheet, because those defaults were printed later. The saved colors are printed with the stylesheet and the defaults use :where(:root), so the saved colors win. Each color and typography variable is printed once.
Fixed: A reusable block that Qubely never gave its own stylesheet was picking up global typography, including font size, and covering the theme's sizes. Set the post meta `_roobely_skip_global_typo` on that wp_block (or the block attribute `skipGlobalTypo`) and the global typography is left off. Roobely Pro sets this when it converts those blocks.

= 1.0.21 =

Fixed: Contact Form and Form no longer print the recipient address, email headers, subject, body or reCAPTCHA secret in the page HTML. The form still submits; those settings are read on the server from the saved block. The message text and the reCAPTCHA site key stay in the form.
Fixed: Opening a post in the editor no longer marks it as unsaved. Loading the global typography preset was writing a hidden value into the post. Changing the global settings still enables Update, and saving the post still stores them.
Fixed: Opening a post that has a Divider block no longer marks it as unsaved. The divider height value is filled in without counting as an edit.

= 1.0.20 =

Fixed: Google Fonts did not load when the setting was turned on. The font address used the current Google stylesheet with the previous query format, so Google rejected it and the page kept the theme font. The address now lists each family with the weights and italics that are actually used.
Fixed: Global typography presets (font, size, line height and weight) were not included in the CSS Roobely builds on the server. Pages converted from Qubely, and pages that use those presets, now get the same typography on the front end and in the editor. If Roobely's own global settings have not been saved yet, the previous Qubely settings are used.
Fixed: Contact Form field widths did not apply on pages converted from Qubely. The widths are now read from the block settings, so each field keeps its width on desktop, tablet and phone.
Fixed: Wide-aligned blocks no longer get a negative 80px side margin, which pushed converted rows past the edge of the screen on phones.
Fixed: Pages converted from Qubely keep their fonts and sizes after they are saved in the editor. The global typography values are printed on every page and no longer depend on the old Qubely CSS.

= 1.0.19 =

Fixed: WordPress 7.2 showed InnerBlocks template warnings in the editor console for the Row, Tabs, Accordion and Button Group blocks. These blocks now set up their default content in the way WordPress 7.2 expects. Older WordPress versions work as before, and existing pages are not changed.

= 1.0.18 =

Tested with WordPress 7.2.
Fixed: Text block no longer shows as invalid after reload when an anchor (ID) was added to it, for example by the Table of Contents block. The anchor is now kept when the page is saved and reopened.
Fixed: Image Comparison blocks could make the page scroll sideways on phones while the editor placeholder was showing. The placeholder now fills its half instead of using a fixed width.
Fixed: the Tab block no longer triggers a WordPress 7.2 deprecation notice in the editor console. Tabs work the same.

= 1.0.17 =

Fixed: Contact Form front-end script was shipped empty, so forms could not submit. Since 1.0.12 the release build could write an empty contactform.min.js, so the form did not validate or send and instead reloaded the page with the fields in the address bar. The build now always minifies from the source file and fails if any shipped script is empty or far smaller than its source.

= 1.0.16 =

Fixed: media picker opening unstyled in the WordPress 7.1 iframed editor. On some sites the Insert/Upload media window in Roobely blocks (and in other blocks) showed as plain text over the page ("Select or Upload Media", "Upload files", "Media Library") because the media library stylesheet was missing from the editor screen. Roobely now checks for that stylesheet when the media window opens and adds it if it is missing. No changes to blocks or saved content.

= 1.0.15 =

Fixed: Roobely blocks could show up unstyled on the frontend when a page's block IDs changed on save but the editor's copy of the page CSS was not updated. Roobely now checks the saved CSS against the blocks on the page, both on save and on the frontend, and builds server-side CSS for any block it does not cover. The result is cached, so it is not rebuilt on every page view. Pages that are already affected are fixed on their next view, with no re-save needed.
Improved: If the editor cannot save a page's block styles, it now shows a notice instead of failing silently, and one broken block no longer stops styles from being saved for the rest of the page.

= 1.0.14 =

Fixed: Typing "succeed" in a Roobely block no longer turns the word into Korean characters. The editor recovery script was reading the letters "uccee" inside that word as a unicode escape and replacing them with a Hangul syllable. Ordinary words are left as typed. Real escaped content, such as u003c, is still decoded.

= 1.0.13 =

New: Roobely > Settings has a "Qubely Conversion" tab next to "Advanced". It lists what on the site still uses Qubely (posts, saved Qubely CSS, Customizer CSS, theme CSS files, the qubely-default-styles file), with a count for each. Converting needs Roobely Pro with an active license: without it, the "Run conversion now" button is disabled. Roobely itself never changes anything here; nothing is converted automatically.
Fixed: a Row set to Alignment "None" no longer shows full width or wide on the front end when its saved markup still has the alignfull/alignwide class (for example a Row nested inside a Full-width Row, saved before 1.0.8). No re-save needed. Only the Row's own outer wrapper is changed; Full and Wide Rows, shape dividers and inner markup are untouched.
New: "Hide this tab permanently" removes the tab (and Roobely Pro's conversion reminder). "Show Qubely Conversion tab" on the Advanced tab brings it back.
Changed: A newly inserted Inner Row now copies its parent Row's Container setting (Boxed or Full Width). You can still change it afterwards; existing rows are unchanged.
Changed: tests/ is no longer included in the plugin zip.

= 1.0.12 =

Fixed: Duplicating a block (or copying and pasting it) now gives the copy its own ID, so changing the copy's colors or settings no longer changes the original. Pages that already contain such copies are repaired the next time they are opened in the editor.
Fixed: Adding an Inner Row (a Row inside a Column or a Group) no longer switches its container to full width (roobely-container-fluid). New inner rows use the standard container (roobely-container) like any other Row, and the Container setting (Boxed or Full Width) is now available on inner rows. Existing rows keep the container they were saved with.

= 1.0.11 =

Fixed: Custom per-corner border radius (and custom padding, margin and border width) applied to the wrong corners or sides on the front end when some corners were left empty. Front-end CSS now matches the editor for both Roobely-saved and Qubely-converted blocks.

= 1.0.10 =

Improved: Smarter handling of legacy Qubely content in the editor, with a helpful notice and upgrade path to Roobely Pro.
Improved: Lighter front-end output and editor performance.

= 1.0.9 =

Fix: Qubely migration in the editor no longer rewrites links or filenames.

= 1.0.8 =

Bugfix: Row block: setting Alignment to None on a nested Row (a Row inside a Column of a Full-width or Wide Row) now sticks. Previously the editor copied the parent Row's alignment onto the nested Row every time the editor loaded, so the next save wrote `alignfull` again.
Improvement: Legacy Row alignment recovery (for rows saved with an align class but no `align` attribute) now only reads the Row's outer wrapper class, in both the editor and the server-side migration.
Bugfix: Row block: opening a saved page no longer gives every Row a new internal ID (`uniqueId`), so the editor no longer reports unsaved changes right after loading. A new ID is now only created when a Row has none, or when it is a duplicate (a duplicated, copied or pasted Row whose ID another block on the page already uses).

= 1.0.7 =

Bugfix: Restore editor-generated CSS as the authoritative frontend CSS source, preventing page saves from replacing responsive block styles with an incomplete server-side reconstruction.
Bugfix: Attach per-page block CSS to Roobely's registered stylesheet during `wp_enqueue_scripts`, ensuring it is printed in the document head with a reliable cascade order.
Bugfix: Generate declared block-style defaults for legacy content that omits default attributes, restoring frontend styling for recovered blocks.
Bugfix: Decode legacy Unicode-escaped Roobely block content before Gutenberg recovery so encoded rich text, including HTML line breaks and entities, can be recovered and saved in its valid form.
Improvement: Watch the editor for newly rendered recovery prompts instead of checking only once during editor load.

= 1.0.6 =

Bugfix: Fixed a typo in an internal function name (`roobely_resigter_rest_order_by_fields` → `roobely_register_rest_order_by_fields`) and its hook registration
Security/Compliance: Removed remaining `class_exists()` self-guards around the plugin's own classes (`ROOBELY_Options`, `ROOBELY_Initial_Setup`) — these guards are only appropriate for shared libraries, and the classes are already uniquely named
Bugfix: Moved a helper function (`roobely_excerpt_max_charlength`) that was being redeclared inside the Post Grid block's render callback (guarded by `function_exists()`) out to a proper top-level declaration, so it's defined once per request instead of relying on a redeclare guard - fixes a latent fatal-error risk when multiple Post Grid blocks appear on one page
Security/Compliance: Renamed two internal post meta keys that used a double-underscore (`__`) prefix, which is reserved for WordPress core, to single-underscore/no-underscore equivalents consistent with the rest of the plugin: `__roobely_available_blocks` → `_roobely_available_blocks`, and `__roobely_global_settings` → `roobely_global_settings` (this also fixes the "saved preset" lookup, which was silently reading the wrong meta key and always returning empty)
Security: `check_ajax_referer()` is now used for the Settings AJAX handler's nonce check, in place of a manual `wp_verify_nonce()` call, for consistency with WordPress's recommended AJAX security pattern
Security: Dynamic CSS generation in CssEngine.php now runs numeric values through an additional sanitization step before they're inserted into generated CSS rules, as defense-in-depth against a malformed/tampered stored attribute value breaking out of its declaration
Documentation: Updated WPML config to match the renamed post meta key

= 1.0.5 =

Security/Compliance: Renamed the AJAX action and handler used by the Settings page from `wp_ajax_update_roobely_options` / `ajax_update_roobely_options` to `wp_ajax_roobely_update_options` / `roobely_ajax_update_options`, so the action name no longer starts with the generic word "update" and is unique to the plugin
Security/Compliance: Renamed the localized block-editor script object from `wpApiSettings` to `roobelyApiSettings`, since the `wp` prefix is reserved for WordPress core
Cleanup: Removed `if (!function_exists())` guards around the plugin's own functions in roobely.php; all function names are already uniquely prefixed, and this pattern is only appropriate for shared libraries, not a plugin's own always-loaded functions
Bugfix: Animated Heading block now enqueues the minified `jquery.animatedheadline.min.js` asset instead of the unminified source file, consistent with how the rest of the plugin's scripts are loaded

= 1.0.4 =

Security: Google Maps API key is now entirely omitted from the data sent to the block editor for Editors/Authors (not just blanked) - only Administrators (`manage_options`) receive the key at all; other roles see the existing "please configure an API key" notice
Security: Removed the Mailchimp API key from the data sent to the block editor - it was never read by any editor script
Documentation: Added Contact Form to the Included Blocks list
Compatibility: `align-wide` theme support is now declared as a fallback on `after_setup_theme` instead of unconditionally at plugin load, so themes that opt out are respected
Bugfix: Minimum PHP/WordPress version checks in code now match the readme/plugin header (PHP 7.4, WordPress 6.1) instead of long-outdated values
Cleanup: Excluded `build-tools/` from the release package
Cleanup: Removed unused `sanitize_interaction_json()` method
Documentation: Noted that `assets/reactjs/src/` is the primary editable source, since `assets/js/roobely.js` is a generated build output

= 1.0.3 =

Cleanup: Removed the read-only fallback that checked for a legacy `roobely-json-{id}.json` file in the uploads directory; interaction data is now read exclusively from the `_roobely_interaction_json` post meta, which has been the sole write path since 1.0.2
Cleanup: Removed the unused `roobely_interactions` REST post meta registration, which was never read from or written to; `_roobely_interaction_json` is the single, consistent meta key for interaction data end-to-end

= 1.0.2 =

Security: Fixed .htaccess rule that was blocking the plugin's own generated stylesheets on Apache (previously denied .css as well as .json in the uploads/roobely directory)
Security: Hardened `roobely_global_settings` post meta with auth and sanitize callbacks
Bugfix: Block preview now generates CSS and interaction data live from the post's current content instead of relying on static preview files that were never populated
Bugfix: Interaction (scroll/mouse animation) data is now regenerated from saved block attributes on every post save, instead of only being read from a field nothing wrote to
Bugfix: The "File System" CSS location setting now actually writes/removes the per-post CSS file it relies on
Cleanup: Removed unused legacy roobely-preview.css/json file-writer and a stray undefined-variable reference in the Google Fonts loader
Documentation: Corrected readme Third-Party Libraries entry (custom video modal, not a Magnific Popup fork) and added the missing Vimeo external service disclosure
Documentation: Improved Source Code section in readme.txt with clear public repository link (Bitbucket)

= 1.0.1 =

Security: Strengthened REST API permission callbacks
Privacy: Google Fonts disabled by default
Security: Improved CSS and JSON sanitization
Security: Better escaping in Post Grid block
Documentation: Full external services and source code disclosure
Maintenance: Updated Font Awesome to 7.2.0
Compatibility: Tested up to WordPress 7.2

= 1.0.0 =

Initial release

== Upgrade Notice ==
= 1.0.1 =
