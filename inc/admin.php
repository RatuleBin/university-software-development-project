<?php
/**
 * wp-admin screens for the department office.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the CityU Portal menu.
 */
function cse_admin_menu() {
	add_menu_page(
		'CityU Portal',
		'CityU Portal',
		'cse_manage_department',
		'cse-office',
		'cse_admin_dashboard_page',
		'dashicons-welcome-learn-more',
		3
	);

	add_submenu_page( 'cse-office', 'Department Dashboard', 'Dashboard', 'cse_manage_department', 'cse-office', 'cse_admin_dashboard_page' );
	add_submenu_page( 'cse-office', 'Attendance Register', 'Attendance', 'cse_manage_department', 'cse-office-attendance', 'cse_admin_attendance_page' );
	add_submenu_page( 'cse-office', 'Marks Entry', 'Marks', 'cse_manage_department', 'cse-office-marks', 'cse_admin_marks_page' );
	add_submenu_page( 'cse-office', 'Fee Ledger', 'Fees', 'cse_manage_department', 'cse-office-fees', 'cse_admin_fees_page' );
}
add_action( 'admin_menu', 'cse_admin_menu' );

/**
 * Load the shared stylesheets on the department screens and record editors.
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function cse_admin_assets( $hook ) {
	$screen  = get_current_screen();
	$is_edit = $screen && 'post' === $screen->base && in_array( $screen->post_type, array( 'cse_student', 'cse_subject', 'cse_notice' ), true );
	if ( ! $is_edit && false === strpos( (string) $hook, 'cse-office' ) ) {
		return;
	}
	wp_enqueue_style( 'cse-app-admin', CSE_THEME_URI . '/assets/css/app.css', array(), CSE_THEME_VERSION );
	wp_enqueue_style( 'cse-branding-admin', CSE_THEME_URI . '/assets/css/branding.css', array( 'cse-app-admin' ), CSE_THEME_VERSION );
}
add_action( 'admin_enqueue_scripts', 'cse_admin_assets' );

/**
 * Dashboard screen.
 *
 * @return void
 */
function cse_admin_dashboard_page() {
	if ( ! cse_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'cse-dept' ) );
	}

	$data = cse_get_dashboard();
	$has_students = $data['counts']['total'] > 0;
	$name_changes = $has_students ? cse_demo_name_changes() : array();
	?>
	<div class="wrap">
		<div class="cse-page-head">
			<div>
				<p class="cse-eyebrow">Coordinator workspace</p>
				<h1>Department Dashboard</h1>
				<p>City University Bangladesh &middot; Computer Science &amp; Engineering</p>
			</div>
			<div class="cse-page-head__actions">
				<a class="cse-btn cse-btn--ghost" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cse_student' ) ); ?>">Add Student</a>
				<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=cse-office-attendance' ) ); ?>">Take Attendance</a>
			</div>
		</div>

		<?php cse_the_flash(); ?>

		<?php if ( ! $has_students ) : ?>
			<div class="cse-alert">
				<span>No students on the rolls yet. Import the demo dataset to explore the system, or add students one by one.</span>
			</div>
			<div class="cse-card" style="max-width:640px;margin-bottom:20px;">
				<div class="cse-card__head">
					<div>
						<h2>Load demo data</h2>
						<p>Creates 10 sample students with Bangladeshi details, 14 subjects, attendance, marks, fees, a timetable and notices.</p>
					</div>
				</div>
				<div class="cse-card__body">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php cse_form_fields( 'cse_import_demo', 'cse_import_demo' ); ?>
						<button type="submit" class="cse-btn cse-btn--primary">Import demo dataset</button>
					</form>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $name_changes ) : ?>
			<div class="cse-card" style="margin-bottom:20px;">
				<div class="cse-card__head">
					<div>
						<h2>Update existing demo student names</h2>
						<p>Review the roll-to-name mapping and select the rows to update. Only the English display name changes.</p>
					</div>
				</div>
				<form class="cse-card__body" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php cse_form_fields( 'cse_rename_demo_students', 'cse_rename_demo_students' ); ?>
					<fieldset>
						<legend>Select demo students to rename</legend>
						<?php foreach ( $name_changes as $id => $change ) : ?>
							<p><label><input type="checkbox" name="demo_name_ids[]" value="<?php echo esc_attr( (string) $id ); ?>" />
								<?php echo esc_html( $change['roll'] . ': ' . $change['old'] . ' → ' . $change['new'] ); ?>
							</label></p>
						<?php endforeach; ?>
					</fieldset>
					<button type="submit" class="cse-btn cse-btn--primary">Update selected names</button>
				</form>
			</div>
		<?php endif; ?>

		<div class="cse-grid cse-grid--4">
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Total students</p><span class="cse-stat__icon cse-badge--indigo">&#128101;</span></div>
				<p class="cse-stat__value"><?php echo esc_html( number_format_i18n( $data['counts']['total'] ) ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( $data['counts']['active'] . ' active · ' . $data['counts']['inactive'] . ' inactive' ); ?></p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Avg. attendance</p><span class="cse-stat__icon cse-badge--emerald">&#10003;</span></div>
				<p class="cse-stat__value"><?php echo esc_html( $data['attendance']['pct'] . '%' ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( number_format_i18n( $data['attendance']['held'] ) . ' sessions recorded' ); ?></p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Avg. total score</p><span class="cse-stat__icon cse-badge--violet">&#128202;</span></div>
				<p class="cse-stat__value"><?php echo esc_html( $data['scores']['avg'] . '%' ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( 'Highest aggregate ' . $data['scores']['highest'] . '/100' ); ?></p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Fees collected</p><span class="cse-stat__icon cse-badge--amber">৳</span></div>
				<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $data['fees']['collected'] ) ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( cse_bdt( $data['fees']['total'] - $data['fees']['collected'] ) . ' pending · ' . $data['fees']['pending_records'] . ' open invoices' ); ?></p>
			</div>
		</div>

		<div class="cse-grid cse-grid--2 cse-grid--sidebar" style="margin-top:20px;">
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Enrollment by year</h2>
						<p>Section-wise strength of the current batches</p>
					</div>
				</div>
				<div class="cse-card__body cse-bars">
					<?php
					$max = 1;
					foreach ( $data['by_year'] as $row ) {
						$max = max( $max, (int) $row['total'] );
					}
					foreach ( $data['by_year'] as $row ) :
						?>
						<div class="cse-bars__row">
							<div class="cse-bars__label">
								<span><?php echo esc_html( cse_year_label( $row['year'] ) ); ?></span>
								<span><?php echo esc_html( $row['total'] . ' students (' . $row['female'] . ' female)' ); ?></span>
							</div>
							<div class="cse-bars__track">
								<div class="cse-bars__fill" style="width:<?php echo esc_attr( (string) round( $row['total'] / $max * 100 ) ); ?>%"></div>
							</div>
						</div>
					<?php endforeach; ?>
					<?php if ( empty( $data['by_year'] ) ) : ?>
						<p class="cse-muted">No enrollment data yet.</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Attendance watchlist</h2>
						<p>Lowest attendance first</p>
					</div>
					<a class="cse-card__link" href="<?php echo esc_url( admin_url( 'admin.php?page=cse-office-attendance' ) ); ?>">Register &rarr;</a>
				</div>
				<?php if ( empty( $data['watchlist'] ) ) : ?>
					<div class="cse-empty"><p>Nothing to flag</p><p>Attendance is on track for every student.</p></div>
				<?php else : ?>
					<ul class="cse-list">
						<?php foreach ( $data['watchlist'] as $student ) : ?>
							<li>
								<div class="cse-list__row">
									<div class="cse-person">
										<?php cse_avatar( $student['name'], cse_attendance_tone( $student['attendance_pct'] ) ); ?>
										<div>
											<p class="cse-list__title"><?php echo esc_html( $student['name'] ); ?></p>
											<p class="cse-list__meta"><?php echo esc_html( $student['roll_no'] . ' · ' . cse_year_label( $student['year'] ) . ' ' . $student['section'] ); ?></p>
										</div>
									</div>
									<?php cse_badge( $student['attendance_pct'] . '%', cse_attendance_tone( $student['attendance_pct'] ) ); ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<div class="cse-grid cse-grid--2 cse-grid--sidebar" style="margin-top:20px;">
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Fee follow-ups</h2>
						<p>Oldest dues first</p>
					</div>
					<a class="cse-card__link" href="<?php echo esc_url( admin_url( 'admin.php?page=cse-office-fees' ) ); ?>">Ledger &rarr;</a>
				</div>
				<?php if ( empty( $data['due_fees'] ) ) : ?>
					<div class="cse-empty"><p>All clear</p><p>No outstanding fee demands.</p></div>
				<?php else : ?>
					<ul class="cse-list">
						<?php foreach ( $data['due_fees'] as $fee ) : ?>
							<li>
								<div class="cse-list__row">
									<div>
										<p class="cse-list__title"><?php echo esc_html( $fee['student_name'] ); ?></p>
										<p class="cse-list__meta"><?php echo esc_html( $fee['roll_no'] . ' · ' . $fee['term'] ); ?></p>
									</div>
									<?php cse_badge( cse_bdt( $fee['amount'] - $fee['paid'] ), cse_fee_status_label( cse_fee_status( $fee['amount'], $fee['paid'] ) )['tone'] ); ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Shortcuts</h2>
						<p>Common coordinator tasks</p>
					</div>
				</div>
				<div class="cse-card__body cse-inline-actions">
					<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cse_student' ) ); ?>">Students</a>
					<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cse_subject' ) ); ?>">Subjects</a>
					<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cse_notice' ) ); ?>">Notices</a>
					<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( home_url( '/' ) ); ?>">View site</a>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Attendance register screen.
 *
 * @return void
 */
function cse_admin_attendance_page() {
	if ( ! cse_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'cse-dept' ) );
	}

	$date    = cse_query_date( 'date', cse_today() );
	$year    = cse_query_year( 'year', 3 );
	$section = cse_query_arg( 'section', 'A' );
	$cohorts = cse_get_cohorts();
	$sections = array();
	foreach ( $cohorts as $cohort ) {
		$sections[ $cohort['section'] ] = true;
	}
	$sections = array_keys( $sections );
	if ( empty( $sections ) ) {
		$sections = array( 'A' );
	}

	$register = cse_get_attendance_register( $date, $year, $section );
	?>
	<div class="wrap">
		<div class="cse-page-head">
			<div>
				<p class="cse-eyebrow">CityU Portal</p>
				<h1>Attendance Register</h1>
				<p>Mark daily attendance for a class and monitor the 75% requirement.</p>
			</div>
		</div>

		<?php cse_the_flash(); ?>

		<div class="cse-card" style="margin-bottom:20px;">
			<form class="cse-card__body" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="cse-office-attendance" />
				<div class="cse-form-grid cse-form-grid--five">
					<div>
						<label class="cse-label" for="cse-date">Date</label>
						<input class="cse-input" type="date" id="cse-date" name="date" value="<?php echo esc_attr( $date ); ?>" />
					</div>
					<div>
						<label class="cse-label" for="cse-year">Year</label>
						<select class="cse-input" id="cse-year" name="year">
							<?php for ( $y = 1; $y <= 4; $y++ ) : ?>
								<option value="<?php echo esc_attr( (string) $y ); ?>" <?php selected( $year, $y ); ?>><?php echo esc_html( cse_year_label( $y ) ); ?></option>
							<?php endfor; ?>
						</select>
					</div>
					<div>
						<label class="cse-label" for="cse-section">Section</label>
						<select class="cse-input" id="cse-section" name="section">
							<?php foreach ( $sections as $section_option ) : ?>
								<option value="<?php echo esc_attr( $section_option ); ?>" <?php selected( $section, $section_option ); ?>>Section <?php echo esc_html( $section_option ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div></div>
					<div><button type="submit" class="cse-btn cse-btn--dark">Load register</button></div>
				</div>
			</form>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2><?php echo esc_html( cse_year_label( $year ) . ' · Section ' . $section ); ?></h2>
					<p><?php echo esc_html( count( $register['students'] ) . ' students · ' . mysql2date( 'j M Y', $date ) ); ?></p>
				</div>
			</div>

			<?php if ( empty( $register['students'] ) ) : ?>
				<div class="cse-empty">
					<p>No students in this class</p>
					<p>Pick another year or section, or add students to the rolls.</p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php cse_form_fields( 'cse_save_attendance', 'cse_save_attendance', admin_url( 'admin.php?page=cse-office-attendance&date=' . $date . '&year=' . $year . '&section=' . $section ) ); ?>
					<input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>" />

					<div class="cse-table-wrap">
						<table class="cse-table">
							<thead>
								<tr>
									<th>Roll no</th>
									<th>Student</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $register['students'] as $student ) : ?>
									<?php $current = $student['marked'] ? $student['marked'] : 'present'; ?>
									<tr>
										<td class="cse-cell-strong"><?php echo esc_html( $student['roll_no'] ); ?></td>
										<td><?php echo esc_html( $student['name'] ); ?></td>
										<td>
											<input type="hidden" name="student_id[]" value="<?php echo esc_attr( (string) $student['id'] ); ?>" />
											<div class="cse-seg-group">
												<?php foreach ( array( 'present' => 'Present', 'late' => 'Late', 'absent' => 'Absent' ) as $value => $label ) : ?>
													<label class="cse-seg">
														<input type="radio" name="status_<?php echo esc_attr( (string) $student['id'] ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?> />
														<span><?php echo esc_html( $label ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="cse-card__foot">
						<p class="cse-muted" style="margin:0;">Saving overwrites any attendance already recorded for this date and class.</p>
						<button type="submit" class="cse-btn cse-btn--primary">Save attendance</button>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Marks entry screen.
 *
 * @return void
 */
function cse_admin_marks_page() {
	if ( ! cse_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'cse-dept' ) );
	}

	$subject_id = (int) cse_query_arg( 'subject', '0' );
	$entry      = $subject_id ? cse_get_marks_entry( $subject_id ) : null;
	$subjects   = cse_subject_lookup();
	?>
	<div class="wrap">
		<div class="cse-page-head">
			<div>
				<p class="cse-eyebrow">CityU Portal</p>
				<h1>Marks Entry</h1>
				<p>Internal assessment is out of 40, external examination out of 60. Blank rows are skipped.</p>
			</div>
		</div>

		<?php cse_the_flash(); ?>

		<div class="cse-card" style="margin-bottom:20px;">
			<form class="cse-card__body" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="cse-office-marks" />
				<div class="cse-form-grid cse-form-grid--five">
					<div style="grid-column: span 3;">
						<label class="cse-label" for="cse-subject">Subject</label>
						<select class="cse-input" id="cse-subject" name="subject">
							<option value="">Select a subject…</option>
							<?php foreach ( $subjects as $subject ) : ?>
								<option value="<?php echo esc_attr( (string) $subject['id'] ); ?>" <?php selected( $subject_id, (int) $subject['id'] ); ?>>
									<?php echo esc_html( $subject['code'] . ' · ' . $subject['name'] . ' (' . cse_year_label( $subject['year'] ) . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div></div>
					<div><button type="submit" class="cse-btn cse-btn--dark">Open sheet</button></div>
				</div>
			</form>
		</div>

		<?php if ( $entry && $entry['subject'] ) : ?>
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2><?php echo esc_html( $entry['subject']['code'] . ' · ' . $entry['subject']['name'] ); ?></h2>
						<p><?php echo esc_html( cse_year_label( $entry['subject']['year'] ) . ' · Semester ' . $entry['subject']['semester'] . ' · ' . $entry['subject']['credits'] . ' credits · ' . ( $entry['subject']['faculty'] ? $entry['subject']['faculty'] : 'Faculty not assigned' ) ); ?></p>
					</div>
				</div>

				<?php if ( empty( $entry['rows'] ) ) : ?>
					<div class="cse-empty">
						<p>No students enrolled</p>
						<p>Add students to <?php echo esc_html( cse_year_label( $entry['subject']['year'] ) ); ?> before entering marks.</p>
					</div>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php cse_form_fields( 'cse_save_marks', 'cse_save_marks', admin_url( 'admin.php?page=cse-office-marks&subject=' . (int) $entry['subject']['id'] ) ); ?>
						<input type="hidden" name="subject_id" value="<?php echo esc_attr( (string) $entry['subject']['id'] ); ?>" />

						<div class="cse-table-wrap">
							<table class="cse-table">
								<thead>
									<tr>
										<th>Roll no</th>
										<th>Student</th>
										<th>Section</th>
										<th>Internal / 40</th>
										<th>External / 60</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $entry['rows'] as $row ) : ?>
										<tr>
											<td class="cse-cell-strong"><?php echo esc_html( $row['roll_no'] ); ?></td>
											<td>
												<?php echo esc_html( $row['name'] ); ?>
												<?php if ( 'active' !== $row['status'] ) : ?>
													<?php cse_badge( ucfirst( $row['status'] ), 'slate' ); ?>
												<?php endif; ?>
											</td>
											<td><?php echo esc_html( $row['section'] ); ?></td>
											<td>
												<input type="hidden" name="student_id[]" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
												<input class="cse-input cse-input--num" type="number" min="0" max="40" name="internal_<?php echo esc_attr( (string) $row['id'] ); ?>" value="<?php echo esc_attr( null === $row['internal'] ? '' : (string) $row['internal'] ); ?>" placeholder="0" />
											</td>
											<td>
												<input class="cse-input cse-input--num" type="number" min="0" max="60" name="external_<?php echo esc_attr( (string) $row['id'] ); ?>" value="<?php echo esc_attr( null === $row['external'] ? '' : (string) $row['external'] ); ?>" placeholder="0" />
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<div class="cse-card__foot">
							<p class="cse-muted" style="margin:0;">Previously saved scores are pre-filled &mdash; edit and save to update them.</p>
							<button type="submit" class="cse-btn cse-btn--primary">Save marks</button>
						</div>
					</form>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Fee ledger screen.
 *
 * @return void
 */
function cse_admin_fees_page() {
	if ( ! cse_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'cse-dept' ) );
	}

	$ledger = cse_get_fees();
	$status = cse_query_arg( 'status', '' );

	$filters = array(
		''        => 'All invoices',
		'pending' => 'Pending',
		'partial' => 'Partially paid',
		'paid'    => 'Cleared',
	);
	?>
	<div class="wrap">
		<div class="cse-page-head">
			<div>
				<p class="cse-eyebrow">CityU Portal</p>
				<h1>Fee Ledger</h1>
				<p>Term-wise fee demand, collections and outstanding balances.</p>
			</div>
		</div>

		<?php cse_the_flash(); ?>

		<div class="cse-grid cse-grid--4" style="margin-bottom:8px;">
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Total demand</p></div>
				<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $ledger['total'] ) ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( count( $ledger['rows'] ) . ' invoices raised' ); ?></p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Collected</p></div>
				<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $ledger['collected'] ) ); ?></p>
				<p class="cse-stat__hint"><?php echo esc_html( $ledger['total'] > 0 ? round( $ledger['collected'] / $ledger['total'] * 100 ) . '% of demand' : '—' ); ?></p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Outstanding</p></div>
				<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $ledger['total'] - $ledger['collected'] ) ); ?></p>
				<p class="cse-stat__hint">Across all open invoices</p>
			</div>
			<div class="cse-stat">
				<div class="cse-stat__top"><p class="cse-stat__label">Defaulters</p></div>
				<p class="cse-stat__value"><?php echo esc_html( number_format_i18n( $ledger['defaulters'] ) ); ?></p>
				<p class="cse-stat__hint">Students with a pending balance</p>
			</div>
		</div>

		<div class="cse-filters">
			<?php foreach ( $filters as $key => $label ) : ?>
				<a class="cse-chip <?php echo $status === $key ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=cse-office-fees' . ( '' !== $key ? '&status=' . $key : '' ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Invoices</h2>
					<p>Enter the amount received now; it is added to what is already paid. Use a minus amount to correct a mistake.</p>
				</div>
			</div>

			<?php if ( empty( $ledger['rows'] ) ) : ?>
				<div class="cse-empty">
					<p>No invoices yet</p>
					<p>Fee demands are created automatically when a student is saved.</p>
				</div>
			<?php else : ?>
				<div class="cse-table-wrap">
					<table class="cse-table">
						<thead>
							<tr>
								<th>Student</th>
								<th>Class</th>
								<th>Term</th>
								<th>Amount</th>
								<th>Paid</th>
								<th>Balance</th>
								<th>Due date</th>
								<th>Status</th>
								<th>Record payment</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$shown = 0;
							foreach ( $ledger['rows'] as $row ) :
								$row_status = cse_fee_status( $row['amount'], $row['paid'] );
								if ( '' !== $status && $row_status !== $status ) {
									continue;
								}
								$shown++;
								$balance = $row['amount'] - $row['paid'];
								$label   = cse_fee_status_label( $row_status );
								?>
								<tr>
									<td>
										<span class="cse-cell-strong"><?php echo esc_html( $row['student_name'] ); ?></span>
										<span class="cse-cell-sub"><?php echo esc_html( $row['roll_no'] ); ?></span>
									</td>
									<td><?php echo esc_html( cse_year_label( $row['year'] ) . ' · ' . $row['section'] ); ?></td>
									<td><?php echo esc_html( $row['term'] ); ?></td>
									<td><?php echo esc_html( cse_bdt( $row['amount'] ) ); ?></td>
									<td><?php echo esc_html( cse_bdt( $row['paid'] ) ); ?></td>
									<td class="cse-cell-strong"><?php echo esc_html( cse_bdt( $balance ) ); ?></td>
									<td><?php echo esc_html( $row['due_date'] ? mysql2date( 'j M Y', $row['due_date'] ) : '—' ); ?></td>
									<td><?php cse_badge( $label['label'], $label['tone'] ); ?></td>
									<td>
										<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php cse_form_fields( 'cse_record_fee', 'cse_record_fee', admin_url( 'admin.php?page=cse-office-fees' . ( '' !== $status ? '&status=' . $status : '' ) ) ); ?>
											<input type="hidden" name="fee_id" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
											<input class="cse-input cse-input--sm cse-input--num" type="number" min="<?php echo esc_attr( (string) -$row['paid'] ); ?>" max="<?php echo esc_attr( (string) $balance ); ?>" step="1" name="paid" value="<?php echo esc_attr( $balance > 0 ? (string) $balance : '' ); ?>" required aria-label="<?php echo esc_attr( sprintf( 'Amount received from %s in taka', $row['student_name'] ) ); ?>" />
											<button type="submit" class="cse-btn cse-btn--primary cse-btn--sm">Record</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
							<?php if ( 0 === $shown ) : ?>
								<tr><td colspan="9"><div class="cse-empty"><p>No invoices match this filter</p><p>Choose another status to see more rows.</p></div></td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
