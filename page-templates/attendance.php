<?php
/**
 * Template Name: CSE Attendance
 *
 * Daily attendance register plus the shortage list.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_date    = cse_query_date( 'date', cse_today() );
$cse_year    = cse_query_year( 'class_year', 3 );
$cse_section = cse_query_arg( 'section', 'A' );
$cse_base_url = get_permalink( get_queried_object_id() );

$cse_sections = array();
foreach ( cse_get_cohorts() as $cse_cohort ) {
	$cse_sections[ $cse_cohort['section'] ] = true;
}
$cse_sections = array_keys( $cse_sections );
sort( $cse_sections );
if ( empty( $cse_sections ) ) {
	$cse_sections = array( 'A' );
}

$cse_register = cse_get_attendance_register( $cse_date, $cse_year, $cse_section );
$cse_can_manage = cse_can_manage();

$cse_shortage = array();
foreach ( cse_get_students() as $cse_student ) {
	if ( 'active' !== $cse_student['status'] || null === $cse_student['attendance_pct'] ) {
		continue;
	}
	if ( (int) $cse_student['attendance_pct'] < 75 ) {
		$cse_shortage[] = $cse_student;
	}
}
usort(
	$cse_shortage,
	function ( $a, $b ) {
		return (int) $a['attendance_pct'] <=> (int) $b['attendance_pct'];
	}
);
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Attendance Register</h1>
		<p>Mark daily attendance for a class and monitor the 75% requirement.</p>
	</div>
</div>

<?php cse_the_flash(); ?>

<?php if ( $cse_can_manage && ! empty( $cse_register['students'] ) ) : ?>
	<form class="cse-inline-actions" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cse_export_attendance_statuses' ); ?>
		<input type="hidden" name="action" value="cse_export_attendance_statuses" />
		<input type="hidden" name="date" value="<?php echo esc_attr( $cse_date ); ?>" />
		<input type="hidden" name="year" value="<?php echo esc_attr( (string) $cse_year ); ?>" />
		<input type="hidden" name="section" value="<?php echo esc_attr( $cse_section ); ?>" />
		<button type="submit" class="cse-btn cse-btn--ghost">Download saved statuses for C summary</button>
	</form>
<?php endif; ?>

<div class="cse-card" style="margin-bottom:20px;">
	<form class="cse-filter-bar" method="get" action="<?php echo esc_url( $cse_base_url ); ?>">
		<?php cse_page_query_hidden(); ?>
		<div class="cse-form-grid cse-form-grid--filters">
			<div>
				<label class="cse-label" for="cse-date">Date</label>
				<input class="cse-input" type="date" id="cse-date" name="date" value="<?php echo esc_attr( $cse_date ); ?>" />
			</div>
			<div>
				<label class="cse-label" for="cse-year">Year</label>
				<select class="cse-input" id="cse-year" name="class_year">
					<?php for ( $cse_i = 1; $cse_i <= 4; $cse_i++ ) : ?>
						<option value="<?php echo esc_attr( (string) $cse_i ); ?>" <?php selected( $cse_year, $cse_i ); ?>><?php echo esc_html( cse_year_label( $cse_i ) ); ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<div>
				<label class="cse-label" for="cse-section">Section</label>
				<select class="cse-input" id="cse-section" name="section">
					<?php foreach ( $cse_sections as $cse_section_option ) : ?>
						<option value="<?php echo esc_attr( $cse_section_option ); ?>" <?php selected( $cse_section, $cse_section_option ); ?>>Section <?php echo esc_html( $cse_section_option ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div></div>
			<div class="cse-inline-actions">
				<button type="submit" class="cse-btn cse-btn--dark">Load register</button>
			</div>
		</div>
	</form>
</div>

<div class="cse-grid cse-grid--2 cse-grid--sidebar">
	<div class="cse-stack">
		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2><?php echo esc_html( cse_year_label( $cse_year ) . ' · Section ' . $cse_section ); ?></h2>
					<p><?php echo esc_html( count( $cse_register['students'] ) . ' students · ' . mysql2date( 'j M Y', $cse_date ) ); ?></p>
				</div>
			</div>

			<?php if ( ! $cse_can_manage ) : ?>
				<div class="cse-signin">
					<h2>Coordinator access required</h2>
					<p>Sign in with a coordinator account to mark attendance. The register is read-only for visitors.</p>
					<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( wp_login_url( cse_current_request_url() ) ); ?>">Sign in</a>
				</div>

				<?php if ( ! empty( $cse_register['students'] ) ) : ?>
					<div class="cse-table-wrap">
						<table class="cse-table cse-table--compact">
							<thead>
								<tr>
									<th>Roll no</th>
									<th>Student</th>
									<th>Marked</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $cse_register['students'] as $cse_student ) : ?>
									<tr>
										<td class="cse-cell-strong"><?php echo esc_html( $cse_student['roll_no'] ); ?></td>
										<td><?php echo esc_html( $cse_student['name'] ); ?></td>
										<td><?php echo esc_html( $cse_student['marked'] ? ucfirst( $cse_student['marked'] ) : '—' ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			<?php elseif ( empty( $cse_register['students'] ) ) : ?>
				<div class="cse-empty">
					<p>No students in this class</p>
					<p>Pick another year or section, or add students to the rolls.</p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-cse-register>
					<?php cse_form_fields( 'cse_save_attendance', 'cse_save_attendance' ); ?>
					<input type="hidden" name="date" value="<?php echo esc_attr( $cse_date ); ?>" />

					<div class="cse-toolbar">
						<div class="cse-toolbar__group">
							<span class="cse-badge cse-badge--emerald"><span data-cse-count="present">0</span> present</span>
							<span class="cse-badge cse-badge--amber"><span data-cse-count="late">0</span> late</span>
							<span class="cse-badge cse-badge--rose"><span data-cse-count="absent">0</span> absent</span>
						</div>
						<div class="cse-toolbar__group">
							<button type="button" class="cse-btn cse-btn--ghost cse-btn--sm" data-cse-set="present">All present</button>
							<button type="button" class="cse-btn cse-btn--ghost cse-btn--sm" data-cse-set="absent">All absent</button>
						</div>
					</div>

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
								<?php foreach ( $cse_register['students'] as $cse_student ) : ?>
									<?php $cse_current = $cse_student['marked'] ? $cse_student['marked'] : 'present'; ?>
									<tr>
										<td class="cse-cell-strong"><?php echo esc_html( $cse_student['roll_no'] ); ?></td>
										<td>
											<?php echo esc_html( $cse_student['name'] ); ?>
											<span class="cse-cell-sub"><?php echo esc_html( cse_year_label( $cse_student['year'] ) . ' · Section ' . $cse_student['section'] ); ?></span>
										</td>
										<td>
											<input type="hidden" name="student_id[]" value="<?php echo esc_attr( (string) $cse_student['id'] ); ?>" />
											<div class="cse-seg-group">
												<?php foreach ( array( 'present' => 'Present', 'late' => 'Late', 'absent' => 'Absent' ) as $cse_value => $cse_label ) : ?>
													<label class="cse-seg">
														<input type="radio" name="status_<?php echo esc_attr( (string) $cse_student['id'] ); ?>" value="<?php echo esc_attr( $cse_value ); ?>" <?php checked( $cse_current, $cse_value ); ?> />
														<span><?php echo esc_html( $cse_label ); ?></span>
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

	<div class="cse-stack">
		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Shortage list</h2>
					<p>Below the 75% university requirement</p>
				</div>
				<span class="cse-badge cse-badge--<?php echo $cse_shortage ? 'rose' : 'emerald'; ?>"><?php echo esc_html( (string) count( $cse_shortage ) ); ?></span>
			</div>
			<?php if ( empty( $cse_shortage ) ) : ?>
				<div class="cse-empty">
					<p>No shortages</p>
					<p>Every active student is above 75% attendance.</p>
				</div>
			<?php else : ?>
				<ul class="cse-list">
					<?php foreach ( array_slice( $cse_shortage, 0, 8 ) as $cse_student ) : ?>
						<?php $cse_pct = (int) $cse_student['attendance_pct']; ?>
						<li>
							<a class="cse-person" href="<?php echo esc_url( $cse_student['url'] ); ?>">
								<?php cse_avatar( $cse_student['name'], cse_attendance_tone( $cse_pct ) ); ?>
								<span style="flex:1 1 auto;min-width:0;">
									<span class="cse-cell-strong"><?php echo esc_html( $cse_student['name'] ); ?></span>
									<span class="cse-cell-sub"><?php echo esc_html( $cse_student['roll_no'] . ' · ' . cse_year_label( $cse_student['year'] ) . ' ' . $cse_student['section'] ); ?></span>
								</span>
								<?php cse_badge( $cse_pct . '%', cse_attendance_tone( $cse_pct ) ); ?>
							</a>
							<?php cse_progress( $cse_pct, cse_attendance_tone( $cse_pct ) ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>How the register works</h2>
					<p>Department policy</p>
				</div>
			</div>
			<div class="cse-card__body cse-stack" style="gap:10px;">
				<p class="cse-muted" style="margin:0;">Attendance is recorded once per student per date. Re-saving the same date overwrites the earlier entry.</p>
				<p class="cse-muted" style="margin:0;">Late arrivals count as attended but are tracked separately for the shortage list.</p>
				<p class="cse-muted" style="margin:0;">Students below 75% need follow-up with their guardian from the department office.</p>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();
