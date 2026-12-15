<?php
/**
 * Template Name: CU Portal — Attendance
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$sessions = cu_portal_records( 'cu_session', array( 'meta_key' => 'cu_date', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
$selected_id = isset( $_GET['session'] ) ? absint( $_GET['session'] ) : 0;
$selected = null;
foreach ( $sessions as $session ) { if ( $session->ID === $selected_id ) { $selected = $session; break; } }
if ( ! $selected && $sessions ) { $selected = $sessions[0]; $selected_id = $selected->ID; }
$students = cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) );
$completed = array_values( array_filter( $sessions, static function ( $session ) { return 'completed' === cu_portal_meta( $session->ID, 'cu_status', 'scheduled' ); } ) );
$attendance_totals = array( 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'marked' => 0 );
foreach ( $students as $student ) {
	$summary = cu_portal_attendance_summary( $student->ID );
	foreach ( $attendance_totals as $key => $value ) {
		if ( isset( $summary['counts'][ $key ] ) ) { $attendance_totals[ $key ] += $summary['counts'][ $key ]; }
	}
	$attendance_totals['marked'] += $summary['sessions'];
}
$attendance_rate = $attendance_totals['marked'] ? round( ( ( $attendance_totals['present'] + $attendance_totals['late'] * .75 + $attendance_totals['excused'] * .5 ) / $attendance_totals['marked'] ) * 100 ) : null;
$actions = '<a class="cu-button cu-button-secondary" href="' . esc_url( cu_portal_admin_url( 'cu_session' ) ) . '">＋ ' . esc_html__( 'New class session', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( __( 'Attendance register', 'cityu-teacher-portal' ), __( 'Class attendance', 'cityu-teacher-portal' ), __( 'Record presence for every lecture, lab and tutorial. Late arrivals count as 75% and excused absences as 50%.', 'cityu-teacher-portal' ), 'attendance', $actions );
cu_portal_notice();
?>
<div class="cu-grid cu-stats-grid cu-section-gap" style="grid-template-columns:repeat(4,minmax(0,1fr))">
	<?php cu_portal_stat_card( __( 'Classes held', 'cityu-teacher-portal' ), (string) count( $completed ), 'calendar', count( $sessions ) - count( $completed ) . ' ' . __( 'scheduled ahead', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Average presence', 'cityu-teacher-portal' ), null === $attendance_rate ? '—' : $attendance_rate . '<small>%</small>', 'chart', __( 'weighted with late arrivals', 'cityu-teacher-portal' ), $attendance_rate, ( $attendance_rate ?? 100 ) >= 70 ? 'green' : 'danger' ); ?>
	<?php cu_portal_stat_card( __( 'Absent marks', 'cityu-teacher-portal' ), (string) $attendance_totals['absent'], 'alert', $attendance_totals['late'] . ' ' . __( 'late', 'cityu-teacher-portal' ) . ' · ' . $attendance_totals['excused'] . ' ' . __( 'excused', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Records saved', 'cityu-teacher-portal' ), (string) $attendance_totals['marked'], 'check', __( 'student-session entries', 'cityu-teacher-portal' ) ); ?>
</div>
<div class="cu-grid" style="grid-template-columns:minmax(270px,330px) minmax(0,1fr);align-items:start;gap:14px">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Class sessions', 'cityu-teacher-portal' ), count( $sessions ) . ' ' . __( 'in the register', 'cityu-teacher-portal' ), 'calendar', '<a class="cu-button cu-button-secondary cu-button-small" href="' . esc_url( cu_portal_admin_url( 'cu_session' ) ) . '">＋ ' . esc_html__( 'Add', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<ul class="cu-list">
			<?php foreach ( $sessions as $session ) : $session_status = cu_portal_meta( $session->ID, 'cu_status', 'scheduled' ); $active = $selected && $selected->ID === $session->ID; $records = get_post_meta( $session->ID, 'cu_records', true ); $records = is_array( $records ) ? $records : array(); ?>
			<li class="cu-list-item" style="<?php echo $active ? 'background:#fff5f5' : ''; ?>"><span class="cu-list-icon">▦</span><span class="cu-list-copy"><strong><a style="color:inherit" href="<?php echo esc_url( add_query_arg( 'session', $session->ID, get_permalink() ) ); ?>"><?php echo esc_html( get_the_title( $session ) ); ?></a></strong><small><?php echo esc_html( cu_portal_date( cu_portal_meta( $session->ID, 'cu_date' ) ) . ' · ' . cu_portal_meta( $session->ID, 'cu_start_time', '10:00' ) ); ?></small><span style="display:flex;gap:6px;margin-top:5px"><?php echo cu_portal_category_badge( cu_portal_meta( $session->ID, 'cu_type', 'lecture' ) ); ?><?php echo cu_portal_status_badge( $session_status ); ?></span></span><?php if ( $records ) : ?><span class="cu-pill cu-pill-muted"><?php echo esc_html( count( $records ) ); ?>/<?php echo esc_html( count( $students ) ); ?></span><?php endif; ?></li>
			<?php endforeach; ?>
			<?php if ( ! $sessions ) : ?><li class="cu-list-item"><span class="cu-list-copy"><strong><?php esc_html_e( 'No class sessions yet', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a lecture or lab to start taking attendance.', 'cityu-teacher-portal' ); ?></small></span></li><?php endif; ?>
		</ul>
	</section>

	<?php if ( $selected ) :
		$records = get_post_meta( $selected->ID, 'cu_records', true );
		$records = is_array( $records ) ? $records : array();
		$counts = array( 'present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0 );
		foreach ( $records as $record ) { $status = isset( $record['status'] ) ? $record['status'] : 'absent'; if ( isset( $counts[ $status ] ) ) { ++$counts[ $status ]; } }
		?>
	<section class="cu-card">
		<?php cu_portal_card_heading( get_the_title( $selected ), cu_portal_date( cu_portal_meta( $selected->ID, 'cu_date' ) ) . ' · ' . cu_portal_meta( $selected->ID, 'cu_start_time', '10:00' ) . ' – ' . cu_portal_meta( $selected->ID, 'cu_end_time', '11:30' ) . ' · ' . cu_portal_meta( $selected->ID, 'cu_room', 'Room 402' ), 'attendance', cu_portal_status_badge( cu_portal_meta( $selected->ID, 'cu_status', 'scheduled' ) ) ); ?>
		<div class="cu-table-toolbar"><div class="cu-mark-tools"><span class="cu-status cu-status-present">Present <?php echo esc_html( $counts['present'] ); ?></span><span class="cu-status cu-status-late">Late <?php echo esc_html( $counts['late'] ); ?></span><span class="cu-status cu-status-absent">Absent <?php echo esc_html( $counts['absent'] ); ?></span><span class="cu-status cu-status-excused">Excused <?php echo esc_html( $counts['excused'] ); ?></span></div><button class="cu-button cu-button-secondary cu-button-small" type="button" data-fill-status="present"><?php esc_html_e( 'All present', 'cityu-teacher-portal' ); ?></button></div>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="cu_save_attendance"><input type="hidden" name="session_id" value="<?php echo esc_attr( $selected->ID ); ?>"><?php wp_nonce_field( 'cu_save_attendance_' . $selected->ID, 'cu_nonce' ); ?>
			<div class="cu-table-wrap"><table class="cu-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Student', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Status', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Remark', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
			<?php foreach ( $students as $index => $student ) : $entry = isset( $records[ $student->ID ] ) && is_array( $records[ $student->ID ] ) ? $records[ $student->ID ] : array( 'status' => 'present', 'remark' => '' ); $current_status = isset( $entry['status'] ) ? $entry['status'] : 'present'; ?>
			<tr><td><?php echo esc_html( $index + 1 ); ?></td><td><span class="cu-student-cell"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small class="cu-subtext"><?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span></span></td><td><select class="cu-status-select" name="attendance[<?php echo esc_attr( $student->ID ); ?>][status]"><option value="present" <?php selected( $current_status, 'present' ); ?>><?php esc_html_e( 'Present', 'cityu-teacher-portal' ); ?></option><option value="late" <?php selected( $current_status, 'late' ); ?>><?php esc_html_e( 'Late', 'cityu-teacher-portal' ); ?></option><option value="absent" <?php selected( $current_status, 'absent' ); ?>><?php esc_html_e( 'Absent', 'cityu-teacher-portal' ); ?></option><option value="excused" <?php selected( $current_status, 'excused' ); ?>><?php esc_html_e( 'Excused', 'cityu-teacher-portal' ); ?></option></select></td><td><input class="cu-remark-input" type="text" name="attendance[<?php echo esc_attr( $student->ID ); ?>][remark]" value="<?php echo esc_attr( isset( $entry['remark'] ) ? $entry['remark'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Optional remark…', 'cityu-teacher-portal' ); ?>"></td></tr>
			<?php endforeach; ?>
			<?php if ( ! $students ) : ?><tr><td colspan="4"><?php esc_html_e( 'Add students to the roster before recording attendance.', 'cityu-teacher-portal' ); ?></td></tr><?php endif; ?>
			</tbody></table></div>
			<div class="cu-card-footer"><span><?php echo esc_html( sprintf( __( '%d students in this section', 'cityu-teacher-portal' ), count( $students ) ) ); ?></span><button class="cu-button" type="submit">✓ <?php esc_html_e( 'Save attendance register', 'cityu-teacher-portal' ); ?></button></div>
		</form>
	</section>
	<?php else : ?><section class="cu-card"><div class="cu-empty-state"><span>▦</span><h3><?php esc_html_e( 'Select a class session', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Choose a session from the register or create a new one in WordPress admin.', 'cityu-teacher-portal' ); ?></p></div></section><?php endif; ?>
</div>
<?php get_footer(); ?>
