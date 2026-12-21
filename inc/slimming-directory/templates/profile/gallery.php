<?php
/**
 * Professional profile gallery ([spd_profile_gallery], src/Cl/ProfilePage.php).
 *
 * Variables: $args = { items: [ { full (image URL), html (img HTML from wp_get_attachment_image) } ] }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_items = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : [];
if ( ! $spd_items ) {
	return;
}
?>
<ul class="spd-gallery">
	<?php foreach ( $spd_items as $spd_item ) : ?>
		<?php
		if ( ! is_array( $spd_item ) || empty( $spd_item['full'] ) || empty( $spd_item['html'] ) ) {
			continue;
		}
		?>
		<li class="spd-gallery__item">
			<a href="<?php echo esc_url( $spd_item['full'] ); ?>" target="_blank" rel="noopener"><?php echo wp_kses_post( $spd_item['html'] ); ?></a>
		</li>
	<?php endforeach; ?>
</ul>
