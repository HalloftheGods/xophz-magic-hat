<?php
/**
 * Magic Hat Customizer Section: Site Mode (Classic | App)
 *
 * Defaults to Classic so existing sites are unchanged. Enabling App mode
 * serves the Vue + PWA Hall shell via app-shell.php with SSR first paint.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize the site mode setting to either 'classic' or 'app'.
 *
 * @param mixed $value Raw Customizer value.
 * @return string
 */
function mh_sanitize_site_mode( $value ) {
	return 'app' === $value ? 'app' : 'classic';
}

/**
 * Return true when Magic Hat App mode is enabled.
 *
 * @return bool
 */
function mh_is_app_mode() {
	return 'app' === get_theme_mod( 'mh_site_mode', 'classic' );
}

/**
 * Register the App Mode section under Brand Settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
 */
function mh_register_app_mode_section( $wp_customize ) {
	$wp_customize->add_section(
		'magic_hat_app_mode',
		array(
			'title'       => __( '⚡ App Mode', 'xophz-magic-hat' ),
			'description' => __( 'Switch between the classic WordPress theme and the single-page Hall App shell (SPA + PWA). Plugin routes such as /os remain untouched.', 'xophz-magic-hat' ),
			'panel'       => 'magic_hat_brand_settings',
			'priority'    => 15,
		)
	);

	$wp_customize->add_setting(
		'mh_site_mode',
		array(
			'default'           => 'classic',
			'transport'         => 'refresh',
			'sanitize_callback' => 'mh_sanitize_site_mode',
		)
	);

	$wp_customize->add_control(
		'mh_site_mode',
		array(
			'label'       => __( 'Site Mode', 'xophz-magic-hat' ),
			'description' => __( 'Classic renders normal WordPress templates. App serves the installable Hall shell with SSR first paint.', 'xophz-magic-hat' ),
			'section'     => 'magic_hat_app_mode',
			'type'        => 'radio',
			'choices'     => array(
				'classic' => __( 'Classic (Standard WordPress theme)', 'xophz-magic-hat' ),
				'app'     => __( 'App (Single-page PWA shell)', 'xophz-magic-hat' ),
			),
		)
	);
}
