<?php
/**
 * Template Name: CSE Timetable
 *
 * Weekly period grid with inline editing for coordinators.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_can_manage = cse_can_manage();
$cse_year       = cse_query_year( 'class_year', 3 );
$cse_section    = cse_query_arg( 'section', 'A' );
$cse_base_url   = get_permalink( get_queried_object_id() );

$cse_sections = array();
foreach ( cse_get_cohorts() as $cse_cohort ) {
	$cse_sections[ $cse_cohort['section'] ] = true;
}
$cse_sections = array_keys( $cse_sections );
sort( $cse_sections );
if ( empty( $cse_sections ) ) {
	$cse_sections = array( 'A' );
}

$cse_slots = array();
foreach ( cse_get_timetable( $cse_year, $cse_section ) as $cse_slot ) {
	$cse_slots[ $cse_slot['day'] . '-' . $cse_slot['period'] ] = $cse_slot;
}

// Periods saved on a day that is no longer a working day (for example Friday)
// stay visible, so they can be moved or cleared.
$cse_grid_days = array_values( array_unique( array_merge( cse_days(), wp_list_pluck( array_values( $cse_slots ), 'day' ) ) ) );

$cse_subjects = cse_subject_lookup();
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Class Timetable</h1>
		<p>Weekly period grid for each class. <?php echo $cse_can_manage ? 'Use the × on a period to clear it.' : ''; ?></p>
	</div>
</div>

<?php cse_the_flash(); ?>

<div class="cse-card" style="margin-bottom:20px;">
	<form class="cse-filter-bar" method="get" action="<?php echo esc_url( $cse_base_url ); ?>">
		<?php cse_page_query_hidden(); ?>
		<div class="cse-form-grid cse-form-grid--filters">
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
			<div></div>
			<div class="cse-inline-actions">
				<button type="submit" class="cse-btn cse-btn--dark">Load timetable</button>
			</div>
		</div>
	</form>
</div>

<div class="cse-stack">
	<div class="cse-stack">
		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2><?php echo esc_html( cse_year_label( $cse_year ) . ' · Section ' . $cse_section ); ?></h2>
					<p><?php echo esc_html( count( $cse_slots ) . ' periods scheduled across the week' ); ?></p>
				</div>
			</div>

			<div class="cse-table-wrap" style="padding:16px;">
				<table class="cse-tt">
					<thead>
						<tr>
							<th style="width:88px;">Day</th>
							<?php foreach ( cse_periods() as $cse_period ) : ?>
								<th>
									<span class="cse-tt__period">Period <?php echo esc_html( (string) $cse_period ); ?></span>
									<span class="cse-tt__time"><?php echo esc_html( cse_period_time( $cse_period ) ); ?></span>
								</th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $cse_grid_days as $cse_day ) : ?>
							<tr>
								<th><span class="cse-tt__day"><?php echo esc_html( $cse_day ); ?></span></th>
								<?php foreach ( cse_periods() as $cse_period ) : ?>
									<?php $cse_key = $cse_day . '-' . $cse_period; ?>
									<td>
										<?php if ( isset( $cse_slots[ $cse_key ] ) ) : ?>
											<?php $cse_slot = $cse_slots[ $cse_key ]; ?>
											<div class="cse-slot">
												<span class="cse-slot__code"><?php echo esc_html( $cse_slot['subject_code'] ? $cse_slot['subject_code'] : '—' ); ?></span>
												<span class="cse-slot__name"><?php echo esc_html( $cse_slot['subject_name'] ? $cse_slot['subject_name'] : 'Unassigned' ); ?></span>
												<span class="cse-slot__meta"><?php echo esc_html( ( $cse_slot['room'] ? $cse_slot['room'] : 'Room TBA' ) . ' · ' . ( $cse_slot['faculty'] ? $cse_slot['faculty'] : '—' ) ); ?></span>
												<?php if ( $cse_can_manage ) : ?>
													<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
														<?php cse_form_fields( 'cse_delete_slot', 'cse_delete_slot' ); ?>
														<input type="hidden" name="slot_id" value="<?php echo esc_attr( (string) $cse_slot['id'] ); ?>" />
														<button type="submit" class="cse-slot__remove" aria-label="<?php echo esc_attr( sprintf( 'Remove %s on %s period %d', $cse_slot['subject_code'] ? $cse_slot['subject_code'] : 'slot', $cse_day, $cse_period ) ); ?>">&times;</button>
													</form>
												<?php endif; ?>
											</div>
										<?php else : ?>
											<div class="cse-slot--free">free</div>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>

	<div class="cse-grid cse-grid--2">
		<?php if ( $cse_can_manage ) : ?>
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>Assign a period</h2>
						<p><?php echo esc_html( cse_year_label( $cse_year ) . ' · Section ' . $cse_section ); ?></p>
					</div>
				</div>
				<form class="cse-card__body cse-stack" style="gap:12px;" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php cse_form_fields( 'cse_save_slot', 'cse_save_slot' ); ?>
					<input type="hidden" name="year" value="<?php echo esc_attr( (string) $cse_year ); ?>" />
					<input type="hidden" name="section" value="<?php echo esc_attr( $cse_section ); ?>" />
					<div class="cse-form-grid">
						<div>
							<label class="cse-label" for="cse-day">Day</label>
							<select class="cse-input" id="cse-day" name="day">
								<?php foreach ( cse_days() as $cse_day ) : ?>
									<option value="<?php echo esc_attr( $cse_day ); ?>"><?php echo esc_html( $cse_day ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div>
							<label class="cse-label" for="cse-period">Period</label>
							<select class="cse-input" id="cse-period" name="period">
								<?php foreach ( cse_periods() as $cse_period ) : ?>
									<option value="<?php echo esc_attr( (string) $cse_period ); ?>" <?php selected( 4, $cse_period ); ?>>Period <?php echo esc_html( (string) $cse_period ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div>
						<label class="cse-label" for="cse-slot-subject">Subject</label>
						<select class="cse-input" id="cse-slot-subject" name="subject_id" required>
							<option value="">Select a subject…</option>
							<option value="0">Free period (clears the slot)</option>
							<?php foreach ( $cse_subjects as $cse_subject ) : ?>
								<option value="<?php echo esc_attr( (string) $cse_subject['id'] ); ?>">
									<?php echo esc_html( $cse_subject['code'] . ' · ' . $cse_subject['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="cse-label" for="cse-room">Room / Lab</label>
						<input class="cse-input" id="cse-room" name="room" placeholder="CS-104 or Lab-2" />
					</div>
					<button type="submit" class="cse-btn cse-btn--primary cse-btn--block">Save period</button>
				</form>
			</div>
		<?php endif; ?>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Reading the grid</h2>
					<p>Department notes</p>
				</div>
			</div>
			<div class="cse-card__body cse-stack" style="gap:10px;">
				<p class="cse-muted" style="margin:0;">Classes run <?php echo esc_html( cse_days()[0] . ' to ' . cse_days()[ count( cse_days() ) - 1 ] ); ?>, 09:00 to 16:20, with a lunch and prayer break from 12:55 to 13:35.</p>
				<p class="cse-muted" style="margin:0;">Lab sessions are held in Lab-1, Lab-2 or Lab-3.</p>
				<p class="cse-muted" style="margin:0;">One slot exists per class, day and period &mdash; saving over a slot replaces it, and choosing &ldquo;Free period&rdquo; clears it.</p>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();
