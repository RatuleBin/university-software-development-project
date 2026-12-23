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
	$cursor = current_datetime();

	while ( count( $days ) < $count ) {
		if ( in_array( $cursor->format( 'l' ), cse_days(), true ) ) {
			$days[] = $cursor->format( 'Y-m-d' );
		}
		$cursor = $cursor->modify( '-1 day' );
	}

	sort( $days );
	return $days;
}

/**
 * Fictional sample students: English name => name in Bangla.
 *
 * @return array<string,string>
 */
function cse_demo_student_names() {
	return array(
		'Tanvir Ahmed'      => 'তানভীর আহমেদ',
		'Nusrat Jahan'      => 'নুসরাত জাহান',
		'Mahmudul Hasan'    => 'মাহমুদুল হাসান',
		'Sadia Islam'       => 'সাদিয়া ইসলাম',
		'Raihan Kabir'      => 'রায়হান কবির',
		'Farzana Akter'     => 'ফারজানা আক্তার',
		'Shihab Uddin'      => 'শিহাব উদ্দিন',
		'Tanjila Sultana'   => 'তানজিলা সুলতানা',
		'Fahim Rahman'      => 'ফাহিম রহমান',
		'Samia Haque'       => 'সামিয়া হক',
		'Imran Hossain'     => 'ইমরান হোসেন',
		'Tasnim Chowdhury'  => 'তাসনিম চৌধুরী',
		'Mehedi Hasan'      => 'মেহেদী হাসান',
		'Nabila Islam'      => 'নাবিলা ইসলাম',
		'Arifur Rahman'     => 'আরিফুর রহমান',
		'Jannatul Ferdous'  => 'জান্নাতুল ফেরদৌস',
		'Sakib Ahmed'       => 'সাকিব আহমেদ',
		'Sharmeen Akter'    => 'শারমিন আক্তার',
		'Nafis Uddin'       => 'নাফিস উদ্দিন',
		'Fariha Tasnim'     => 'ফারিহা তাসনিম',
		'Rashedul Islam'    => 'রাশেদুল ইসলাম',
		'Mim Akter'         => 'মিম আক্তার',
		'Nayeem Hossain'    => 'নাঈম হোসেন',
		'Sumaiya Sarker'    => 'সুমাইয়া সরকার',
		'Abdullah Al Mamun' => 'আব্দুল্লাহ আল মামুন',
		'Sadia Rahman'      => 'সাদিয়া রহমান',
		'Rahat Hasan'       => 'রাহাত হাসান',
		'Maliha Ahmed'      => 'মালিহা আহমেদ',
		'Zubair Hossain'    => 'জুবায়ের হোসেন',
		'Anika Sultana'     => 'আনিকা সুলতানা',
		'Rakibul Islam'     => 'রাকিবুল ইসলাম',
		'Ishrat Jahan'      => 'ইশরাত জাহান',
		'Shakib Mahmud'     => 'শাকিব মাহমুদ',
		'Rumana Akter'      => 'রুমানা আক্তার',
		'Adnan Kabir'       => 'আদনান কবির',
		'Nafisa Rahman'     => 'নাফিসা রহমান',
	);
}

/**
 * Bangladeshi details for one sample student.
 *
 * Derived from the position in the list rather than mt_rand(), so a record
 * gets the same details when it is imported and when it is filled in later.
 * Phone numbers stay masked: a made-up one could belong to a real person.
 *
 * @param int $index     Position in cse_demo_student_names().
 * @param int $admission Admission year.
 * @return array<string,string>
 */
function cse_demo_student_details( $index, $admission ) {
	$names   = array_values( cse_demo_student_names() );
	$fathers = array( 'Md. Abdul Karim', 'Md. Rafiqul Islam', 'Md. Nurul Haque', 'Md. Shahjahan Ali', 'Md. Anwar Hossain', 'Md. Delwar Hossain', 'Md. Abul Kalam', 'Md. Mizanur Rahman', 'Md. Habibur Rahman', 'Md. Golam Mostafa', 'Md. Siddiqur Rahman' );
	$mothers = array( 'Rokeya Begum', 'Shahana Parvin', 'Nasima Akter', 'Salma Khatun', 'Hosne Ara Begum', 'Rahima Khatun', 'Kohinoor Begum', 'Ayesha Siddika', 'Monowara Begum', 'Shirin Sultana', 'Fatema Begum', 'Jahanara Begum', 'Rashida Akter' );
	$blood   = array( 'B+', 'O+', 'A+', 'O+', 'B+', 'AB+', 'A+', 'O-', 'B+', 'A-' );

	// Upazila, district, education board.
	$homes = array(
		array( 'Savar', 'Dhaka', 'Dhaka' ),
		array( 'Debidwar', 'Cumilla', 'Cumilla' ),
		array( 'Kaliakair', 'Gazipur', 'Dhaka' ),
		array( 'Patiya', 'Chattogram', 'Chattogram' ),
		array( 'Trishal', 'Mymensingh', 'Mymensingh' ),
		array( 'Godagari', 'Rajshahi', 'Rajshahi' ),
		array( 'Ghatail', 'Tangail', 'Dhaka' ),
		array( 'Dumuria', 'Khulna', 'Jashore' ),
		array( 'Golapganj', 'Sylhet', 'Sylhet' ),
		array( 'Bakerganj', 'Barishal', 'Barishal' ),
		array( 'Pirganj', 'Rangpur', 'Dinajpur' ),
		array( 'Singair', 'Manikganj', 'Dhaka' ),
		array( 'Begumganj', 'Noakhali', 'Cumilla' ),
		array( 'Jhikargacha', 'Jashore', 'Jashore' ),
		array( 'Rupganj', 'Narayanganj', 'Dhaka' ),
		array( 'Sherpur', 'Bogura', 'Rajshahi' ),
		array( 'Birganj', 'Dinajpur', 'Dinajpur' ),
	);

	$index  = max( 0, (int) $index );
	$home   = $homes[ $index % count( $homes ) ];
	$father = $fathers[ $index % count( $fathers ) ];
	$mother = $mothers[ $index % count( $mothers ) ];
	// Most sample guardians are fathers; every fifth one is the mother.
	$by_mother = 4 === $index % 5;

	return array(
		'name_bn'           => isset( $names[ $index ] ) ? $names[ $index ] : '',
		'father_name'       => $father,
		'mother_name'       => $mother,
		'nationality'       => 'Bangladeshi',
		'blood_group'       => $blood[ $index % count( $blood ) ],
		'guardian_name'     => $by_mother ? $mother : $father,
		'guardian_relation' => $by_mother ? 'Mother' : 'Father',
		'permanent_address' => $home[0] . ' Upazila, ' . $home[1] . ' (sample)',
		'district'          => $home[1],
		'ssc_board'         => $home[2],
		'ssc_year'          => (string) ( $admission - 3 ),
		'ssc_gpa'           => number_format( 5 - ( $index * 7 % 13 ) / 10, 2, '.', '' ),
		'hsc_board'         => $home[2],
		'hsc_year'          => (string) ( $admission - 1 ),
		'hsc_gpa'           => number_format( 5 - ( $index * 5 % 14 ) / 10, 2, '.', '' ),
	);
}

/**
 * Fill the Bangladeshi details on sample students imported before they existed.
 *
 * Only touches records from the demo dataset, and only fields that were never
 * saved, so edits and real students are left alone.
 *
 * @return void
 */
function cse_demo_fill_missing_details() {
	$students = get_posts(
		array(
			'post_type'      => 'cse_student',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);
	$names    = array_keys( cse_demo_student_names() );

	foreach ( $students as $student ) {
		$index = array_search( $student->post_title, $names, true );
		if ( false === $index || ! cse_is_sample_email( get_post_meta( $student->ID, '_cse_email', true ) ) ) {
			continue;
		}

		$details = cse_demo_student_details( $index, (int) get_post_meta( $student->ID, '_cse_admission_year', true ) );
		if ( 0 === strpos( (string) get_post_meta( $student->ID, '_cse_guardian_name', true ), 'Guardian of ' ) ) {
			update_post_meta( $student->ID, '_cse_guardian_name', $details['guardian_name'] );
		} else {
			unset( $details['guardian_relation'] );
		}
		unset( $details['guardian_name'] );

		foreach ( $details as $key => $value ) {
			if ( ! metadata_exists( 'post', $student->ID, '_cse_' . $key ) ) {
				update_post_meta( $student->ID, '_cse_' . $key, cse_sanitize_student_field( $key, $value ) );
			}
		}
	}
}

/**
 * Names for new demo imports, in the requested order.
 */
function cse_demo_current_roster() {
	return array(
		'Mohammad Rahman'   => 'মোহাম্মদ রহমান',
		'Tanvir Ahmed'      => 'তানভীর আহমেদ',
		'Nusrat Jahan'      => 'নুসরাত জাহান',
		'Sadia Islam'       => 'সাদিয়া ইসলাম',
		'Arif Hossain'      => 'আরিফ হোসেন',
		'Mehedi Hasan'      => 'মেহেদী হাসান',
		'Farhana Akter'     => 'ফারহানা আক্তার',
		'Sakib Mahmud'      => 'সাকিব মাহমুদ',
		'Tasnim Chowdhury'  => 'তাসনিম চৌধুরী',
		'Fahim Abdullah'    => 'ফাহিম আব্দুল্লাহ',
	);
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
	$roster = cse_demo_current_roster();
	$names = array_keys( $roster );

	$female_names = array(
		'Nusrat Jahan',
		'Sadia Islam',
		'Farhana Akter',
		'Tasnim Chowdhury',
	);

	$cohorts = array(
		array( 1, 'A', 2026, 'CUB-CSE-26-', 1, 2 ),
		array( 2, 'A', 2025, 'CUB-CSE-25-', 1, 2 ),
		array( 3, 'A', 2024, 'CUB-CSE-24-', 1, 2 ),
		array( 3, 'B', 2024, 'CUB-CSE-24B-', 101, 2 ),
		array( 4, 'A', 2023, 'CUB-CSE-23-', 1, 2 ),
	);

	$areas = array( 'Uttara', 'Dhanmondi', 'Mirpur', 'Mohammadpur', 'Savar', 'Ashulia' );

	$student_ids = array();
	$name_index  = 0;
	$weak_indexes = array( 4, 7, 9 );

	foreach ( $cohorts as $cohort ) {
		list( $year, $section, $admission, $prefix, $start, $count ) = $cohort;

		for ( $i = 0; $i < $count; $i++ ) {
			$name    = isset( $names[ $name_index ] ) ? $names[ $name_index ] : 'Student ' . ( $name_index + 1 );
			$weak    = in_array( $name_index, $weak_indexes, true );
			$details = cse_demo_student_details( $name_index, $admission );
			$details['name_bn'] = isset( $roster[ $name ] ) ? $roster[ $name ] : '';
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
				$details + array(
					'name'           => $name,
					'roll_no'        => $roll,
					'email'          => strtolower( $first . '.' . $last . '.' . $suffix . '@students.example' ),
					'phone'          => '+880 1XXX-XXXXXX',
					'gender'         => $is_female ? 'Female' : 'Male',
					'dob'            => ( $admission - 18 - mt_rand( 0, 1 ) ) . '-' . str_pad( (string) mt_rand( 1, 9 ), 2, '0', STR_PAD_LEFT ) . '-' . str_pad( (string) mt_rand( 1, 28 ), 2, '0', STR_PAD_LEFT ),
					'year'           => $year,
					'semester'       => $year * 2 - 1,
					'section'        => $section,
					'admission_year' => $admission,
					'guardian_phone' => '+880 1XXX-XXXXXX',
					'address'        => $areas[ mt_rand( 0, count( $areas ) - 1 ) ] . ', Dhaka (sample)',
					'status'         => 'active',
					'fees'           => array(
						array(
							'term'     => 'Current Semester Tuition (sample)',
							'amount'   => 62500,
							'paid'     => $tuition_paid,
							'due_date' => cse_today( '+21 days' ),
						),
						array(
							'term'     => 'Current Semester Examination Fee (sample)',
							'amount'   => 4500,
							'paid'     => 0 === mt_rand( 0, 3 ) ? 0 : 4500,
							'due_date' => cse_today( '+21 days' ),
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

	$result = cse_import_demo_data();

	cse_finish( array( 'cse_flash' => $result['skipped'] ? 'demo_skipped' : 'demo_imported' ) );
}
add_action( 'admin_post_cse_import_demo', 'cse_handle_import_demo' );

/**
 * Match the first ten records from the legacy demo roster by roll, original
 * title and original synthetic email. Leave edited and non-demo posts alone.
 */
function cse_demo_name_changes() {
	$old_names = array_slice( array_keys( cse_demo_student_names() ), 0, 10 );
	$new_names = array_keys( cse_demo_current_roster() );
	$changes   = array();
	foreach ( $old_names as $index => $old_name ) {
		$first_cohort = $index < 8;
		$suffix       = sprintf( '%03d', $first_cohort ? $index + 1 : $index - 7 );
		$roll         = ( $first_cohort ? 'CUB-CSE-26-' : 'CUB-CSE-25-' ) . $suffix;
		$email        = strtolower( str_replace( ' ', '.', $old_name ) . '.' . $suffix . '@students.example' );
		$matches      = get_posts(
			array(
				'post_type'      => 'cse_student',
				'post_status'    => 'publish',
				'posts_per_page' => 2,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array( 'key' => '_cse_roll_no', 'value' => $roll ),
					array( 'key' => '_cse_email', 'value' => $email ),
				),
			)
		);
		if ( 1 !== count( $matches ) || $matches[0]->post_title !== $old_name || ! current_user_can( 'edit_post', $matches[0]->ID ) ) {
			continue;
		}
		$changes[ $matches[0]->ID ] = array( 'roll' => $roll, 'old' => $old_name, 'new' => $new_names[ $index ] );
	}
	return $changes;
}

/** Apply only explicitly selected, still-matching legacy demo titles. */
function cse_handle_rename_demo_students() {
	cse_require_manager();
	check_admin_referer( 'cse_rename_demo_students', 'cse_nonce' );
	$selection = isset( $_POST['demo_name_ids'] ) && is_array( $_POST['demo_name_ids'] ) ? $_POST['demo_name_ids'] : array();
	$changes   = cse_demo_name_changes();
	$updated   = 0;
	$failed    = 0;
	foreach ( array_unique( array_map( 'absint', array_filter( $selection, 'is_string' ) ) ) as $id ) {
		if ( ! isset( $changes[ $id ] ) ) {
			++$failed;
			continue;
		}
		$result = wp_update_post( array( 'ID' => $id, 'post_title' => $changes[ $id ]['new'] ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			++$failed;
		} else {
			++$updated;
		}
	}
	$flash = $failed ? 'demo_rename_incomplete' : ( $updated ? 'demo_renamed' : 'empty' );
	cse_finish( array( 'cse_flash' => $flash ) );
}
add_action( 'admin_post_cse_rename_demo_students', 'cse_handle_rename_demo_students' );
