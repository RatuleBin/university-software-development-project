<?php
/**
 * Template Name: CSE Marks
 *
 * Marks overview by semester, plus the entry sheet for coordinators.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_can_manage  = cse_can_manage();
$cse_subject_id  = (int) cse_query_arg( 'subject', '0' );
$cse_base_url    = get_permalink( get_queried_object_id() );
$cse_entry       = $cse_can_manage && $cse_subject_id ? cse_get_marks_entry( $cse_subject_id ) : null;

$cse_subjects = cse_get_subjects();
$cse_by_semester = array();
foreach ( $cse_subjects as $cse_subject ) {
	$cse_by_semester[ (int) $cse_subject['semester'] ][] = $cse_subject;
}
ksort( $cse_by_semester );
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Marks &amp; Results</h1>
		<p>Internal and external assessment scores for every CSE subject.</p>
	</div>
</div>

<?php cse_the_flash(); ?>

<?php if ( $cse_entry && $cse_entry['subject'] ) : ?>
	<?php
	$cse_subject = $cse_entry['subject'];
	$cse_totals  = array();
	foreach ( $cse_entry['rows'] as $cse_row ) {
		if ( null !== $cse_row['internal'] && null !== $cse_row['external'] ) {
			$cse_totals[] = (int) $cse_row['internal'] + (int) $cse_row['external'];
		}
	}
	$cse_class_avg = ! empty( $cse_totals ) ? (int) round( array_sum( $cse_totals ) / count( $cse_totals ) ) : null;
	$cse_pass      = count( array_filter( $cse_totals, function ( $value ) { return $value >= 40; } ) );
	$cse_pass_rate = ! empty( $cse_totals ) ? (int) round( $cse_pass / count( $cse_totals ) * 100 ) : null;
	?>

	<a class="cse-breadcrumb" href="<?php echo esc_url( $cse_base_url ); ?>">&larr; All subjects</a>

	<div class="cse-page-head">
		<div>
			<p class="cse-eyebrow">Marks entry</p>
			<h1><?php echo esc_html( $cse_subject['code'] . ' · ' . $cse_subject['name'] ); ?></h1>
			<p>
				<?php echo esc_html( cse_year_label( $cse_subject['year'] ) . ' · Semester ' . $cse_subject['semester'] . ' · ' . $cse_subject['credits'] . ' credits · ' . ( $cse_subject['faculty'] ? $cse_subject['faculty'] : 'Faculty not assigned' ) ); ?>
			</p>
		</div>
	</div>

	<div class="cse-grid cse-grid--3" style="margin-bottom:20px;">
		<div class="cse-stat">
			<p class="cse-stat__label">Class average</p>
			<p class="cse-stat__value"><?php echo esc_html( null === $cse_class_avg ? '—' : $cse_class_avg . '%' ); ?></p>
			<?php cse_progress( null === $cse_class_avg ? 0 : $cse_class_avg, 'indigo' ); ?>
			<p class="cse-stat__hint"><?php echo esc_html( count( $cse_totals ) . ' of ' . count( $cse_entry['rows'] ) . ' students scored' ); ?></p>
		</div>
		<div class="cse-stat">
			<p class="cse-stat__label">Pass rate</p>
			<p class="cse-stat__value"><?php echo esc_html( null === $cse_pass_rate ? '—' : $cse_pass_rate . '%' ); ?></p>
			<?php cse_progress( null === $cse_pass_rate ? 0 : $cse_pass_rate, ( null !== $cse_pass_rate && $cse_pass_rate < 70 ) ? 'amber' : 'emerald' ); ?>
			<p class="cse-stat__hint">Pass mark is 40 / 100</p>
		</div>
		<div class="cse-stat">
			<p class="cse-stat__label">Highest total</p>
			<p class="cse-stat__value"><?php echo esc_html( empty( $cse_totals ) ? '—' : (string) max( $cse_totals ) ); ?></p>
			<p class="cse-stat__hint">Out of 100 (internal + external)</p>
		</div>
	</div>

	<div class="cse-card">
		<div class="cse-card__head">
			<div>
				<h2>Enter marks</h2>
				<p>Internal assessment is out of 40, external examination out of 60. Blank rows are skipped.</p>
			</div>
		</div>

		<?php if ( empty( $cse_entry['rows'] ) ) : ?>
			<div class="cse-empty">
				<p>No students enrolled</p>
				<p>Add students to <?php echo esc_html( cse_year_label( $cse_subject['year'] ) ); ?> before entering marks.</p>
			</div>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php cse_form_fields( 'cse_save_marks', 'cse_save_marks' ); ?>
				<input type="hidden" name="subject_id" value="<?php echo esc_attr( (string) $cse_subject['id'] ); ?>" />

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
							<?php foreach ( $cse_entry['rows'] as $cse_row ) : ?>
								<tr>
									<td class="cse-cell-strong"><?php echo esc_html( $cse_row['roll_no'] ); ?></td>
									<td>
										<?php echo esc_html( $cse_row['name'] ); ?>
										<?php if ( 'active' !== $cse_row['status'] ) : ?>
											<?php cse_badge( ucfirst( $cse_row['status'] ), 'slate' ); ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $cse_row['section'] ); ?></td>
									<td>
										<input type="hidden" name="student_id" value="<?php echo esc_attr( (string) $cse_row['id'] ); ?>" />
										<input class="cse-input cse-input--num" type="number" min="0" max="40" name="internal_<?php echo esc_attr( (string) $cse_row['id'] ); ?>" value="<?php echo esc_attr( null === $cse_row['internal'] ? '' : (string) $cse_row['internal'] ); ?>" placeholder="0" />
									</td>
									<td>
										<input class="cse-input cse-input--num" type="number" min="0" max="60" name="external_<?php echo esc_attr( (string) $cse_row['id'] ); ?>" value="<?php echo esc_attr( null === $cse_row['external'] ? '' : (string) $cse_row['external'] ); ?>" placeholder="0" />
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="cse-card__foot">
					<p class="cse-muted" style="margin:0;">Previously saved scores are pre-filled &mdash; edit and save to update them.</p>
					<div class="cse-inline-actions">
						<a class="cse-btn cse-btn--ghost" href="<?php echo esc_url( $cse_base_url ); ?>">Cancel</a>
						<button type="submit" class="cse-btn cse-btn--primary">Save marks</button>
					</div>
				</div>
			</form>
		<?php endif; ?>
	</div>
<?php else : ?>

	<?php if ( empty( $cse_subjects ) ) : ?>
		<div class="cse-card">
			<div class="cse-empty">
				<p>No subjects yet</p>
				<p>Subjects define the papers that marks are recorded against.</p>
			</div>
		</div>
	<?php else : ?>
		<div class="cse-grid cse-grid--2 cse-grid--sidebar">
			<div class="cse-stack">
				<?php foreach ( $cse_by_semester as $cse_semester => $cse_rows ) : ?>
					<?php $cse_sem_year = (int) ceil( $cse_semester / 2 ); ?>
					<div class="cse-card">
						<div class="cse-card__head">
							<div>
								<h2><?php echo esc_html( cse_year_label( $cse_sem_year ) . ' · Semester ' . $cse_semester ); ?></h2>
								<p>
									<?php echo esc_html( count( $cse_rows ) . ' subject' . ( 1 === count( $cse_rows ) ? '' : 's' ) ); ?>
									<?php if ( $cse_can_manage ) : ?>
										&middot; click a subject to record marks
									<?php endif; ?>
								</p>
							</div>
						</div>
						<div class="cse-table-wrap">
							<table class="cse-table">
								<thead>
									<tr>
										<th>Subject</th>
										<th>Faculty</th>
										<th>Cr.</th>
										<th>Class average</th>
										<th>Pass rate</th>
										<?php if ( $cse_can_manage ) : ?>
											<th class="cse-right">Action</th>
										<?php endif; ?>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $cse_rows as $cse_subject ) : ?>
										<?php $cse_grade = cse_grade( (int) $cse_subject['avg_score'] ); ?>
										<tr>
											<td>
												<span class="cse-cell-strong"><?php echo esc_html( $cse_subject['name'] ); ?></span>
												<span class="cse-cell-sub"><?php echo esc_html( $cse_subject['code'] ); ?></span>
											</td>
											<td><?php echo esc_html( $cse_subject['faculty'] ? $cse_subject['faculty'] : '—' ); ?></td>
											<td><?php echo esc_html( (string) $cse_subject['credits'] ); ?></td>
											<td>
												<?php if ( 0 === (int) $cse_subject['entered'] ) : ?>
													<?php cse_badge( 'Not entered', 'slate' ); ?>
												<?php else : ?>
													<span class="cse-meter">
														<?php cse_progress( (int) $cse_subject['avg_score'], $cse_grade['tone'] ); ?>
														<span><?php echo esc_html( $cse_subject['avg_score'] . '%' ); ?></span>
													</span>
												<?php endif; ?>
											</td>
											<td>
												<?php if ( 0 === (int) $cse_subject['entered'] ) : ?>
													<span class="cse-muted">—</span>
												<?php else : ?>
													<?php
													$cse_pr_tone = 'emerald';
													if ( (int) $cse_subject['pass_rate'] < 70 ) {
														$cse_pr_tone = 'rose';
													} elseif ( (int) $cse_subject['pass_rate'] < 90 ) {
														$cse_pr_tone = 'amber';
													}
													cse_badge( $cse_subject['pass_rate'] . '%', $cse_pr_tone );
													?>
												<?php endif; ?>
											</td>
											<?php if ( $cse_can_manage ) : ?>
												<td class="cse-right">
													<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( add_query_arg( 'subject', (int) $cse_subject['id'], $cse_base_url ) ); ?>">
														<?php echo esc_html( 0 === (int) $cse_subject['entered'] ? 'Enter marks' : 'Edit marks' ); ?>
													</a>
												</td>
											<?php endif; ?>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="cse-stack">
				<?php if ( $cse_can_manage ) : ?>
					<div class="cse-card">
						<div class="cse-card__head">
							<div>
								<h2>Add a subject</h2>
								<p>New papers appear in the list immediately</p>
							</div>
						</div>
						<form class="cse-card__body cse-stack" style="gap:12px;" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php cse_form_fields( 'cse_add_subject', 'cse_add_subject' ); ?>
							<div>
								<label class="cse-label" for="cse-code">Course code *</label>
								<input class="cse-input" id="cse-code" name="code" required placeholder="e.g. CS307" />
							</div>
							<div>
								<label class="cse-label" for="cse-name">Subject name *</label>
								<input class="cse-input" id="cse-name" name="name" required placeholder="e.g. Software Engineering" />
							</div>
							<div class="cse-form-grid">
								<div>
									<label class="cse-label" for="cse-sub-year">Year</label>
									<select class="cse-input" id="cse-sub-year" name="year">
										<?php for ( $cse_i = 1; $cse_i <= 4; $cse_i++ ) : ?>
											<option value="<?php echo esc_attr( (string) $cse_i ); ?>" <?php selected( 3, $cse_i ); ?>><?php echo esc_html( cse_year_label( $cse_i ) ); ?></option>
										<?php endfor; ?>
									</select>
								</div>
								<div>
									<label class="cse-label" for="cse-credits">Credits</label>
									<input class="cse-input" id="cse-credits" name="credits" type="number" min="1" max="8" value="3" />
								</div>
							</div>
							<div>
								<label class="cse-label" for="cse-faculty">Faculty</label>
								<input class="cse-input" id="cse-faculty" name="faculty" placeholder="Dr. A. Kulkarni" />
							</div>
							<button type="submit" class="cse-btn cse-btn--primary cse-btn--block">Add subject</button>
						</form>
					</div>
				<?php endif; ?>

				<div class="cse-card">
					<div class="cse-card__head">
						<div>
							<h2>Grading scale</h2>
							<p>As per the autonomous scheme</p>
						</div>
					</div>
					<ul class="cse-list">
						<?php
						$cse_scale = array(
							array( '90 – 100', 'O', 10, 'emerald' ),
							array( '80 – 89', 'A+', 9, 'emerald' ),
							array( '70 – 79', 'A', 8, 'sky' ),
							array( '60 – 69', 'B+', 7, 'sky' ),
							array( '50 – 59', 'B', 6, 'amber' ),
							array( '40 – 49', 'C', 5, 'amber' ),
							array( 'Below 40', 'F', 0, 'rose' ),
						);
						foreach ( $cse_scale as $cse_row ) :
							?>
							<li>
								<div class="cse-list__row">
									<span class="cse-muted"><?php echo esc_html( $cse_row[0] ); ?></span>
									<span class="cse-inline-actions">
										<?php cse_badge( $cse_row[1], $cse_row[3] ); ?>
										<span class="cse-muted"><?php echo esc_html( $cse_row[2] . ' pts' ); ?></span>
									</span>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	<?php endif; ?>
<?php endif; ?>

<?php
get_footer();
