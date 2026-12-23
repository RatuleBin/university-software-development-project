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
			<p>City University Bangladesh &middot; Department of Computer Science &amp; Engineering &middot; <?php echo esc_html( current_datetime()->format( 'Y' ) ); ?></p>
			<p><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : 'CSE student and academic management portal.' ); ?></p>
		</div>
	</footer>
	<?php wp_footer(); ?>
</body>
</html>
