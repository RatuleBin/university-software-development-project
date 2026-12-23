<?php
/**
 * CSE Department Student Management — theme bootstrap.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CSE_THEME_VERSION', '1.2.1' );
define( 'CSE_DB_VERSION', '1.1.0' );
define( 'CSE_THEME_DIR', get_template_directory() );
define( 'CSE_THEME_URI', get_template_directory_uri() );

require_once CSE_THEME_DIR . '/inc/data.php';
require_once CSE_THEME_DIR . '/inc/student-fields.php';
require_once CSE_THEME_DIR . '/inc/setup.php';
require_once CSE_THEME_DIR . '/inc/template-tags.php';
require_once CSE_THEME_DIR . '/inc/handlers.php';
require_once CSE_THEME_DIR . '/inc/admin.php';
require_once CSE_THEME_DIR . '/inc/demo-data.php';
require_once CSE_THEME_DIR . '/inc/attendance-export.php';
