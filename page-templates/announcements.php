<?php
/**
 * Template Name: CU Portal — Announcements
 * Template Post Type: page
 *
 * @package CityUniversityTeacherPortal
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( ! cu_portal_access() ) { get_footer(); return; }
$all = cu_portal_records( 'cu_announcement', array( 'meta_key' => 'cu_pinned', 'orderby' => array( 'meta_value_num' => 'DESC', 'date' => 'DESC' ) ) );
$query = isset( $_GET['notice_search'] ) ? sanitize_text_field( wp_unslash( $_GET['notice_search'] ) ) : '';
$category_filter = isset( $_GET['category'] ) ? sanitize_key( wp_unslash( $_GET['category'] ) ) : 'all';
$categories = array( 'general' => __( 'General', 'cityu-teacher-portal' ), 'assignment' => __( 'Assignment', 'cityu-teacher-portal' ), 'exam' => __( 'Examination', 'cityu-teacher-portal' ), 'urgent' => __( 'Urgent', 'cityu-teacher-portal' ), 'event' => __( 'Event', 'cityu-teacher-portal' ) );
$items = array();
foreach ( $all as $notice ) {
	$category = cu_portal_meta( $notice->ID, 'cu_category', 'general' );
	if ( 'all' !== $category_filter && $category !== $category_filter ) { continue; }
	$searchable = strtolower( get_the_title( $notice ) . ' ' . wp_strip_all_tags( get_post_field( 'post_content', $notice->ID ) ) );
	if ( $query && false === strpos( $searchable, strtolower( $query ) ) ) { continue; }
	$items[] = $notice;
}
$actions = '<a class="cu-button" href="' . esc_url( cu_portal_admin_url( 'cu_announcement' ) ) . '">＋ ' . esc_html__( 'New announcement', 'cityu-teacher-portal' ) . '</a>';
cu_portal_heading( __( 'Communication', 'cityu-teacher-portal' ), __( 'Announcements', 'cityu-teacher-portal' ), __( 'Post notices, deadline changes and exam instructions to every student in this section.', 'cityu-teacher-portal' ), 'announcements', $actions );
cu_portal_notice();
?>
<section class="cu-card">
	<div class="cu-table-toolbar"><form method="get" action="<?php echo esc_url( get_permalink() ); ?>" class="cu-table-toolbar" style="width:100%;border:0;padding:0"><div class="cu-search-field"><input class="cu-input" type="search" name="notice_search" value="<?php echo esc_attr( $query ); ?>" placeholder="<?php esc_attr_e( 'Search notices…', 'cityu-teacher-portal' ); ?>"></div><select class="cu-select cu-filter-select" name="category"><option value="all" <?php selected( $category_filter, 'all' ); ?>><?php echo esc_html( sprintf( __( 'All categories (%d)', 'cityu-teacher-portal' ), count( $all ) ) ); ?></option><?php foreach ( $categories as $slug => $label ) : $count = count( array_filter( $all, static function ( $notice ) use ( $slug ) { return $slug === cu_portal_meta( $notice->ID, 'cu_category', 'general' ); } ) ); ?><option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $category_filter, $slug ); ?>><?php echo esc_html( $label . ' (' . $count . ')' ); ?></option><?php endforeach; ?></select><button class="cu-button cu-button-secondary cu-button-small" type="submit"><?php esc_html_e( 'Filter', 'cityu-teacher-portal' ); ?></button><a class="cu-button cu-button-ghost cu-button-small" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Reset', 'cityu-teacher-portal' ); ?></a></form></div>
	<?php if ( $items ) : foreach ( $items as $notice ) : $category = cu_portal_meta( $notice->ID, 'cu_category', 'general' ); $pinned = cu_portal_meta( $notice->ID, 'cu_pinned' ); ?>
	<article class="cu-announcement <?php echo $pinned ? 'is-pinned' : ''; ?>"><div class="cu-announcement-meta"><?php echo cu_portal_category_badge( $category ); ?><?php if ( $pinned ) : ?><span class="cu-pill cu-pill-warning">⌖ <?php esc_html_e( 'Pinned', 'cityu-teacher-portal' ); ?></span><?php endif; ?><span><?php echo esc_html( get_the_date( 'd M Y · H:i', $notice ) ); ?></span><a class="cu-button cu-button-ghost cu-button-small" style="margin-left:auto" href="<?php echo esc_url( cu_portal_admin_url( 'cu_announcement', $notice->ID ) ); ?>">✎ <?php esc_html_e( 'Edit notice', 'cityu-teacher-portal' ); ?></a></div><h3><?php echo esc_html( get_the_title( $notice ) ); ?></h3><p><?php echo nl2br( esc_html( wp_strip_all_tags( get_post_field( 'post_content', $notice->ID ) ) ) ); ?></p><div class="cu-announcement-meta" style="margin-top:11px;border-top:1px solid var(--cu-line-soft);padding-top:9px"><span class="cu-avatar" style="width:23px;height:23px;flex-basis:23px;font-size:8px">CU</span><span><?php esc_html_e( 'Posted to', 'cityu-teacher-portal' ); ?> <strong><?php echo esc_html( 'all' === cu_portal_meta( $notice->ID, 'cu_audience', 'all' ) ? __( 'the whole section', 'cityu-teacher-portal' ) : cu_portal_meta( $notice->ID, 'cu_audience' ) ); ?></strong></span></div></article>
	<?php endforeach; else : ?><div class="cu-empty-state"><span>◂</span><h3><?php esc_html_e( 'No announcements found', 'cityu-teacher-portal' ); ?></h3><p><?php esc_html_e( 'Change the filters or create a new course notice from the WordPress dashboard.', 'cityu-teacher-portal' ); ?></p></div><?php endif; ?>
	<div class="cu-card-footer"><span><?php echo esc_html( sprintf( __( '%d notice(s) shown', 'cityu-teacher-portal' ), count( $items ) ) ); ?></span><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=cu_announcement' ) ); ?>"><?php esc_html_e( 'Manage all notices in WordPress admin →', 'cityu-teacher-portal' ); ?></a></div>
</section>
<?php get_footer(); ?>
