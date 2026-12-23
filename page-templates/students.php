<?php
/**
 * Template Name: CSE Students
 *
 * Student directory with search and cohort filters.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_search    = cse_query_arg( 'q' );
$cse_year_raw  = cse_query_arg( 'class_year' );
$cse_year      = preg_match( '/^[1-4]$/', $cse_year_raw ) ? (int) $cse_year_raw : 0;
$cse_section   = cse_query_arg( 'section' );
$cse_status    = cse_query_arg( 'status' );
$cse_base_url  = get_permalink( get_queried_object_id() );

$cse_students = cse_get_students(
	array(
		'search'  => $cse_search,
		'year'    => $cse_year,
		'section' => $cse_section,
		'status'  => $cse_status,
	)
);

$cse_sections = array();
foreach ( cse_get_cohorts() as $cse_cohort ) {
	$cse_sections[ $cse_cohort['section'] ] = true;
}
$cse_sections = array_keys( $cse_sections );
sort( $cse_sections );

$cse_has_filters = ( '' !== $cse_search || $cse_year || '' !== $cse_section || '' !== $cse_status );
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Student Directory</h1>
		<p>Every student on the CSE rolls, with attendance, academics and fee status.</p>
	</div>
	<?php if ( cse_can_manage() ) : ?>
		<div class="cse-page-head__actions">
			<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cse_student' ) ); ?>">Add Student</a>
		</div>
	<?php endif; ?>
</div>

<?php cse_the_flash(); ?>

<div class="cse-card" style="margin-bottom:20px;">
	<form class="cse-filter-bar" method="get" action="<?php echo esc_url( $cse_base_url ); ?>">
		<?php cse_page_query_hidden(); ?>
		<div class="cse-form-grid cse-form-grid--filters">
			<div>
				<label class="cse-label" for="cse-q">Search</label>
				<input class="cse-input" type="search" id="cse-q" name="q" value="<?php echo esc_attr( $cse_search ); ?>" placeholder="Name, roll no, phone or district" />
			</div>
			<div>
				<label class="cse-label" for="cse-year">Year</label>
				<select class="cse-input" id="cse-year" name="class_year">
					<option value="">All years</option>
					<?php for ( $cse_i = 1; $cse_i <= 4; $cse_i++ ) : ?>
						<option value="<?php echo esc_attr( (string) $cse_i ); ?>" <?php selected( $cse_year, $cse_i ); ?>><?php echo esc_html( cse_year_label( $cse_i ) ); ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<div>
				<label class="cse-label" for="cse-section">Section</label>
				<select class="cse-input" id="cse-section" name="section">
					<option value="">All sections</option>
					<?php foreach ( $cse_sections as $cse_section_option ) : ?>
						<option value="<?php echo esc_attr( $cse_section_option ); ?>" <?php selected( $cse_section, $cse_section_option ); ?>>Section <?php echo esc_html( $cse_section_option ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label class="cse-label" for="cse-status">Status</label>
				<select class="cse-input" id="cse-status" name="status">
					<option value="">Any status</option>
					<?php foreach ( array( 'active', 'inactive', 'graduated' ) as $cse_status_option ) : ?>
						<option value="<?php echo esc_attr( $cse_status_option ); ?>" <?php selected( $cse_status, $cse_status_option ); ?>><?php echo esc_html( ucfirst( $cse_status_option ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="cse-inline-actions">
				<button type="submit" class="cse-btn cse-btn--dark">Filter</button>
				<?php if ( $cse_has_filters ) : ?>
					<a class="cse-btn cse-btn--ghost" href="<?php echo esc_url( $cse_base_url ); ?>">Clear</a>
				<?php endif; ?>
			</div>
		</div>
	</form>
</div>

<div class="cse-card">
	<div class="cse-toolbar">
		<p class="cse-section-title" style="margin:0;">
			<strong><?php echo esc_html( number_format_i18n( count( $cse_students ) ) ); ?> student<?php echo 1 === count( $cse_students ) ? '' : 's'; ?> found</strong>
		</p>
		<p class="cse-muted" style="margin:0;">Roll numbers are unique &mdash; duplicates are rejected on save</p>
	</div>

	<?php if ( empty( $cse_students ) ) : ?>
		<div class="cse-empty">
			<p>No students match these filters</p>
			<p>Try a different year or section, or clear the search term.</p>
		</div>
	<?php else : ?>
		<div class="cse-table-wrap">
			<table class="cse-table cse-table--directory">
				<thead>
					<tr>
						<th>Student</th>
						<th>Class</th>
						<th>Contact</th>
						<th>Home district</th>
						<th>Attendance</th>
						<th>Aggregate</th>
						<th>Fees</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $cse_students as $cse_student ) : ?>
						<?php
						$cse_pct        = $cse_student['attendance_pct'];
						$cse_grade      = null !== $cse_student['avg_score'] ? cse_grade( (int) $cse_student['avg_score'] ) : null;
						$cse_fee_status = cse_fee_status( $cse_student['fee_total'], $cse_student['fee_paid'] );
						$cse_fee_label  = cse_fee_status_label( $cse_fee_status );
						?>
						<tr>
							<td>
								<a class="cse-person" href="<?php echo esc_url( $cse_student['url'] ); ?>">
									<?php cse_avatar( $cse_student['name'], cse_attendance_tone( $cse_pct ) ); ?>
									<span>
										<span class="cse-cell-strong"><?php echo esc_html( $cse_student['name'] ); ?></span>
										<?php if ( '' !== $cse_student['name_bn'] ) : ?>
											<span class="cse-cell-sub" lang="bn"><?php echo esc_html( $cse_student['name_bn'] ); ?></span>
										<?php endif; ?>
										<span class="cse-cell-sub"><?php echo esc_html( $cse_student['roll_no'] ); ?></span>
									</span>
								</a>
							</td>
							<td>
								<?php echo esc_html( cse_year_label( $cse_student['year'] ) ); ?>
								<span class="cse-cell-sub">Section <?php echo esc_html( $cse_student['section'] ); ?> &middot; Sem <?php echo esc_html( (string) $cse_student['semester'] ); ?></span>
							</td>
							<td>
								<?php echo esc_html( $cse_student['email'] ? $cse_student['email'] : '—' ); ?>
								<span class="cse-cell-sub"><?php echo esc_html( $cse_student['phone'] ? $cse_student['phone'] : '—' ); ?></span>
							</td>
							<td>
								<?php echo esc_html( $cse_student['district'] ? $cse_student['district'] : '—' ); ?>
								<?php if ( '' !== $cse_student['division'] ) : ?>
									<span class="cse-cell-sub"><?php echo esc_html( $cse_student['division'] . ' Division' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<span class="cse-meter">
									<?php cse_progress( null === $cse_pct ? 0 : (int) $cse_pct, cse_attendance_tone( $cse_pct ) ); ?>
									<?php cse_badge( null === $cse_pct ? '—' : $cse_pct . '%', cse_attendance_tone( $cse_pct ) ); ?>
								</span>
							</td>
							<td>
								<?php if ( null === $cse_student['avg_score'] || ! $cse_grade ) : ?>
									<span class="cse-muted">No marks</span>
								<?php else : ?>
									<span class="cse-cell-strong"><?php echo esc_html( $cse_student['avg_score'] . '%' ); ?></span>
									<?php cse_badge( $cse_grade['grade'], $cse_grade['tone'] ); ?>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( 0 === $cse_student['fee_total'] ) : ?>
									<span class="cse-muted">No ledger</span>
								<?php elseif ( 'paid' === $cse_fee_status ) : ?>
									<?php cse_badge( 'Cleared', 'emerald' ); ?>
								<?php else : ?>
									<?php cse_badge( cse_bdt( $cse_student['fee_total'] - $cse_student['fee_paid'] ) . ' due', $cse_fee_label['tone'] ); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
