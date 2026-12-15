<?php
/**
 * Template Name: CU Portal — Course Settings
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$settings = cu_portal_settings();
cu_portal_heading( __( 'Configuration', 'cityu-teacher-portal' ), __( 'Course & grading settings', 'cityu-teacher-portal' ), __( 'Manage the course identity shown to students and configure how each assessment component contributes to the final grade.', 'cityu-teacher-portal' ), 'settings' );
cu_portal_notice();
?>
<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
	<input type="hidden" name="action" value="cu_save_settings"><?php wp_nonce_field( 'cu_save_settings', 'cu_nonce' ); ?>
	<div class="cu-grid cu-dashboard-main cu-section-gap">
		<section class="cu-card">
			<?php cu_portal_card_heading( __( 'Course details', 'cityu-teacher-portal' ), __( 'Shown in the portal, reports and result-sheet letterhead', 'cityu-teacher-portal' ), 'settings' ); ?>
			<div class="cu-card-body"><div class="cu-form-grid">
				<div class="cu-form-field"><label for="cu-course-code"><?php esc_html_e( 'Course code', 'cityu-teacher-portal' ); ?></label><input id="cu-course-code" class="cu-input" name="settings[course_code]" value="<?php echo esc_attr( $settings['course_code'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-section"><?php esc_html_e( 'Section', 'cityu-teacher-portal' ); ?></label><select id="cu-section" class="cu-select" name="settings[section]"><?php foreach ( array( 'A', 'B', 'C', 'D' ) as $section ) : ?><option value="<?php echo esc_attr( $section ); ?>" <?php selected( $settings['section'], $section ); ?>><?php echo esc_html( $section ); ?></option><?php endforeach; ?></select></div>
				<div class="cu-form-field cu-form-span-2"><label for="cu-course-title"><?php esc_html_e( 'Course title', 'cityu-teacher-portal' ); ?></label><input id="cu-course-title" class="cu-input" name="settings[course_title]" value="<?php echo esc_attr( $settings['course_title'] ); ?>"></div>
				<div class="cu-form-field cu-form-span-2"><label for="cu-course-title-bn"><?php esc_html_e( 'Course title (Bengali)', 'cityu-teacher-portal' ); ?></label><input id="cu-course-title-bn" class="cu-input" name="settings[course_title_bn]" value="<?php echo esc_attr( $settings['course_title_bn'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-semester"><?php esc_html_e( 'Semester', 'cityu-teacher-portal' ); ?></label><input id="cu-semester" class="cu-input" name="settings[semester]" value="<?php echo esc_attr( $settings['semester'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-year"><?php esc_html_e( 'Academic year', 'cityu-teacher-portal' ); ?></label><input id="cu-year" class="cu-input" name="settings[academic_year]" value="<?php echo esc_attr( $settings['academic_year'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-credits"><?php esc_html_e( 'Credits', 'cityu-teacher-portal' ); ?></label><input id="cu-credits" class="cu-input" type="number" min="0.5" max="6" step="0.5" name="settings[credits]" value="<?php echo esc_attr( $settings['credits'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-room"><?php esc_html_e( 'Room', 'cityu-teacher-portal' ); ?></label><input id="cu-room" class="cu-input" name="settings[room]" value="<?php echo esc_attr( $settings['room'] ); ?>"></div>
				<div class="cu-form-field"><label for="cu-days"><?php esc_html_e( 'Class days', 'cityu-teacher-portal' ); ?></label><input id="cu-days" class="cu-input" name="settings[schedule_days]" value="<?php echo esc_attr( $settings['schedule_days'] ); ?>" placeholder="Sunday & Tuesday"></div>
				<div class="cu-form-field"><label for="cu-time"><?php esc_html_e( 'Class time', 'cityu-teacher-portal' ); ?></label><input id="cu-time" class="cu-input" name="settings[schedule_time]" value="<?php echo esc_attr( $settings['schedule_time'] ); ?>" placeholder="10:00 AM – 11:30 AM"></div>
			</div></div>
		</section>

		<div class="cu-grid" style="gap:14px">
			<section class="cu-card">
				<?php cu_portal_card_heading( __( 'Assessment weights', 'cityu-teacher-portal' ), __( 'Weights must total exactly 100%', 'cityu-teacher-portal' ), 'award', '<span class="cu-pill cu-pill-red">100% total</span>' ); ?>
				<div class="cu-card-body">
					<?php foreach ( array( 'attendance_weight' => __( 'Attendance', 'cityu-teacher-portal' ), 'coursework_weight' => __( 'Coursework', 'cityu-teacher-portal' ), 'midterm_weight' => __( 'Midterm', 'cityu-teacher-portal' ), 'final_weight' => __( 'Final examination', 'cityu-teacher-portal' ) ) as $key => $label ) : ?>
					<div class="cu-weight-row"><div class="cu-weight-header"><span><?php echo esc_html( $label ); ?></span><span><input class="cu-setting-input" type="number" min="0" max="100" name="settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>"> %</span></div><?php echo cu_portal_progress( $settings[ $key ], 'brand' ); ?></div>
					<?php endforeach; ?>
					<div class="cu-alert-box" style="margin-top:14px"><?php esc_html_e( 'The final mark normalises the weights of components that already contain a score. Components with no marks are excluded until they are recorded.', 'cityu-teacher-portal' ); ?></div>
				</div>
			</section>
			<section class="cu-card">
				<?php cu_portal_card_heading( __( 'Academic policy', 'cityu-teacher-portal' ), __( 'Eligibility and submission rules', 'cityu-teacher-portal' ), 'settings' ); ?>
				<div class="cu-card-body" style="display:grid;gap:12px">
					<div class="cu-form-grid"><div class="cu-form-field"><label for="cu-min-attendance"><?php esc_html_e( 'Minimum attendance %', 'cityu-teacher-portal' ); ?></label><input id="cu-min-attendance" class="cu-input" type="number" min="0" max="100" name="settings[min_attendance]" value="<?php echo esc_attr( $settings['min_attendance'] ); ?>"><small><?php esc_html_e( 'Attendance eligibility threshold for the final examination.', 'cityu-teacher-portal' ); ?></small></div><div class="cu-form-field"><label for="cu-late-penalty"><?php esc_html_e( 'Late submission penalty %', 'cityu-teacher-portal' ); ?></label><input id="cu-late-penalty" class="cu-input" type="number" min="0" max="100" name="settings[late_penalty]" value="<?php echo esc_attr( $settings['late_penalty'] ); ?>"></div></div>
					<label class="cu-toggle-row"><span><strong><?php esc_html_e( 'Publish result sheet', 'cityu-teacher-portal' ); ?></strong><small><?php esc_html_e( 'Mark the result sheet as visible to students.', 'cityu-teacher-portal' ); ?></small></span><input class="cu-toggle" type="checkbox" name="settings[results_published]" value="1" <?php checked( $settings['results_published'] ); ?>></label>
					<label class="cu-toggle-row"><span><strong><?php esc_html_e( 'Allow late submissions', 'cityu-teacher-portal' ); ?></strong><small><?php echo esc_html( sprintf( __( 'Accept late work with a %d%% penalty.', 'cityu-teacher-portal' ), $settings['late_penalty'] ) ); ?></small></span><input class="cu-toggle" type="checkbox" name="settings[allow_late_submission]" value="1" <?php checked( $settings['allow_late_submission'] ); ?>></label>
				</div>
			</section>
		</div>
	</div>
	<div class="cu-card cu-section-gap"><div class="cu-card-body" style="display:flex;justify-content:flex-end;gap:8px;align-items:center"><span class="cu-muted" style="margin-right:auto;font-size:10px"><?php esc_html_e( 'These settings are stored in WordPress options and apply to all result calculations.', 'cityu-teacher-portal' ); ?></span><button class="cu-button" type="submit">✓ <?php esc_html_e( 'Save course settings', 'cityu-teacher-portal' ); ?></button></div></div>
</form>
<section class="cu-card cu-section-gap">
	<?php cu_portal_card_heading( __( 'City University grading scale', 'cityu-teacher-portal' ), __( 'Undergraduate 4.00 scale · percentage bands', 'cityu-teacher-portal' ), 'results' ); ?>
	<div class="cu-table-wrap"><table class="cu-table"><thead><tr><th><?php esc_html_e( 'Letter grade', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Percentage band', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Grade point', 'cityu-teacher-portal' ); ?></th><th><?php esc_html_e( 'Interpretation', 'cityu-teacher-portal' ); ?></th></tr></thead><tbody>
	<?php foreach ( array( array( 'A+', 80, 100, 4.00, 'Outstanding' ), array( 'A', 74, 79, 3.75, 'Excellent' ), array( 'A-', 70, 73, 3.50, 'Very Good' ), array( 'B+', 65, 69, 3.25, 'Good' ), array( 'B', 60, 64, 3.00, 'Satisfactory' ), array( 'B-', 55, 59, 2.75, 'Above Average' ), array( 'C+', 50, 54, 2.50, 'Average' ), array( 'C', 45, 49, 2.25, 'Below Average' ), array( 'D', 40, 44, 2.00, 'Poor' ), array( 'F', 0, 39, 0.00, 'Fail' ) ) as $band ) : ?><tr><td><?php echo cu_portal_grade_chip( $band[0] ); ?></td><td><?php echo esc_html( $band[1] . '% – ' . $band[2] . '%' ); ?></td><td><strong><?php echo esc_html( number_format_i18n( $band[3], 2 ) ); ?></strong></td><td><?php echo esc_html( $band[4] ); ?></td></tr><?php endforeach; ?>
	</tbody></table></div>
</section>
<section class="cu-card"><div class="cu-card-body" style="display:flex;align-items:center;gap:14px"><img src="<?php echo esc_url( cu_portal_logo_url() ); ?>" alt="City University Bangladesh" style="width:150px;border:1px solid var(--cu-line);border-radius:8px;padding:4px;background:white"><div><strong><?php echo esc_html( $settings['course_title'] ); ?></strong><small class="cu-subtext"><?php echo esc_html( $settings['course_code'] . ' · Section ' . $settings['section'] . ' · ' . $settings['academic_year'] ); ?></small><small class="cu-subtext"><?php echo esc_html( $settings['schedule_days'] . ' · ' . $settings['schedule_time'] . ' · ' . $settings['room'] ); ?></small></div><a class="cu-button cu-button-secondary cu-button-small" style="margin-left:auto" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php esc_html_e( 'WordPress profile', 'cityu-teacher-portal' ); ?></a></div></section>
<?php get_footer(); ?>
