<?php
/**
 * City University academic management dashboard.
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
	<meta name="theme-color" content="#172a25">
	<meta name="description" content="City University Bangladesh academic management dashboard for student, teacher, and course records.">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="app"></div>
<?php wp_footer(); ?>
</body>
</html>
