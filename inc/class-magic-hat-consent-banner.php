<?php
/**
 * Magic Hat Opt-In Privacy & Cookie Consent Banner (Consent Mode v2 + GPC)
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Magic_Hat_Consent_Banner {

	const COOKIE_NAME        = 'xophz_consent';
	const LEGACY_COOKIE_NAME = 'youmeos_consent';

	/**
	 * Register consent banner hooks.
	 */
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'maybe_echo_consent_mode_defaults' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner' ), 50 );
	}

	/**
	 * Determine whether a consent decision cookie is already stored.
	 */
	public static function has_decision_cookie(): bool {
		foreach ( array( self::COOKIE_NAME, self::LEGACY_COOKIE_NAME ) as $cookie_key ) {
			if ( empty( $_COOKIE[ $cookie_key ] ) ) {
				continue;
			}
			$raw     = (string) $_COOKIE[ $cookie_key ];
			$decoded = json_decode( rawurldecode( $raw ), true );
			if ( is_array( $decoded ) ) {
				return array_key_exists( 'decided', $decoded ) ? (bool) $decoded['decided'] : true;
			}
		}
		return false;
	}

	/**
	 * Emit Google Consent Mode v2 default-denied script once if Compass Core has not already emitted it.
	 */
	public static function maybe_echo_consent_mode_defaults(): void {
		if ( ! empty( $GLOBALS['xophz_consent_mode_emitted'] ) ) {
			return;
		}
		if ( class_exists( 'Xophz_Compass_Consent' ) ) {
			Xophz_Compass_Consent::echo_consent_mode_defaults();
			return;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}

		$GLOBALS['xophz_consent_mode_emitted'] = true;
		echo "<script data-xophz-consent=\"gcm-default\">\n";
		echo "window.dataLayer = window.dataLayer || [];\n";
		echo "window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };\n";
		echo "window.gtag('consent', 'default', {\n";
		echo "  ad_storage: 'denied',\n";
		echo "  ad_user_data: 'denied',\n";
		echo "  ad_personalization: 'denied',\n";
		echo "  analytics_storage: 'denied',\n";
		echo "  wait_for_update: 500\n";
		echo "});\n";
		echo "</script>\n";
	}

	/**
	 * Print the consent banner styles in the page and enqueue its controller script.
	 *
	 * The styles go inline because sites here cache theme files for years without a version in the
	 * address, so an updated stylesheet would not reach anyone.
	 */
	public static function enqueue_assets(): void {
		if ( is_admin() || is_customize_preview() ) {
			return;
		}

		$theme_dir = get_template_directory();
		$theme_uri = get_template_directory_uri();

		$css_path = $theme_dir . '/assets/css/consent-banner.css';
		$js_path  = $theme_dir . '/assets/js/consent-banner.js';

		wp_register_style( 'magic-hat-consent-banner', false );
		wp_enqueue_style( 'magic-hat-consent-banner' );
		wp_add_inline_style( 'magic-hat-consent-banner', is_readable( $css_path ) ? (string) file_get_contents( $css_path ) : '' );

		wp_enqueue_script(
			'magic-hat-consent-banner',
			$theme_uri . '/assets/js/consent-banner.js',
			array(),
			file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0',
			true
		);
	}

	/**
	 * Resolve a published policy page URL without emitting broken 404 links.
	 *
	 * @param string $slug             Page slug to look up when needed.
	 * @param bool   $check_wp_privacy Whether to check WordPress get_privacy_policy_url() first.
	 * @return string
	 */
	private static function resolve_policy_url( string $slug, bool $check_wp_privacy = false ): string {
		if ( $check_wp_privacy && function_exists( 'get_privacy_policy_url' ) ) {
			$wp_privacy_url = (string) get_privacy_policy_url();
			if ( '' !== $wp_privacy_url ) {
				return $wp_privacy_url;
			}
		}

		$page = get_page_by_path( $slug );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			return (string) get_permalink( $page );
		}

		return '';
	}

	/**
	 * Render accessible opt-in cookie consent dialog in footer.
	 */
	public static function render_banner(): void {
		if ( is_admin() || is_customize_preview() ) {
			return;
		}

		$decided_class = self::has_decision_cookie() ? ' is-hidden' : '';
		$privacy_url   = (string) apply_filters( 'magic_hat_privacy_policy_url', self::resolve_policy_url( 'privacy-policy', true ) );
		$cookie_url    = (string) apply_filters( 'magic_hat_cookie_policy_url', self::resolve_policy_url( 'cookie-policy', false ) );
		$has_privacy   = '' !== $privacy_url;
		$has_cookie    = '' !== $cookie_url;
		?>
		<aside
			id="mh-consent-banner"
			class="mh-consent-banner<?php echo esc_attr( $decided_class ); ?>"
			role="dialog"
			aria-modal="false"
			aria-labelledby="mh-consent-title"
		>
			<div class="mh-consent-card">
				<div class="mh-consent-header">
					<h2 id="mh-consent-title" class="mh-consent-title">Privacy &amp; Cookie Preferences</h2>
					<p class="mh-consent-copy">
						<span class="mh-consent-long">We use essential cookies to keep this site working. Optional analytics and marketing scripts stay off unless you choose to allow them.</span>
						<span class="mh-consent-short" hidden>We use only essential cookies unless you allow more.</span>
						<?php if ( $has_privacy && $has_cookie ) : ?>
							<span class="mh-consent-long">Read our</span> <a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Policy</a> and <a href="<?php echo esc_url( $cookie_url ); ?>">Cookie Policy</a>.
						<?php elseif ( $has_privacy ) : ?>
							<span class="mh-consent-long">Read our</span> <a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Policy</a>.
						<?php elseif ( $has_cookie ) : ?>
							<span class="mh-consent-long">Read our</span> <a href="<?php echo esc_url( $cookie_url ); ?>">Cookie Policy</a>.
						<?php endif; ?>
					</p>
					<p id="mh-consent-gpc" class="mh-consent-gpc is-hidden">
						Global Privacy Control (GPC) signal detected: optional analytics and marketing remain disabled.
					</p>
				</div>

				<div id="mh-consent-prefs" class="mh-consent-prefs is-hidden">
					<label class="mh-consent-option">
						<input type="checkbox" checked disabled />
						<span><strong>Essential</strong> (always active for security and session state)</span>
					</label>
					<label class="mh-consent-option">
						<input id="mh-consent-analytics" type="checkbox" />
						<span><strong>Analytics</strong> (site visits and performance measurement)</span>
					</label>
					<label class="mh-consent-option">
						<input id="mh-consent-marketing" type="checkbox" />
						<span><strong>Marketing</strong> (ad attribution and social pixels)</span>
					</label>
				</div>

				<div class="mh-consent-actions">
					<button type="button" id="mh-consent-essential" class="mh-consent-btn mh-consent-btn-neutral">Essential Only</button>
					<button type="button" id="mh-consent-customize" class="mh-consent-btn mh-consent-btn-ghost" aria-expanded="false" aria-controls="mh-consent-prefs">Customize</button>
					<button type="button" id="mh-consent-save" class="mh-consent-btn mh-consent-btn-neutral is-hidden">Save Preferences</button>
					<button type="button" id="mh-consent-accept" class="mh-consent-btn mh-consent-btn-neutral">Accept All</button>
				</div>
			</div>
		</aside>
		<?php
	}
}
