<?php
/**
 * 404 template.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="cse-card" style="max-width:560px;margin:40px auto;">
	<div class="cse-card__body" style="text-align:center;padding:40px 28px;">
		<p class="cse-eyebrow">Error 404</p>
		<h1 style="margin:8px 0 0;font-size:22px;">Record not found</h1>
		<p class="cse-muted" style="margin:8px 0 22px;">
			The student or page you were looking for is not on the department rolls.
			It may have been removed, or the link may be incorrect.
		</p>
		<div class="cse-inline-actions" style="justify-content:center;">
			<?php
			$cse_students_url = cse_page_url_by_template( 'page-templates/students.php' );
			?>
			<?php if ( $cse_students_url ) : ?>
				<a class="cse-btn cse-btn--primary" href="<?php echo esc_url( $cse_students_url ); ?>">Student directory</a>
			<?php endif; ?>
			<a class="cse-btn cse-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">Dashboard</a>
		</div>
	</div>
</div>
<?php
get_footer();
