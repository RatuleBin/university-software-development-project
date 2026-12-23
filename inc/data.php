<?php
/**
 * Data layer: custom tables, write helpers and aggregate queries.
 *
 * Students, subjects and notices are WordPress posts; attendance, marks, fees
 * and the timetable grid live in dedicated tables so the coordinator registers
 * stay fast and queryable.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table name helper.
 *
 * @param string $name Short table name.
 * @return string
 */
function cse_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'cse_' . $name;
}

/**
 * Allowed attendance statuses.
 *
 * @return string[]
 */
function cse_attendance_statuses() {
	return array( 'present', 'late', 'absent' );
}

/**
 * Validate a calendar date using the canonical database format.
 *
 * @param string $date Date in Y-m-d format.
 * @return bool
 */
function cse_is_valid_date( $date ) {
	if ( ! is_string( $date ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts ) ) {
		return false;
	}

	return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] );
}

/**
 * A date in the site timezone (Settings → General), not UTC.
 *
 * Dhaka is UTC+6, so a UTC date is still "yesterday" until 06:00 local time.
 *
 * @param string $modify Optional DateTime modifier such as '+21 days'.
 * @return string Y-m-d.
 */
function cse_today( $modify = '' ) {
	$now = current_datetime();
	if ( '' !== $modify ) {
		$now = $now->modify( $modify );
	}
	return $now->format( 'Y-m-d' );
}

/**
 * Create or upgrade the department tables.
 */
function cse_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset    = $wpdb->get_charset_collate();
	$attendance = cse_table( 'attendance' );
	$marks      = cse_table( 'marks' );
	$fees       = cse_table( 'fees' );
	$timetable  = cse_table( 'timetable' );

	dbDelta(
		"CREATE TABLE {$attendance} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			att_date date NOT NULL,
			status varchar(12) NOT NULL DEFAULT 'present',
			note text NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY student_date (student_id,att_date),
			KEY att_date (att_date)
		) {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$marks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			subject_id bigint(20) unsigned NOT NULL,
			internal smallint(5) unsigned NOT NULL DEFAULT 0,
			external smallint(5) unsigned NOT NULL DEFAULT 0,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY student_subject (student_id,subject_id),
			KEY subject_id (subject_id)
		) {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$fees} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			term varchar(120) NOT NULL,
			amount int(10) unsigned NOT NULL DEFAULT 0,
			paid int(10) unsigned NOT NULL DEFAULT 0,
			due_date date NULL DEFAULT NULL,
			created_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY student_id (student_id)
		) {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$timetable} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			year smallint(5) unsigned NOT NULL DEFAULT 1,
			section varchar(4) NOT NULL DEFAULT 'A',
			day varchar(12) NOT NULL DEFAULT 'Monday',
			period smallint(5) unsigned NOT NULL DEFAULT 1,
			subject_id bigint(20) unsigned NULL DEFAULT NULL,
			room varchar(16) NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slot (year,section,day,period)
		) {$charset};"
	);
}

/* -------------------------------------------------------------------------
 * Writes
 * ---------------------------------------------------------------------- */

/**
 * Insert a fee demand row.
 *
 * @param int    $student_id Student post ID.
 * @param string $term       Term label.
 * @param int    $amount     Total demand.
 * @param int    $paid       Amount already paid.
 * @param string $due_date   Y-m-d due date (optional).
 * @return int Inserted row ID, 0 on failure.
 */
function cse_add_fee_record( $student_id, $term, $amount, $paid = 0, $due_date = '' ) {
	global $wpdb;

	$student_id = absint( $student_id );
	if ( ! $student_id || 'cse_student' !== get_post_type( $student_id ) ) {
		return 0;
	}

	$amount = max( 0, (int) $amount );
	$paid   = min( max( 0, (int) $paid ), $amount );

	$row     = array(
		'student_id' => absint( $student_id ),
		'term'       => sanitize_text_field( $term ),
		'amount'     => $amount,
		'paid'       => $paid,
		'created_at' => gmdate( 'Y-m-d H:i:s' ),
	);
	$formats = array( '%d', '%s', '%d', '%d', '%s' );

	if ( cse_is_valid_date( (string) $due_date ) ) {
		$row['due_date'] = $due_date;
		$formats[]       = '%s';
	}

	$wpdb->insert( cse_table( 'fees' ), $row, $formats );

	return (int) $wpdb->insert_id;
}

/**
 * Insert or update one attendance row.
 *
 * @param int    $student_id Student post ID.
 * @param string $date       Y-m-d date.
 * @param string $status     present|late|absent.
 * @return void
 */
function cse_save_attendance_row( $student_id, $date, $status ) {
	global $wpdb;

	$student_id = absint( $student_id );
	if ( ! $student_id || 'cse_student' !== get_post_type( $student_id ) || ! cse_is_valid_date( $date ) ) {
		return;
	}
	if ( ! in_array( $status, cse_attendance_statuses(), true ) ) {
		$status = 'present';
	}

	$table = cse_table( 'attendance' );
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (student_id, att_date, status) VALUES (%d, %s, %s)
			 ON DUPLICATE KEY UPDATE status = VALUES(status)",
			$student_id,
			$date,
			$status
		)
	);
}

/**
 * Insert or update a marks row.
 *
 * @param int $student_id Student post ID.
 * @param int $subject_id Subject post ID.
 * @param int $internal   Internal score (0-40).
 * @param int $external   External score (0-60).
 * @return void
 */
function cse_save_mark_row( $student_id, $subject_id, $internal, $external ) {
	global $wpdb;

	$student_id = absint( $student_id );
	$subject_id = absint( $subject_id );
	if ( ! $student_id || ! $subject_id || 'cse_student' !== get_post_type( $student_id ) || 'cse_subject' !== get_post_type( $subject_id ) ) {
		return;
	}

	$internal = max( 0, min( 40, (int) $internal ) );
	$external = max( 0, min( 60, (int) $external ) );
	$table    = cse_table( 'marks' );

	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (student_id, subject_id, internal, external, updated_at)
			 VALUES (%d, %d, %d, %d, %s)
			 ON DUPLICATE KEY UPDATE internal = VALUES(internal), external = VALUES(external), updated_at = VALUES(updated_at)",
			$student_id,
			$subject_id,
			$internal,
			$external,
			gmdate( 'Y-m-d H:i:s' )
		)
	);
}

/**
 * Insert or update a timetable slot.
 *
 * @param int    $year       Year 1-4.
 * @param string $section    Section label.
 * @param string $day        Weekday name.
 * @param int    $period     Period number.
 * @param int    $subject_id Subject post ID (0 for none).
 * @param string $room       Room label.
 * @return bool Whether the slot was valid and stored.
 */
function cse_save_timetable_slot( $year, $section, $day, $period, $subject_id = 0, $room = '' ) {
	global $wpdb;

	$year       = absint( $year );
	$period     = absint( $period );
	$section    = sanitize_text_field( $section );
	$day        = sanitize_text_field( $day );
	$subject_id = absint( $subject_id );
	if ( $year < 1 || $year > 4 || $period < 1 || $period > 7 || ! preg_match( '/^[A-Za-z0-9_-]{1,4}$/', $section ) || ! in_array( $day, cse_days(), true ) ) {
		return false;
	}
	if ( $subject_id && 'cse_subject' !== get_post_type( $subject_id ) ) {
		return false;
	}

	$table       = cse_table( 'timetable' );
	$subject_sql = $subject_id ? $wpdb->prepare( '%d', $subject_id ) : 'NULL';

	return false !== $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO {$table} (year, section, day, period, subject_id, room)
			 VALUES (%d, %s, %s, %d, {$subject_sql}, %s)
			 ON DUPLICATE KEY UPDATE subject_id = VALUES(subject_id), room = VALUES(room)",
			absint( $year ),
			sanitize_text_field( $section ),
			sanitize_text_field( $day ),
			absint( $period ),
			sanitize_text_field( $room )
		)
	);
}

/**
 * Remove a timetable slot.
 *
 * @param int $id Row ID.
 * @return void
 */
function cse_delete_timetable_slot( $id ) {
	global $wpdb;
	$wpdb->delete( cse_table( 'timetable' ), array( 'id' => absint( $id ) ), array( '%d' ) );
}

/**
 * Turn one class period into a free period.
 *
 * @param int    $year    Year 1-4.
 * @param string $section Section label.
 * @param string $day     Weekday name.
 * @param int    $period  Period number.
 * @return void
 */
function cse_clear_timetable_period( $year, $section, $day, $period ) {
	global $wpdb;
	$wpdb->delete(
		cse_table( 'timetable' ),
		array(
			'year'    => absint( $year ),
			'section' => (string) $section,
			'day'     => (string) $day,
			'period'  => absint( $period ),
		),
		array( '%d', '%s', '%s', '%d' )
	);
}

/**
 * Add a payment to a fee row.
 *
 * @param int $id      Fee row ID.
 * @param int $payment Amount received now. Negative amounts reverse an earlier entry.
 * @return bool False when the row is missing or the payment would take the paid
 *              total below zero or above the demand.
 */
function cse_record_fee_payment( $id, $payment ) {
	global $wpdb;

	$table = cse_table( 'fees' );
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, amount, paid FROM {$table} WHERE id = %d", absint( $id ) ) );
	if ( ! $row ) {
		return false;
	}

	$paid = (int) $row->paid + (int) $payment;
	if ( $paid < 0 || $paid > (int) $row->amount ) {
		return false;
	}

	return false !== $wpdb->update( $table, array( 'paid' => $paid ), array( 'id' => (int) $row->id ), array( '%d' ), array( '%d' ) );
}

/* -------------------------------------------------------------------------
 * Aggregates
 * ---------------------------------------------------------------------- */

/**
 * SQL join limiting a department table (aliased `t`) to published students.
 *
 * @return string
 */
function cse_on_rolls_join() {
	global $wpdb;
	return "INNER JOIN {$wpdb->posts} s ON s.ID = t.student_id AND s.post_type = 'cse_student' AND s.post_status = 'publish'";
}

/**
 * Attendance map keyed by student ID.
 *
 * @return array<int,array{held:int,attended:int,pct:?int}>
 */
function cse_attendance_map() {
	global $wpdb;
	$table = cse_table( 'attendance' );

	$rows = $wpdb->get_results(
		"SELECT student_id, COUNT(*) AS total,
			SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS attended
		 FROM {$table} GROUP BY student_id"
	);

	$map = array();
	foreach ( (array) $rows as $row ) {
		$held     = (int) $row->total;
		$attended = (int) $row->attended;
		$map[ (int) $row->student_id ] = array(
			'held'     => $held,
			'attended' => $attended,
			'pct'      => $held > 0 ? (int) round( $attended / $held * 100 ) : null,
		);
	}

	return $map;
}

/**
 * Average score map keyed by student ID.
 *
 * @return array<int,int>
 */
function cse_score_map() {
	global $wpdb;
	$table = cse_table( 'marks' );

	$rows = $wpdb->get_results(
		"SELECT student_id, ROUND(AVG(internal + external)) AS avg_score FROM {$table} GROUP BY student_id"
	);

	$map = array();
	foreach ( (array) $rows as $row ) {
		$map[ (int) $row->student_id ] = (int) $row->avg_score;
	}

	return $map;
}

/**
 * Fee totals map keyed by student ID.
 *
 * @return array<int,array{amount:int,paid:int}>
 */
function cse_fee_map() {
	global $wpdb;
	$table = cse_table( 'fees' );

	$rows = $wpdb->get_results(
		"SELECT student_id, COALESCE(SUM(amount),0) AS amount, COALESCE(SUM(paid),0) AS paid
		 FROM {$table} GROUP BY student_id"
	);

	$map = array();
	foreach ( (array) $rows as $row ) {
		$map[ (int) $row->student_id ] = array(
			'amount' => (int) $row->amount,
			'paid'   => (int) $row->paid,
		);
	}

	return $map;
}

/**
 * Subject lookup map keyed by subject post ID.
 *
 * @return array<int,array<string,mixed>>
 */
function cse_subject_lookup() {
	$posts = get_posts(
		array(
			'post_type'              => 'cse_subject',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	$map = array();
	foreach ( $posts as $post ) {
		$id         = (int) $post->ID;
		$map[ $id ] = array(
			'id'       => $id,
			'name'     => get_the_title( $post ),
			'code'     => (string) get_post_meta( $id, '_cse_code', true ),
			'year'     => (int) get_post_meta( $id, '_cse_year', true ),
			'semester' => (int) get_post_meta( $id, '_cse_semester', true ),
			'credits'  => (int) get_post_meta( $id, '_cse_credits', true ),
			'faculty'  => (string) get_post_meta( $id, '_cse_faculty', true ),
		);
	}

	uasort(
		$map,
		function ( $a, $b ) {
			if ( $a['semester'] !== $b['semester'] ) {
				return $a['semester'] <=> $b['semester'];
			}
			return strcmp( $a['code'], $b['code'] );
		}
	);

	return $map;
}

/**
 * Compare two roster rows for a stable, readable order.
 *
 * @param array $a Row.
 * @param array $b Row.
 * @return int
 */
function cse_compare_students( $a, $b ) {
	if ( $a['year'] !== $b['year'] ) {
		return $a['year'] <=> $b['year'];
	}
	if ( $a['section'] !== $b['section'] ) {
		return strcmp( $a['section'], $b['section'] );
	}
	return strnatcmp( $a['roll_no'], $b['roll_no'] );
}

/**
 * Roster with attendance, academics and fee aggregates.
 *
 * @param array $filters search|year|section|status.
 * @return array<int,array<string,mixed>>
 */
function cse_get_students( $filters = array() ) {
	$filters = wp_parse_args(
		$filters,
		array(
			'search'  => '',
			'year'    => 0,
			'section' => '',
			'status'  => '',
		)
	);

	$posts = get_posts(
		array(
			'post_type'              => 'cse_student',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	if ( empty( $posts ) ) {
		return array();
	}

	$attendance = cse_attendance_map();
	$scores     = cse_score_map();
	$fees       = cse_fee_map();

	$rows = array();
	foreach ( $posts as $post ) {
		$id  = (int) $post->ID;
		$att = isset( $attendance[ $id ] ) ? $attendance[ $id ] : null;
		$fee = isset( $fees[ $id ] ) ? $fees[ $id ] : array( 'amount' => 0, 'paid' => 0 );

		$district = (string) get_post_meta( $id, '_cse_district', true );

		$rows[] = array(
			'id'             => $id,
			'name'           => get_the_title( $post ),
			'url'            => get_permalink( $post ),
			'roll_no'        => (string) get_post_meta( $id, '_cse_roll_no', true ),
			'email'          => (string) get_post_meta( $id, '_cse_email', true ),
			'phone'          => (string) get_post_meta( $id, '_cse_phone', true ),
			'gender'         => (string) get_post_meta( $id, '_cse_gender', true ),
			'name_bn'        => (string) get_post_meta( $id, '_cse_name_bn', true ),
			'district'       => $district,
			'division'       => cse_bd_division_of( $district ),
			'year'           => (int) get_post_meta( $id, '_cse_year', true ),
			'semester'       => (int) get_post_meta( $id, '_cse_semester', true ),
			'section'        => (string) ( get_post_meta( $id, '_cse_section', true ) ? get_post_meta( $id, '_cse_section', true ) : 'A' ),
			'status'         => (string) ( get_post_meta( $id, '_cse_status', true ) ? get_post_meta( $id, '_cse_status', true ) : 'active' ),
			'attendance_pct' => $att ? $att['pct'] : null,
			'attended'       => $att ? $att['attended'] : 0,
			'held'           => $att ? $att['held'] : 0,
			'avg_score'      => isset( $scores[ $id ] ) ? $scores[ $id ] : null,
			'fee_total'      => (int) $fee['amount'],
			'fee_paid'       => (int) $fee['paid'],
		);
	}

	$search = trim( (string) $filters['search'] );
	if ( '' !== $search ) {
		$needle = strtolower( $search );
		$rows   = array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $needle ) {
					$haystack = strtolower(
						implode( ' ', array( $row['name'], $row['name_bn'], $row['roll_no'], $row['email'], $row['phone'], $row['district'], $row['division'] ) )
					);
					return false !== strpos( $haystack, $needle );
				}
			)
		);
	}

	if ( $filters['year'] ) {
		$year = (int) $filters['year'];
		$rows = array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $year ) {
					return $row['year'] === $year;
				}
			)
		);
	}

	if ( '' !== (string) $filters['section'] ) {
		$section = (string) $filters['section'];
		$rows    = array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $section ) {
					return $row['section'] === $section;
				}
			)
		);
	}

	if ( '' !== (string) $filters['status'] ) {
		$status = (string) $filters['status'];
		$rows   = array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $status ) {
					return $row['status'] === $status;
				}
			)
		);
	}

	usort( $rows, 'cse_compare_students' );

	return $rows;
}

/**
 * Distinct cohorts available in the roster.
 *
 * @return array<int,array{year:int,section:string}>
 */
function cse_get_cohorts() {
	$cohorts = array();
	foreach ( cse_get_students() as $row ) {
		$key = $row['year'] . '-' . $row['section'];
		if ( ! isset( $cohorts[ $key ] ) ) {
			$cohorts[ $key ] = array(
				'year'    => $row['year'],
				'section' => $row['section'],
			);
		}
	}
	ksort( $cohorts );

	return array_values( $cohorts );
}

/**
 * Everything the dashboard needs.
 *
 * @return array<string,mixed>
 */
function cse_get_dashboard() {
	global $wpdb;

	$roster = cse_get_students();
	$active = 0;
	$by_year = array();
	$low     = 0;

	foreach ( $roster as $row ) {
		if ( 'active' === $row['status'] ) {
			$active++;
		}
		if ( null !== $row['attendance_pct'] && $row['attendance_pct'] < 75 && 'active' === $row['status'] ) {
			$low++;
		}
		$year = $row['year'] ? (int) $row['year'] : 1;
		if ( ! isset( $by_year[ $year ] ) ) {
			$by_year[ $year ] = array(
				'year'   => $year,
				'total'  => 0,
				'female' => 0,
			);
		}
		$by_year[ $year ]['total']++;
		if ( 'female' === strtolower( $row['gender'] ) ) {
			$by_year[ $year ]['female']++;
		}
	}
	ksort( $by_year );

	// Rows of removed students stay in the tables (the record can be restored
	// from the trash), so every total only counts students still on the rolls.
	$on_rolls = cse_on_rolls_join();

	$att_table = cse_table( 'attendance' );
	$att_row   = $wpdb->get_row(
		"SELECT COUNT(*) AS held, SUM(CASE WHEN t.status IN ('present','late') THEN 1 ELSE 0 END) AS attended FROM {$att_table} t {$on_rolls}"
	);

	$marks_table = cse_table( 'marks' );
	$score_row   = $wpdb->get_row(
		"SELECT COALESCE(ROUND(AVG(t.internal + t.external)),0) AS avg_score, COALESCE(MAX(t.internal + t.external),0) AS highest FROM {$marks_table} t {$on_rolls}"
	);

	$fees_table = cse_table( 'fees' );
	$fee_row    = $wpdb->get_row(
		"SELECT COALESCE(SUM(t.amount),0) AS amount, COALESCE(SUM(t.paid),0) AS paid,
			SUM(CASE WHEN t.paid < t.amount THEN 1 ELSE 0 END) AS pending_records
		 FROM {$fees_table} t {$on_rolls}"
	);

	$watchlist = array_values(
		array_filter(
			$roster,
			function ( $row ) {
				return 'active' === $row['status'] && null !== $row['attendance_pct'];
			}
		)
	);
	usort(
		$watchlist,
		function ( $a, $b ) {
			return (int) $a['attendance_pct'] <=> (int) $b['attendance_pct'];
		}
	);
	$watchlist = array_slice( $watchlist, 0, 6 );

	$held     = (int) ( $att_row ? $att_row->held : 0 );
	$attended = (int) ( $att_row ? $att_row->attended : 0 );

	// Due invoices, oldest first.
	$due = $wpdb->get_results(
		"SELECT t.id, t.student_id, t.term, t.amount, t.paid, t.due_date FROM {$fees_table} t {$on_rolls}
		 WHERE t.paid < t.amount ORDER BY t.due_date ASC, t.id ASC LIMIT 6"
	);
	$by_id = array();
	foreach ( $roster as $row ) {
		$by_id[ $row['id'] ] = $row;
	}
	$due_fees = array();
	foreach ( (array) $due as $row ) {
		$student_id = (int) $row->student_id;
		if ( ! isset( $by_id[ $student_id ] ) ) {
			continue;
		}
		$due_fees[] = array(
			'id'           => (int) $row->id,
			'term'         => $row->term,
			'amount'       => (int) $row->amount,
			'paid'         => (int) $row->paid,
			'due_date'     => $row->due_date,
			'student_id'   => $student_id,
			'student_name' => $by_id[ $student_id ]['name'],
			'roll_no'      => $by_id[ $student_id ]['roll_no'],
			'year'         => $by_id[ $student_id ]['year'],
			'section'      => $by_id[ $student_id ]['section'],
		);
	}

	// Focus class for the "today" widget.
	$focus         = (string) get_option( 'cse_focus_class', '3|A' );
	$focus_parts   = array_pad( explode( '|', $focus ), 2, 'A' );
	$focus_year    = (int) $focus_parts[0] ? (int) $focus_parts[0] : 3;
	$focus_section = $focus_parts[1] ? $focus_parts[1] : 'A';

	// format() always returns the English day name stored in the timetable;
	// wp_date() would translate it on a Bangla site and match nothing.
	$weekday  = current_datetime()->format( 'l' );
	$days     = cse_days();
	$is_today = in_array( $weekday, $days, true );
	$day      = $is_today ? $weekday : $days[0];

	return array(
		'counts'       => array(
			'total'    => count( $roster ),
			'active'   => $active,
			'inactive' => count( $roster ) - $active,
		),
		'by_year'      => array_values( $by_year ),
		'attendance'   => array(
			'pct'       => $held > 0 ? (int) round( $attended / $held * 100 ) : 0,
			'held'      => $held,
			'low_count' => $low,
		),
		'scores'       => array(
			'avg'     => (int) ( $score_row ? $score_row->avg_score : 0 ),
			'highest' => (int) ( $score_row ? $score_row->highest : 0 ),
		),
		'fees'         => array(
			'total'           => (int) ( $fee_row ? $fee_row->amount : 0 ),
			'collected'       => (int) ( $fee_row ? $fee_row->paid : 0 ),
			'pending_records' => (int) ( $fee_row ? $fee_row->pending_records : 0 ),
		),
		'watchlist'    => $watchlist,
		'notices'      => array_slice( cse_get_notices(), 0, 4 ),
		'due_fees'     => $due_fees,
		'focus_day'    => $day,
		'focus_today'  => $is_today,
		'focus_year'   => $focus_year,
		'focus_section'=> $focus_section,
		'today_classes'=> cse_get_timetable( $focus_year, $focus_section, $day ),
	);
}

/**
 * Full profile record for one student.
 *
 * @param int $id Student post ID.
 * @return array<string,mixed>|null
 */
function cse_get_student_detail( $id ) {
	global $wpdb;

	$post = get_post( $id );
	if ( ! $post || 'cse_student' !== $post->post_type ) {
		return null;
	}

	$id   = (int) $post->ID;
	$meta = array();
	foreach ( array( 'roll_no', 'email', 'phone', 'gender', 'dob', 'admission_year', 'guardian_name', 'guardian_phone', 'address', 'status', 'section' ) as $key ) {
		$meta[ $key ] = (string) get_post_meta( $id, '_cse_' . $key, true );
	}
	$extra = array();
	foreach ( array_keys( cse_student_extra_fields() ) as $key ) {
		$extra[ $key ] = (string) get_post_meta( $id, '_cse_' . $key, true );
	}
	$extra['division'] = cse_bd_division_of( $extra['district'] );

	$student = array(
		'id'             => $id,
		'name'           => get_the_title( $post ),
		'url'            => get_permalink( $post ),
		'roll_no'        => $meta['roll_no'],
		'email'          => $meta['email'],
		'phone'          => $meta['phone'],
		'gender'         => $meta['gender'] ? $meta['gender'] : '—',
		'dob'            => $meta['dob'],
		'admission_year' => (int) $meta['admission_year'],
		'guardian_name'  => $meta['guardian_name'],
		'guardian_phone' => $meta['guardian_phone'],
		'address'        => $meta['address'],
		'status'         => $meta['status'] ? $meta['status'] : 'active',
		'year'           => (int) get_post_meta( $id, '_cse_year', true ),
		'semester'       => (int) get_post_meta( $id, '_cse_semester', true ),
		'section'        => $meta['section'] ? $meta['section'] : 'A',
	) + $extra;

	$att_table   = cse_table( 'attendance' );
	$marks_table = cse_table( 'marks' );
	$fees_table  = cse_table( 'fees' );

	$attendance = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT att_date, status FROM {$att_table} WHERE student_id = %d ORDER BY att_date DESC LIMIT 14",
			$id
		)
	);

	$summary = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT COUNT(*) AS held,
				SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS attended,
				SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent,
				SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late
			 FROM {$att_table} WHERE student_id = %d",
			$id
		)
	);

	$held     = (int) ( $summary ? $summary->held : 0 );
	$attended = (int) ( $summary ? $summary->attended : 0 );

	$subjects  = cse_subject_lookup();
	$mark_rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT subject_id, internal, external FROM {$marks_table} WHERE student_id = %d",
			$id
		)
	);

	$marks = array();
	foreach ( (array) $mark_rows as $row ) {
		$subject_id = (int) $row->subject_id;
		$subject    = isset( $subjects[ $subject_id ] ) ? $subjects[ $subject_id ] : null;
		$marks[]    = array(
			'subject_id'   => $subject_id,
			'subject_code' => $subject ? $subject['code'] : '—',
			'subject_name' => $subject ? $subject['name'] : 'Unknown subject',
			'faculty'      => $subject ? $subject['faculty'] : '',
			'credits'      => $subject ? $subject['credits'] : 0,
			'internal'     => (int) $row->internal,
			'external'     => (int) $row->external,
			'total'        => (int) $row->internal + (int) $row->external,
		);
	}
	usort(
		$marks,
		function ( $a, $b ) {
			return strcmp( $a['subject_code'], $b['subject_code'] );
		}
	);

	$fees = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, term, amount, paid, due_date FROM {$fees_table} WHERE student_id = %d ORDER BY term ASC, id ASC",
			$id
		)
	);

	return array(
		'student'    => $student,
		'attendance' => (array) $attendance,
		'marks'      => $marks,
		'fees'       => (array) $fees,
		'summary'    => array(
			'held'     => $held,
			'attended' => $attended,
			'absent'   => (int) ( $summary ? $summary->absent : 0 ),
			'late'     => (int) ( $summary ? $summary->late : 0 ),
			'pct'      => $held > 0 ? (int) round( $attended / $held * 100 ) : null,
		),
	);
}

/**
 * Subjects with class averages and pass rates.
 *
 * @return array<int,array<string,mixed>>
 */
function cse_get_subjects() {
	global $wpdb;

	$subjects = cse_subject_lookup();
	$marks    = cse_table( 'marks' );
	$on_rolls = cse_on_rolls_join();
	$rows     = $wpdb->get_results(
		"SELECT t.subject_id, COUNT(*) AS entered,
			COALESCE(ROUND(AVG(t.internal + t.external)),0) AS avg_score,
			SUM(CASE WHEN t.internal + t.external >= 40 THEN 1 ELSE 0 END) AS passes
		 FROM {$marks} t {$on_rolls} GROUP BY t.subject_id"
	);

	$stats = array();
	foreach ( (array) $rows as $row ) {
		$entered        = (int) $row->entered;
		$stats[ (int) $row->subject_id ] = array(
			'entered'   => $entered,
			'avg_score' => (int) $row->avg_score,
			'pass_rate' => $entered > 0 ? (int) round( (int) $row->passes / $entered * 100 ) : 0,
		);
	}

	$out = array();
	foreach ( $subjects as $id => $subject ) {
		$stat          = isset( $stats[ $id ] ) ? $stats[ $id ] : array( 'entered' => 0, 'avg_score' => 0, 'pass_rate' => 0 );
		$out[]         = array_merge( $subject, $stat );
	}

	return $out;
}

/**
 * Marks entry sheet for one subject.
 *
 * @param int $subject_id Subject post ID.
 * @return array<string,mixed>|null
 */
function cse_get_marks_entry( $subject_id ) {
	global $wpdb;

	$subject_id = absint( $subject_id );
	$subjects   = cse_subject_lookup();
	if ( ! isset( $subjects[ $subject_id ] ) ) {
		return null;
	}
	$subject = $subjects[ $subject_id ];

	$table    = cse_table( 'marks' );
	$existing = $wpdb->get_results(
		$wpdb->prepare( "SELECT student_id, internal, external FROM {$table} WHERE subject_id = %d", $subject_id )
	);

	$scores = array();
	foreach ( (array) $existing as $row ) {
		$scores[ (int) $row->student_id ] = array(
			'internal' => (int) $row->internal,
			'external' => (int) $row->external,
		);
	}

	$rows = array();
	foreach ( cse_get_students( array( 'year' => $subject['year'] ) ) as $student ) {
		$student['internal'] = isset( $scores[ $student['id'] ] ) ? $scores[ $student['id'] ]['internal'] : null;
		$student['external'] = isset( $scores[ $student['id'] ] ) ? $scores[ $student['id'] ]['external'] : null;
		$rows[]              = $student;
	}

	return array(
		'subject' => $subject,
		'rows'    => $rows,
	);
}

/**
 * Attendance register for one class and date.
 *
 * @param string $date    Y-m-d.
 * @param int    $year    Year 1-4.
 * @param string $section Section.
 * @return array{students:array<int,array<string,mixed>>,marked:int}
 */
function cse_get_attendance_register( $date, $year, $section ) {
	global $wpdb;

	$table = cse_table( 'attendance' );
	$rows  = $wpdb->get_results(
		$wpdb->prepare( "SELECT student_id, status FROM {$table} WHERE att_date = %s", $date )
	);

	$marked = array();
	foreach ( (array) $rows as $row ) {
		$marked[ (int) $row->student_id ] = (string) $row->status;
	}

	$students = array();
	foreach ( cse_get_students( array( 'year' => $year, 'section' => $section ) ) as $student ) {
		$student['marked'] = isset( $marked[ $student['id'] ] ) ? $marked[ $student['id'] ] : null;
		$students[]        = $student;
	}

	return array(
		'students' => $students,
		'marked'   => count( $marked ),
	);
}

/**
 * Weekly timetable grid, optionally filtered to one day.
 *
 * @param int    $year    Year 1-4.
 * @param string $section Section.
 * @param string $day     Optional weekday name.
 * @return array<int,array<string,mixed>>
 */
function cse_get_timetable( $year, $section, $day = '' ) {
	global $wpdb;

	$table = cse_table( 'timetable' );
	$sql   = "SELECT id, year, section, day, period, subject_id, room FROM {$table} WHERE year = %d AND section = %s";
	$args  = array( absint( $year ), (string) $section );

	if ( $day ) {
		$sql   .= ' AND day = %s';
		$args[] = (string) $day;
	}
	$sql .= " ORDER BY FIELD(day, 'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'), period ASC";

	$rows     = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	$subjects = cse_subject_lookup();

	$out = array();
	foreach ( (array) $rows as $row ) {
		$subject_id = (int) $row->subject_id;
		$subject    = isset( $subjects[ $subject_id ] ) ? $subjects[ $subject_id ] : null;
		$out[]      = array(
			'id'           => (int) $row->id,
			'year'         => (int) $row->year,
			'section'      => $row->section,
			'day'          => $row->day,
			'period'       => (int) $row->period,
			'room'         => (string) $row->room,
			'subject_id'   => $subject_id,
			'subject_code' => $subject ? $subject['code'] : '',
			'subject_name' => $subject ? $subject['name'] : '',
			'faculty'      => $subject ? $subject['faculty'] : '',
		);
	}

	return $out;
}

/**
 * Notice board entries, pinned first.
 *
 * @return array<int,array<string,mixed>>
 */
function cse_get_notices() {
	$posts = get_posts(
		array(
			'post_type'              => 'cse_notice',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	$rows = array();
	foreach ( $posts as $post ) {
		$id     = (int) $post->ID;
		$rows[] = array(
			'id'       => $id,
			'title'    => get_the_title( $post ),
			'body'     => wp_strip_all_tags( $post->post_content ),
			'audience' => (string) ( get_post_meta( $id, '_cse_audience', true ) ? get_post_meta( $id, '_cse_audience', true ) : 'All students' ),
			'pinned'   => (bool) get_post_meta( $id, '_cse_pinned', true ),
			'date'     => get_post_time( 'U', true, $post ),
		);
	}

	usort(
		$rows,
		function ( $a, $b ) {
			if ( $a['pinned'] !== $b['pinned'] ) {
				return $a['pinned'] ? -1 : 1;
			}
			return $b['date'] <=> $a['date'];
		}
	);

	return $rows;
}

/**
 * Fee ledger rows with student details and totals.
 *
 * @return array<string,mixed>
 */
function cse_get_fees() {
	global $wpdb;

	$table = cse_table( 'fees' );
	$rows  = $wpdb->get_results(
		"SELECT id, student_id, term, amount, paid, due_date FROM {$table} ORDER BY term ASC, id ASC"
	);

	$roster = cse_get_students();
	$by_id  = array();
	foreach ( $roster as $student ) {
		$by_id[ $student['id'] ] = $student;
	}

	$out       = array();
	$total     = 0;
	$collected = 0;
	$defaulters = array();

	foreach ( (array) $rows as $row ) {
		$student_id = (int) $row->student_id;
		if ( ! isset( $by_id[ $student_id ] ) ) {
			// The student was removed from the rolls.
			continue;
		}
		$student = $by_id[ $student_id ];

		$amount = (int) $row->amount;
		$paid   = (int) $row->paid;
		$total     += $amount;
		$collected += $paid;
		if ( $paid < $amount ) {
			$defaulters[ $student_id ] = true;
		}

		$out[] = array(
			'id'           => (int) $row->id,
			'student_id'   => $student_id,
			'student_name' => $student['name'],
			'student_url'  => $student['url'],
			'roll_no'      => $student['roll_no'],
			'year'         => $student['year'],
			'section'      => $student['section'],
			'term'         => $row->term,
			'amount'       => $amount,
			'paid'         => $paid,
			'due_date'     => $row->due_date,
		);
	}

	usort(
		$out,
		function ( $a, $b ) {
			$cmp = cse_compare_students( $a, $b );
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return strcmp( $a['term'], $b['term'] );
		}
	);

	return array(
		'rows'       => $out,
		'total'      => $total,
		'collected'  => $collected,
		'defaulters' => count( $defaulters ),
	);
}

/* -------------------------------------------------------------------------
 * Content creation helpers (used by the demo importer)
 * ---------------------------------------------------------------------- */

/**
 * Create a student record with meta and fee rows.
 *
 * @param array $data Student fields.
 * @return int Post ID, 0 on failure.
 */
function cse_insert_student( $data ) {
	$data = wp_parse_args(
		$data,
		array(
			'name'           => '',
			'roll_no'        => '',
			'email'          => '',
			'phone'          => '',
			'gender'         => 'Male',
			'dob'            => '',
			'year'           => 1,
			'semester'       => 1,
			'section'        => 'A',
			'admission_year' => (int) current_datetime()->format( 'Y' ),
			'guardian_name'  => '',
			'guardian_phone' => '',
			'address'        => '',
			'status'         => 'active',
			'nationality'    => 'Bangladeshi',
			'fees'           => array(),
		)
	);

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'cse_student',
			'post_status' => 'publish',
			'post_title'  => $data['name'],
		),
		true
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		return 0;
	}

	$meta = array(
		'_cse_roll_no'        => $data['roll_no'],
		'_cse_email'          => $data['email'],
		'_cse_phone'          => $data['phone'],
		'_cse_gender'         => $data['gender'],
		'_cse_dob'            => $data['dob'],
		'_cse_year'           => (int) $data['year'],
		'_cse_semester'       => (int) $data['semester'],
		'_cse_section'        => $data['section'],
		'_cse_admission_year' => (int) $data['admission_year'],
		'_cse_guardian_name'  => $data['guardian_name'],
		'_cse_guardian_phone' => $data['guardian_phone'],
		'_cse_address'        => $data['address'],
		'_cse_status'         => $data['status'],
	);
	foreach ( array_keys( cse_student_extra_fields() ) as $key ) {
		if ( isset( $data[ $key ] ) ) {
			$meta[ '_cse_' . $key ] = cse_sanitize_student_field( $key, $data[ $key ] );
		}
	}
	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}
	update_post_meta( $post_id, '_cse_fee_seeded', 1 );

	$fees = $data['fees'];
	if ( empty( $fees ) ) {
		$fees = array(
			array(
				'term'     => '[Sample] Current semester tuition — verify with Accounts',
				'amount'   => 62500,
				'paid'     => 0,
				'due_date' => cse_today( '+21 days' ),
			),
		);
	}
	foreach ( $fees as $fee ) {
		cse_add_fee_record(
			$post_id,
			isset( $fee['term'] ) ? $fee['term'] : 'Tuition fee',
			isset( $fee['amount'] ) ? $fee['amount'] : 0,
			isset( $fee['paid'] ) ? $fee['paid'] : 0,
			isset( $fee['due_date'] ) ? $fee['due_date'] : ''
		);
	}

	return (int) $post_id;
}

/**
 * Create a subject record.
 *
 * @param array $data Subject fields.
 * @return int Post ID, 0 on failure.
 */
function cse_insert_subject( $data ) {
	$data = wp_parse_args(
		$data,
		array(
			'name'     => '',
			'code'     => '',
			'year'     => 1,
			'semester' => 1,
			'credits'  => 3,
			'faculty'  => '',
		)
	);

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'cse_subject',
			'post_status' => 'publish',
			'post_title'  => $data['name'],
		),
		true
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		return 0;
	}

	update_post_meta( $post_id, '_cse_code', $data['code'] );
	update_post_meta( $post_id, '_cse_year', (int) $data['year'] );
	update_post_meta( $post_id, '_cse_semester', (int) $data['semester'] );
	update_post_meta( $post_id, '_cse_credits', (int) $data['credits'] );
	update_post_meta( $post_id, '_cse_faculty', $data['faculty'] );

	return (int) $post_id;
}

/**
 * Create a notice record.
 *
 * @param array $data Notice fields.
 * @return int Post ID, 0 on failure.
 */
function cse_insert_notice( $data ) {
	$data = wp_parse_args(
		$data,
		array(
			'title'    => '',
			'body'     => '',
			'audience' => 'All students',
			'pinned'   => false,
		)
	);

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'cse_notice',
			'post_status'  => 'publish',
			'post_title'   => $data['title'],
			'post_content' => $data['body'],
		),
		true
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		return 0;
	}

	update_post_meta( $post_id, '_cse_audience', $data['audience'] );
	update_post_meta( $post_id, '_cse_pinned', $data['pinned'] ? 1 : 0 );

	return (int) $post_id;
}
