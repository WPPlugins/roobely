<?php
/**
 * Ensures the media modal stylesheet reaches the document that hosts it.
 *
 * @package Roobely
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'roobely_media_styles_guard_style_urls' ) ) {
	/**
	 * Absolute URLs for the media-modal styles, in dependency-safe load order.
	 *
	 * Registered core src already respects SCRIPT_DEBUG (.min or not).
	 *
	 * @return array
	 */
	function roobely_media_styles_guard_style_urls() {
		$styles  = wp_styles();
		$handles = array( 'dashicons', 'buttons', 'wp-mediaelement', 'media-views' );
		$urls    = array();

		foreach ( $handles as $handle ) {
			if ( ! isset( $styles->registered[ $handle ] ) ) {
				continue;
			}

			$src = $styles->registered[ $handle ]->src;
			if ( ! is_string( $src ) || '' === $src ) {
				continue;
			}

			$absolute = ( 0 === strpos( $src, '//' ) ) || preg_match( '#^https?://#i', $src );
			if ( ! $absolute ) {
				$base = isset( $styles->base_url ) ? (string) $styles->base_url : '';
				if ( 0 === strpos( $src, '/' ) ) {
					$src = $base . $src;
				} else {
					$src = trailingslashit( $base ) . $src;
				}
			}

			$ver = $styles->registered[ $handle ]->ver;
			if ( ! is_string( $ver ) && ! is_numeric( $ver ) ) {
				$ver = get_bloginfo( 'version' );
			}

			$urls[ $handle ] = esc_url_raw( add_query_arg( 'ver', $ver, $src ) );
		}

		return $urls;
	}
}

if ( ! function_exists( 'roobely_media_styles_guard_enqueue' ) ) {
	/**
	 * Register and enqueue the guard. No media-views or wp-* script dependency.
	 *
	 * Loaded in the parent editor document only (enqueue_block_editor_assets);
	 * a wp.media frame created inside the editor iframe cannot render anyway
	 * (its templates are printed in the parent), so the iframe is left alone.
	 */
	function roobely_media_styles_guard_enqueue() {
		$handle = 'roobely-media-styles-guard';

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			// The release build ships only the minified file (gulp does not rewrite this file).
			$file = file_exists( ROOBELY_DIR_PATH . 'assets/js/media-styles-guard.min.js' ) ? 'media-styles-guard.min.js' : 'media-styles-guard.js';
			wp_register_script(
				$handle,
				ROOBELY_DIR_URL . 'assets/js/' . $file,
				array(),
				ROOBELY_VERSION,
				true
			);
		}

		wp_enqueue_script( $handle );

		$before = wp_scripts()->get_data( $handle, 'before' );
		if ( empty( $before ) ) {
			$config = array(
				'styles' => roobely_media_styles_guard_style_urls(),
			);
			$json   = wp_json_encode( $config );
			if ( ! is_string( $json ) ) {
				$json = '{}';
			}
			wp_add_inline_script(
				$handle,
				'window.roobelyMediaStylesGuard = ' . $json . ';',
				'before'
			);
		}
	}
}

if ( ! function_exists( 'roobely_media_styles_guard_editor' ) ) {
	/**
	 * Parent editor document: guard script, and media-views even if wp_enqueue_media() no-op'd.
	 */
	function roobely_media_styles_guard_editor() {
		roobely_media_styles_guard_enqueue();
		wp_enqueue_style( 'media-views' );
	}
}

if ( ! has_action( 'enqueue_block_editor_assets', 'roobely_media_styles_guard_editor' ) ) {
	add_action( 'enqueue_block_editor_assets', 'roobely_media_styles_guard_editor' );
}
