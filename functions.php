<?php
/**
 * City University Bangladesh — Software Development Teacher Portal.
 * Standalone WordPress theme data model and portal helpers.
 *
 * @package CityUniversityTeacherPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CU_PORTAL_VERSION', '1.1.0' );
define( 'CU_PORTAL_DIR', get_template_directory() );
define( 'CU_PORTAL_URI', get_template_directory_uri() );

/* ------------------------------------------------------------------------- */
/* Theme setup and assets                                                     */
/* ------------------------------------------------------------------------- */

function cu_portal_setup() {
	load_theme_textdomain( 'cityu-teacher-portal', CU_PORTAL_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	register_nav_menus(
		array(
			'primary' => __( 'Portal navigation', 'cityu-teacher-portal' ),
		)
	);
}
add_action( 'after_setup_theme', 'cu_portal_setup' );

function cu_portal_enqueue_assets() {
	wp_enqueue_style( 'cu-portal-fonts', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'cu-portal-theme', get_stylesheet_uri(), array( 'cu-portal-fonts' ), CU_PORTAL_VERSION );
	wp_enqueue_style( 'cu-portal-ui', CU_PORTAL_URI . '/assets/css/portal.css', array( 'cu-portal-theme' ), CU_PORTAL_VERSION );
	wp_enqueue_style( 'cu-portal-typography', CU_PORTAL_URI . '/assets/css/typography.css', array( 'cu-portal-ui' ), CU_PORTAL_VERSION );
	wp_enqueue_script( 'cu-portal-ui', CU_PORTAL_URI . '/assets/js/portal.js', array(), CU_PORTAL_VERSION, true );
	wp_localize_script(
		'cu-portal-ui',
		'cuPortal',
		array(
			'confirmDelete' => __( 'Delete this record? This action cannot be undone.', 'cityu-teacher-portal' ),
			'exportName'    => 'city-university-course-report.csv',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cu_portal_enqueue_assets' );

function cu_portal_fallback_site_icon() {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return;
	}
	echo '<link rel="icon" type="image/png" href="' . esc_url( cu_portal_logo_url() ) . '">';
}
add_action( 'wp_head', 'cu_portal_fallback_site_icon', 1 );

/* ------------------------------------------------------------------------- */
/* WordPress content model                                                    */
/* ------------------------------------------------------------------------- */

function cu_portal_register_content_types() {
	$types = array(
		'cu_student'      => array( 'Student', 'Students', 'dashicons-groups', array( 'title' ) ),
		'cu_session'      => array( 'Class session', 'Class sessions', 'dashicons-calendar-alt', array( 'title', 'editor' ) ),
		'cu_assignment'   => array( 'Assignment', 'Assignments', 'dashicons-clipboard', array( 'title', 'editor' ) ),
		'cu_exam'         => array( 'Examination', 'Examinations', 'dashicons-awards', array( 'title', 'editor' ) ),
		'cu_announcement' => array( 'Announcement', 'Announcements', 'dashicons-megaphone', array( 'title', 'editor' ) ),
	);

	foreach ( $types as $slug => $definition ) {
		$singular = $definition[0];
		$plural   = $definition[1];
		$labels   = array(
			'name'                  => $plural,
			'singular_name'         => $singular,
			'menu_name'             => $plural,
			'add_new'               => __( 'Add new', 'cityu-teacher-portal' ),
			'add_new_item'          => sprintf( __( 'Add new %s', 'cityu-teacher-portal' ), $singular ),
			'edit_item'             => sprintf( __( 'Edit %s', 'cityu-teacher-portal' ), $singular ),
			'new_item'              => sprintf( __( 'New %s', 'cityu-teacher-portal' ), $singular ),
			'view_item'             => sprintf( __( 'View %s', 'cityu-teacher-portal' ), $singular ),
			'search_items'          => sprintf( __( 'Search %s', 'cityu-teacher-portal' ), $plural ),
			'not_found'             => sprintf( __( 'No %s found', 'cityu-teacher-portal' ), strtolower( $plural ) ),
			'not_found_in_trash'    => sprintf( __( 'No %s found in Trash', 'cityu-teacher-portal' ), strtolower( $plural ) ),
			'all_items'             => sprintf( __( 'All %s', 'cityu-teacher-portal' ), $plural ),
			'item_published'        => sprintf( __( '%s published.', 'cityu-teacher-portal' ), $singular ),
		);

		register_post_type(
			$slug,
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'menu_icon'           => $definition[2],
				'supports'            => $definition[3],
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);
	}
}
add_action( 'init', 'cu_portal_register_content_types' );

/** Fields shown in the WordPress edit screens for each portal record. */
function cu_portal_meta_fields() {
	return array(
		'cu_student' => array(
			array( 'student_no', __( 'University student ID', 'cityu-teacher-portal' ), 'text', '', 'Example: 22103014' ),
			array( 'email', __( 'University email', 'cityu-teacher-portal' ), 'email', '', '' ),
			array( 'phone', __( 'Mobile', 'cityu-teacher-portal' ), 'text', '', '' ),
			array( 'program', __( 'Programme', 'cityu-teacher-portal' ), 'text', '', 'B.Sc. in CSE' ),
			array( 'batch', __( 'Batch', 'cityu-teacher-portal' ), 'text', '', '45th Batch' ),
			array( 'section', __( 'Section', 'cityu-teacher-portal' ), 'text', '', 'A' ),
			array( 'semester', __( 'Semester', 'cityu-teacher-portal' ), 'text', '', '6th Semester' ),
			array( 'status', __( 'Academic status', 'cityu-teacher-portal' ), 'select', array( 'active' => 'Active', 'probation' => 'Probation', 'withdrawn' => 'Withdrawn', 'completed' => 'Completed' ), '' ),
			array( 'cgpa', __( 'Current CGPA', 'cityu-teacher-portal' ), 'number', '', '0.00–4.00' ),
			array( 'gender', __( 'Gender', 'cityu-teacher-portal' ), 'select', array( 'female' => 'Female', 'male' => 'Male', 'other' => 'Other' ), '' ),
			array( 'blood_group', __( 'Blood group', 'cityu-teacher-portal' ), 'text', '', 'B+' ),
			array( 'address', __( 'Present address', 'cityu-teacher-portal' ), 'text', '', '' ),
			array( 'guardian_name', __( 'Guardian name', 'cityu-teacher-portal' ), 'text', '', '' ),
			array( 'guardian_phone', __( 'Guardian mobile', 'cityu-teacher-portal' ), 'text', '', '' ),
			array( 'notes', __( 'Faculty-only notes', 'cityu-teacher-portal' ), 'textarea', '', 'Counselling history, accommodations or academic concerns.' ),
		),
		'cu_session' => array(
			array( 'date', __( 'Class date', 'cityu-teacher-portal' ), 'date', '', '' ),
			array( 'start_time', __( 'Start time', 'cityu-teacher-portal' ), 'time', '', '' ),
			array( 'end_time', __( 'End time', 'cityu-teacher-portal' ), 'time', '', '' ),
			array( 'type', __( 'Session type', 'cityu-teacher-portal' ), 'select', array( 'lecture' => 'Lecture', 'lab' => 'Lab', 'tutorial' => 'Tutorial', 'quiz' => 'Quiz', 'presentation' => 'Presentation' ), '' ),
			array( 'status', __( 'Session status', 'cityu-teacher-portal' ), 'select', array( 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled' ), '' ),
			array( 'room', __( 'Room', 'cityu-teacher-portal' ), 'text', '', 'Room 402' ),
		),
		'cu_assignment' => array(
			array( 'type', __( 'Assessment type', 'cityu-teacher-portal' ), 'select', array( 'assignment' => 'Assignment', 'project' => 'Project', 'lab_task' => 'Lab task', 'presentation' => 'Presentation' ), '' ),
			array( 'total_marks', __( 'Total marks', 'cityu-teacher-portal' ), 'number', '', '100' ),
			array( 'due', __( 'Due date and time', 'cityu-teacher-portal' ), 'datetime-local', '', '' ),
			array( 'resources', __( 'Resources', 'cityu-teacher-portal' ), 'text', '', 'Starter files, templates or links' ),
			array( 'published', __( 'Visible to students', 'cityu-teacher-portal' ), 'checkbox', '', '' ),
		),
		'cu_exam' => array(
			array( 'component', __( 'Grade component', 'cityu-teacher-portal' ), 'select', array( 'coursework' => 'Coursework', 'midterm' => 'Midterm', 'final' => 'Final' ), '' ),
			array( 'total_marks', __( 'Total marks', 'cityu-teacher-portal' ), 'number', '', '100' ),
			array( 'date', __( 'Examination date', 'cityu-teacher-portal' ), 'date', '', '' ),
			array( 'room', __( 'Room', 'cityu-teacher-portal' ), 'text', '', 'Room 402' ),
			array( 'published', __( 'Publish marks to students', 'cityu-teacher-portal' ), 'checkbox', '', '' ),
		),
		'cu_announcement' => array(
			array( 'category', __( 'Category', 'cityu-teacher-portal' ), 'select', array( 'general' => 'General', 'assignment' => 'Assignment', 'exam' => 'Examination', 'urgent' => 'Urgent', 'event' => 'Event' ), '' ),
			array( 'pinned', __( 'Pin to top of notice board', 'cityu-teacher-portal' ), 'checkbox', '', '' ),
			array( 'audience', __( 'Audience', 'cityu-teacher-portal' ), 'select', array( 'all' => 'Whole section', 'at-risk' => 'Students requiring attention', 'top' => 'Top performers' ), '' ),
		),
	);
}

function cu_portal_add_meta_boxes() {
	$types = array( 'cu_student', 'cu_session', 'cu_assignment', 'cu_exam', 'cu_announcement' );
	foreach ( $types as $type ) {
		add_meta_box(
			'cu-portal-record-fields',
			__( 'Course portal details', 'cityu-teacher-portal' ),
			'cu_portal_render_meta_box',
			$type,
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'cu_portal_add_meta_boxes' );

function cu_portal_render_meta_box( $post ) {
	$all_fields = cu_portal_meta_fields();
	$fields     = isset( $all_fields[ $post->post_type ] ) ? $all_fields[ $post->post_type ] : array();
	wp_nonce_field( 'cu_portal_save_meta_' . $post->ID, 'cu_portal_meta_nonce' );
	echo '<div class="cu-admin-fields">';
	foreach ( $fields as $field ) {
		$key         = 'cu_' . $field[0];
		$label       = $field[1];
		$type        = $field[2];
		$options     = $field[3];
		$description = $field[4];
		$value       = get_post_meta( $post->ID, $key, true );
		echo '<p class="cu-admin-field">';
		echo '<label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $label ) . '</strong></label><br>';

		if ( 'select' === $type ) {
			echo '<select id="' . esc_attr( $key ) . '" name="cu_portal_meta[' . esc_attr( $key ) . ']" class="widefat">';
			foreach ( $options as $option_value => $option_label ) {
				echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( (string) $value, (string) $option_value, false ) . '>' . esc_html( $option_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $key ) . '" name="cu_portal_meta[' . esc_attr( $key ) . ']" rows="3" class="widefat">' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'checkbox' === $type ) {
			echo '<input id="' . esc_attr( $key ) . '" type="checkbox" name="cu_portal_meta[' . esc_attr( $key ) . ']" value="1" ' . checked( (bool) $value, true, false ) . '> ' . esc_html__( 'Enabled', 'cityu-teacher-portal' );
		} else {
			$step = 'number' === $type ? ' step="0.01" min="0"' : '';
			echo '<input id="' . esc_attr( $key ) . '" type="' . esc_attr( $type ) . '" name="cu_portal_meta[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" class="widefat"' . $step . '>';
		}
		if ( $description ) {
			echo '<span class="description">' . esc_html( $description ) . '</span>';
		}
		echo '</p>';
	}
	echo '</div>';
}

function cu_portal_save_meta_fields( $post_id, $post ) {
	if ( ! ( $post instanceof WP_Post ) ) {
		return;
	}
	$all_fields = cu_portal_meta_fields();
	if ( ! isset( $all_fields[ $post->post_type ] ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['cu_portal_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cu_portal_meta_nonce'] ) ), 'cu_portal_save_meta_' . $post_id ) ) {
		return;
	}

	$submitted  = isset( $_POST['cu_portal_meta'] ) && is_array( $_POST['cu_portal_meta'] ) ? wp_unslash( $_POST['cu_portal_meta'] ) : array();
	foreach ( $all_fields[ $post->post_type ] as $field ) {
		$key      = 'cu_' . $field[0];
		$type     = $field[2];
		$raw      = isset( $submitted[ $key ] ) ? $submitted[ $key ] : ( 'checkbox' === $type ? '' : null );
		$meta_key = $key;

		if ( null === $raw ) {
			continue;
		}
		if ( 'checkbox' === $type ) {
			$value = '1' === (string) $raw ? 1 : 0;
		} elseif ( 'select' === $type ) {
			$choices = $field[3];
			$value   = sanitize_key( $raw );
			if ( ! array_key_exists( $value, $choices ) ) {
				continue;
			}
		} elseif ( 'email' === $type ) {
			$value = sanitize_email( $raw );
		} elseif ( 'textarea' === $type ) {
			$value = sanitize_textarea_field( $raw );
		} elseif ( 'number' === $type ) {
			$value = is_numeric( $raw ) ? (string) max( 0, (float) $raw ) : '';
		} else {
			$value = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, $meta_key, $value );
	}
}
add_action( 'save_post', 'cu_portal_save_meta_fields', 10, 2 );

/* ------------------------------------------------------------------------- */
/* Course settings and common data helpers                                    */
/* ------------------------------------------------------------------------- */

function cu_portal_default_settings() {
	$year = (int) wp_date( 'Y' );
	return array(
		'course_code'          => 'CSE 3205',
		'course_title'         => 'Software Development',
		'course_title_bn'      => 'সফটওয়্যার ডেভেলপমেন্ট',
		'section'              => 'A',
		'semester'             => '6th Semester',
		'academic_year'        => ( wp_date( 'n' ) > 9 ? 'Spring ' . ( $year + 1 ) : 'Spring ' . $year ),
		'credits'              => '3',
		'room'                 => 'Room 402 · Computer Lab 2',
		'schedule_days'        => 'Sunday & Tuesday',
		'schedule_time'        => '10:00 AM – 11:30 AM',
		'attendance_weight'    => 10,
		'coursework_weight'    => 20,
		'midterm_weight'       => 30,
		'final_weight'         => 40,
		'min_attendance'       => 70,
		'late_penalty'         => 10,
		'results_published'    => 0,
		'allow_late_submission' => 1,
	);
}

function cu_portal_settings() {
	$stored = get_option( 'cu_portal_options', array() );
	return wp_parse_args( is_array( $stored ) ? $stored : array(), cu_portal_default_settings() );
}

function cu_portal_page_url( $slug ) {
	$page = get_page_by_path( sanitize_title( $slug ), OBJECT, 'page' );
	if ( $page instanceof WP_Post ) {
		return get_permalink( $page );
	}
	return home_url( '/' . trim( sanitize_title( $slug ), '/' ) . '/' );
}

function cu_portal_records( $post_type, $args = array() ) {
	$defaults = array(
		'post_type'        => $post_type,
		'post_status'      => 'publish',
		'posts_per_page'   => -1,
		'orderby'          => 'date',
		'order'            => 'DESC',
		'suppress_filters' => false,
	);
	return get_posts( wp_parse_args( $args, $defaults ) );
}

function cu_portal_meta( $post_id, $key, $fallback = '' ) {
	$value = get_post_meta( $post_id, $key, true );
	return '' === $value || null === $value ? $fallback : $value;
}

function cu_portal_student_no( $student_id ) {
	return (string) cu_portal_meta( $student_id, 'cu_student_no', 'CU-' . str_pad( (string) $student_id, 5, '0', STR_PAD_LEFT ) );
}

function cu_portal_logo_url() {
	return CU_PORTAL_URI . '/assets/images/city-university-logo.png';
}

function cu_portal_initials( $name ) {
	$parts = preg_split( '/\s+/', trim( wp_strip_all_tags( $name ) ) );
	$initials = '';
	foreach ( array_slice( $parts, 0, 2 ) as $part ) {
		if ( function_exists( 'mb_substr' ) ) {
			$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
		} else {
			$initials .= strtoupper( substr( $part, 0, 1 ) );
		}
	}
	return $initials ? $initials : 'CU';
}

function cu_portal_can_manage() {
	return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
}

function cu_portal_access() {
	if ( ! is_user_logged_in() ) {
		echo '<section class="cu-login-wrap"><div class="cu-login-brand"><img src="' . esc_url( cu_portal_logo_url() ) . '" alt="' . esc_attr__( 'City University Bangladesh', 'cityu-teacher-portal' ) . '"><p>' . esc_html__( 'Faculty course console', 'cityu-teacher-portal' ) . '</p><h1>' . esc_html__( 'Software Development', 'cityu-teacher-portal' ) . '</h1><p>' . esc_html__( 'Roster, attendance, assignments, exam marks and the semester result sheet — in one place.', 'cityu-teacher-portal' ) . '</p><a href="https://cityuniversity.ac.bd" target="_blank" rel="noopener noreferrer">cityuniversity.ac.bd</a></div><div class="cu-login-panel"><span class="cu-eyebrow">' . esc_html__( 'City University Bangladesh', 'cityu-teacher-portal' ) . '</span><h2>' . esc_html__( 'Welcome, teacher', 'cityu-teacher-portal' ) . '</h2><p class="cu-muted">' . esc_html__( 'Sign in with your WordPress faculty account to continue.', 'cityu-teacher-portal' ) . '</p>';
		echo wp_login_form(
			array(
				'echo'           => false,
				'remember'       => true,
				'redirect'       => get_permalink(),
			'label_username' => __( 'University email or username', 'cityu-teacher-portal' ),
			'label_password' => __( 'Password', 'cityu-teacher-portal' ),
			'label_remember' => __( 'Keep me signed in', 'cityu-teacher-portal' ),
			'label_log_in'   => __( 'Sign in to portal', 'cityu-teacher-portal' ),
			)
		);
		echo '<p class="cu-login-foot">' . esc_html__( 'Secure sign-in provided by cityuniversity.ac.bd', 'cityu-teacher-portal' ) . '</p></div></section>';
		return false;
	}
	if ( ! cu_portal_can_manage() ) {
		echo '<section class="cu-access-denied"><span class="cu-status cu-status-danger">' . esc_html__( 'Faculty access required', 'cityu-teacher-portal' ) . '</span><h2>' . esc_html__( 'This portal is for teaching staff', 'cityu-teacher-portal' ) . '</h2><p>' . esc_html__( 'Ask a WordPress administrator to grant your account the Editor role or higher.', 'cityu-teacher-portal' ) . '</p><a class="cu-button cu-button-secondary" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Sign out', 'cityu-teacher-portal' ) . '</a></section>';
		return false;
	}
	return true;
}

function cu_portal_notice() {
	if ( empty( $_GET['cu_notice'] ) ) {
		return;
	}
	$notice = sanitize_key( wp_unslash( $_GET['cu_notice'] ) );
	$messages = array(
		'attendance-saved' => __( 'Attendance register saved successfully.', 'cityu-teacher-portal' ),
		'grades-saved'     => __( 'Assignment grades saved successfully.', 'cityu-teacher-portal' ),
		'marks-saved'      => __( 'Examination marks saved successfully.', 'cityu-teacher-portal' ),
		'settings-saved'   => __( 'Course settings saved successfully.', 'cityu-teacher-portal' ),
		'weights-invalid'  => __( 'Assessment weights must total exactly 100%. No changes were saved.', 'cityu-teacher-portal' ),
	);
	if ( isset( $messages[ $notice ] ) ) {
		echo '<div class="cu-notice ' . ( 'weights-invalid' === $notice ? 'cu-notice-warning' : 'cu-notice-success' ) . '" role="status"><span>' . esc_html( $messages[ $notice ] ) . '</span><button type="button" class="cu-notice-close" aria-label="' . esc_attr__( 'Dismiss notice', 'cityu-teacher-portal' ) . '">×</button></div>';
	}
}

function cu_portal_admin_url( $post_type, $post_id = 0 ) {
	if ( $post_id ) {
		return get_edit_post_link( $post_id, 'raw' );
	}
	return admin_url( 'post-new.php?post_type=' . rawurlencode( $post_type ) );
}

/* ------------------------------------------------------------------------- */
/* Attendance and result calculations                                         */
/* ------------------------------------------------------------------------- */

function cu_portal_attendance_value( $status ) {
	$values = array( 'present' => 1, 'late' => 0.75, 'excused' => 0.5, 'absent' => 0 );
	return isset( $values[ $status ] ) ? $values[ $status ] : 0;
}

function cu_portal_attendance_summary( $student_id ) {
	$sessions = cu_portal_records(
		'cu_session',
		array(
			'meta_key'   => 'cu_status',
			'meta_value' => 'completed',
			'orderby'    => 'meta_value',
			'order'      => 'DESC',
		)
	);
	$counts = array( 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0 );
	$weighted = 0;
	foreach ( $sessions as $session ) {
		$records = get_post_meta( $session->ID, 'cu_records', true );
		$record  = is_array( $records ) && isset( $records[ $student_id ] ) ? $records[ $student_id ] : array( 'status' => 'absent' );
		$status  = isset( $record['status'] ) ? sanitize_key( $record['status'] ) : 'absent';
		if ( ! isset( $counts[ $status ] ) ) {
			$status = 'absent';
		}
		++$counts[ $status ];
		$weighted += cu_portal_attendance_value( $status );
	}
	return array(
		'percent'  => count( $sessions ) ? round( ( $weighted / count( $sessions ) ) * 100, 1 ) : null,
		'sessions' => count( $sessions ),
		'counts'   => $counts,
	);
}

function cu_portal_date_is_past( $value ) {
	if ( ! $value ) {
		return false;
	}
	$timestamp = strtotime( (string) $value );
	return false !== $timestamp && $timestamp < current_time( 'timestamp', true );
}

function cu_portal_component_average( $student_id, $component ) {
	$values = array();
	$assessments = array();
	if ( 'coursework' === $component ) {
		$assessments = array_merge( cu_portal_records( 'cu_assignment' ), cu_portal_records( 'cu_exam', array( 'meta_key' => 'cu_component', 'meta_value' => 'coursework' ) ) );
	} else {
		$assessments = cu_portal_records( 'cu_exam', array( 'meta_key' => 'cu_component', 'meta_value' => $component ) );
	}

	foreach ( $assessments as $assessment ) {
		$is_exam    = 'cu_exam' === $assessment->post_type;
		$date_value = $is_exam ? cu_portal_meta( $assessment->ID, 'cu_date' ) : cu_portal_meta( $assessment->ID, 'cu_due' );
		$past       = cu_portal_date_is_past( $date_value );
		$marks_map  = get_post_meta( $assessment->ID, $is_exam ? 'cu_marks' : 'cu_grades', true );
		$mark_row   = is_array( $marks_map ) && isset( $marks_map[ $student_id ] ) ? $marks_map[ $student_id ] : null;
		$total      = max( 1, (float) cu_portal_meta( $assessment->ID, 'cu_total_marks', 100 ) );
		$marks      = is_array( $mark_row ) && isset( $mark_row['marks'] ) && '' !== $mark_row['marks'] ? (float) $mark_row['marks'] : null;

		if ( null !== $marks ) {
			$values[] = max( 0, min( 100, ( $marks / $total ) * 100 ) );
		} elseif ( $past ) {
			$values[] = 0;
		}
	}
	if ( empty( $values ) ) {
		return null;
	}
	return round( array_sum( $values ) / count( $values ), 1 );
}

function cu_portal_grade_band( $percentage ) {
	if ( null === $percentage || '' === $percentage ) {
		return array( 'grade' => '—', 'point' => 0, 'label' => 'No result', 'tone' => 'neutral' );
	}
	$bands = array(
		array( 80, 'A+', 4.00, 'Outstanding', 'excellent' ),
		array( 74, 'A', 3.75, 'Excellent', 'excellent' ),
		array( 70, 'A-', 3.50, 'Very Good', 'good' ),
		array( 65, 'B+', 3.25, 'Good', 'good' ),
		array( 60, 'B', 3.00, 'Satisfactory', 'good' ),
		array( 55, 'B-', 2.75, 'Above Average', 'average' ),
		array( 50, 'C+', 2.50, 'Average', 'average' ),
		array( 45, 'C', 2.25, 'Below Average', 'average' ),
		array( 40, 'D', 2.00, 'Poor', 'weak' ),
		array( 0, 'F', 0.00, 'Fail', 'fail' ),
	);
	foreach ( $bands as $band ) {
		if ( (float) $percentage >= $band[0] ) {
			return array( 'grade' => $band[1], 'point' => $band[2], 'label' => $band[3], 'tone' => $band[4] );
		}
	}
	return array( 'grade' => 'F', 'point' => 0, 'label' => 'Fail', 'tone' => 'fail' );
}

function cu_portal_student_result( $student_id ) {
	$settings = cu_portal_settings();
	$attendance = cu_portal_attendance_summary( $student_id );
	$components = array(
		'attendance' => array( 'label' => __( 'Attendance', 'cityu-teacher-portal' ), 'raw' => $attendance['percent'], 'weight' => (float) $settings['attendance_weight'] ),
		'coursework' => array( 'label' => __( 'Coursework', 'cityu-teacher-portal' ), 'raw' => cu_portal_component_average( $student_id, 'coursework' ), 'weight' => (float) $settings['coursework_weight'] ),
		'midterm'    => array( 'label' => __( 'Midterm', 'cityu-teacher-portal' ), 'raw' => cu_portal_component_average( $student_id, 'midterm' ), 'weight' => (float) $settings['midterm_weight'] ),
		'final'      => array( 'label' => __( 'Final', 'cityu-teacher-portal' ), 'raw' => cu_portal_component_average( $student_id, 'final' ), 'weight' => (float) $settings['final_weight'] ),
	);
	$weighted = 0;
	$weight_sum = 0;
	foreach ( $components as $component ) {
		if ( null !== $component['raw'] && $component['weight'] > 0 ) {
			$weighted += $component['raw'] * $component['weight'];
			$weight_sum += $component['weight'];
		}
	}
	$total = $weight_sum ? round( $weighted / $weight_sum, 2 ) : null;
	$band  = cu_portal_grade_band( $total );
	$attendance_percent = $attendance['percent'];
	if ( null !== $total && $total >= 80 && ( null === $attendance_percent || $attendance_percent >= 85 ) ) {
		$standing = array( 'key' => 'outstanding', 'label' => __( 'Outstanding', 'cityu-teacher-portal' ), 'hint' => __( 'Consistent top performer', 'cityu-teacher-portal' ) );
	} elseif ( null !== $total && $total >= 65 ) {
		$standing = array( 'key' => 'on-track', 'label' => __( 'On Track', 'cityu-teacher-portal' ), 'hint' => __( 'Meets course expectations', 'cityu-teacher-portal' ) );
	} elseif ( ( null !== $attendance_percent && $attendance_percent < (float) $settings['min_attendance'] ) || ( null !== $total && $total >= 50 ) ) {
		$standing = array( 'key' => 'watch', 'label' => __( 'Needs Attention', 'cityu-teacher-portal' ), 'hint' => __( 'Review attendance or coursework', 'cityu-teacher-portal' ) );
	} elseif ( null !== $total && $total >= 40 ) {
		$standing = array( 'key' => 'at-risk', 'label' => __( 'At Risk', 'cityu-teacher-portal' ), 'hint' => __( 'Advisory meeting recommended', 'cityu-teacher-portal' ) );
	} else {
		$standing = array( 'key' => 'critical', 'label' => __( 'Critical', 'cityu-teacher-portal' ), 'hint' => __( 'Immediate intervention recommended', 'cityu-teacher-portal' ) );
	}
	return array(
		'attendance' => $attendance,
		'components' => $components,
		'total'      => $total,
		'grade'      => $band['grade'],
		'point'      => $band['point'],
		'band'       => $band,
		'standing'   => $standing,
	);
}

function cu_portal_average( $values ) {
	$values = array_values( array_filter( $values, static function ( $value ) { return null !== $value && '' !== $value; } ) );
	return empty( $values ) ? null : round( array_sum( $values ) / count( $values ), 1 );
}

function cu_portal_status_badge( $status, $label = '' ) {
	$status = sanitize_html_class( $status );
	$label  = $label ? $label : ucwords( str_replace( array( '_', '-' ), ' ', $status ) );
	return '<span class="cu-status cu-status-' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
}

function cu_portal_grade_chip( $grade ) {
	$grade = (string) $grade;
	return '<span class="cu-grade cu-grade-' . esc_attr( strtolower( str_replace( '+', 'plus', $grade ) ) ) . '">' . esc_html( $grade ) . '</span>';
}

function cu_portal_progress( $value, $tone = 'brand' ) {
	$value = null === $value ? 0 : max( 0, min( 100, (float) $value ) );
	return '<span class="cu-progress"><span class="cu-progress-fill cu-progress-' . esc_attr( sanitize_html_class( $tone ) ) . '" style="width:' . esc_attr( $value ) . '%"></span></span>';
}

function cu_portal_get_pending_grades() {
	$count = 0;
	foreach ( cu_portal_records( 'cu_assignment' ) as $assignment ) {
		$grades = get_post_meta( $assignment->ID, 'cu_grades', true );
		if ( ! is_array( $grades ) ) {
			continue;
		}
		foreach ( $grades as $row ) {
			if ( is_array( $row ) && in_array( isset( $row['status'] ) ? $row['status'] : '', array( 'submitted', 'late' ), true ) && ( ! isset( $row['marks'] ) || '' === $row['marks'] ) ) {
				++$count;
			}
		}
	}
	return $count;
}

/* ------------------------------------------------------------------------- */
/* Secure front-end actions                                                   */
/* ------------------------------------------------------------------------- */

function cu_portal_require_manage_capability() {
	if ( ! is_user_logged_in() || ! cu_portal_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to update this course record.', 'cityu-teacher-portal' ), '', array( 'response' => 403 ) );
	}
}

function cu_portal_redirect_back( $notice ) {
	$referer = wp_get_referer();
	$url     = $referer ? $referer : cu_portal_page_url( 'dashboard' );
	wp_safe_redirect( add_query_arg( 'cu_notice', sanitize_key( $notice ), $url ) );
	exit;
}

function cu_portal_handle_attendance() {
	cu_portal_require_manage_capability();
	$session_id = isset( $_POST['session_id'] ) ? absint( $_POST['session_id'] ) : 0;
	check_admin_referer( 'cu_save_attendance_' . $session_id, 'cu_nonce' );
	if ( 'cu_session' !== get_post_type( $session_id ) ) {
		wp_die( esc_html__( 'Invalid class session.', 'cityu-teacher-portal' ), '', array( 'response' => 400 ) );
	}
	$allowed = array( 'present', 'late', 'absent', 'excused' );
	$posted  = isset( $_POST['attendance'] ) && is_array( $_POST['attendance'] ) ? wp_unslash( $_POST['attendance'] ) : array();
	$records = array();
	foreach ( cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) ) as $student ) {
		$entry  = isset( $posted[ $student->ID ] ) && is_array( $posted[ $student->ID ] ) ? $posted[ $student->ID ] : array();
		$status = isset( $entry['status'] ) ? sanitize_key( $entry['status'] ) : 'absent';
		if ( ! in_array( $status, $allowed, true ) ) {
			$status = 'absent';
		}
		$records[ $student->ID ] = array(
			'status' => $status,
			'remark' => isset( $entry['remark'] ) ? sanitize_text_field( $entry['remark'] ) : '',
		);
	}
	update_post_meta( $session_id, 'cu_records', $records );
	update_post_meta( $session_id, 'cu_status', 'completed' );
	cu_portal_redirect_back( 'attendance-saved' );
}
add_action( 'admin_post_cu_save_attendance', 'cu_portal_handle_attendance' );

function cu_portal_handle_assignment_grades() {
	cu_portal_require_manage_capability();
	$assignment_id = isset( $_POST['assignment_id'] ) ? absint( $_POST['assignment_id'] ) : 0;
	check_admin_referer( 'cu_save_assignment_' . $assignment_id, 'cu_nonce' );
	if ( 'cu_assignment' !== get_post_type( $assignment_id ) ) {
		wp_die( esc_html__( 'Invalid assignment.', 'cityu-teacher-portal' ), '', array( 'response' => 400 ) );
	}
	$posted  = isset( $_POST['grades'] ) && is_array( $_POST['grades'] ) ? wp_unslash( $_POST['grades'] ) : array();
	$grades  = get_post_meta( $assignment_id, 'cu_grades', true );
	$grades  = is_array( $grades ) ? $grades : array();
	$total   = max( 1, (float) cu_portal_meta( $assignment_id, 'cu_total_marks', 100 ) );
	$allowed = array( 'not_submitted', 'submitted', 'late', 'graded', 'returned' );
	foreach ( $posted as $student_key => $entry ) {
		$student_id = absint( $student_key );
		if ( 'cu_student' !== get_post_type( $student_id ) || ! is_array( $entry ) ) {
			continue;
		}
		$status = isset( $entry['status'] ) ? sanitize_key( $entry['status'] ) : 'not_submitted';
		if ( ! in_array( $status, $allowed, true ) ) {
			$status = 'not_submitted';
		}
		$marks = isset( $entry['marks'] ) && '' !== $entry['marks'] && is_numeric( $entry['marks'] ) ? max( 0, min( $total, (float) $entry['marks'] ) ) : '';
		if ( '' !== $marks ) {
			$status = 'graded';
		}
		$grades[ $student_id ] = array(
			'status'   => $status,
			'marks'    => $marks,
			'feedback' => isset( $entry['feedback'] ) ? sanitize_textarea_field( $entry['feedback'] ) : '',
		);
	}
	update_post_meta( $assignment_id, 'cu_grades', $grades );
	cu_portal_redirect_back( 'grades-saved' );
}
add_action( 'admin_post_cu_save_assignment_grades', 'cu_portal_handle_assignment_grades' );

function cu_portal_handle_exam_marks() {
	cu_portal_require_manage_capability();
	$exam_id = isset( $_POST['exam_id'] ) ? absint( $_POST['exam_id'] ) : 0;
	check_admin_referer( 'cu_save_exam_' . $exam_id, 'cu_nonce' );
	if ( 'cu_exam' !== get_post_type( $exam_id ) ) {
		wp_die( esc_html__( 'Invalid examination.', 'cityu-teacher-portal' ), '', array( 'response' => 400 ) );
	}
	$posted  = isset( $_POST['marks'] ) && is_array( $_POST['marks'] ) ? wp_unslash( $_POST['marks'] ) : array();
	$records = get_post_meta( $exam_id, 'cu_marks', true );
	$records = is_array( $records ) ? $records : array();
	$total   = max( 1, (float) cu_portal_meta( $exam_id, 'cu_total_marks', 100 ) );
	foreach ( $posted as $student_key => $entry ) {
		$student_id = absint( $student_key );
		if ( 'cu_student' !== get_post_type( $student_id ) || ! is_array( $entry ) ) {
			continue;
		}
		$mark = isset( $entry['value'] ) && '' !== $entry['value'] && is_numeric( $entry['value'] ) ? max( 0, min( $total, (float) $entry['value'] ) ) : '';
		$records[ $student_id ] = array(
			'marks'  => $mark,
			'remark' => isset( $entry['remark'] ) ? sanitize_text_field( $entry['remark'] ) : '',
		);
	}
	update_post_meta( $exam_id, 'cu_marks', $records );
	cu_portal_redirect_back( 'marks-saved' );
}
add_action( 'admin_post_cu_save_exam_marks', 'cu_portal_handle_exam_marks' );

function cu_portal_handle_settings() {
	cu_portal_require_manage_capability();
	check_admin_referer( 'cu_save_settings', 'cu_nonce' );
	$posted = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
	$current = cu_portal_settings();
	$keys = array( 'attendance_weight', 'coursework_weight', 'midterm_weight', 'final_weight' );
	$total = 0;
	foreach ( $keys as $key ) {
		$total += isset( $posted[ $key ] ) ? max( 0, min( 100, (float) $posted[ $key ] ) ) : (float) $current[ $key ];
	}
	if ( round( $total, 2 ) !== 100.0 ) {
		cu_portal_redirect_back( 'weights-invalid' );
	}
	$text_fields = array( 'course_code', 'course_title', 'course_title_bn', 'section', 'semester', 'academic_year', 'credits', 'room', 'schedule_days', 'schedule_time' );
	foreach ( $text_fields as $key ) {
		if ( isset( $posted[ $key ] ) ) {
			$current[ $key ] = sanitize_text_field( $posted[ $key ] );
		}
	}
	foreach ( $keys as $key ) {
		if ( isset( $posted[ $key ] ) ) {
			$current[ $key ] = max( 0, min( 100, (float) $posted[ $key ] ) );
		}
	}
	foreach ( array( 'min_attendance', 'late_penalty' ) as $key ) {
		if ( isset( $posted[ $key ] ) ) {
			$current[ $key ] = max( 0, min( 100, (float) $posted[ $key ] ) );
		}
	}
	$current['results_published']     = isset( $posted['results_published'] ) ? 1 : 0;
	$current['allow_late_submission'] = isset( $posted['allow_late_submission'] ) ? 1 : 0;
	update_option( 'cu_portal_options', $current, false );
	cu_portal_redirect_back( 'settings-saved' );
}
add_action( 'admin_post_cu_save_settings', 'cu_portal_handle_settings' );

/* ------------------------------------------------------------------------- */
/* Login redirect and initial portal pages                                    */
/* ------------------------------------------------------------------------- */

function cu_portal_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
	if ( $user instanceof WP_User && user_can( $user, 'edit_posts' ) ) {
		return cu_portal_page_url( 'dashboard' );
	}
	return $redirect_to;
}
add_filter( 'login_redirect', 'cu_portal_login_redirect', 10, 3 );

function cu_portal_install_pages() {
	$pages = array(
		'dashboard'     => array( 'Course Dashboard', 'page-templates/dashboard.php' ),
		'students'      => array( 'Students', 'page-templates/students.php' ),
		'attendance'    => array( 'Attendance', 'page-templates/attendance.php' ),
		'assignments'   => array( 'Assignments', 'page-templates/assignments.php' ),
		'marks'         => array( 'Marks Entry', 'page-templates/marks.php' ),
		'results'       => array( 'Result Sheet', 'page-templates/results.php' ),
		'announcements' => array( 'Announcements', 'page-templates/announcements.php' ),
		'reports'       => array( 'Reports', 'page-templates/reports.php' ),
		'settings'      => array( 'Course Settings', 'page-templates/settings.php' ),
	);
	$dashboard_id = 0;
	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		$page_id  = $existing instanceof WP_Post ? $existing->ID : 0;
		if ( ! $page_id ) {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page[0],
					'post_name'    => $slug,
					'post_content' => '',
				)
			);
		}
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', $page[1] );
			if ( 'dashboard' === $slug ) {
				$dashboard_id = (int) $page_id;
			}
		}
	}

	if ( $dashboard_id && ( 'page' !== get_option( 'show_on_front' ) || ! absint( get_option( 'page_on_front' ) ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $dashboard_id );
	}
	if ( ! get_option( 'cu_portal_options' ) ) {
		update_option( 'cu_portal_options', cu_portal_default_settings(), false );
	}
	if ( ! get_option( 'cu_portal_demo_seeded' ) ) {
		update_option( 'cu_portal_seed_on_init', 1, false );
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'cu_portal_install_pages' );

/* ------------------------------------------------------------------------- */
/* Reversible sample content for previewing the theme                         */
/* ------------------------------------------------------------------------- */

function cu_portal_seed_demo_content() {
	if ( get_option( 'cu_portal_demo_seeded' ) ) {
		return;
	}
	$roster = array(
		'Anika Tasnim', 'Rakibul Hasan', 'Sadia Afrin', 'Tanvir Ahmed', 'Nusrat Jahan', 'Mahmudul Karim',
		'Farhana Akter', 'Shahriar Kabir', 'Ishrat Amin', 'Abdullah Al Mamun', 'Tahmina Rahman', 'Sabbir Hossain',
		'Rifat Chowdhury', 'Lamia Sultana', 'Imran Kabir', 'Sharmin Akhter', 'Jubayer Islam', 'Mithila Das',
		'Arif Mahmud', 'Sumaiya Noor', 'Nazmul Haque', 'Pronay Biswas', 'Ayesha Siddiqua', 'Touhidul Islam',
		'Raiyan Kabir', 'Farhana Yeasmin', 'Shuvo Roy', 'Tasnim Binte Karim',
	);
	$students = array();
	foreach ( $roster as $index => $name ) {
		$existing = get_page_by_title( $name, OBJECT, 'cu_student' );
		if ( $existing instanceof WP_Post ) {
			$student_id = $existing->ID;
		} else {
			$student_id = wp_insert_post(
				array(
					'post_type'   => 'cu_student',
					'post_status' => 'publish',
					'post_title'  => $name,
				)
			);
		}
		if ( ! $student_id || is_wp_error( $student_id ) ) {
			continue;
		}
		$first = strtolower( sanitize_title( $name ) );
		$first = str_replace( '-', '.', $first );
		$ability = 0.20 + ( ( ( $index * 17 ) % 73 ) / 100 );
		$student_number = '221030' . str_pad( (string) ( 14 + $index * 3 ), 2, '0', STR_PAD_LEFT );
		update_post_meta( $student_id, 'cu_student_no', $student_number );
		update_post_meta( $student_id, 'cu_email', $first . '@cityuniversity.ac.bd' );
		update_post_meta( $student_id, 'cu_phone', '+880 17' . str_pad( (string) ( 10000000 + ( $index * 37121 ) ), 8, '0', STR_PAD_LEFT ) );
		update_post_meta( $student_id, 'cu_program', ( $index % 5 === 4 ) ? 'B.Sc. in Software Engineering' : 'B.Sc. in CSE' );
		update_post_meta( $student_id, 'cu_batch', ( $index % 3 === 1 ) ? '46th Batch' : '45th Batch' );
		update_post_meta( $student_id, 'cu_section', 'A' );
		update_post_meta( $student_id, 'cu_semester', '6th Semester' );
		update_post_meta( $student_id, 'cu_status', 21 === $index ? 'probation' : ( 26 === $index ? 'withdrawn' : 'active' ) );
		update_post_meta( $student_id, 'cu_cgpa', number_format( 2.10 + ( $ability * 1.85 ), 2, '.', '' ) );
		update_post_meta( $student_id, 'cu_gender', ( $index % 2 === 0 ) ? 'female' : 'male' );
		update_post_meta( $student_id, 'cu_blood_group', array( 'A+', 'B+', 'O+', 'AB+', 'B-', 'O-' )[ $index % 6 ] );
		update_post_meta( $student_id, 'cu_address', array( 'Mirpur, Dhaka', 'Uttara, Dhaka', 'Dhanmondi, Dhaka', 'Savar, Dhaka', 'Mohammadpur, Dhaka', 'Gazipur' )[ $index % 6 ] );
		update_post_meta( $student_id, 'cu_guardian_name', 'Guardian of ' . strtok( $name, ' ' ) );
		update_post_meta( $student_id, 'cu_guardian_phone', '+880 18' . str_pad( (string) ( 13000000 + ( $index * 28471 ) ), 8, '0', STR_PAD_LEFT ) );
		update_post_meta( $student_id, 'cu_notes', 21 === $index ? __( 'Academic probation — requires weekly counselling and monitored attendance.', 'cityu-teacher-portal' ) : '' );
		$students[] = array( 'id' => (int) $student_id, 'ability' => $ability, 'index' => $index, 'name' => $name );
	}

	$assignment_definitions = array(
		array( 'SRS Document for a Campus Management System', 'assignment', 100, -30, 'Prepare a complete Software Requirement Specification. Include functional requirements, use-case diagrams for six actors and a data-flow diagram.' ),
		array( 'UML Modelling — Use Case, Class & Sequence Diagrams', 'lab_task', 50, -22, 'Model the online exam scheduling module using StarUML or draw.io. Submit the PDF and source project.' ),
		array( 'Agile Sprint Plan & Product Backlog', 'project', 100, -14, 'Create a prioritised product backlog of 25 user stories and plan two sprints with story points and acceptance criteria.' ),
		array( 'Unit Test Suite for the Student Service Layer', 'lab_task', 60, -4, 'Write a Jest suite with at least 80% branch coverage and include a coverage report.' ),
		array( 'Term Project Milestone 1 — Prototype & Demo', 'project', 150, 9, 'Deliver a working prototype with authentication, one CRUD module and a deployed staging link.' ),
	);
	$assignments = array();
	foreach ( $assignment_definitions as $assignment_index => $definition ) {
		$due = wp_date( 'Y-m-d\TH:i', current_time( 'timestamp', true ) + ( $definition[3] * DAY_IN_SECONDS ) + ( 23 * HOUR_IN_SECONDS ) + ( 59 * MINUTE_IN_SECONDS ) );
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'cu_assignment',
				'post_status'  => 'publish',
				'post_title'   => $definition[0],
				'post_content' => $definition[4],
			)
		);
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, 'cu_type', $definition[1] );
		update_post_meta( $post_id, 'cu_total_marks', $definition[2] );
		update_post_meta( $post_id, 'cu_due', $due );
		update_post_meta( $post_id, 'cu_resources', 'Course template · Starter files · GitHub Classroom' );
		update_post_meta( $post_id, 'cu_published', 1 );
		$grades = array();
		foreach ( $students as $student ) {
			$roll = ( $student['index'] * 7 + $assignment_index * 11 ) % 13;
			$is_past = $definition[3] < 0;
			if ( ! $is_past && $roll < 6 ) {
				$grades[ $student['id'] ] = array( 'status' => 'submitted', 'marks' => '', 'feedback' => '' );
			} elseif ( $is_past && 0 === ( ( $student['index'] + $assignment_index ) % 11 ) ) {
				$grades[ $student['id'] ] = array( 'status' => 'not_submitted', 'marks' => '', 'feedback' => '' );
			} else {
				$late = $is_past && $roll > 9;
				$raw_score = 0.30 + ( $student['ability'] * 0.64 ) + ( $late ? -0.05 : 0 );
				$marks = max( (int) round( $definition[2] * 0.28 ), min( $definition[2], (int) round( $definition[2] * $raw_score ) ) );
				$grades[ $student['id'] ] = array(
					'status'   => $is_past ? 'graded' : 'submitted',
					'marks'    => $is_past ? $marks : '',
					'feedback' => $is_past ? __( 'Good work. Review the rubric notes and clarify edge cases in the revision.', 'cityu-teacher-portal' ) : '',
				);
			}
		}
		update_post_meta( $post_id, 'cu_grades', $grades );
		$assignments[] = $post_id;
	}

	$exam_definitions = array(
		array( 'Class Test 1 — SDLC & Requirements', 'coursework', 30, -28 ),
		array( 'Midterm Examination', 'midterm', 100, -12 ),
		array( 'Class Test 2 — Design & Testing', 'coursework', 30, -2 ),
		array( 'Final Examination', 'final', 100, 21 ),
	);
	foreach ( $exam_definitions as $exam_index => $definition ) {
		$date = wp_date( 'Y-m-d', current_time( 'timestamp', true ) + ( $definition[3] * DAY_IN_SECONDS ) );
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'cu_exam',
				'post_status' => 'publish',
				'post_title'  => $definition[0],
			)
		);
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, 'cu_component', $definition[1] );
		update_post_meta( $post_id, 'cu_total_marks', $definition[2] );
		update_post_meta( $post_id, 'cu_date', $date );
		update_post_meta( $post_id, 'cu_room', 'Room 402' );
		update_post_meta( $post_id, 'cu_published', $definition[3] < 0 ? 1 : 0 );
		$marks = array();
		if ( $definition[3] < 0 ) {
			foreach ( $students as $student ) {
				$score_ratio = 0.22 + ( $student['ability'] * 0.73 ) + ( ( ( $student['index'] + $exam_index ) % 5 ) - 2 ) * 0.018;
				$score = max( 0, min( $definition[2], (int) round( $definition[2] * $score_ratio ) ) );
				$marks[ $student['id'] ] = array( 'marks' => $score, 'remark' => $score / $definition[2] < 0.4 ? __( 'Consultation recommended before the final exam.', 'cityu-teacher-portal' ) : '' );
			}
		}
		update_post_meta( $post_id, 'cu_marks', $marks );
	}

	for ( $session_index = 0; $session_index < 15; ++$session_index ) {
		$is_future = $session_index >= 12;
		$offset = $is_future ? ( 2 + ( ( $session_index - 12 ) * 2 ) ) : ( -30 + ( $session_index * 2 ) );
		$date = wp_date( 'Y-m-d', current_time( 'timestamp', true ) + ( $offset * DAY_IN_SECONDS ) );
		$topics = array(
			'Introduction to Software Development Life Cycle',
			'Requirement Gathering & Stakeholder Analysis',
			'Writing Software Requirement Specification (SRS)',
			'UML Diagrams — Use Case & Class Diagrams',
			'Agile vs Waterfall: Choosing a Process Model',
			'Scrum Ceremonies, Sprints and Velocity',
			'Git Branching Strategies & Pull Requests',
			'Software Design Patterns — Creational',
			'Software Testing Fundamentals & Test Cases',
			'Unit Testing with JUnit and Jest',
			'Database Design, ER Diagram & Normalisation',
			'REST API Design Principles',
			'Software Project Estimation',
			'Deployment, CI/CD Pipelines & DevOps Basics',
			'Project Sprint Review & Viva Preparation',
		);
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'cu_session',
				'post_status'  => 'publish',
				'post_title'   => $topics[ $session_index ],
				'post_content' => $is_future ? '' : __( 'Class discussion, examples and a short in-class exercise.', 'cityu-teacher-portal' ),
			)
		);
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, 'cu_date', $date );
		update_post_meta( $post_id, 'cu_start_time', ( $session_index % 2 ) ? '11:40' : '10:00' );
		update_post_meta( $post_id, 'cu_end_time', ( $session_index % 2 ) ? '13:10' : '11:30' );
		update_post_meta( $post_id, 'cu_type', ( $session_index % 4 === 3 ) ? 'lab' : 'lecture' );
		update_post_meta( $post_id, 'cu_status', $is_future ? 'scheduled' : 'completed' );
		update_post_meta( $post_id, 'cu_room', ( $session_index % 4 === 3 ) ? 'Computer Lab 2' : 'Room 402' );
		$records = array();
		if ( ! $is_future ) {
			foreach ( $students as $student ) {
				$roll = ( $student['index'] * 7 + $session_index * 3 ) % 20;
				$status = $roll < 2 ? 'absent' : ( $roll < 5 ? 'late' : ( 5 === $roll ? 'excused' : 'present' ) );
				$records[ $student['id'] ] = array( 'status' => $status, 'remark' => ( 'absent' === $status && 0 === $roll ) ? __( 'No prior notice', 'cityu-teacher-portal' ) : '' );
			}
		}
		update_post_meta( $post_id, 'cu_records', $records );
	}

	$notices = array(
		array( 'Term Project Milestone 1 deadline extended', 'The prototype deadline is extended to next Thursday. Submit the repository URL, staging link and a three-minute demo video.', 'assignment', 1 ),
		array( 'Final Examination routine published', 'Final examination will be held in Room 402. Bring your student ID card; calculators are allowed.', 'exam', 1 ),
		array( 'Midterm marks published', 'Midterm scripts have been graded. Submit a re-count request to the department office within three working days.', 'general', 0 ),
		array( 'Attendance below 70% requires immediate attention', 'Students below the attendance threshold should meet the course teacher during consultation hours this week.', 'urgent', 0 ),
		array( 'Guest lecture: Career in Software Engineering', 'Alumni from the local software industry will discuss engineering careers, interview preparation and internships.', 'event', 0 ),
	);
	foreach ( $notices as $notice ) {
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'cu_announcement',
				'post_status'  => 'publish',
				'post_title'   => $notice[0],
				'post_content' => $notice[1],
			)
		);
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'cu_category', $notice[2] );
			update_post_meta( $post_id, 'cu_pinned', $notice[3] );
			update_post_meta( $post_id, 'cu_audience', 'all' );
		}
	}
	update_option( 'cu_portal_demo_seeded', 1, false );
}

function cu_portal_seed_on_init() {
	if ( get_option( 'cu_portal_seed_on_init' ) && ! get_option( 'cu_portal_demo_seeded' ) ) {
		delete_option( 'cu_portal_seed_on_init' );
		cu_portal_seed_demo_content();
	}
}
add_action( 'init', 'cu_portal_seed_on_init', 20 );

function cu_portal_heading( $eyebrow, $title, $description = '', $icon = 'dashboard', $actions = '' ) {
	$symbols = array( 'dashboard' => '▦', 'students' => '♙', 'attendance' => '▦', 'assignments' => '▤', 'marks' => '✧', 'results' => '▥', 'announcements' => '◂', 'reports' => '▧', 'settings' => '⚙', 'calendar' => '▦', 'award' => '✧', 'alert' => '!' );
	$symbol = isset( $symbols[ $icon ] ) ? $symbols[ $icon ] : '•';
	echo '<header class="cu-page-heading"><div class="cu-heading-main"><span class="cu-heading-icon" aria-hidden="true">' . esc_html( $symbol ) . '</span><div><span class="cu-eyebrow">' . esc_html( $eyebrow ) . '</span><h1>' . esc_html( $title ) . '</h1>';
	if ( $description ) {
		echo '<p>' . esc_html( $description ) . '</p>';
	}
	echo '</div></div>';
	if ( $actions ) {
		$allowed_actions = wp_kses_allowed_html( 'post' );
		$allowed_actions['button'] = array( 'class' => true, 'type' => true, 'data-cu-export' => true, 'data-filename' => true, 'data-cu-print' => true );
		echo '<div class="cu-page-actions">' . wp_kses( $actions, $allowed_actions ) . '</div>';
	}
	echo '</header>';
}

function cu_portal_stat_card( $label, $value, $icon, $hint = '', $progress = null, $tone = 'brand', $footer = '' ) {
	$symbols = array( 'users' => '♙', 'calendar' => '▦', 'award' => '✧', 'clipboard' => '▤', 'alert' => '!', 'chart' => '▥', 'check' => '✓', 'clock' => '◷' );
	$symbol = isset( $symbols[ $icon ] ) ? $symbols[ $icon ] : '•';
	echo '<article class="cu-stat-card"><div class="cu-stat-top"><span class="cu-stat-icon">' . esc_html( $symbol ) . '</span>';
	if ( $hint ) {
		echo '<span class="cu-stat-hint">' . esc_html( $hint ) . '</span>';
	}
	echo '</div><p class="cu-stat-label">' . esc_html( $label ) . '</p><div class="cu-stat-value">' . wp_kses_post( $value ) . '</div>';
	if ( null !== $progress ) {
		echo cu_portal_progress( $progress, $tone );
	}
	if ( $footer ) {
		echo '<div class="cu-stat-foot">' . wp_kses_post( $footer ) . '</div>';
	}
	echo '</article>';
}

function cu_portal_card_heading( $title, $subtitle = '', $icon = 'dashboard', $action = '' ) {
	$symbols = array( 'dashboard' => '▦', 'students' => '♙', 'attendance' => '▦', 'assignments' => '▤', 'marks' => '✧', 'results' => '▥', 'announcements' => '◂', 'reports' => '▧', 'settings' => '⚙', 'calendar' => '▦', 'award' => '✧', 'alert' => '!', 'activity' => '↻', 'file' => '▧', 'clock' => '◷', 'target' => '◎' );
	$symbol = isset( $symbols[ $icon ] ) ? $symbols[ $icon ] : '•';
	echo '<div class="cu-card-head"><div class="cu-card-title"><span class="cu-card-title-icon" aria-hidden="true">' . esc_html( $symbol ) . '</span><div><h2>' . esc_html( $title ) . '</h2>';
	if ( $subtitle ) {
		echo '<p>' . esc_html( $subtitle ) . '</p>';
	}
	echo '</div></div>';
	if ( $action ) {
		echo '<div class="cu-card-head-action">' . wp_kses_post( $action ) . '</div>';
	}
	echo '</div>';
}

function cu_portal_date( $value, $format = 'd M Y' ) {
	if ( ! $value ) {
		return '—';
	}
	$timestamp = strtotime( (string) $value );
	return false === $timestamp ? '—' : wp_date( $format, $timestamp );
}

function cu_portal_day_delta( $value ) {
	$timestamp = $value ? strtotime( (string) $value ) : false;
	if ( false === $timestamp ) {
		return null;
	}
	return (int) floor( ( $timestamp - current_time( 'timestamp', true ) ) / DAY_IN_SECONDS );
}

function cu_portal_category_badge( $category ) {
	$labels = array( 'general' => 'General', 'assignment' => 'Assignment', 'exam' => 'Examination', 'urgent' => 'Urgent', 'event' => 'Event', 'project' => 'Project', 'lab_task' => 'Lab task', 'presentation' => 'Presentation', 'lecture' => 'Lecture', 'lab' => 'Lab', 'tutorial' => 'Tutorial', 'quiz' => 'Quiz' );
	$tone = in_array( $category, array( 'urgent', 'not_submitted', 'absent' ), true ) ? 'danger' : ( in_array( $category, array( 'assignment', 'event', 'project', 'quiz' ), true ) ? 'warning' : ( in_array( $category, array( 'exam', 'lab', 'tutorial' ), true ) ? 'muted' : 'red' ) );
	$label = isset( $labels[ $category ] ) ? $labels[ $category ] : ucwords( str_replace( '_', ' ', $category ) );
	return '<span class="cu-pill cu-pill-' . esc_attr( $tone ) . '">' . esc_html( $label ) . '</span>';
}
