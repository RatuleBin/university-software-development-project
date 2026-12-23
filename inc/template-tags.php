<?php
/**
 * Formatting and UI helpers shared by templates and admin screens.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current user may manage department records.
 *
 * @return bool
 */
function cse_can_manage() {
	return current_user_can( 'cse_manage_department' ) || current_user_can( 'manage_options' );
}

/**
 * Format an amount in Bangladeshi taka.
 *
 * @param int|float $amount Amount in BDT.
 * @return string
 */
function cse_bdt( $amount ) {
	return "৳ " . number_format_i18n( (float) $amount );
}

/**
 * UGC uniform grading scale used by City University Bangladesh, best first.
 *
 * @return array<int,array{min:int,range:string,grade:string,points:float,tone:string}>
 */
function cse_grade_scale() {
	return array(
		array( 'min' => 80, 'range' => '80 – 100', 'grade' => 'A+', 'points' => 4.00, 'tone' => 'emerald' ),
		array( 'min' => 75, 'range' => '75 – 79', 'grade' => 'A', 'points' => 3.75, 'tone' => 'emerald' ),
		array( 'min' => 70, 'range' => '70 – 74', 'grade' => 'A-', 'points' => 3.50, 'tone' => 'emerald' ),
		array( 'min' => 65, 'range' => '65 – 69', 'grade' => 'B+', 'points' => 3.25, 'tone' => 'sky' ),
		array( 'min' => 60, 'range' => '60 – 64', 'grade' => 'B', 'points' => 3.00, 'tone' => 'sky' ),
		array( 'min' => 55, 'range' => '55 – 59', 'grade' => 'B-', 'points' => 2.75, 'tone' => 'sky' ),
		array( 'min' => 50, 'range' => '50 – 54', 'grade' => 'C+', 'points' => 2.50, 'tone' => 'amber' ),
		array( 'min' => 45, 'range' => '45 – 49', 'grade' => 'C', 'points' => 2.25, 'tone' => 'amber' ),
		array( 'min' => 40, 'range' => '40 – 44', 'grade' => 'D', 'points' => 2.00, 'tone' => 'amber' ),
		array( 'min' => 0, 'range' => 'Below 40', 'grade' => 'F', 'points' => 0.00, 'tone' => 'rose' ),
	);
}

/**
 * Credit-weighted grade point average out of 4.00.
 *
 * @param array $marks Rows with `total` and `credits`.
 * @return float|null Null when no graded credits exist.
 */
function cse_gpa( $marks ) {
	$credits = 0;
	$points  = 0.0;
	foreach ( $marks as $mark ) {
		$credits += (int) $mark['credits'];
		$points  += (int) $mark['credits'] * cse_grade( (int) $mark['total'] )['points'];
	}
	return $credits > 0 ? round( $points / $credits, 2 ) : null;
}

/**
 * Grade for a percentage total.
 *
 * @param int $total 0-100.
 * @return array{grade:string,points:float,tone:string}
 */
function cse_grade( $total ) {
	$total = (int) $total;
	$scale = cse_grade_scale();
	foreach ( $scale as $step ) {
		if ( $total >= $step['min'] ) {
			return $step;
		}
	}
	return end( $scale );
}

/**
 * Colour tone for an attendance percentage.
 *
 * @param int|null $pct Percentage.
 * @return string
 */
function cse_attendance_tone( $pct ) {
	if ( null === $pct || '' === $pct ) {
		return 'slate';
	}
	$pct = (int) $pct;
	if ( $pct >= 85 ) {
		return 'emerald';
	}
	if ( $pct >= 75 ) {
		return 'sky';
	}
	if ( $pct >= 60 ) {
		return 'amber';
	}
	return 'rose';
}

/**
 * Fee status for a demand and payment pair.
 *
 * @param int $amount Demand.
 * @param int $paid   Paid.
 * @return string paid|partial|pending
 */
function cse_fee_status( $amount, $paid ) {
	$amount = (int) $amount;
	$paid   = (int) $paid;
	if ( $amount > 0 && $paid >= $amount ) {
		return 'paid';
	}
	if ( $paid > 0 ) {
		return 'partial';
	}
	return 'pending';
}

/**
 * Readable label and tone for a fee status.
 *
 * @param string $status Status key.
 * @return array{label:string,tone:string}
 */
function cse_fee_status_label( $status ) {
	if ( 'paid' === $status ) {
		return array( 'label' => 'Cleared', 'tone' => 'emerald' );
	}
	if ( 'partial' === $status ) {
		return array( 'label' => 'Partial', 'tone' => 'amber' );
	}
	return array( 'label' => 'Pending', 'tone' => 'rose' );
}

/**
 * Echo a pill badge.
 *
 * @param string $text  Label.
 * @param string $tone  slate|emerald|sky|amber|rose|indigo|violet.
 * @return void
 */
function cse_badge( $text, $tone = 'slate' ) {
	printf(
		'<span class="cse-badge cse-badge--%s">%s</span>',
		esc_attr( $tone ),
		esc_html( $text )
	);
}

/**
 * Echo a progress bar.
 *
 * @param int|null $value 0-100.
 * @param string   $tone  Colour tone.
 * @return void
 */
function cse_progress( $value, $tone = 'indigo' ) {
	$value = null === $value ? 0 : max( 0, min( 100, (int) $value ) );
	printf(
		'<span class="cse-progress cse-progress--%s"><span class="cse-progress__bar" style="width:%d%%"></span></span>',
		esc_attr( $tone ),
		$value
	);
}

/**
 * Initials for a name.
 *
 * @param string $name Name.
 * @return string
 */
function cse_initials( $name ) {
	$parts = preg_split( '/\s+/', trim( (string) $name ) );
	$parts = is_array( $parts ) ? array_filter( $parts ) : array();
	$out   = '';
	foreach ( array_slice( array_values( $parts ), 0, 2 ) as $part ) {
		// mb_substr keeps Bangla letters whole; a cut byte would print nothing.
		$out .= strtoupper( mb_substr( $part, 0, 1 ) );
	}
	return '' !== $out ? $out : '?';
}

/**
 * Echo an initials avatar.
 *
 * @param string $name  Name.
 * @param string $tone  Colour tone.
 * @param string $class Extra classes.
 * @return void
 */
function cse_avatar( $name, $tone = 'indigo', $class = '' ) {
	printf(
		'<span class="cse-avatar cse-avatar--%s %s">%s</span>',
		esc_attr( $tone ),
		esc_attr( $class ),
		esc_html( cse_initials( $name ) )
	);
}

/**
 * Echo one titled card of label/value rows on the student profile.
 *
 * @param string $title Card title.
 * @param array  $rows  Label => array( value, optional second line ).
 * @return void
 */
function cse_profile_card( $title, $rows ) {
	?>
	<div class="cse-card">
		<div class="cse-card__head"><h2><?php echo esc_html( $title ); ?></h2></div>
		<dl class="cse-dl">
			<?php foreach ( $rows as $label => $row ) : ?>
				<div class="cse-dl__row">
					<dt><?php echo esc_html( $label ); ?></dt>
					<dd>
						<?php echo esc_html( '' !== (string) $row[0] ? (string) $row[0] : '—' ); ?>
						<?php if ( ! empty( $row[1] ) ) : ?>
							<span class="cse-cell-sub"><?php echo esc_html( $row[1] ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>
	<?php
}

/**
 * Label for a study year.
 *
 * @param int $year 1-4.
 * @return string
 */
function cse_year_label( $year ) {
	$labels = array(
		1 => '1st Year',
		2 => '2nd Year',
		3 => '3rd Year',
		4 => '4th Year',
	);
	$year   = (int) $year;
	return isset( $labels[ $year ] ) ? $labels[ $year ] : 'Year not set';
}

/**
 * Working days. Friday and Saturday are the weekend in Bangladesh.
 *
 * Departments that also teach on Saturday can add it with the
 * `cse_working_days` filter.
 *
 * @return string[] English day names, first working day first.
 */
function cse_days() {
	return (array) apply_filters( 'cse_working_days', array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday' ) );
}

/**
 * Period numbers.
 *
 * @return int[]
 */
function cse_periods() {
	return array( 1, 2, 3, 4, 5, 6, 7 );
}

/**
 * Clock time for a period.
 *
 * @param int $period Period number.
 * @return string
 */
function cse_period_time( $period ) {
	$times = array(
		1 => '09:00 - 09:55',
		2 => '09:55 - 10:50',
		3 => '11:05 - 12:00',
		4 => '12:00 - 12:55',
		5 => '13:35 - 14:30',
		6 => '14:30 - 15:25',
		7 => '15:25 - 16:20',
	);
	$period = (int) $period;
	return isset( $times[ $period ] ) ? $times[ $period ] : '';
}

/**
 * Permalink of the first page using a given template.
 *
 * @param string $template Template path relative to the theme.
 * @return string
 */
function cse_page_url_by_template( $template ) {
	static $urls = array();
	if ( isset( $urls[ $template ] ) ) {
		return $urls[ $template ];
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_key'               => '_wp_page_template',
			'meta_value'             => $template,
		)
	);

	$urls[ $template ] = empty( $query->posts ) ? '' : (string) get_permalink( (int) $query->posts[0] );
	return $urls[ $template ];
}

/**
 * Department navigation links.
 *
 * @return array<string,string>
 */
function cse_nav_links() {
	$map = array(
		'Students'   => 'page-templates/students.php',
		'Attendance' => 'page-templates/attendance.php',
		'Marks'      => 'page-templates/marks.php',
		'Timetable'  => 'page-templates/timetable.php',
		'Notices'    => 'page-templates/notices.php',
		'Fees'       => 'page-templates/fees.php',
	);

	$links = array( 'Dashboard' => home_url( '/' ) );
	foreach ( $map as $label => $template ) {
		$url = cse_page_url_by_template( $template );
		if ( $url ) {
			$links[ $label ] = $url;
		}
	}

	return $links;
}

/**
 * Current request path, trailing-slashed.
 *
 * @return string
 */
function cse_current_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	return trailingslashit( (string) $path );
}

/**
 * Whether a URL matches the current request.
 *
 * @param string $url URL.
 * @return bool
 */
function cse_is_current_url( $url ) {
	if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
		return is_front_page();
	}

	$query = wp_parse_url( $url, PHP_URL_QUERY );
	if ( $query ) {
		parse_str( $query, $args );
		if ( isset( $args['page_id'] ) && is_scalar( $args['page_id'] ) ) {
			return is_page( (int) $args['page_id'] );
		}
	}

	$path = wp_parse_url( $url, PHP_URL_PATH );
	if ( ! $path ) {
		return false;
	}
	return trailingslashit( $path ) === cse_current_path();
}

/**
 * Initials of the logged-in user.
 *
 * @return string
 */
function cse_current_user_initials() {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return '?';
	}
	$name = trim( $user->display_name );
	return cse_initials( '' !== $name ? $name : $user->user_login );
}

/**
 * Status message derived from the cse_flash query argument.
 *
 * The argument must not be called `cse_notice`: that is the query variable of
 * the notice post type, so WordPress would look for a notice with that slug
 * and answer every save with a 404.
 *
 * @return array{message:string,tone:string}|null
 */
function cse_flash_message() {
	if ( empty( $_GET['cse_flash'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}

	$code = sanitize_key( wp_unslash( $_GET['cse_flash'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$messages = array(
		'attendance_saved' => array( 'Attendance saved for the selected date.', 'emerald' ),
		'marks_saved'      => array( 'Marks saved for the selected subject.', 'emerald' ),
		'fee_saved'        => array( 'Payment recorded and the ledger updated.', 'emerald' ),
		'fee_invalid'      => array( 'Payment not recorded. The amount cannot be zero, more than the balance, or take back more than was paid.', 'rose' ),
		'slot_saved'       => array( 'Timetable updated.', 'emerald' ),
		'slot_deleted'     => array( 'Period cleared from the timetable.', 'emerald' ),
		'notice_saved'     => array( 'Notice published to the selected audience.', 'emerald' ),
		'notice_deleted'   => array( 'Notice removed from the board.', 'emerald' ),
		'notice_pinned'    => array( 'Notice pin updated.', 'emerald' ),
		'student_removed'  => array( 'Student record removed from the rolls.', 'emerald' ),
		'subject_saved'    => array( 'Subject added to the curriculum.', 'emerald' ),
		'slot_invalid'     => array( 'That period could not be saved. Check the class, subject and room.', 'rose' ),
		'demo_skipped'     => array( 'Demo dataset not imported because students are already on the rolls.', 'rose' ),
		'demo_renamed'     => array( 'Selected demo student names were updated.', 'emerald' ),
		'demo_rename_incomplete' => array( 'Some selected names could not be updated. Review the remaining matches before retrying.', 'rose' ),
		'demo_imported'    => array( 'Demo dataset imported. Explore the dashboard, directory and registers.', 'emerald' ),
		'empty'            => array( 'No students were selected for this action.', 'rose' ),
		'invalid_date'     => array( 'Enter a valid calendar date before saving attendance.', 'rose' ),
		'missing'          => array( 'Required fields were empty. Please try again.', 'rose' ),
		'duplicate'        => array( 'That course code or roll number already exists.', 'rose' ),
	);

	if ( isset( $messages[ $code ] ) ) {
		return array(
			'message' => $messages[ $code ][0],
			'tone'    => $messages[ $code ][1],
		);
	}

	return null;
}

/**
 * Echo a flash alert when one is queued.
 *
 * @return void
 */
function cse_the_flash() {
	$flash = cse_flash_message();
	if ( ! $flash ) {
		return;
	}
	printf(
		'<div class="cse-alert cse-alert--%s">%s</div>',
		esc_attr( $flash['tone'] ),
		esc_html( $flash['message'] )
	);
}

/**
 * Hidden fields shared by every front-end and admin form.
 *
 * @param string $action  admin-post action name.
 * @param string $nonce   Nonce action.
 * @param string $referer Optional explicit redirect target.
 * @return void
 */
function cse_form_fields( $action, $nonce, $referer = '' ) {
	printf( '<input type="hidden" name="action" value="%s" />', esc_attr( $action ) );
	// Not wp_nonce_field(): it prints an id, and one page holds many forms.
	printf( '<input type="hidden" name="cse_nonce" value="%s" />', esc_attr( wp_create_nonce( $nonce ) ) );
	$target = $referer ? $referer : cse_current_request_url();
	printf( '<input type="hidden" name="redirect_to" value="%s" />', esc_attr( $target ) );
}

/**
 * Current request URL (used as a form redirect target).
 *
 * @return string
 */
function cse_current_request_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';

	// REQUEST_URI already contains the install folder (http://localhost/portal/),
	// so it is appended to the origin rather than to home_url().
	$home   = wp_parse_url( home_url() );
	$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );

	return $origin . remove_query_arg( 'cse_flash', $uri );
}

/**
 * Read a sanitized query argument.
 *
 * @param string $key     Query key.
 * @param string $default Fallback.
 * @return string
 */
function cse_query_arg( $key, $default = '' ) {
	if ( ! isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $default;
	}
	$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return '' !== $value ? $value : $default;
}

/**
 * A date query argument validated as Y-m-d.
 *
 * @param string $key     Query key.
 * @param string $default Fallback.
 * @return string
 */
function cse_query_date( $key, $default = '' ) {
	$value = cse_query_arg( $key, $default );
	return cse_is_valid_date( $value ) ? $value : $default;
}

/**
 * A study year query argument clamped to 1-4.
 *
 * Front-end links use `class_year`; `year` is reserved by WordPress for date
 * archives and turns the page into a 404.
 *
 * @param string $key     Query key.
 * @param int    $default Fallback.
 * @return int
 */
function cse_query_year( $key, $default = 3 ) {
	$value = (int) cse_query_arg( $key, (string) $default );
	return ( $value >= 1 && $value <= 4 ) ? $value : $default;
}

/**
 * Hidden inputs that keep a page identity alive inside GET filter forms.
 *
 * @return void
 */
function cse_page_query_hidden() {
	foreach ( array( 'page_id', 'pagename' ) as $key ) {
		if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			printf(
				'<input type="hidden" name="%s" value="%s" />',
				esc_attr( $key ),
				esc_attr( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
		}
	}
}
