<?php
/**
 * Theme setup: supports, assets, content types, meta boxes and activation.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme supports and menu locations.
 */
function cse_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array( 'primary' => 'Primary Menu' ) );
}
add_action( 'after_setup_theme', 'cse_theme_setup' );

/**
 * Front-end assets.
 */
function cse_enqueue_assets() {
	wp_enqueue_style( 'cse-fonts', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'cse-style', get_stylesheet_uri(), array( 'cse-fonts' ), CSE_THEME_VERSION );
	wp_enqueue_style( 'cse-app', CSE_THEME_URI . '/assets/css/app.css', array( 'cse-style' ), CSE_THEME_VERSION );
	wp_enqueue_style( 'cse-branding', CSE_THEME_URI . '/assets/css/branding.css', array( 'cse-app' ), CSE_THEME_VERSION );
	wp_enqueue_script(
		'cse-app',
		CSE_THEME_URI . '/assets/js/app.js',
		array(),
		CSE_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cse_enqueue_assets' );

/**
 * Register the department content types.
 */
function cse_register_post_types() {
	register_post_type(
		'cse_student',
		array(
			'labels'        => array(
				'name'          => 'Students',
				'singular_name' => 'Student',
				'add_new'       => 'Add Student',
				'add_new_item'  => 'Add Student',
				'edit_item'     => 'Edit Student',
				'new_item'      => 'New Student',
				'view_item'     => 'View Student',
				'search_items'  => 'Search Students',
				'not_found'     => 'No students found',
			),
			'public'             => true,
			'exclude_from_search' => true,
			'has_archive'        => false,
			'rewrite'            => array(
				'slug'       => 'students',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 20,
			'supports'      => array( 'title' ),
			'show_in_rest'  => false,
		)
	);

	register_post_type(
		'cse_subject',
		array(
			'labels'        => array(
				'name'          => 'Subjects',
				'singular_name' => 'Subject',
				'add_new'       => 'Add Subject',
				'add_new_item'  => 'Add Subject',
				'edit_item'     => 'Edit Subject',
				'search_items'  => 'Search Subjects',
				'not_found'     => 'No subjects found',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array(
				'slug'       => 'subjects',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-book-alt',
			'menu_position' => 21,
			'supports'      => array( 'title' ),
			'show_in_rest'  => false,
		)
	);

	register_post_type(
		'cse_notice',
		array(
			'labels'        => array(
				'name'          => 'Notices',
				'singular_name' => 'Notice',
				'add_new'       => 'Add Notice',
				'add_new_item'  => 'Add Notice',
				'edit_item'     => 'Edit Notice',
				'search_items'  => 'Search Notices',
				'not_found'     => 'No notices found',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array(
				'slug'       => 'notices',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-megaphone',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor' ),
			'show_in_rest'  => false,
		)
	);
}
add_action( 'init', 'cse_register_post_types' );

/**
 * Keep student records, grades, attendance and fees private.
 * Public read-only rendering still disclosed personal and financial records.
 *
 * The front page is deliberately NOT guarded: opening the site URL must
 * show the public landing page in front-page.php, not bounce every
 * visitor to wp-login.php. That template only renders the dashboard
 * (watchlist, fee follow-ups, aggregates) for coordinators and shows a
 * sign-in prompt plus public notices to everyone else, so no personal
 * or financial data is exposed there. The record-level screens below
 * still require a coordinator and redirect anonymous visitors to sign in.
 *
 * @return void
 */
function cse_guard_sensitive_pages() {
	if ( is_admin() || cse_can_manage() ) {
		return;
	}

	$private_slugs    = array( 'students', 'attendance', 'marks', 'fees' );
	$requires_manager = is_singular( 'cse_student' ) || is_page( $private_slugs );

	// exclude_from_search only covers plain searches. A visitor can still ask
	// for ?s=…&post_type=cse_student or the matching feed by hand.
	if ( in_array( 'cse_student', (array) get_query_var( 'post_type' ), true ) ) {
		$requires_manager = true;
	}

	if ( is_page() ) {
		$template = get_page_template_slug( get_queried_object_id() );
		$private_templates = array(
			'page-templates/students.php',
			'page-templates/attendance.php',
			'page-templates/marks.php',
			'page-templates/fees.php',
		);
		$requires_manager = $requires_manager || in_array( $template, $private_templates, true );
	}

	if ( ! $requires_manager ) {
		return;
	}

	nocache_headers();
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}

	wp_die(
		esc_html__( 'You do not have permission to view department records.', 'cse-dept' ),
		esc_html__( 'Forbidden', 'cse-dept' ),
		array( 'response' => 403 )
	);
}
add_action( 'template_redirect', 'cse_guard_sensitive_pages', 1 );

/**
 * Hide students from the public XML sitemap and oEmbed endpoint.
 *
 * Both publish the name of every "viewable" post, which would list the whole
 * roll. Coordinators keep the normal view/preview links.
 *
 * @param bool         $is_viewable Whether the type is publicly viewable.
 * @param WP_Post_Type $post_type   Post type object.
 * @return bool
 */
function cse_hide_students_from_public( $is_viewable, $post_type ) {
	if ( 'cse_student' === $post_type->name && ! cse_can_manage() ) {
		return false;
	}
	return $is_viewable;
}
add_filter( 'is_post_type_viewable', 'cse_hide_students_from_public', 10, 2 );

/* -------------------------------------------------------------------------
 * Meta boxes
 * ---------------------------------------------------------------------- */

/**
 * Render one labelled meta field.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key (also used as the field name).
 * @param string $label   Field label.
 * @param string $type    text|email|tel|date|number|textarea|select|checkbox.
 * @param array  $options Options for a select field.
 * @param array  $attrs   Extra attributes for an input (placeholder, min, max, step).
 *                        `default` pre-fills a record that has never been saved.
 * @return void
 */
function cse_meta_input( $post_id, $key, $label, $type = 'text', $options = array(), $attrs = array() ) {
	$value = get_post_meta( $post_id, $key, true );
	if ( isset( $attrs['default'] ) && ! metadata_exists( 'post', $post_id, $key ) ) {
		$value = $attrs['default'];
	}
	unset( $attrs['default'] );
	if ( 'number' === $type && 0 === (int) $value ) {
		$value = '';
	}
	$extra = '';
	foreach ( $attrs as $attr => $attr_value ) {
		$extra .= sprintf( ' %s="%s"', esc_attr( $attr ), esc_attr( (string) $attr_value ) );
	}
	$name  = esc_attr( $key );
	$id    = esc_attr( $key );

	echo '<p class="cse-field" style="margin:0 0 12px;">';
	if ( 'checkbox' !== $type ) {
		echo '<label class="cse-label" for="' . $id . '">' . esc_html( $label ) . '</label>';
	}

	if ( 'select' === $type ) {
		echo '<select class="cse-input" id="' . $id . '" name="' . $name . '">';
		foreach ( $options as $opt_value => $opt_label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( (string) $opt_value ),
				selected( (string) $value, (string) $opt_value, false ),
				esc_html( $opt_label )
			);
		}
		echo '</select>';
	} elseif ( 'textarea' === $type ) {
		echo '<textarea class="cse-input" id="' . $id . '" name="' . $name . '" rows="3"' . $extra . '>' . esc_textarea( (string) $value ) . '</textarea>';
	} elseif ( 'checkbox' === $type ) {
		printf(
			'<label class="cse-check"><input type="checkbox" id="%s" name="%s" value="1"%s /> %s</label>',
			$id,
			$name,
			checked( $value, '1', false ),
			esc_html( $label )
		);
	} else {
		printf(
			'<input class="cse-input" id="%s" name="%s" type="%s" value="%s"%s />',
			$id,
			$name,
			esc_attr( $type ),
			esc_attr( (string) $value ),
			$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}

	echo '</p>';
}

/**
 * Register the meta boxes.
 */
function cse_register_meta_boxes() {
	add_meta_box( 'cse-student-details', 'Student details', 'cse_render_student_meta_box', 'cse_student', 'normal', 'high' );
	add_meta_box( 'cse-subject-details', 'Subject details', 'cse_render_subject_meta_box', 'cse_subject', 'normal', 'high' );
	add_meta_box( 'cse-notice-details', 'Notice settings', 'cse_render_notice_meta_box', 'cse_notice', 'side', 'default' );
	add_meta_box( 'cse-student-academics', 'Attendance, marks & fees', 'cse_render_student_summary_box', 'cse_student', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'cse_register_meta_boxes' );

/**
 * Student meta box.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function cse_render_student_meta_box( $post ) {
	wp_nonce_field( 'cse_save_student_meta', 'cse_student_meta_nonce' );

	$years = array(
		1 => '1st Year',
		2 => '2nd Year',
		3 => '3rd Year',
		4 => '4th Year',
	);
	$semesters = array();
	for ( $i = 1; $i <= 8; $i++ ) {
		$semesters[ $i ] = 'Semester ' . $i;
	}

	$this_year = (int) current_datetime()->format( 'Y' );
	$year_attr = array( 'min' => 1950, 'max' => $this_year + 1 );
	$gpa_attr  = array( 'min' => 1, 'max' => 5, 'step' => '0.01', 'placeholder' => 'out of 5.00' );
	$phone     = array( 'placeholder' => '01XXX-XXXXXX' );
	$boards    = cse_choice_options( cse_bd_education_boards(), 'Select board' );

	$districts = array( '' => 'Select district' );
	foreach ( cse_bd_divisions() as $division => $names ) {
		foreach ( $names as $district ) {
			$districts[ $district ] = $district . ' (' . $division . ')';
		}
	}
	asort( $districts );
	$districts = array( '' => 'Select district' ) + $districts;

	echo '<p class="cse-muted" style="margin:0 0 14px;">Enter the student\'s full name in English as the title above. Roll numbers must be unique.</p>';

	cse_meta_section_open( 'Personal' );
	cse_meta_input( $post->ID, '_cse_name_bn', 'Name in Bangla', 'text', array(), array( 'placeholder' => 'বাংলায় নাম' ) );
	cse_meta_input(
		$post->ID,
		'_cse_gender',
		'Gender',
		'select',
		array(
			'Male'   => 'Male',
			'Female' => 'Female',
			'Other'  => 'Other',
		)
	);
	cse_meta_input( $post->ID, '_cse_dob', 'Date of birth', 'date' );
	cse_meta_input( $post->ID, '_cse_blood_group', 'Blood group', 'select', cse_choice_options( cse_blood_groups(), 'Not known' ) );
	cse_meta_input( $post->ID, '_cse_nationality', 'Nationality', 'text', array(), array( 'default' => 'Bangladeshi' ) );
	cse_meta_input( $post->ID, '_cse_phone', 'Mobile', 'tel', array(), $phone );
	cse_meta_input( $post->ID, '_cse_email', 'Email', 'email' );
	cse_meta_section_close();

	cse_meta_section_open( 'Academic' );
	cse_meta_input( $post->ID, '_cse_roll_no', 'Roll number' );
	cse_meta_input( $post->ID, '_cse_year', 'Current year', 'select', $years );
	cse_meta_input( $post->ID, '_cse_semester', 'Semester', 'select', $semesters );
	cse_meta_input(
		$post->ID,
		'_cse_section',
		'Section',
		'select',
		array(
			'A' => 'Section A',
			'B' => 'Section B',
			'C' => 'Section C',
		)
	);
	cse_meta_input( $post->ID, '_cse_admission_year', 'Admission year', 'number', array(), $year_attr + array( 'default' => $this_year ) );
	cse_meta_input(
		$post->ID,
		'_cse_status',
		'Enrollment status',
		'select',
		array(
			'active'    => 'Active',
			'inactive'  => 'Inactive',
			'graduated' => 'Graduated',
		)
	);
	cse_meta_section_close();

	cse_meta_section_open( 'Family and guardian' );
	cse_meta_input( $post->ID, '_cse_father_name', 'Father\'s name' );
	cse_meta_input( $post->ID, '_cse_mother_name', 'Mother\'s name' );
	cse_meta_input( $post->ID, '_cse_guardian_name', 'Guardian name' );
	cse_meta_input( $post->ID, '_cse_guardian_relation', 'Guardian relation', 'select', cse_choice_options( cse_guardian_relations(), 'Select relation' ) );
	cse_meta_input( $post->ID, '_cse_guardian_phone', 'Guardian mobile', 'tel', array(), $phone );
	cse_meta_section_close();

	cse_meta_section_open( 'Address' );
	cse_meta_input( $post->ID, '_cse_address', 'Present address', 'textarea' );
	cse_meta_input( $post->ID, '_cse_permanent_address', 'Permanent address', 'textarea', array(), array( 'placeholder' => 'Village / road, upazila' ) );
	cse_meta_input( $post->ID, '_cse_district', 'Home district', 'select', $districts );
	cse_meta_section_close();

	cse_meta_section_open( 'SSC / equivalent' );
	cse_meta_input( $post->ID, '_cse_ssc_board', 'Board', 'select', $boards );
	cse_meta_input( $post->ID, '_cse_ssc_year', 'Passing year', 'number', array(), $year_attr );
	cse_meta_input( $post->ID, '_cse_ssc_gpa', 'GPA', 'number', array(), $gpa_attr );
	cse_meta_section_close();

	cse_meta_section_open( 'HSC / equivalent' );
	cse_meta_input( $post->ID, '_cse_hsc_board', 'Board', 'select', $boards );
	cse_meta_input( $post->ID, '_cse_hsc_year', 'Passing year', 'number', array(), $year_attr );
	cse_meta_input( $post->ID, '_cse_hsc_gpa', 'GPA', 'number', array(), $gpa_attr );
	cse_meta_section_close();
}

/**
 * Turn a plain list into select options with an empty first choice.
 *
 * @param string[] $choices Values.
 * @param string   $empty   Label for the empty choice.
 * @return array<string,string>
 */
function cse_choice_options( $choices, $empty ) {
	return array( '' => $empty ) + array_combine( $choices, $choices );
}

/**
 * Open a titled group of meta fields.
 *
 * @param string $title Group title.
 * @return void
 */
function cse_meta_section_open( $title ) {
	printf( '<fieldset class="cse-fieldset"><legend>%s</legend><div class="cse-form-grid cse-form-grid--meta">', esc_html( $title ) );
}

/**
 * Close a group opened by cse_meta_section_open().
 *
 * @return void
 */
function cse_meta_section_close() {
	echo '</div></fieldset>';
}

/**
 * Ask for the student name instead of a generic "Add title".
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Current post.
 * @return string
 */
function cse_student_title_placeholder( $text, $post ) {
	return 'cse_student' === $post->post_type ? 'Student full name' : $text;
}
add_filter( 'enter_title_here', 'cse_student_title_placeholder', 10, 2 );

/**
 * Subject meta box.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function cse_render_subject_meta_box( $post ) {
	wp_nonce_field( 'cse_save_subject_meta', 'cse_subject_meta_nonce' );

	$years = array(
		1 => '1st Year',
		2 => '2nd Year',
		3 => '3rd Year',
		4 => '4th Year',
	);
	$semesters = array();
	for ( $i = 1; $i <= 8; $i++ ) {
		$semesters[ $i ] = 'Semester ' . $i;
	}

	echo '<div class="cse-form-grid">';
	echo '<div>';
	cse_meta_input( $post->ID, '_cse_code', 'Course code' );
	cse_meta_input( $post->ID, '_cse_credits', 'Credits', 'number' );
	echo '</div><div>';
	cse_meta_input( $post->ID, '_cse_year', 'Year', 'select', $years );
	cse_meta_input( $post->ID, '_cse_semester', 'Semester', 'select', $semesters );
	cse_meta_input( $post->ID, '_cse_faculty', 'Faculty' );
	echo '</div></div>';
}

/**
 * Notice meta box.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function cse_render_notice_meta_box( $post ) {
	wp_nonce_field( 'cse_save_notice_meta', 'cse_notice_meta_nonce' );

	cse_meta_input( $post->ID, '_cse_audience', 'Audience' );
	cse_meta_input( $post->ID, '_cse_pinned', 'Pinned', 'checkbox' );
	echo '<p class="cse-muted" style="margin:6px 0 0;">Pinned notices appear first on the notice board and on the dashboard.</p>';
}

/**
 * Read-only summary box on the student edit screen.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function cse_render_student_summary_box( $post ) {
	$detail = cse_get_student_detail( (int) $post->ID );
	if ( ! $detail ) {
		return;
	}

	$summary = $detail['summary'];
	$total   = 0;
	$paid    = 0;
	foreach ( $detail['fees'] as $fee ) {
		$total += (int) $fee->amount;
		$paid  += (int) $fee->paid;
	}

	echo '<div class="cse-stack" style="gap:10px;">';
	echo '<p style="margin:0;" class="cse-muted">Attendance: <strong style="color:#0f172a;">' . esc_html( null === $summary['pct'] ? '—' : $summary['pct'] . '%' ) . '</strong> (' . (int) $summary['attended'] . '/' . (int) $summary['held'] . ' sessions)</p>';
	echo '<p style="margin:0;" class="cse-muted">Subjects with marks: <strong style="color:#0f172a;">' . count( $detail['marks'] ) . '</strong></p>';
	echo '<p style="margin:0;" class="cse-muted">Fee balance: <strong style="color:#0f172a;">' . esc_html( cse_bdt( $total - $paid ) ) . '</strong></p>';
	echo '<p style="margin:0;" class="cse-muted">Ledger rows: ' . count( $detail['fees'] ) . '</p>';
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Meta saves
 * ---------------------------------------------------------------------- */

/**
 * Save student meta.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function cse_save_student_meta( $post_id ) {
	if ( ! isset( $_POST['cse_student_meta_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['cse_student_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'cse_save_student_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$text_fields = array(
		'_cse_gender',
		'_cse_section',
		'_cse_guardian_name',
		'_cse_address',
		'_cse_status',
	);
	foreach ( $text_fields as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	foreach ( array( '_cse_phone', '_cse_guardian_phone' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, cse_format_bd_phone( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) );
		}
	}
	foreach ( array_keys( cse_student_extra_fields() ) as $name ) {
		if ( isset( $_POST[ '_cse_' . $name ] ) ) {
			update_post_meta( $post_id, '_cse_' . $name, cse_sanitize_student_field( $name, wp_unslash( $_POST[ '_cse_' . $name ] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
	}

	if ( isset( $_POST['_cse_roll_no'] ) ) {
		$roll    = strtoupper( sanitize_text_field( wp_unslash( $_POST['_cse_roll_no'] ) ) );
		$current = (string) get_post_meta( $post_id, '_cse_roll_no', true );
		if ( '' !== $roll && cse_find_student_by_roll( $roll, $post_id ) ) {
			// Keep the previous roll number and tell the coordinator why.
			cse_flag_duplicate_roll( $roll );
			$roll = $current;
		}
		if ( '' === $roll ) {
			$roll = 'CSE' . (int) $post_id;
		}
		update_post_meta( $post_id, '_cse_roll_no', $roll );
	}
	if ( isset( $_POST['_cse_email'] ) ) {
		update_post_meta( $post_id, '_cse_email', sanitize_email( wp_unslash( $_POST['_cse_email'] ) ) );
	}
	if ( isset( $_POST['_cse_dob'] ) ) {
		$dob = sanitize_text_field( wp_unslash( $_POST['_cse_dob'] ) );
		if ( '' === $dob || cse_is_valid_date( $dob ) ) {
			update_post_meta( $post_id, '_cse_dob', $dob );
		}
	}

	$int_fields = array( '_cse_year', '_cse_semester', '_cse_admission_year' );
	foreach ( $int_fields as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, absint( wp_unslash( $_POST[ $key ] ) ) );
		}
	}

	// Every student gets a fee ledger entry once, mirroring the enrolment flow.
	if ( ! get_post_meta( $post_id, '_cse_fee_seeded', true ) ) {
		cse_add_fee_record(
			$post_id,
			'[Sample] Current semester tuition — verify with Accounts',
			62500,
			0,
			cse_today( '+21 days' )
		);
		update_post_meta( $post_id, '_cse_fee_seeded', 1 );
	}
}
add_action( 'save_post_cse_student', 'cse_save_student_meta' );

/**
 * Carry a rejected roll number over the redirect that follows a save.
 *
 * @param string $roll Rejected roll number.
 * @return void
 */
function cse_flag_duplicate_roll( $roll ) {
	add_filter(
		'redirect_post_location',
		function ( $location ) use ( $roll ) {
			return add_query_arg( 'cse_duplicate_roll', rawurlencode( $roll ), $location );
		}
	);
}

/**
 * Explain on the edit screen why a roll number was not saved.
 *
 * @return void
 */
function cse_duplicate_roll_notice() {
	$screen = get_current_screen();
	$roll   = cse_query_arg( 'cse_duplicate_roll' );
	if ( ! $screen || 'cse_student' !== $screen->post_type || '' === $roll ) {
		return;
	}

	$owner = cse_find_student_by_roll( $roll, isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html(
			sprintf(
				'Roll number %1$s already belongs to %2$s, so it was not used. Everything else was saved. Enter a different roll number and update the record.',
				$roll,
				$owner ? get_the_title( $owner ) : 'another student'
			)
		)
	);
}
add_action( 'admin_notices', 'cse_duplicate_roll_notice' );

/**
 * Drop the one-off duplicate notice from the address bar after it is shown.
 *
 * @param string[] $args Removable query arguments.
 * @return string[]
 */
function cse_removable_query_args( $args ) {
	return array_merge( $args, array( 'cse_duplicate_roll', 'cse_flash' ) );
}
add_filter( 'removable_query_args', 'cse_removable_query_args' );

/**
 * Save subject meta.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function cse_save_subject_meta( $post_id ) {
	if ( ! isset( $_POST['cse_subject_meta_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['cse_subject_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'cse_save_subject_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['_cse_code'] ) ) {
		update_post_meta( $post_id, '_cse_code', strtoupper( sanitize_text_field( wp_unslash( $_POST['_cse_code'] ) ) ) );
	}
	if ( isset( $_POST['_cse_faculty'] ) ) {
		update_post_meta( $post_id, '_cse_faculty', sanitize_text_field( wp_unslash( $_POST['_cse_faculty'] ) ) );
	}
	foreach ( array( '_cse_year', '_cse_semester', '_cse_credits' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, absint( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}
add_action( 'save_post_cse_subject', 'cse_save_subject_meta' );

/**
 * Save notice meta.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function cse_save_notice_meta( $post_id ) {
	if ( ! isset( $_POST['cse_notice_meta_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['cse_notice_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'cse_save_notice_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['_cse_audience'] ) ) {
		update_post_meta( $post_id, '_cse_audience', sanitize_text_field( wp_unslash( $_POST['_cse_audience'] ) ) );
	}
	update_post_meta( $post_id, '_cse_pinned', isset( $_POST['_cse_pinned'] ) ? 1 : 0 );
}
add_action( 'save_post_cse_notice', 'cse_save_notice_meta' );

/* -------------------------------------------------------------------------
 * Admin list columns
 * ---------------------------------------------------------------------- */

/**
 * Add roster columns to the student list.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function cse_student_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$new['cse_roll'] = 'Roll no';
		}
		$new[ $key ] = $label;
	}
	$new['cse_year']       = 'Year';
	$new['cse_section']    = 'Section';
	$new['cse_district']   = 'Home district';
	$new['cse_attendance'] = 'Attendance';
	$new['cse_status_col'] = 'Status';
	return $new;
}
add_filter( 'manage_cse_student_posts_columns', 'cse_student_columns' );

/**
 * Render custom student columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function cse_student_column_content( $column, $post_id ) {
	static $map = null;
	if ( null === $map ) {
		$map = cse_attendance_map();
	}

	$id = (int) $post_id;
	switch ( $column ) {
		case 'cse_roll':
			echo esc_html( (string) get_post_meta( $id, '_cse_roll_no', true ) );
			break;
		case 'cse_year':
			echo esc_html( cse_year_label( (int) get_post_meta( $id, '_cse_year', true ) ) );
			break;
		case 'cse_section':
			echo esc_html( (string) ( get_post_meta( $id, '_cse_section', true ) ? get_post_meta( $id, '_cse_section', true ) : 'A' ) );
			break;
		case 'cse_district':
			$district = (string) get_post_meta( $id, '_cse_district', true );
			echo esc_html( '' !== $district ? $district : '—' );
			break;
		case 'cse_attendance':
			$pct = isset( $map[ $id ] ) ? $map[ $id ]['pct'] : null;
			echo esc_html( null === $pct ? '—' : $pct . '%' );
			break;
		case 'cse_status_col':
			echo esc_html( ucfirst( (string) ( get_post_meta( $id, '_cse_status', true ) ? get_post_meta( $id, '_cse_status', true ) : 'active' ) ) );
			break;
	}
}
add_action( 'manage_cse_student_posts_custom_column', 'cse_student_column_content', 10, 2 );

/* -------------------------------------------------------------------------
 * Activation
 * ---------------------------------------------------------------------- */

/**
 * Grant the department capability to administrators and editors.
 */
function cse_register_caps() {
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( $role ) {
			$role->add_cap( 'cse_manage_department' );
		}
	}
}

/**
 * Create the department pages that use the bundled templates.
 */
function cse_ensure_pages() {
	$pages = array(
		'students'   => array( 'Students', 'page-templates/students.php' ),
		'attendance' => array( 'Attendance', 'page-templates/attendance.php' ),
		'marks'      => array( 'Marks & Results', 'page-templates/marks.php' ),
		'timetable'  => array( 'Timetable', 'page-templates/timetable.php' ),
		'notices'    => array( 'Notice Board', 'page-templates/notices.php' ),
		'fees'       => array( 'Fees', 'page-templates/fees.php' ),
	);

	foreach ( $pages as $slug => $config ) {
		$page    = get_page_by_path( $slug );
		$page_id = 0;

		if ( $page ) {
			$page_id = (int) $page->ID;
		} else {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $config[0],
					'post_name'    => $slug,
					'post_content' => '',
				)
			);
		}

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', $config[1] );
		}
	}
}

/**
 * Full activation routine.
 */
function cse_activate() {
	cse_install_tables();
	cse_register_caps();
	cse_ensure_pages();
	update_option( 'cse_db_version', CSE_DB_VERSION );
}
add_action( 'after_switch_theme', 'cse_activate' );

/**
 * Flush permalinks once after activation (CPTs are registered by then).
 */
function cse_flush_rewrites() {
	if ( get_option( 'cse_rewrites_flushed' ) !== CSE_THEME_VERSION ) {
		flush_rewrite_rules();
		update_option( 'cse_rewrites_flushed', CSE_THEME_VERSION );
	}
}
add_action( 'init', 'cse_flush_rewrites', 99 );

/**
 * Re-run install steps when the data version changes.
 */
function cse_maybe_upgrade() {
	if ( get_option( 'cse_db_version' ) !== CSE_DB_VERSION ) {
		cse_install_tables();
		cse_register_caps();
		cse_ensure_pages();
		cse_demo_fill_missing_details();
		update_option( 'cse_db_version', CSE_DB_VERSION );
	}
}
add_action( 'init', 'cse_maybe_upgrade', 4 );
