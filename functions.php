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

function cityu_classroom_register_type() {
	register_post_type( 'cityu_classroom_record', array(
		'labels' => array( 'name' => 'Classroom records', 'singular_name' => 'Classroom record' ),
		'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'show_in_menu' => true,
		'menu_icon' => 'dashicons-welcome-learn-more', 'supports' => array( 'title' ),
		'capability_type' => 'post', 'map_meta_cap' => true, 'exclude_from_search' => true,
	) );
}
add_action( 'init', 'cityu_classroom_register_type' );

function cityu_classroom_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'cityu-classroom-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'cityu-classroom', get_stylesheet_uri(), array( 'cityu-classroom-fonts' ), $version );
	wp_enqueue_script( 'cityu-classroom', get_template_directory_uri() . '/app.js', array(), $version, true );
	wp_add_inline_script( 'cityu-classroom', 'window.ClassroomConfig = ' . wp_json_encode( array(
		'apiUrl' => esc_url_raw( rest_url( 'cityu/v1/classroom' ) ),
		'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'canManage' => current_user_can( 'edit_others_posts' ),
		'canParticipate' => current_user_can( 'edit_others_posts' ) || cityu_classroom_is_enrolled(),
		'logoUrl' => get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : get_template_directory_uri() . '/assets/cityu-logo.png',
		'teacherName' => 'Mr Rohim',
		'userName' => is_user_logged_in() ? wp_get_current_user()->display_name : '',
		'courseName' => 'Software Development',
	) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'cityu_classroom_assets' );

function cityu_classroom_can_manage() { return current_user_can( 'edit_others_posts' ); }
function cityu_classroom_entities() { return '(?P<entity>students|notices|classes|routines|notes|assignments|assessments|grades)'; }
function cityu_classroom_fields( $entity ) {
	$fields = array(
		'students' => array( 'studentId', 'name', 'email', 'program', 'year', 'status' ),
		'notices' => array( 'title', 'message', 'priority', 'postedAt', 'status' ),
		'classes' => array( 'title', 'startsAt', 'meetingUrl', 'description', 'status' ),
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
function cityu_classroom_record_data( $post, $entity ) {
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
	$matches = get_posts( array( 'post_type' => 'cityu_classroom_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_email', 'value' => $user->user_email ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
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
	$posts = get_posts( array( 'post_type' => 'cityu_classroom_record', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_kind', 'meta_value' => $kind ) );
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
	$id = wp_insert_post( array( 'post_type' => 'cityu_classroom_record', 'post_status' => 'private', 'post_title' => $title ), true );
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
	if ( ! $post || 'cityu_classroom_record' !== $post->post_type || $kind !== get_post_meta( $post->ID, '_cityu_kind', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom post not found.', array( 'status' => 404 ) ); }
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
	$posts = get_posts( array( 'post_type' => 'cityu_classroom_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 500, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => '_cityu_entity', 'meta_value' => $entity ) );
	return rest_ensure_response( array_map( function( $post ) use ( $entity ) { return cityu_classroom_record_data( $post, $entity ); }, $posts ) );
}
function cityu_classroom_validate( WP_REST_Request $request, $entity ) {
	$required = array(
		'students' => array( 'studentId', 'name', 'email', 'program', 'year' ), 'notices' => array( 'title', 'message' ),
		'classes' => array( 'title', 'startsAt', 'meetingUrl' ), 'routines' => array( 'weekday', 'startTime', 'endTime', 'topic', 'modality' ), 'notes' => array( 'title', 'topic', 'resourceUrl' ),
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
	if ( 'classes' === $entity && ( 0 !== strpos( $record['meetingUrl'], 'https://' ) ) ) { return new WP_Error( 'cityu_meeting_url', 'Online class meeting links must use HTTPS.', array( 'status' => 400 ) ); }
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
		if ( array_sum( array_column( $clean_questions, 'marks' ) ) > $record['maxMarks'] ) { return new WP_Error( 'cityu_question_marks', 'Question marks cannot exceed the assessment total.', array( 'status' => 400 ) ); }
		$record['questions'] = wp_json_encode( $clean_questions );
	}
	if ( in_array( $entity, array( 'students', 'grades' ), true ) ) {
		$student_id = $record['studentId'];
		$duplicates = get_posts( array( 'post_type' => 'cityu_classroom_record', 'post_status' => array( 'private', 'publish', 'draft' ), 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_studentId', 'value' => $student_id ) ) ) );
		if ( 'students' === $entity && $duplicates ) { return new WP_Error( 'cityu_duplicate_student', 'That student ID is already in the class roster.', array( 'status' => 409 ) ); }
		if ( 'grades' === $entity && ! $duplicates ) { return new WP_Error( 'cityu_unknown_student', 'Select a student in the class roster before grading.', array( 'status' => 400 ) ); }
	}
	return $record;
}
function cityu_classroom_notify_enrolled_students( $entity, $record ) {
	$active_states = array( 'notices' => 'Published', 'classes' => 'Scheduled', 'notes' => 'Published', 'assignments' => 'Open', 'assessments' => 'Scheduled' );
	if ( ! isset( $active_states[ $entity ] ) || $active_states[ $entity ] !== $record['status'] ) { return 0; }
	$students = get_posts( array( 'post_type' => 'cityu_classroom_record', 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 40, 'meta_query' => array( array( 'key' => '_cityu_entity', 'value' => 'students' ), array( 'key' => '_cityu_students_status', 'value' => 'Enrolled' ) ) ) );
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
	$post = array( 'post_type' => 'cityu_classroom_record', 'post_status' => 'private', 'post_title' => $title );
	if ( $post_id ) { $post['ID'] = $post_id; }
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) { return $id; }
	update_post_meta( $id, '_cityu_entity', $entity );
	foreach ( $record as $field => $value ) { update_post_meta( $id, '_cityu_' . $entity . '_' . $field, $value ); }
	$response = cityu_classroom_record_data( get_post( $id ), $entity );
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
	if ( ! $post || 'cityu_classroom_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom record not found.', array( 'status' => 404 ) ); }
	$record = cityu_classroom_validate( $request, $entity );
	return is_wp_error( $record ) ? $record : cityu_classroom_save( $record, $entity, $post->ID );
}
function cityu_classroom_delete( WP_REST_Request $request ) {
	$entity = sanitize_key( $request['entity'] ); $post = get_post( absint( $request['id'] ) );
	if ( ! $post || 'cityu_classroom_record' !== $post->post_type || $entity !== get_post_meta( $post->ID, '_cityu_entity', true ) ) { return new WP_Error( 'cityu_not_found', 'Classroom record not found.', array( 'status' => 404 ) ); }
	wp_delete_post( $post->ID, true );
	return rest_ensure_response( array( 'deleted' => true ) );
}
