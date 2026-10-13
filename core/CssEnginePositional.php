<?php
/**
 * Positional CSS shorthand side splitting (radius / padding / margin / border-width).
 *
 * @package Roobely
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trait Roobely_Css_Positional_Sides
 *
 * Bug (fixed here): editor "custom" controls store four positional values in one
 * space-joined string in CSS shorthand order (border-radius: TL TR BR BL;
 * padding/margin/border-width: T R B L). An unset side is an EMPTY string, e.g.
 * top-right + bottom-right only => " 20 20 ". The JS generator splits on a single
 * space (positions preserved, empty -> "0") and is correct. PHP used trim() +
 * preg_split('/\s+/') which DROPS empty leading/inner positions, so " 20 20 "
 * became TL=20 TR=20 (wrong corners shifted left) instead of TL=0 TR=20 BR=20 BL=0.
 * Same corruption for any leading or doubled inner spaces ("5  5", etc.).
 */
trait Roobely_Css_Positional_Sides {

	/**
	 * Split a 4-side CSS shorthand string like the editor/JS (String.split(" ")).
	 *
	 * @param mixed $shorthand Custom value string (or legacy / non-string input).
	 * @return string[] Exactly four sanitized numeric strings (empty -> '0').
	 */
	private function split_positional_sides( $shorthand ) {
		if ( ! is_string( $shorthand ) ) {
			if ( is_array( $shorthand ) || null === $shorthand ) {
				return array( '0', '0', '0', '0' );
			}
			// Non-string scalar (int/float/bool): value in position 0 only.
			return array(
				$this->sanitize_numeric_css_value( $shorthand ),
				'0',
				'0',
				'0',
			);
		}

		// Strip a trailing ";" from templates, then trailing \r\n\t only — do NOT
		// trim leading/inner spaces (those encode empty positional slots).
		$shorthand = rtrim( $shorthand, ";\r\n\t" );

		$has_space = ( false !== strpos( $shorthand, ' ' ) );
		$has_other_ws = ( false !== strpos( $shorthand, "\t" ) || false !== strpos( $shorthand, "\n" ) || false !== strpos( $shorthand, "\r" ) );

		// Back-compat: tabs/newlines but no ASCII space (legacy hand-typed).
		if ( ! $has_space && $has_other_ws ) {
			$parts = preg_split( '/\s+/', $shorthand );
			$non_empty = array();
			foreach ( $parts as $p ) {
				if ( $p !== '' ) {
					$non_empty[] = $p;
				}
			}
			return $this->positional_sides_pad_sanitize( $non_empty );
		}

		// Primary path: JS-compatible split on a single ASCII space.
		$parts = explode( ' ', $shorthand );

		// Back-compat: runs of multiple spaces produced >4 parts but exactly 4
		// non-empty tokens (e.g. legacy "10  5  10  5") — use those four values.
		if ( count( $parts ) > 4 ) {
			$non_empty = array();
			foreach ( $parts as $p ) {
				if ( $p !== '' ) {
					$non_empty[] = $p;
				}
			}
			if ( count( $non_empty ) === 4 ) {
				$parts = $non_empty;
			}
		}

		return $this->positional_sides_pad_sanitize( $parts );
	}

	/**
	 * Pad/truncate to 4 slots; empty -> '0'; else sanitize_numeric_css_value.
	 *
	 * @param array $parts Raw positional fragments.
	 * @return string[]
	 */
	private function positional_sides_pad_sanitize( array $parts ) {
		$out = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$val = isset( $parts[ $i ] ) ? $parts[ $i ] : '';
			if ( $val === '' ) {
				$out[] = '0';
			} else {
				$out[] = $this->sanitize_numeric_css_value( $val );
			}
		}
		return $out;
	}
}
