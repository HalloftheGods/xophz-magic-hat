<?php
/**
 * Magic Hat App Mode Shell Template
 *
 * Serves real SSR HTML for first paint and search engines, injects boot data
 * on window.__MAGIC_HAT__, and loads the built @compass/magic-hat-app bundle.
 * Always returns HTTP 200 without redirecting logged-out visitors.
 *
 * @package Xophz_Magic_Hat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mh_boot   = Magic_Hat_App_Mode::build_boot_data();
$mh_assets = Magic_Hat_App_Mode::read_vite_assets();
$mh_realms = isset( $mh_boot['menus']['realms'] ) && is_array( $mh_boot['menus']['realms'] ) ? $mh_boot['menus']['realms'] : array();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#07080D">
	<link rel="manifest" href="<?php echo esc_url( $mh_boot['manifestUrl'] ); ?>">
	<link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
	<?php wp_head(); ?>
	<?php foreach ( $mh_assets['css'] as $mh_css_url ) : ?>
		<link rel="stylesheet" href="<?php echo esc_url( $mh_css_url ); ?>">
	<?php endforeach; ?>
</head>
<body <?php body_class( 'mh-app-mode' ); ?>>
<?php wp_body_open(); ?>

<div id="magic-hat-app">
	<header class="mh-ssr-header">
		<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
		<?php if ( ! empty( $mh_realms ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Realms', 'xophz-magic-hat' ); ?>">
				<ul>
					<?php foreach ( $mh_realms as $mh_realm ) : ?>
						<li><a href="<?php echo esc_url( $mh_realm['url'] ); ?>"><?php echo esc_html( $mh_realm['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</header>
	<main class="mh-ssr-main">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				?>
				<article>
					<h2><?php the_title(); ?></h2>
					<div><?php the_content(); ?></div>
				</article>
				<?php
			endwhile;
		endif;
		?>
	</main>
</div>

<script>
window.__MAGIC_HAT__ = <?php echo wp_json_encode( $mh_boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
</script>
<?php foreach ( $mh_assets['js'] as $mh_js_url ) : ?>
	<script type="module" src="<?php echo esc_url( $mh_js_url ); ?>"></script>
<?php endforeach; ?>
<?php wp_footer(); ?>
</body>
</html>
