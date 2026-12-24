<?php
/**
 * Magic Hat App Mode Engine
 *
 * Serves the SPA + PWA app shell (app-shell.php) when Site Mode is set to 'app',
 * provides GET /wp-json/magic-hat/v1/resolve for in-app route resolution, and
 * serves the scoped service worker and web app manifest from the site home path.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_App_Mode {

	const REST_NAMESPACE       = 'magic-hat/v1';
	const SAFE_REST_REGEX      = '/^[a-z0-9_-]+\/v\d+(?:\/[A-Za-z0-9_\-.\/]*)?(?:\?[^\s#]*)?$/';
	const SW_FILE              = 'magic-hat-sw.js';
	// Many hosts answer missing .js and .json URLs with their own 404 before WordPress runs, so the
	// public URLs avoid both extensions.
	const SW_SLUG              = 'magic-hat-sw';
	const MANIFEST_SLUG        = 'magic-hat.webmanifest';
	const LEGACY_MANIFEST_SLUG = 'magic-hat-manifest.json';
	const PANEL_LAYOUT_META    = 'mh_panel_layout_v2';
	const ALLOWED_DOCK_PANELS  = array( 'radio', 'navigation', 'discord', 'profile', 'shoutbox', 'events', 'vault', 'install' );
	const ALLOWED_HOME_PANELS  = array( 'feed', 'forums', 'forge', 'scoreboard', 'parties', 'links' );

	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_action( 'rest_api_init', array( 'Magic_Hat_Signup', 'register_rest_routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_pwa_endpoints' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'filter_template_include' ), 99 );
	}

	/**
	 * Register the route resolution REST endpoint.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/resolve',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'handle_resolve_request' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'path' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/auth/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_login_request' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'username' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'password' => array(
						'required' => true,
						'type'     => 'string',
					),
					'remember' => array(
						'required' => false,
						'type'     => 'boolean',
						'default'  => false,
					),
					'captchaToken' => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/auth/logout',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_logout_request' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/layout',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_get_layout_request' ),
					'permission_callback' => 'is_user_logged_in',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_save_layout_request' ),
					'permission_callback' => 'is_user_logged_in',
				),
			)
		);

	}

	/**
	 * Sanitize a panel layout payload against allowed dock and home panel IDs.
	 *
	 * @param mixed $raw Candidate layout array.
	 * @return array<string, mixed>|null
	 */
	public static function sanitize_panel_layout( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}

		$seen_dock = array();
		$left      = array();
		$right     = array();

		$raw_left = isset( $raw['left'] ) && is_array( $raw['left'] ) ? $raw['left'] : array();
		foreach ( $raw_left as $item ) {
			$id = sanitize_key( (string) $item );
			if ( in_array( $id, self::ALLOWED_DOCK_PANELS, true ) && ! isset( $seen_dock[ $id ] ) ) {
				$seen_dock[ $id ] = true;
				$left[]           = $id;
			}
		}

		$raw_right = isset( $raw['right'] ) && is_array( $raw['right'] ) ? $raw['right'] : array();
		foreach ( $raw_right as $item ) {
			$id = sanitize_key( (string) $item );
			if ( in_array( $id, self::ALLOWED_DOCK_PANELS, true ) && ! isset( $seen_dock[ $id ] ) ) {
				$seen_dock[ $id ] = true;
				$right[]          = $id;
			}
		}

		$seen_home = array();
		$home      = array();
		$raw_home  = isset( $raw['home'] ) && is_array( $raw['home'] ) ? $raw['home'] : array();
		foreach ( $raw_home as $item ) {
			$id = sanitize_key( (string) $item );
			if ( in_array( $id, self::ALLOWED_HOME_PANELS, true ) && ! isset( $seen_home[ $id ] ) ) {
				$seen_home[ $id ] = true;
				$home[]           = $id;
			}
		}

		return array(
			'left'           => $left,
			'right'          => $right,
			'home'           => $home,
			'onboardingDone' => ! empty( $raw['onboardingDone'] ),
			'deckOpen'       => isset( $raw['deckOpen'] ) ? (bool) $raw['deckOpen'] : true,
			'installOffered' => ! empty( $raw['installOffered'] ),
		);
	}

	/**
	 * Read the logged-in user's persisted panel layout, or null if none is stored.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function read_user_panel_layout() {
		if ( ! is_user_logged_in() ) {
			return null;
		}
		$stored = get_user_meta( get_current_user_id(), self::PANEL_LAYOUT_META, true );
		if ( ! is_array( $stored ) ) {
			return null;
		}
		return self::sanitize_panel_layout( $stored );
	}

	/**
	 * REST handler for GET /wp-json/magic-hat/v1/layout.
	 *
	 * @return WP_REST_Response
	 */
	public static function handle_get_layout_request() {
		return new WP_REST_Response(
			array(
				'layout' => self::read_user_panel_layout(),
			),
			200
		);
	}

	/**
	 * REST handler for POST /wp-json/magic-hat/v1/layout.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public static function handle_save_layout_request( WP_REST_Request $request ) {
		$params    = $request->get_json_params();
		$candidate = is_array( $params ) && isset( $params['layout'] ) ? $params['layout'] : $params;
		$sanitized = self::sanitize_panel_layout( $candidate );

		if ( null === $sanitized ) {
			return new WP_REST_Response(
				array(
					'code'    => 'magic_hat_invalid_layout',
					'message' => 'A valid panel layout object is required.',
				),
				400
			);
		}

		update_user_meta( get_current_user_id(), self::PANEL_LAYOUT_META, $sanitized );

		return new WP_REST_Response(
			array(
				'saved'  => true,
				'layout' => $sanitized,
			),
			200
		);
	}

	/**
	 * REST handler for POST /wp-json/magic-hat/v1/auth/login.
	 * Authenticates a user in-place and returns the user payload plus a fresh REST nonce.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public static function handle_login_request( WP_REST_Request $request ) {
		$username = trim( (string) $request->get_param( 'username' ) );
		$password = (string) $request->get_param( 'password' );
		$remember = (bool) $request->get_param( 'remember' );

		if ( '' === $username || '' === $password ) {
			return new WP_REST_Response(
				array(
					'code'    => 'magic_hat_missing_credentials',
					'message' => 'Username and password are required.',
				),
				400
			);
		}

		$user = Magic_Hat_Turnstile::sign_on( $username, $password, $remember, (string) $request->get_param( 'captchaToken' ) );

		if ( is_wp_error( $user ) ) {
			return new WP_REST_Response(
				array(
					'code'    => $user->get_error_code(),
					'message' => wp_strip_all_tags( $user->get_error_message() ),
				),
				401
			);
		}

		wp_set_current_user( $user->ID );

		return new WP_REST_Response(
			array(
				'user'  => array(
					'id'      => (int) $user->ID,
					'name'    => $user->display_name ? $user->display_name : $user->user_login,
					'avatar'  => (string) get_avatar_url( $user->ID, array( 'size' => 48 ) ),
					'isAdmin' => user_can( $user, 'manage_options' ),
				),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			),
			200
		);
	}

	/**
	 * REST handler for POST /wp-json/magic-hat/v1/auth/logout.
	 * Clears the active WordPress session cookie and returns a guest REST nonce.
	 *
	 * @return WP_REST_Response
	 */
	public static function handle_logout_request() {
		wp_logout();
		wp_set_current_user( 0 );

		return new WP_REST_Response(
			array(
				'ok'    => true,
				'nonce' => wp_create_nonce( 'wp_rest' ),
			),
			200
		);
	}

	/**
	 * Validate that a REST path is strictly relative and free of traversal segments.
	 *
	 * @param string $rest_path Candidate REST path.
	 * @return bool
	 */
	public static function is_safe_rest_path( $rest_path ) {
		if ( ! is_string( $rest_path ) || '' === $rest_path ) {
			return false;
		}
		$path_only = explode( '?', $rest_path, 2 )[0];
		if ( false !== strpos( $path_only, '..' ) ) {
			return false;
		}
		return 1 === preg_match( self::SAFE_REST_REGEX, $rest_path );
	}

	/**
	 * REST handler for GET /wp-json/magic-hat/v1/resolve?path=<path+query>.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public static function handle_resolve_request( WP_REST_Request $request ) {
		$path  = (string) $request->get_param( 'path' );
		$route = self::resolve_path( $path );

		if ( null === $route || ! self::is_safe_rest_path( $route['restPath'] ?? '' ) ) {
			return new WP_REST_Response(
				array(
					'code'    => 'magic_hat_not_app_route',
					'message' => 'Route is not handled by the Magic Hat app shell.',
				),
				404
			);
		}

		return new WP_REST_Response( $route, 200 );
	}

	/**
	 * Resolve a site-relative URL path + query into an app route descriptor.
	 * Returns null when the path belongs to a plugin, file, or unknown route.
	 *
	 * @param string $raw_path Path and optional query string.
	 * @return array<string, mixed>|null
	 */
	public static function resolve_path( $raw_path ) {
		$trimmed = ltrim( (string) $raw_path );
		if ( 0 === strpos( $trimmed, '//' ) ) {
			return null;
		}
		$parsed = wp_parse_url( $trimmed );
		if ( ! is_array( $parsed ) || ! empty( $parsed['scheme'] ) || ! empty( $parsed['host'] ) ) {
			return null;
		}

		$pathname = isset( $parsed['path'] ) ? (string) $parsed['path'] : '/';
		$query    = array();
		if ( ! empty( $parsed['query'] ) ) {
			parse_str( (string) $parsed['query'], $query );
		}

		$home_path = self::get_home_path();
		if ( '/' !== $home_path && 0 === strpos( $pathname, $home_path ) ) {
			$relative = substr( $pathname, strlen( $home_path ) );
		} else {
			$relative = ltrim( $pathname, '/' );
		}
		$relative = trim( $relative, '/' );

		if ( self::is_blocked_path( $relative ) ) {
			return null;
		}

		// Search route: /?s=term
		if ( '' === $relative && isset( $query['s'] ) && '' !== trim( (string) $query['s'] ) ) {
			$term = sanitize_text_field( (string) $query['s'] );
			return array(
				'type'     => 'search',
				'id'       => null,
				'slug'     => '',
				'title'    => sprintf( 'Search: %s', $term ),
				'restPath' => 'wp/v2/search?search=' . rawurlencode( $term ),
			);
		}

		// Home route
		if ( '' === $relative ) {
			return array(
				'type'     => 'home',
				'id'       => null,
				'slug'     => '',
				'title'    => (string) get_bloginfo( 'name' ),
				'restPath' => 'wp/v2/pages',
			);
		}

		// Client-side Hall SPA routes
		if ( self::is_hall_spa_route( $relative ) ) {
			return array(
				'type'     => 'home',
				'id'       => null,
				'slug'     => $relative,
				'title'    => (string) get_bloginfo( 'name' ),
				'restPath' => 'wp/v2/pages',
			);
		}

		// Forum board route: /board/<slug>
		if ( preg_match( '#^board/([^/]+)$#', $relative, $matches ) && taxonomy_exists( 'cafeteria_board' ) ) {
			$term = get_term_by( 'slug', sanitize_title( $matches[1] ), 'cafeteria_board' );
			if ( $term && ! is_wp_error( $term ) ) {
				return array(
					'type'     => 'board',
					'id'       => (int) $term->term_id,
					'slug'     => (string) $term->slug,
					'title'    => (string) $term->name,
					'restPath' => 'wp/v2/cafeteria_board/' . (int) $term->term_id,
				);
			}
		}

		// Forum topic route: /topic/<slug>
		if ( preg_match( '#^topic/([^/]+)$#', $relative, $matches ) && post_type_exists( 'cafeteria_topic' ) ) {
			$topic = get_page_by_path( sanitize_title( $matches[1] ), OBJECT, 'cafeteria_topic' );
			if ( $topic && 'publish' === $topic->post_status ) {
				return array(
					'type'     => 'topic',
					'id'       => (int) $topic->ID,
					'slug'     => (string) $topic->post_name,
					'title'    => wp_strip_all_tags( get_the_title( $topic ) ),
					'restPath' => 'wp/v2/cafeteria_topic/' . (int) $topic->ID . '?_embed=1',
				);
			}
		}

		// Standard published WordPress page, post, or topic permalink
		$post_id = url_to_postid( home_url( '/' . $relative . '/' ) );
		if ( $post_id > 0 && 'publish' === get_post_status( $post_id ) ) {
			$post = get_post( $post_id );
			if ( $post ) {
				return self::route_for_post( $post );
			}
		}

		return null;
	}

	/**
	 * Convert a published WP_Post into an app route descriptor.
	 *
	 * @param WP_Post $post WordPress post object.
	 * @return array<string, mixed>|null
	 */
	private static function route_for_post( WP_Post $post ) {
		$type_map = array(
			'page'            => array( 'type' => 'page', 'rest' => 'wp/v2/pages/' . (int) $post->ID ),
			'post'            => array( 'type' => 'post', 'rest' => 'wp/v2/posts/' . (int) $post->ID ),
			'cafeteria_topic' => array( 'type' => 'topic', 'rest' => 'wp/v2/cafeteria_topic/' . (int) $post->ID . '?_embed=1' ),
		);

		if ( ! isset( $type_map[ $post->post_type ] ) ) {
			return null;
		}

		$mapped = $type_map[ $post->post_type ];
		return array(
			'type'     => $mapped['type'],
			'id'       => (int) $post->ID,
			'slug'     => (string) $post->post_name,
			'title'    => wp_strip_all_tags( get_the_title( $post ) ),
			'restPath' => $mapped['rest'],
		);
	}

	/**
	 * Match client-side Hall SPA routes, listed in apps/hall-of-the-gods/src/composables/useHallRouter.ts.
	 *
	 * @param string $relative Site-relative path without leading/trailing slash.
	 * @return bool
	 */
	public static function is_hall_spa_route( $relative ) {
		$normalized = strtolower( trim( (string) $relative, '/' ) );
		if ( '' === $normalized ) {
			return false;
		}
		$static = array(
			'forums',
			'parties',
			'parties/forge',
			'pacts',
			'sprints',
			'forge',
			'realms',
			'works',
			'links',
			'products',
			'products/youmeos',
			'products/compass',
			'services',
			'services/w4',
			'services/blackbox',
			'games',
			'about',
			'members',
			'gods',
			'scoreboard',
			'profile',
		);
		if ( in_array( $normalized, $static, true ) ) {
			return true;
		}
		$patterns = array(
			'#^forums/board/[1-9]\d*$#',
			'#^forums/topic/[1-9]\d*$#',
			'#^parties/[1-9]\d*$#',
			'#^members/[1-9]\d*$#',
			'#^(?:pacts|sprints)/[a-z0-9-]+$#',
		);
		foreach ( $patterns as $pattern ) {
			if ( 1 === preg_match( $pattern, $normalized ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Reject server-owned prefixes and static file paths.
	 *
	 * @param string $relative Site-relative path without leading/trailing slash.
	 * @return bool
	 */
	private static function is_blocked_path( $relative ) {
		if ( '' === $relative ) {
			return false;
		}
		$segments = explode( '/', $relative );
		$first    = strtolower( $segments[0] );
		$blocked  = array( 'wp-admin', 'wp-login.php', 'wp-json', 'wp-content', 'wp-includes', 'feed', 'xmlrpc.php' );
		if ( in_array( $first, $blocked, true ) ) {
			return true;
		}
		$last = end( $segments );
		return false !== strpos( (string) $last, '.' );
	}

	/**
	 * Serve the service worker and web app manifest from the site's home path.
	 */
	public static function maybe_serve_pwa_endpoints() {
		if ( ! function_exists( 'mh_is_app_mode' ) || ! mh_is_app_mode() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$req_path    = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$home_path   = self::get_home_path();

		if ( in_array( $req_path, array( $home_path . self::SW_SLUG, $home_path . self::SW_FILE ), true ) ) {
			self::serve_service_worker( $home_path );
			exit;
		}

		if ( in_array( $req_path, array( $home_path . self::MANIFEST_SLUG, $home_path . self::LEGACY_MANIFEST_SLUG ), true ) ) {
			self::serve_manifest( $home_path );
			exit;
		}

		$relative = ( '/' !== $home_path && 0 === strpos( $req_path, $home_path ) )
			? substr( $req_path, strlen( $home_path ) )
			: ltrim( $req_path, '/' );
		$relative = trim( $relative, '/' );

		if ( is_404() && self::is_hall_spa_route( $relative ) ) {
			global $wp_query;
			if ( $wp_query instanceof WP_Query ) {
				$wp_query->is_404 = false;
			}
			status_header( 200 );
		}
	}

	/**
	 * Resolve the active App Mode Vite bundle directory and URI.
	 * Child themes can override via the `magic_hat_app_bundle` filter.
	 *
	 * @return array{dir: string, uri: string}
	 */
	public static function get_app_bundle() {
		$default = array(
			'dir' => get_template_directory() . '/assets/app',
			'uri' => trailingslashit( get_template_directory_uri() ) . 'assets/app/',
		);
		$bundle  = apply_filters( 'magic_hat_app_bundle', $default );
		if ( ! is_array( $bundle ) || empty( $bundle['dir'] ) || empty( $bundle['uri'] ) ) {
			return $default;
		}
		return array(
			'dir' => untrailingslashit( (string) $bundle['dir'] ),
			'uri' => trailingslashit( (string) $bundle['uri'] ),
		);
	}

	/**
	 * Resolve the PWA icon set and Apple touch icon URL.
	 * Child themes can override via the `magic_hat_app_icons` filter.
	 *
	 * @return array{apple_touch: string, icons: array<int, array<string, string>>}
	 */
	public static function get_pwa_icons() {
		$icon_base = trailingslashit( get_template_directory_uri() ) . 'assets/icons/';
		$default   = array(
			'apple_touch' => $icon_base . 'hall-apple-180.png',
			'icons'       => array(
				array(
					'src'     => $icon_base . 'hall-192.png',
					'sizes'   => '192x192',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => $icon_base . 'hall-512.png',
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => $icon_base . 'hall-maskable-512.png',
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'maskable',
				),
			),
		);
		$filtered  = apply_filters( 'magic_hat_app_icons', $default );
		if ( ! is_array( $filtered ) || empty( $filtered['icons'] ) || ! is_array( $filtered['icons'] ) ) {
			return $default;
		}
		return array(
			'apple_touch' => ! empty( $filtered['apple_touch'] ) ? (string) $filtered['apple_touch'] : $default['apple_touch'],
			'icons'       => $filtered['icons'],
		);
	}

	/**
	 * Output the built service worker bundle with Service-Worker-Allowed header.
	 *
	 * @param string $home_path Site home path ending in '/'.
	 */
	private static function serve_service_worker( $home_path ) {
		$bundle  = self::get_app_bundle();
		$sw_file = $bundle['dir'] . '/' . self::SW_FILE;
		if ( ! file_exists( $sw_file ) ) {
			status_header( 404 );
			return;
		}

		status_header( 200 );
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . $home_path );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		readfile( $sw_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	}

	/**
	 * Output the dynamic PWA manifest scoped to the site's home path.
	 *
	 * @param string $home_path Site home path ending in '/'.
	 */
	private static function serve_manifest( $home_path ) {
		$pwa_icons = self::get_pwa_icons();
		$manifest  = array(
			'id'               => $home_path,
			'name'             => (string) get_bloginfo( 'name' ),
			'short_name'       => (string) get_bloginfo( 'name' ),
			'start_url'        => $home_path,
			'scope'            => $home_path,
			'display'          => 'standalone',
			'background_color' => '#07080D',
			'theme_color'      => '#07080D',
			'icons'            => $pwa_icons['icons'],
		);
		$manifest  = apply_filters( 'magic_hat_app_webmanifest', $manifest, $home_path );

		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( $manifest );
	}

	/**
	 * Switch template_include to app-shell.php when App mode is enabled.
	 * Plugin takeovers exit on template_redirect before this filter runs.
	 *
	 * @param string $template Resolved WordPress template path.
	 * @return string
	 */
	public static function filter_template_include( $template ) {
		if ( ! function_exists( 'mh_is_app_mode' ) || ! mh_is_app_mode() ) {
			return $template;
		}
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() ) {
			return $template;
		}

		$located = locate_template( 'app-shell.php' );
		$shell   = ! empty( $located ) ? $located : get_template_directory() . '/app-shell.php';
		$shell   = (string) apply_filters( 'magic_hat_app_shell_template', $shell );
		if ( ! file_exists( $shell ) ) {
			return $template;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) {
			nocache_headers();
		}
		return $shell;
	}

	/**
	 * Build the window.__MAGIC_HAT__ boot payload for app-shell.php.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_boot_data() {
		$home_url  = trailingslashit( home_url( '/' ) );
		$home_path = self::get_home_path();
		$assets    = self::read_vite_assets();
		$user      = null;

		if ( is_user_logged_in() ) {
			$current = wp_get_current_user();
			$user    = array(
				'id'      => (int) $current->ID,
				'name'    => (string) $current->display_name,
				'avatar'  => (string) get_avatar_url( $current->ID ),
				'isAdmin' => user_can( $current, 'manage_options' ),
			);
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$route       = self::resolve_path( $request_uri );
		if ( null !== $route ) {
			$parsed_req    = wp_parse_url( $request_uri );
			$safe_path     = isset( $parsed_req['path'] ) ? (string) $parsed_req['path'] : '/';
			$safe_query    = ! empty( $parsed_req['query'] ) ? '?' . (string) $parsed_req['query'] : '';
			$route['path'] = $safe_path . $safe_query;
		}

		$bundle  = self::get_app_bundle();
		$sw_file = $bundle['dir'] . '/' . self::SW_FILE;
		$sw_url  = '';
		if ( file_exists( $sw_file ) ) {
			$sw_url = add_query_arg(
				array(
					'shell' => $home_url,
					'home'  => $home_path,
					'v'     => $assets['hash'],
				),
				home_url( '/' . self::SW_SLUG )
			);
		}

		$boot = array(
			'restRoot'           => esc_url_raw( rest_url() ),
			'nonce'              => wp_create_nonce( 'wp_rest' ),
			'siteName'           => (string) get_bloginfo( 'name' ),
			'homeUrl'            => $home_url,
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'user'               => $user,
			'route'              => $route,
			'menus'              => array(
				'primary' => self::read_menu_links( 'primary' ),
				'realms'  => self::read_menu_links( 'realms' ),
			),
			'stats'              => self::get_hall_presence_stats(),
			'panelLayout'        => self::read_user_panel_layout(),
			'swUrl'              => $sw_url,
			'swScope'            => $home_path,
			'manifestUrl'        => home_url( '/' . self::MANIFEST_SLUG ),
			'turnstileSiteKey'   => Magic_Hat_Turnstile::site_key( 'login' ),
			'turnstileSignupKey' => Magic_Hat_Turnstile::site_key( 'register' ),
		);

		return apply_filters( 'magic_hat_app_boot_data', $boot );
	}

	/**
	 * Compute live member total and active visitors seen in the last 5 minutes.
	 *
	 * @return array{totalMembers: int, onlineUsers: int}
	 */
	public static function get_hall_presence_stats() {
		$total_members = 0;
		if ( is_multisite() && function_exists( 'get_user_count' ) ) {
			$total_members = (int) get_user_count();
		} elseif ( function_exists( 'count_users' ) ) {
			$counts        = count_users();
			$total_members = isset( $counts['total_users'] ) ? (int) $counts['total_users'] : 0;
		}

		$now     = time();
		$window  = 300;
		$key     = 'mh_online_presence_v1';
		$present = get_transient( $key );
		if ( ! is_array( $present ) ) {
			$present = array();
		}

		foreach ( $present as $visitor_id => $last_seen ) {
			if ( ! is_int( $last_seen ) || ( $now - $last_seen ) > $window ) {
				unset( $present[ $visitor_id ] );
			}
		}

		if ( is_user_logged_in() ) {
			$visitor_key = 'u:' . (int) get_current_user_id();
		} else {
			$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
			$user_agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
			$visitor_key = 'g:' . substr( md5( $remote_addr . '|' . $user_agent ), 0, 12 );
		}

		$present[ $visitor_key ] = $now;
		set_transient( $key, $present, $window * 2 );

		return array(
			'totalMembers' => $total_members,
			'onlineUsers'  => count( $present ),
		);
	}

	/**
	 * Read built Vite asset URLs and build hash from assets/app/.vite/manifest.json.
	 *
	 * @return array{js: string[], css: string[], hash: string}
	 */
	public static function read_vite_assets() {
		$bundle        = self::get_app_bundle();
		$manifest_path = $bundle['dir'] . '/.vite/manifest.json';
		$base_uri      = $bundle['uri'];
		$empty         = array( 'js' => array(), 'css' => array(), 'hash' => '1' );

		if ( ! file_exists( $manifest_path ) ) {
			return $empty;
		}

		$raw  = file_get_contents( $manifest_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $data ) ) {
			return $empty;
		}

		$entry = null;
		foreach ( $data as $item ) {
			if ( is_array( $item ) && ! empty( $item['isEntry'] ) ) {
				$entry = $item;
				break;
			}
		}

		if ( ! is_array( $entry ) || empty( $entry['file'] ) ) {
			return $empty;
		}

		$js  = array( $base_uri . ltrim( (string) $entry['file'], '/' ) );
		$css = array();
		if ( ! empty( $entry['css'] ) && is_array( $entry['css'] ) ) {
			foreach ( $entry['css'] as $css_file ) {
				$css[] = $base_uri . ltrim( (string) $css_file, '/' );
			}
		}

		return array(
			'js'   => $js,
			'css'  => $css,
			'hash' => substr( md5( (string) $raw ), 0, 10 ),
		);
	}

	/**
	 * Read nav menu links for a registered theme location.
	 *
	 * @param string $location Theme menu location slug.
	 * @return array<int, array{title: string, url: string}>
	 */
	public static function read_menu_links( $location ) {
		$locations = get_nav_menu_locations();
		if ( empty( $locations[ $location ] ) ) {
			return array();
		}

		$items = wp_get_nav_menu_items( (int) $locations[ $location ] );
		if ( ! is_array( $items ) ) {
			return array();
		}

		$links = array();
		foreach ( $items as $item ) {
			if ( empty( $item->title ) || empty( $item->url ) ) {
				continue;
			}
			$links[] = array(
				'title' => (string) $item->title,
				'url'   => esc_url_raw( (string) $item->url ),
			);
		}
		return $links;
	}

	/**
	 * Return the site's home URL path with trailing slash (e.g. '/' or '/subsite/').
	 *
	 * @return string
	 */
	public static function get_home_path() {
		$path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		return trailingslashit( '' === $path ? '/' : $path );
	}
}
