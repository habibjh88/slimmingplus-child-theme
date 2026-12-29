<?php
/**
 * "Is this you? Claim this listing" box ([spd_profile_claim], src/Cl/ProfilePage.php).
 *
 * Variables: $args = { mode: 'claim' (professional, opens Claim Listing's form) | 'member' (community
 * member: must become a professional first) | 'visitor' (sign in / join), popup (Claim Listing's own
 * form HTML, escaped by its template), login_url, join_url }. Read from $args only.
 *
 * The wrapper class "single-listing-custom-fields-action" and the link id are what Claim Listing's
 * script looks for to open its popup.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

$spd_mode  = isset( $args['mode'] ) && in_array( $args['mode'], [ 'claim', 'member', 'visitor' ], true ) ? $args['mode'] : 'visitor';
$spd_popup = isset( $args['popup'] ) ? (string) $args['popup'] : '';
$spd_login = isset( $args['login_url'] ) ? (string) $args['login_url'] : '';
$spd_join  = isset( $args['join_url'] ) ? (string) $args['join_url'] : '';
?>
<div class="spd-claim single-listing-custom-fields-action">
	<h3 class="spd-claim__title"><?php esc_html_e( 'Is this you?', 'slimming-plus' ); ?></h3>
	<p class="spd-claim__text"><?php esc_html_e( 'Claim this free listing to keep your details up to date, answer enquiries and add more to your profile.', 'slimming-plus' ); ?></p>

	<?php if ( 'claim' === $spd_mode && '' !== $spd_popup ) : ?>
		<a href="#" class="spd-btn spd-btn--primary spd-claim__btn" id="rtcl-claim-listing-modal-link" role="button"><?php esc_html_e( 'Claim this listing', 'slimming-plus' ); ?></a>
		<?php
		// Claim Listing's own popup form (its template escapes every value).
		echo $spd_popup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	<?php elseif ( 'member' === $spd_mode ) : ?>
		<p class="spd-claim__note"><?php esc_html_e( 'Listings belong to professional accounts. Become a professional first, then claim it.', 'slimming-plus' ); ?></p>
		<?php if ( '' !== $spd_join ) : ?>
			<a href="<?php echo esc_url( $spd_join ); ?>" class="spd-btn spd-btn--primary spd-claim__btn"><?php esc_html_e( 'Become a professional', 'slimming-plus' ); ?></a>
		<?php endif; ?>
	<?php else : ?>
		<?php if ( '' !== $spd_login ) : ?>
			<a href="<?php echo esc_url( $spd_login ); ?>" class="spd-btn spd-btn--primary spd-claim__btn"><?php esc_html_e( 'Sign in to claim', 'slimming-plus' ); ?></a>
		<?php endif; ?>
		<?php if ( '' !== $spd_join ) : ?>
			<p class="spd-claim__note">
				<?php esc_html_e( 'New here?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_join ); ?>"><?php esc_html_e( 'Join for free', 'slimming-plus' ); ?></a>
				<?php esc_html_e( 'and choose "Professional".', 'slimming-plus' ); ?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
</div>
