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
 * Return true when HoG App Mode is unlocked for the current site.
 *
 * Restricted to hallofthegods.com (and local development hosts) for now.
 *
 * @return bool
 */
function mh_is_app_mode_unlocked() {
	$host          = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$is_hog_domain = in_array( $host, array( 'hallofthegods.com', 'www.hallofthegods.com' ), true );
	$is_local_env  = function_exists( 'wp_get_environment_type' )
		&& in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	$is_local_host = in_array( $host, array( 'localhost', '127.0.0.1', 'mycompass' ), true );
	$is_unlocked   = $is_hog_domain || $is_local_env || $is_local_host;

	return (bool) apply_filters( 'mh_app_mode_unlocked', $is_unlocked, $host );
}

/**
 * Sanitize the site mode setting to either 'classic' or 'app'.
 *
 * @param mixed $value Raw Customizer value.
 * @return string
 */
function mh_sanitize_site_mode( $value ) {
	$can_enable_app = mh_is_app_mode_unlocked() && 'app' === $value;
	return $can_enable_app ? 'app' : 'classic';
}

/**
 * Return true when Magic Hat App mode is unlocked and enabled.
 *
 * @return bool
 */
function mh_is_app_mode() {
	return mh_is_app_mode_unlocked() && 'app' === get_theme_mod( 'mh_site_mode', 'classic' );
}

/**
 * Register the App Mode section under Brand Settings when unlocked.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
 */
function mh_register_app_mode_section( $wp_customize ) {
	if ( ! mh_is_app_mode_unlocked() ) {
		return;
	}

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
