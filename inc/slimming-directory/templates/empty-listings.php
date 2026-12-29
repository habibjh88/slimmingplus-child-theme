<?php
/**
 * "Create your listing" card on an empty My Listings page (src/Cl/EmptyListings.php).
 *
 * Reads $args only: form (URL of the listing form), listings (URL of the directory, or '').
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_form     = isset( $args['form'] ) && is_string( $args['form'] ) ? $args['form'] : '';
$spd_listings = isset( $args['listings'] ) && is_string( $args['listings'] ) ? $args['listings'] : '';

if ( '' === $spd_form ) {
	return;
}
?>
<div class="spd-upgrade spd-upgrade--start">
	<div class="spd-upgrade__body">
		<h3 class="spd-upgrade__title"><?php esc_html_e( 'You have no listing yet', 'slimming-plus' ); ?></h3>
		<p class="spd-upgrade__text"><?php esc_html_e( 'Create your free listing. We check every listing before it goes live.', 'slimming-plus' ); ?></p>
		<?php if ( '' !== $spd_listings ) : ?>
			<p class="spd-upgrade__text spd-upgrade__keep">
				<?php esc_html_e( 'Already in the directory?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_listings ); ?>"><?php esc_html_e( 'Find your listing and claim it', 'slimming-plus' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
	<p class="spd-upgrade__action">
		<a class="button spd-upgrade__button" href="<?php echo esc_url( $spd_form ); ?>"><?php esc_html_e( 'Create your listing', 'slimming-plus' ); ?></a>
	</p>
</div>
