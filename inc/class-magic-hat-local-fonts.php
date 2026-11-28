<?php
/**
 * Magic Hat Self-Hosted Local Fonts Manager
 *
 * Serves bundled @fontsource woff2 fonts from local theme assets so no
 * visitor IP addresses are sent to external Google Fonts servers (GDPR).
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_Local_Fonts {

	const HANDLE = 'magic-hat-local-fonts';

	/**
	 * Register WordPress hooks to enqueue local font stylesheets.
	 */
	public static function init(): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_local_fonts' ), 5 );
		add_action( 'customize_controls_enqueue_scripts', array( __CLASS__, 'enqueue_local_fonts' ), 5 );
	}

	/**
	 * Bundled self-hosted font families available offline.
	 *
	 * @return string[]
	 */
	public static function get_bundled_families(): array {
		return array(
			'Inter',
			'Chakra Petch',
			'JetBrains Mono',
			'Space Grotesk',
		);
	}

	/**
	 * Return the local stylesheet URL for bundled woff2 fonts.
	 */
	public static function get_stylesheet_url(): string {
		$base = function_exists( 'get_template_directory_uri' ) ? get_template_directory_uri() : '';
		return rtrim( $base, '/' ) . '/assets/css/local-fonts.css';
	}

	/**
	 * Enqueue the self-hosted font stylesheet.
	 */
	public static function enqueue_local_fonts(): void {
		if ( ! function_exists( 'wp_enqueue_style' ) ) {
			return;
		}
		$ver = defined( 'MAGIC_HAT_VERSION' ) ? MAGIC_HAT_VERSION : '1.0.0';
		wp_enqueue_style( self::HANDLE, self::get_stylesheet_url(), array(), $ver );
	}
}
