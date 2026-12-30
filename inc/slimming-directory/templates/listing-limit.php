<?php
/**
 * "No listing left" card on the listing form page (src/Cl/ListingLimit.php).
 *
 * Reads $args only: reason (free, plan or none), own { url, count }, packages (URL or ''),
 * unlocks[] (plain-text labels of what a package adds).
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_reason   = isset( $args['reason'] ) ? (string) $args['reason'] : '';
$spd_own_url  = isset( $args['own']['url'] ) ? (string) $args['own']['url'] : '';
$spd_many     = isset( $args['own']['count'] ) && $args['own']['count'] > 1;
$spd_packages = isset( $args['packages'] ) ? (string) $args['packages'] : '';
$spd_unlocks  = isset( $args['unlocks'] ) && is_array( $args['unlocks'] ) ? $args['unlocks'] : [];

if ( 'plan' === $spd_reason ) {
	$spd_title = __( 'You have no listings left in your plan', 'slimming-plus' );
} elseif ( 'free' === $spd_reason ) {
	$spd_title = __( 'You have no free listings left', 'slimming-plus' );
} else {
	$spd_title = __( 'Choose a package to add a listing', 'slimming-plus' );
}

$spd_text = [];
if ( '' !== $spd_own_url ) {
	$spd_text[] = $spd_many
		? __( 'You can still edit the listings you have.', 'slimming-plus' )
		: __( 'You can still edit the listing you have.', 'slimming-plus' );
}
if ( '' !== $spd_packages ) {
	$spd_text[] = '' !== $spd_own_url
		? __( 'To add another one, choose a package.', 'slimming-plus' )
		: __( 'To add a new listing, choose a package.', 'slimming-plus' );
}
?>
<div class="spd-upgrade spd-upgrade--limit">
	<div class="spd-upgrade__body">
		<h2 class="spd-upgrade__title"><?php echo esc_html( $spd_title ); ?></h2>
		<p class="spd-upgrade__text"><?php echo esc_html( implode( ' ', $spd_text ) ); ?></p>
		<?php if ( $spd_unlocks ) : ?>
			<p class="spd-upgrade__text spd-upgrade__keep"><?php esc_html_e( 'A package also adds:', 'slimming-plus' ); ?></p>
			<ul class="spd-upgrade__list">
				<?php foreach ( $spd_unlocks as $spd_label ) : ?>
					<li><?php echo esc_html( $spd_label ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<p class="spd-upgrade__action">
		<?php if ( '' !== $spd_own_url ) : ?>
			<a class="button spd-upgrade__button" href="<?php echo esc_url( $spd_own_url ); ?>"><?php echo esc_html( $spd_many ? __( 'Go to your listings', 'slimming-plus' ) : __( 'Edit your listing', 'slimming-plus' ) ); ?></a>
		<?php endif; ?>
		<?php if ( '' !== $spd_packages ) : ?>
			<a class="button spd-upgrade__button<?php echo '' !== $spd_own_url ? ' spd-upgrade__button--second' : ''; ?>" href="<?php echo esc_url( $spd_packages ); ?>"><?php esc_html_e( 'See packages', 'slimming-plus' ); ?></a>
		<?php endif; ?>
	</p>
</div>
