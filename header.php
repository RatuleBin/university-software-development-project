<?php
/**
 * Portal-wide header and responsive navigation.
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cu_is_teacher = is_user_logged_in() && cu_portal_can_manage();
$cu_settings   = cu_portal_settings();
$cu_user       = wp_get_current_user();
$cu_students   = cu_portal_records( 'cu_student' );
$cu_pending    = cu_portal_get_pending_grades();
$cu_current    = is_singular() ? get_post_field( 'post_name', get_queried_object_id() ) : 'dashboard';
$cu_nav        = array(
	__( 'Teaching', 'cityu-teacher-portal' ) => array(
		array( 'dashboard', __( 'Dashboard', 'cityu-teacher-portal' ), 'dashboard', 0 ),
		array( 'students', __( 'Students', 'cityu-teacher-portal' ), 'users', count( $cu_students ) ),
		array( 'attendance', __( 'Attendance', 'cityu-teacher-portal' ), 'calendar', 0 ),
	),
	__( 'Assessment', 'cityu-teacher-portal' ) => array(
		array( 'assignments', __( 'Assignments', 'cityu-teacher-portal' ), 'clipboard', $cu_pending ),
		array( 'marks', __( 'Marks entry', 'cityu-teacher-portal' ), 'award', 0 ),
		array( 'results', __( 'Result sheet', 'cityu-teacher-portal' ), 'chart', 0 ),
	),
	__( 'Course', 'cityu-teacher-portal' ) => array(
		array( 'announcements', __( 'Announcements', 'cityu-teacher-portal' ), 'megaphone', 0 ),
		array( 'reports', __( 'Reports', 'cityu-teacher-portal' ), 'file', 0 ),
		array( 'settings', __( 'Settings', 'cityu-teacher-portal' ), 'settings', 0 ),
	),
);
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#171719">
	<?php wp_head(); ?>
</head>
<body <?php body_class( $cu_is_teacher ? 'cu-portal-body' : 'cu-public-body' ); ?>>
<?php wp_body_open(); ?>
<?php if ( $cu_is_teacher ) : ?>
<div class="cu-app-shell">
	<aside class="cu-sidebar" id="cu-sidebar" aria-label="<?php esc_attr_e( 'Main navigation', 'cityu-teacher-portal' ); ?>">
		<div class="cu-sidebar-brand">
			<a class="cu-brand-image" href="<?php echo esc_url( cu_portal_page_url( 'dashboard' ) ); ?>" aria-label="<?php esc_attr_e( 'City University Teacher Portal home', 'cityu-teacher-portal' ); ?>">
				<img src="<?php echo esc_url( cu_portal_logo_url() ); ?>" alt="<?php esc_attr_e( 'City University Bangladesh — creating a culture of excellence', 'cityu-teacher-portal' ); ?>">
			</a>
			<div class="cu-brand-caption"><span><?php esc_html_e( 'Faculty portal', 'cityu-teacher-portal' ); ?></span><a href="https://cityuniversity.ac.bd" target="_blank" rel="noopener noreferrer">cityuniversity.ac.bd</a></div>
			<button class="cu-sidebar-close" type="button" data-menu-close aria-label="<?php esc_attr_e( 'Close navigation', 'cityu-teacher-portal' ); ?>">×</button>
		</div>

		<section class="cu-course-card" aria-label="<?php esc_attr_e( 'Current course', 'cityu-teacher-portal' ); ?>">
			<div class="cu-course-card-top"><span><?php echo esc_html( $cu_settings['course_code'] ); ?></span><span class="cu-course-section">SEC <?php echo esc_html( $cu_settings['section'] ); ?></span></div>
			<h2><?php echo esc_html( $cu_settings['course_title'] ); ?></h2>
			<?php if ( ! empty( $cu_settings['course_title_bn'] ) ) : ?><p class="cu-bangla"><?php echo esc_html( $cu_settings['course_title_bn'] ); ?></p><?php endif; ?>
			<div class="cu-course-meta"><span><b>◷</b><?php echo esc_html( $cu_settings['semester'] . ' · ' . $cu_settings['academic_year'] ); ?></span><span><b>◷</b><?php echo esc_html( $cu_settings['schedule_days'] . ' · ' . $cu_settings['schedule_time'] ); ?></span><span><b>⌖</b><?php echo esc_html( $cu_settings['room'] ); ?></span></div>
		</section>

		<nav class="cu-side-nav">
			<?php foreach ( $cu_nav as $group => $items ) : ?>
				<div class="cu-nav-group"><p><?php echo esc_html( $group ); ?></p><ul>
					<?php foreach ( $items as $item ) :
						$href = cu_portal_page_url( $item[0] );
						$active = ( $cu_current === $item[0] ) || ( 'dashboard' === $item[0] && is_front_page() );
						?>
						<li><a class="<?php echo $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( $href ); ?>"><span class="cu-nav-icon cu-icon-<?php echo esc_attr( $item[2] ); ?>" aria-hidden="true"></span><span><?php echo esc_html( $item[1] ); ?></span><?php if ( $item[3] > 0 ) : ?><span class="cu-nav-count"><?php echo esc_html( $item[3] > 99 ? '99+' : $item[3] ); ?></span><?php endif; ?></a></li>
					<?php endforeach; ?>
				</ul></div>
			<?php endforeach; ?>
		</nav>

		<div class="cu-sidebar-user">
			<span class="cu-avatar cu-avatar-sidebar"><?php echo esc_html( cu_portal_initials( $cu_user->display_name ) ); ?></span>
			<span class="cu-sidebar-user-info"><strong><?php echo esc_html( $cu_user->display_name ); ?></strong><small><?php echo esc_html( implode( ', ', $cu_user->roles ) ); ?></small></span>
			<a class="cu-signout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" aria-label="<?php esc_attr_e( 'Sign out', 'cityu-teacher-portal' ); ?>" title="<?php esc_attr_e( 'Sign out', 'cityu-teacher-portal' ); ?>">↗</a>
		</div>
	</aside>

	<div class="cu-main-wrap">
		<header class="cu-topbar">
			<button class="cu-menu-trigger" type="button" data-menu-toggle aria-expanded="false" aria-controls="cu-sidebar" aria-label="<?php esc_attr_e( 'Open navigation', 'cityu-teacher-portal' ); ?>"><span></span><span></span><span></span></button>
			<div class="cu-top-course"><strong><?php echo esc_html( $cu_settings['course_code'] ); ?></strong><span>/</span><span><?php echo esc_html( $cu_settings['course_title'] ); ?></span><em><?php echo esc_html( 'Section ' . $cu_settings['section'] ); ?></em></div>
			<form class="cu-top-search" role="search" action="<?php echo esc_url( cu_portal_page_url( 'students' ) ); ?>" method="get"><span aria-hidden="true">⌕</span><input name="cu_search" type="search" value="<?php echo isset( $_GET['cu_search'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_GET['cu_search'] ) ) ) : ''; ?>" placeholder="<?php esc_attr_e( 'Search students by name or ID…', 'cityu-teacher-portal' ); ?>"><kbd>⌘K</kbd></form>
			<a class="cu-top-quick" href="<?php echo esc_url( add_query_arg( 'new', '1', cu_portal_page_url( 'attendance' ) ) ); ?>"><span aria-hidden="true">✓</span><?php esc_html_e( 'Take attendance', 'cityu-teacher-portal' ); ?></a>
			<a class="cu-top-bell" href="<?php echo esc_url( cu_portal_page_url( 'assignments' ) ); ?>" aria-label="<?php esc_attr_e( 'Pending grading', 'cityu-teacher-portal' ); ?>">♧<?php if ( $cu_pending ) : ?><span><?php echo esc_html( $cu_pending > 9 ? '9+' : $cu_pending ); ?></span><?php endif; ?></a>
			<div class="cu-top-profile"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( $cu_user->display_name ) ); ?></span><span><strong><?php echo esc_html( $cu_user->display_name ); ?></strong><small><?php echo esc_html( wp_date( 'D, d M' ) ); ?></small></span></div>
		</header>
		<main id="cu-main-content" class="cu-main-content">
<?php else : ?>
<div class="cu-public-frame">
	<header class="cu-public-header"><a class="cu-public-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( cu_portal_logo_url() ); ?>" alt="<?php esc_attr_e( 'City University Bangladesh', 'cityu-teacher-portal' ); ?>"></a><span><?php esc_html_e( 'Faculty Portal', 'cityu-teacher-portal' ); ?></span><a href="https://cityuniversity.ac.bd" target="_blank" rel="noopener noreferrer">cityuniversity.ac.bd ↗</a></header>
	<main id="cu-main-content" class="cu-public-content">
<?php endif; ?>
