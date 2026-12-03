<?php
/**
 * City University academic records theme setup and restricted records API.
 *
 * @package City_University_Academic_Management
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cityu_academic_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'custom-logo', array( 'height' => 72, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'cityu_academic_setup' );

function cityu_academic_register_post_type() {
	register_post_type(
		'cityu_academic_record',
		array(
			'labels' => array( 'name' => 'Academic records', 'singular_name' => 'Academic record' ),
			'public' => false,
			'show_ui' => true,
			'show_in_rest' => false,
			'show_in_menu' => true,
			'menu_icon' => 'dashicons-welcome-learn-more',
			'supports' => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap' => true,
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'cityu_academic_register_post_type' );

function cityu_academic_enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'cityu-academic-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'cityu-academic-theme', get_stylesheet_uri(), array( 'cityu-academic-fonts' ), $version );
	wp_enqueue_script( 'cityu-academic-app', get_template_directory_uri() . '/app.js', array(), $version, true );
	wp_add_inline_script(
		'cityu-academic-app',
		'window.UniDeptConfig = ' . wp_json_encode(
			array(
				'apiUrl' => esc_url_raw( rest_url( 'cityu/v1/records' ) ),
				'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'canManage' => current_user_can( 'edit_others_posts' ),
				'logoUrl' => get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : '',
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'cityu_academic_enqueue_assets' );

function cityu_academic_can_manage() {
	return current_user_can( 'edit_others_posts' );
}

function cityu_academic_register_routes() {
	$entities = '(?P<entity>students|teachers|courses)';
	register_rest_route(
		'cityu/v1',
		'/records/' . $entities,
		array(
			array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_academic_list', 'permission_callback' => 'cityu_academic_can_manage' ),
			array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_academic_create', 'permission_callback' => 'cityu_academic_can_manage' ),
		)
	);
	register_rest_route(
		'cityu/v1',
		'/records/' . $entities . '/(?P<id>\d+)',
		array(
			array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => 'cityu_academic_update', 'permission_callback' => 'cityu_academic_can_manage' ),
			array( 'methods' => WP_REST_Server::DELETABLE, 'callback' => 'cityu_academic_delete', 'permission_callback' => 'cityu_academic_can_manage' ),
		)
	);
}
add_action( 'rest_api_init', 'cityu_academic_register_routes' );

function cityu_academic_fields( $entity ) {
	$fields = array(
		'students' => array( 'studentId', 'name', 'email', 'department', 'program', 'year', 'status' ),
		'teachers' => array( 'employeeId', 'name', 'email', 'department', 'designation', 'courses', 'status' ),
		'courses' => array( 'courseCode', 'title', 'department', 'instructor', 'credits', 'semester', 'capacity', 'status' ),
	);
	return isset( $fields[ $entity ] ) ? $fields[ $entity ] : array();
}

function cityu_academic_record_data( $post, $entity ) {
	$record = array( 'id' => (int) $post->ID );
	foreach ( cityu_academic_fields( $entity ) as $field ) {
		$value = get_post_meta( $post->ID, '_cityu_' . $entity . '_' . $field, true );
		if ( in_array( $field, array( 'year', 'credits', 'capacity' ), true ) ) {
			$value = '' === $value ? '' : (int) $value;
		}
		$record[ $field ] = $value;
	}
	return $record;
}

function cityu_academic_list( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] );
	$posts = get_posts(
		array(
			'post_type' => 'cityu_academic_record',
			'post_status' => array( 'publish', 'private' ),
			'posts_per_page' => 500,
			'orderby' => 'title',
			'order' => 'ASC',
			'meta_key' => '_cityu_entity',
			'meta_value' => $entity,
		)
	);
	return rest_ensure_response( array_map( function( $post ) use ( $entity ) { return cityu_academic_record_data( $post, $entity ); }, $posts ) );
}

function cityu_academic_validate( WP_REST_Request $request, $entity, $exclude_id = 0 ) {
	$allowed_statuses = array(
		'students' => array( 'Enrolled', 'On leave', 'Graduated' ),
		'teachers' => array( 'Active', 'On leave', 'Inactive' ),
		'courses' => array( 'Open', 'In progress', 'Completed', 'Draft' ),
	);
	$numeric_fields = array( 'year', 'credits', 'capacity' );
	$record = array();
	foreach ( cityu_academic_fields( $entity ) as $field ) {
		$value = $request->get_param( $field );
		if ( 'email' === $field ) {
			$value = sanitize_email( $value );
		} elseif ( in_array( $field, $numeric_fields, true ) ) {
			$value = absint( $value );
		} else {
			$value = sanitize_text_field( $value );
		}
		$record[ $field ] = $value;
	}
	$required = array(
		'students' => array( 'studentId', 'name', 'email', 'department', 'program' ),
		'teachers' => array( 'employeeId', 'name', 'email', 'department', 'designation' ),
		'courses' => array( 'courseCode', 'title', 'department', 'instructor', 'semester' ),
	);
	foreach ( $required[ $entity ] as $field ) {
		if ( empty( $record[ $field ] ) ) {
			return new WP_Error( 'cityu_required_field', 'Please complete all required fields.', array( 'status' => 400 ) );
		}
	}
	if ( in_array( $entity, array( 'students', 'teachers' ), true ) && ! is_email( isset( $record['email'] ) ? $record['email'] : '' ) ) {
		return new WP_Error( 'cityu_invalid_email', 'Please enter a valid university email address.', array( 'status' => 400 ) );
	}
	if ( ! in_array( $request->get_param( 'status' ), $allowed_statuses[ $entity ], true ) ) {
		return new WP_Error( 'cityu_invalid_status', 'Please choose a valid record status.', array( 'status' => 400 ) );
	}
	if ( 'students' === $entity && ( $record['year'] < 1 || $record['year'] > 12 ) ) {
		return new WP_Error( 'cityu_invalid_year', 'Study year must be between 1 and 12.', array( 'status' => 400 ) );
	}
	if ( 'courses' === $entity && ( $record['credits'] < 1 || $record['credits'] > 12 ) ) {
		return new WP_Error( 'cityu_invalid_credits', 'Course credits must be between 1 and 12.', array( 'status' => 400 ) );
	}
	$identifiers = array( 'students' => 'studentId', 'teachers' => 'employeeId', 'courses' => 'courseCode' );
	$identifier  = $identifiers[ $entity ];
	$duplicates = get_posts(
		array(
			'post_type' => 'cityu_academic_record',
			'post_status' => array( 'publish', 'private', 'draft' ),
			'posts_per_page' => 1,
			'post__not_in' => $exclude_id ? array( $exclude_id ) : array(),
			'meta_query' => array(
				'relation' => 'AND',
				array( 'key' => '_cityu_entity', 'value' => $entity ),
				array( 'key' => '_cityu_' . $entity . '_' . $identifier, 'value' => $record[ $identifier ] ),
			),
		)
	);
	if ( $duplicates ) {
		return new WP_Error( 'cityu_duplicate_identifier', 'That ID or course code is already in use.', array( 'status' => 409 ) );
	}
	return $record;
}

function cityu_academic_save( $record, $entity, $post_id = 0 ) {
	$title_field = 'courses' === $entity ? 'title' : 'name';
	$post = array( 'post_type' => 'cityu_academic_record', 'post_status' => 'private', 'post_title' => $record[ $title_field ] );
	if ( $post_id ) { $post['ID'] = $post_id; }
	$saved_id = wp_insert_post( $post, true );
	if ( is_wp_error( $saved_id ) ) { return $saved_id; }
	update_post_meta( $saved_id, '_cityu_entity', $entity );
	foreach ( $record as $field => $value ) {
		update_post_meta( $saved_id, '_cityu_' . $entity . '_' . $field, $value );
	}
	return rest_ensure_response( cityu_academic_record_data( get_post( $saved_id ), $entity ) );
}

function cityu_academic_create( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] );
	$record = cityu_academic_validate( $request, $entity );
	return is_wp_error( $record ) ? $record : cityu_academic_save( $record, $entity );
}

function cityu_academic_update( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] );
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_academic_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) {
		return new WP_Error( 'cityu_record_not_found', 'Academic record not found.', array( 'status' => 404 ) );
	}
	$record = cityu_academic_validate( $request, $entity, $post->ID );
	return is_wp_error( $record ) ? $record : cityu_academic_save( $record, $entity, $post->ID );
}

function cityu_academic_delete( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] );
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_academic_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) {
		return new WP_Error( 'cityu_record_not_found', 'Academic record not found.', array( 'status' => 404 ) );
	}
	wp_delete_post( $post->ID, true );
	return rest_ensure_response( array( 'deleted' => true ) );
}
