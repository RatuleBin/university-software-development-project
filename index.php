<?php
/**
 * Main template for Sortly Waste Guide.
 *
 * @package Sortly_Waste_Guide
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#f7f8f4">
	<meta name="description" content="Snap a photo to identify waste and find a better way to dispose of it.">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="app"></div>
<div id="toast-region" class="toast-region" aria-live="polite" aria-atomic="true"></div>
<?php wp_footer(); ?>
</body>
</html>
