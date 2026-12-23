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

/* -------------------------------------------------------------------------
 * Meta boxes
 * ---------------------------------------------------------------------- */

/**
 * Render one labelled meta field.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key (also used as the field name).
 * @param string $label   Field label.
 * @param string $type    text|email|date|number|textarea|select|checkbox.
 * @param array  $options Options for a select field.
 * @return void
 */
function cse_meta_input( $post_id, $key, $label, $type = 'text', $options = array() ) {
	$value = get_post_meta( $post_id, $key, true );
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
		echo '<textarea class="cse-input" id="' . $id . '" name="' . $name . '" rows="3">' . esc_textarea( (string) $value ) . '</textarea>';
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
			'<input class="cse-input" id="%s" name="%s" type="%s" value="%s" />',
			$id,
			$name,
			esc_attr( $type ),
			esc_attr( (string) $value )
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

	echo '<p class="cse-muted" style="margin:0 0 14px;">The post title is the student name. Roll numbers must be unique.</p>';
	echo '<div class="cse-form-grid">';
	echo '<div>';
	cse_meta_input( $post->ID, '_cse_roll_no', 'Roll number' );
	cse_meta_input( $post->ID, '_cse_email', 'Email', 'email' );
	cse_meta_input( $post->ID, '_cse_phone', 'Mobile', 'text' );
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
	echo '</div><div>';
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
	cse_meta_input( $post->ID, '_cse_admission_year', 'Admission year', 'number' );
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
	echo '</div><div>';
	cse_meta_input( $post->ID, '_cse_guardian_name', 'Guardian name' );
	cse_meta_input( $post->ID, '_cse_guardian_phone', 'Guardian contact' );
	cse_meta_input( $post->ID, '_cse_address', 'Address', 'textarea' );
	echo '</div></div>';
}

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
		'_cse_roll_no',
		'_cse_phone',
		'_cse_gender',
		'_cse_section',
		'_cse_guardian_name',
		'_cse_guardian_phone',
		'_cse_address',
		'_cse_status',
	);
	foreach ( $text_fields as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}

	if ( isset( $_POST['_cse_roll_no'] ) ) {
		$roll = strtoupper( sanitize_text_field( wp_unslash( $_POST['_cse_roll_no'] ) ) );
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
		if ( cse_is_valid_date( $dob ) ) {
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
			gmdate( 'Y-m-d', time() + 21 * DAY_IN_SECONDS )
		);
		update_post_meta( $post_id, '_cse_fee_seeded', 1 );
	}
}
add_action( 'save_post_cse_student', 'cse_save_student_meta' );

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
 * Re-run install steps when the theme version changes.
 */
function cse_maybe_upgrade() {
	if ( get_option( 'cse_db_version' ) !== CSE_DB_VERSION ) {
		cse_install_tables();
		cse_register_caps();
		cse_ensure_pages();
		update_option( 'cse_db_version', CSE_DB_VERSION );
	}
}
add_action( 'init', 'cse_maybe_upgrade', 4 );
