<?php
/**
 * Professional profile gallery ([spd_profile_gallery], src/Cl/ProfilePage.php).
 *
 * Variables: $args = {
 *   videos: [ { src (YouTube/Vimeo player URL built by ProfilePage::videos()), title } ],
 *   items:  [ { full (image URL), width, height (of that image), html (img HTML from wp_get_attachment_image) } ]
 * }. Read from $args only. A photo opens in the lightbox (assets/js/profile.js); without it, in a new tab.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_items  = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : [];
$spd_videos = isset( $args['videos'] ) && is_array( $args['videos'] ) ? $args['videos'] : [];
if ( ! $spd_items && ! $spd_videos ) {
	return;
}
?>
<?php if ( $spd_videos ) : ?>
<div class="spd-videos">
	<?php foreach ( $spd_videos as $spd_video ) : ?>
		<?php
		if ( ! is_array( $spd_video ) || empty( $spd_video['src'] ) ) {
			continue;
		}
		?>
		<div class="spd-video">
			<iframe src="<?php echo esc_url( $spd_video['src'] ); ?>" title="<?php echo esc_attr( isset( $spd_video['title'] ) ? $spd_video['title'] : '' ); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
		</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ( $spd_items ) : ?>
<ul class="spd-gallery">
	<?php foreach ( $spd_items as $spd_item ) : ?>
		<?php
		if ( ! is_array( $spd_item ) || empty( $spd_item['full'] ) || empty( $spd_item['html'] ) ) {
			continue;
		}
		?>
		<li class="spd-gallery__item">
			<a href="<?php echo esc_url( $spd_item['full'] ); ?>" data-width="<?php echo absint( $spd_item['width'] ?? 0 ); ?>" data-height="<?php echo absint( $spd_item['height'] ?? 0 ); ?>" target="_blank" rel="noopener"><?php echo wp_kses_post( $spd_item['html'] ); ?></a>
		</li>
	<?php endforeach; ?>
</ul>
<?php endif; ?>
