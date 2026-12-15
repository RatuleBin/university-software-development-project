<?php
/**
 * Template Name: CU Portal — Assignments
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$assignments = cu_portal_records( 'cu_assignment', array( 'meta_key' => 'cu_due', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
$students = cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) );
$selected_id = isset( $_GET['assignment'] ) ? absint( $_GET['assignment'] ) : 0;
$selected = null;
foreach ( $assignments as $assignment ) { if ( $assignment->ID === $selected_id ) { $selected = $assignment; break; } }
$total_submitted = 0;
$total_graded = 0;
$total_pending = 0;
foreach ( $assignments as $assignment ) {
	$grades = get_post_meta( $assignment->ID, 'cu_grades', true );
	$grades = is_array( $grades ) ? $grades : array();
	foreach ( $grades as $entry ) {
		if ( ! is_array( $entry ) ) { continue; }
		if ( isset( $entry['marks'] ) && '' !== $entry['marks'] ) { ++$total_graded; ++$total_submitted; }
		elseif ( isset( $entry['status'] ) && in_array( $entry['status'], array( 'submitted', 'late', 'returned' ), true ) ) { ++$total_submitted; ++$total_pending; }
	}
}
$slots = max( 1, count( $assignments ) * count( $students ) );
$actions = '<a class="cu-button" href="' . esc_url( cu_portal_admin_url( 'cu_assignment' ) ) . '">＋ ' . esc_html__( 'New assignment', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( __( 'Coursework', 'cityu-teacher-portal' ), __( 'Assignments & projects', 'cityu-teacher-portal' ), __( 'Publish coursework, track submissions and grade students. Assignment marks are weighted into the coursework component.', 'cityu-teacher-portal' ), 'assignments', $actions );
cu_portal_notice();
?>
<div class="cu-grid cu-stats-grid cu-section-gap" style="grid-template-columns:repeat(4,minmax(0,1fr))">
	<?php cu_portal_stat_card( __( 'Published tasks', 'cityu-teacher-portal' ), (string) count( $assignments ), 'clipboard', __( 'in course', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Submission rate', 'cityu-teacher-portal' ), round( $total_submitted / $slots * 100 ) . '<small>%</small>', 'check', __( 'all assignments', 'cityu-teacher-portal' ), round( $total_submitted / $slots * 100 ), 'green' ); ?>
	<?php cu_portal_stat_card( __( 'Awaiting marks', 'cityu-teacher-portal' ), (string) $total_pending, 'clock', __( 'to grade', 'cityu-teacher-portal' ) ); ?>
	<?php cu_portal_stat_card( __( 'Graded', 'cityu-teacher-portal' ), (string) $total_graded, 'award', __( 'marks awarded', 'cityu-teacher-portal' ) ); ?>
</div>
<?php if ( $selected ) :
	$total = max( 1, (float) cu_portal_meta( $selected->ID, 'cu_total_marks', 100 ) );
	$grades = get_post_meta( $selected->ID, 'cu_grades', true );
	$grades = is_array( $grades ) ? $grades : array();
	$graded_values = array();
	foreach ( $grades as $entry ) { if ( is_array( $entry ) && isset( $entry['marks'] ) && '' !== $entry['marks'] ) { $graded_values[] = (float) $entry['marks'] / $total * 100; } }
	$avg = cu_portal_average( $graded_values );
	$days = cu_portal_day_delta( cu_portal_meta( $selected->ID, 'cu_due' ) );
	?>
	<div class="cu-card cu-section-gap">
		<?php cu_portal_card_heading( get_the_title( $selected ), wp_strip_all_tags( get_post_field( 'post_content', $selected->ID ) ), 'assignments', '<a class="cu-button cu-button-secondary cu-button-small" href="' . esc_url( cu_portal_admin_url( 'cu_assignment', $selected->ID ) ) . '">✎ ' . esc_html__( 'Edit details', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<div class="cu-card-body cu-grid" style="grid-template-columns:repeat(4,1fr);gap:12px">
			<div><span class="cu-eyebrow"><?php esc_html_e( 'Due', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( cu_portal_date( cu_portal_meta( $selected->ID, 'cu_due' ), 'd M Y, H:i' ) ); ?></strong><div style="margin-top:5px"><?php echo cu_portal_status_badge( null === $days ? 'draft' : ( $days < 0 ? 'withdrawn' : ( 0 === $days ? 'scheduled' : 'active' ) ), null === $days ? __( 'No due date', 'cityu-teacher-portal' ) : ( $days < 0 ? sprintf( __( 'Closed %d days ago', 'cityu-teacher-portal' ), abs( $days ) ) : ( 0 === $days ? __( 'Due today', 'cityu-teacher-portal' ) : sprintf( __( '%d days left', 'cityu-teacher-portal' ), $days ) ) ) ); ?></div></div>
			<div><span class="cu-eyebrow"><?php esc_html_e( 'Marks', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $total ); ?></strong></div>
			<div><span class="cu-eyebrow"><?php esc_html_e( 'Graded', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( count( $graded_values ) . ' / ' . count( $students ) ); ?></strong></div>
			<div><span class="cu-eyebrow"><?php esc_html_e( 'Class average', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( null === $avg ? '—' : number_format_i18n( $avg, 1 ) . '%' ); ?></strong></div>
		</div>
		<div class="cu-section-subnav"><a href="<?php echo esc_url( get_permalink() ); ?>">← <?php esc_html_e( 'All assignments', 'cityu-teacher-portal' ); ?></a><span><?php echo cu_portal_category_badge( cu_portal_meta( $selected->ID, 'cu_type', 'assignment' ) ); ?></span></div>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="cu_save_assignment_grades"><input type="hidden" name="assignment_id" value="<?php echo esc_attr( $selected->ID ); ?>"><?php wp_nonce_field( 'cu_save_assignment_' . $selected->ID, 'cu_nonce' ); ?>
			<div class="cu-table-wrap"><table class="cu-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Student', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Submission status', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Marks', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Grade', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Feedback', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
			<?php foreach ( $students as $index => $student ) : $entry = isset( $grades[ $student->ID ] ) && is_array( $grades[ $student->ID ] ) ? $grades[ $student->ID ] : array( 'status' => 'not_submitted', 'marks' => '', 'feedback' => '' ); $mark = isset( $entry['marks'] ) ? $entry['marks'] : ''; $percent = '' !== $mark ? round( (float) $mark / $total * 100 ) : null; $grade_band = cu_portal_grade_band( $percent ); ?>
			<tr><td><?php echo esc_html( $index + 1 ); ?></td><td><span class="cu-student-cell"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small class="cu-subtext"><?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span></span></td><td><select class="cu-status-select" name="grades[<?php echo esc_attr( $student->ID ); ?>][status]"><option value="not_submitted" <?php selected( isset( $entry['status'] ) ? $entry['status'] : '', 'not_submitted' ); ?>><?php esc_html_e( 'Not submitted', 'cityu-teacher-portal' ); ?></option><option value="submitted" <?php selected( isset( $entry['status'] ) ? $entry['status'] : '', 'submitted' ); ?>><?php esc_html_e( 'Submitted', 'cityu-teacher-portal' ); ?></option><option value="late" <?php selected( isset( $entry['status'] ) ? $entry['status'] : '', 'late' ); ?>><?php esc_html_e( 'Late', 'cityu-teacher-portal' ); ?></option><option value="graded" <?php selected( isset( $entry['status'] ) ? $entry['status'] : '', 'graded' ); ?>><?php esc_html_e( 'Graded', 'cityu-teacher-portal' ); ?></option><option value="returned" <?php selected( isset( $entry['status'] ) ? $entry['status'] : '', 'returned' ); ?>><?php esc_html_e( 'Returned', 'cityu-teacher-portal' ); ?></option></select></td><td><div style="display:flex;align-items:center;gap:5px"><input class="cu-mark-input" type="number" min="0" max="<?php echo esc_attr( $total ); ?>" step="0.5" data-mark-input data-total="<?php echo esc_attr( $total ); ?>" name="grades[<?php echo esc_attr( $student->ID ); ?>][marks]" value="<?php echo esc_attr( $mark ); ?>" placeholder="—"><span style="color:#969ca1;font-size:9px">/ <?php echo esc_html( $total ); ?></span></div></td><td><span data-live-percent><?php echo esc_html( null === $percent ? '—' : $percent . '%' ); ?></span> <?php echo cu_portal_grade_chip( $grade_band['grade'] ); ?><span data-live-grade hidden><?php echo esc_html( $grade_band['grade'] ); ?></span></td><td><input class="cu-remark-input" type="text" name="grades[<?php echo esc_attr( $student->ID ); ?>][feedback]" value="<?php echo esc_attr( isset( $entry['feedback'] ) ? $entry['feedback'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Feedback for student…', 'cityu-teacher-portal' ); ?>"></td></tr>
			<?php endforeach; ?>
			<?php if ( ! $students ) : ?><tr><td colspan="6"><?php esc_html_e( 'Add students to the course roster first.', 'cityu-teacher-portal' ); ?></td></tr><?php endif; ?>
			</tbody></table></div>
			<div class="cu-card-footer"><span><?php echo esc_html( sprintf( __( '%1$d of %2$d students graded · marks are out of %3$s', 'cityu-teacher-portal' ), count( $graded_values ), count( $students ), $total ) ); ?></span><button class="cu-button" type="submit">✓ <?php esc_html_e( 'Save grades', 'cityu-teacher-portal' ); ?></button></div>
		</form>
	</div>
<?php else : ?>
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Course assignments', 'cityu-teacher-portal' ), count( $assignments ) . ' ' . __( 'published tasks', 'cityu-teacher-portal' ), 'assignments', '<a class="cu-button cu-button-secondary cu-button-small" href="' . esc_url( cu_portal_admin_url( 'cu_assignment' ) ) . '">＋ ' . esc_html__( 'Add assignment', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<?php if ( $assignments ) : ?><div class="cu-card-grid">
			<?php foreach ( $assignments as $assignment ) : $due = cu_portal_meta( $assignment->ID, 'cu_due' ); $days = cu_portal_day_delta( $due ); $total = max( 1, (float) cu_portal_meta( $assignment->ID, 'cu_total_marks', 100 ) ); $grades = get_post_meta( $assignment->ID, 'cu_grades', true ); $grades = is_array( $grades ) ? $grades : array(); $submitted = 0; $graded = 0; $scores = array(); foreach ( $grades as $entry ) { if ( ! is_array( $entry ) ) { continue; } if ( isset( $entry['status'] ) && in_array( $entry['status'], array( 'submitted', 'late', 'graded', 'returned' ), true ) ) { ++$submitted; } if ( isset( $entry['marks'] ) && '' !== $entry['marks'] ) { ++$graded; $scores[] = (float) $entry['marks'] / $total * 100; } } $avg = cu_portal_average( $scores ); ?>
			<article class="cu-assignment-card"><div class="cu-assignment-meta"><?php echo cu_portal_category_badge( cu_portal_meta( $assignment->ID, 'cu_type', 'assignment' ) ); ?><?php echo cu_portal_status_badge( $days < 0 ? 'withdrawn' : ( $days <= 2 ? 'probation' : 'active' ), $days < 0 ? sprintf( __( 'Closed %d days ago', 'cityu-teacher-portal' ), abs( $days ) ) : ( 0 === $days ? __( 'Due today', 'cityu-teacher-portal' ) : sprintf( __( '%d days left', 'cityu-teacher-portal' ), $days ) ) ); ?></div><h3><?php echo esc_html( get_the_title( $assignment ) ); ?></h3><p><?php echo esc_html( wp_trim_words( get_post_field( 'post_content', $assignment->ID ), 26 ) ); ?></p><div class="cu-assignment-stats"><div><span><?php esc_html_e( 'Submitted', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $submitted . '/' . count( $students ) ); ?></strong></div><div><span><?php esc_html_e( 'Graded', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $graded ); ?></strong></div><div><span><?php esc_html_e( 'Average', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( null === $avg ? '—' : number_format_i18n( $avg, 1 ) . '%' ); ?></strong></div></div><div style="margin:11px 0"><div class="cu-progress"><span class="cu-progress-fill cu-progress-green" style="width:<?php echo esc_attr( count( $students ) ? $graded / count( $students ) * 100 : 0 ); ?>%"></span></div></div><div class="cu-assignment-actions"><a class="cu-button cu-button-small" href="<?php echo esc_url( add_query_arg( 'assignment', $assignment->ID, get_permalink() ) ); ?>">✧ <?php esc_html_e( 'Grading sheet', 'cityu-teacher-portal' ); ?><?php if ( $submitted > $graded ) : ?><span class="cu-nav-count"><?php echo esc_html( $submitted - $graded ); ?></span><?php endif; ?></a><a class="cu-button cu-button-secondary cu-button-small" href="<?php echo esc_url( cu_portal_admin_url( 'cu_assignment', $assignment->ID ) ); ?>">✎ <?php esc_html_e( 'Edit', 'cityu-teacher-portal' ); ?></a></div></article>
			<?php endforeach; ?>
		</div><?php else : ?><div class="cu-empty-state"><span>▤</span><h3><?php esc_html_e( 'No assignments published', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Create an assignment or project milestone from the WordPress dashboard.', 'cityu-teacher-portal' ); ?></p><a class="cu-button" href="<?php echo esc_url( cu_portal_admin_url( 'cu_assignment' ) ); ?>">＋ <?php esc_html_e( 'Create assignment', 'cityu-teacher-portal' ); ?></a></div><?php endif; ?>
	</section>
<?php endif; ?>
<?php get_footer(); ?>
