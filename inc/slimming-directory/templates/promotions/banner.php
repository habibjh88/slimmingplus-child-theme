<?php
/**
 * Sponsored banner beside or above a community page (src/Promotions/BannerWidget.php).
 *
 * Reads $args only: strip (bool), name, text, url, button (plain text), image (attachment id), external (bool).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['name'] ) || empty( $args['url'] ) || empty( $args['image'] ) ) {
	return;
}
?>
<aside class="spd-ad<?php echo ! empty( $args['strip'] ) ? ' spd-ad--strip' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: organisation */ __( 'Sponsored: %s', 'slimming-plus' ), $args['name'] ) ); ?>">
	<div class="spd-ad__image"><?php echo wp_get_attachment_image( absint( $args['image'] ), 'medium_large', false, [ 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 799px) 50vw, 300px' ] ); ?></div>
	<div class="spd-ad__body">
		<span class="spd-promo-label"><?php esc_html_e( 'Sponsored', 'slimming-plus' ); ?></span>
		<strong class="spd-ad__name"><?php echo esc_html( $args['name'] ); ?></strong>
		<?php if ( ! empty( $args['text'] ) ) : ?>
			<p class="spd-ad__text"><?php echo esc_html( $args['text'] ); ?></p>
		<?php endif; ?>
		<a class="spd-ad__link" href="<?php echo esc_url( $args['url'] ); ?>" rel="sponsored noopener"<?php echo ! empty( $args['external'] ) ? ' target="_blank"' : ''; ?>>
			<?php echo esc_html( $args['button'] ); ?>
			<span class="screen-reader-text">: <?php echo esc_html( $args['name'] ); ?><?php echo ! empty( $args['external'] ) ? ' ' . esc_html__( '(opens in a new tab)', 'slimming-plus' ) : ''; ?></span>
		</a>
	</div>
</aside>
