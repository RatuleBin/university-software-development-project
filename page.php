<?php
/**
 * Default page template.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<?php while ( have_posts() ) : the_post(); ?>
	<div class="cse-page-head">
		<div>
			<p class="cse-eyebrow">Department</p>
			<h1><?php the_title(); ?></h1>
		</div>
	</div>

	<div class="cse-card">
		<div class="cse-card__body entry-content">
			<?php the_content(); ?>
		</div>
	</div>
<?php endwhile; ?>
<?php
get_footer();
