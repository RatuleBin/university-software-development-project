<?php
/**
 * Theme header.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="theme-color" content="#ed1c24" />
	<link rel="icon" type="image/png" href="<?php echo esc_url( CSE_THEME_URI . '/assets/images/city-university-bangladesh.png' ); ?>" />
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'cse-body' ); ?>>
<?php wp_body_open(); ?>
<a class="cse-skip-link" href="#cse-content"><?php esc_html_e( 'Skip to content', 'cse-dept' ); ?></a>
<header class="cse-topbar">
	<div class="cse-container cse-topbar__inner">
		<a class="cse-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="City University Bangladesh CSE portal home">
			<span class="cse-brand__mark cse-brand__mark--logo"><img src="<?php echo esc_url( CSE_THEME_URI . '/assets/images/city-university-bangladesh.png' ); ?>" alt="City University Bangladesh" width="259" height="194" /></span>
			<span class="cse-brand__text">
				<strong>City University Bangladesh</strong>
				<small>CSE · Student Portal</small>
			</span>
		</a>

		<nav class="cse-nav" aria-label="Department">
			<?php foreach ( cse_nav_links() as $label => $url ) : ?>
				<?php $cse_current = cse_is_current_url( $url ); ?>
				<a class="cse-nav__link<?php echo $cse_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php if ( $cse_current ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="cse-topbar__actions">
			<?php if ( cse_can_manage() ) : ?>
				<a class="cse-btn cse-btn--primary cse-btn--sm" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cse_student' ) ); ?>">Add Student</a>
			<?php endif; ?>

			<?php if ( is_user_logged_in() ) : ?>
				<a class="cse-avatar" href="<?php echo esc_url( admin_url() ); ?>" title="Open the WordPress dashboard"><?php echo esc_html( cse_current_user_initials() ); ?></a>
			<?php else : ?>
				<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( wp_login_url( cse_current_request_url() ) ); ?>">Coordinator login</a>
			<?php endif; ?>
		</div>
	</div>
</header>
<main id="cse-content" class="cse-main" tabindex="-1">
	<div class="cse-container">
