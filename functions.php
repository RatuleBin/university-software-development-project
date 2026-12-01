<?php
/**
 * Northstar University department management theme setup and data API.
 *
 * @package Northstar_Departments
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function northstar_departments_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'northstar_departments_setup' );

function northstar_departments_register_type() {
	register_post_type(
		'university_department',
		array(
			'labels' => array(
				'name'          => 'Departments',
				'singular_name' => 'Department',
				'add_new_item'  => 'Add department',
				'edit_item'     => 'Edit department',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-building',
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'northstar_departments_register_type' );

function northstar_departments_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'northstar-department-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'northstar-departments', get_stylesheet_uri(), array( 'northstar-department-fonts' ), $version );
	wp_enqueue_script( 'northstar-departments', get_template_directory_uri() . '/app.js', array(), $version, true );
	wp_add_inline_script(
		'northstar-departments',
		'window.UniDeptConfig = ' . wp_json_encode(
			array(
				'apiUrl'    => esc_url_raw( rest_url( 'northstar/v1/departments' ) ),
				'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'canManage' => current_user_can( 'edit_posts' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'northstar_departments_assets' );

function northstar_departments_register_routes() {
	register_rest_route(
		'northstar/v1',
		'/departments',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'northstar_departments_list',
				'permission_callback' => 'northstar_departments_can_manage',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'northstar_departments_create',
				'permission_callback' => 'northstar_departments_can_manage',
			),
		)
	);
	register_rest_route(
		'northstar/v1',
		'/departments/(?P<id>\d+)',
		array(
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => 'northstar_departments_update',
				'permission_callback' => 'northstar_departments_can_manage',
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => 'northstar_departments_delete',
				'permission_callback' => 'northstar_departments_can_manage',
			),
		)
	);
}
add_action( 'rest_api_init', 'northstar_departments_register_routes' );

function northstar_departments_can_manage() {
	return current_user_can( 'edit_posts' );
}

function northstar_department_record( $post ) {
	return array(
		'id'       => (int) $post->ID,
		'code'     => (string) get_post_meta( $post->ID, '_northstar_code', true ),
		'name'     => get_the_title( $post ),
		'school'   => (string) get_post_meta( $post->ID, '_northstar_school', true ),
		'dean'     => (string) get_post_meta( $post->ID, '_northstar_dean', true ),
		'faculty'  => (int) get_post_meta( $post->ID, '_northstar_faculty', true ),
		'programs' => (int) get_post_meta( $post->ID, '_northstar_programs', true ),
		'budget'   => (float) get_post_meta( $post->ID, '_northstar_budget', true ),
		'status'   => (string) get_post_meta( $post->ID, '_northstar_status', true ),
		'email'    => (string) get_post_meta( $post->ID, '_northstar_email', true ),
		'office'   => (string) get_post_meta( $post->ID, '_northstar_office', true ),
	);
}

function northstar_departments_list() {
	$posts = get_posts(
		array(
			'post_type'      => 'university_department',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	return rest_ensure_response( array_map( 'northstar_department_record', $posts ) );
}

function northstar_departments_validate( $request, $exclude_id = 0 ) {
	$name     = sanitize_text_field( $request->get_param( 'name' ) );
	$code     = strtoupper( sanitize_text_field( $request->get_param( 'code' ) ) );
	$school   = sanitize_text_field( $request->get_param( 'school' ) );
	$dean     = sanitize_text_field( $request->get_param( 'dean' ) );
	$faculty  = absint( $request->get_param( 'faculty' ) );
	$programs = absint( $request->get_param( 'programs' ) );
	$budget   = (float) $request->get_param( 'budget' );
	$status   = sanitize_text_field( $request->get_param( 'status' ) );
	$email    = sanitize_email( $request->get_param( 'email' ) );
	$office   = sanitize_text_field( $request->get_param( 'office' ) );
	if ( '' === $name || '' === $code || '' === $school || '' === $dean ) {
		return new WP_Error( 'northstar_required_fields', 'Department name, code, school, and dean/chair are required.', array( 'status' => 400 ) );
	}
	if ( ! in_array( $status, array( 'Active', 'Review', 'Paused' ), true ) || $budget < 0 || ( '' !== $email && ! is_email( $email ) ) ) {
		return new WP_Error( 'northstar_invalid_fields', 'Check the department status, budget, or contact email.', array( 'status' => 400 ) );
	}
	$duplicates = get_posts(
		array(
			'post_type'      => 'university_department',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 1,
			'post__not_in'   => $exclude_id ? array( $exclude_id ) : array(),
			'meta_key'       => '_northstar_code',
			'meta_value'     => $code,
		)
	);
	if ( $duplicates ) {
		return new WP_Error( 'northstar_duplicate_code', 'That department code is already in use.', array( 'status' => 409 ) );
	}
	return compact( 'name', 'code', 'school', 'dean', 'faculty', 'programs', 'budget', 'status', 'email', 'office' );
}

function northstar_departments_save( $record, $post_id = 0 ) {
	$post = array(
		'post_type'   => 'university_department',
		'post_status' => 'publish',
		'post_title'  => $record['name'],
	);
	if ( $post_id ) {
		$post['ID'] = $post_id;
	}
	$saved_id = wp_insert_post( $post, true );
	if ( is_wp_error( $saved_id ) ) {
		return $saved_id;
	}
	foreach ( array( 'code', 'school', 'dean', 'faculty', 'programs', 'budget', 'status', 'email', 'office' ) as $field ) {
		update_post_meta( $saved_id, '_northstar_' . $field, $record[ $field ] );
	}
	return rest_ensure_response( northstar_department_record( get_post( $saved_id ) ) );
}

function northstar_departments_create( WP_REST_Request $request ) {
	$record = northstar_departments_validate( $request );
	return is_wp_error( $record ) ? $record : northstar_departments_save( $record );
}

function northstar_departments_update( WP_REST_Request $request ) {
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'university_department' !== $post->post_type ) {
		return new WP_Error( 'northstar_not_found', 'Department record not found.', array( 'status' => 404 ) );
	}
	$record = northstar_departments_validate( $request, $post->ID );
	return is_wp_error( $record ) ? $record : northstar_departments_save( $record, $post->ID );
}

function northstar_departments_delete( WP_REST_Request $request ) {
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'university_department' !== $post->post_type ) {
		return new WP_Error( 'northstar_not_found', 'Department record not found.', array( 'status' => 404 ) );
	}
	wp_delete_post( $post->ID, true );
	return rest_ensure_response( array( 'deleted' => true ) );
}
