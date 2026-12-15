<?php
/** Portal-wide footer. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cu_is_teacher = is_user_logged_in() && cu_portal_can_manage();
$cu_settings   = cu_portal_settings();
?>
	</main>
	<?php if ( $cu_is_teacher ) : ?>
	<footer class="cu-footer"><span><?php esc_html_e( 'City University Bangladesh · Department of Computer Science & Engineering', 'cityu-teacher-portal' ); ?> · <a href="https://cityuniversity.ac.bd" target="_blank" rel="noopener noreferrer">cityuniversity.ac.bd</a></span><span><?php echo esc_html( $cu_settings['course_code'] . ' · ' . $cu_settings['course_title'] ); ?> · <?php echo esc_html( $cu_settings['credits'] ); ?> <?php esc_html_e( 'credits', 'cityu-teacher-portal' ); ?></span></footer>
	</div>
	<?php else : ?>
	<footer class="cu-public-footer"><span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> City University Bangladesh</span><a href="https://cityuniversity.ac.bd" target="_blank" rel="noopener noreferrer">cityuniversity.ac.bd</a></footer>
	<?php endif; ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
