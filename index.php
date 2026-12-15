<?php
/** Theme fallback template. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="cu-page-heading"><div><span class="cu-eyebrow"><?php esc_html_e( 'City University Bangladesh', 'cityu-teacher-portal' ); ?></span><h1><?php esc_html_e( 'Faculty portal', 'cityu-teacher-portal' ); ?></h1><p><?php esc_html_e( 'Course, student and assessment management for teaching staff.', 'cityu-teacher-portal' ); ?></p></div><a class="cu-button cu-button-primary" href="<?php echo esc_url( cu_portal_page_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Open dashboard', 'cityu-teacher-portal' ); ?></a></section>
<?php if ( cu_portal_access() ) : ?>
<div class="cu-card cu-fallback-content"><div class="cu-card-body">
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?><article <?php post_class(); ?>><h2><?php the_title(); ?></h2><div class="cu-entry-content"><?php the_content(); ?></div></article><?php endwhile; else : ?><p><?php esc_html_e( 'Portal pages are created automatically when the theme is activated. Use the sidebar to navigate.', 'cityu-teacher-portal' ); ?></p><?php endif; ?>
</div></div>
<?php endif; ?>
<?php get_footer(); ?>
