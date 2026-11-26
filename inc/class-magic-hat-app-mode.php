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

	const REST_NAMESPACE   = 'magic-hat/v1';
	const SAFE_REST_REGEX  = '/^[a-z0-9_-]+\/v\d+(?:\/[A-Za-z0-9_\-.\/]*)?(?:\?[^\s#]*)?$/';
	const SW_SLUG          = 'magic-hat-sw.js';
	const MANIFEST_SLUG    = 'magic-hat-manifest.json';

	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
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

		if ( $req_path === $home_path . self::SW_SLUG ) {
			self::serve_service_worker( $home_path );
			exit;
		}

		if ( $req_path === $home_path . self::MANIFEST_SLUG ) {
			self::serve_manifest( $home_path );
			exit;
		}
	}

	/**
	 * Output the built service worker bundle with Service-Worker-Allowed header.
	 *
	 * @param string $home_path Site home path ending in '/'.
	 */
	private static function serve_service_worker( $home_path ) {
		$sw_file = get_template_directory() . '/assets/app/' . self::SW_SLUG;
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
		$icon_url = self::get_omega_icon_url();
		$manifest = array(
			'name'             => (string) get_bloginfo( 'name' ),
			'short_name'       => (string) get_bloginfo( 'name' ),
			'start_url'        => $home_path,
			'scope'            => $home_path,
			'display'          => 'standalone',
			'background_color' => '#07080D',
			'theme_color'      => '#07080D',
			'icons'            => $icon_url ? array(
				array(
					'src'   => $icon_url,
					'sizes' => '300x300',
					'type'  => 'image/png',
				),
			) : array(),
		);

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

		$shell = get_template_directory() . '/app-shell.php';
		return file_exists( $shell ) ? $shell : $template;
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
				'id'     => (int) $current->ID,
				'name'   => (string) $current->display_name,
				'avatar' => (string) get_avatar_url( $current->ID ),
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

		$sw_file = get_template_directory() . '/assets/app/' . self::SW_SLUG;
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

		return array(
			'restRoot'    => esc_url_raw( rest_url() ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'siteName'    => (string) get_bloginfo( 'name' ),
			'homeUrl'     => $home_url,
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'user'        => $user,
			'route'       => $route,
			'menus'       => array(
				'realms' => self::read_menu_links( 'realms' ),
			),
			'swUrl'       => $sw_url,
			'swScope'     => $home_path,
			'manifestUrl' => home_url( '/' . self::MANIFEST_SLUG ),
		);
	}

	/**
	 * Read built Vite asset URLs and build hash from assets/app/.vite/manifest.json.
	 *
	 * @return array{js: string[], css: string[], hash: string}
	 */
	public static function read_vite_assets() {
		$manifest_path = get_template_directory() . '/assets/app/.vite/manifest.json';
		$base_uri      = trailingslashit( get_template_directory_uri() ) . 'assets/app/';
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

	/**
	 * Return the Omega icon URL from the built app assets or site icon.
	 *
	 * @return string
	 */
	private static function get_omega_icon_url() {
		$site_icon = get_site_icon_url( 512 );
		if ( $site_icon ) {
			return (string) $site_icon;
		}
		$theme_icon = get_template_directory() . '/icon.png';
		if ( file_exists( $theme_icon ) ) {
			return trailingslashit( get_template_directory_uri() ) . 'icon.png';
		}
		return '';
	}
}
