<?php
/** Default WordPress page template. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<?php if ( cu_portal_access() ) : ?>
<?php while ( have_posts() ) : the_post(); ?>
<section class="cu-page-heading"><div><span class="cu-eyebrow"><?php esc_html_e( 'Course portal', 'cityu-teacher-portal' ); ?></span><h1><?php the_title(); ?></h1></div></section>
<div class="cu-card cu-fallback-content"><div class="cu-card-body"><div class="cu-entry-content"><?php the_content(); ?></div></div></div>
<?php endwhile; ?>
<?php endif; ?>
<?php get_footer(); ?>
