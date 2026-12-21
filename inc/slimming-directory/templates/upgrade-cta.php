<?php
/**
 * "Upgrade your listing" card in CL My Account (src/Cl/UpgradeCta.php).
 *
 * Variables: $args = { url (string), expired (bool), unlocks (string[] plain text) }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_args    = isset( $args ) && is_array( $args ) ? $args : [];
$spd_url     = isset( $spd_args['url'] ) && is_string( $spd_args['url'] ) ? $spd_args['url'] : '';
$spd_expired = ! empty( $spd_args['expired'] );
$spd_unlocks = isset( $spd_args['unlocks'] ) && is_array( $spd_args['unlocks'] ) ? array_filter( $spd_args['unlocks'], 'is_string' ) : [];

if ( '' === $spd_url ) {
	return;
}

wp_enqueue_style( 'spd-upgrade-cta' );
?>
<div class="spd-upgrade<?php echo $spd_expired ? ' spd-upgrade--expired' : ''; ?>">
	<div class="spd-upgrade__body">
		<h3 class="spd-upgrade__title">
			<?php echo $spd_expired ? esc_html__( 'Your plan has expired', 'slimming-plus' ) : esc_html__( 'Upgrade your listing', 'slimming-plus' ); ?>
		</h3>
		<p class="spd-upgrade__text">
			<?php
			echo $spd_expired
				? esc_html__( 'Your listing now shows the free details only. Nothing you entered has been deleted: renew to show it all again.', 'slimming-plus' )
				: esc_html__( 'Your listing is on the free plan. Upgrade to show people looking for help the full picture of your work.', 'slimming-plus' );
			?>
		</p>
		<?php if ( $spd_unlocks ) : ?>
			<ul class="spd-upgrade__list">
				<?php foreach ( $spd_unlocks as $spd_label ) : ?>
					<li><?php echo esc_html( $spd_label ); ?></li>
				<?php endforeach; ?>
				<li><?php esc_html_e( 'More photos', 'slimming-plus' ); ?></li>
			</ul>
		<?php endif; ?>
	</div>
	<p class="spd-upgrade__action">
		<a class="button spd-upgrade__button" href="<?php echo esc_url( $spd_url ); ?>">
			<?php echo $spd_expired ? esc_html__( 'Renew your plan', 'slimming-plus' ) : esc_html__( 'See upgrade plans', 'slimming-plus' ); ?>
		</a>
	</p>
</div>
