<?php
/**
 * Generic fallback template for archives, search results and single entries.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="cse-page-head">
	<div>
		<?php if ( is_search() ) : ?>
			<p class="cse-eyebrow">Search</p>
			<h1>Results for &ldquo;<?php echo esc_html( get_search_query() ); ?>&rdquo;</h1>
		<?php elseif ( is_archive() ) : ?>
			<p class="cse-eyebrow">Archive</p>
			<h1><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<?php elseif ( is_singular() ) : ?>
			<?php
			$cse_object = get_post_type_object( get_post_type() );
			?>
			<p class="cse-eyebrow"><?php echo esc_html( $cse_object ? $cse_object->labels->singular_name : 'Post' ); ?></p>
			<h1><?php the_title(); ?></h1>
		<?php else : ?>
			<p class="cse-eyebrow">Department updates</p>
			<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
		<?php endif; ?>
	</div>
</div>

<?php if ( have_posts() ) : ?>
	<?php if ( is_singular() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<div class="cse-card">
				<div class="cse-card__body entry-content">
					<?php the_content(); ?>
				</div>
			</div>
		<?php endwhile; ?>
	<?php else : ?>
		<div class="cse-grid cse-grid--2">
			<?php
			while ( have_posts() ) :
				the_post();
				$cse_type = get_post_type_object( get_post_type() );
				?>
				<article class="cse-notice">
					<div class="cse-notice__meta">
						<?php cse_badge( $cse_type ? $cse_type->labels->singular_name : 'Post', 'indigo' ); ?>
						<span class="cse-notice__date"><?php echo esc_html( get_the_date() ); ?></span>
					</div>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 28 ) ); ?></p>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => 'Previous',
				'next_text' => 'Next',
			)
		);
		?>
	<?php endif; ?>
<?php else : ?>
	<div class="cse-card">
		<div class="cse-empty">
			<p>Nothing found</p>
			<p>Try a different search term or head back to the dashboard.</p>
		</div>
	</div>
<?php endif; ?>
<?php
get_footer();
