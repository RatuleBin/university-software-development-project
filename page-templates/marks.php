<?php
/**
 * Template Name: CU Portal — Marks Entry
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$exams = cu_portal_records( 'cu_exam', array( 'meta_key' => 'cu_date', 'orderby' => 'meta_value', 'order' => 'ASC' ) );
$students = cu_portal_records( 'cu_student', array( 'orderby' => 'title', 'order' => 'ASC' ) );
$selected_id = isset( $_GET['exam'] ) ? absint( $_GET['exam'] ) : 0;
$selected = null;
foreach ( $exams as $exam ) { if ( $exam->ID === $selected_id ) { $selected = $exam; break; } }
if ( ! $selected && $exams ) {
	foreach ( $exams as $exam ) { $marks = get_post_meta( $exam->ID, 'cu_marks', true ); if ( is_array( $marks ) && $marks ) { $selected = $exam; break; } }
	if ( ! $selected ) { $selected = $exams[0]; }
}
$all_marked = 0;
foreach ( $exams as $exam ) { $marks = get_post_meta( $exam->ID, 'cu_marks', true ); if ( is_array( $marks ) ) { foreach ( $marks as $entry ) { if ( is_array( $entry ) && isset( $entry['marks'] ) && '' !== $entry['marks'] ) { ++$all_marked; } } } }
$actions = '<a class="cu-button" href="' . esc_url( cu_portal_admin_url( 'cu_exam' ) ) . '">＋ ' . esc_html__( 'New examination', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( __( 'Assessment', 'cityu-teacher-portal' ), __( 'Marks entry', 'cityu-teacher-portal' ), __( 'Record class tests, midterm and final examination marks. Saved marks feed the weighted result sheet.', 'cityu-teacher-portal' ), 'marks', $actions );
cu_portal_notice();
?>
<div class="cu-grid" style="grid-template-columns:minmax(250px,330px) minmax(0,1fr);align-items:start;gap:14px">
	<section class="cu-card">
		<?php cu_portal_card_heading( __( 'Examinations', 'cityu-teacher-portal' ), count( $exams ) . ' ' . __( 'in the assessment plan', 'cityu-teacher-portal' ), 'marks' ); ?>
		<ul class="cu-list">
			<?php foreach ( $exams as $exam ) : $marks = get_post_meta( $exam->ID, 'cu_marks', true ); $marks = is_array( $marks ) ? $marks : array(); $count = 0; $scores = array(); $total = max( 1, (float) cu_portal_meta( $exam->ID, 'cu_total_marks', 100 ) ); foreach ( $marks as $entry ) { if ( is_array( $entry ) && isset( $entry['marks'] ) && '' !== $entry['marks'] ) { ++$count; $scores[] = (float) $entry['marks'] / $total * 100; } } ?>
			<li class="cu-list-item"><span class="cu-list-icon">✧</span><span class="cu-list-copy"><strong><a href="<?php echo esc_url( add_query_arg( 'exam', $exam->ID, get_permalink() ) ); ?>"><?php echo esc_html( get_the_title( $exam ) ); ?></a></strong><small><?php echo esc_html( cu_portal_date( cu_portal_meta( $exam->ID, 'cu_date' ) ) . ' · ' . $total . ' ' . __( 'marks', 'cityu-teacher-portal' ) . ' · ' . cu_portal_meta( $exam->ID, 'cu_room', 'Room 402' ) ); ?></small><span style="display:flex;gap:6px;margin-top:5px"><?php echo cu_portal_category_badge( cu_portal_meta( $exam->ID, 'cu_component', 'midterm' ) ); ?><?php echo cu_portal_status_badge( cu_portal_meta( $exam->ID, 'cu_published' ) ? 'active' : 'probation', cu_portal_meta( $exam->ID, 'cu_published' ) ? __( 'Published', 'cityu-teacher-portal' ) : __( 'Draft', 'cityu-teacher-portal' ) ); ?></span></span><span class="cu-pill cu-pill-muted"><?php echo esc_html( $count . '/' . count( $students ) ); ?></span></li>
			<?php endforeach; ?>
			<?php if ( ! $exams ) : ?><li class="cu-list-item"><span class="cu-list-copy"><strong><?php esc_html_e( 'No examinations yet', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Add a class test, midterm or final examination.', 'cityu-teacher-portal' ); ?></small></span></li><?php endif; ?>
		</ul>
		<div class="cu-card-footer"><span><?php esc_html_e( 'Total marks recorded', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $all_marked ); ?></strong></div>
	</section>

	<?php if ( $selected ) :
		$marks = get_post_meta( $selected->ID, 'cu_marks', true );
		$marks = is_array( $marks ) ? $marks : array();
		$total = max( 1, (float) cu_portal_meta( $selected->ID, 'cu_total_marks', 100 ) );
		$values = array();
		foreach ( $marks as $entry ) { if ( is_array( $entry ) && isset( $entry['marks'] ) && '' !== $entry['marks'] ) { $values[] = (float) $entry['marks'] / $total * 100; } }
		$average = cu_portal_average( $values );
		?>
	<section class="cu-card">
		<?php cu_portal_card_heading( get_the_title( $selected ) . ' — ' . __( 'mark sheet', 'cityu-teacher-portal' ), count( $values ) . ' / ' . count( $students ) . ' ' . __( 'students marked', 'cityu-teacher-portal' ), 'marks', '<a class="cu-button cu-button-secondary cu-button-small" href="' . esc_url( cu_portal_admin_url( 'cu_exam', $selected->ID ) ) . '">✎ ' . esc_html__( 'Edit exam', 'cityu-teacher-portal' ) . '</a>' ); ?>
		<div class="cu-card-body cu-grid" style="grid-template-columns:repeat(4,1fr);gap:12px"><div><span class="cu-eyebrow"><?php esc_html_e( 'Component', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( ucfirst( cu_portal_meta( $selected->ID, 'cu_component', 'midterm' ) ) ); ?></strong></div><div><span class="cu-eyebrow"><?php esc_html_e( 'Total marks', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( $total ); ?></strong></div><div><span class="cu-eyebrow"><?php esc_html_e( 'Class average', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( null === $average ? '—' : number_format_i18n( $average, 1 ) . '%' ); ?></strong></div><div><span class="cu-eyebrow"><?php esc_html_e( 'Exam date', 'cityu-teacher-portal' ); ?></span><strong><?php echo esc_html( cu_portal_date( cu_portal_meta( $selected->ID, 'cu_date' ) ) ); ?></strong></div></div>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="cu_save_exam_marks"><input type="hidden" name="exam_id" value="<?php echo esc_attr( $selected->ID ); ?>"><?php wp_nonce_field( 'cu_save_exam_' . $selected->ID, 'cu_nonce' ); ?>
			<div class="cu-table-toolbar"><input class="cu-input" type="search" data-table-search="#cu-exam-mark-table" placeholder="<?php esc_attr_e( 'Search student by name or ID…', 'cityu-teacher-portal' ); ?>"></div>
			<div class="cu-table-wrap"><table class="cu-table" id="cu-exam-mark-table"><thead><tr><th>#</th><th><?php esc_html_e( 'Student', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Marks obtained', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Grade', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Remark', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
			<?php foreach ( $students as $index => $student ) : $entry = isset( $marks[ $student->ID ] ) && is_array( $marks[ $student->ID ] ) ? $marks[ $student->ID ] : array( 'marks' => '', 'remark' => '' ); $mark = isset( $entry['marks'] ) ? $entry['marks'] : ''; $percent = '' !== $mark ? round( (float) $mark / $total * 100 ) : null; $band = cu_portal_grade_band( $percent ); ?>
			<tr data-search="<?php echo esc_attr( strtolower( get_the_title( $student ) . ' ' . cu_portal_student_no( $student->ID ) ) ); ?>"><td><?php echo esc_html( $index + 1 ); ?></td><td><span class="cu-student-cell"><span class="cu-avatar"><?php echo esc_html( cu_portal_initials( get_the_title( $student ) ) ); ?></span><span><strong><?php echo esc_html( get_the_title( $student ) ); ?></strong><small class="cu-subtext"><?php echo esc_html( cu_portal_student_no( $student->ID ) ); ?></small></span></span></td><td><div style="display:flex;align-items:center;gap:7px"><input class="cu-mark-input" type="number" min="0" max="<?php echo esc_attr( $total ); ?>" step="0.5" data-mark-input data-total="<?php echo esc_attr( $total ); ?>" name="marks[<?php echo esc_attr( $student->ID ); ?>][value]" value="<?php echo esc_attr( $mark ); ?>" placeholder="—"><span style="color:#969ca1;font-size:9px">/ <?php echo esc_html( $total ); ?></span><span data-live-percent><?php echo esc_html( null === $percent ? '—' : $percent . '%' ); ?></span></div></td><td><?php echo cu_portal_grade_chip( $band['grade'] ); ?><span data-live-grade hidden><?php echo esc_html( $band['grade'] ); ?></span></td><td><input class="cu-remark-input" type="text" name="marks[<?php echo esc_attr( $student->ID ); ?>][remark]" value="<?php echo esc_attr( isset( $entry['remark'] ) ? $entry['remark'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Optional remark…', 'cityu-teacher-portal' ); ?>"></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
			<div class="cu-card-footer"><span><?php echo esc_html( sprintf( __( '%1$d of %2$d students marked · weight component: %3$s', 'cityu-teacher-portal' ), count( $values ), count( $students ), ucfirst( cu_portal_meta( $selected->ID, 'cu_component', 'midterm' ) ) ) ); ?></span><button class="cu-button" type="submit">✓ <?php esc_html_e( 'Save marks', 'cityu-teacher-portal' ); ?></button></div>
		</form>
	</section>
	<?php else : ?><section class="cu-card"><div class="cu-empty-state"><span>✧</span><h3><?php esc_html_e( 'Select an examination', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Choose an exam or create one to enter marks.', 'cityu-teacher-portal' ); ?></p></div></section><?php endif; ?>
</div>
<?php get_footer(); ?>
