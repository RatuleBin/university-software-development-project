<?php
/**
 * CampusFlow student management theme setup and REST API.
 *
 * @package CampusFlow
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function campusflow_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'campusflow_setup' );

function campusflow_register_student_type() {
	register_post_type(
		'campusflow_student',
		array(
			'labels' => array(
				'name'          => 'Students',
				'singular_name' => 'Student',
				'add_new_item'  => 'Add student record',
				'edit_item'     => 'Edit student record',
			),
			'public'             => false,
			'show_ui'            => true,
			'show_in_rest'       => true,
			'show_in_menu'       => true,
			'menu_icon'          => 'dashicons-welcome-learn-more',
			'supports'           => array( 'title' ),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'campusflow_register_student_type' );

function campusflow_enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'campusflow-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'campusflow-theme', get_stylesheet_uri(), array( 'campusflow-fonts' ), $version );
	wp_enqueue_script( 'campusflow-app', get_template_directory_uri() . '/app.js', array(), $version, true );
	wp_add_inline_script(
		'campusflow-app',
		'window.CampusFlowConfig = ' . wp_json_encode(
			array(
				'apiUrl'     => esc_url_raw( rest_url( 'campusflow/v1/students' ) ),
				'nonce'      => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'canManage'  => current_user_can( 'edit_posts' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'campusflow_enqueue_assets' );

function campusflow_register_rest_routes() {
	register_rest_route(
		'campusflow/v1',
		'/students',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'campusflow_get_students',
				'permission_callback' => 'campusflow_can_manage_students',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'campusflow_create_student',
				'permission_callback' => 'campusflow_can_manage_students',
			),
		)
	);
	register_rest_route(
		'campusflow/v1',
		'/students/(?P<id>\d+)',
		array(
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => 'campusflow_update_student',
				'permission_callback' => 'campusflow_can_manage_students',
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => 'campusflow_delete_student',
				'permission_callback' => 'campusflow_can_manage_students',
			),
		)
	);
}
add_action( 'rest_api_init', 'campusflow_register_rest_routes' );

function campusflow_can_manage_students() {
	return current_user_can( 'edit_posts' );
}

function campusflow_student_payload( $post ) {
	return array(
		'id'        => (int) $post->ID,
		'studentId' => (string) get_post_meta( $post->ID, '_campusflow_student_id', true ),
		'name'      => (string) get_the_title( $post ),
		'email'     => (string) get_post_meta( $post->ID, '_campusflow_email', true ),
		'program'   => (string) get_post_meta( $post->ID, '_campusflow_program', true ),
		'year'      => (int) get_post_meta( $post->ID, '_campusflow_year', true ),
		'status'    => (string) get_post_meta( $post->ID, '_campusflow_status', true ),
		'gpa'       => (float) get_post_meta( $post->ID, '_campusflow_gpa', true ),
	);
}

function campusflow_get_students() {
	$posts = get_posts(
		array(
			'post_type'      => 'campusflow_student',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	return rest_ensure_response( array_map( 'campusflow_student_payload', $posts ) );
}

function campusflow_validate_student( $request, $post_id = 0 ) {
	$name       = sanitize_text_field( $request->get_param( 'name' ) );
	$student_id = sanitize_text_field( $request->get_param( 'studentId' ) );
	$email      = sanitize_email( $request->get_param( 'email' ) );
	$program    = sanitize_text_field( $request->get_param( 'program' ) );
	$year       = absint( $request->get_param( 'year' ) );
	$status     = sanitize_text_field( $request->get_param( 'status' ) );
	$gpa        = (float) $request->get_param( 'gpa' );
	$statuses   = array( 'Active', 'At risk', 'On leave' );
	if ( '' === $name || '' === $student_id || ! is_email( $email ) ) {
		return new WP_Error( 'campusflow_invalid_student', 'Enter a student name, ID, and valid email address.', array( 'status' => 400 ) );
	}
	if ( $year < 1 || $year > 8 || ! in_array( $status, $statuses, true ) || $gpa < 0 || $gpa > 4 ) {
		return new WP_Error( 'campusflow_invalid_details', 'Check the year, student status, and GPA values.', array( 'status' => 400 ) );
	}
	$duplicates = get_posts(
		array(
			'post_type'      => 'campusflow_student',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 1,
			'post__not_in'   => $post_id ? array( $post_id ) : array(),
			'meta_key'       => '_campusflow_student_id',
			'meta_value'     => $student_id,
		)
	);
	if ( $duplicates ) {
		return new WP_Error( 'campusflow_duplicate_id', 'That student ID is already in use.', array( 'status' => 409 ) );
	}
	return array(
		'name'      => $name,
		'studentId' => $student_id,
		'email'     => $email,
		'program'   => $program,
		'year'      => $year,
		'status'    => $status,
		'gpa'       => round( $gpa, 2 ),
	);
}

function campusflow_save_student( $student, $post_id = 0 ) {
	$post_data = array(
		'post_type'   => 'campusflow_student',
		'post_status' => 'publish',
		'post_title'  => $student['name'],
	);
	if ( $post_id ) {
		$post_data['ID'] = $post_id;
	}
	$saved_id = wp_insert_post( $post_data, true );
	if ( is_wp_error( $saved_id ) ) {
		return $saved_id;
	}
	update_post_meta( $saved_id, '_campusflow_student_id', $student['studentId'] );
	update_post_meta( $saved_id, '_campusflow_email', $student['email'] );
	update_post_meta( $saved_id, '_campusflow_program', $student['program'] );
	update_post_meta( $saved_id, '_campusflow_year', $student['year'] );
	update_post_meta( $saved_id, '_campusflow_status', $student['status'] );
	update_post_meta( $saved_id, '_campusflow_gpa', $student['gpa'] );
	return rest_ensure_response( campusflow_student_payload( get_post( $saved_id ) ) );
}

function campusflow_create_student( WP_REST_Request $request ) {
	$student = campusflow_validate_student( $request );
	if ( is_wp_error( $student ) ) {
		return $student;
	}
	return campusflow_save_student( $student );
}

function campusflow_update_student( WP_REST_Request $request ) {
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'campusflow_student' !== $post->post_type ) {
		return new WP_Error( 'campusflow_not_found', 'Student record not found.', array( 'status' => 404 ) );
	}
	$student = campusflow_validate_student( $request, $post->ID );
	if ( is_wp_error( $student ) ) {
		return $student;
	}
	return campusflow_save_student( $student, $post->ID );
}

function campusflow_delete_student( WP_REST_Request $request ) {
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'campusflow_student' !== $post->post_type ) {
		return new WP_Error( 'campusflow_not_found', 'Student record not found.', array( 'status' => 404 ) );
	}
	wp_delete_post( $post->ID, true );
	return rest_ensure_response( array( 'deleted' => true ) );
}
