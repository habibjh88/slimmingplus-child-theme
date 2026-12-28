<?php
/**
 * "Upgrade your listing" card in CL My Account (src/Cl/UpgradeCta.php).
 *
 * Variables: $args = { url (string), expired (bool), unlocks (string[] plain text), plan (current paid plan or ''),
 * target (plan to upgrade to or ''), keeps_days (bool: days left on the current plan are kept) }. Read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_args    = isset( $args ) && is_array( $args ) ? $args : [];
$spd_url     = isset( $spd_args['url'] ) && is_string( $spd_args['url'] ) ? $spd_args['url'] : '';
$spd_expired = ! empty( $spd_args['expired'] );
$spd_unlocks = isset( $spd_args['unlocks'] ) && is_array( $spd_args['unlocks'] ) ? array_filter( $spd_args['unlocks'], 'is_string' ) : [];
$spd_plan    = isset( $spd_args['plan'] ) && is_string( $spd_args['plan'] ) ? $spd_args['plan'] : '';
$spd_target  = isset( $spd_args['target'] ) && is_string( $spd_args['target'] ) ? $spd_args['target'] : '';

if ( '' === $spd_url ) {
	return;
}

if ( $spd_expired ) {
	$spd_heading = __( 'Your plan has expired', 'slimming-plus' );
	$spd_text    = __( 'Your listing now shows the free details only. Nothing you entered has been deleted: renew to show it all again.', 'slimming-plus' );
	$spd_button  = __( 'Renew your plan', 'slimming-plus' );
} elseif ( '' !== $spd_target ) {
	$spd_heading = \SlimmingPlus\Directory\Cl\UpgradeCta::upgrade_label( $spd_target );
	/* translators: 1: current plan, 2: plan to upgrade to */
	$spd_text    = sprintf( __( 'Your listing is on the %1$s plan. %2$s adds:', 'slimming-plus' ), $spd_plan, $spd_target );
	$spd_button  = __( 'See plans', 'slimming-plus' );
} else {
	$spd_heading = __( 'Upgrade your listing', 'slimming-plus' );
	$spd_text    = __( 'Your listing is on the free plan. Upgrade to show people looking for help the full picture of your work.', 'slimming-plus' );
	$spd_button  = __( 'See upgrade plans', 'slimming-plus' );
}

wp_enqueue_style( 'spd-upgrade-cta' );
?>
<div class="spd-upgrade<?php echo $spd_expired ? ' spd-upgrade--expired' : ''; ?>">
	<div class="spd-upgrade__body">
		<h3 class="spd-upgrade__title"><?php echo esc_html( $spd_heading ); ?></h3>
		<p class="spd-upgrade__text"><?php echo esc_html( $spd_text ); ?></p>
		<?php if ( $spd_unlocks ) : ?>
			<ul class="spd-upgrade__list">
				<?php foreach ( $spd_unlocks as $spd_label ) : ?>
					<li><?php echo esc_html( $spd_label ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( '' !== $spd_target && ! empty( $spd_args['keeps_days'] ) ) : ?>
			<p class="spd-upgrade__text spd-upgrade__keep">
				<?php
				/* translators: 1: plan to upgrade to, 2: current plan */
				echo esc_html( sprintf( __( '%1$s starts as soon as your payment is complete. Your unused %2$s days are kept for afterwards.', 'slimming-plus' ), $spd_target, $spd_plan ) );
				?>
			</p>
		<?php endif; ?>
	</div>
	<p class="spd-upgrade__action">
		<a class="button spd-upgrade__button" href="<?php echo esc_url( $spd_url ); ?>">
			<?php echo esc_html( $spd_button ); ?>
		</a>
	</p>
</div>
