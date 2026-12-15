<?php
/**
 * City University Software Development classroom portal.
 *
 * @package City_University_Classroom
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function cityu_classroom_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'custom-logo', array( 'height' => 72, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'cityu_classroom_setup' );

function cityu_classroom_document_title( $parts ) {
	$parts['title'] = 'Software Development Classroom';
	$parts['site'] = 'City University Bangladesh';
	unset( $parts['tagline'] );
	return $parts;
}
add_filter( 'document_title_parts', 'cityu_classroom_document_title', 20 );

function cityu_classroom_register_type() {
	register_post_type( 'cityu_class_record', array(
		'labels' => array( 'name' => 'Classroom records', 'singular_name' => 'Classroom record' ),
		'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'show_in_menu' => true,
		'menu_icon' => 'dashicons-welcome-learn-more', 'supports' => array( 'title' ),
		'capability_type' => 'post', 'map_meta_cap' => true, 'exclude_from_search' => true,
	) );
	cityu_classroom_migrate_record_post_type();
}
function cityu_classroom_migrate_record_post_type() {
	if ( get_option( 'cityu_classroom_record_type_migrated' ) ) { return; }
	global $wpdb;
	$legacy_type = 'cityu_classroom_record';
	$truncated_legacy_type = substr( $legacy_type, 0, 20 );
	$sql = $wpdb->prepare(
		"UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type IN (%s, %s)",
		'cityu_class_record',
		$legacy_type,
		$truncated_legacy_type
	);
	if ( false !== $wpdb->query( $sql ) ) { update_option( 'cityu_classroom_record_type_migrated', 1, false ); }
}
add_action( 'init', 'cityu_classroom_register_type' );

function cityu_classroom_assets() {
	$version = wp_get_theme()->get( 'Version' );
	$style_path = get_theme_file_path( 'style.css' );
	$script_path = get_theme_file_path( 'app.js' );
	if ( file_exists( $style_path ) && file_exists( $script_path ) ) { $version .= '.' . filemtime( $style_path ) . '.' . filemtime( $script_path ); }
	wp_enqueue_style( 'cityu-classroom-fonts', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'cityu-classroom', get_stylesheet_uri(), array( 'cityu-classroom-fonts' ), $version );
	$portal_css = get_theme_file_path( 'assets/portal-ui.css' );
	if ( file_exists( $portal_css ) ) {
		wp_enqueue_style( 'cityu-portal-ui', get_theme_file_uri( 'assets/portal-ui.css' ), array( 'cityu-classroom' ), $version . '.' . filemtime( $portal_css ) );
	}
	wp_enqueue_script( 'cityu-classroom', get_template_directory_uri() . '/app.js', array(), $version, true );
	wp_add_inline_script( 'cityu-classroom', 'window.ClassroomConfig = ' . wp_json_encode( array(
		'apiUrl' => esc_url_raw( rest_url( 'cityu/v1/classroom' ) ),
		'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'canManage' => current_user_can( 'edit_others_posts' ),
		'canParticipate' => current_user_can( 'edit_others_posts' ) || cityu_classroom_is_enrolled(),
		'logoUrl' => get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : get_template_directory_uri() . '/assets/cityu-logo.png',
		'teacherName' => 'Mr Rohim',
		'userName' => is_user_logged_in() ? wp_get_current_user()->display_name : '',
		'isLoggedIn' => is_user_logged_in(),
		'loginUrl' => wp_login_url( home_url( '/' ) ),
		'courseName' => 'Software Development',
		'videoReady' => cityu_classroom_video_configured(),
	) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'cityu_classroom_assets' );

function cityu_classroom_can_manage() { return current_user_can( 'edit_others_posts' ); }
function cityu_classroom_entities() { return '(?P<entity>students|notices|classes|routines|notes|assignments|assessments|grades)'; }
function cityu_classroom_fields( $entity ) {
	$fields = array(
		'students' => array( 'studentId', 'name', 'email', 'program', 'year', 'status' ),
		'notices' => array( 'title', 'message', 'priority', 'postedAt', 'status' ),
		'classes' => array( 'title', 'startsAt', 'description', 'status' ),
		'routines' => array( 'weekday', 'startTime', 'endTime', 'topic', 'modality', 'location', 'status' ),
		'notes' => array( 'title', 'topic', 'description', 'resourceUrl', 'publishedAt', 'status' ),
		'assignments' => array( 'title', 'description', 'dueAt', 'maxMarks', 'resourceUrl', 'status' ),
		'assessments' => array( 'title', 'kind', 'scheduledAt', 'duration', 'maxMarks', 'assessmentUrl', 'questions', 'status' ),
		'grades' => array( 'studentId', 'studentName', 'assessment', 'score', 'maxMarks', 'feedback', 'gradedAt', 'status' ),
	);
	return isset( $fields[ $entity ] ) ? $fields[ $entity ] : array();
}
function cityu_classroom_statuses( $entity ) {
	$statuses = array(
		'students' => array( 'Enrolled', 'On leave', 'Completed' ),
		'notices' => array( 'Published', 'Draft' ),
		'classes' => array( 'Scheduled', 'Live', 'Completed', 'Cancelled' ),
		'routines' => array( 'Scheduled', 'Cancelled' ),
		'notes' => array( 'Published', 'Draft' ),
		'assignments' => array( 'Open', 'Closed', 'Draft' ),
		'assessments' => array( 'Draft', 'Scheduled', 'Open', 'Completed' ),
		'grades' => array( 'Graded', 'Pending review' ),
	);
	return isset( $statuses[ $entity ] ) ? $statuses[ $entity ] : array();
}
function cityu_class_record_data( $post, $entity ) {
	$record = array( 'id' => (int) $post->ID );
	foreach ( cityu_classroom_fields( $entity ) as $field ) {
		$value = get_post_meta( $post->ID, '_cityu_' . $entity . '_' . $field, true );
		if ( in_array( $field, array( 'year', 'maxMarks', 'duration', 'score' ), true ) ) { $value = '' === $value ? '' : (int) $value; }
		$record[ $field ] = $value;
	}
	return $record;
}
function cityu_classroom_is_enrolled() {
	if ( ! is_user_logged_in() ) { return false; }
	$user = wp_get_current_user();
	$matches = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_email', 'value' => $user->user_email ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
	return ! empty( $matches );
}
function cityu_classroom_can_participate() { return cityu_classroom_can_manage() || cityu_classroom_is_enrolled(); }
function cityu_classroom_community_routes() {
	register_rest_route( 'cityu/v1', '/classroom/community/(?P<kind>discussions|questions)', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_community_list', 'permission_callback' => 'cityu_classroom_can_participate' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_community_create', 'permission_callback' => 'cityu_classroom_can_participate' ),
	) );
	register_rest_route( 'cityu/v1', '/classroom/community/(?P<kind>discussions|questions)/(?P<id>\\d+)/replies', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_community_reply', 'permission_callback' => 'cityu_classroom_can_participate' ) );
}
add_action( 'rest_api_init', 'cityu_classroom_community_routes' );
function cityu_classroom_community_data( $post, $kind ) {
	$user = get_user_by( 'id', (int) get_post_meta( $post->ID, '_cityu_author_id', true ) );
	$item = array( 'id' => (int) $post->ID, 'title' => get_post_meta( $post->ID, '_cityu_title', true ), 'message' => get_post_meta( $post->ID, '_cityu_message', true ), 'createdAt' => get_post_meta( $post->ID, '_cityu_created_at', true ), 'author' => get_post_meta( $post->ID, '_cityu_author_name', true ), 'replies' => get_post_meta( $post->ID, '_cityu_replies', true ) ?: array() );
	if ( 'questions' === $kind && ! cityu_classroom_can_manage() && (int) get_post_meta( $post->ID, '_cityu_author_id', true ) !== get_current_user_id() ) { return false; }
	if ( 'questions' === $kind && cityu_classroom_can_manage() ) { $item['studentEmail'] = $user ? $user->user_email : ''; }
	return $item;
}
function cityu_classroom_community_list( WP_REST_Request $request ) {
	$kind = sanitize_key( $request['kind'] );
	$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_kind', 'meta_value' => $kind ) );
	$items = array();
	foreach ( $posts as $post ) { $item = cityu_classroom_community_data( $post, $kind ); if ( $item ) { $items[] = $item; } }
	return rest_ensure_response( $items );
}
function cityu_classroom_community_create( WP_REST_Request $request ) {
	$kind = sanitize_key( $request['kind'] );
	$title = sanitize_text_field( $request->get_param( 'title' ) );
	$message = sanitize_textarea_field( $request->get_param( 'message' ) );
	if ( '' === $title || '' === $message || strlen( $message ) > 5000 || strlen( $title ) > 180 ) { return new WP_Error( 'cityu_community_input', 'Please provide a title and message within the character limits.', array( 'status' => 400 ) ); }
	$user = wp_get_current_user();
	$id = wp_insert_post( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'post_title' => $title ), true );
	if ( is_wp_error( $id ) ) { return $id; }
	update_post_meta( $id, '_cityu_kind', $kind );
	update_post_meta( $id, '_cityu_title', $title );
	update_post_meta( $id, '_cityu_message', $message );
	update_post_meta( $id, '_cityu_author_id', get_current_user_id() );
	update_post_meta( $id, '_cityu_author_name', cityu_classroom_can_manage() ? 'Mr Rohim' : sanitize_text_field( $user->display_name ) );
	update_post_meta( $id, '_cityu_created_at', current_time( 'mysql' ) );
	update_post_meta( $id, '_cityu_replies', array() );
	return rest_ensure_response( cityu_classroom_community_data( get_post( $id ), $kind ) );
}
function cityu_classroom_community_reply( WP_REST_Request $request ) {
	$kind = sanitize_key( $request['kind'] ); $post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_class_record' !== $post->post_type || $kind !== get_post_meta( $post->ID, '_cityu_kind', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom post not found.', array( 'status' => 404 ) ); }
	if ( 'questions' === $kind && ! cityu_classroom_can_manage() && (int) get_post_meta( $post->ID, '_cityu_author_id', true ) !== get_current_user_id() ) { return new WP_Error( 'cityu_forbidden', 'You can only view and reply to your own teacher questions.', array( 'status' => 403 ) ); }
	$message = sanitize_textarea_field( $request->get_param( 'message' ) );
	if ( '' === $message || strlen( $message ) > 3000 ) { return new WP_Error( 'cityu_reply_input', 'Write a reply of up to 3,000 characters.', array( 'status' => 400 ) ); }
	$user = wp_get_current_user(); $replies = get_post_meta( $post->ID, '_cityu_replies', true ); if ( ! is_array( $replies ) ) { $replies = array(); }
	$replies[] = array( 'author' => cityu_classroom_can_manage() ? 'Mr Rohim' : sanitize_text_field( $user->display_name ), 'message' => $message, 'createdAt' => current_time( 'mysql' ) );
	update_post_meta( $post->ID, '_cityu_replies', $replies );
	return rest_ensure_response( cityu_classroom_community_data( get_post( $post->ID ), $kind ) );
}
function cityu_classroom_routes() {
	$entity = cityu_classroom_entities();
	register_rest_route( 'cityu/v1', '/classroom/' . $entity, array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_list', 'permission_callback' => 'cityu_classroom_can_manage' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_create', 'permission_callback' => 'cityu_classroom_can_manage' ),
	) );
	register_rest_route( 'cityu/v1', '/classroom/' . $entity . '/(?P<id>\d+)', array(
		array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => 'cityu_classroom_update', 'permission_callback' => 'cityu_classroom_can_manage' ),
		array( 'methods' => WP_REST_Server::DELETABLE, 'callback' => 'cityu_classroom_delete', 'permission_callback' => 'cityu_classroom_can_manage' ),
	) );
}
add_action( 'rest_api_init', 'cityu_classroom_routes' );

function cityu_classroom_list( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] );
	$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 500, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_entity', 'meta_value' => $entity ) );
	return rest_ensure_response( array_map( function( $post ) use ( $entity ) { return cityu_class_record_data( $post, $entity ); }, $posts ) );
}
function cityu_classroom_validate( WP_REST_Request $request, $entity ) {
	$required = array(
		'students' => array( 'studentId', 'name', 'email', 'program', 'year' ), 'notices' => array( 'title', 'message' ),
		'classes' => array( 'title', 'startsAt' ), 'routines' => array( 'weekday', 'startTime', 'endTime', 'topic', 'modality' ), 'notes' => array( 'title', 'topic', 'resourceUrl' ),
		'assignments' => array( 'title', 'description', 'dueAt', 'maxMarks' ),
		'assessments' => array( 'title', 'kind', 'scheduledAt', 'duration', 'maxMarks', 'questions' ),
		'grades' => array( 'studentId', 'studentName', 'assessment', 'score', 'maxMarks' ),
	);
	$numeric = array( 'year', 'maxMarks', 'duration', 'score' );
	$urls = array( 'meetingUrl', 'resourceUrl', 'assessmentUrl' );
	$record = array();
	foreach ( cityu_classroom_fields( $entity ) as $field ) {
		$value = $request->get_param( $field );
		if ( in_array( $field, $numeric, true ) ) { $value = absint( $value ); }
		elseif ( in_array( $field, $urls, true ) ) { $value = esc_url_raw( $value ); }
		elseif ( in_array( $field, array( 'message', 'description', 'feedback', 'questions' ), true ) ) { $value = sanitize_textarea_field( $value ); }
		else { $value = sanitize_text_field( $value ); }
		$record[ $field ] = $value;
	}
	foreach ( $required[ $entity ] as $field ) {
		if ( '' === (string) $record[ $field ] ) { return new WP_Error( 'cityu_required', 'Please complete all required fields.', array( 'status' => 400 ) ); }
	}
	if ( 'students' === $entity && ! is_email( $record['email'] ) ) { return new WP_Error( 'cityu_student_email', 'Enter a valid student email address for class notifications.', array( 'status' => 400 ) ); }
	if ( ! in_array( $record['status'], cityu_classroom_statuses( $entity ), true ) ) { return new WP_Error( 'cityu_status', 'Choose a valid status.', array( 'status' => 400 ) ); }
	if ( 'students' === $entity && ( $record['year'] < 1 || $record['year'] > 6 ) ) { return new WP_Error( 'cityu_year', 'Study year must be between 1 and 6.', array( 'status' => 400 ) ); }
	if ( in_array( $entity, array( 'assignments', 'assessments', 'grades' ), true ) && ( $record['maxMarks'] < 1 || $record['maxMarks'] > 1000 ) ) { return new WP_Error( 'cityu_marks', 'Maximum marks must be from 1 to 1000.', array( 'status' => 400 ) ); }
	if ( 'grades' === $entity && $record['score'] > $record['maxMarks'] ) { return new WP_Error( 'cityu_score', 'Score cannot exceed maximum marks.', array( 'status' => 400 ) ); }
	if ( 'routines' === $entity ) {
		if ( ! in_array( $record['weekday'], array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ), true ) || ! in_array( $record['modality'], array( 'On campus', 'Online' ), true ) || ! preg_match( '/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $record['startTime'] ) || ! preg_match( '/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $record['endTime'] ) || $record['startTime'] >= $record['endTime'] ) { return new WP_Error( 'cityu_routine_time', 'Choose a valid weekday, class format, and end time later than the start time.', array( 'status' => 400 ) ); }
	}
	if ( 'assessments' === $entity && $record['assessmentUrl'] && 0 !== strpos( $record['assessmentUrl'], 'https://' ) ) { return new WP_Error( 'cityu_assessment_url', 'Student quiz and exam links must use HTTPS.', array( 'status' => 400 ) ); }
	if ( 'assessments' === $entity ) {
		if ( $record['duration'] < 1 || $record['duration'] > 600 ) { return new WP_Error( 'cityu_duration', 'Assessment duration must be from 1 to 600 minutes.', array( 'status' => 400 ) ); }
		$questions = json_decode( $record['questions'], true );
		if ( ! is_array( $questions ) || count( $questions ) < 1 || count( $questions ) > 50 ) { return new WP_Error( 'cityu_questions', 'Quiz questions must be valid JSON with 1–50 questions.', array( 'status' => 400 ) ); }
		$clean_questions = array();
		foreach ( $questions as $question ) {
			if ( ! is_array( $question ) || empty( $question['question'] ) || empty( $question['options'] ) || ! isset( $question['answer'], $question['marks'] ) || ! is_numeric( $question['answer'] ) || ! is_numeric( $question['marks'] ) || (int) $question['answer'] < 0 || (int) $question['answer'] >= count( $question['options'] ) || (int) $question['marks'] < 1 ) { return new WP_Error( 'cityu_question_format', 'Each multiple-choice question needs text, options, a valid answer index, and positive marks.', array( 'status' => 400 ) ); }
			$clean_options = array();
			foreach ( $question['options'] as $option ) { $clean_options[] = sanitize_text_field( $option ); }
			$clean_questions[] = array( 'question' => sanitize_textarea_field( $question['question'] ), 'options' => $clean_options, 'answer' => (int) $question['answer'], 'marks' => (int) $question['marks'] );
		}
		if ( array_sum( array_column( $clean_questions, 'marks' ) ) !== $record['maxMarks'] ) { return new WP_Error( 'cityu_question_marks', 'Question marks must add up exactly to the assessment total.', array( 'status' => 400 ) ); }
		$record['questions'] = wp_json_encode( $clean_questions );
	}
	if ( in_array( $entity, array( 'students', 'grades' ), true ) ) {
		$student_id = $record['studentId'];
		$duplicates = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish', 'draft' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_studentId', 'value' => $student_id ) ) ) );
		if ( 'students' === $entity && $duplicates ) { return new WP_Error( 'cityu_duplicate_student', 'That student ID is already in the class roster.', array( 'status' => 409 ) ); }
		if ( 'grades' === $entity && ! $duplicates ) { return new WP_Error( 'cityu_unknown_student', 'Select a student in the class roster before grading.', array( 'status' => 400 ) ); }
	}
	return $record;
}
function cityu_classroom_notify_enrolled_students( $entity, $record ) {
	$active_states = array( 'notices' => 'Published', 'classes' => 'Scheduled', 'notes' => 'Published', 'assignments' => 'Open', 'assessments' => 'Scheduled' );
	if ( ! isset( $active_states[ $entity ] ) || $active_states[ $entity ] !== $record['status'] ) { return 0; }
	$students = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 40, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
	$emails = array();
	foreach ( $students as $student ) {
		$email = sanitize_email( get_post_meta( $student->ID, '_cityu_students_email', true ) );
		if ( is_email( $email ) ) { $emails[] = $email; }
	}
	$subject_line = isset( $record['title'] ) ? $record['title'] : 'Classroom update';
	$type_labels = array( 'notices' => 'Class notice', 'classes' => 'Online class scheduled', 'notes' => 'New learning resource', 'assignments' => 'New assignment', 'assessments' => 'Assessment scheduled' );
	$body = ( isset( $type_labels[ $entity ] ) ? $type_labels[ $entity ] : 'Class update' ) . ": " . $subject_line . "\n\n";
	if ( ! empty( $record['message'] ) ) { $body .= $record['message'] . "\n\n"; }
	if ( ! empty( $record['description'] ) ) { $body .= $record['description'] . "\n\n"; }
	if ( ! empty( $record['startsAt'] ) ) { $body .= 'Starts: ' . $record['startsAt'] . "\n"; }
	if ( ! empty( $record['dueAt'] ) ) { $body .= 'Due: ' . $record['dueAt'] . "\n"; }
	if ( ! empty( $record['scheduledAt'] ) ) { $body .= 'Scheduled: ' . $record['scheduledAt'] . "\n"; }
	if ( ! empty( $record['meetingUrl'] ) ) { $body .= 'Join class: ' . $record['meetingUrl'] . "\n"; }
	if ( ! empty( $record['assessmentUrl'] ) ) { $body .= 'Open assessment: ' . $record['assessmentUrl'] . "\n"; }
	if ( ! empty( $record['resourceUrl'] ) ) { $body .= 'Open resource: ' . $record['resourceUrl'] . "\n"; }
	$body .= "\n— " . ( function_exists( 'get_option' ) ? 'Mr Rohim' : 'Course teacher' ) . "\nSoftware Development · City University Bangladesh";
	$sent = 0;
	$subject = '[Software Development] ' . ( isset( $type_labels[ $entity ] ) ? $type_labels[ $entity ] : 'Class update' );
	foreach ( array_unique( $emails ) as $email ) {
		if ( wp_mail( $email, $subject, $body ) ) { $sent++; }
	}
	return $sent;
}

function cityu_classroom_save( $record, $entity, $post_id = 0 ) {
	$previous_status = $post_id ? get_post_meta( $post_id, '_cityu_' . $entity . '_status', true ) : '';
	$title_field = in_array( $entity, array( 'students', 'teachers' ), true ) ? 'name' : 'title';
	$title = isset( $record[ $title_field ] ) ? $record[ $title_field ] : ( isset( $record['assessment'] ) ? $record['assessment'] : ( isset( $record['studentName'] ) ? $record['studentName'] : ( isset( $record['topic'] ) ? $record['topic'] : 'Classroom record' ) ) );
	$post = array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'post_title' => $title );
	if ( $post_id ) { $post['ID'] = $post_id; }
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) { return $id; }
	update_post_meta( $id, '_cityu_entity', $entity );
	foreach ( $record as $field => $value ) { update_post_meta( $id, '_cityu_' . $entity . '_' . $field, $value ); }
	$response = cityu_class_record_data( get_post( $id ), $entity );
	$active_states = array( 'notices' => 'Published', 'classes' => 'Scheduled', 'notes' => 'Published', 'assignments' => 'Open', 'assessments' => 'Scheduled' );
	if ( isset( $active_states[ $entity ] ) && $active_states[ $entity ] === $record['status'] && $previous_status !== $record['status'] ) {
		$response['emailsSent'] = cityu_classroom_notify_enrolled_students( $entity, $record );
	}
	return rest_ensure_response( $response );
}
function cityu_classroom_create( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] ); $record = cityu_classroom_validate( $request, $entity );
	return is_wp_error( $record ) ? $record : cityu_classroom_save( $record, $entity );
}
function cityu_classroom_update( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] ); $post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_class_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom record not found.', array( 'status' => 404 ) ); }
	$record = cityu_classroom_validate( $request, $entity );
	return is_wp_error( $record ) ? $record : cityu_classroom_save( $record, $entity, $post->ID );
}
function cityu_classroom_delete( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] ); $post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_class_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom record not found.', array( 'status' => 404 ) ); }
	wp_delete_post( $post->ID, true );
	return rest_ensure_response( array( 'deleted' => true ) );
}

/** Self-hosted Jitsi configuration for private classroom calls. */
function cityu_classroom_video_settings() {
	$settings = get_option( 'cityu_video_settings', array() );
	return is_array( $settings ) ? $settings : array();
}
function cityu_classroom_sanitize_video_settings( $input ) {
	$old = cityu_classroom_video_settings();
	$url = isset( $input['server_url'] ) ? esc_url_raw( trim( $input['server_url'] ) ) : '';
	$parts = $url ? wp_parse_url( $url ) : array();
	if ( $url && ( empty( $parts['scheme'] ) || 'https' !== $parts['scheme'] || empty( $parts['host'] ) ) ) {
		add_settings_error( 'cityu_video_settings', 'cityu_video_https', 'Video server must be a valid HTTPS address.', 'error' );
		$url = isset( $old['server_url'] ) ? $old['server_url'] : '';
	}
	$app_id = isset( $input['app_id'] ) ? sanitize_text_field( $input['app_id'] ) : '';
	$secret = isset( $input['app_secret'] ) && '' !== trim( $input['app_secret'] ) ? sanitize_text_field( $input['app_secret'] ) : ( isset( $old['app_secret'] ) ? $old['app_secret'] : '' );
	return array( 'server_url' => untrailingslashit( $url ), 'app_id' => $app_id, 'app_secret' => $secret );
}
function cityu_classroom_video_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$settings = cityu_classroom_video_settings();
	?>
	<div class="wrap"><h1>City University Classroom Video</h1>
	<p>Connect a university-managed, HTTPS Jitsi Meet server. Configure JWT authentication on the Jitsi server with the same App ID and secret before enabling student calls. Public rooms are not recommended for student privacy.</p>
	<form method="post" action="options.php"><?php settings_fields( 'cityu_video_settings_group' ); ?>
	<table class="form-table" role="presentation"><tr><th scope="row"><label for="cityu-video-url">Jitsi server URL</label></th><td><input id="cityu-video-url" class="regular-text" type="url" name="cityu_video_settings[server_url]" value="<?php echo esc_attr( isset( $settings['server_url'] ) ? $settings['server_url'] : '' ); ?>" placeholder="https://meet.university.edu" required><p class="description">Use your self-hosted Jitsi domain. The Jitsi External API script is loaded from this same host.</p></td></tr>
	<tr><th scope="row"><label for="cityu-video-app-id">JWT App ID / issuer</label></th><td><input id="cityu-video-app-id" class="regular-text" type="text" name="cityu_video_settings[app_id]" value="<?php echo esc_attr( isset( $settings['app_id'] ) ? $settings['app_id'] : '' ); ?>" autocomplete="off" required></td></tr>
	<tr><th scope="row"><label for="cityu-video-app-secret">JWT app secret</label></th><td><input id="cityu-video-app-secret" class="regular-text" type="password" name="cityu_video_settings[app_secret]" value="" autocomplete="new-password" placeholder="<?php echo empty( $settings['app_secret'] ) ? 'Paste Jitsi JWT secret' : 'Secret saved — leave blank to keep it'; ?>" <?php echo empty( $settings['app_secret'] ) ? 'required' : ''; ?>><p class="description">Stored as a private WordPress option and never sent to the browser. Saving blank leaves the existing secret unchanged.</p></td></tr></table>
	<?php submit_button( 'Save video server settings' ); ?></form></div>
	<?php
}
function cityu_classroom_video_admin() {
	add_options_page( 'Classroom Video', 'Classroom Video', 'manage_options', 'cityu-classroom-video', 'cityu_classroom_video_settings_page' );
}
add_action( 'admin_menu', 'cityu_classroom_video_admin' );
function cityu_classroom_register_video_settings() {
	register_setting( 'cityu_video_settings_group', 'cityu_video_settings', array( 'sanitize_callback' => 'cityu_classroom_sanitize_video_settings' ) );
}
add_action( 'admin_init', 'cityu_classroom_register_video_settings' );
function cityu_classroom_video_configured() {
	$settings = cityu_classroom_video_settings();
	$parts = isset( $settings['server_url'] ) ? wp_parse_url( $settings['server_url'] ) : array();
	return ! empty( $parts['host'] ) && isset( $parts['scheme'] ) && 'https' === $parts['scheme'] && ! empty( $settings['app_id'] ) && ! empty( $settings['app_secret'] );
}
function cityu_classroom_live_class_post( $id ) {
	$post = get_post( absint( $id ) );
	if ( ! $post || 'cityu_class_record' !== $post->post_type || 'classes' !== get_post_meta( $post->ID, '_cityu_entity', true ) ) { return false; }
	return $post;
}
function cityu_classroom_live_classes( WP_REST_Request $request ) {
	$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_entity', 'meta_value' => 'classes' ) );
	$classes = array();
	foreach ( $posts as $post ) {
		$data = cityu_class_record_data( $post, 'classes' );
		if ( ! cityu_classroom_can_manage() && ! in_array( $data['status'], array( 'Scheduled', 'Live' ), true ) ) { continue; }
		unset( $data['meetingUrl'] );
		$data['joinable'] = cityu_classroom_video_configured() && ( 'Live' === $data['status'] || cityu_classroom_can_manage() );
		$classes[] = $data;
	}
	return rest_ensure_response( $classes );
}
function cityu_classroom_b64url( $value ) { return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' ); }
function cityu_classroom_video_token( WP_REST_Request $request ) {
	if ( ! cityu_classroom_video_configured() ) { return new WP_Error( 'cityu_video_not_configured', 'The university video server is not configured yet. Ask an administrator to set it up under Settings → Classroom Video.', array( 'status' => 503 ) ); }
	$class = cityu_classroom_live_class_post( $request['id'] );
	if ( ! $class ) { return new WP_Error( 'cityu_class_not_found', 'Class session not found.', array( 'status' => 404 ) ); }
	$status = get_post_meta( $class->ID, '_cityu_classes_status', true );
	if ( ! cityu_classroom_can_manage() && 'Live' !== $status ) { return new WP_Error( 'cityu_class_not_live', 'The teacher has not started this class yet.', array( 'status' => 403 ) ); }
	if ( ! in_array( $status, array( 'Scheduled', 'Live' ), true ) ) { return new WP_Error( 'cityu_class_not_joinable', 'This class is not available to join.', array( 'status' => 403 ) ); }
	$settings = cityu_classroom_video_settings(); $domain = wp_parse_url( $settings['server_url'], PHP_URL_HOST );
	$user = wp_get_current_user(); $room = 'cityu-software-development-' . (int) $class->ID;
	$now = time();
	$header = array( 'alg' => 'HS256', 'typ' => 'JWT', 'kid' => $settings['app_id'] . '/' . $settings['app_id'] );
	$payload = array(
		'aud' => 'jitsi', 'iss' => $settings['app_id'], 'sub' => $domain, 'room' => $room,
		'iat' => $now, 'nbf' => $now - 5, 'exp' => $now + 7200,
		'context' => array( 'user' => array( 'id' => (string) get_current_user_id(), 'name' => sanitize_text_field( cityu_classroom_can_manage() ? 'Mr Rohim' : $user->display_name ), 'email' => sanitize_email( $user->user_email ), 'moderator' => cityu_classroom_can_manage(), 'affiliation' => cityu_classroom_can_manage() ? 'owner' : 'member' ) ),
	);
	$unsigned = cityu_classroom_b64url( wp_json_encode( $header ) ) . '.' . cityu_classroom_b64url( wp_json_encode( $payload ) );
	$token = $unsigned . '.' . cityu_classroom_b64url( hash_hmac( 'sha256', $unsigned, $settings['app_secret'], true ) );
	return rest_ensure_response( array( 'domain' => $domain, 'room' => $room, 'token' => $token, 'displayName' => sanitize_text_field( $user->display_name ), 'classId' => (int) $class->ID ) );
}
function cityu_classroom_attendance( WP_REST_Request $request ) {
	$class = cityu_classroom_live_class_post( $request['id'] );
	if ( ! $class ) { return new WP_Error( 'cityu_class_not_found', 'Class session not found.', array( 'status' => 404 ) ); }
	if ( cityu_classroom_can_manage() && 'GET' === $request->get_method() ) {
		$students = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 40, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
		$all = get_post_meta( $class->ID, '_cityu_attendance', true ); if ( ! is_array( $all ) ) { $all = array(); }
		$out = array();
		foreach ( $students as $student ) {
			$email = get_post_meta( $student->ID, '_cityu_students_email', true ); $wp_user = get_user_by( 'email', $email );
			$uid = $wp_user ? (int) $wp_user->ID : 0; $entry = $uid && isset( $all[ $uid ] ) ? $all[ $uid ] : array();
			$seconds = isset( $entry['seconds'] ) ? (int) $entry['seconds'] : 0;
			if ( ! empty( $entry['joinedAt'] ) && ! empty( $entry['lastEventAt'] ) ) { $seconds += min( 90, max( 0, time() - (int) $entry['lastEventAt'] ) ); }
			$out[] = array( 'studentId' => get_post_meta( $student->ID, '_cityu_students_studentId', true ), 'name' => get_post_meta( $student->ID, '_cityu_students_name', true ), 'present' => $seconds > 0 || ! empty( $entry['firstJoinedAt'] ), 'firstJoinedAt' => ! empty( $entry['firstJoinedAt'] ) ? $entry['firstJoinedAt'] : '', 'minutes' => (int) floor( $seconds / 60 ) );
		}
		return rest_ensure_response( $out );
	}
	if ( 'GET' === $request->get_method() ) { return new WP_Error( 'cityu_forbidden', 'Only the teacher can view attendance.', array( 'status' => 403 ) ); }
	if ( ! cityu_classroom_video_configured() || 'Live' !== get_post_meta( $class->ID, '_cityu_classes_status', true ) ) { return new WP_Error( 'cityu_class_not_live', 'Attendance can only be recorded during a live class.', array( 'status' => 403 ) ); }
	if ( cityu_classroom_can_manage() ) { return rest_ensure_response( array( 'recorded' => true ) ); }
	$event = sanitize_key( $request->get_param( 'event' ) );
	if ( ! in_array( $event, array( 'join', 'leave', 'heartbeat' ), true ) ) { return new WP_Error( 'cityu_attendance_event', 'Invalid attendance event.', array( 'status' => 400 ) ); }
	$user_id = get_current_user_id(); $all = get_post_meta( $class->ID, '_cityu_attendance', true ); if ( ! is_array( $all ) ) { $all = array(); }
	$entry = isset( $all[ $user_id ] ) ? $all[ $user_id ] : array( 'seconds' => 0 ); $now = time();
	if ( 'join' === $event && empty( $entry['joinedAt'] ) ) { $entry['joinedAt'] = $now; if ( empty( $entry['firstJoinedAt'] ) ) { $entry['firstJoinedAt'] = current_time( 'mysql' ); } }
	if ( ! empty( $entry['joinedAt'] ) && isset( $entry['lastEventAt'] ) ) { $entry['seconds'] += min( 90, max( 0, $now - (int) $entry['lastEventAt'] ) ); }
	if ( 'leave' === $event ) { unset( $entry['joinedAt'] ); }
	if ( 'join' === $event ) { $entry['joinedAt'] = $now; }
	$entry['lastEventAt'] = $now; $entry['lastEvent'] = $event; $all[ $user_id ] = $entry; update_post_meta( $class->ID, '_cityu_attendance', $all );
	return rest_ensure_response( array( 'recorded' => true, 'event' => $event ) );
}
function cityu_classroom_agenda( WP_REST_Request $request ) {
	$agenda = array();
	$entities = array(
		'routines' => array( 'Scheduled' ), 'classes' => array( 'Scheduled', 'Live' ),
		'assignments' => array( 'Open' ), 'assessments' => array( 'Scheduled', 'Open' ), 'notices' => array( 'Published' ),
	);
	foreach ( $entities as $entity => $visible_statuses ) {
		$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => $entity ), array( 'key' => '_cityu_' . $entity . '_status', 'value' => $visible_statuses, 'compare' => 'IN' ) ) ) );
		foreach ( $posts as $post ) {
			$item = cityu_class_record_data( $post, $entity );
			$item['type'] = $entity;
			if ( 'classes' === $entity ) { unset( $item['meetingUrl'] ); }
			if ( 'assessments' === $entity ) { unset( $item['questions'], $item['assessmentUrl'] ); }
			if ( 'grades' === $entity || 'students' === $entity ) { continue; }
			$agenda[] = $item;
		}
	}
	return rest_ensure_response( $agenda );
}
function cityu_classroom_student_roster() {
	if ( ! is_user_logged_in() || cityu_classroom_can_manage() ) { return false; }
	$user = wp_get_current_user();
	$matches = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_email', 'value' => $user->user_email ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
	return $matches ? $matches[0] : false;
}
function cityu_classroom_submission_data( $post ) {
	$record = array(
		'id' => (int) $post->ID,
		'assignmentId' => (int) get_post_meta( $post->ID, '_cityu_assignment_id', true ),
		'assignmentTitle' => get_post_meta( $post->ID, '_cityu_assignment_title', true ),
		'studentId' => get_post_meta( $post->ID, '_cityu_submission_studentId', true ),
		'studentName' => get_post_meta( $post->ID, '_cityu_submission_studentName', true ),
		'content' => get_post_meta( $post->ID, '_cityu_submission_content', true ),
		'resourceUrl' => get_post_meta( $post->ID, '_cityu_submission_resourceUrl', true ),
		'submittedAt' => get_post_meta( $post->ID, '_cityu_submission_submittedAt', true ),
		'status' => get_post_meta( $post->ID, '_cityu_submission_status', true ),
		'score' => get_post_meta( $post->ID, '_cityu_submission_score', true ),
		'feedback' => get_post_meta( $post->ID, '_cityu_submission_feedback', true ),
	);
	if ( '' !== $record['score'] ) { $record['score'] = 0 + $record['score']; }
	return $record;
}
function cityu_classroom_my_submissions( WP_REST_Request $request ) {
	$student = cityu_classroom_student_roster();
	if ( ! cityu_classroom_can_manage() && ! $student ) { return new WP_Error( 'cityu_enrollment_required', 'Sign in with an enrolled student account to see your submissions.', array( 'status' => 403 ) ); }
	$args = array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_kind', 'meta_value' => 'assignment_submission' );
	if ( ! cityu_classroom_can_manage() ) { $args['meta_query'] = array( array( 'key' => '_cityu_kind', 'value' => 'assignment_submission' ), array( 'key' => '_cityu_submission_user_id', 'value' => get_current_user_id() ) ); unset( $args['meta_key'], $args['meta_value'] ); }
	$posts = get_posts( $args );
	return rest_ensure_response( array_map( 'cityu_classroom_submission_data', $posts ) );
}
function cityu_classroom_assignment_submissions( WP_REST_Request $request ) {
	$assignment = get_post( absint( $request['id'] ) );
	if ( ! $assignment || 'cityu_class_record' !== $assignment->post_type || 'assignments' !== get_post_meta( $assignment->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_assignment_not_found', 'Assignment not found.', array( 'status' => 404 ) ); }
	$student = cityu_classroom_student_roster();
	if ( ! cityu_classroom_can_manage() && ! $student ) { return new WP_Error( 'cityu_enrollment_required', 'Only enrolled students can access assignment submissions.', array( 'status' => 403 ) ); }
	if ( 'GET' === $request->get_method() ) {
		$args = array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => array( array( 'key' => '_cityu_kind', 'value' => 'assignment_submission' ), array( 'key' => '_cityu_assignment_id', 'value' => $assignment->ID ) ) );
		if ( ! cityu_classroom_can_manage() ) { $args['meta_query'][] = array( 'key' => '_cityu_submission_user_id', 'value' => get_current_user_id() ); }
		$posts = get_posts( $args );
		return rest_ensure_response( array_map( 'cityu_classroom_submission_data', $posts ) );
	}
	if ( cityu_classroom_can_manage() || 'Open' !== get_post_meta( $assignment->ID, '_cityu_assignments_status', true ) ) { return new WP_Error( 'cityu_submission_closed', 'This assignment is not accepting student submissions.', array( 'status' => 403 ) ); }
	$student_id = get_post_meta( $student->ID, '_cityu_students_studentId', true );
	$content = sanitize_textarea_field( $request->get_param( 'content' ) );
	$url = esc_url_raw( $request->get_param( 'resourceUrl' ) );
	if ( '' === $content && '' === $url ) { return new WP_Error( 'cityu_submission_empty', 'Add a written response or an HTTPS link to your work.', array( 'status' => 400 ) ); }
	if ( $url && 0 !== strpos( $url, 'https://' ) ) { return new WP_Error( 'cityu_submission_url', 'Submission links must use HTTPS.', array( 'status' => 400 ) ); }
	$args = array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_kind', 'value' => 'assignment_submission' ), array( 'key' => '_cityu_assignment_id', 'value' => $assignment->ID ), array( 'key' => '_cityu_submission_user_id', 'value' => get_current_user_id() ) ) );
	$existing = get_posts( $args );
	if ( $existing && 'Graded' === get_post_meta( $existing[0]->ID, '_cityu_submission_status', true ) ) { return new WP_Error( 'cityu_submission_graded', 'This submission has already been graded. Contact your teacher if you need to resubmit.', array( 'status' => 403 ) ); }
	$now = current_time( 'mysql' );
	$due = str_replace( 'T', ' ', get_post_meta( $assignment->ID, '_cityu_assignments_dueAt', true ) );
	$status = $due && $now > $due ? 'Late' : 'Submitted';
	$title = get_post_meta( $assignment->ID, '_cityu_assignments_title', true );
	if ( $existing ) { $post_id = $existing[0]->ID; }
	else {
		$post_id = wp_insert_post( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'post_title' => $title . ' — ' . get_post_meta( $student->ID, '_cityu_students_name', true ) ), true );
		if ( is_wp_error( $post_id ) ) { return $post_id; }
		update_post_meta( $post_id, '_cityu_kind', 'assignment_submission' );
		update_post_meta( $post_id, '_cityu_assignment_id', $assignment->ID );
		update_post_meta( $post_id, '_cityu_submission_user_id', get_current_user_id() );
		update_post_meta( $post_id, '_cityu_submission_studentId', $student_id );
		update_post_meta( $post_id, '_cityu_submission_studentName', get_post_meta( $student->ID, '_cityu_students_name', true ) );
	}
	update_post_meta( $post_id, '_cityu_assignment_title', $title );
	update_post_meta( $post_id, '_cityu_submission_content', $content );
	update_post_meta( $post_id, '_cityu_submission_resourceUrl', $url );
	update_post_meta( $post_id, '_cityu_submission_submittedAt', $now );
	update_post_meta( $post_id, '_cityu_submission_status', $status );
	delete_post_meta( $post_id, '_cityu_submission_score' );
	delete_post_meta( $post_id, '_cityu_submission_feedback' );
	return rest_ensure_response( cityu_classroom_submission_data( get_post( $post_id ) ) );
}
function cityu_classroom_review_submission( WP_REST_Request $request ) {
	if ( ! cityu_classroom_can_manage() ) { return new WP_Error( 'cityu_teacher_only', 'Only the teacher can grade submissions.', array( 'status' => 403 ) ); }
	$post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_class_record' !== $post->post_type || 'assignment_submission' !== get_post_meta( $post->ID, '_cityu_kind', true ) ) { return new WP_Error( 'cityu_submission_not_found', 'Submission not found.', array( 'status' => 404 ) ); }
	$assignment_id = (int) get_post_meta( $post->ID, '_cityu_assignment_id', true );
	$student_id = get_post_meta( $post->ID, '_cityu_submission_studentId', true );
	$max = (int) get_post_meta( $assignment_id, '_cityu_assignments_maxMarks', true );
	$raw_score = $request->get_param( 'score' ); $score = is_numeric( $raw_score ) ? (float) $raw_score : -1; $feedback = sanitize_textarea_field( $request->get_param( 'feedback' ) );
	if ( $score < 0 || $score > $max ) { return new WP_Error( 'cityu_grade_limit', 'Enter a score from zero up to the assignment total.', array( 'status' => 400 ) ); }
	update_post_meta( $post->ID, '_cityu_submission_score', $score );
	update_post_meta( $post->ID, '_cityu_submission_feedback', $feedback );
	update_post_meta( $post->ID, '_cityu_submission_status', 'Graded' );
	$student_name = get_post_meta( $post->ID, '_cityu_submission_studentName', true );
	$title = get_post_meta( $assignment_id, '_cityu_assignments_title', true );
	$existing_grade = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'grades' ), array( 'key' => '_cityu_grades_studentId', 'value' => $student_id ), array( 'key' => '_cityu_grades_assessment', 'value' => $title ) ) ) );
	$grade = array( 'studentId' => $student_id, 'studentName' => $student_name, 'assessment' => $title, 'score' => $score, 'maxMarks' => $max, 'feedback' => $feedback, 'gradedAt' => current_time( 'Y-m-d' ), 'status' => 'Graded' );
	$grade_id = $existing_grade ? $existing_grade[0]->ID : 0;
	$result = cityu_classroom_save( $grade, 'grades', $grade_id );
	if ( is_wp_error( $result ) ) { return $result; }
	return rest_ensure_response( cityu_classroom_submission_data( get_post( $post->ID ) ) );
}
function cityu_classroom_student_records( WP_REST_Request $request ) {
	if ( ! cityu_classroom_student_roster() ) { return new WP_Error( 'cityu_enrollment_required', 'Only enrolled students can view course materials.', array( 'status' => 403 ) ); }
	$entity = sanitize_key( $request['entity'] );
	$visible = array( 'assignments' => array( 'Open', 'Closed' ), 'notices' => array( 'Published' ), 'notes' => array( 'Published' ), 'routines' => array( 'Scheduled' ) );
	if ( ! isset( $visible[ $entity ] ) ) { return new WP_Error( 'cityu_student_entity', 'This item is not available in the student portal.', array( 'status' => 404 ) ); }
	$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => $entity ), array( 'key' => '_cityu_' . $entity . '_status', 'value' => $visible[ $entity ], 'compare' => 'IN' ) ) ) );
	return rest_ensure_response( array_map( function( $post ) use ( $entity ) { return cityu_class_record_data( $post, $entity ); }, $posts ) );
}
function cityu_classroom_student_record_routes() {
	register_rest_route( 'cityu/v1', '/classroom/student/records/(?P<entity>assignments|notices|notes|routines)', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_student_records', 'permission_callback' => 'cityu_classroom_can_participate' ) );
}
add_action( 'rest_api_init', 'cityu_classroom_student_record_routes' );
function cityu_classroom_assessment_payload( $assessment ) {
	$questions = json_decode( get_post_meta( $assessment->ID, '_cityu_assessments_questions', true ), true );
	if ( ! is_array( $questions ) ) { $questions = array(); }
	$safe_questions = array();
	foreach ( $questions as $question ) {
		if ( ! is_array( $question ) || empty( $question['question'] ) || empty( $question['options'] ) ) { continue; }
		$safe_questions[] = array( 'question' => sanitize_text_field( $question['question'] ), 'options' => array_map( 'sanitize_text_field', $question['options'] ), 'marks' => max( 1, absint( isset( $question['marks'] ) ? $question['marks'] : 1 ) ) );
	}
	return array( 'id' => (int) $assessment->ID, 'title' => get_post_meta( $assessment->ID, '_cityu_assessments_title', true ), 'kind' => get_post_meta( $assessment->ID, '_cityu_assessments_kind', true ), 'scheduledAt' => get_post_meta( $assessment->ID, '_cityu_assessments_scheduledAt', true ), 'duration' => absint( get_post_meta( $assessment->ID, '_cityu_assessments_duration', true ) ), 'maxMarks' => absint( get_post_meta( $assessment->ID, '_cityu_assessments_maxMarks', true ) ), 'questions' => $safe_questions );
}
function cityu_classroom_save_assessment_grade( $assessment, $roster, $score, $max ) {
	$student_id = get_post_meta( $roster->ID, '_cityu_students_studentId', true );
	$student_name = get_post_meta( $roster->ID, '_cityu_students_name', true );
	$title = get_post_meta( $assessment->ID, '_cityu_assessments_title', true );
	$existing = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'grades' ), array( 'key' => '_cityu_grades_studentId', 'value' => $student_id ), array( 'key' => '_cityu_grades_assessment', 'value' => $title ) ) ) );
	$grade = array( 'studentId' => $student_id, 'studentName' => $student_name, 'assessment' => $title, 'score' => $score, 'maxMarks' => $max, 'feedback' => 'Auto-graded online assessment.', 'gradedAt' => current_time( 'Y-m-d' ), 'status' => 'Graded' );
	return cityu_classroom_save( $grade, 'grades', $existing ? $existing[0]->ID : 0 );
}
function cityu_classroom_student_assessments() {
	if ( ! cityu_classroom_student_roster() ) { return new WP_Error( 'cityu_enrollment_required', 'Only enrolled students can view assessments.', array( 'status' => 403 ) ); }
	$posts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'ASC', 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'assessments' ), array( 'key' => '_cityu_assessments_status', 'value' => array( 'Scheduled', 'Open', 'Completed' ), 'compare' => 'IN' ) ) ) );
	$items = array();
	foreach ( $posts as $post ) {
		$payload = cityu_classroom_assessment_payload( $post ); $item = $payload; $item['questionCount'] = count( $payload['questions'] ); unset( $item['questions'] );
		$attempts = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_kind', 'value' => 'assessment_attempt' ), array( 'key' => '_cityu_assessment_id', 'value' => $post->ID ), array( 'key' => '_cityu_attempt_user_id', 'value' => get_current_user_id() ) ) ) );
		$item['attemptStatus'] = $attempts ? get_post_meta( $attempts[0]->ID, '_cityu_attempt_status', true ) : '';
		$item['attemptScore'] = $attempts ? get_post_meta( $attempts[0]->ID, '_cityu_attempt_score', true ) : '';
		$item['attemptMaxMarks'] = $attempts ? get_post_meta( $attempts[0]->ID, '_cityu_attempt_maxMarks', true ) : '';
		$items[] = $item;
	}
	return rest_ensure_response( $items );
}
function cityu_classroom_assessment_attempt( WP_REST_Request $request ) {
	$roster = cityu_classroom_student_roster();
	if ( ! $roster ) { return new WP_Error( 'cityu_enrollment_required', 'Only enrolled students can take this assessment.', array( 'status' => 403 ) ); }
	$assessment = get_post( absint( $request['id'] ) );
	if ( ! $assessment || 'cityu_class_record' !== $assessment->post_type || 'assessments' !== get_post_meta( $assessment->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_assessment_not_found', 'Assessment not found.', array( 'status' => 404 ) ); }
	$state = get_post_meta( $assessment->ID, '_cityu_assessments_status', true );
	$start = str_replace( 'T', ' ', get_post_meta( $assessment->ID, '_cityu_assessments_scheduledAt', true ) );
	if ( ! in_array( $state, array( 'Open', 'Completed' ), true ) || ( 'Open' === $state && $start && current_time( 'mysql' ) < $start ) ) { return new WP_Error( 'cityu_assessment_unavailable', 'This exam is not open yet.', array( 'status' => 403 ) ); }
	$payload = cityu_classroom_assessment_payload( $assessment );
	if ( ! $payload['questions'] || ! $payload['duration'] ) { return new WP_Error( 'cityu_assessment_invalid', 'This exam is not configured correctly. Contact your teacher.', array( 'status' => 400 ) ); }
	$matches = get_posts( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_kind', 'value' => 'assessment_attempt' ), array( 'key' => '_cityu_assessment_id', 'value' => $assessment->ID ), array( 'key' => '_cityu_attempt_user_id', 'value' => get_current_user_id() ) ) ) );
	if ( 'GET' === $request->get_method() ) {
		if ( $matches && in_array( get_post_meta( $matches[0]->ID, '_cityu_attempt_status', true ), array( 'Submitted', 'Expired' ), true ) ) { $attempt_status = get_post_meta( $matches[0]->ID, '_cityu_attempt_status', true ); return rest_ensure_response( array( 'submitted' => 'Submitted' === $attempt_status, 'expired' => 'Expired' === $attempt_status, 'score' => get_post_meta( $matches[0]->ID, '_cityu_attempt_score', true ), 'maxMarks' => get_post_meta( $matches[0]->ID, '_cityu_attempt_maxMarks', true ), 'submittedAt' => get_post_meta( $matches[0]->ID, '_cityu_attempt_submittedAt', true ) ) ); }
		if ( $matches && 'In progress' === get_post_meta( $matches[0]->ID, '_cityu_attempt_status', true ) && time() > absint( get_post_meta( $matches[0]->ID, '_cityu_attempt_startedEpoch', true ) ) + absint( get_post_meta( $assessment->ID, '_cityu_assessments_duration', true ) ) * MINUTE_IN_SECONDS + 90 ) { update_post_meta( $matches[0]->ID, '_cityu_attempt_status', 'Expired' ); update_post_meta( $matches[0]->ID, '_cityu_attempt_score', 0 ); $max_marks = absint( get_post_meta( $assessment->ID, '_cityu_assessments_maxMarks', true ) ); update_post_meta( $matches[0]->ID, '_cityu_attempt_maxMarks', $max_marks ); update_post_meta( $matches[0]->ID, '_cityu_attempt_submittedAt', gmdate( 'c' ) ); $grade_result = cityu_classroom_save_assessment_grade( $assessment, $roster, 0, $max_marks ); if ( is_wp_error( $grade_result ) ) { return $grade_result; } return rest_ensure_response( array( 'submitted' => false, 'expired' => true, 'score' => 0, 'maxMarks' => $max_marks ) ); }
		if ( ! $matches && 'Open' !== $state ) { return new WP_Error( 'cityu_assessment_closed', 'This assessment is no longer available.', array( 'status' => 403 ) ); }
		if ( ! $matches ) {
			$id = wp_insert_post( array( 'post_type' => 'cityu_class_record', 'post_status' => 'private', 'post_title' => 'Assessment attempt' ), true );
			if ( is_wp_error( $id ) ) { return $id; }
			update_post_meta( $id, '_cityu_kind', 'assessment_attempt' ); update_post_meta( $id, '_cityu_assessment_id', $assessment->ID ); update_post_meta( $id, '_cityu_attempt_user_id', get_current_user_id() ); update_post_meta( $id, '_cityu_attempt_startedAt', gmdate( 'c' ) ); update_post_meta( $id, '_cityu_attempt_startedEpoch', time() ); update_post_meta( $id, '_cityu_attempt_status', 'In progress' );
			$attempt = get_post( $id );
		} else { $attempt = $matches[0]; }
		return rest_ensure_response( array( 'submitted' => false, 'assessment' => $payload, 'attemptId' => (int) $attempt->ID, 'startedAt' => get_post_meta( $attempt->ID, '_cityu_attempt_startedAt', true ), 'startedAtEpoch' => absint( get_post_meta( $attempt->ID, '_cityu_attempt_startedEpoch', true ) ) ) );
	}
	if ( ! $matches || 'Submitted' === get_post_meta( $matches[0]->ID, '_cityu_attempt_status', true ) ) { return new WP_Error( 'cityu_attempt_closed', 'This attempt is already submitted or has not been started.', array( 'status' => 403 ) ); }
	$attempt = $matches[0]; $payload = cityu_classroom_assessment_payload( $assessment );
	$started = absint( get_post_meta( $attempt->ID, '_cityu_attempt_startedEpoch', true ) );
	if ( ! $started || time() > $started + ( $payload['duration'] * MINUTE_IN_SECONDS ) + 90 ) { return new WP_Error( 'cityu_attempt_expired', 'The time allowed for this exam has ended.', array( 'status' => 403 ) ); }
	$answers = $request->get_param( 'answers' ); if ( ! is_array( $answers ) ) { return new WP_Error( 'cityu_answers_required', 'Submit your answers to finish this exam.', array( 'status' => 400 ) ); }
	$score = 0; $max = 0; $source = json_decode( get_post_meta( $assessment->ID, '_cityu_assessments_questions', true ), true );
	foreach ( $payload['questions'] as $index => $question ) { $max += $question['marks']; $answer_value = isset( $answers[ $index ] ) ? $answers[ $index ] : null; $answer = preg_match( '/^\d+$/', (string) $answer_value ) ? (int) $answer_value : -1; $correct = isset( $source[ $index ]['answer'] ) ? absint( $source[ $index ]['answer'] ) : -2; if ( $answer >= 0 && $answer < count( $question['options'] ) && $answer === $correct ) { $score += $question['marks']; } }
	$now = current_time( 'mysql' ); update_post_meta( $attempt->ID, '_cityu_attempt_status', 'Submitted' ); update_post_meta( $attempt->ID, '_cityu_attempt_submittedAt', $now ); update_post_meta( $attempt->ID, '_cityu_attempt_score', $score ); update_post_meta( $attempt->ID, '_cityu_attempt_maxMarks', $max ); update_post_meta( $attempt->ID, '_cityu_attempt_answers', array_map( 'absint', $answers ) );
	$saved = cityu_classroom_save_assessment_grade( $assessment, $roster, $score, $max ); if ( is_wp_error( $saved ) ) { return $saved; }
	return rest_ensure_response( array( 'submitted' => true, 'score' => $score, 'maxMarks' => $max, 'submittedAt' => $now ) );
}
function cityu_classroom_assessment_routes() {
	register_rest_route( 'cityu/v1', '/classroom/student/assessments', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_student_assessments', 'permission_callback' => 'cityu_classroom_can_participate' ) );
	register_rest_route( 'cityu/v1', '/classroom/assessments/(?P<id>\\d+)/attempt', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_assessment_attempt', 'permission_callback' => 'cityu_classroom_can_participate' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_assessment_attempt', 'permission_callback' => 'cityu_classroom_can_participate' ),
	) );
}
add_action( 'rest_api_init', 'cityu_classroom_assessment_routes' );
function cityu_classroom_submission_routes() {
	register_rest_route( 'cityu/v1', '/classroom/my-submissions', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_my_submissions', 'permission_callback' => 'cityu_classroom_can_participate' ) );
	register_rest_route( 'cityu/v1', '/classroom/assignments/(?P<id>\\d+)/submissions', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_assignment_submissions', 'permission_callback' => 'cityu_classroom_can_participate' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_assignment_submissions', 'permission_callback' => 'cityu_classroom_can_participate' ),
	) );
	register_rest_route( 'cityu/v1', '/classroom/submissions/(?P<id>\\d+)', array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => 'cityu_classroom_review_submission', 'permission_callback' => 'cityu_classroom_can_manage' ) );
}
add_action( 'rest_api_init', 'cityu_classroom_submission_routes' );
function cityu_classroom_live_routes() {
	register_rest_route( 'cityu/v1', '/classroom/agenda', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_agenda', 'permission_callback' => 'cityu_classroom_can_participate' ) );
	register_rest_route( 'cityu/v1', '/classroom/live-classes', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_live_classes', 'permission_callback' => 'cityu_classroom_can_participate' ) );
	register_rest_route( 'cityu/v1', '/classroom/live-classes/(?P<id>\\d+)/token', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_video_token', 'permission_callback' => 'cityu_classroom_can_participate' ) );
	register_rest_route( 'cityu/v1', '/classroom/live-classes/(?P<id>\\d+)/attendance', array(
		array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'cityu_classroom_attendance', 'permission_callback' => 'cityu_classroom_can_manage' ),
		array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'cityu_classroom_attendance', 'permission_callback' => 'cityu_classroom_can_participate' ),
	) );
}
add_action( 'rest_api_init', 'cityu_classroom_live_routes' );
