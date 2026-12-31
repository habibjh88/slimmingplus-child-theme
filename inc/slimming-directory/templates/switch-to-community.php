<?php
/**
 * "Switch to a community account" (src/Users/CommunitySwitch.php), on CL's account page.
 *
 * Reads $args only. view "confirm": error, action (URL), nonce, back (URL), has_community (bool), listings (int),
 * claims (int), plan ([] or { name, until (date), renews (bool) }), sponsorship (bool).
 * view "done": listings (int, hidden ones), community (URL or '').
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

use SlimmingPlus\Directory\Users\CommunitySwitch;

$spd_listings = isset( $args['listings'] ) ? absint( $args['listings'] ) : 0;

if ( isset( $args['view'] ) && 'done' === $args['view'] ) :
	?>
	<div class="spd-area spd-area--message">
		<section class="spd-area__card" role="status" aria-labelledby="spd-switch-title">
			<h2 class="spd-area__title" id="spd-switch-title"><?php esc_html_e( 'You now have a community account', 'slimming-plus' ); ?></h2>
			<p class="spd-area__text">
				<?php
				esc_html_e( 'The news feed, groups, forums and members are open to you.', 'slimming-plus' );
				if ( $spd_listings ) {
					echo ' ' . esc_html( _n( 'Your listing is hidden from the directory and kept safe.', 'Your listings are hidden from the directory and kept safe.', $spd_listings, 'slimming-plus' ) );
				}
				?>
			</p>
			<?php if ( ! empty( $args['community'] ) ) : ?>
				<div class="spd-area__start">
					<a class="spd-area__button spd-area__button--main" href="<?php echo esc_url( $args['community'] ); ?>"><?php esc_html_e( 'Go to the community', 'slimming-plus' ); ?></a>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<?php
	return;
endif;

$spd_claims = isset( $args['claims'] ) ? absint( $args['claims'] ) : 0;
$spd_plan   = isset( $args['plan'] ) && is_array( $args['plan'] ) ? $args['plan'] : [];
$spd_back   = isset( $args['back'] ) ? (string) $args['back'] : '';

// What changes: [ title, text ].
$spd_rows = [
	[
		__( 'Community', 'slimming-plus' ),
		! empty( $args['has_community'] )
			? __( 'You keep your community profile, posts and groups.', 'slimming-plus' )
			: __( 'The news feed, groups, forums and members open for you, and other members can find you.', 'slimming-plus' ),
	],
];
if ( $spd_listings ) {
	$spd_rows[] = [
		_n( 'Your listing', 'Your listings', $spd_listings, 'slimming-plus' ),
		_n( 'It is hidden from the directory, not deleted. It comes back if you become a professional again.', 'They are hidden from the directory, not deleted. They come back if you become a professional again.', $spd_listings, 'slimming-plus' ),
	];
}
if ( $spd_claims ) {
	$spd_rows[] = [
		_n( 'Your claim', 'Your claims', $spd_claims, 'slimming-plus' ),
		_n( 'The claim we are still checking is withdrawn.', 'The claims we are still checking are withdrawn.', $spd_claims, 'slimming-plus' ),
	];
}
$spd_rows[] = [
	__( 'Business area', 'slimming-plus' ),
	__( 'It closes. With a community account you can’t add listings or buy packages.', 'slimming-plus' ),
];
if ( ! empty( $args['sponsorship'] ) ) {
	$spd_rows[] = [
		__( 'Category sponsorship', 'slimming-plus' ),
		__( 'It keeps running until its end date. You can’t renew it with a community account.', 'slimming-plus' ),
	];
}
?>
<div class="spd-area">
	<section class="spd-area__card" aria-labelledby="spd-switch-title">
		<?php if ( ! empty( $args['error'] ) ) : ?>
			<p class="spd-area__info spd-area__info--error" role="alert"><?php echo esc_html( $args['error'] ); ?></p>
		<?php endif; ?>
		<h2 class="spd-area__title" id="spd-switch-title"><?php esc_html_e( 'Switch to a community account?', 'slimming-plus' ); ?></h2>
		<p class="spd-area__text"><?php esc_html_e( 'You keep the same login. This is what changes:', 'slimming-plus' ); ?></p>

		<dl class="spd-area__changes">
			<?php foreach ( $spd_rows as $spd_row ) : ?>
				<div class="spd-area__change">
					<dt><?php echo esc_html( $spd_row[0] ); ?></dt>
					<dd><?php echo esc_html( $spd_row[1] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>

		<?php if ( $spd_plan ) : ?>
			<div class="spd-area__warning" role="note">
				<h3 class="spd-area__name">
					<?php
					/* translators: %s: package name, e.g. Premium */
					echo esc_html( sprintf( __( 'You have an active package: %s', 'slimming-plus' ), $spd_plan['name'] ) );
					?>
				</h3>
				<p class="spd-area__desc">
					<?php
					echo esc_html(
						'' !== $spd_plan['until']
							/* translators: %s: date */
							? sprintf( __( 'It is paid until %s and its days keep running while your listing is hidden. There is no automatic refund.', 'slimming-plus' ), $spd_plan['until'] )
							: __( 'It keeps running while your listing is hidden. There is no automatic refund.', 'slimming-plus' )
					);
					if ( ! empty( $spd_plan['renews'] ) ) {
						echo ' <strong>' . esc_html__( 'It also renews by itself: to stop future payments, press “Cancel Plan” on your account page.', 'slimming-plus' ) . '</strong>';
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $args['action'] ); ?>" class="spd-area__start">
			<input type="hidden" name="<?php echo esc_attr( CommunitySwitch::ACTION ); ?>" value="to_community">
			<input type="hidden" name="<?php echo esc_attr( CommunitySwitch::NONCE ); ?>" value="<?php echo esc_attr( $args['nonce'] ); ?>">
			<button type="submit" class="spd-area__button spd-area__button--main"><?php esc_html_e( 'Switch to a community account', 'slimming-plus' ); ?></button>
			<a class="spd-area__button" href="<?php echo esc_url( $spd_back ); ?>"><?php esc_html_e( 'Keep my professional account', 'slimming-plus' ); ?></a>
		</form>
	</section>
</div>
