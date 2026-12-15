<?php
/**
 * Demo dataset importer (runs from the CityU Portal dashboard).
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether demo students already exist.
 *
 * @return bool
 */
function cse_demo_is_imported() {
	return count( cse_get_students() ) > 0;
}

/**
 * Recent working days, oldest first.
 *
 * @param int $count Number of days.
 * @return string[]
 */
function cse_demo_weekdays( $count = 12 ) {
	$days   = array();
	$cursor = time();

	while ( count( $days ) < $count ) {
		if ( (int) gmdate( 'N', $cursor ) <= 5 ) {
			$days[] = gmdate( 'Y-m-d', $cursor );
		}
		$cursor -= DAY_IN_SECONDS;
	}

	sort( $days );
	return $days;
}

/**
 * Create a complete demo department.
 *
 * @return array<string,int|bool>
 */
function cse_import_demo_data() {
	$result = array(
		'subjects'   => 0,
		'students'   => 0,
		'attendance' => 0,
		'marks'      => 0,
		'slots'      => 0,
		'notices'    => 0,
		'skipped'    => false,
	);

	if ( cse_demo_is_imported() ) {
		$result['skipped'] = true;
		return $result;
	}

	mt_srand( 20260214 );

	/* ---------------------------------------------------------- subjects */
	$subject_blueprint = array(
		array( 'CSE101', 'Programming Fundamentals', 1, 4, 'Dr. Farzana Rahman · Sample' ),
		array( 'CSE102', 'Discrete Mathematics', 1, 4, 'Md. Arif Hossain · Sample' ),
		array( 'CSE103', 'Digital Systems', 1, 3, 'Nusrat Jahan · Sample' ),
		array( 'CSE201', 'Object-Oriented Programming', 2, 4, 'Dr. Farzana Rahman · Sample' ),
		array( 'CSE202', 'Data Structures', 2, 4, 'Md. Arif Hossain · Sample' ),
		array( 'CSE203', 'Database Systems', 2, 3, 'Nusrat Jahan · Sample' ),
		array( 'CSE301', 'Algorithms', 3, 4, 'Dr. Farzana Rahman · Sample' ),
		array( 'CSE302', 'Operating Systems', 3, 4, 'Tareq Mahmud · Sample' ),
		array( 'CSE303', 'Computer Networks', 3, 4, 'Kawser Ahmed · Sample' ),
		array( 'CSE304', 'Software Engineering', 3, 3, 'Md. Arif Hossain · Sample' ),
		array( 'CSE305', 'Database Systems Laboratory', 3, 2, 'Dr. Samira Sultana · Sample' ),
		array( 'CSE401', 'Machine Learning', 4, 4, 'Mahbubur Rahman · Sample' ),
		array( 'CSE402', 'Cybersecurity', 4, 4, 'Tareq Mahmud · Sample' ),
		array( 'CSE403', 'Capstone Project', 4, 6, 'Tamanna Akter · Sample' ),
	);

	$subjects_by_year = array();
	foreach ( $subject_blueprint as $subject ) {
		$subject_id = cse_insert_subject(
			array(
				'name'     => $subject[1],
				'code'     => $subject[0],
				'year'     => $subject[2],
				'semester' => $subject[2] * 2 - 1,
				'credits'  => $subject[3],
				'faculty'  => $subject[4],
			)
		);
		if ( $subject_id ) {
			$subjects_by_year[ $subject[2] ][] = $subject_id;
			$result['subjects']++;
		}
	}

	/* ---------------------------------------------------------- students */
	$names = array(
		'Tanvir Ahmed',
		'Nusrat Jahan',
		'Mahmudul Hasan',
		'Sadia Islam',
		'Raihan Kabir',
		'Farzana Akter',
		'Shihab Uddin',
		'Tanjila Sultana',
		'Fahim Rahman',
		'Samia Haque',
		'Imran Hossain',
		'Tasnim Chowdhury',
		'Mehedi Hasan',
		'Nabila Islam',
		'Arifur Rahman',
		'Jannatul Ferdous',
		'Sakib Ahmed',
		'Sharmeen Akter',
		'Nafis Uddin',
		'Fariha Tasnim',
		'Rashedul Islam',
		'Mim Akter',
		'Nayeem Hossain',
		'Sumaiya Sarker',
		'Abdullah Al Mamun',
		'Sadia Rahman',
		'Rahat Hasan',
		'Maliha Ahmed',
		'Zubair Hossain',
		'Anika Sultana',
		'Rakibul Islam',
		'Ishrat Jahan',
		'Shakib Mahmud',
		'Rumana Akter',
		'Adnan Kabir',
		'Nafisa Rahman',
	);

	$female_names = array(
		'Nusrat Jahan',
		'Sadia Islam',
		'Farzana Akter',
		'Tanjila Sultana',
		'Samia Haque',
		'Tasnim Chowdhury',
		'Nabila Islam',
		'Jannatul Ferdous',
		'Sharmeen Akter',
		'Fariha Tasnim',
		'Mim Akter',
		'Sumaiya Sarker',
		'Sadia Rahman',
		'Maliha Ahmed',
		'Anika Sultana',
		'Ishrat Jahan',
		'Rumana Akter',
		'Nafisa Rahman',
	);

	$cohorts = array(
		array( 1, 'A', 2026, 'CUB-CSE-26-', 1, 8 ),
		array( 2, 'A', 2025, 'CUB-CSE-25-', 1, 8 ),
		array( 3, 'A', 2024, 'CUB-CSE-24-', 1, 8 ),
		array( 3, 'B', 2024, 'CUB-CSE-24B-', 101, 6 ),
		array( 4, 'A', 2023, 'CUB-CSE-23-', 1, 6 ),
	);

	$cities = array( 'Dhaka', 'Savar', 'Gazipur', 'Narayanganj', 'Manikganj' );
	$areas  = array( 'Uttara', 'Dhanmondi', 'Mirpur', 'Mohammadpur', 'Savar', 'Bashundhara' );

	$student_ids = array();
	$name_index  = 0;
	$weak_indexes = array( 4, 11, 19 );

	foreach ( $cohorts as $cohort ) {
		list( $year, $section, $admission, $prefix, $start, $count ) = $cohort;

		for ( $i = 0; $i < $count; $i++ ) {
			$name = isset( $names[ $name_index ] ) ? $names[ $name_index ] : 'Student ' . ( $name_index + 1 );
			$weak = in_array( $name_index, $weak_indexes, true );
			$name_index++;

			$parts  = explode( ' ', $name );
			$first  = $parts[0];
			$last   = isset( $parts[1] ) ? $parts[1] : $parts[0];
			$roll   = $prefix . str_pad( (string) ( $start + $i ), 3, '0', STR_PAD_LEFT );
			$suffix = substr( $roll, -3 );

			$ability = $weak ? 0.5 + ( mt_rand( 0, 100 ) / 100 ) * 0.12 : 0.64 + ( mt_rand( 0, 100 ) / 100 ) * 0.34;
			$ability = max( 0.4, min( 0.98, $ability ) );

			$is_female = in_array( $name, $female_names, true );
			$paid_roll = mt_rand( 0, 100 );

			if ( $paid_roll < 20 ) {
				$tuition_paid = 0;
			} elseif ( $paid_roll < 55 ) {
				$tuition_paid = (int) round( 62500 * ( 0.3 + ( mt_rand( 0, 100 ) / 100 ) * 0.45 ) / 100 ) * 100;
			} else {
				$tuition_paid = 62500;
			}

			$student_id = cse_insert_student(
				array(
					'name'           => $name,
					'roll_no'        => $roll,
					'email'          => strtolower( $first . '.' . $last . '.' . $suffix . '@students.example' ),
					'phone'          => '+880 1XXX-XXX-XXX',
					'gender'         => $is_female ? 'Female' : 'Male',
					'dob'            => ( $admission - 18 - mt_rand( 0, 1 ) ) . '-' . str_pad( (string) mt_rand( 1, 9 ), 2, '0', STR_PAD_LEFT ) . '-' . str_pad( (string) mt_rand( 1, 28 ), 2, '0', STR_PAD_LEFT ),
					'year'           => $year,
					'semester'       => $year * 2 - 1,
					'section'        => $section,
					'admission_year' => $admission,
					'guardian_name'  => 'Guardian of ' . $first . ' ' . $last . ' (sample)',
					'guardian_phone' => '+880 1XXX-XXX-XXX',
					'address'        => $areas[ mt_rand( 0, count( $areas ) - 1 ) ] . ', ' . $cities[ mt_rand( 0, count( $cities ) - 1 ) ] . ', Bangladesh (sample)',
					'status'         => 'active',
					'fees'           => array(
						array(
							'term'     => 'Current Semester Tuition (sample)',
							'amount'   => 62500,
							'paid'     => $tuition_paid,
							'due_date' => gmdate( 'Y-m-d', time() + 21 * DAY_IN_SECONDS ),
						),
						array(
							'term'     => 'Current Semester Examination Fee (sample)',
							'amount'   => 4500,
							'paid'     => 0 === mt_rand( 0, 3 ) ? 0 : 4500,
							'due_date' => gmdate( 'Y-m-d', time() + 21 * DAY_IN_SECONDS ),
						),
					),
				)
			);

			if ( $student_id ) {
				$result['students']++;
				$student_ids[] = array(
					'id'       => $student_id,
					'year'     => $year,
					'section'  => $section,
					'ability'  => $ability,
					'weak'     => $weak,
				);
			}
		}
	}

	/* -------------------------------------------------------- attendance */
	$days = cse_demo_weekdays( 12 );
	foreach ( $student_ids as $student ) {
		$base = $student['weak'] ? 0.56 : 0.84;
		foreach ( $days as $date ) {
			$roll   = mt_rand( 0, 1000 ) / 1000;
			$status = 'present';
			if ( $roll > $base + 0.12 ) {
				$status = 'absent';
			} elseif ( $roll > $base + 0.06 ) {
				$status = 'late';
			}
			cse_save_attendance_row( $student['id'], $date, $status );
			$result['attendance']++;
		}
	}

	/* ------------------------------------------------------------- marks */
	foreach ( $student_ids as $student ) {
		$year = $student['year'];
		if ( empty( $subjects_by_year[ $year ] ) ) {
			continue;
		}
		foreach ( $subjects_by_year[ $year ] as $subject_id ) {
			$jitter   = ( mt_rand( 0, 100 ) / 100 - 0.5 ) * 0.16;
			$ability  = max( 0.3, min( 1.0, $student['ability'] + $jitter ) );
			$internal = (int) round( 40 * $ability );
			$external = (int) round( 60 * $ability );
			cse_save_mark_row( $student['id'], $subject_id, $internal, $external );
			$result['marks']++;
		}
	}

	/* --------------------------------------------------------- timetable */
	$periods = array( 1, 2, 3, 5, 6 );
	$classes = array();
	foreach ( $cohorts as $cohort ) {
		$classes[ $cohort[0] . '-' . $cohort[1] ] = array( $cohort[0], $cohort[1] );
	}

	foreach ( $classes as $class ) {
		list( $year, $section ) = $class;
		$pool                   = isset( $subjects_by_year[ $year ] ) ? $subjects_by_year[ $year ] : array();
		if ( empty( $pool ) ) {
			continue;
		}
		$counter = 0;
		foreach ( cse_days() as $day_index => $day ) {
			foreach ( $periods as $period_index => $period ) {
				$subject_id = $pool[ $counter % count( $pool ) ];
				$counter++;
				$room = ( 6 === $period ) ? 'Lab-' . ( ( $day_index % 3 ) + 1 ) : 'CS-' . ( 101 + ( $period_index % 4 ) );
				cse_save_timetable_slot( $year, $section, $day, $period, $subject_id, $room );
				$result['slots']++;
			}
		}
	}

	/* ----------------------------------------------------------- notices */
	$notices = array(
		array(
			'title'    => '[Sample] Mid-semester examination timetable',
			'body'     => 'Illustrative notice only: the CSE mid-semester examination is planned for next month. Check official City University Bangladesh channels for confirmed dates and seating arrangements.',
			'audience' => 'All students',
			'pinned'   => true,
		),
		array(
			'title'    => '[Sample] Attendance follow-up',
			'body'     => 'Illustrative notice only: students are encouraged to review their attendance with the department office. This demo record does not describe any real student or university action.',
			'audience' => '3rd Year — Section A',
			'pinned'   => true,
		),
		array(
			'title'    => '[Sample] Database systems laboratory assessment',
			'body'     => 'Illustrative notice only: a laboratory assessment is shown here as example portal content. Confirm actual course codes, schedules, and requirements with City University Bangladesh.',
			'audience' => '3rd Year — Section A',
			'pinned'   => false,
		),
		array(
			'title'    => '[Sample] Technology industry visit',
			'body'     => 'Illustrative notice only: this example describes a possible technology-industry visit for CSE students. It is not an official City University Bangladesh event announcement.',
			'audience' => '4th Year — Section A',
			'pinned'   => false,
		),
		array(
			'title'    => '[Sample] Semester fee reminder',
			'body'     => 'Illustrative notice only: fee amounts and deadlines in demo records are placeholders. Refer to official City University Bangladesh accounts channels for current fees and payment instructions.',
			'audience' => 'All students',
			'pinned'   => false,
		),
	);

	foreach ( $notices as $notice ) {
		if ( cse_insert_notice( $notice ) ) {
			$result['notices']++;
		}
	}

	return $result;
}

/**
 * Import handler.
 *
 * @return void
 */
function cse_handle_import_demo() {
	cse_require_manager();
	check_admin_referer( 'cse_import_demo', 'cse_nonce' );

	cse_import_demo_data();

	cse_finish( array( 'cse_notice' => 'demo_imported' ) );
}
add_action( 'admin_post_cse_import_demo', 'cse_handle_import_demo' );
