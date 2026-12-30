<?php
/**
 * Sign-in card shown where Classified Listing would print its own login form
 * (src/BuddyBoss/SingleLogin.php). Opens the BuddyBoss login and comes back here.
 *
 * Variables: CL passes $args (redirect_to, message…) to get_template(); read from $args only.
 *
 * @package SlimmingPlus\Directory
 */

use SlimmingPlus\Directory\BuddyBoss\SingleLogin;
use SlimmingPlus\Directory\Users\CommunityJoin;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}

$spd_args        = isset( $args ) && is_array( $args ) ? $args : [];
$spd_redirect_to = isset( $spd_args['redirect_to'] ) && is_string( $spd_args['redirect_to'] ) ? $spd_args['redirect_to'] : '';
$spd_message     = isset( $spd_args['message'] ) && is_string( $spd_args['message'] ) ? $spd_args['message'] : '';
$spd_join_url    = class_exists( ProfessionalJoin::class ) && ProfessionalJoin::page_id() ? ProfessionalJoin::url() : '';
$spd_member_url  = class_exists( CommunityJoin::class ) && CommunityJoin::available() ? CommunityJoin::form_url() : '';

wp_enqueue_style( 'spd-sign-in' );
?>
<div class="rtcl spd-sign-in">
	<?php
	if ( class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'print_notices' ) ) {
		\Rtcl\Helpers\Functions::print_notices();
	}
	?>
	<div class="spd-sign-in__card">
		<h3 class="spd-sign-in__title"><?php esc_html_e( 'Sign in to continue', 'slimming-plus' ); ?></h3>
		<p class="spd-sign-in__text">
			<?php echo esc_html( '' !== $spd_message ? $spd_message : __( 'Use your Slimming Plus account. It is the same sign-in for the community and the directory.', 'slimming-plus' ) ); ?>
		</p>
		<p class="spd-sign-in__actions">
			<a class="button spd-sign-in__button" href="<?php echo esc_url( SingleLogin::login_url( $spd_redirect_to ) ); ?>"><?php esc_html_e( 'Sign in', 'slimming-plus' ); ?></a>
			<a class="spd-sign-in__link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot your password?', 'slimming-plus' ); ?></a>
		</p>
		<?php if ( '' !== $spd_member_url ) : ?>
			<p class="spd-sign-in__muted">
				<?php esc_html_e( 'New here?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_member_url ); ?>"><?php esc_html_e( 'Join Slimming Plus for free', 'slimming-plus' ); ?></a>
			</p>
		<?php endif; ?>
		<?php if ( '' === $spd_member_url && '' !== $spd_join_url ) : // One joining form; its own form only while that one is off. ?>
			<p class="spd-sign-in__muted">
				<?php esc_html_e( 'Health or wellbeing professional without an account?', 'slimming-plus' ); ?>
				<a href="<?php echo esc_url( $spd_join_url ); ?>"><?php esc_html_e( 'Join as a professional', 'slimming-plus' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</div>
