<?php
/**
 * Magic Hat Google Analytics (GA4 / Google Tag) Emitter
 *
 * Reads the site's Google Tag ID from the WordPress Connectors API (`google_tag_id` /
 * `compass_google_tag_id`) and emits the gtag.js loader in `wp_head` right after
 * Consent Mode v2 defaults (priority 1). Respects opt-in consent and GPC automatically
 * via Consent Mode v2.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_Analytics {

	const CONNECTOR_ID = 'google_tag_id';
	const OPTION_NAME  = 'compass_google_tag_id';

	/**
	 * Register analytics hooks.
	 */
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'maybe_echo_gtag' ), 5 );
	}

	/**
	 * Resolve and validate the configured Google Tag ID (G-*, GT-*, AW-*).
	 */
	public static function get_tag_id(): string {
		$raw = '';
		if ( class_exists( 'Magic_Hat_Connectors' ) ) {
			$raw = Magic_Hat_Connectors::get_key( self::CONNECTOR_ID );
		}
		if ( '' === $raw && function_exists( 'get_option' ) ) {
			$raw = (string) get_option( self::OPTION_NAME, '' );
		}

		$trimmed = strtoupper( trim( $raw ) );
		$is_valid = (bool) preg_match( '/^(G|GT|AW)-[A-Z0-9]{4,20}$/', $trimmed );
		return $is_valid ? $trimmed : '';
	}

	/**
	 * Output the gtag.js loader and initial config in wp_head when a valid Tag ID is configured.
	 */
	public static function maybe_echo_gtag(): void {
		if ( is_admin() || is_customize_preview() ) {
			return;
		}
		if ( ! empty( $GLOBALS['xophz_gtag_emitted'] ) ) {
			return;
		}

		$tag_id = self::get_tag_id();
		if ( '' === $tag_id ) {
			return;
		}

		$GLOBALS['xophz_gtag_emitted'] = true;
		$src = 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $tag_id );

		echo '<script async src="' . esc_url( $src ) . "\" data-xophz-analytics=\"gtag-loader\"></script>\n";
		echo "<script data-xophz-analytics=\"gtag-config\">\n";
		echo "window.dataLayer = window.dataLayer || [];\n";
		echo "window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };\n";
		echo "window.gtag('js', new Date());\n";
		echo "window.gtag('config', " . wp_json_encode( $tag_id ) . ");\n";
		echo "</script>\n";
	}
}
