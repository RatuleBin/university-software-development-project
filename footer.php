<?php
/**
 * Theme footer.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		</div>
	</main>
	<footer class="cse-footer">
		<div class="cse-container cse-footer__inner">
			<div class="cse-footer__identity">
				<strong>City University Bangladesh</strong>
				<p>Department of Computer Science &amp; Engineering &middot; <?php echo esc_html( current_datetime()->format( 'Y' ) ); ?></p>
			</div>
			<nav class="cse-footer__links" aria-label="Footer">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Portal home</a>
				<?php foreach ( array( 'Notices' => 'page-templates/notices.php', 'Timetable' => 'page-templates/timetable.php' ) as $cse_footer_label => $cse_footer_template ) : ?>
					<?php $cse_footer_url = cse_page_url_by_template( $cse_footer_template ); ?>
					<?php if ( $cse_footer_url ) : ?>
						<a href="<?php echo esc_url( $cse_footer_url ); ?>"><?php echo esc_html( $cse_footer_label ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>
		</div>
	</footer>
	<?php wp_footer(); ?>
</body>
</html>
