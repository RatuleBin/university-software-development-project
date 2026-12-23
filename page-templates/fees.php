<?php
/**
 * Template Name: CSE Fees
 *
 * Fee ledger with payment recording for coordinators.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_can_manage = cse_can_manage();
$cse_base_url   = get_permalink( get_queried_object_id() );
$cse_status     = cse_query_arg( 'status' );
$cse_ledger     = cse_get_fees();

$cse_outstanding  = $cse_ledger['total'] - $cse_ledger['collected'];
$cse_collected_pc = $cse_ledger['total'] > 0 ? (int) round( $cse_ledger['collected'] / $cse_ledger['total'] * 100 ) : 0;

$cse_filters = array(
	''        => 'All invoices',
	'pending' => 'Pending',
	'partial' => 'Partially paid',
	'paid'    => 'Cleared',
);
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Fee Ledger</h1>
		<p>Term-wise fee demand, collections and outstanding balances.</p>
	</div>
</div>

<?php cse_the_flash(); ?>

<div class="cse-grid cse-grid--4">
	<div class="cse-stat">
		<p class="cse-stat__label">Total demand</p>
		<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $cse_ledger['total'] ) ); ?></p>
		<p class="cse-stat__hint"><?php echo esc_html( count( $cse_ledger['rows'] ) . ' invoices raised' ); ?></p>
	</div>
	<div class="cse-stat">
		<p class="cse-stat__label">Collected</p>
		<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $cse_ledger['collected'] ) ); ?></p>
		<?php cse_progress( $cse_collected_pc, 'emerald' ); ?>
		<p class="cse-stat__hint"><?php echo esc_html( $cse_collected_pc . '% of demand' ); ?></p>
	</div>
	<div class="cse-stat">
		<p class="cse-stat__label">Outstanding</p>
		<p class="cse-stat__value"><?php echo esc_html( cse_bdt( $cse_outstanding ) ); ?></p>
		<?php cse_progress( 100 - $cse_collected_pc, $cse_outstanding > 0 ? 'amber' : 'emerald' ); ?>
		<p class="cse-stat__hint">Across all open invoices</p>
	</div>
	<div class="cse-stat">
		<p class="cse-stat__label">Defaulters</p>
		<p class="cse-stat__value"><?php echo esc_html( number_format_i18n( $cse_ledger['defaulters'] ) ); ?></p>
		<p class="cse-stat__hint">Students with a pending balance</p>
	</div>
</div>

<div class="cse-filters">
	<?php foreach ( $cse_filters as $cse_key => $cse_label ) : ?>
		<a class="cse-chip<?php echo $cse_status === $cse_key ? ' is-active' : ''; ?>" href="<?php echo esc_url( '' !== $cse_key ? add_query_arg( 'status', $cse_key, $cse_base_url ) : $cse_base_url ); ?>">
			<?php echo esc_html( $cse_label ); ?>
		</a>
	<?php endforeach; ?>
</div>

<div class="cse-card">
	<div class="cse-card__head">
		<div>
			<h2>Invoices</h2>
			<p><?php echo $cse_can_manage ? 'Enter the amount received now; it is added to what is already paid. Use a minus amount to correct a mistake.' : 'Read-only view of the department ledger'; ?></p>
		</div>
	</div>

	<?php if ( empty( $cse_ledger['rows'] ) ) : ?>
		<div class="cse-empty">
			<p>No invoices yet</p>
			<p>Fee demands are raised automatically when a student is saved.</p>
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
						<?php if ( $cse_can_manage ) : ?>
							<th>Record payment</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php
					$cse_shown = 0;
					foreach ( $cse_ledger['rows'] as $cse_row ) :
						$cse_row_status = cse_fee_status( $cse_row['amount'], $cse_row['paid'] );
						if ( '' !== $cse_status && $cse_row_status !== $cse_status ) {
							continue;
						}
						$cse_shown++;
						$cse_balance = $cse_row['amount'] - $cse_row['paid'];
						$cse_label   = cse_fee_status_label( $cse_row_status );
						?>
						<tr>
							<td>
								<?php if ( $cse_row['student_url'] ) : ?>
									<a class="cse-cell-strong" href="<?php echo esc_url( $cse_row['student_url'] ); ?>"><?php echo esc_html( $cse_row['student_name'] ); ?></a>
								<?php else : ?>
									<span class="cse-cell-strong"><?php echo esc_html( $cse_row['student_name'] ); ?></span>
								<?php endif; ?>
								<span class="cse-cell-sub"><?php echo esc_html( $cse_row['roll_no'] ); ?></span>
							</td>
							<td><?php echo esc_html( cse_year_label( $cse_row['year'] ) . ' · ' . $cse_row['section'] ); ?></td>
							<td><?php echo esc_html( $cse_row['term'] ); ?></td>
							<td><?php echo esc_html( cse_bdt( $cse_row['amount'] ) ); ?></td>
							<td><?php echo esc_html( cse_bdt( $cse_row['paid'] ) ); ?></td>
							<td class="cse-cell-strong"><?php echo esc_html( cse_bdt( $cse_balance ) ); ?></td>
							<td><?php echo esc_html( $cse_row['due_date'] ? mysql2date( 'j M Y', $cse_row['due_date'] ) : '—' ); ?></td>
							<td><?php cse_badge( $cse_label['label'], $cse_label['tone'] ); ?></td>
							<?php if ( $cse_can_manage ) : ?>
								<td>
									<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<?php cse_form_fields( 'cse_record_fee', 'cse_record_fee' ); ?>
										<input type="hidden" name="fee_id" value="<?php echo esc_attr( (string) $cse_row['id'] ); ?>" />
										<input class="cse-input cse-input--sm cse-input--num" type="number" min="<?php echo esc_attr( (string) -$cse_row['paid'] ); ?>" max="<?php echo esc_attr( (string) $cse_balance ); ?>" step="1" name="paid" value="<?php echo esc_attr( $cse_balance > 0 ? (string) $cse_balance : '' ); ?>" required aria-label="<?php echo esc_attr( sprintf( 'Amount received from %s in taka', $cse_row['student_name'] ) ); ?>" />
										<button type="submit" class="cse-btn cse-btn--primary cse-btn--sm">Record</button>
									</form>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
					<?php if ( 0 === $cse_shown ) : ?>
						<tr>
							<td colspan="<?php echo $cse_can_manage ? '9' : '8'; ?>">
								<div class="cse-empty">
									<p>No invoices match this filter</p>
									<p>Choose another status to see more rows.</p>
								</div>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
