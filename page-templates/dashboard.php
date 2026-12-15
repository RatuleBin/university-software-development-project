<?php
/**
 * Template Name: CU Portal — Dashboard
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
if ( ! cu_portal_access() ) {
	get_footer();
	return;
}
$settings = cu_portal_settings();
$all_students = cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) );
$active_students = array_values( array_filter( $all_students, static function ( $student ) { return 'active' === cu_portal_meta( $student->ID, 'cu_status', 'active' ); } ) );
$student_rows = array();
foreach ( $all_students as $student ) {
	$student_rows[] = array( 'post' => $student, 'result' => cu_portal_student_result( $student->ID ) );
}
$scored_rows = array_values( array_filter( $student_rows, static function ( $row ) { return null !== $row['result']['total']; } ) );
usort( $scored_rows, static function ( $a, $b ) { return $b['result']['total'] <=> $a['result']['total']; } );
$class_average = cu_portal_average( array_map( static function ( $row ) { return $row['result']['total']; }, $scored_rows ) );
$attendance_average = cu_portal_average( array_map( static function ( $student ) { return cu_portal_attendance_summary( $student->ID )['percent']; }, $active_students ) );
$at_risk_rows = array_values( array_filter( $student_rows, static function ( $row ) { return in_array( $row['result']['standing']['key'], array( 'watch', 'at-risk', 'critical' ), true ); } ) );
usort( $at_risk_rows, static function ( $a, $b ) { return ( $a['result']['total'] ?? 0 ) <=> ( $b['result']['total'] ?? 0 ); } );
$completed_sessions = cu_portal_records( 'cu_session', array( 'meta_key' => 'cu_date', 'orderby' => 'meta_value', 'order' => 'DESC', 'meta_query' => array( array( 'key' => 'cu_status', 'value' => 'completed', 'compare' => '=' ) ) ) );
$trend_sessions = array_slice( $completed_sessions, 0, 12 );
$trend_sessions = array_reverse( $trend_sessions );
$upcoming_sessions = cu_portal_records( 'cu_session', array( 'meta_key' => 'cu_date', 'meta_value' => wp_date( 'Y-m-d' ), 'meta_compare' => '>=', 'meta_type' => 'DATE', 'orderby' => 'meta_value', 'order' => 'ASC', 'posts_per_page' => 3 ) );
$upcoming_assignments = cu_portal_records( 'cu_assignment', array( 'meta_key' => 'cu_due', 'meta_value' => wp_date( 'Y-m-d\TH:i' ), 'meta_compare' => '>=', 'orderby' => 'meta_value', 'order' => 'ASC', 'posts_per_page' => 3 ) );
$upcoming_exams = cu_portal_records( 'cu_exam', array( 'meta_key' => 'cu_date', 'meta_value' => wp_date( 'Y-m-d' ), 'meta_compare' => '>=', 'meta_type' => 'DATE', 'orderby' => 'meta_value', 'order' => 'ASC', 'posts_per_page' => 2 ) );
$notices = cu_portal_records( 'cu_announcement', array( 'meta_key' => 'cu_pinned', 'orderby' => array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ), 'posts_per_page' => 4 ) );
$pending_grades = cu_portal_get_pending_grades();
$grade_order = array( 'A+' => 0, 'A' => 0, 'A-' => 0, 'B+' => 0, 'B' => 0, 'B-' => 0, 'C+' => 0, 'C' => 0, 'D' => 0, 'F' => 0 );
foreach ( $student_rows as $row ) {
	$grade = $row['result']['grade'];
	if ( isset( $grade_order[ $grade ] ) ) {
		++$grade_order[ $grade ];
	}
}
$grade_colours = array( 'A+' => '#12805c', 'A' => '#22a077', 'A-' => '#ed1c24', 'B+' => '#f26469', 'B' => '#68717a', 'B-' => '#9da3a8', 'C+' => '#d9b46b', 'C' => '#e7ca91', 'D' => '#a86613', 'F' => '#c0334b' );
$distribution_total = max( 1, array_sum( $grade_order ) );
$distribution_stops = array();
$degree = 0;
foreach ( $grade_order as $grade => $count ) {
	if ( ! $count ) {
		continue;
	}
	$next = $degree + ( $count / $distribution_total * 360 );
	$distribution_stops[] = $grade_colours[ $grade ] . ' ' . round( $degree, 1 ) . 'deg ' . round( $next, 1 ) . 'deg';
	$degree = $next;
}
$distribution_css = empty( $distribution_stops ) ? '#e8eaec' : 'conic-gradient(' . implode( ', ', $distribution_stops ) . ')';
$total_pipeline = 0;
$pipeline_graded = 0;
$pipeline_submitted = 0;
$pipeline_missing = 0;
foreach ( cu_portal_records( 'cu_assignment' ) as $assignment ) {
	$grades = get_post_meta( $assignment->ID, 'cu_grades', true );
	$grades = is_array( $grades ) ? $grades : array();
	foreach ( $all_students as $student ) {
		++$total_pipeline;
		$entry = isset( $grades[ $student->ID ] ) && is_array( $grades[ $student->ID ] ) ? $grades[ $student->ID ] : array( 'status' => 'not_submitted', 'marks' => '' );
		if ( isset( $entry['marks'] ) && '' !== $entry['marks'] ) {
			++$pipeline_graded;
		} elseif ( isset( $entry['status'] ) && in_array( $entry['status'], array( 'submitted', 'late', 'returned' ), true ) ) {
			++$pipeline_submitted;
		} else {
			++$pipeline_missing;
		}
	}
}
$total_pipeline = max( 1, $total_pipeline );
$pass_rate = count( $scored_rows ) ? round( count( array_filter( $scored_rows, static function ( $row ) { return $row['result']['total'] >= 40; } ) ) / count( $scored_rows ) * 100 ) : 0;
$first_name = $cu_user = wp_get_current_user();
$first_name = strtok( $cu_user->display_name, ' ' );
$hour = (int) wp_date( 'G' );
$greeting = $hour < 12 ? __( 'Good morning', 'cityu-teacher-portal' ) : ( $hour < 17 ? __( 'Good afternoon', 'cityu-teacher-portal' ) : __( 'Good evening', 'cityu-teacher-portal' ) );
$grade_band = cu_portal_grade_band( $class_average );
$action_html = '<a class="cu-button cu-button-secondary" href="' . esc_url( cu_portal_page_url( 'reports' ) ) . '">↓ ' . esc_html__( 'Reports', 'cityu-teacher-portal' ) . '</a><a class="cu-button" href="' . esc_url( add_query_arg( 'new', '1', cu_portal_page_url( 'attendance' ) ) ) . '">✓ ' . esc_html__( 'Take attendance', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( $greeting . ', ' . $first_name, $settings['course_title'] . ' · ' . __( 'course console', 'cityu-teacher-portal' ), $settings['course_code'] . ' · Section ' . $settings['section'] . ' — ' . $settings['semester'] . ', ' . $settings['academic_year'] . '. ' . count( $completed_sessions ) . ' ' . __( 'classes completed', 'cityu-teacher-portal' ) . ', ' . count( cu_portal_records( 'cu_assignment' ) ) . ' ' . __( 'assessments published', 'cityu-teacher-portal' ) . '.', 'dashboard', $action_html );
cu_portal_notice();
?>
<div class="cu-grid cu-stats-grid cu-section-gap">
	<?php cu_portal_stat_card( __( 'Enrolled students', 'cityu-teacher-portal' ), count( $active_students ) . ' <small>/ ' . count( $all_students ) . '</small>', 'users', 'Section ' . $settings['section'], null, 'brand', esc_html( $settings['credits'] ) . ' credits · ' . esc_html( $settings['schedule_days'] ) ); ?>
	<?php cu_portal_stat_card( __( 'Class average', 'cityu-teacher-portal' ), null === $class_average ? '—' : number_format_i18n( $class_average, 1 ) . '<small>%</small>', 'award', 'Grade ' . $grade_band['grade'], $class_average, 'green', __( 'Highest', 'cityu-teacher-portal' ) . ' ' . ( $scored_rows ? number_format_i18n( $scored_rows[0]['result']['total'], 1 ) . '%' : '—' ) ); ?>
	<?php cu_portal_stat_card( __( 'Attendance rate', 'cityu-teacher-portal' ), null === $attendance_average ? '—' : number_format_i18n( $attendance_average, 1 ) . '<small>%</small>', 'calendar', count( $completed_sessions ) . ' ' . __( 'classes', 'cityu-teacher-portal' ), $attendance_average, ( $attendance_average ?? 100 ) >= (float) $settings['min_attendance'] ? 'green' : 'danger', __( 'Minimum requirement', 'cityu-teacher-portal' ) . ' ' . esc_html( $settings['min_attendance'] ) . '%' ); ?>
	<?php cu_portal_stat_card( __( 'Pending grading', 'cityu-teacher-portal' ), (string) $pending_grades, 'clipboard', __( 'submissions', 'cityu-teacher-portal' ), min( 100, $pending_grades * 3 ), 'amber', '<a href="' . esc_url( cu_portal_page_url( 'assignments' ) ) . '">' . esc_html__( 'Open grading queue →', 'cityu-teacher-portal' ) . '</a>' ); ?>
	<?php cu_portal_stat_card( __( 'Needs attention', 'cityu-teacher-portal' ), (string) count( $at_risk_rows ), 'alert', __( 'students flagged', 'cityu-teacher-portal' ), null, 'danger', '<a href="' . esc_url( cu_portal_page_url( 'results' ) ) . '">' . esc_html__( 'Review results →', 'cityu-teacher-portal' ) . '</a>' ); ?>
</div>

<div class="cu-grid cu-dashboard-main cu-section-gap">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Attendance trend', 'cityu-teacher-portal' ), __( 'Section presence by completed class (late arrivals weighted at 75%)', 'cityu-teacher-portal' ), 'attendance', '<span class="cu-pill cu-pill-green">' . esc_html( number_format_i18n( $attendance_average ?? 0, 1 ) ) . '% ' . esc_html__( 'average', 'cityu-teacher-portal' ) . '</span>' ); ?>
		<div class="cu-card-body">
			<?php if ( $trend_sessions ) : ?>
			<div class="cu-trend-chart" aria-label="Attendance percentage per class">
				<?php foreach ( $trend_sessions as $session ) :
					$records = get_post_meta( $session->ID, 'cu_records', true );
					$records = is_array( $records ) ? $records : array();
					$weighted = 0;
					foreach ( $records as $record ) { $weighted += cu_portal_attendance_value( isset( $record['status'] ) ? $record['status'] : 'absent' ); }
					$rate = count( $records ) ? round( $weighted / count( $records ) * 100 ) : 0;
					$bar_colour = $rate >= 80 ? '#22a077' : ( $rate >= 70 ? '#ed1c24' : ( $rate >= 60 ? '#e2a13a' : '#c0334b' ) );
					?>
					<div class="cu-trend-column" title="<?php echo esc_attr( get_the_title( $session ) . ' — ' . $rate . '%' ); ?>"><span class="cu-trend-value"><?php echo esc_html( $rate ); ?>%</span><span class="cu-trend-bar" style="height:<?php echo esc_attr( max( 4, $rate ) ); ?>%;background:<?php echo esc_attr( $bar_colour ); ?>"></span></div>
				<?php endforeach; ?>
			</div>
			<div class="cu-trend-labels"><?php foreach ( $trend_sessions as $session ) : ?><span><?php echo esc_html( cu_portal_date( cu_portal_meta( $session->ID, 'cu_date' ), 'd M' ) ); ?></span><?php endforeach; ?></div>
			<?php else : ?><div class="cu-empty-state"><span>▦</span><h3><?php esc_html_e( 'No completed classes yet', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Create a class session and start recording attendance to see the trend.', 'cityu-teacher-portal' ); ?></p></div><?php endif; ?>
			<div class="cu-breakdown-grid">
				<?php
				$attendance_totals = array( 'present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0 );
				foreach ( $active_students as $student ) {
					$counts = cu_portal_attendance_summary( $student->ID )['counts'];
					foreach ( $attendance_totals as $key => $unused ) { $attendance_totals[ $key ] += $counts[ $key ]; }
				}
				$attendance_colours = array( 'present' => '#22a077', 'late' => '#e2a13a', 'excused' => '#959ba1', 'absent' => '#c0334b' );
				foreach ( $attendance_totals as $key => $value ) :
				?>
				<div class="cu-breakdown-item"><span><i style="background:<?php echo esc_attr( $attendance_colours[ $key ] ); ?>"></i><?php echo esc_html( ucfirst( $key ) ); ?></span><strong><?php echo esc_html( $value ); ?></strong></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Grade distribution', 'cityu-teacher-portal' ), __( 'Current standing · CU 4.00 grading scale', 'cityu-teacher-portal' ), 'results' ); ?>
		<div class="cu-donut-wrap"><div class="cu-donut" style="background:<?php echo esc_attr( $distribution_css ); ?>"><span><?php echo esc_html( null === $class_average ? '—' : number_format_i18n( $class_average, 1 ) . '%' ); ?><small><?php esc_html_e( 'average', 'cityu-teacher-portal' ); ?></small></span></div><ul class="cu-donut-legend">
			<?php foreach ( $grade_order as $grade => $count ) : if ( ! $count ) { continue; } ?><li><i style="background:<?php echo esc_attr( $grade_colours[ $grade ] ); ?>"></i><span><?php echo esc_html( $grade ); ?></span><b><?php echo esc_html( $count ); ?></b></li><?php endforeach; ?>
		</ul></div>
		<div class="cu-card-footer"><span><?php esc_html_e( 'Pass rate', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $pass_rate ); ?>%</strong></div>
		<div style="padding:0 18px 17px"><?php echo cu_portal_progress( $pass_rate, 'green' ); ?></div>
	</section>
</div>

<div class="cu-grid cu-dashboard-mid cu-section-gap">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Assessment pipeline', 'cityu-teacher-portal' ), __( 'Submission status across coursework and projects', 'cityu-teacher-portal' ), 'assignments', '<a class="cu-button cu-button-ghost cu-button-small" href="' . esc_url( cu_portal_page_url( 'assignments' ) ) . '">' . esc_html__( 'Manage →', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<div class="cu-card-body"><div class="cu-pipeline"><span class="cu-pipeline-graded" style="width:<?php echo esc_attr( $pipeline_graded / $total_pipeline * 100 ); ?>%"></span><span class="cu-pipeline-pending" style="width:<?php echo esc_attr( $pipeline_submitted / $total_pipeline * 100 ); ?>%"></span><span class="cu-pipeline-missing" style="width:<?php echo esc_attr( $pipeline_missing / $total_pipeline * 100 ); ?>%"></span></div><div class="cu-pipeline-legend"><div><label><i style="background:#22a077"></i><?php esc_html_e( 'Graded', 'cityu-teacher-portal' ); ?></label><b><?php echo esc_html( $pipeline_graded ); ?></b><small><?php esc_html_e( 'marks awarded', 'cityu-teacher-portal' ); ?></small></div><div><label><i style="background:#e2a13a"></i><?php esc_html_e( 'Awaiting marks', 'cityu-teacher-portal' ); ?></label><b><?php echo esc_html( $pipeline_submitted ); ?></b><small><?php esc_html_e( 'submitted, not marked', 'cityu-teacher-portal' ); ?></small></div><div><label><i style="background:#c6c9cc"></i><?php esc_html_e( 'Not submitted', 'cityu-teacher-portal' ); ?></label><b><?php echo esc_html( $pipeline_missing ); ?></b><small><?php esc_html_e( 'no upload recorded', 'cityu-teacher-portal' ); ?></small></div></div></div>
	</section>

	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Upcoming schedule', 'cityu-teacher-portal' ), __( 'Classes, deadlines and examinations', 'cityu-teacher-portal' ), 'calendar' ); ?>
		<ul class="cu-list">
			<?php foreach ( $upcoming_sessions as $session ) : ?><li class="cu-list-item"><span class="cu-list-icon">▦</span><span class="cu-list-copy"><strong><?php echo esc_html( get_the_title( $session ) ); ?></strong><small><?php echo esc_html( cu_portal_date( cu_portal_meta( $session->ID, 'cu_date' ) ) . ' · ' . cu_portal_meta( $session->ID, 'cu_start_time', '10:00' ) . ' · ' . cu_portal_meta( $session->ID, 'cu_room', $settings['room'] ) ); ?></small></span><?php echo cu_portal_category_badge( cu_portal_meta( $session->ID, 'cu_type', 'lecture' ) ); ?></li><?php endforeach; ?>
			<?php foreach ( $upcoming_assignments as $assignment ) : ?><li class="cu-list-item"><span class="cu-list-icon">▤</span><span class="cu-list-copy"><strong><?php echo esc_html( get_the_title( $assignment ) ); ?></strong><small><?php echo esc_html__( 'Due', 'cityu-teacher-portal' ) . ' ' . esc_html( cu_portal_date( cu_portal_meta( $assignment->ID, 'cu_due' ), 'd M, H:i' ) . ' · ' . cu_portal_meta( $assignment->ID, 'cu_total_marks', 100 ) . ' ' . __( 'marks', 'cityu-teacher-portal' ) ); ?></small></span><?php echo cu_portal_category_badge( cu_portal_meta( $assignment->ID, 'cu_type', 'assignment' ) ); ?></li><?php endforeach; ?>
			<?php foreach ( $upcoming_exams as $exam ) : ?><li class="cu-list-item"><span class="cu-list-icon">✧</span><span class="cu-list-copy"><strong><?php echo esc_html( get_the_title( $exam ) ); ?></strong><small><?php echo esc_html( cu_portal_date( cu_portal_meta( $exam->ID, 'cu_date' ) ) . ' · ' . cu_portal_meta( $exam->ID, 'cu_total_marks', 100 ) . ' ' . __( 'marks', 'cityu-teacher-portal' ) . ' · ' . cu_portal_meta( $exam->ID, 'cu_room', $settings['room'] ) ); ?></small></span><?php echo cu_portal_category_badge( cu_portal_meta( $exam->ID, 'cu_component', 'exam' ) ); ?></li><?php endforeach; ?>
			<?php if ( ! $upcoming_sessions && ! $upcoming_assignments && ! $upcoming_exams ) : ?><li class="cu-list-item"><span class="cu-list-copy"><strong><?php esc_html_e( 'Nothing scheduled ahead', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a class or assessment from the WordPress admin.', 'cityu-teacher-portal' ); ?></small></span></li><?php endif; ?>
		</ul>
	</section>
</div>

<div class="cu-grid cu-dashboard-bottom cu-section-gap">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Top performers', 'cityu-teacher-portal' ), __( 'Highest weighted score in the section', 'cityu-teacher-portal' ), 'award', '<a class="cu-button cu-button-ghost cu-button-small" href="' . esc_url( cu_portal_page_url( 'results' ) ) . '">' . esc_html__( 'Result sheet →', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<div class="cu-table-wrap"><table class="cu-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Student', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Attendance', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Total', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Grade', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
		<?php foreach ( array_slice( $scored_rows, 0, 5 ) as $index => $row ) : $student = $row['post']; $result = $row['result']; ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td><span class="cu-student-cell"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small class="cu-subtext"><?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span></span></td><td><?php echo esc_html( null === $result['attendance']['percent'] ? '—' : number_format_i18n( $result['attendance']['percent'], 1 ) . '%' ); ?></td><td><strong><?php echo esc_html( number_format_i18n( $result['total'], 1 ) ); ?>%</strong></td><td><?php echo cu_portal_grade_chip( $result['grade'] ); ?></td></tr><?php endforeach; ?>
		<?php if ( ! $scored_rows ) : ?><tr><td colspan="5"><?php esc_html_e( 'Enter marks to see student performance here.', 'cityu-teacher-portal' ); ?></td></tr><?php endif; ?>
		</tbody></table></div>
	</section>

	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Needs attention', 'cityu-teacher-portal' ), __( 'Low score or attendance below the requirement', 'cityu-teacher-portal' ), 'alert', '<span class="cu-pill cu-pill-danger">' . esc_html( count( $at_risk_rows ) ) . ' ' . esc_html__( 'flagged', 'cityu-teacher-portal' ) . '</span>' ); ?>
		<ul class="cu-list">
			<?php foreach ( array_slice( $at_risk_rows, 0, 5 ) as $row ) : $student = $row['post']; $result = $row['result']; ?><li class="cu-list-item"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span class="cu-list-copy"><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small><?php echo esc_html( $result['standing']['hint'] ); ?> · <?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span><span style="text-align:right"><strong><?php echo esc_html( null === $result['total'] ? '—' : number_format_i18n( $result['total'], 1 ) . '%' ); ?></strong><small class="cu-subtext"><?php echo esc_html( null === $result['attendance']['percent'] ? '—' : number_format_i18n( $result['attendance']['percent'], 0 ) . '% att.' ); ?></small></span></li><?php endforeach; ?>
			<?php if ( ! $at_risk_rows ) : ?><li class="cu-list-item"><span class="cu-list-copy"><strong><?php esc_html_e( 'No students flagged', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Keep recording attendance and marks to monitor the cohort.', 'cityu-teacher-portal' ); ?></small></span></li><?php endif; ?>
		</ul>
	</section>
</div>

<div class="cu-grid cu-dashboard-bottom">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Notice board', 'cityu-teacher-portal' ), __( 'Latest announcements for the section', 'cityu-teacher-portal' ), 'announcements', '<a class="cu-button cu-button-ghost cu-button-small" href="' . esc_url( cu_portal_page_url( 'announcements' ) ) . '">' . esc_html__( 'All notices →', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<?php if ( $notices ) : foreach ( $notices as $notice ) : ?>
		<article class="cu-announcement <?php echo cu_portal_meta( $notice->ID, 'cu_pinned' ) ? 'is-pinned' : ''; ?>"><div class="cu-announcement-meta"><?php echo cu_portal_category_badge( cu_portal_meta( $notice->ID, 'cu_category', 'general' ) ); ?><?php if ( cu_portal_meta( $notice->ID, 'cu_pinned' ) ) : ?><span class="cu-pill cu-pill-warning">⌖ <?php esc_html_e( 'Pinned', 'cityu-teacher-portal' ); ?></span><?php endif; ?><span><?php echo esc_html( get_the_date( 'd M Y · H:i', $notice ) ); ?></span></div><h3><?php echo esc_html( get_the_title( $notice ) ); ?></h3><p><?php echo esc_html( wp_trim_words( get_post_field( 'post_content', $notice->ID ), 28 ) ); ?></p></article>
		<?php endforeach; else : ?><div class="cu-empty-state"><span>◂</span><h3><?php esc_html_e( 'No notices posted', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Create announcements from the WordPress dashboard.', 'cityu-teacher-portal' ); ?></p></div><?php endif; ?>
	</section>
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Quick actions', 'cityu-teacher-portal' ), __( 'Common course management tasks', 'cityu-teacher-portal' ), 'activity' ); ?>
		<ul class="cu-list">
			<li class="cu-list-item"><span class="cu-list-icon">♙</span><span class="cu-list-copy"><strong><?php esc_html_e( 'Enrol a student', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a learner to the Section A roster.', 'cityu-teacher-portal' ); ?></small></span><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_student' ) ); ?>"><?php esc_html_e( 'Add', 'cityu-teacher-portal' ); ?></a></li>
			<li class="cu-list-item"><span class="cu-list-icon">▦</span><span class="cu-list-copy"><strong><?php esc_html_e( 'Schedule class', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a lecture, lab or tutorial session.', 'cityu-teacher-portal' ); ?></small></span><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_session' ) ); ?>"><?php esc_html_e( 'Add', 'cityu-teacher-portal' ); ?></a></li>
			<li class="cu-list-item"><span class="cu-list-icon">▤</span><span class="cu-list-copy"><strong><?php esc_html_e( 'Publish assignment', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Create coursework or a project milestone.', 'cityu-teacher-portal' ); ?></small></span><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_assignment' ) ); ?>"><?php esc_html_e( 'Add', 'cityu-teacher-portal' ); ?></a></li>
			<li class="cu-list-item"><span class="cu-list-icon">✧</span><span class="cu-list-copy"><strong><?php esc_html_e( 'Schedule examination', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a class test, midterm or final.', 'cityu-teacher-portal' ); ?></small></span><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_exam' ) ); ?>"><?php esc_html_e( 'Add', 'cityu-teacher-portal' ); ?></a></li>
		</ul>
	</section>
</div>
<?php get_footer(); ?>
