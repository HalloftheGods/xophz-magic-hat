<?php
/**
 * Magic Hat Turnstile bridge
 *
 * WP Defender guards every wp_signon() with Cloudflare Turnstile and reads the token from
 * $_POST. App mode signs in over JSON, so this class tells the app which site key to use and
 * hands the submitted token to Defender. Defender still does the verification.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_Turnstile {

	const SETTINGS_OPTION = 'wd_recaptcha_settings';
	const RESPONSE_FIELD  = 'wpdef-turnstile-response';

	/**
	 * Public site key when Defender guards the given form with Turnstile, otherwise an empty string.
	 *
	 * @param string $location Defender form location: 'login' or 'register'.
	 * @return string
	 */
	public static function site_key( $location ) {
		if ( ! class_exists( '\WP_Defender\Component\Captcha' ) ) {
			return '';
		}

		$settings = get_site_option( self::SETTINGS_OPTION );
		if ( is_string( $settings ) ) {
			$settings = json_decode( $settings, true );
		}
		if ( ! is_array( $settings ) || empty( $settings['enabled'] ) ) {
			return '';
		}

		$is_turnstile = isset( $settings['provider'] ) && 'turnstile' === $settings['provider'];
		$locations    = isset( $settings['locations'] ) ? (array) $settings['locations'] : array();
		if ( ! $is_turnstile || ! in_array( $location, $locations, true ) ) {
			return '';
		}

		$keys = isset( $settings['data_turnstile'] ) ? (array) $settings['data_turnstile'] : array();
		return ! empty( $keys['key'] ) && ! empty( $keys['secret'] ) ? (string) $keys['key'] : '';
	}

	/**
	 * Sign in with the visitor's Turnstile token in place for Defender.
	 *
	 * Application passwords are switched off for the call: they are not for browser sessions, and
	 * on REST requests their check replaces the real error (such as a failed captcha) with
	 * "invalid application password". The password is slashed because core stores hashes of the
	 * slashed value that wp-login.php receives.
	 *
	 * @param string $username User login or email.
	 * @param string $password Raw password.
	 * @param bool   $remember Whether to keep the session.
	 * @param string $token    Turnstile token from the app.
	 * @return WP_User|WP_Error
	 */
	public static function sign_on( $username, $password, $remember, $token ) {
		add_filter( 'application_password_is_api_request', '__return_false', 99 );

		$user = self::with_token(
			$token,
			static function () use ( $username, $password, $remember ) {
				return wp_signon(
					array(
						'user_login'    => $username,
						'user_password' => wp_slash( $password ),
						'remember'      => $remember,
					),
					is_ssl()
				);
			}
		);

		remove_filter( 'application_password_is_api_request', '__return_false', 99 );

		return $user;
	}

	/**
	 * Run a callback with the visitor's token where Defender looks for it.
	 *
	 * @param string   $token    Turnstile token from the app.
	 * @param callable $callback Work that Defender guards.
	 * @return mixed The callback's result.
	 */
	public static function with_token( $token, callable $callback ) {
		$_POST[ self::RESPONSE_FIELD ] = wp_slash( $token );
		try {
			return $callback();
		} finally {
			unset( $_POST[ self::RESPONSE_FIELD ] );
		}
	}
}
