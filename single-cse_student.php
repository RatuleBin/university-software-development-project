<?php
/**
 * Student profile.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Student profiles contain personally identifiable, academic and financial data.
// Never render a profile to a public visitor or a logged-in non-coordinator.
if ( ! cse_can_manage() ) {
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	wp_die(
		esc_html__( 'You do not have permission to view student records.', 'cse-dept' ),
		esc_html__( 'Forbidden', 'cse-dept' ),
		array( 'response' => 403 )
	);
}

get_header();

$cse_students_url = cse_page_url_by_template( 'page-templates/students.php' );

while ( have_posts() ) :
	the_post();

	$cse_detail = cse_get_student_detail( get_the_ID() );
	if ( ! $cse_detail ) {
		continue;
	}

	$cse_student = $cse_detail['student'];
	$cse_summary = $cse_detail['summary'];

	$cse_mark_count = count( $cse_detail['marks'] );
	$cse_aggregate  = null;
	if ( $cse_mark_count > 0 ) {
		$cse_sum = 0;
		foreach ( $cse_detail['marks'] as $cse_mark ) {
			$cse_sum += (int) $cse_mark['total'];
		}
		$cse_aggregate = (int) round( $cse_sum / $cse_mark_count );
	}
	$cse_grade = null !== $cse_aggregate ? cse_grade( $cse_aggregate ) : null;

	$cse_credits       = 0;
	$cse_total_credits = 0;
	foreach ( $cse_detail['marks'] as $cse_mark ) {
		$cse_total_credits += (int) $cse_mark['credits'];
		if ( (int) $cse_mark['total'] >= 40 ) {
			$cse_credits += (int) $cse_mark['credits'];
		}
	}

	$cse_fee_total = 0;
	$cse_fee_paid  = 0;
	foreach ( $cse_detail['fees'] as $cse_fee ) {
		$cse_fee_total += (int) $cse_fee->amount;
		$cse_fee_paid  += (int) $cse_fee->paid;
	}
	$cse_fee_due = $cse_fee_total - $cse_fee_paid;

	$cse_status_tone = 'active' === $cse_student['status'] ? 'emerald' : ( 'graduated' === $cse_student['status'] ? 'indigo' : 'slate' );
	$cse_att_tone    = cse_attendance_tone( $cse_summary['pct'] );
	$cse_gpa         = cse_gpa( $cse_detail['marks'] );

	// Each row is label => array( value, optional second line ).
	$cse_profile_groups = array(
		'Personal details'     => array(
			'Date of birth' => array( $cse_student['dob'] ? mysql2date( 'j M Y', $cse_student['dob'] ) : '' ),
			'Gender'        => array( $cse_student['gender'] ),
			'Blood group'   => array( $cse_student['blood_group'] ),
			'Nationality'   => array( $cse_student['nationality'] ),
			'Mobile'        => array( $cse_student['phone'] ),
			'Email'         => array( $cse_student['email'] ),
			'Admitted'      => array( $cse_student['admission_year'] ? $cse_student['admission_year'] : '' ),
		),
		'Family and guardian'  => array(
			'Father'   => array( $cse_student['father_name'] ),
			'Mother'   => array( $cse_student['mother_name'] ),
			'Guardian' => array(
				$cse_student['guardian_name'] . ( $cse_student['guardian_name'] && $cse_student['guardian_relation'] ? ' (' . $cse_student['guardian_relation'] . ')' : '' ),
				$cse_student['guardian_phone'],
			),
		),
		'Address'              => array(
			'Present'       => array( $cse_student['address'] ),
			'Permanent'     => array( $cse_student['permanent_address'] ),
			'Home district' => array( $cse_student['district'], $cse_student['division'] ? $cse_student['division'] . ' Division' : '' ),
		),
		'Previous education'   => array(),
	);
	foreach ( array( 'ssc' => 'SSC', 'hsc' => 'HSC' ) as $cse_exam => $cse_exam_label ) {
		$cse_profile_groups['Previous education'][ $cse_exam_label . ' / equivalent' ] = array(
			'' !== $cse_student[ $cse_exam . '_gpa' ] ? 'GPA ' . $cse_student[ $cse_exam . '_gpa' ] . ' / 5.00' : '',
			implode( ' · ', array_filter( array( $cse_student[ $cse_exam . '_board' ] ? $cse_student[ $cse_exam . '_board' ] . ' Board' : '', $cse_student[ $cse_exam . '_year' ] ) ) ),
		);
	}
	?>

	<?php if ( $cse_students_url ) : ?>
		<a class="cse-breadcrumb" href="<?php echo esc_url( $cse_students_url ); ?>">&larr; Back to directory</a>
	<?php endif; ?>

	<div class="cse-card cse-profile">
		<div class="cse-profile__cover"></div>
		<div class="cse-profile__body">
			<div class="cse-profile__identity">
				<span class="cse-avatar cse-avatar--lg cse-avatar--<?php echo esc_attr( $cse_att_tone ); ?>"><?php echo esc_html( cse_initials( $cse_student['name'] ) ); ?></span>
				<div>
					<h1><?php echo esc_html( $cse_student['name'] ); ?></h1>
					<?php if ( '' !== $cse_student['name_bn'] ) : ?>
						<p class="cse-profile__bn" lang="bn"><?php echo esc_html( $cse_student['name_bn'] ); ?></p>
					<?php endif; ?>
					<p>
						<?php echo esc_html( $cse_student['roll_no'] ); ?> &middot;
						<?php echo esc_html( cse_year_label( $cse_student['year'] ) ); ?> &middot;
						Section <?php echo esc_html( $cse_student['section'] ); ?> &middot;
						Semester <?php echo esc_html( (string) $cse_student['semester'] ); ?>
					</p>
				</div>
			</div>
			<div class="cse-profile__actions">
				<?php if ( cse_is_sample_email( $cse_student['email'] ) ) : ?>
					<?php cse_badge( 'Sample record', 'amber' ); ?>
				<?php endif; ?>
				<?php cse_badge( ucfirst( $cse_student['status'] ), $cse_status_tone ); ?>
				<?php if ( current_user_can( 'edit_post', $cse_student['id'] ) ) : ?>
					<a class="cse-btn cse-btn--ghost cse-btn--sm" href="<?php echo esc_url( (string) get_edit_post_link( $cse_student['id'] ) ); ?>">Edit record</a>
				<?php endif; ?>
				<?php if ( cse_can_manage() ) : ?>
					<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php cse_form_fields( 'cse_delete_student', 'cse_delete_student', $cse_students_url ? $cse_students_url : home_url( '/' ) ); ?>
						<input type="hidden" name="student" value="<?php echo esc_attr( (string) $cse_student['id'] ); ?>" />
						<button type="submit" class="cse-btn cse-btn--danger cse-btn--sm" onclick="return confirm('Move this student to the trash?');">Remove</button>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="cse-grid cse-grid--4" style="margin-top:24px;">
		<div class="cse-stat">
			<p class="cse-stat__label">Attendance</p>
			<p class="cse-stat__value"><?php echo esc_html( null === $cse_summary['pct'] ? '—' : $cse_summary['pct'] . '%' ); ?></p>
			<?php cse_progress( null === $cse_summary['pct'] ? 0 : $cse_summary['pct'], $cse_att_tone ); ?>
			<p class="cse-stat__hint"><?php echo esc_html( $cse_summary['attended'] . ' of ' . $cse_summary['held'] . ' sessions attended' ); ?></p>
		</div>
		<div class="cse-stat">
			<p class="cse-stat__label">Aggregate</p>
			<p class="cse-stat__value">
				<?php echo esc_html( null === $cse_aggregate ? '—' : $cse_aggregate . '%' ); ?>
				<?php if ( $cse_grade ) : ?>
					<span style="vertical-align:middle;"><?php cse_badge( $cse_grade['grade'], $cse_grade['tone'] ); ?></span>
				<?php endif; ?>
			</p>
			<?php cse_progress( null === $cse_aggregate ? 0 : $cse_aggregate, $cse_grade ? $cse_grade['tone'] : 'indigo' ); ?>
			<p class="cse-stat__hint"><?php echo esc_html( ( null !== $cse_gpa ? 'GPA ' . number_format( $cse_gpa, 2 ) . ' / 4.00 · ' : '' ) . $cse_mark_count . ' subject' . ( 1 === $cse_mark_count ? '' : 's' ) ); ?></p>
		</div>
		<div class="cse-stat">
			<p class="cse-stat__label">Credits earned</p>
			<p class="cse-stat__value"><?php echo esc_html( $cse_credits . '/' . $cse_total_credits ); ?></p>
			<?php cse_progress( $cse_total_credits > 0 ? (int) round( $cse_credits / $cse_total_credits * 100 ) : 0, 'violet' ); ?>
			<p class="cse-stat__hint">Subjects with a passing grade</p>
		</div>
		<div class="cse-stat">
			<p class="cse-stat__label">Fee balance</p>
			<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $cse_fee_due ) ); ?></p>
			<?php cse_progress( $cse_fee_total > 0 ? (int) round( $cse_fee_paid / $cse_fee_total * 100 ) : 0, 0 === $cse_fee_due ? 'emerald' : 'amber' ); ?>
			<p class="cse-stat__hint"><?php echo esc_html( cse_bdt( $cse_fee_paid ) . ' paid of ' . cse_bdt( $cse_fee_total ) ); ?></p>
		</div>
	</div>

	<div class="cse-grid cse-grid--2 cse-grid--sidebar" style="margin-top:24px;">
		<div class="cse-stack">
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Marks &amp; results</h2>
						<p>Internal (40) + external (60) for every recorded subject</p>
					</div>
					<span class="cse-muted">Aggregate <?php echo esc_html( null === $cse_aggregate ? '—' : $cse_aggregate . '%' ); ?></span>
				</div>

				<?php if ( empty( $cse_detail['marks'] ) ) : ?>
					<div class="cse-empty">
						<p>No marks recorded yet</p>
						<p>Coordinator can record scores from the Marks screen.</p>
					</div>
				<?php else : ?>
					<div class="cse-table-wrap">
						<table class="cse-table cse-table--compact">
							<thead>
								<tr>
									<th>Subject</th>
									<th>Cr.</th>
									<th>Internal</th>
									<th>External</th>
									<th>Total</th>
									<th>Grade</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $cse_detail['marks'] as $cse_mark ) : ?>
									<?php $cse_mark_grade = cse_grade( (int) $cse_mark['total'] ); ?>
									<tr>
										<td>
											<span class="cse-cell-strong"><?php echo esc_html( $cse_mark['subject_name'] ); ?></span>
											<span class="cse-cell-sub"><?php echo esc_html( $cse_mark['subject_code'] . ' · ' . ( $cse_mark['faculty'] ? $cse_mark['faculty'] : '—' ) ); ?></span>
										</td>
										<td><?php echo esc_html( (string) $cse_mark['credits'] ); ?></td>
										<td><?php echo esc_html( $cse_mark['internal'] . '/40' ); ?></td>
										<td><?php echo esc_html( $cse_mark['external'] . '/60' ); ?></td>
										<td class="cse-cell-strong"><?php echo esc_html( (string) $cse_mark['total'] ); ?></td>
										<td><?php cse_badge( $cse_mark_grade['grade'], $cse_mark_grade['tone'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>

			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Fee ledger</h2>
						<p>Term-wise dues and payments</p>
					</div>
				</div>

				<?php if ( empty( $cse_detail['fees'] ) ) : ?>
					<div class="cse-empty">
						<p>No fee records</p>
						<p>A demand is raised automatically when the student is saved.</p>
					</div>
				<?php else : ?>
					<div class="cse-table-wrap">
						<table class="cse-table cse-table--compact">
							<thead>
								<tr>
									<th>Term</th>
									<th>Amount</th>
									<th>Paid</th>
									<th>Balance</th>
									<th>Due date</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $cse_detail['fees'] as $cse_fee ) : ?>
									<?php $cse_fee_label = cse_fee_status_label( cse_fee_status( (int) $cse_fee->amount, (int) $cse_fee->paid ) ); ?>
									<tr>
										<td class="cse-cell-strong"><?php echo esc_html( $cse_fee->term ); ?></td>
										<td><?php echo esc_html( cse_bdt( (int) $cse_fee->amount ) ); ?></td>
										<td><?php echo esc_html( cse_bdt( (int) $cse_fee->paid ) ); ?></td>
										<td><?php echo esc_html( cse_bdt( (int) $cse_fee->amount - (int) $cse_fee->paid ) ); ?></td>
										<td><?php echo esc_html( $cse_fee->due_date ? mysql2date( 'j M Y', $cse_fee->due_date ) : '—' ); ?></td>
										<td><?php cse_badge( $cse_fee_label['label'], $cse_fee_label['tone'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>

			<div class="cse-grid cse-grid--2">
				<?php cse_profile_card( 'Family and guardian', $cse_profile_groups['Family and guardian'] ); ?>
				<?php cse_profile_card( 'Address', $cse_profile_groups['Address'] ); ?>
			</div>
		</div>

		<div class="cse-stack">
			<?php cse_profile_card( 'Personal details', $cse_profile_groups['Personal details'] ); ?>
			<?php cse_profile_card( 'Previous education', $cse_profile_groups['Previous education'] ); ?>

			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Recent attendance</h2>
						<p><?php echo esc_html( $cse_summary['absent'] . ' absent · ' . $cse_summary['late'] . ' late' ); ?></p>
					</div>
				</div>
				<?php if ( empty( $cse_detail['attendance'] ) ) : ?>
					<div class="cse-empty">
						<p>No attendance marked yet</p>
						<p>Sessions appear here as the register is filled in.</p>
					</div>
				<?php else : ?>
					<ul class="cse-list">
						<?php
						$cse_att_tones = array(
							'present' => 'emerald',
							'late'    => 'amber',
							'absent'  => 'rose',
						);
						foreach ( $cse_detail['attendance'] as $cse_att ) :
							?>
							<li>
								<div class="cse-list__row">
									<span class="cse-muted"><?php echo esc_html( mysql2date( 'j M Y', $cse_att->att_date ) ); ?></span>
									<?php cse_badge( ucfirst( $cse_att->status ), isset( $cse_att_tones[ $cse_att->status ] ) ? $cse_att_tones[ $cse_att->status ] : 'slate' ); ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
endwhile;

get_footer();
