<?php
/**
 * Coordinator-only status export consumed by the offline C attendance tool.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cse_export_attendance_statuses() {
	cse_require_manager();
	check_admin_referer( 'cse_export_attendance_statuses' );

	$date    = isset( $_POST['date'] ) && is_string( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
	$year    = isset( $_POST['year'] ) && is_string( $_POST['year'] ) ? absint( $_POST['year'] ) : 0;
	$section = isset( $_POST['section'] ) && is_string( $_POST['section'] ) ? sanitize_text_field( wp_unslash( $_POST['section'] ) ) : '';
	if ( ! cse_is_valid_date( $date ) || $year < 1 || $year > 4 || '' === $section ) {
		wp_die( 'Invalid attendance filters.', '', array( 'response' => 400 ) );
	}

	$register = cse_get_attendance_register( $date, $year, $section );
	$allowed  = cse_attendance_statuses();
	$counts   = array_fill_keys( array_merge( $allowed, array( 'unmarked' ) ), 0 );
	foreach ( $register['students'] as $student ) {
		$status = in_array( $student['marked'], $allowed, true ) ? $student['marked'] : 'unmarked';
		++$counts[ $status ];
	}

	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="attendance-status.txt"' );
	foreach ( $counts as $status => $count ) {
		echo str_repeat( $status . "\n", $count ); // Fixed status vocabulary, no student data.
	}
	exit;
}
add_action( 'admin_post_cse_export_attendance_statuses', 'cse_export_attendance_statuses' );
