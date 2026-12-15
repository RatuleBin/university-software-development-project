<?php
/**
 * Template Name: CU Portal — Students
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$students = cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) );
$query = isset( $_GET['cu_search'] ) ? sanitize_text_field( wp_unslash( $_GET['cu_search'] ) ) : '';
$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
$filtered = array();
$results = array();
foreach ( $students as $student ) {
	$status = cu_portal_meta( $student->ID, 'cu_status', 'active' );
	$result = cu_portal_student_result( $student->ID );
	if ( 'all' !== $status_filter && $status !== $status_filter ) { continue; }
	$haystack = strtolower( get_the_title( $student ) . ' ' . cu_portal_student_no( $student->ID ) . ' ' . cu_portal_meta( $student->ID, 'cu_email' ) . ' ' . cu_portal_meta( $student->ID, 'cu_phone' ) );
	if ( $query && false === strpos( $haystack, strtolower( $query ) ) ) { continue; }
	$filtered[] = $student;
	$results[ $student->ID ] = $result;
}
$active_count = count( array_filter( $students, static function ( $student ) { return 'active' === cu_portal_meta( $student->ID, 'cu_status', 'active' ); } ) );
$avg_attendance = cu_portal_average( array_map( static function ( $student ) { return cu_portal_attendance_summary( $student->ID )['percent']; }, $students ) );
$avg_score = cu_portal_average( array_map( static function ( $student ) { return cu_portal_student_result( $student->ID )['total']; }, $students ) );
$needs_attention = count( array_filter( $students, static function ( $student ) { return in_array( cu_portal_student_result( $student->ID )['standing']['key'], array( 'watch', 'at-risk', 'critical' ), true ); } ) );
$actions = '<button class="cu-button cu-button-secondary" type="button" data-cu-export="#cu-student-table" data-filename="CSE3205_students.csv">↓ ' . esc_html__( 'Export CSV', 'cityu-teacher-portal' ) . '</button><a class="cu-button" href="' . esc_url( cu_portal_admin_url( 'cu_student' ) ) . '">＋ ' . esc_html__( 'Add student', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( __( 'Section roster', 'cityu-teacher-portal' ), __( 'Students', 'cityu-teacher-portal' ), __( 'Enrol, edit and monitor every student registered in this course section.', 'cityu-teacher-portal' ), 'students', $actions );
cu_portal_notice();
?>
<div class="cu-grid cu-stats-grid cu-section-gap" style="grid-template-columns:repeat(5,minmax(0,1fr))">
	<?php cu_portal_stat_card( __( 'Total enrolled', 'cityu-teacher-portal' ), (string) count( $students ), 'users', __( 'current section', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Active', 'cityu-teacher-portal' ), (string) $active_count, 'check', __( 'registered', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Average attendance', 'cityu-teacher-portal' ), null === $avg_attendance ? '—' : number_format_i18n( $avg_attendance, 1 ) . '<small>%</small>', 'calendar', __( 'section average', 'cityu-teacher-portal' ), $avg_attendance, ( $avg_attendance ?? 100 ) >= 70 ? 'green' : 'danger' ); ?>
	<?php cu_portal_stat_card( __( 'Average score', 'cityu-teacher-portal' ), null === $avg_score ? '—' : number_format_i18n( $avg_score, 1 ) . '<small>%</small>', 'award', __( 'weighted score', 'cityu-teacher-portal' ), $avg_score, 'brand' ); ?>
	<?php cu_portal_stat_card( __( 'Flagged', 'cityu-teacher-portal' ), (string) $needs_attention, 'alert', __( 'needs review', 'cityu-teacher-portal' ) ); ?>
</div>
<section class="cu-card">
	<div class="cu-table-toolbar">
		<form method="get" action="<?php echo esc_url( get_permalink() ); ?>" class="cu-table-toolbar" style="width:100%;border:0;padding:0">
			<div class="cu-search-field"><input class="cu-input" type="search" name="cu_search" value="<?php echo esc_attr( $query ); ?>" placeholder="<?php esc_attr_e( 'Search name, student ID, email or phone…', 'cityu-teacher-portal' ); ?>"></div>
			<select class="cu-select cu-filter-select" name="status"><option value="all" <?php selected( $status_filter, 'all' ); ?>><?php esc_html_e( 'All statuses', 'cityu-teacher-portal' ); ?></option><option value="active" <?php selected( $status_filter, 'active' ); ?>><?php esc_html_e( 'Active', 'cityu-teacher-portal' ); ?></option><option value="probation" <?php selected( $status_filter, 'probation' ); ?>><?php esc_html_e( 'Probation', 'cityu-teacher-portal' ); ?></option><option value="withdrawn" <?php selected( $status_filter, 'withdrawn' ); ?>><?php esc_html_e( 'Withdrawn', 'cityu-teacher-portal' ); ?></option><option value="completed" <?php selected( $status_filter, 'completed' ); ?>><?php esc_html_e( 'Completed', 'cityu-teacher-portal' ); ?></option></select>
			<button class="cu-button cu-button-secondary cu-button-small" type="submit"><?php esc_html_e( 'Filter', 'cityu-teacher-portal' ); ?></button><a class="cu-button cu-button-ghost cu-button-small" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Reset', 'cityu-teacher-portal' ); ?></a>
		</form>
	</div>
	<div class="cu-table-wrap">
		<table class="cu-table" id="cu-student-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Student', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Programme / batch', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Attendance', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Coursework', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Midterm', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Total', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Grade', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Standing', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Edit', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
		<?php foreach ( $filtered as $index => $student ) : $result = $results[ $student->ID ]; $attendance = $result['attendance']['percent']; $student_status = cu_portal_meta( $student->ID, 'cu_status', 'active' ); ?>
		<tr data-search="<?php echo esc_attr( strtolower( get_the_title( $student ) . ' ' . cu_portal_student_no( $student->ID ) . ' ' . cu_portal_meta( $student->ID, 'cu_email' ) ) ); ?>"><td><?php echo esc_html( $index + 1 ); ?></td><td><span class="cu-student-cell"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small class="cu-subtext"><?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span></span></td><td><?php echo esc_html( cu_portal_meta( $student->ID, 'cu_program', 'B.Sc. in CSE' ) ); ?><small class="cu-subtext"><?php echo esc_html( cu_portal_meta( $student->ID, 'cu_batch', '45th Batch' ) . ' · Sec ' . cu_portal_meta( $student->ID, 'cu_section', 'A' ) ); ?></small></td><td><span class="cu-progress-wrap"><?php echo cu_portal_progress( $attendance, ( $attendance ?? 0 ) >= 70 ? 'green' : 'danger' ); ?><span class="cu-progress-number"><?php echo esc_html( null === $attendance ? '—' : number_format_i18n( $attendance, 1 ) . '%' ); ?></span></span></td><td><?php echo esc_html( null === $result['components']['coursework']['raw'] ? '—' : number_format_i18n( $result['components']['coursework']['raw'], 1 ) . '%' ); ?></td><td><?php echo esc_html( null === $result['components']['midterm']['raw'] ? '—' : number_format_i18n( $result['components']['midterm']['raw'], 1 ) . '%' ); ?></td><td><strong><?php echo esc_html( null === $result['total'] ? '—' : number_format_i18n( $result['total'], 1 ) . '%' ); ?></strong></td><td><?php echo cu_portal_grade_chip( $result['grade'] ); ?></td><td><?php echo cu_portal_status_badge( $result['standing']['key'], $result['standing']['label'] ); ?> <?php if ( 'active' !== $student_status ) { echo cu_portal_status_badge( $student_status ); } ?></td><td><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_student', $student->ID ) ); ?>"><?php esc_html_e( 'Edit', 'cityu-teacher-portal' ); ?></a></td></tr>
		<?php endforeach; ?>
		<?php if ( ! $filtered ) : ?><tr><td colspan="10"><div class="cu-empty-state"><span>♙</span><h3><?php esc_html_e( 'No students match these filters', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Adjust your search or use Add student to enrol a learner.', 'cityu-teacher-portal' ); ?></p></div></td></tr><?php endif; ?>
		</tbody></table>
	</div>
	<div class="cu-card-footer"><span><?php echo esc_html( sprintf( __( 'Showing %1$d of %2$d students', 'cityu-teacher-portal' ), count( $filtered ), count( $students ) ) ); ?></span><span><?php esc_html_e( 'City University 4.00 grading scale · student records are managed in WordPress admin', 'cityu-teacher-portal' ); ?></span></div>
</section>
<?php get_footer(); ?>
