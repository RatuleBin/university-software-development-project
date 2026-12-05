<?php
/**
 * City University Software Development classroom portal.
 *
 * @package City_University_Departments
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#C8102E">
	<meta name="description" content="City University Bangladesh classroom portal for Mr Rohim’s Software Development course.">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="app"></div>
<?php wp_footer(); ?>
</body>
</html>
