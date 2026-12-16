<?php
/**
 * Social Network Registry & Brand SVG Icons for Xophz Magic Hat.
 *
 * Single source of truth consumed by footer markup, utility bars,
 * and Customizer social settings / selective refresh partials.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return ordered social network definitions with clean 24x24 inline SVG icons.
 *
 * @return array<string, array{label:string, svg:string}>
 */
function mh_get_social_networks(): array {
	return array(
		'facebook'    => array(
			'label' => 'Facebook',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>',
		),
		'instagram'   => array(
			'label' => 'Instagram',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>',
		),
		'twitter'     => array(
			'label' => 'X (Twitter)',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
		),
		'tiktok'      => array(
			'label' => 'TikTok',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/></svg>',
		),
		'youtube'     => array(
			'label' => 'YouTube',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="currentColor" stroke="none"/></svg>',
		),
		'linkedin'    => array(
			'label' => 'LinkedIn',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>',
		),
		'nextdoor'    => array(
			'label' => 'Nextdoor',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" fill-rule="evenodd" aria-hidden="true" focusable="false"><path d="M12 2.75 2.5 10.5a1 1 0 0 0 .64 1.77H5V20a1.25 1.25 0 0 0 1.25 1.25h11.5A1.25 1.25 0 0 0 19 20v-7.73h1.86a1 1 0 0 0 .64-1.77L12 2.75Zm-2.1 15.5V13.8a2.1 2.1 0 1 1 4.2 0v4.45H9.9Z"/></svg>',
		),
		'yelp'        => array(
			'label' => 'Yelp',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="M9.5 2.4c0-.5.4-.9.9-.9h2.2c.5 0 .9.4.9.9l-.7 8.1c0 .5-.4.8-.9.8h-.8c-.5 0-.9-.3-.9-.8L9.5 2.4zm4.8 9.7c-.4-.2-.5-.8-.2-1.2l4.2-4.6c.4-.4 1-.4 1.4 0l1.1 1.2c.4.4.3 1-.1 1.4l-5.1 3.4c-.4.3-1 .2-1.3-.2zm.1 2.2c.2-.5.8-.7 1.3-.5l5.8 2c.5.2.8.7.6 1.2l-.5 1.5c-.2.5-.7.8-1.3.6l-5.4-3.4c-.4-.3-.7-.9-.5-1.4zm-4.2 1.3c.5.1.8.6.7 1.1l-1.5 5.4c-.1.5-.7.8-1.2.7l-1.6-.4c-.5-.1-.8-.7-.7-1.2l3.1-5c.2-.5.7-.7 1.2-.6zm-1.3-2.6c.2.5-.1 1-.6 1.2l-5.6 2c-.5.2-1.1-.1-1.3-.6l-.5-1.4c-.2-.5.1-1.1.6-1.3l6.1-.4c.5 0 1 .1 1.3.5z"/></svg>',
		),
		'google_maps' => array(
			'label' => 'Google Maps',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3" fill="currentColor" stroke="none"/></svg>',
		),
		'github'      => array(
			'label' => 'GitHub',
			'svg'   => '<svg class="mh-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"/></svg>',
		),
	);
}

/**
 * Return theme_mod setting keys for all registered social networks.
 *
 * @return string[]
 */
function mh_get_social_theme_mod_keys(): array {
	return array_map(
		static function ( string $key ): string {
			return 'mh_social_' . $key;
		},
		array_keys( mh_get_social_networks() )
	);
}
