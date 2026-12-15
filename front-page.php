<?php
/**
 * Department dashboard (site front page).
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_data = cse_get_dashboard();

$cse_year_max = 1;
foreach ( $cse_data['by_year'] as $cse_row ) {
	$cse_year_max = max( $cse_year_max, (int) $cse_row['total'] );
}

$cse_pending        = $cse_data['fees']['total'] - $cse_data['fees']['collected'];
$cse_collection_pct = $cse_data['fees']['total'] > 0 ? (int) round( $cse_data['fees']['collected'] / $cse_data['fees']['total'] * 100 ) : 0;

$cse_students_url   = cse_page_url_by_template( 'page-templates/students.php' );
$cse_attendance_url = cse_page_url_by_template( 'page-templates/attendance.php' );
$cse_timetable_url  = cse_page_url_by_template( 'page-templates/timetable.php' );
$cse_fees_url       = cse_page_url_by_template( 'page-templates/fees.php' );
$cse_notices_url    = cse_page_url_by_template( 'page-templates/notices.php' );
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Coordinator workspace</p>
		<h1>Department Overview</h1>
		<p>Odd Semester 2025-26 &middot; B.E. Computer Science &amp; Engineering &middot; <?php echo esc_html( date_i18n( 'j M Y' ) ); ?></p>
	</div>
	<div class="cse-page-head__actions">
		<?php if ( $cse_attendance_url ) : ?>
			<a class="cse-btn cse-btn--ghost" href="<?php echo esc_url( $cse_attendance_url ); ?>">Take Attendance</a>
		<?php endif; ?>
		<?php if ( $cse_students_url ) : ?>
			<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( $cse_students_url ); ?>">Student Directory</a>
		<?php endif; ?>
	</div>
</div>

<?php if ( $cse_data['attendance']['low_count'] > 0 ) : ?>
	<div class="cse-alert">
		<span>
			<strong><?php echo esc_html( number_format_i18n( $cse_data['attendance']['low_count'] ) ); ?> student(s)</strong>
			are below the 75% attendance requirement. Parent intimation letters can be generated from the attendance register.
		</span>
	</div>
<?php endif; ?>

<?php if ( 0 === $cse_data['counts']['total'] && cse_can_manage() ) : ?>
	<div class="cse-alert cse-alert--emerald">
		<span>
			No students on the rolls yet.
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=cse-office' ) ); ?>">Import the demo dataset</a>
			from the CSE Office screen, or add students one at a time.
		</span>
	</div>
<?php endif; ?>

<div class="cse-grid cse-grid--4">
	<div class="cse-stat">
		<div class="cse-stat__top">
			<p class="cse-stat__label">Total students</p>
			<span class="cse-stat__icon cse-badge--indigo">&#128101;</span>
		</div>
		<p class="cse-stat__value"><?php echo esc_html( number_format_i18n( $cse_data['counts']['total'] ) ); ?></p>
		<p class="cse-stat__hint"><?php echo esc_html( $cse_data['counts']['active'] . ' active · ' . $cse_data['counts']['inactive'] . ' inactive' ); ?></p>
	</div>

	<div class="cse-stat">
		<div class="cse-stat__top">
			<p class="cse-stat__label">Avg. attendance</p>
			<span class="cse-stat__icon cse-badge--emerald">&#10003;</span>
		</div>
		<p class="cse-stat__value"><?php echo esc_html( $cse_data['attendance']['pct'] . '%' ); ?></p>
		<?php cse_progress( $cse_data['attendance']['pct'], cse_attendance_tone( $cse_data['attendance']['pct'] ) ); ?>
		<p class="cse-stat__hint"><?php echo esc_html( number_format_i18n( $cse_data['attendance']['held'] ) . ' sessions recorded' ); ?></p>
	</div>

	<div class="cse-stat">
		<div class="cse-stat__top">
			<p class="cse-stat__label">Avg. internal score</p>
			<span class="cse-stat__icon cse-badge--violet">&#128202;</span>
		</div>
		<p class="cse-stat__value"><?php echo esc_html( $cse_data['scores']['avg'] . '%' ); ?></p>
		<?php cse_progress( $cse_data['scores']['avg'], 'violet' ); ?>
		<p class="cse-stat__hint"><?php echo esc_html( 'Highest aggregate ' . $cse_data['scores']['highest'] . '/100' ); ?></p>
	</div>

	<div class="cse-stat">
		<div class="cse-stat__top">
			<p class="cse-stat__label">Fees collected</p>
			<span class="cse-stat__icon cse-badge--amber">&#8377;</span>
		</div>
		<p class="cse-stat__value"><?php echo esc_html( cse_inr( $cse_data['fees']['collected'] ) ); ?></p>
		<?php cse_progress( $cse_collection_pct, $cse_collection_pct >= 80 ? 'emerald' : 'amber' ); ?>
		<p class="cse-stat__hint"><?php echo esc_html( cse_inr( $cse_pending ) . ' pending · ' . $cse_data['fees']['pending_records'] . ' open invoices' ); ?></p>
	</div>
</div>

<div class="cse-grid cse-grid--2 cse-grid--sidebar" style="margin-top:24px;">
	<div class="cse-stack">
		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Enrollment by year</h2>
					<p>Section-wise strength of the current batches</p>
				</div>
				<?php if ( $cse_students_url ) : ?>
					<a class="cse-card__link" href="<?php echo esc_url( $cse_students_url ); ?>">View directory &rarr;</a>
				<?php endif; ?>
			</div>
			<div class="cse-card__body cse-bars">
				<?php foreach ( $cse_data['by_year'] as $cse_row ) : ?>
					<div class="cse-bars__row">
						<div class="cse-bars__label">
							<span><?php echo esc_html( cse_year_label( $cse_row['year'] ) ); ?></span>
							<span><?php echo esc_html( $cse_row['total'] . ' students (' . $cse_row['female'] . ' female)' ); ?></span>
						</div>
						<div class="cse-bars__track">
							<div class="cse-bars__fill" style="width:<?php echo esc_attr( (string) round( $cse_row['total'] / $cse_year_max * 100 ) ); ?>%"></div>
						</div>
					</div>
				<?php endforeach; ?>
				<?php if ( empty( $cse_data['by_year'] ) ) : ?>
					<p class="cse-muted">Enrollment appears here once students are added.</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Attendance watchlist</h2>
					<p>Lowest attendance first &mdash; below 75% requires follow-up</p>
				</div>
			</div>
			<?php if ( empty( $cse_data['watchlist'] ) ) : ?>
				<div class="cse-empty">
					<p>Attendance is on track</p>
					<p>Every student is above the 75% requirement.</p>
				</div>
			<?php else : ?>
				<div class="cse-table-wrap">
					<table class="cse-table">
						<thead>
							<tr>
								<th>Student</th>
								<th>Class</th>
								<th>Sessions</th>
								<th>Attendance</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $cse_data['watchlist'] as $cse_student ) : ?>
								<?php $cse_pct = (int) $cse_student['attendance_pct']; ?>
								<tr>
									<td>
										<a class="cse-person" href="<?php echo esc_url( $cse_student['url'] ); ?>">
											<?php cse_avatar( $cse_student['name'], cse_attendance_tone( $cse_pct ) ); ?>
											<span>
												<span class="cse-cell-strong"><?php echo esc_html( $cse_student['name'] ); ?></span>
												<span class="cse-cell-sub"><?php echo esc_html( $cse_student['roll_no'] ); ?></span>
											</span>
										</a>
									</td>
									<td><?php echo esc_html( cse_year_label( $cse_student['year'] ) . ' · ' . $cse_student['section'] ); ?></td>
									<td><?php echo esc_html( $cse_student['attended'] . '/' . $cse_student['held'] ); ?></td>
									<td>
										<span class="cse-meter">
											<?php cse_progress( $cse_pct, cse_attendance_tone( $cse_pct ) ); ?>
											<?php cse_badge( $cse_pct . '%', cse_attendance_tone( $cse_pct ) ); ?>
										</span>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="cse-stack">
		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Today &middot; <?php echo esc_html( $cse_data['focus_day'] ); ?></h2>
					<p><?php echo esc_html( cse_year_label( $cse_data['focus_year'] ) . ' — Section ' . $cse_data['focus_section'] . ' (your class)' ); ?></p>
				</div>
				<?php if ( $cse_timetable_url ) : ?>
					<a class="cse-card__link" href="<?php echo esc_url( $cse_timetable_url ); ?>">Full grid &rarr;</a>
				<?php endif; ?>
			</div>
			<?php if ( empty( $cse_data['today_classes'] ) ) : ?>
				<div class="cse-empty">
					<p>No periods scheduled</p>
					<p>Add periods to this class from the timetable screen.</p>
				</div>
			<?php else : ?>
				<ul class="cse-list">
					<?php foreach ( $cse_data['today_classes'] as $cse_slot ) : ?>
						<li>
							<div class="cse-list__row">
								<div class="cse-person">
									<span class="cse-slot__code" style="display:grid;place-items:center;width:32px;height:32px;border-radius:10px;background:#eef2ff;">P<?php echo esc_html( (string) $cse_slot['period'] ); ?></span>
									<div>
										<p class="cse-list__title"><?php echo esc_html( $cse_slot['subject_name'] ? $cse_slot['subject_name'] : 'Free period' ); ?></p>
										<p class="cse-list__meta"><?php echo esc_html( ( $cse_slot['faculty'] ? $cse_slot['faculty'] : 'Faculty not assigned' ) . ' · ' . ( $cse_slot['room'] ? $cse_slot['room'] : 'Room TBA' ) ); ?></p>
									</div>
								</div>
								<span class="cse-muted"><?php echo esc_html( cse_period_time( $cse_slot['period'] ) ); ?></span>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Fee follow-ups</h2>
					<p>Oldest dues first</p>
				</div>
				<?php if ( $cse_fees_url ) : ?>
					<a class="cse-card__link" href="<?php echo esc_url( $cse_fees_url ); ?>">Ledger &rarr;</a>
				<?php endif; ?>
			</div>
			<?php if ( empty( $cse_data['due_fees'] ) ) : ?>
				<div class="cse-empty">
					<p>All fees are cleared</p>
					<p>No outstanding demands on the ledger.</p>
				</div>
			<?php else : ?>
				<ul class="cse-list">
					<?php foreach ( $cse_data['due_fees'] as $cse_fee ) : ?>
						<?php $cse_fee_status = cse_fee_status_label( cse_fee_status( $cse_fee['amount'], $cse_fee['paid'] ) ); ?>
						<li>
							<div class="cse-list__row">
								<div>
									<p class="cse-list__title"><?php echo esc_html( $cse_fee['student_name'] ); ?></p>
									<p class="cse-list__meta"><?php echo esc_html( $cse_fee['roll_no'] . ' · ' . $cse_fee['term'] ); ?></p>
									<p class="cse-list__meta"><?php echo esc_html( 'Due ' . ( $cse_fee['due_date'] ? mysql2date( 'j M Y', $cse_fee['due_date'] ) : '—' ) ); ?></p>
								</div>
								<?php cse_badge( cse_inr( $cse_fee['amount'] - $cse_fee['paid'] ), $cse_fee_status['tone'] ); ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Recent notices</h2>
					<p>Latest from the department office</p>
				</div>
				<?php if ( $cse_notices_url ) : ?>
					<a class="cse-card__link" href="<?php echo esc_url( $cse_notices_url ); ?>">All &rarr;</a>
				<?php endif; ?>
			</div>
			<?php if ( empty( $cse_data['notices'] ) ) : ?>
				<div class="cse-empty">
					<p>No notices yet</p>
					<p>Publish a circular from the notice board.</p>
				</div>
			<?php else : ?>
				<ul class="cse-list">
					<?php foreach ( $cse_data['notices'] as $cse_notice ) : ?>
						<li>
							<p class="cse-list__title"><?php echo esc_html( $cse_notice['title'] ); ?></p>
							<p class="cse-list__meta"><?php echo esc_html( $cse_notice['audience'] . ' · ' . wp_date( 'j M Y', (int) $cse_notice['date'] ) ); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php
get_footer();
