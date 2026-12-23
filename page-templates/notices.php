<?php
/**
 * Template Name: CSE Notices
 *
 * Notice board with a composer for coordinators.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cse_can_manage = cse_can_manage();
$cse_notices    = cse_get_notices();
$cse_pinned     = 0;
foreach ( $cse_notices as $cse_notice ) {
	if ( $cse_notice['pinned'] ) {
		$cse_pinned++;
	}
}

$cse_audiences = array( 'All students' );
foreach ( cse_get_cohorts() as $cse_cohort ) {
	$cse_audiences[] = cse_year_label( $cse_cohort['year'] ) . ' — Section ' . $cse_cohort['section'];
}
$cse_audiences[] = 'All faculty';
?>

<div class="cse-page-head">
	<div>
		<p class="cse-eyebrow">Department</p>
		<h1>Notice Board</h1>
		<p>Publish circulars to classes &mdash; pinned notices surface on the dashboard.</p>
	</div>
</div>

<?php cse_the_flash(); ?>

<div class="cse-grid cse-grid--2 cse-grid--sidebar">
	<div class="cse-stack">
		<p class="cse-section-title">
			<span><strong><?php echo esc_html( number_format_i18n( count( $cse_notices ) ) . ' notices' ); ?></strong> &middot; <?php echo esc_html( $cse_pinned . ' pinned' ); ?></span>
		</p>

		<?php if ( empty( $cse_notices ) ) : ?>
			<div class="cse-card">
				<div class="cse-empty">
					<p>No notices yet</p>
					<p>Use the composer to publish the first circular.</p>
				</div>
			</div>
		<?php else : ?>
			<?php foreach ( $cse_notices as $cse_notice ) : ?>
				<article class="cse-notice<?php echo $cse_notice['pinned'] ? ' cse-notice--pinned' : ''; ?>">
					<div class="cse-notice__head">
						<div>
							<div class="cse-notice__meta">
								<?php if ( $cse_notice['pinned'] ) : ?>
									<?php cse_badge( 'Pinned', 'rose' ); ?>
								<?php endif; ?>
								<?php cse_badge( $cse_notice['audience'], 'indigo' ); ?>
								<span class="cse-notice__date"><?php echo esc_html( wp_date( 'j M Y', (int) $cse_notice['date'] ) ); ?></span>
							</div>
							<h2><?php echo esc_html( $cse_notice['title'] ); ?></h2>
						</div>

						<?php if ( $cse_can_manage ) : ?>
							<div class="cse-notice__actions">
								<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php cse_form_fields( 'cse_toggle_notice', 'cse_toggle_notice' ); ?>
									<input type="hidden" name="notice_id" value="<?php echo esc_attr( (string) $cse_notice['id'] ); ?>" />
									<button type="submit" class="cse-btn cse-btn--ghost cse-btn--sm"><?php echo esc_html( $cse_notice['pinned'] ? 'Unpin' : 'Pin' ); ?></button>
								</form>
								<form class="cse-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php cse_form_fields( 'cse_delete_notice', 'cse_delete_notice' ); ?>
									<input type="hidden" name="notice_id" value="<?php echo esc_attr( (string) $cse_notice['id'] ); ?>" />
									<button type="submit" class="cse-btn cse-btn--danger cse-btn--sm">Delete</button>
								</form>
							</div>
						<?php endif; ?>
					</div>
					<p class="cse-notice__body"><?php echo esc_html( $cse_notice['body'] ); ?></p>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div class="cse-stack">
		<?php if ( $cse_can_manage ) : ?>
			<div class="cse-card">
				<div class="cse-card__head">
					<div>
						<h2>New notice</h2>
						<p>Visible to students immediately</p>
					</div>
				</div>
				<form class="cse-card__body cse-stack" style="gap:12px;" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php cse_form_fields( 'cse_create_notice', 'cse_create_notice' ); ?>
					<div>
						<label class="cse-label" for="cse-title">Title *</label>
						<input class="cse-input" id="cse-title" name="title" required placeholder="e.g. Mid-semester exam schedule" />
					</div>
					<div>
						<label class="cse-label" for="cse-body">Message *</label>
						<textarea class="cse-input" id="cse-body" name="body" rows="5" required placeholder="Write the circular text…"></textarea>
					</div>
					<div>
						<label class="cse-label" for="cse-audience">Audience</label>
						<select class="cse-input" id="cse-audience" name="audience">
							<?php foreach ( $cse_audiences as $cse_audience ) : ?>
								<option value="<?php echo esc_attr( $cse_audience ); ?>"><?php echo esc_html( $cse_audience ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<label class="cse-check">
						<input type="checkbox" name="pinned" value="1" />
						Pin to the top of the board
					</label>
					<button type="submit" class="cse-btn cse-btn--primary cse-btn--block">Publish notice</button>
				</form>
			</div>
		<?php else : ?>
			<div class="cse-card">
				<div class="cse-signin">
					<h2>Coordinator access required</h2>
					<p>Sign in with a coordinator account to publish notices to classes.</p>
					<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( wp_login_url( cse_current_request_url() ) ); ?>">Sign in</a>
				</div>
			</div>
		<?php endif; ?>

		<div class="cse-card">
			<div class="cse-card__head">
				<div>
					<h2>Circulation tips</h2>
					<p>Keep the board useful</p>
				</div>
			</div>
			<div class="cse-card__body cse-stack" style="gap:10px;">
				<p class="cse-muted" style="margin:0;">Target a single section for internal assessment notices.</p>
				<p class="cse-muted" style="margin:0;">Keep pinned notices to two at a time so students notice changes.</p>
				<p class="cse-muted" style="margin:0;">Mention dates and rooms explicitly to reduce follow-up questions.</p>
			</div>
		</div>
	</div>
</div>

<?php
get_footer();
