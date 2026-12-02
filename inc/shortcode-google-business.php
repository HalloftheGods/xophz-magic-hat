<?php
/**
 * Google Business Profile shortcode for Magic Hat theme.
 *
 * Usage:
 *   [magic_hat_gbp name="Westwood Discount" address="123 Main St, City, ST" place_id="ChIJ..." phone="(555) 123-4567" hours="Mon-Sat 9am-7pm"]
 *
 * Works with zero API keys using Google Maps embed + direct Google Business
 * Profile and Write-a-Review links.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the [magic_hat_gbp] shortcode.
 *
 * @param array<string,mixed> $atts Shortcode attributes.
 * @return string
 */
function xophz_magic_hat_gbp_shortcode( $atts ) {
	$a = shortcode_atts(
		array(
			'name'     => get_bloginfo( 'name' ),
			'query'    => '',
			'address'  => '',
			'place_id' => '',
			'phone'    => '',
			'hours'    => '',
			'height'   => '340',
			'show_map' => 'true',
		),
		$atts,
		'magic_hat_gbp'
	);

	$name     = trim( sanitize_text_field( (string) $a['name'] ) );
	$address  = trim( sanitize_text_field( (string) $a['address'] ) );
	$place_id = trim( sanitize_text_field( (string) $a['place_id'] ) );
	$phone    = trim( sanitize_text_field( (string) $a['phone'] ) );
	$hours    = trim( sanitize_text_field( (string) $a['hours'] ) );
	$query    = trim( sanitize_text_field( (string) $a['query'] ) );
	$height   = max( 200, min( 700, absint( $a['height'] ) ) );
	$show_map = 'false' !== strtolower( trim( (string) $a['show_map'] ) );

	if ( '' === $query ) {
		$query = trim( $name . ( '' !== $address ? ' ' . $address : '' ) );
	}

	$maps_url = '' !== $place_id
		? 'https://www.google.com/maps/place/?q=place_id:' . rawurlencode( $place_id )
		: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );

	$review_url = '' !== $place_id
		? 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $place_id )
		: $maps_url;

	$embed_url = 'https://www.google.com/maps?q=' . rawurlencode( $query ) . '&output=embed';
	$tel_href  = preg_replace( '/[^0-9+]/', '', $phone );

	// GEO: LocalBusiness JSON-LD for AI search engines and Knowledge Graph citation.
	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'LocalBusiness',
		'name'     => $name,
		'url'      => home_url( '/' ),
		'hasMap'   => $maps_url,
	);
	if ( '' !== $address ) {
		$schema['address'] = $address;
	}
	if ( '' !== $phone ) {
		$schema['telephone'] = $phone;
	}
	if ( '' !== $hours ) {
		$schema['openingHours'] = $hours;
	}

	ob_start();
	?>
	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?></script>
	<section class="mh-gbp-card" aria-label="<?php echo esc_attr( $name ); ?> Google Business Profile">
		<div class="mh-gbp-card__body">
			<div class="mh-gbp-card__info">
				<h3 class="mh-gbp-card__title"><?php echo esc_html( $name ); ?></h3>
				<?php if ( '' !== $address ) : ?>
					<p class="mh-gbp-card__meta"><?php echo esc_html( $address ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $hours ) : ?>
					<p class="mh-gbp-card__meta"><strong>Hours:</strong> <?php echo esc_html( $hours ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $phone && '' !== $tel_href ) : ?>
					<p class="mh-gbp-card__meta">
						<strong>Phone:</strong>
						<a href="tel:<?php echo esc_attr( $tel_href ); ?>"><?php echo esc_html( $phone ); ?></a>
					</p>
				<?php endif; ?>
			</div>
			<div class="mh-gbp-card__actions">
				<a class="mh-gbp-card__btn mh-gbp-card__btn--primary" href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener noreferrer">
					View on Google
				</a>
				<a class="mh-gbp-card__btn" href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener noreferrer">
					Write a Review
				</a>
			</div>
		</div>
		<?php if ( $show_map && '' !== $query ) : ?>
			<div class="mh-gbp-card__map">
				<iframe
					title="<?php echo esc_attr( $name . ' Map' ); ?>"
					src="<?php echo esc_url( $embed_url ); ?>"
					width="100%"
					height="<?php echo esc_attr( (string) $height ); ?>"
					loading="lazy"
					referrerpolicy="no-referrer-when-downgrade"
					allowfullscreen
				></iframe>
			</div>
		<?php endif; ?>
	</section>
	<style>
		.mh-gbp-card {
			border: 1px solid rgba(128, 128, 128, 0.25);
			border-radius: 14px;
			overflow: hidden;
			background: var(--mh-surface, rgba(255, 255, 255, 0.04));
			margin: 1.5rem 0;
		}
		.mh-gbp-card__body {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 1rem;
			padding: 1.25rem 1.5rem;
		}
		.mh-gbp-card__title {
			margin: 0 0 0.35rem;
			font-size: 1.25rem;
		}
		.mh-gbp-card__meta {
			margin: 0.2rem 0;
			font-size: 0.95rem;
			opacity: 0.9;
		}
		.mh-gbp-card__actions {
			display: flex;
			flex-wrap: wrap;
			gap: 0.65rem;
		}
		.mh-gbp-card__btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			padding: 0.6rem 1.1rem;
			border-radius: 8px;
			text-decoration: none;
			font-weight: 600;
			font-size: 0.9rem;
			border: 1px solid currentColor;
		}
		.mh-gbp-card__btn--primary {
			background: var(--mh-accent, #1a73e8);
			color: #ffffff;
			border-color: transparent;
		}
		.mh-gbp-card__map iframe {
			display: block;
			border: 0;
		}
	</style>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'magic_hat_gbp', 'xophz_magic_hat_gbp_shortcode' );
