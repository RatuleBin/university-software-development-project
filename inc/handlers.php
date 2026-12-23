<?php
/**
 * Form handlers. Front-end templates and wp-admin screens both post to
 * admin-post.php, so every write goes through the same nonce + capability
 * checks and then redirects back to the originating screen.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abort when the current user cannot manage department records.
 *
 * @return void
 */
function cse_require_manager() {
	if ( cse_can_manage() ) {
		return;
	}
	wp_die(
		esc_html__( 'You do not have permission to manage department records.', 'cse-dept' ),
		esc_html__( 'Forbidden', 'cse-dept' ),
		array( 'response' => 403 )
	);
}

/**
 * Redirect back to the referring screen with flash arguments.
 *
 * @param array $args Extra query arguments.
 * @return void
 */
function cse_finish( $args = array() ) {
	$fallback = home_url( '/' );
	$target   = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
	$redirect = '' !== $target ? wp_validate_redirect( $target, $fallback ) : $fallback;

	if ( null === $redirect ) {
		$redirect = $fallback;
	}
	if ( ! empty( $args ) ) {
		$redirect = add_query_arg( $args, $redirect );
	}

	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Save the attendance register.
 *
 * @return void
 */
function cse_handle_save_attendance() {
	cse_require_manager();
	check_admin_referer( 'cse_save_attendance', 'cse_nonce' );

	$date = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
	if ( ! cse_is_valid_date( $date ) ) {
		cse_finish( array( 'cse_flash' => 'invalid_date' ) );
	}

	$student_ids = isset( $_POST['student_id'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['student_id'] ) ) : array();
	$student_ids = array_values( array_filter( $student_ids ) );

	if ( empty( $student_ids ) ) {
		cse_finish( array( 'cse_flash' => 'empty' ) );
	}

	foreach ( $student_ids as $student_id ) {
		$key    = 'status_' . $student_id;
		$status = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : 'present';
		cse_save_attendance_row( $student_id, $date, $status );
	}

	cse_finish(
		array(
			'cse_flash' => 'attendance_saved',
			'date'      => $date,
		)
	);
}
add_action( 'admin_post_cse_save_attendance', 'cse_handle_save_attendance' );

/**
 * Save the marks sheet for one subject.
 *
 * @return void
 */
function cse_handle_save_marks() {
	cse_require_manager();
	check_admin_referer( 'cse_save_marks', 'cse_nonce' );

	$subject_id = isset( $_POST['subject_id'] ) ? absint( wp_unslash( $_POST['subject_id'] ) ) : 0;
	$entry      = cse_get_marks_entry( $subject_id );
	if ( ! $entry ) {
		cse_finish( array( 'cse_flash' => 'missing' ) );
	}

	$student_ids = isset( $_POST['student_id'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['student_id'] ) ) : array();
	$saved       = 0;

	foreach ( array_filter( $student_ids ) as $student_id ) {
		$internal_key = 'internal_' . $student_id;
		$external_key = 'external_' . $student_id;

		$internal_raw = isset( $_POST[ $internal_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $internal_key ] ) ) : '';
		$external_raw = isset( $_POST[ $external_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $external_key ] ) ) : '';

		if ( '' === trim( $internal_raw ) && '' === trim( $external_raw ) ) {
			continue;
		}

		cse_save_mark_row( $student_id, $subject_id, (int) $internal_raw, (int) $external_raw );
		$saved++;
	}

	cse_finish(
		array(
			'cse_flash' => $saved > 0 ? 'marks_saved' : 'empty',
			'subject'   => $subject_id,
		)
	);
}
add_action( 'admin_post_cse_save_marks', 'cse_handle_save_marks' );

/**
 * Record a fee payment.
 *
 * @return void
 */
function cse_handle_record_fee() {
	cse_require_manager();
	check_admin_referer( 'cse_record_fee', 'cse_nonce' );

	$id   = isset( $_POST['fee_id'] ) ? absint( wp_unslash( $_POST['fee_id'] ) ) : 0;
	$paid = isset( $_POST['paid'] ) ? (int) wp_unslash( $_POST['paid'] ) : 0;

	if ( ! $id ) {
		cse_finish( array( 'cse_flash' => 'missing' ) );
	}

	if ( 0 === $paid || ! cse_record_fee_payment( $id, $paid ) ) {
		cse_finish( array( 'cse_flash' => 'fee_invalid' ) );
	}
	cse_finish( array( 'cse_flash' => 'fee_saved' ) );
}
add_action( 'admin_post_cse_record_fee', 'cse_handle_record_fee' );

/**
 * Assign, overwrite or free a timetable period.
 *
 * @return void
 */
function cse_handle_save_slot() {
	cse_require_manager();
	check_admin_referer( 'cse_save_slot', 'cse_nonce' );

	$year    = isset( $_POST['year'] ) ? absint( wp_unslash( $_POST['year'] ) ) : 1;
	$year    = ( $year >= 1 && $year <= 4 ) ? $year : 1;
	$section = isset( $_POST['section'] ) ? sanitize_text_field( wp_unslash( $_POST['section'] ) ) : 'A';
	$day     = isset( $_POST['day'] ) ? sanitize_text_field( wp_unslash( $_POST['day'] ) ) : '';
	$period  = isset( $_POST['period'] ) ? absint( wp_unslash( $_POST['period'] ) ) : 1;
	$period  = ( $period >= 1 && $period <= 7 ) ? $period : 1;
	$subject = isset( $_POST['subject_id'] ) ? absint( wp_unslash( $_POST['subject_id'] ) ) : 0;
	$room    = isset( $_POST['room'] ) ? sanitize_text_field( wp_unslash( $_POST['room'] ) ) : '';

	if ( ! isset( $_POST['subject_id'] ) || '' === $_POST['subject_id'] ) {
		$flash = 'slot_invalid';
	} elseif ( 0 === $subject ) {
		cse_clear_timetable_period( $year, $section, $day, $period );
		$flash = 'slot_deleted';
	} else {
		$flash = cse_save_timetable_slot( $year, $section, $day, $period, $subject, $room ) ? 'slot_saved' : 'slot_invalid';
	}

	cse_finish(
		array(
			'cse_flash'  => $flash,
			'class_year' => $year,
			'section'    => $section,
		)
	);
}
add_action( 'admin_post_cse_save_slot', 'cse_handle_save_slot' );

/**
 * Clear a timetable period.
 *
 * @return void
 */
function cse_handle_delete_slot() {
	cse_require_manager();
	check_admin_referer( 'cse_delete_slot', 'cse_nonce' );

	$id = isset( $_POST['slot_id'] ) ? absint( wp_unslash( $_POST['slot_id'] ) ) : 0;
	if ( $id ) {
		cse_delete_timetable_slot( $id );
	}

	cse_finish( array( 'cse_flash' => 'slot_deleted' ) );
}
add_action( 'admin_post_cse_delete_slot', 'cse_handle_delete_slot' );

/**
 * Publish a notice.
 *
 * @return void
 */
function cse_handle_create_notice() {
	cse_require_manager();
	check_admin_referer( 'cse_create_notice', 'cse_nonce' );

	$title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$body     = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';
	$audience = isset( $_POST['audience'] ) ? sanitize_text_field( wp_unslash( $_POST['audience'] ) ) : 'All students';
	$pinned   = isset( $_POST['pinned'] );

	if ( '' === $title || '' === trim( $body ) ) {
		cse_finish( array( 'cse_flash' => 'missing' ) );
	}

	cse_insert_notice(
		array(
			'title'    => $title,
			'body'     => $body,
			'audience' => $audience,
			'pinned'   => $pinned,
		)
	);

	cse_finish( array( 'cse_flash' => 'notice_saved' ) );
}
add_action( 'admin_post_cse_create_notice', 'cse_handle_create_notice' );

/**
 * Toggle the pinned state of a notice.
 *
 * @return void
 */
function cse_handle_toggle_notice() {
	cse_require_manager();
	check_admin_referer( 'cse_toggle_notice', 'cse_nonce' );

	$id = isset( $_POST['notice_id'] ) ? absint( wp_unslash( $_POST['notice_id'] ) ) : 0;
	if ( $id && 'cse_notice' === get_post_type( $id ) ) {
		$pinned = get_post_meta( $id, '_cse_pinned', true );
		update_post_meta( $id, '_cse_pinned', $pinned ? 0 : 1 );
	}

	cse_finish( array( 'cse_flash' => 'notice_pinned' ) );
}
add_action( 'admin_post_cse_toggle_notice', 'cse_handle_toggle_notice' );

/**
 * Move a notice to the trash.
 *
 * @return void
 */
function cse_handle_delete_notice() {
	cse_require_manager();
	check_admin_referer( 'cse_delete_notice', 'cse_nonce' );

	$id = isset( $_POST['notice_id'] ) ? absint( wp_unslash( $_POST['notice_id'] ) ) : 0;
	if ( $id && 'cse_notice' === get_post_type( $id ) ) {
		wp_trash_post( $id );
	}

	cse_finish( array( 'cse_flash' => 'notice_deleted' ) );
}
add_action( 'admin_post_cse_delete_notice', 'cse_handle_delete_notice' );

/**
 * Add a subject to the curriculum.
 *
 * @return void
 */
function cse_handle_add_subject() {
	cse_require_manager();
	check_admin_referer( 'cse_add_subject', 'cse_nonce' );

	$code = isset( $_POST['code'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$year = isset( $_POST['year'] ) ? absint( wp_unslash( $_POST['year'] ) ) : 1;
	$year = ( $year >= 1 && $year <= 4 ) ? $year : 1;

	if ( '' === $code || '' === $name ) {
		cse_finish( array( 'cse_flash' => 'missing' ) );
	}

	foreach ( cse_subject_lookup() as $subject ) {
		if ( strtoupper( $subject['code'] ) === $code ) {
			cse_finish( array( 'cse_flash' => 'duplicate' ) );
		}
	}

	cse_insert_subject(
		array(
			'name'     => $name,
			'code'     => $code,
			'year'     => $year,
			'semester' => $year * 2 - 1,
			'credits'  => isset( $_POST['credits'] ) ? absint( wp_unslash( $_POST['credits'] ) ) : 3,
			'faculty'  => isset( $_POST['faculty'] ) ? sanitize_text_field( wp_unslash( $_POST['faculty'] ) ) : '',
		)
	);

	cse_finish( array( 'cse_flash' => 'subject_saved' ) );
}
add_action( 'admin_post_cse_add_subject', 'cse_handle_add_subject' );

/**
 * Remove a student record (used from wp-admin only).
 *
 * @return void
 */
function cse_handle_delete_student() {
	cse_require_manager();
	check_admin_referer( 'cse_delete_student', 'cse_nonce' );

	$id = isset( $_POST['student'] ) ? absint( wp_unslash( $_POST['student'] ) ) : 0;
	if ( $id && 'cse_student' === get_post_type( $id ) ) {
		wp_trash_post( $id );
	}

	cse_finish( array( 'cse_flash' => 'student_removed' ) );
}
add_action( 'admin_post_cse_delete_student', 'cse_handle_delete_student' );
