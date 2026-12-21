<?php
/**
 * Magic Hat in-app signup
 *
 * POST /wp-json/magic-hat/v1/auth/register starts a WordPress network signup from the app. It runs
 * the same validation as wp-signup.php (including WP Defender's Turnstile check) and WordPress sends
 * its usual activation email.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_Signup {

	/**
	 * Register the signup route.
	 */
	public static function register_rest_routes() {
		$required_text = array(
			'required' => true,
			'type'     => 'string',
		);

		register_rest_route(
			Magic_Hat_App_Mode::REST_NAMESPACE,
			'/auth/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_request' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'username'     => $required_text,
					'email'        => $required_text,
					'captchaToken' => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
				),
			)
		);
	}

	/**
	 * Whether the network accepts new user accounts.
	 *
	 * @return bool
	 */
	private static function is_open() {
		if ( ! is_multisite() ) {
			return false;
		}
		$active = apply_filters( 'wpmu_active_signup', get_site_option( 'registration', 'none' ) );
		return in_array( $active, array( 'all', 'user' ), true );
	}

	/**
	 * Validate the request and start the signup.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public static function handle_request( WP_REST_Request $request ) {
		if ( is_user_logged_in() ) {
			return self::failure( 'magic_hat_signed_in', 'You are already signed in.', 400 );
		}
		if ( ! self::is_open() ) {
			return self::failure( 'magic_hat_signup_closed', 'New accounts are closed right now.', 403 );
		}

		$username = trim( (string) $request->get_param( 'username' ) );
		$email    = trim( (string) $request->get_param( 'email' ) );
		$result   = Magic_Hat_Turnstile::with_token(
			(string) $request->get_param( 'captchaToken' ),
			static function () use ( $username, $email ) {
				return wpmu_validate_user_signup( $username, $email );
			}
		);

		$errors = $result['errors'];
		if ( $errors->has_errors() ) {
			$message = implode( ' ', array_unique( $errors->get_error_messages() ) );
			return self::failure( (string) $errors->get_error_code(), $message, 400 );
		}

		/** This filter is documented in wp-signup.php */
		$meta = apply_filters( 'add_signup_meta', array() );
		wpmu_signup_user( $result['user_name'], $result['user_email'], $meta );

		return new WP_REST_Response(
			array(
				'username' => $result['user_name'],
				'email'    => $result['user_email'],
			),
			201
		);
	}

	/**
	 * Build an error response in the shape the app reads.
	 *
	 * @param string $code    Machine-readable code.
	 * @param string $message Message for the visitor.
	 * @param int    $status  HTTP status.
	 * @return WP_REST_Response
	 */
	private static function failure( $code, $message, $status ) {
		return new WP_REST_Response(
			array(
				'code'    => $code,
				'message' => wp_strip_all_tags( $message ),
			),
			$status
		);
	}
}
