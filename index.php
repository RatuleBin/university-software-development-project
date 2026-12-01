<?php
/**
 * Main CampusFlow dashboard template.
 *
 * @package CampusFlow
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#20283b">
	<meta name="description" content="CampusFlow student management dashboard for university administrators.">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="app"></div>
<?php wp_footer(); ?>
</body>
</html>
